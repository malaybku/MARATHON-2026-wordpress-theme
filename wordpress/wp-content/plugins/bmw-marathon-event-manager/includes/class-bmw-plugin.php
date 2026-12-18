<?php
/**
 * Plugin bootstrap: loads modules and wires hooks.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

final class BMW_Plugin {

	private static ?BMW_Plugin $instance = null;

	public BMW_Settings $settings;
	public BMW_Document_Store $documents;
	public BMW_Registrations $registrations;
	public BMW_Receipts $receipts;
	public BMW_Reports $reports;

	public static function instance(): BMW_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		spl_autoload_register( array( $this, 'autoload' ) );

		$this->settings      = new BMW_Settings();
		$this->documents     = new BMW_Document_Store( $this->settings );
		$this->registrations = new BMW_Registrations( $this->settings, $this->documents );
		$this->receipts      = new BMW_Receipts( $this->settings, $this->documents );
		$this->reports       = new BMW_Reports();

		add_action( 'rest_api_init', array( $this, 'rest_api_init' ) );
		add_action( 'rest_api_init', array( $this, 'cors_headers' ), 15 );
		add_action( 'init', array( 'BMW_Categories', 'register_cpt' ) );
		add_action( 'init', array( 'BMW_Document_Store', 'register_cpt' ) );
		add_action( 'plugins_loaded', array( 'BMW_Roles', 'init' ) );
		add_action( 'admin_menu', array( 'BMW_Admin', 'init' ) );
		add_action( 'admin_enqueue_scripts', array( 'BMW_Admin', 'assets' ) );
		add_action( 'phpmailer_init', array( 'BMW_Mailer', 'configure_smtp' ) );
	}

	public static function activate(): void {
		BMW_Database::install();
		BMW_Roles::install();
		BMW_Settings::seed_defaults();
		BMW_Document_Store::prepare_storage();
		update_option( 'bmw_marathon_db_version', BMW_MARATHON_DB_VERSION );
		flush_rewrite_rules( false );
	}

	public static function deactivate(): void {
		flush_rewrite_rules( false );
	}

	private function autoload( string $class ): void {
		if ( 0 !== strpos( $class, 'BMW_' ) ) {
			return;
		}
		$slug = strtolower( str_replace( '_', '-', substr( $class, 4 ) ) );

		$paths = array(
			BMW_MARATHON_PATH . 'includes/class-' . $slug . '.php',
			BMW_MARATHON_PATH . 'includes/lib/class-' . $slug . '.php',
			BMW_MARATHON_PATH . 'includes/api/class-' . $slug . '.php',
			BMW_MARATHON_PATH . 'admin/class-' . $slug . '.php',
		);
		foreach ( $paths as $path ) {
			if ( file_exists( $path ) ) {
				require_once $path;
				return;
			}
		}
	}

	public function rest_api_init(): void {
		( new BMW_Api_Public() )->register_routes();
		( new BMW_Api_Admin() )->register_routes();
		( new BMW_Api_Auth() )->register_routes();
		( new BMW_Api_Files() )->register_routes();
	}

	/**
	 * Allow the configured frontend origin(s) to call the REST API.
	 */
	public function cors_headers(): void {
		$allowed = $this->settings->get( 'security.allowed_origins', '' );
		if ( '' === trim( (string) $allowed ) ) {
			return;
		}
		$origins = array_filter( array_map( 'trim', explode( "\n", (string) $allowed ) ) );
		$origin  = get_http_origin();
		if ( $origin && in_array( $origin, $origins, true ) ) {
			add_filter(
				'rest_pre_serve_request',
				function ( $served ) use ( $origin ) {
					header( 'Access-Control-Allow-Origin: ' . esc_url_raw( $origin ) );
					header( 'Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS' );
					header( 'Access-Control-Allow-Headers: Content-Type, Authorization' );
					header( 'Access-Control-Allow-Credentials: true' );
					return $served;
				}
			);
		}
	}
}
