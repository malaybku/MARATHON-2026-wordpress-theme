<?php
/**
 * Private document storage: files live outside the public uploads URL.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Document_Store {

	public BMW_Settings $settings;

	private const ALLOWED = array(
		'pdf'  => 'application/pdf',
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'png'  => 'image/png',
	);

	public function __construct( BMW_Settings $settings ) {
		$this->settings = $settings;
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
	}

	public static function register_cpt(): void {
		register_post_type(
			'bmw_gallery_image',
			array(
				'labels'       => array(
					'name'          => __( 'Gallery Images', 'bmw-marathon' ),
					'singular_name' => __( 'Gallery Image', 'bmw-marathon' ),
				),
				'public'       => false,
				'show_ui'      => false,
				'supports'     => array( 'title' ),
			)
		);
	}

	public static function prepare_storage(): void {
		$dir = self::base_dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return;
		}
		// Deny direct web access to everything inside the private folder.
		$htaccess = $dir . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			@file_put_contents( $htaccess, "Require all denied\nDeny from all\n" );
		}
		$index = $dir . '/index.php';
		if ( ! file_exists( $index ) ) {
			@file_put_contents( $index, "<?php // Silence is golden.\n" );
		}
	}

	public static function base_dir(): string {
		$uploads = wp_upload_dir();
		return trailingslashit( $uploads['basedir'] ) . 'bmw-private';
	}

	/**
	 * Persist a participant signature (data URL) as a private PNG; returns the stored path.
	 */
	public function store_signature( ?string $data_url ): ?string {
		if ( empty( $data_url ) || ! is_string( $data_url ) || 0 !== strpos( $data_url, 'data:image/png;base64,' ) ) {
			return null;
		}
		$binary = base64_decode( substr( $data_url, strlen( 'data:image/png;base64,' ) ), true );
		if ( false === $binary || strlen( $binary ) > 2 * MB_IN_BYTES ) {
			return null;
		}
		self::prepare_storage();
		$name    = 'sig-' . wp_generate_password( 24, false, false ) . '.png';
		$subdir  = trailingslashit( self::base_dir() ) . gmdate( 'Y/m' );
		wp_mkdir_p( $subdir );
		$path    = trailingslashit( $subdir ) . $name;
		if ( false === file_put_contents( $path, $binary ) ) {
			return null;
		}
		return $this->relative_path( $path );
	}

	public function save_upload( int $participant_id, string $type, array $file ) {
		if ( ! isset( $file['tmp_name'], $file['name'], $file['size'] ) ) {
			return new WP_Error( 'bmw_upload_invalid', __( 'Invalid file upload.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}
		if ( ! empty( $file['error'] ) ) {
			return new WP_Error( 'bmw_upload_error', __( 'The file could not be uploaded.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}

		$max_mb = 'scanned_form' === $type ? 10 : 5;
		if ( (int) $file['size'] > $max_mb * MB_IN_BYTES ) {
			return new WP_Error( 'bmw_upload_too_large', sprintf( __( 'File exceeds the %d MB limit.', 'bmw-marathon' ), $max_mb ), array( 'status' => 400 ) );
		}

		$ext = strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) );
		if ( ! isset( self::ALLOWED[ $ext ] ) ) {
			return new WP_Error( 'bmw_upload_type', __( 'Only PDF, JPG, JPEG and PNG files are allowed.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}

		$check = wp_check_filetype_and_ext( $file['tmp_name'], (string) $file['name'] );
		$mime  = $check['type'] ?: self::ALLOWED[ $ext ];
		if ( ! in_array( $mime, self::ALLOWED, true ) ) {
			return new WP_Error( 'bmw_upload_type', __( 'File content does not match an allowed type.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}

		self::prepare_storage();
		$subdir = trailingslashit( self::base_dir() ) . gmdate( 'Y/m' );
		if ( ! wp_mkdir_p( $subdir ) ) {
			return new WP_Error( 'bmw_storage', __( 'Could not create the private storage folder.', 'bmw-marathon' ), array( 'status' => 500 ) );
		}

		$stored_name = wp_generate_password( 28, false, false ) . '.' . $ext;
		$destination = trailingslashit( $subdir ) . $stored_name;

		if ( ! @move_uploaded_file( $file['tmp_name'], $destination ) && ! @rename( $file['tmp_name'], $destination ) ) {
			return new WP_Error( 'bmw_storage', __( 'Could not store the uploaded file.', 'bmw-marathon' ), array( 'status' => 500 ) );
		}
		@chmod( $destination, 0640 );

		global $wpdb;
		$ok = $wpdb->insert(
			BMW_Database::table( 'documents' ),
			array(
				'participant_id'       => $participant_id,
				'document_type'        => $type,
				'original_filename'    => sanitize_file_name( $file['name'] ),
				'private_storage_path' => $this->relative_path( $destination ),
				'mime_type'            => $mime,
				'file_size'            => (int) $file['size'],
				'uploaded_at'          => current_time( 'mysql' ),
				'uploaded_by'          => get_current_user_id(),
			)
		);
		if ( ! $ok ) {
			@unlink( $destination );
			return new WP_Error( 'bmw_storage', __( 'Could not record the uploaded file.', 'bmw-marathon' ), array( 'status' => 500 ) );
		}
		return (int) $wpdb->insert_id;
	}

	public function relative_path( string $absolute ): string {
		$uploads = wp_upload_dir();
		return str_replace( trailingslashit( $uploads['basedir'] ), '', $absolute );
	}

	public function absolute_path( string $relative ): string {
		$uploads = wp_upload_dir();
		return trailingslashit( $uploads['basedir'] ) . ltrim( $relative, '/' );
	}

	/**
	 * Stream a stored document after verifying the requester capability.
	 */
	public function serve( int $document_id ) {
		if ( ! current_user_can( 'bmw_manage_documents' ) && ! current_user_can( 'bmw_manage_participants' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You are not allowed to view documents.', 'bmw-marathon' ), array( 'status' => 403 ) );
		}
		global $wpdb;
		$doc = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . BMW_Database::table( 'documents' ) . ' WHERE id = %d', $document_id ) );
		if ( ! $doc ) {
			return new WP_Error( 'rest_not_found', __( 'Document not found.', 'bmw-marathon' ), array( 'status' => 404 ) );
		}

		$path = $this->absolute_path( $doc->private_storage_path );
		if ( ! file_exists( $path ) ) {
			return new WP_Error( 'rest_not_found', __( 'File is missing from storage.', 'bmw-marathon' ), array( 'status' => 404 ) );
		}

		BMW_Database::audit( get_current_user_id(), 'document_viewed', 'document', $document_id, $doc->document_type );

		nocache_headers();
		header( 'Content-Type: ' . $doc->mime_type );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'Content-Disposition: inline; filename="' . rawurlencode( $doc->original_filename ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $path );
		exit;
	}

	public function delete_for_participant( int $participant_id ): void {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . BMW_Database::table( 'documents' ) . ' WHERE participant_id = %d', $participant_id ) );
		foreach ( $rows as $row ) {
			$path = $this->absolute_path( $row->private_storage_path );
			if ( file_exists( $path ) ) {
				@unlink( $path );
			}
		}
		$wpdb->delete( BMW_Database::table( 'documents' ), array( 'participant_id' => $participant_id ) );
	}
}
