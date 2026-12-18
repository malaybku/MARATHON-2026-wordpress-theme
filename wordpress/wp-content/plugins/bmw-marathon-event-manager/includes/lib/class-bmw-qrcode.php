<?php
/**
 * Minimal, dependency-free QR code encoder (byte mode, EC level M).
 *
 * Produces an N x N boolean matrix. Rendered by BMW_PDF or streamed as SVG.
 * Based on the ISO/IEC 18004 algorithm with a single-format mask selection.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_QR_Code {

	private string $data;
	private array $matrix = [];
	private int $size = 0;
	private int $version = 0;

	/** Alignment pattern centre coordinates per version (index = version-1). */
	private const ALIGN = array(
		array(), array( 6, 18 ), array( 6, 22 ), array( 6, 26 ), array( 6, 30 ),
		array( 6, 34 ), array( 6, 22, 38 ), array( 6, 24, 42 ), array( 6, 26, 46 ),
		array( 6, 28, 50 ), array( 6, 30, 54 ), array( 6, 32, 58 ), array( 6, 34, 62 ),
	);

	/** EC codewords per block + block counts (level M, version 1..13). */
	private const EC_M = array(
		// version => [ec_per_block, group1_blocks, group1_data, group2_blocks, group2_data]
		1 => array( 10, 1, 16, 0, 0 ),
		2 => array( 16, 1, 28, 0, 0 ),
		3 => array( 26, 1, 44, 0, 0 ),
		4 => array( 18, 2, 32, 0, 0 ),
		5 => array( 24, 2, 43, 0, 0 ),
		6 => array( 16, 4, 27, 0, 0 ),
		7 => array( 18, 4, 31, 0, 0 ),
		8 => array( 22, 2, 38, 2, 39 ),
		9 => array( 22, 3, 36, 2, 37 ),
		10 => array( 26, 4, 43, 1, 44 ),
		11 => array( 30, 1, 50, 4, 51 ),
		12 => array( 22, 6, 46, 2, 47 ),
		13 => array( 22, 8, 44, 1, 45 ),
	);

	public function __construct( string $data ) {
		$this->data = $data;
		$this->encode();
	}

	public static function matrix_for( string $data ): array {
		$qr = new self( $data );
		return $qr->matrix;
	}

	public static function svg( string $data, int $module_px = 4, int $quiet_zone = 4 ): string {
		$m    = self::matrix_for( $data );
		$n    = count( $m );
		$dim  = ( $n + 2 * $quiet_zone ) * $module_px;
		$rects = '';
		for ( $y = 0; $y < $n; $y++ ) {
			for ( $x = 0; $x < $n; $x++ ) {
				if ( $m[ $y ][ $x ] ) {
					$rects .= sprintf(
						'<rect x="%d" y="%d" width="%d" height="%d"/>',
						( $x + $quiet_zone ) * $module_px,
						( $y + $quiet_zone ) * $module_px,
						$module_px,
						$module_px
					);
				}
			}
		}
		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %1$d %2$d" shape-rendering="crispEdges"><rect width="100%%" height="100%%" fill="#ffffff"/><g fill="#000000">%s</g></svg>',
			$dim,
			$dim,
			$rects
		);
	}

	private function encode(): void {
		$bytes = array_values( unpack( 'C*', $this->data ) ?: array() );
		$len   = count( $bytes );

		$version = 0;
		foreach ( self::EC_M as $v => $spec ) {
			$capacity = $spec[1] * $spec[2] + $spec[3] * $spec[4];
			// data codewords * 8 - 4 (mode) - 8 (count) bits.
			if ( $len <= $capacity - 2 ) {
				$version = $v;
				break;
			}
		}
		if ( ! $version ) {
			$version = 13;
		}
		$this->version = $version;
		$spec          = self::EC_M[ $version ];

		// Bit stream: mode 0100, count, data, terminator, pad.
		$bits = '';
		$bits .= '0100';
		$bits .= str_pad( decbin( $len ), 8, '0', STR_PAD_LEFT );
		foreach ( $bytes as $b ) {
			$bits .= str_pad( decbin( $b ), 8, '0', STR_PAD_LEFT );
		}

		$data_codewords = $spec[1] * $spec[2] + $spec[3] * $spec[4];
		$capacity_bits  = $data_codewords * 8;
		$terminator     = min( 4, $capacity_bits - strlen( $bits ) );
		$bits          .= str_repeat( '0', max( 0, $terminator ) );
		while ( strlen( $bits ) % 8 !== 0 ) {
			$bits .= '0';
		}

		$cw = array();
		for ( $i = 0; $i < strlen( $bits ); $i += 8 ) {
			$cw[] = bindec( substr( $bits, $i, 8 ) );
		}
		$pad = array( 236, 17 );
		$i   = 0;
		while ( count( $cw ) < $data_codewords ) {
			$cw[] = $pad[ $i++ % 2 ];
		}

		// Interleave data blocks, compute RS EC per block, interleave.
		$ec_len = $spec[0];
		$blocks = array();
		$data   = array();
		$pos    = 0;
		for ( $b = 0; $b < $spec[1]; $b++ ) {
			$blocks[] = array_slice( $cw, $pos, $spec[2] );
			$pos     += $spec[2];
		}
		for ( $b = 0; $b < $spec[3]; $b++ ) {
			$blocks[] = array_slice( $cw, $pos, $spec[4] );
			$pos     += $spec[4];
		}
		$interleaved = array();
		$max_data    = max( array_map( 'count', $blocks ) );
		for ( $i = 0; $i < $max_data; $i++ ) {
			foreach ( $blocks as $block ) {
				if ( isset( $block[ $i ] ) ) {
					$interleaved[] = $block[ $i ];
				}
			}
		}
		$ec_all = array();
		foreach ( $blocks as $block ) {
			$ec_all[] = self::rs_encode( $block, $ec_len );
		}
		for ( $i = 0; $i < $ec_len; $i++ ) {
			foreach ( $ec_all as $ec ) {
				$interleaved[] = $ec[ $i ];
			}
		}

		$this->build_matrix( $version, $interleaved );
	}

	/* --------------------------- Reed–Solomon --------------------------- */

	private static function gf_tables(): array {
		static $exp = null, $log = null;
		if ( null !== $exp ) {
			return array( $exp, $log );
		}
		$exp = array_fill( 0, 512, 0 );
		$log = array_fill( 0, 256, 0 );
		$x   = 1;
		for ( $i = 0; $i < 255; $i++ ) {
			$exp[ $i ] = $x;
			$log[ $x ] = $i;
			$x        <<= 1;
			if ( $x & 0x100 ) {
				$x ^= 0x11d;
			}
		}
		for ( $i = 255; $i < 512; $i++ ) {
			$exp[ $i ] = $exp[ $i - 255 ];
		}
		return array( $exp, $log );
	}

	private static function gf_mul( int $a, int $b ): int {
		list( $exp, $log ) = self::gf_tables();
		if ( 0 === $a || 0 === $b ) {
			return 0;
		}
		return $exp[ $log[ $a ] + $log[ $b ] ];
	}

	private static function rs_encode( array $data, int $ec_len ): array {
		list( $exp, $log ) = self::gf_tables();

		// Generator polynomial of degree $ec_len.
		$gen = array( 1 );
		for ( $i = 0; $i < $ec_len; $i++ ) {
			$next = array_fill( 0, count( $gen ) + 1, 0 );
			for ( $j = 0; $j < count( $gen ); $j++ ) {
				$next[ $j ]     ^= self::gf_mul( $gen[ $j ], $exp[ $i ] );
				$next[ $j + 1 ] ^= $gen[ $j ];
			}
			$gen = $next;
		}
		// $gen is little-endian (constant term first); flip to big-endian
		// so that $gen[0] is the leading x^ec_len coefficient.
		$gen = array_reverse( $gen );

		$res = array_fill( 0, $ec_len, 0 );
		foreach ( $data as $byte ) {
			$factor = $byte ^ $res[0];
			array_shift( $res );
			$res[] = 0;
			for ( $j = 0; $j < $ec_len; $j++ ) {
				$res[ $j ] ^= self::gf_mul( $gen[ $j + 1 ] ?? 0, $factor );
			}
		}
		return $res;
	}

	/* ----------------------------- Matrix ------------------------------- */

	private function build_matrix( int $version, array $codewords ): void {
		$n            = 17 + 4 * $version;
		$this->size   = $n;
		$m            = array_fill( 0, $n, array_fill( 0, $n, 0 ) );   // value
		$reserved     = array_fill( 0, $n, array_fill( 0, $n, false ) );

		$set = function ( int $y, int $x, int $v ) use ( &$m, &$reserved ) {
			$m[ $y ][ $x ]        = $v;
			$reserved[ $y ][ $x ] = true;
		};

		// Finder patterns + separators.
		$finder = function ( int $oy, int $ox ) use ( &$set, $n ) {
			for ( $y = -1; $y <= 7; $y++ ) {
				for ( $x = -1; $x <= 7; $x++ ) {
					$py = $oy + $y;
					$px = $ox + $x;
					if ( $py < 0 || $px < 0 || $py >= $n || $px >= $n ) {
						continue;
					}
					$v = 0;
					if ( $y >= 0 && $y <= 6 && $x >= 0 && $x <= 6 ) {
						$edge = ( 0 === $y || 6 === $y || 0 === $x || 6 === $x );
						$core = ( $y >= 2 && $y <= 4 && $x >= 2 && $x <= 4 );
						$v    = ( $edge || $core ) ? 1 : 0;
					}
					$set( $py, $px, $v );
				}
			}
		};
		$finder( 0, 0 );
		$finder( 0, $n - 7 );
		$finder( $n - 7, 0 );

		// Alignment patterns.
		$centers = self::ALIGN[ $version - 1 ] ?? array();
		foreach ( $centers as $cy ) {
			foreach ( $centers as $cx ) {
				if ( ( $cy <= 8 && $cx <= 8 ) || ( $cy <= 8 && $cx >= $n - 9 ) || ( $cy >= $n - 9 && $cx <= 8 ) ) {
					continue;
				}
				for ( $y = -2; $y <= 2; $y++ ) {
					for ( $x = -2; $x <= 2; $x++ ) {
						$v = ( max( abs( $y ), abs( $x ) ) !== 1 ) ? 1 : 0;
						$set( $cy + $y, $cx + $x, $v );
					}
				}
			}
		}

		// Timing patterns.
		for ( $i = 8; $i < $n - 8; $i++ ) {
			$v = ( $i % 2 === 0 ) ? 1 : 0;
			$set( 6, $i, $v );
			$set( $i, 6, $v );
		}

		// Dark module.
		$set( $n - 8, 8, 1 );

		// Reserve format info areas.
		for ( $i = 0; $i <= 8; $i++ ) {
			if ( $i !== 6 ) {
				$set( $i, 8, 0 );
				$set( 8, $i, 0 );
			}
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$set( 8, $n - 1 - $i, 0 );
			$set( $n - 1 - $i, 8, 0 );
		}
		$set( 7, 8, 0 );
		$set( 8, $n - 8, 0 );

		// Data placement (skips column 6).
		$bitstream = '';
		foreach ( $codewords as $cw ) {
			$bitstream .= str_pad( decbin( $cw ), 8, '0', STR_PAD_LEFT );
		}
		$bitpos = 0;
		$total_bits = strlen( $bitstream );
		$col = $n - 1;
		$up  = true;
		while ( $col > 0 ) {
			if ( 6 === $col ) {
				$col--;
			}
			for ( $i = 0; $i < $n; $i++ ) {
				$y = $up ? $n - 1 - $i : $i;
				for ( $dx = 0; $dx < 2; $dx++ ) {
					$x = $col - $dx;
					if ( $reserved[ $y ][ $x ] ) {
						continue;
					}
					$bit = 0;
					if ( $bitpos < $total_bits ) {
						$bit = (int) $bitstream[ $bitpos ];
						$bitpos++;
					}
					$m[ $y ][ $x ] = $bit;
				}
			}
			$up  = ! $up;
			$col -= 2;
		}

		// Format info: try all 8 masks, pick best penalty.
		$best_mask = 0;
		$best_penalty = PHP_INT_MAX;
		for ( $mask = 0; $mask < 8; $mask++ ) {
			$trial = $this->apply_mask( $m, $reserved, $mask );
			$this->draw_format( $trial, $mask );
			$p = self::penalty( $trial );
			if ( $p < $best_penalty ) {
				$best_penalty = $p;
				$best_mask    = $mask;
			}
		}

		$this->matrix = $this->apply_mask( $m, $reserved, $best_mask );
		$this->draw_format( $this->matrix, $best_mask );
	}

	private function apply_mask( array $m, array $reserved, int $mask ): array {
		$n = $this->size;
		for ( $y = 0; $y < $n; $y++ ) {
			for ( $x = 0; $x < $n; $x++ ) {
				if ( $reserved[ $y ][ $x ] ) {
					continue;
				}
				if ( self::mask_bit( $mask, $y, $x ) ) {
					$m[ $y ][ $x ] ^= 1;
				}
			}
		}
		return $m;
	}

	private static function mask_bit( int $mask, int $y, int $x ): bool {
		switch ( $mask ) {
			case 0: return 0 === ( $x + $y ) % 2;
			case 1: return 0 === $y % 2;
			case 2: return 0 === $x % 3;
			case 3: return 0 === ( $x + $y ) % 3;
			case 4: return 0 === ( (int) floor( $y / 2 ) + (int) floor( $x / 3 ) ) % 2;
			case 5: return 0 === ( $x * $y ) % 2 + ( $x * $y ) % 3;
			case 6: return 0 === ( ( $x * $y ) % 2 + ( $x * $y ) % 3 ) % 2;
			default: return 0 === ( ( $x * $y ) % 3 + ( $x + $y ) % 2 ) % 2;
		}
	}

	private function draw_format( array &$m, int $mask ): void {
		// EC level M = 00, data = mask.
		$data = ( 0b00 << 3 ) | $mask;
		$rem  = $data;
		for ( $i = 0; $i < 10; $i++ ) {
			$rem = ( $rem << 1 ) ^ ( ( $rem >> 9 ) & 1 ) * 0x537;
		}
		$bits = ( ( $data << 10 ) | $rem ) ^ 0x5412;

		$n = $this->size;
		// Vertical strip: bits 0-5 at (i,8), bits 6-7 at (i+1,8), bits 8-14 at (n-15+i,8).
		for ( $i = 0; $i < 15; $i++ ) {
			$bit = ( $bits >> $i ) & 1;
			if ( $i < 6 ) {
				$m[ $i ][ 8 ] = $bit;
			} elseif ( $i < 8 ) {
				$m[ $i + 1 ][ 8 ] = $bit;
			} else {
				$m[ $n - 15 + $i ][ 8 ] = $bit;
			}
		}
		// Horizontal strip: bits 0-7 at (8,n-1-i), bit 8 at (8,7), bits 9-14 at (8,14-i).
		for ( $i = 0; $i < 15; $i++ ) {
			$bit = ( $bits >> $i ) & 1;
			if ( $i < 8 ) {
				$m[ 8 ][ $n - 1 - $i ] = $bit;
			} elseif ( 8 === $i ) {
				$m[ 8 ][ 7 ] = $bit;
			} else {
				$m[ 8 ][ 14 - $i ] = $bit;
			}
		}
		$m[ $n - 8 ][ 8 ] = 1;
	}

	private static function penalty( array $m ): int {
		$n     = count( $m );
		$score = 0;

		// Rule 1: runs of same colour >= 5.
		for ( $y = 0; $y < $n; $y++ ) {
			$run = 1;
			for ( $x = 1; $x < $n; $x++ ) {
				if ( $m[ $y ][ $x ] === $m[ $y ][ $x - 1 ] ) {
					$run++;
					if ( 5 === $run ) {
						$score += 3;
					} elseif ( $run > 5 ) {
						$score++;
					}
				} else {
					$run = 1;
				}
			}
		}
		for ( $x = 0; $x < $n; $x++ ) {
			$run = 1;
			for ( $y = 1; $y < $n; $y++ ) {
				if ( $m[ $y ][ $x ] === $m[ $y - 1 ][ $x ] ) {
					$run++;
					if ( 5 === $run ) {
						$score += 3;
					} elseif ( $run > 5 ) {
						$score++;
					}
				} else {
					$run = 1;
				}
			}
		}

		// Rule 2: 2x2 blocks.
		for ( $y = 0; $y < $n - 1; $y++ ) {
			for ( $x = 0; $x < $n - 1; $x++ ) {
				$v = $m[ $y ][ $x ];
				if ( $v === $m[ $y ][ $x + 1 ] && $v === $m[ $y + 1 ][ $x ] && $v === $m[ $y + 1 ][ $x + 1 ] ) {
					$score += 3;
				}
			}
		}

		// Rule 4: dark ratio.
		$dark = 0;
		for ( $y = 0; $y < $n; $y++ ) {
			for ( $x = 0; $x < $n; $x++ ) {
				$dark += $m[ $y ][ $x ];
			}
		}
		$percent = $dark * 100 / ( $n * $n );
		$score  += 10 * (int) ( abs( $percent - 50 ) / 5 );

		return $score;
	}
}
