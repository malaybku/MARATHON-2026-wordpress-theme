<?php
/**
 * Registration processing: validation, atomic ID/BIB generation, persistence.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Registrations {

	public BMW_Settings $settings;
	public BMW_Document_Store $documents;

	public function __construct( BMW_Settings $settings, BMW_Document_Store $documents ) {
		$this->settings  = $settings;
		$this->documents = $documents;
	}

	/* ---------------------------------------------------------------------
	 * Counters
	 * ------------------------------------------------------------------- */

	/**
	 * Atomically increment a counter and return the new value.
	 * Uses a row-level lock so concurrent requests cannot collide.
	 */
	public function next_counter( int $event_id, string $type, string $prefix ): int {
		global $wpdb;
		$table = BMW_Database::table( 'counters' );
		$now   = current_time( 'mysql' );

		$wpdb->query( 'START TRANSACTION' );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( $wpdb->prepare( "SELECT current_value FROM $table WHERE event_id = %d AND counter_type = %s FOR UPDATE", $event_id, $type ) );
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM $table WHERE event_id = %d AND counter_type = %s",
				$event_id,
				$type
			)
		);
		if ( null === $exists ) {
			$wpdb->insert(
				$table,
				array(
					'event_id'     => $event_id,
					'counter_type' => $type,
					'current_value' => 1,
					'prefix'       => $prefix,
					'updated_at'   => $now,
				)
			);
			$value = 1;
		} else {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE $table SET current_value = current_value + 1, updated_at = %s WHERE event_id = %d AND counter_type = %s",
					$now,
					$event_id,
					$type
				)
			);
			$value = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT current_value FROM $table WHERE event_id = %d AND counter_type = %s",
					$event_id,
					$type
				)
			);
		}
		$wpdb->query( 'COMMIT' );
		return (int) $value;
	}

	public function current_event_id(): int {
		global $wpdb;
		$table = BMW_Database::table( 'events' );
		return (int) $wpdb->get_var( "SELECT id FROM $table ORDER BY event_year DESC, id DESC LIMIT 1" );
	}

	public function generate_registration_id( int $event_id ): string {
		$prefix = (string) $this->settings->get( 'registration.id_prefix', 'BMWM26' );
		$n      = $this->next_counter( $event_id, 'registration', $prefix );
		return sprintf( '%s-%05d', $prefix, $n );
	}

	public function generate_bib_number( int $event_id ): string {
		$prefix = (string) $this->settings->get( 'registration.bib_prefix', 'BMW' );
		$start  = (int) $this->settings->get( 'registration.bib_start_number', 1001 );
		$n      = $this->next_counter( $event_id, 'bib', $prefix );
		return sprintf( '%s-%d', $prefix, $start + $n - 1 );
	}

	/* ---------------------------------------------------------------------
	 * Validation
	 * ------------------------------------------------------------------- */

	public function validate( array $data, bool $online ): WP_Error {
		$errors = new WP_Error();

		if ( ! $online && empty( $data['scanned_form'] ) ) {
			$errors->add( 'bmw_missing_form', __( 'Scanned registration form file is required.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}

		if ( ! empty( $data['full_name'] ) && mb_strlen( $data['full_name'] ) < 3 ) {
			$errors->add( 'bmw_invalid_name', __( 'Full name must be at least 3 characters.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}

		if ( ! empty( $data['mobile_number'] ) && ! preg_match( '/^[6-9]\d{9}$/', (string) $data['mobile_number'] ) ) {
			$errors->add( 'bmw_invalid_mobile', __( 'Enter a valid 10-digit Indian mobile number.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}

		if ( ! empty( $data['email'] ) && ! is_email( $data['email'] ) ) {
			$errors->add( 'bmw_invalid_email', __( 'Enter a valid email address.', 'bmw-marathon' ), array( 'status' => 400 ) );
		}

		if ( $online ) {
			if ( empty( $data['date_of_birth'] ) ) {
				$errors->add( 'bmw_missing_dob', __( 'Date of birth is required.', 'bmw-marathon' ), array( 'status' => 400 ) );
			} else {
				$dob = strtotime( (string) $data['date_of_birth'] );
				if ( false === $dob || $dob > time() ) {
					$errors->add( 'bmw_invalid_dob', __( 'Enter a valid date of birth.', 'bmw-marathon' ), array( 'status' => 400 ) );
				} else {
					$age = (int) floor( ( time() - $dob ) / YEAR_IN_SECONDS );
					$min = (int) $this->settings->get( 'event.minimum_age', 0 );
					if ( $age < $min ) {
						$errors->add( 'bmw_underage', sprintf( __( 'Minimum age for this event is %d years.', 'bmw-marathon' ), $min ), array( 'status' => 400 ) );
					}
					if ( $age < 18 ) {
						foreach ( array( 'guardian_name', 'guardian_relationship', 'guardian_mobile', 'guardian_id_number' ) as $field ) {
							if ( empty( $data['minor'][ $field ] ?? '' ) ) {
								$errors->add( 'bmw_minor_missing', __( 'Guardian consent details are mandatory for participants under 18.', 'bmw-marathon' ), array( 'status' => 400 ) );
								break;
							}
						}
					}
				}
			}

			if ( empty( $data['declaration_accepted'] ) ) {
				$errors->add( 'bmw_declaration', __( 'The declaration must be accepted.', 'bmw-marathon' ), array( 'status' => 400 ) );
			}
			if ( empty( $data['race_category_id'] ) ) {
				$errors->add( 'bmw_category', __( 'Select a race category.', 'bmw-marathon' ), array( 'status' => 400 ) );
			}
		}

		return $errors->has_errors() ? $errors : new WP_Error();
	}

	/* ---------------------------------------------------------------------
	 * Creation
	 * ------------------------------------------------------------------- */

	/**
	 * Create a registration from validated public request data.
	 *
	 * @return array|WP_Error
	 */
	public function create( array $data, array $files, bool $online ) {
		global $wpdb;

		$validation = $this->validate( $data, $online );
		if ( $validation->has_errors() ) {
			return $validation;
		}

		$event_id = $this->current_event_id();
		if ( ! $event_id ) {
			return new WP_Error( 'bmw_no_event', __( 'No active event found.', 'bmw-marathon' ), array( 'status' => 500 ) );
		}

		$event = $this->get_event( $event_id );
		if ( $event && ! empty( $event->registration_close )
			&& strtotime( $event->registration_close ) < current_time( 'timestamp' ) ) {
			return new WP_Error( 'bmw_closed', __( 'Registration is closed.', 'bmw-marathon' ), array( 'status' => 403 ) );
		}

		$category = null;
		if ( ! empty( $data['race_category_id'] ) ) {
			$category = $this->get_category( (int) $data['race_category_id'] );
			if ( ! $category ) {
				return new WP_Error( 'bmw_category_invalid', __( 'Unknown race category.', 'bmw-marathon' ), array( 'status' => 400 ) );
			}
		}

		$registration_id = $this->generate_registration_id( $event_id );
		if ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . BMW_Database::table( 'participants' ) . ' WHERE registration_id = %s', $registration_id ) ) ) {
			return new WP_Error( 'bmw_id_conflict', __( 'Registration ID collision, please retry.', 'bmw-marathon' ), array( 'status' => 409 ) );
		}

		$age = 0;
		$dob = null;
		if ( ! empty( $data['date_of_birth'] ) ) {
			$dob = gmdate( 'Y-m-d', strtotime( (string) $data['date_of_birth'] ) );
			$age = (int) floor( ( time() - strtotime( $dob ) ) / YEAR_IN_SECONDS );
		}

		$minor      = is_array( $data['minor'] ?? null ) ? $data['minor'] : array();
		$fee        = $category ? (float) $category->fee : (float) $this->settings->get( 'event.registration_fee', 0 );
		$now        = current_time( 'mysql' );
		$participants = BMW_Database::table( 'participants' );

		$wpdb->query( 'START TRANSACTION' );
		$inserted = $wpdb->insert(
			$participants,
			array(
				'registration_id'         => $registration_id,
				'event_id'                => $event_id,
				'full_name'               => sanitize_text_field( $data['full_name'] ?? '' ),
				'bib_name'                => sanitize_text_field( mb_substr( $data['bib_name'] ?? '', 0, 20 ) ),
				'date_of_birth'           => $dob,
				'age'                     => min( 120, max( 0, $age ) ),
				'gender'                  => sanitize_text_field( $data['gender'] ?? '' ),
				'blood_group'             => sanitize_text_field( $data['blood_group'] ?? '' ),
				'government_id_number'    => sanitize_text_field( $data['government_id_number'] ?? '' ),
				'mobile_number'           => sanitize_text_field( $data['mobile_number'] ?? '' ),
				'email'                   => sanitize_email( $data['email'] ?? '' ),
				'emergency_contact_name'  => sanitize_text_field( $data['emergency_contact_name'] ?? '' ),
				'emergency_relationship'  => sanitize_text_field( $data['emergency_relationship'] ?? '' ),
				'emergency_phone'         => sanitize_text_field( $data['emergency_phone'] ?? '' ),
				'residential_address'     => sanitize_textarea_field( $data['residential_address'] ?? '' ),
				'medical_conditions'      => sanitize_textarea_field( $data['medical_conditions'] ?? '' ),
				'allergy'                 => empty( $data['allergy'] ) ? 0 : 1,
				'asthma'                  => empty( $data['asthma'] ) ? 0 : 1,
				'regular_medication'      => sanitize_text_field( $data['regular_medication'] ?? '' ),
				'race_category'           => $category ? $category->name : '',
				'race_category_id'        => $category ? (int) $category->id : null,
				't_shirt_size'            => sanitize_text_field( $data['t_shirt_size'] ?? '' ),
				'estimated_finish_time'   => sanitize_text_field( $data['estimated_finish_time'] ?? '' ),
				'previous_timing_link'    => esc_url_raw( $data['previous_timing_link'] ?? '' ),
				'running_club'            => sanitize_text_field( $data['running_club'] ?? '' ),
				'guardian_name'           => sanitize_text_field( $minor['guardian_name'] ?? null ),
				'guardian_relationship'   => sanitize_text_field( $minor['guardian_relationship'] ?? null ),
				'guardian_mobile'         => sanitize_text_field( $minor['guardian_mobile'] ?? null ),
				'guardian_id_number'      => sanitize_text_field( $minor['guardian_id_number'] ?? null ),
				'guardian_presence'       => empty( $minor['guardian_presence'] ) ? 0 : 1,
				'guardian_signature'      => $this->documents->store_signature( $minor['guardian_signature'] ?? null ),
				'participant_signature'   => $this->documents->store_signature( $data['signature'] ?? null ),
				'declaration_accepted'    => empty( $data['declaration_accepted'] ) ? 0 : 1,
				'registration_method'     => $online ? 'online' : 'offline',
				'registration_status'     => 'pending',
				'payment_status'          => 'pending',
				'registration_fee'        => $fee,
				'ip_address'              => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
				'created_at'              => $now,
				'updated_at'              => $now,
			)
		);

		if ( ! $inserted ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'bmw_insert_failed', __( 'Could not save the registration.', 'bmw-marathon' ), array( 'status' => 500 ) );
		}

		$participant_id = (int) $wpdb->insert_id;

		$expected_docs = $online
			? array( 'photo', 'age_proof', 'guardian_id' )
			: array( 'scanned_form' );

		$stored = array();
		foreach ( $expected_docs as $slot ) {
			$file = $files[ $slot ] ?? null;
			if ( ! $file || ! is_array( $file ) ) {
				continue;
			}
			if ( 'photo' === $slot && $online ) {
				continue; // handled below as required
			}
			$saved = $this->documents->save_upload( $participant_id, $slot, $file );
			if ( is_wp_error( $saved ) ) {
				$wpdb->query( 'ROLLBACK' );
				$this->documents->delete_for_participant( $participant_id );
				return $saved;
			}
			$stored[] = $saved;
		}

		if ( $online ) {
			$photo = $files['photo'] ?? null;
			if ( empty( $photo ) || ! is_array( $photo ) ) {
				$wpdb->query( 'ROLLBACK' );
				return new WP_Error( 'bmw_photo_required', __( 'Passport-size photograph is required.', 'bmw-marathon' ), array( 'status' => 400 ) );
			}
			$saved = $this->documents->save_upload( $participant_id, 'photo', $photo );
			if ( is_wp_error( $saved ) ) {
				$wpdb->query( 'ROLLBACK' );
				return $saved;
			}
			$stored[] = $saved;

			if ( $age < 18 ) {
				foreach ( array( 'age_proof', 'guardian_id' ) as $slot ) {
					if ( empty( $files[ $slot ] ) || ! is_array( $files[ $slot ] ) ) {
						$wpdb->query( 'ROLLBACK' );
						return new WP_Error( 'bmw_minor_docs', __( 'Age proof and guardian ID uploads are mandatory for participants under 18.', 'bmw-marathon' ), array( 'status' => 400 ) );
					}
					$saved = $this->documents->save_upload( $participant_id, $slot, $files[ $slot ] );
					if ( is_wp_error( $saved ) ) {
						$wpdb->query( 'ROLLBACK' );
						return $saved;
					}
					$stored[] = $saved;
				}
			}
		}

		$wpdb->query( 'COMMIT' );

		$receipt = $this->receipts_instance()->issue( $participant_id );

		$participant = $this->get_participant( $participant_id );

		BMW_Mailer::registration_received( $participant, $receipt );
		BMW_Database::audit( 0, 'registration_created', 'participant', $participant_id, $registration_id );

		return array(
			'registration_id' => $registration_id,
			'participant_id'  => $participant_id,
			'receipt_url'     => $receipt ? rest_url( 'bmw-marathon/v1/registration/receipt/' . $registration_id ) : '',
			'verify_url'      => rest_url( 'bmw-marathon/v1/registration/verify/' . $registration_id ),
		);
	}

	private ?BMW_Receipts $receipts = null;

	private function receipts_instance(): BMW_Receipts {
		if ( null === $this->receipts ) {
			$this->receipts = new BMW_Receipts( $this->settings, $this->documents );
		}
		return $this->receipts;
	}

	/* ---------------------------------------------------------------------
	 * Queries
	 * ------------------------------------------------------------------- */

	public function get_event( int $id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . BMW_Database::table( 'events' ) . ' WHERE id = %d', $id ) );
		return $row ?: null;
	}

	public function get_participant( int $id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . BMW_Database::table( 'participants' ) . ' WHERE id = %d', $id ) );
		return $row ?: null;
	}

	public function find_participant_by_registration( string $registration_id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . BMW_Database::table( 'participants' ) . ' WHERE registration_id = %s', $registration_id )
		);
		return $row ?: null;
	}

	public function get_category( int $id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . BMW_Database::table( 'counters' ) . ' WHERE id = %d', $id ) );
		unset( $row );
		// Categories live in their own table created alongside events (see BMW_Categories).
		return BMW_Categories::get( $id );
	}

	public function query_participants( array $args ): array {
		global $wpdb;
		$table  = BMW_Database::table( 'participants' );
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( (string) $args['search'] ) . '%';
			$where[]  = '(full_name LIKE %s OR registration_id LIKE %s OR bib_number LIKE %s OR mobile_number LIKE %s)';
			$params   = array_merge( $params, array( $like, $like, $like, $like ) );
		}
		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'registration_status = %s';
			$params[] = (string) $args['status'];
		}
		if ( ! empty( $args['payment_status'] ) ) {
			$where[]  = 'payment_status = %s';
			$params[] = (string) $args['payment_status'];
		}
		if ( ! empty( $args['race_category'] ) ) {
			$where[]  = 'race_category = %s';
			$params[] = (string) $args['race_category'];
		}
		if ( ! empty( $args['gender'] ) ) {
			$where[]  = 'gender = %s';
			$params[] = (string) $args['gender'];
		}

		$where_sql = implode( ' AND ', $where );
		$order     = 'created_at DESC';
		if ( ! empty( $args['orderby'] ) && in_array( (string) $args['orderby'], array( 'full_name', 'created_at', 'bib_number', 'age' ), true ) ) {
			$order = sanitize_sql_orderby( (string) $args['orderby'] . ' ' . ( ( 'ASC' === strtoupper( (string) ( $args['order'] ?? 'DESC' ) ) ) ? 'ASC' : 'DESC' ) ) ?: 'created_at DESC';
		}

		$total = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE $where_sql", $params )
		);

		$per_page = min( 100, max( 5, (int) ( $args['per_page'] ?? 20 ) ) );
		$page     = max( 1, (int) ( $args['page'] ?? 1 ) );
		$offset   = ( $page - 1 ) * $per_page;

		$params[] = $per_page;
		$params[] = $offset;
		$rows     = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM $table WHERE $where_sql ORDER BY $order LIMIT %d OFFSET %d", $params )
		);

		return array( 'items' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $per_page );
	}
}
