<?php
/**
 * REST: /auth/login, /auth/me, /auth/logout.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Api_Auth {

	public function register_routes(): void {
		register_rest_route(
			'bmw-marathon/v1',
			'/auth/login',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'login' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'username' => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_user' ),
					'password' => array( 'required' => true, 'type' => 'string' ),
				),
			)
		);
		register_rest_route(
			'bmw-marathon/v1',
			'/auth/me',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'me' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			'bmw-marathon/v1',
			'/auth/logout',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'logout' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
	}

	public function can_manage(): bool {
		return is_user_logged_in() || (bool) BMW_Api_Auth::user_from_request();
	}

	public static function user_from_request(): ?WP_User {
		$header = isset( $_SERVER['HTTP_AUTHORIZATION'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_AUTHORIZATION'] ) ) : '';
		if ( '' === $header && isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			$header = sanitize_text_field( wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) );
		}
		if ( ! preg_match( '/^Bearer\s+(.+)$/i', $header, $m ) ) {
			return null;
		}
		return BMW_Token::verify( trim( $m[1] ) );
	}

	private function user_payload( WP_User $user ): array {
		$caps = array();
		foreach ( BMW_Roles::CAPS as $cap ) {
			if ( user_can( $user, $cap ) ) {
				$caps[] = $cap;
			}
		}
		return array(
			'id'           => $user->ID,
			'name'         => $user->display_name,
			'email'        => $user->user_email,
			'roles'        => array_values( $user->roles ),
			'capabilities' => $caps,
		);
	}

	public function login( WP_REST_Request $request ) {
		$username = (string) $request->get_param( 'username' );
		$password = (string) $request->get_param( 'password' );

		// Basic brute-force throttle per username+IP.
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$bucket = 'bmw_login_' . md5( $username . '|' . $ip );
		$tries  = (int) get_transient( $bucket );
		if ( $tries >= 8 ) {
			return new WP_Error( 'bmw_rate_limited', __( 'Too many login attempts. Try again later.', 'bmw-marathon' ), array( 'status' => 429 ) );
		}

		$user = wp_authenticate( $username, $password );
		if ( is_wp_error( $user ) ) {
			set_transient( $bucket, $tries + 1, 15 * MINUTE_IN_SECONDS );
			return new WP_Error( 'bmw_invalid_credentials', __( 'Invalid username or password.', 'bmw-marathon' ), array( 'status' => 401 ) );
		}
		delete_transient( $bucket );

		$has_bmw_cap = false;
		foreach ( BMW_Roles::CAPS as $cap ) {
			if ( user_can( $user, $cap ) ) {
				$has_bmw_cap = true;
				break;
			}
		}
		if ( ! $has_bmw_cap ) {
			return new WP_Error( 'rest_forbidden', __( 'This account has no marathon admin role.', 'bmw-marathon' ), array( 'status' => 403 ) );
		}

		$signed = BMW_Token::sign( array( 'uid' => $user->ID ) );
		BMW_Database::audit( $user->ID, 'admin_login', 'user', $user->ID, $ip );

		return rest_ensure_response(
			array(
				'token'      => $signed['token'],
				'expires_in' => $signed['expires_in'],
				'user'       => $this->user_payload( $user ),
			)
		);
	}

	public function me( WP_REST_Request $request ) {
		$user = BMW_Api_Auth::user_from_request();
		if ( ! $user ) {
			return new WP_Error( 'rest_not_logged_in', __( 'Invalid or expired token.', 'bmw-marathon' ), array( 'status' => 401 ) );
		}
		return rest_ensure_response( $this->user_payload( $user ) );
	}

	public function logout( WP_REST_Request $request ) {
		$user = BMW_Api_Auth::user_from_request();
		if ( $user ) {
			BMW_Database::audit( $user->ID, 'admin_logout', 'user', $user->ID, '' );
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}
}
