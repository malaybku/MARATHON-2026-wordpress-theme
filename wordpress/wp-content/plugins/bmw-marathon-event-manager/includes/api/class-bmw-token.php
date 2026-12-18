<?php
/**
 * REST auth: issue/verify HMAC-signed tokens for the Next.js admin.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Token {

	private static function secret(): string {
		if ( defined( 'BMW_AUTH_SECRET' ) && BMW_AUTH_SECRET ) {
			return BMW_AUTH_SECRET;
		}
		return wp_salt( 'auth' );
	}

	public static function sign( array $payload ): array {
		$payload['iat'] = time();
		$payload['exp'] = time() + (int) bmw_marathon()->settings->get( 'security.auth_token_lifetime', 3600 );
		$body           = self::b64( wp_json_encode( $payload ) );
		$sig            = self::b64( hash_hmac( 'sha256', $body, self::secret(), true ) );
		return array(
			'token'      => $body . '.' . $sig,
			'expires_in' => $payload['exp'] - $payload['iat'],
		);
	}

	public static function verify( string $token ): ?WP_User {
		$parts = explode( '.', $token );
		if ( 2 !== count( $parts ) ) {
			return null;
		}
		list( $body, $sig ) = $parts;
		$expected = self::b64( hash_hmac( 'sha256', $body, self::secret(), true ) );
		if ( ! hash_equals( $expected, $sig ) ) {
			return null;
		}
		$payload = json_decode( self::unb64( $body ), true );
		if ( ! is_array( $payload ) || empty( $payload['uid'] ) ) {
			return null;
		}
		if ( empty( $payload['exp'] ) || $payload['exp'] < time() ) {
			return null;
		}
		$user = get_user_by( 'id', (int) $payload['uid'] );
		if ( ! $user ) {
			return null;
		}
		return $user;
	}

	private static function b64( string $raw ): string {
		return rtrim( strtr( base64_encode( $raw ), '+/', '-_' ), '=' );
	}

	private static function unb64( string $b64 ): string {
		return (string) base64_decode( strtr( $b64, '-_', '+/' ) . str_repeat( '=', ( 4 - strlen( $b64 ) % 4 ) % 4 ), true );
	}
}
