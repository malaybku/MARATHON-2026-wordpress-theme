<?php
/**
 * REST: admin endpoints (dashboard, participants, documents, receipts,
 * reports, settings, gallery, bib assignment, export).
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Api_Admin {

	public function register_routes(): void {
		$ns = 'bmw-marathon/v1';

		register_rest_route( $ns, '/admin/dashboard', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'dashboard' ),
			'permission_callback' => array( $this, 'can_reports' ),
		) );
		register_rest_route( $ns, '/admin/participants', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'participants' ),
			'permission_callback' => array( $this, 'can_participants' ),
			'args'                => array(
				'search'         => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
				'status'         => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
				'payment_status' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
				'race_category'  => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
				'page'           => array( 'type' => 'integer', 'default' => 1, 'sanitize_callback' => 'absint' ),
				'per_page'       => array( 'type' => 'integer', 'default' => 20, 'sanitize_callback' => 'absint' ),
			),
		) );
		register_rest_route( $ns, '/admin/participants/(?P<id>\d+)', array(
			'methods'             => array( 'GET', 'PATCH' ),
			'callback'            => array( $this, 'participant' ),
			'permission_callback' => array( $this, 'can_participants' ),
		) );
		register_rest_route( $ns, '/admin/participants/(?P<id>\d+)/status', array(
			'methods'             => 'PATCH',
			'callback'            => array( $this, 'participant_status' ),
			'permission_callback' => array( $this, 'can_participants' ),
			'args'                => array(
				'status' => array( 'required' => true, 'type' => 'string', 'enum' => array( 'pending', 'approved', 'rejected' ) ),
			),
		) );
		register_rest_route( $ns, '/admin/documents', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'documents' ),
			'permission_callback' => array( $this, 'can_documents' ),
			'args'                => array(
				'document_type' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
				'search'        => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
			),
		) );
		register_rest_route( $ns, '/admin/receipts', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'receipts' ),
			'permission_callback' => array( $this, 'can_participants' ),
		) );
		register_rest_route( $ns, '/admin/reports', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'reports' ),
			'permission_callback' => array( $this, 'can_reports' ),
		) );
		register_rest_route( $ns, '/admin/settings', array(
			array(
				'methods'             => array( 'GET', 'PATCH' ),
				'callback'            => array( $this, 'settings' ),
				'permission_callback' => array( $this, 'can_settings' ),
			),
		) );
		register_rest_route( $ns, '/admin/gallery', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'gallery_add' ),
			'permission_callback' => array( $this, 'can_settings' ),
		) );
		register_rest_route( $ns, '/admin/gallery/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( $this, 'gallery_delete' ),
			'permission_callback' => array( $this, 'can_settings' ),
		) );
		register_rest_route( $ns, '/admin/bib/assign', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'bib_assign' ),
			'permission_callback' => array( $this, 'can_participants' ),
			'args'                => array(
				'participant_id' => array( 'required' => true, 'type' => 'integer', 'sanitize_callback' => 'absint' ),
				'bib_number'     => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
			),
		) );
		register_rest_route( $ns, '/admin/export', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'export' ),
			'permission_callback' => array( $this, 'can_reports' ),
			'args'                => array(
				'format' => array( 'type' => 'string', 'default' => 'csv', 'enum' => array( 'csv', 'excel', 'json' ) ),
			),
		) );
	}

	/* ------------------------- Permissions ---------------------------- */

	public function can_participants(): bool {
		return $this->has_token_cap( 'bmw_manage_participants' );
	}
	public function can_documents(): bool {
		return $this->has_token_cap( 'bmw_manage_documents' ) || $this->has_token_cap( 'bmw_manage_participants' );
	}
	public function can_reports(): bool {
		return $this->has_token_cap( 'bmw_manage_reports' );
	}
	public function can_settings(): bool {
		return $this->has_token_cap( 'bmw_manage_settings' );
	}

	private function has_token_cap( string $cap ): bool {
		if ( is_user_logged_in() && current_user_can( $cap ) ) {
			return true;
		}
		$user = BMW_Api_Auth::user_from_request();
		return $user && user_can( $user, $cap );
	}

	/* ---------------------------- Endpoints --------------------------- */

	public function dashboard() {
		return rest_ensure_response( bmw_marathon()->reports->dashboard() );
	}

	public function participants( WP_REST_Request $request ) {
		$result = bmw_marathon()->registrations->query_participants( array(
			'search'         => (string) $request->get_param( 'search' ),
			'status'         => (string) $request->get_param( 'status' ),
			'payment_status' => (string) $request->get_param( 'payment_status' ),
			'race_category'  => (string) $request->get_param( 'race_category' ),
			'page'           => (int) $request->get_param( 'page' ),
			'per_page'       => (int) $request->get_param( 'per_page' ),
		) );
		$items = array();
		foreach ( $result['items'] as $row ) {
			$items[] = $this->participant_payload( $row, false );
		}
		return rest_ensure_response( array(
			'items'    => $items,
			'total'    => $result['total'],
			'page'     => $result['page'],
			'per_page' => $result['per_page'],
		) );
	}

	public function participant( WP_REST_Request $request ) {
		$id          = (int) $request->get_param( 'id' );
		$participant = bmw_marathon()->registrations->get_participant( $id );
		if ( ! $participant ) {
			return new WP_Error( 'rest_not_found', __( 'Participant not found.', 'bmw-marathon' ), array( 'status' => 404 ) );
		}

		if ( 'PATCH' === $request->get_method() ) {
			global $wpdb;
			$table = BMW_Database::table( 'participants' );
			$updates = array( 'updated_at' => current_time( 'mysql' ) );

			if ( null !== $request->get_param( 'bib_number' ) ) {
				$bib = sanitize_text_field( (string) $request->get_param( 'bib_number' ) );
				if ( '' !== $bib ) {
					$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE bib_number = %s AND id <> %d", $bib, $id ) );
					if ( $existing ) {
						return new WP_Error( 'bmw_bib_taken', __( 'That BIB number is already assigned.', 'bmw-marathon' ), array( 'status' => 409 ) );
					}
				}
				$updates['bib_number'] = '' === $bib ? null : $bib;
			}
			if ( null !== $request->get_param( 'admin_remarks' ) ) {
				$updates['admin_remarks'] = sanitize_textarea_field( (string) $request->get_param( 'admin_remarks' ) );
			}
			if ( null !== $request->get_param( 'payment_status' ) ) {
				$payment = sanitize_key( (string) $request->get_param( 'payment_status' ) );
				if ( in_array( $payment, array( 'pending', 'completed', 'refunded' ), true ) ) {
					$updates['payment_status'] = $payment;
					if ( 'completed' === $payment ) {
						$wpdb->insert( BMW_Database::table( 'payments' ), array(
							'participant_id' => $id,
							'amount'         => (float) $participant->registration_fee,
							'payment_method' => 'manual',
							'payment_status' => 'completed',
							'paid_at'        => current_time( 'mysql' ),
							'created_at'     => current_time( 'mysql' ),
						) );
					}
				}
			}
			$editable = array( 'full_name', 'bib_name', 'email', 'mobile_number', 't_shirt_size', 'race_category_id' );
			foreach ( $editable as $field ) {
				if ( null !== $request->get_param( $field ) ) {
					$value = $request->get_param( $field );
					if ( 'race_category_id' === $field ) {
						$cat = BMW_Categories::get( (int) $value );
						if ( $cat ) {
							$updates['race_category_id'] = (int) $cat->id;
							$updates['race_category']    = $cat->name;
						}
						continue;
					}
					$updates[ $field ] = sanitize_text_field( (string) $value );
				}
			}

			$wpdb->update( $table, $updates, array( 'id' => $id ) );
			BMW_Audit::log( 'participant_updated', 'participant', $id, wp_json_encode( array_keys( $updates ) ) );
			$participant = bmw_marathon()->registrations->get_participant( $id );
		}

		return rest_ensure_response( $this->participant_payload( $participant, true ) );
	}

	public function participant_status( WP_REST_Request $request ) {
		global $wpdb;
		$id     = (int) $request->get_param( 'id' );
		$status = sanitize_key( (string) $request->get_param( 'status' ) );
		$participant = bmw_marathon()->registrations->get_participant( $id );
		if ( ! $participant ) {
			return new WP_Error( 'rest_not_found', __( 'Participant not found.', 'bmw-marathon' ), array( 'status' => 404 ) );
		}

		$bib = $participant->bib_number;
		if ( 'approved' === $status && '' === (string) $bib ) {
			$bib = bmw_marathon()->registrations->generate_bib_number( (int) $participant->event_id );
		}

		$wpdb->update(
			BMW_Database::table( 'participants' ),
			array(
				'registration_status' => $status,
				'bib_number'          => $bib,
				'updated_at'          => current_time( 'mysql' ),
			),
			array( 'id' => $id )
		);
		BMW_Audit::log( 'participant_status_' . $status, 'participant', $id, $participant->registration_id );
		return rest_ensure_response( array( 'ok' => true, 'bib_number' => $bib ) );
	}

	public function documents( WP_REST_Request $request ) {
		global $wpdb;
		$table = BMW_Database::table( 'documents' );
		$p     = BMW_Database::table( 'participants' );
		$where = array( '1=1' );
		$params = array();
		if ( $request->get_param( 'document_type' ) ) {
			$where[]  = 'd.document_type = %s';
			$params[] = (string) $request->get_param( 'document_type' );
		}
		if ( $request->get_param( 'search' ) ) {
			$like     = '%' . $wpdb->esc_like( (string) $request->get_param( 'search' ) ) . '%';
			$where[]  = '(p.full_name LIKE %s OR d.original_filename LIKE %s OR p.registration_id LIKE %s)';
			$params   = array_merge( $params, array( $like, $like, $like ) );
		}
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT d.id, d.document_type, d.original_filename, d.mime_type, d.file_size, d.uploaded_at, p.full_name AS participant_name, p.registration_id
				 FROM $table d LEFT JOIN $p p ON p.id = d.participant_id WHERE " . implode( ' AND ', $where ) . ' ORDER BY d.uploaded_at DESC LIMIT 200',
				$params
			)
		);
		return rest_ensure_response( array( 'items' => $rows ) );
	}

	public function receipts( WP_REST_Request $request ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT r.id, r.receipt_number, r.generated_at, p.registration_id, p.full_name FROM '
			. BMW_Database::table( 'receipts' ) . ' r LEFT JOIN ' . BMW_Database::table( 'participants' )
			. ' p ON p.id = r.participant_id ORDER BY r.generated_at DESC LIMIT 500'
		);
		return rest_ensure_response( array( 'items' => $rows ) );
	}

	public function reports() {
		return rest_ensure_response( bmw_marathon()->reports->dashboard() );
	}

	public function settings( WP_REST_Request $request ) {
		$plugin = bmw_marathon();
		if ( 'PATCH' === $request->get_method() ) {
			$body = $request->get_json_params();
			if ( ! is_array( $body ) ) {
				return new WP_Error( 'bmw_bad_request', __( 'Invalid settings payload.', 'bmw-marathon' ), array( 'status' => 400 ) );
			}
			unset( $body['email'], $body['security'] ); // Managed from wp-admin only.
			$plugin->settings->update( $body );
			BMW_Audit::log( 'settings_updated', 'settings', 0, '' );
		}
		return rest_ensure_response( $plugin->settings->all() );
	}

	public function gallery_add( WP_REST_Request $request ) {
		$file = $request->get_file_params()['image'] ?? null;
		$attachment_id = 0;
		if ( $file && is_array( $file ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$attachment_id = media_handle_upload( 'image', 0 );
			if ( is_wp_error( $attachment_id ) ) {
				return $attachment_id;
			}
		} elseif ( $request->get_param( 'attachment_id' ) ) {
			$attachment_id = (int) $request->get_param( 'attachment_id' );
		} else {
			return new WP_Error( 'bmw_bad_request', __( 'Provide an image upload or attachment_id.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}

		global $wpdb;
		$wpdb->insert( BMW_Database::table( 'gallery' ), array(
			'event_id'   => bmw_marathon()->registrations->current_event_id(),
			'image_id'   => $attachment_id,
			'title'      => sanitize_text_field( (string) $request->get_param( 'title' ) ),
			'category'   => sanitize_text_field( (string) $request->get_param( 'category' ) ),
			'sort_order' => (int) $request->get_param( 'sort_order' ),
			'created_at' => current_time( 'mysql' ),
		) );
		BMW_Audit::log( 'gallery_added', 'gallery', (int) $wpdb->insert_id, '' );
		return new WP_REST_Response( array( 'id' => (int) $wpdb->insert_id ), 201 );
	}

	public function gallery_delete( WP_REST_Request $request ) {
		global $wpdb;
		$id = (int) $request->get_param( 'id' );
		$wpdb->delete( BMW_Database::table( 'gallery' ), array( 'id' => $id ) );
		BMW_Audit::log( 'gallery_deleted', 'gallery', $id, '' );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	public function bib_assign( WP_REST_Request $request ) {
		global $wpdb;
		$id  = (int) $request->get_param( 'participant_id' );
		$participant = bmw_marathon()->registrations->get_participant( $id );
		if ( ! $participant ) {
			return new WP_Error( 'rest_not_found', __( 'Participant not found.', 'bmw-marathon' ), array( 'status' => 404 ) );
		}
		$bib = sanitize_text_field( (string) $request->get_param( 'bib_number' ) );
		if ( '' === $bib ) {
			$bib = bmw_marathon()->registrations->generate_bib_number( (int) $participant->event_id );
		} else {
			$existing = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . BMW_Database::table( 'participants' ) . ' WHERE bib_number = %s AND id <> %d', $bib, $id ) );
			if ( $existing ) {
				return new WP_Error( 'bmw_bib_taken', __( 'That BIB number is already assigned.', 'bmw-marathon' ), array( 'status' => 409 ) );
			}
		}
		$wpdb->update( BMW_Database::table( 'participants' ), array( 'bib_number' => $bib, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id ) );
		BMW_Audit::log( 'bib_assigned', 'participant', $id, $bib );
		return rest_ensure_response( array( 'ok' => true, 'bib_number' => $bib ) );
	}

	public function export( WP_REST_Request $request ) {
		$format  = (string) $request->get_param( 'format' );
		$filters = array(
			'search'         => (string) $request->get_param( 'search' ),
			'status'         => (string) $request->get_param( 'status' ),
			'payment_status' => (string) $request->get_param( 'payment_status' ),
			'race_category'  => (string) $request->get_param( 'race_category' ),
		);
		$content = bmw_marathon()->reports->export( $format, $filters );
		BMW_Audit::log( 'data_exported', 'participants', 0, $format );

		nocache_headers();
		if ( 'json' === $format ) {
			header( 'Content-Type: application/json; charset=UTF-8' );
		} elseif ( 'excel' === $format ) {
			header( 'Content-Type: application/vnd.ms-excel' );
		} else {
			header( 'Content-Type: text/csv; charset=UTF-8' );
		}
		header( 'Content-Disposition: attachment; filename="bmw-marathon-participants.' . $format . '"' );
		echo $content;
		exit;
	}

	/* ----------------------------- Helpers ---------------------------- */

	private function participant_payload( object $row, bool $full ): array {
		global $wpdb;
		$out = array(
			'id'                  => (int) $row->id,
			'registration_id'     => $row->registration_id,
			'bib_number'          => $row->bib_number ?: null,
			'event_id'            => (int) $row->event_id,
			'full_name'           => $row->full_name,
			'bib_name'            => $row->bib_name,
			'age'                 => (int) $row->age,
			'gender'              => $row->gender,
			'blood_group'         => $row->blood_group,
			'mobile_number'       => $row->mobile_number,
			'email'               => $row->email,
			'race_category'       => $row->race_category,
			't_shirt_size'        => $row->t_shirt_size,
			'registration_status' => $row->registration_status,
			'payment_status'      => $row->payment_status,
			'registration_fee'    => (float) $row->registration_fee,
			'admin_remarks'       => (string) $row->admin_remarks,
			'created_at'          => $row->created_at,
			'emergency_contact_name' => $row->emergency_contact_name,
			'emergency_phone'     => $row->emergency_phone,
			'residential_address' => $row->residential_address,
			'medical_conditions'  => $row->medical_conditions,
			'running_club'        => $row->running_club,
			'estimated_finish_time' => $row->estimated_finish_time,
			'government_id_number' => $full ? $row->government_id_number : '',
			'declaration_accepted' => (bool) $row->declaration_accepted,
		);
		if ( $full ) {
			$out['guardian_name']        = $row->guardian_name;
			$out['guardian_relationship'] = $row->guardian_relationship;
			$out['guardian_mobile']      = $row->guardian_mobile;
			$out['documents'] = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, document_type, original_filename, mime_type, file_size, uploaded_at FROM '
					. BMW_Database::table( 'documents' ) . ' WHERE participant_id = %d ORDER BY uploaded_at ASC',
					(int) $row->id
				),
				ARRAY_A
			);
			$out['payments'] = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, amount, payment_method, transaction_id, payment_status, paid_at FROM '
					. BMW_Database::table( 'payments' ) . ' WHERE participant_id = %d ORDER BY created_at ASC',
					(int) $row->id
				),
				ARRAY_A
			);
		}
		return $out;
	}
}
