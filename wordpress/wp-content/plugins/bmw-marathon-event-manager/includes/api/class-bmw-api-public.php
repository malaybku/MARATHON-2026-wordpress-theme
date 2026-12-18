<?php
/**
 * REST: public endpoints — event, settings, route, categories, gallery,
 * registration, scanned-form download and verification.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Api_Public {

	public function register_routes(): void {
		$ns = 'bmw-marathon/v1';

		register_rest_route( $ns, '/event', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_event' ),
			'permission_callback' => '__return_true',
		) );
		register_rest_route( $ns, '/event/settings', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_settings' ),
			'permission_callback' => '__return_true',
		) );
		register_rest_route( $ns, '/route', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_route' ),
			'permission_callback' => '__return_true',
		) );
		register_rest_route( $ns, '/categories', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_categories' ),
			'permission_callback' => '__return_true',
		) );
		register_rest_route( $ns, '/gallery', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_gallery' ),
			'permission_callback' => '__return_true',
			'args'                => array(
				'per_page' => array( 'type' => 'integer', 'default' => 60, 'sanitize_callback' => 'absint' ),
			),
		) );
		register_rest_route( $ns, '/registration', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'create_registration' ),
			'permission_callback' => '__return_true',
		) );
		register_rest_route( $ns, '/registration/verify/(?P<registration_id>[A-Za-z0-9\-]+)', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'verify' ),
			'permission_callback' => '__return_true',
		) );
		register_rest_route( $ns, '/registration/download-form', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'download_form' ),
			'permission_callback' => '__return_true',
			'args'                => array(
				'format' => array( 'type' => 'string', 'default' => 'docx', 'enum' => array( 'docx', 'html' ) ),
			),
		) );
		register_rest_route( $ns, '/registration/receipt/(?P<registration_id>[A-Za-z0-9\-]+)', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'receipt' ),
			'permission_callback' => '__return_true',
			'args'                => array(
				'format' => array( 'type' => 'string', 'default' => 'pdf', 'enum' => array( 'pdf', 'html' ) ),
			),
		) );
	}

	/* ----------------------------------------------------------------- */

	private function plugin(): BMW_Plugin {
		return bmw_marathon();
	}

	public function get_event() {
		global $wpdb;
		$row = $wpdb->get_row( 'SELECT * FROM ' . BMW_Database::table( 'events' ) . ' ORDER BY event_year DESC, id DESC LIMIT 1' );
		if ( ! $row ) {
			return new WP_Error( 'rest_not_found', __( 'No event configured yet.', 'bmw-marathon' ), array( 'status' => 404 ) );
		}
		$s = $this->plugin()->settings->get( 'event', array() );
		return rest_ensure_response( array(
			'id'                  => (int) $row->id,
			'event_name'          => $row->event_name,
			'event_year'          => (int) $row->event_year,
			'event_date'          => $row->event_date,
			'reporting_time'      => $row->reporting_time ?: ( $s['reporting_time'] ?? '' ),
			'start_time'          => $row->start_time ?: ( $s['start_time'] ?? '' ),
			'start_location'      => $row->start_location ?: ( $s['start_location'] ?? '' ),
			'finish_location'     => $row->finish_location ?: ( $s['finish_location'] ?? '' ),
			'event_description'   => $row->event_description,
			'registration_open'   => $row->registration_open,
			'registration_close'  => $row->registration_close,
			'minimum_age'         => (int) $row->minimum_age,
			'registration_fee'    => (float) $row->registration_fee,
			'event_status'        => $row->event_status,
		) );
	}

	public function get_settings() {
		$plugin = $this->plugin();
		$event  = $this->get_event();
		$event_data = is_wp_error( $event ) ? null : $event->get_data();

		$settings = $plugin->settings->all();
		$logo_id  = (int) $plugin->settings->get( 'branding.logo_attachment_id', 0 );

		$logo_url = (string) $settings['branding']['logo_url'];
		if ( '' === $logo_url && $logo_id ) {
			$logo_url = (string) wp_get_attachment_url( $logo_id );
		}
		if ( '' === $logo_url ) {
			$fallback = glob( BMW_MARATHON_PATH . 'assets/img/logo.*' );
			if ( $fallback ) {
				$logo_url = BMW_MARATHON_URL . 'assets/img/' . basename( $fallback[0] );
			}
		}

		return rest_ensure_response( array(
			'event'        => $event_data,
			'branding'     => array(
				'organizer_name'  => $settings['branding']['organizer_name'],
				'tagline'         => $settings['branding']['tagline'],
				'about_bengali'   => $settings['branding']['about_bengali'],
				'logo_url'        => $logo_url,
				'hero_banner_url' => $settings['branding']['hero_banner_url'],
			),
			'contact'      => $settings['contact'],
			'form'         => array(
				'declaration_bengali'      => $settings['form']['declaration_bengali'],
				'guardian_consent_bengali' => $settings['form']['guardian_consent_bengali'],
			),
			'registration' => array(
				'online_enabled'       => (bool) $settings['registration']['online_enabled'],
				'offline_form_enabled' => (bool) $settings['registration']['offline_form_enabled'],
				'tshirt_sizes'         => array_values( (array) $settings['registration']['tshirt_sizes'] ),
				'id_prefix'            => $settings['registration']['id_prefix'],
				'bib_prefix'           => $settings['registration']['bib_prefix'],
				'bib_start_number'     => (int) $settings['registration']['bib_start_number'],
				'is_provisional_route' => (bool) $settings['registration']['is_provisional_route'],
				'route_distance_km'    => (float) $settings['registration']['route_distance_km'],
			),
		) );
	}

	public function get_route() {
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT id, location_name, latitude, longitude, sequence_order, description, is_start, is_finish FROM '
			. BMW_Database::table( 'routes' ) . ' WHERE is_active = 1 ORDER BY sequence_order ASC'
		);
		return rest_ensure_response( array_map( fn( $r ) => array(
			'id'             => (int) $r->id,
			'location_name'  => $r->location_name,
			'latitude'       => (float) $r->latitude,
			'longitude'      => (float) $r->longitude,
			'sequence_order' => (int) $r->sequence_order,
			'description'    => (string) $r->description,
			'is_start'       => (bool) $r->is_start,
			'is_finish'      => (bool) $r->is_finish,
		), $rows ) );
	}

	public function get_categories() {
		return rest_ensure_response( array_map( fn( $c ) => (array) $c, BMW_Categories::all() ) );
	}

	public function get_gallery( WP_REST_Request $request ) {
		global $wpdb;
		$per_page = min( 100, max( 1, (int) $request->get_param( 'per_page' ) ) );
		$rows     = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT g.*, p.guid, p.post_title AS attachment_title FROM ' . BMW_Database::table( 'gallery' )
				. ' g LEFT JOIN ' . $wpdb->posts . ' p ON p.ID = g.image_id ORDER BY g.sort_order ASC, g.id DESC LIMIT %d',
				$per_page
			)
		);
		$out = array();
		foreach ( $rows as $row ) {
			$meta = wp_get_attachment_metadata( (int) $row->image_id );
			$url  = $row->guid ? (string) $row->guid : '';
			if ( '' === $url ) {
				continue;
			}
			$thumb = $url;
			if ( ! empty( $meta['sizes']['medium']['file'] ) ) {
				$dir   = trailingslashit( dirname( $meta['file'] ) );
				$base  = trailingslashit( wp_get_upload_dir()['baseurl'] );
				$thumb = $base . $dir . $meta['sizes']['medium']['file'];
			}
			$out[] = array(
				'id'        => (int) $row->id,
				'title'     => $row->title ?: ( $row->attachment_title ?? '' ),
				'category'  => $row->category,
				'url'       => $url,
				'thumbnail' => $thumb,
				'width'     => (int) ( $meta['width'] ?? 0 ),
				'height'    => (int) ( $meta['height'] ?? 0 ),
			);
		}
		return rest_ensure_response( $out );
	}

	/* ------------------------- Registration --------------------------- */

	private function rate_limited(): bool {
		$limit = (int) $this->plugin()->settings->get( 'security.rate_limit_per_hour', 10 );
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key   = 'bmw_rl_' . md5( $ip );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return true;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return false;
	}

	public function create_registration( WP_REST_Request $request ) {
		if ( $this->rate_limited() ) {
			return new WP_Error( 'bmw_rate_limited', __( 'Too many submissions from this network. Please try again later.', 'bmw-marathon' ), array( 'status' => 429 ) );
		}

		// Honeypot + timing guard.
		if ( '' !== (string) $request->get_param( 'website' ) ) {
			return new WP_Error( 'bmw_spam', __( 'Submission rejected.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}

		$raw = $request->get_param( 'data' );
		$data = is_string( $raw ) ? json_decode( $raw, true ) : ( is_array( $raw ) ? $raw : null );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'bmw_bad_request', __( 'Invalid registration payload.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}

		$files = array();
		foreach ( array( 'photo', 'scanned_form', 'age_proof', 'guardian_id' ) as $slot ) {
			$file = $request->get_file_params()[ $slot ] ?? null;
			if ( $file && is_array( $file ) ) {
				$files[ $slot ] = $file;
			}
		}

		$online = ( 'offline' !== ( $data['method'] ?? 'online' ) );
		$result = $this->plugin()->registrations->create( $data, $files, $online );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return new WP_REST_Response( $result, 201 );
	}

	public function verify( WP_REST_Request $request ) {
		$registration_id = sanitize_text_field( $request->get_param( 'registration_id' ) );
		$participant     = $this->plugin()->registrations->find_participant_by_registration( $registration_id );
		if ( ! $participant ) {
			return new WP_Error( 'rest_not_found', __( 'Registration not found.', 'bmw-marathon' ), array( 'status' => 404 ) );
		}
		$event = $this->plugin()->registrations->get_event( (int) $participant->event_id );
		return rest_ensure_response( array(
			'valid'               => true,
			'registration_id'     => $participant->registration_id,
			'bib_number'          => $participant->bib_number ?: null,
			'participant_name'    => $participant->full_name,
			'race_category'       => $participant->race_category,
			'registration_status' => $participant->registration_status,
			'payment_status'      => $participant->payment_status,
			'event_name'          => $event ? $event->event_name : '',
			'event_date'          => $event ? $event->event_date : '',
			'registered_at'       => $participant->created_at,
		) );
	}

	public function download_form( WP_REST_Request $request ) {
		// An officially-uploaded file takes precedence.
		$attachment_id = (int) $this->plugin()->settings->get( 'form.official_form_attachment_id', 0 );
		if ( $attachment_id && ( $path = get_attached_file( $attachment_id ) ) && file_exists( $path ) ) {
			$mime = get_post_mime_type( $attachment_id );
			nocache_headers();
			header( 'Content-Type: ' . $mime );
			header( 'Content-Length: ' . filesize( $path ) );
			header( 'Content-Disposition: attachment; filename="MARATHON-2026-registration-form.' . pathinfo( $path, PATHINFO_EXTENSION ) . '"' );
			readfile( $path );
			exit;
		}

		$format = $request->get_param( 'format' );
		$forms  = new BMW_Forms( $this->plugin()->settings );
		nocache_headers();
		if ( 'html' === $format ) {
			header( 'Content-Type: text/html; charset=UTF-8' );
			echo $forms->render_html();
			exit;
		}
		$docx = $forms->docx();
		if ( '' === $docx ) {
			header( 'Content-Type: text/html; charset=UTF-8' );
			echo $forms->render_html();
			exit;
		}
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document' );
		header( 'Content-Length: ' . strlen( $docx ) );
		header( 'Content-Disposition: attachment; filename="MARATHON-2026-registration-form.docx"' );
		echo $docx;
		exit;
	}

	public function receipt( WP_REST_Request $request ) {
		$registration_id = sanitize_text_field( $request->get_param( 'registration_id' ) );
		$participant     = $this->plugin()->registrations->find_participant_by_registration( $registration_id );
		if ( ! $participant ) {
			return new WP_Error( 'rest_not_found', __( 'Registration not found.', 'bmw-marathon' ), array( 'status' => 404 ) );
		}
		$receipts = $this->plugin()->receipts;
		$receipt  = $receipts->issue( (int) $participant->id );
		if ( $receipt ) {
			$participant->receipt_number = $receipt->receipt_number;
		}
		nocache_headers();
		if ( 'html' === $request->get_param( 'format' ) ) {
			header( 'Content-Type: text/html; charset=UTF-8' );
			echo $receipts->render_html( $participant );
			exit;
		}
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="receipt-' . $participant->registration_id . '.pdf"' );
		echo $receipts->pdf( $participant );
		exit;
	}
}
