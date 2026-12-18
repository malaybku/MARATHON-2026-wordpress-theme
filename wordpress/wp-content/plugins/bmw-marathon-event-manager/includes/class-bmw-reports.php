<?php
/**
 * Dashboard statistics and exports.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Reports {

	public function dashboard(): array {
		global $wpdb;
		$p   = BMW_Database::table( 'participants' );
		$now = current_time( 'mysql' );
		$today = gmdate( 'Y-m-d' );

		$stats = array(
			'total_participants'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $p" ),
			'total_registrations' => (int) $wpdb->get_var( "SELECT COUNT(DISTINCT registration_id) FROM $p" ),
			'today_registrations' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $p WHERE DATE(created_at) = %s", $today ) ),
			'approved'            => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $p WHERE registration_status = 'approved'" ),
			'pending'             => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $p WHERE registration_status = 'pending'" ),
			'rejected'            => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $p WHERE registration_status = 'rejected'" ),
			'payment_completed'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $p WHERE payment_status = 'completed'" ),
			'payment_pending'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $p WHERE payment_status = 'pending'" ),
			'total_revenue'       => (float) $wpdb->get_var( "SELECT COALESCE(SUM(registration_fee),0) FROM $p WHERE payment_status = 'completed'" ),
		);

		$daily_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(created_at) AS d, COUNT(*) AS c FROM $p WHERE created_at >= %s GROUP BY DATE(created_at) ORDER BY d ASC LIMIT 60",
				gmdate( 'Y-m-d 00:00:00', strtotime( '-29 days' ) )
			)
		);
		$daily = array();
		for ( $i = 29; $i >= 0; $i-- ) {
			$day     = gmdate( 'Y-m-d', strtotime( "-$i days" ) );
			$found   = 0;
			foreach ( $daily_rows as $row ) {
				if ( $row->d === $day ) {
					$found = (int) $row->c;
				}
			}
			$daily[] = array( 'date' => $day, 'count' => $found );
		}
		$stats['daily'] = $daily;

		$cat_rows = $wpdb->get_results( "SELECT race_category AS name, COUNT(*) AS count FROM $p WHERE race_category <> '' GROUP BY race_category ORDER BY count DESC" );
		$stats['categories'] = array_map( fn( $r ) => array( 'name' => $r->name, 'count' => (int) $r->count ), $cat_rows );

		$pay_rows = $wpdb->get_results( "SELECT payment_status AS status, COUNT(*) AS count, COALESCE(SUM(registration_fee),0) AS amount FROM $p GROUP BY payment_status" );
		$stats['payments'] = array_map( fn( $r ) => array( 'status' => $r->status, 'count' => (int) $r->count, 'amount' => (float) $r->amount ), $pay_rows );

		return $stats;
	}

	private function export_columns(): array {
		return array(
			'registration_id', 'bib_number', 'full_name', 'bib_name', 'date_of_birth', 'age', 'gender',
			'blood_group', 'government_id_number', 'mobile_number', 'email', 'emergency_contact_name',
			'emergency_relationship', 'emergency_phone', 'residential_address', 'medical_conditions',
			'allergy', 'asthma', 'regular_medication', 'race_category', 't_shirt_size',
			'estimated_finish_time', 'previous_timing_link', 'running_club', 'guardian_name',
			'guardian_relationship', 'guardian_mobile', 'guardian_id_number', 'guardian_presence',
			'registration_method', 'registration_status', 'payment_status', 'registration_fee',
			'admin_remarks', 'created_at',
		);
	}

	public function export( string $format = 'csv', array $filters = array() ) {
		global $wpdb;
		$reg = bmw_marathon()->registrations;
		$result = $reg->query_participants( array_merge( array( 'per_page' => 100 ), $filters ) );
		// Fetch all matching rows without pagination for export.
		$table = BMW_Database::table( 'participants' );
		$where = array( '1=1' );
		$params = array();
		if ( ! empty( $filters['search'] ) ) {
			$like = '%' . $wpdb->esc_like( (string) $filters['search'] ) . '%';
			$where[] = '(full_name LIKE %s OR registration_id LIKE %s OR bib_number LIKE %s OR mobile_number LIKE %s)';
			$params = array_merge( $params, array( $like, $like, $like, $like ) );
		}
		if ( ! empty( $filters['status'] ) ) {
			$where[] = 'registration_status = %s';
			$params[] = (string) $filters['status'];
		}
		if ( ! empty( $filters['payment_status'] ) ) {
			$where[] = 'payment_status = %s';
			$params[] = (string) $filters['payment_status'];
		}
		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . $table . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY created_at DESC LIMIT 20000', $params )
		);

		$columns = $this->export_columns();

		if ( 'json' === $format ) {
			return wp_json_encode( $rows, JSON_PRETTY_PRINT );
		}

		if ( 'excel' === $format ) {
			$out = "\xEF\xBB\xBF";
			$out .= '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"></head><body>';
			$out .= '<table border="1"><tr>';
			foreach ( $columns as $col ) {
				$out .= '<th>' . esc_html( $col ) . '</th>';
			}
			$out .= '</tr>';
			foreach ( $rows as $row ) {
				$out .= '<tr>';
				foreach ( $columns as $col ) {
					$out .= '<td>' . esc_html( $row->$col ?? '' ) . '</td>';
				}
				$out .= '</tr>';
			}
			$out .= '</table></body></html>';
			return $out;
		}

		$fh = fopen( 'php://temp', 'r+' );
		fputcsv( $fh, $columns );
		foreach ( $rows as $row ) {
			$line = array();
			foreach ( $columns as $col ) {
				$line[] = $row->$col ?? '';
			}
			fputcsv( $fh, $line );
		}
		rewind( $fh );
		$csv = (string) stream_get_contents( $fh );
		fclose( $fh );
		return "\xEF\xBB\xBF" . $csv;
	}

	public function log_view(): array {
		global $wpdb;
		$logs = BMW_Database::table( 'audit_logs' );
		return $wpdb->get_results( "SELECT l.*, u.display_name FROM $logs l LEFT JOIN {$wpdb->users} u ON u.ID = l.admin_user_id ORDER BY l.created_at DESC LIMIT 100" );
	}
}
