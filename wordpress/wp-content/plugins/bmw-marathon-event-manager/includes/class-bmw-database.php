<?php
/**
 * Custom database tables.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Database {

	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'bmw_' . $name;
	}

	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$events  = self::table( 'events' );
		$parts   = self::table( 'participants' );
		$docs    = self::table( 'documents' );
		$routes  = self::table( 'routes' );
		$pays    = self::table( 'payments' );
		$cnt     = self::table( 'counters' );
		$rcpts   = self::table( 'receipts' );
		$gal     = self::table( 'gallery' );
		$logs    = self::table( 'audit_logs' );

		$sql = array();

		$sql[] = "CREATE TABLE $events (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			event_name VARCHAR(190) NOT NULL,
			event_year SMALLINT UNSIGNED NOT NULL DEFAULT 2026,
			event_date DATETIME NULL,
			reporting_time VARCHAR(20) NOT NULL DEFAULT '',
			start_time VARCHAR(20) NOT NULL DEFAULT '',
			start_location VARCHAR(190) NOT NULL DEFAULT '',
			finish_location VARCHAR(190) NOT NULL DEFAULT '',
			event_description LONGTEXT NULL,
			registration_open DATETIME NULL,
			registration_close DATETIME NULL,
			minimum_age TINYINT UNSIGNED NOT NULL DEFAULT 0,
			registration_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
			event_status VARCHAR(20) NOT NULL DEFAULT 'upcoming',
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY event_year (event_year),
			KEY event_status (event_status)
		) $charset;";

		$sql[] = "CREATE TABLE $parts (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			registration_id VARCHAR(30) NOT NULL,
			bib_number VARCHAR(30) NULL,
			event_id BIGINT UNSIGNED NOT NULL,
			full_name VARCHAR(190) NOT NULL,
			bib_name VARCHAR(60) NOT NULL DEFAULT '',
			date_of_birth DATE NULL,
			age TINYINT UNSIGNED NOT NULL DEFAULT 0,
			gender VARCHAR(20) NOT NULL DEFAULT '',
			blood_group VARCHAR(8) NOT NULL DEFAULT '',
			government_id_number VARCHAR(40) NOT NULL DEFAULT '',
			mobile_number VARCHAR(15) NOT NULL,
			email VARCHAR(190) NOT NULL DEFAULT '',
			emergency_contact_name VARCHAR(190) NOT NULL DEFAULT '',
			emergency_relationship VARCHAR(60) NOT NULL DEFAULT '',
			emergency_phone VARCHAR(15) NOT NULL DEFAULT '',
			residential_address TEXT NULL,
			medical_conditions TEXT NULL,
			allergy TINYINT(1) NOT NULL DEFAULT 0,
			asthma TINYINT(1) NOT NULL DEFAULT 0,
			regular_medication VARCHAR(255) NOT NULL DEFAULT '',
			race_category VARCHAR(190) NOT NULL DEFAULT '',
			race_category_id BIGINT UNSIGNED NULL,
			t_shirt_size VARCHAR(8) NOT NULL DEFAULT '',
			estimated_finish_time VARCHAR(20) NOT NULL DEFAULT '',
			previous_timing_link VARCHAR(255) NOT NULL DEFAULT '',
			running_club VARCHAR(190) NOT NULL DEFAULT '',
			guardian_name VARCHAR(190) NULL,
			guardian_relationship VARCHAR(60) NULL,
			guardian_mobile VARCHAR(15) NULL,
			guardian_id_number VARCHAR(40) NULL,
			guardian_presence TINYINT(1) NOT NULL DEFAULT 0,
			guardian_signature LONGTEXT NULL,
			participant_signature LONGTEXT NULL,
			declaration_accepted TINYINT(1) NOT NULL DEFAULT 0,
			registration_method VARCHAR(20) NOT NULL DEFAULT 'online',
			registration_status VARCHAR(20) NOT NULL DEFAULT 'pending',
			payment_status VARCHAR(20) NOT NULL DEFAULT 'pending',
			registration_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
			admin_remarks TEXT NULL,
			ip_address VARCHAR(45) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY registration_id (registration_id),
			KEY bib_number (bib_number),
			KEY event_id (event_id),
			KEY mobile_number (mobile_number),
			KEY registration_status (registration_status),
			KEY payment_status (payment_status),
			KEY created_at (created_at)
		) $charset;";

		$sql[] = "CREATE TABLE $docs (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			participant_id BIGINT UNSIGNED NOT NULL,
			document_type VARCHAR(40) NOT NULL,
			original_filename VARCHAR(190) NOT NULL,
			private_storage_path VARCHAR(255) NOT NULL,
			mime_type VARCHAR(80) NOT NULL DEFAULT '',
			file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
			uploaded_at DATETIME NOT NULL,
			uploaded_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY participant_id (participant_id),
			KEY document_type (document_type)
		) $charset;";

		$sql[] = "CREATE TABLE $routes (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			event_id BIGINT UNSIGNED NOT NULL,
			location_name VARCHAR(190) NOT NULL,
			latitude DECIMAL(10,7) NOT NULL,
			longitude DECIMAL(10,7) NOT NULL,
			sequence_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			description TEXT NULL,
			is_start TINYINT(1) NOT NULL DEFAULT 0,
			is_finish TINYINT(1) NOT NULL DEFAULT 0,
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY event_id (event_id),
			KEY sequence_order (sequence_order)
		) $charset;";

		$sql[] = "CREATE TABLE $pays (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			participant_id BIGINT UNSIGNED NOT NULL,
			amount DECIMAL(10,2) NOT NULL DEFAULT 0,
			payment_method VARCHAR(40) NOT NULL DEFAULT '',
			transaction_id VARCHAR(120) NOT NULL DEFAULT '',
			payment_status VARCHAR(20) NOT NULL DEFAULT 'pending',
			paid_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY participant_id (participant_id),
			KEY payment_status (payment_status)
		) $charset;";

		$sql[] = "CREATE TABLE $cnt (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			event_id BIGINT UNSIGNED NOT NULL,
			counter_type VARCHAR(30) NOT NULL,
			current_value BIGINT UNSIGNED NOT NULL DEFAULT 0,
			prefix VARCHAR(20) NOT NULL DEFAULT '',
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY event_type (event_id, counter_type)
		) $charset;";

		$sql[] = "CREATE TABLE $rcpts (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			participant_id BIGINT UNSIGNED NOT NULL,
			receipt_number VARCHAR(40) NOT NULL,
			receipt_path VARCHAR(255) NOT NULL DEFAULT '',
			generated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY receipt_number (receipt_number),
			KEY participant_id (participant_id)
		) $charset;";

		$sql[] = "CREATE TABLE $gal (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			event_id BIGINT UNSIGNED NOT NULL,
			image_id BIGINT UNSIGNED NOT NULL,
			title VARCHAR(190) NOT NULL DEFAULT '',
			category VARCHAR(80) NOT NULL DEFAULT '',
			sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY event_id (event_id),
			KEY image_id (image_id)
		) $charset;";

		$sql[] = "CREATE TABLE $logs (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			admin_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			action VARCHAR(80) NOT NULL,
			entity_type VARCHAR(40) NOT NULL DEFAULT '',
			entity_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			details TEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY admin_user_id (admin_user_id),
			KEY entity (entity_type, entity_id)
		) $charset;";

		foreach ( $sql as $query ) {
			dbDelta( $query );
		}

		self::seed_event();
	}

	private static function seed_event(): void {
		global $wpdb;
		$events = self::table( 'events' );
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM $events" ) > 0 ) {
			return;
		}
		$now = current_time( 'mysql' );
		$wpdb->insert(
			$events,
			array(
				'event_name'         => 'MARATHON-2026',
				'event_year'         => 2026,
				'event_date'         => '2026-01-25 06:00:00',
				'reporting_time'     => '05:00 AM',
				'start_time'         => '06:00 AM',
				'start_location'     => 'Bankura Zilla Parishad Auditorium',
				'finish_location'    => 'Bankura Zilla Parishad Auditorium',
				'event_description'  => 'Run for Fitness. Run for Unity. Run for Bankura.',
				'registration_open'  => $now,
				'registration_close' => '2026-01-15 23:59:00',
				'minimum_age'        => 10,
				'registration_fee'   => 200,
				'event_status'       => 'upcoming',
				'created_at'         => $now,
				'updated_at'         => $now,
			)
		);
		$event_id = (int) $wpdb->insert_id;

		// Seed the official route (provisional coordinates — admin editable).
		$route = array(
			array( 'Bankura Zilla Parishad Auditorium', 23.2324000, 87.0746000, 1, 'Start & Finish point', 1, 1 ),
			array( 'Bhairobthan', 23.2410000, 87.0960000, 2, 'Neighbourhood crossing on the out route', 0, 0 ),
			array( 'Lokepur', 23.2565000, 87.1160000, 3, 'Village landmark on the highway stretch', 0, 0 ),
			array( 'Rajagram Bridge', 23.2740000, 87.1330000, 4, 'Bridge crossing over the channel', 0, 0 ),
			array( 'Puabagan', 23.2860000, 87.1450000, 5, 'Northern turnaround landmark', 0, 0 ),
			array( 'Dhaldanga', 23.2980000, 87.1520000, 6, 'Farthest point of the course', 0, 0 ),
			array( 'Keranibandh Bypass', 23.2900000, 87.1180000, 7, 'Return via the bypass road', 0, 0 ),
			array( 'Lakhatora Bypass', 23.2760000, 87.0950000, 8, 'Bypass junction on the return leg', 0, 0 ),
			array( 'Satighat', 23.2620000, 87.0800000, 9, 'Market landmark on the return leg', 0, 0 ),
			array( 'Junbedia Bypass', 23.2480000, 87.0720000, 10, 'Final bypass before the finish', 0, 0 ),
			array( 'Bankura Zilla Parishad Auditorium (via Pratapbagan Main Road)', 23.2324000, 87.0746000, 11, 'Finish — return journey through Pratapbagan Main Road', 0, 1 ),
		);
		foreach ( $route as $r ) {
			$wpdb->insert(
				self::table( 'routes' ),
				array(
					'event_id'       => $event_id,
					'location_name'  => $r[0],
					'latitude'       => $r[1],
					'longitude'      => $r[2],
					'sequence_order' => $r[3],
					'description'    => $r[4],
					'is_start'       => $r[5],
					'is_finish'      => $r[6],
					'created_at'     => $now,
				)
			);
		}
	}

	public static function audit( int $user_id, string $action, string $entity_type = '', int $entity_id = 0, string $details = '' ): void {
		global $wpdb;
		$wpdb->insert(
			self::table( 'audit_logs' ),
			array(
				'admin_user_id' => $user_id,
				'action'        => $action,
				'entity_type'   => $entity_type,
				'entity_id'     => $entity_id,
				'details'       => $details,
				'created_at'    => current_time( 'mysql' ),
			)
		);
	}
}
