<?php
/**
 * Minimal PDF 1.4 writer (A4, Helvetica core fonts) — no external libraries.
 * Text is limited to Latin-1/WinAnsi; Bengali content uses the HTML print
 * receipt (see BMW_Receipts::render_html) which browsers print to PDF.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_PDF {

	private const PAGE_W = 595.28;
	private const PAGE_H = 841.89;

	private array $pages = array();
	private string $current = '';
	private float $y = 0;
	private float $x = 0;
	private string $font = 'F1';
	private float $font_size = 10;
	private array $colors = array( 0, 0, 0 );

	public function __construct() {
		$this->new_page();
	}

	public function new_page(): void {
		if ( '' !== $this->current ) {
			$this->pages[] = $this->current;
		}
		$this->current = '';
	}

	public function set_font( string $name, float $size ): void {
		$map         = array(
			'regular' => 'F1',
			'bold'    => 'F2',
			'italic'  => 'F3',
		);
		$this->font  = $map[ $name ] ?? 'F1';
		$this->font_size = $size;
	}

	public function set_color( float $r, float $g, float $b ): void {
		$this->colors = array( $r, $g, $b );
	}

	public function text( float $x, float $y, string $text ): void {
		list( $r, $g, $b ) = $this->colors;
		$this->current    .= sprintf(
			"BT /%s %.1f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET\n",
			$this->font,
			$this->font_size,
			$r,
			$g,
			$b,
			$x,
			self::PAGE_H - $y,
			$this->escape( $text )
		);
	}

	public function rect( float $x, float $y, float $w, float $h, bool $fill = false ): void {
		list( $r, $g, $b ) = $this->colors;
		$this->current .= sprintf(
			"%.3f %.3f %.3f %s %.2f %.2f %.2f %.2f re %s\n",
			$r,
			$g,
			$b,
			$fill ? '' : '0.8 w',
			$x,
			self::PAGE_H - $y - $h,
			$w,
			$h,
			$fill ? 'f' : 'S'
		);
	}

	public function line( float $x1, float $y1, float $x2, float $y2 ): void {
		list( $r, $g, $b ) = $this->colors;
		$this->current .= sprintf(
			"%.3f %.3f %.3f rg 0.8 w %.2f %.2f m %.2f %.2f l S\n",
			$r,
			$g,
			$b,
			$x1,
			self::PAGE_H - $y1,
			$x2,
			self::PAGE_H - $y2
		);
	}

	/** Draw a QR matrix (array of rows of 0/1) as black squares. */
	public function qr_matrix( float $x, float $y, array $matrix, float $module = 2 ): void {
		$this->current .= "0 0 0 rg\n";
		$n = count( $matrix );
		for ( $row = 0; $row < $n; $row++ ) {
			$run_start = null;
			for ( $col = 0; $col <= $n; $col++ ) {
				$dark = ( $col < $n && $matrix[ $row ][ $col ] );
				if ( $dark && null === $run_start ) {
					$run_start = $col;
				}
				if ( ! $dark && null !== $run_start ) {
					$px = $x + $run_start * $module;
					$py = self::PAGE_H - $y - ( $row + 1 ) * $module;
					$this->current .= sprintf( "%.2f %.2f %.2f %.2f re f\n", $px, $py, ( $col - $run_start ) * $module, $module );
					$run_start = null;
				}
			}
		}
		list( $r, $g, $b ) = $this->colors;
		$this->current .= sprintf( "%.3f %.3f %.3f rg\n", $r, $g, $b );
	}

	public function output(): string {
		$this->pages[] = $this->current;

		$n_pages = count( $this->pages );
		// Contiguous ids: catalog 1, page tree 2, then per page (content, page),
		// then the three core fonts.
		$objects = array();
		for ( $i = 0; $i < $n_pages; $i++ ) {
			$content_id = 3 + 2 * $i;
			$page_id    = 4 + 2 * $i;
			$content    = $this->pages[ $i ];

			$objects[ $content_id ] = "<< /Length " . strlen( $content ) . " >>\nstream\n" . $content . "endstream";
			$objects[ $page_id ]    = sprintf(
				"<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 %d 0 R /F2 %d 0 R /F3 %d 0 R >> >> /Contents %d 0 R >>",
				self::PAGE_W,
				self::PAGE_H,
				3 + 2 * $n_pages,
				4 + 2 * $n_pages,
				5 + 2 * $n_pages,
				$content_id
			);
		}

		$kids = implode( ' ', array_map( fn( $i ) => ( 4 + 2 * $i ) . ' 0 R', range( 0, $n_pages - 1 ) ) );
		$objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
		$objects[2] = "<< /Type /Pages /Kids [ $kids ] /Count $n_pages >>";

		$font_base = 3 + 2 * $n_pages;
		$objects[ $font_base ]     = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
		$objects[ $font_base + 1 ] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";
		$objects[ $font_base + 2 ] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>";

		ksort( $objects );

		$pdf     = "%PDF-1.4\n";
		$offsets = array();
		foreach ( $objects as $id => $body ) {
			$offsets[ $id ] = strlen( $pdf );
			$pdf           .= "$id 0 obj\n$body\nendobj\n";
		}
		$xref_pos = strlen( $pdf );
		$count    = count( $objects ) + 1;
		$pdf     .= "xref\n0 $count\n0000000000 65535 f \n";
		for ( $i = 1; $i < $count; $i++ ) {
			$pdf .= sprintf( "%010d 00000 n \n", $offsets[ $i ] );
		}
		$pdf .= "trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xref_pos\n%%EOF";
		return $pdf;
	}

	private function escape( string $text ): string {
		$text = iconv( 'UTF-8', 'CP1252//TRANSLIT//IGNORE', $text );
		if ( false === $text ) {
			$text = '';
		}
		return str_replace( array( '\\', '(', ')', "\r", "\n" ), array( '\\\\', '\\(', '\\)', '', '' ), $text );
	}

	public static function text_width( string $text, float $size ): float {
		// Rough Helvetica estimate for layout centering.
		return strlen( $text ) * $size * 0.5;
	}
}
