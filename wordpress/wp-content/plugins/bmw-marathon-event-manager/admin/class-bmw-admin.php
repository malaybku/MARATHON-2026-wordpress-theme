<?php
/**
 * wp-admin interface for the marathon plugin.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Admin {

	public const CAP_DASH = 'read';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
	}

	public static function assets( string $hook ): void {
		if ( false === strpos( $hook, 'bmw-marathon' ) ) {
			return;
		}
		wp_enqueue_style( 'bmw-admin', BMW_MARATHON_URL . 'admin/assets/css/admin.css', array(), BMW_MARATHON_VERSION );
	}

	public static function menu(): void {
		add_menu_page(
			__( 'BMW Marathon', 'bmw-marathon' ),
			__( 'BMW Marathon', 'bmw-marathon' ),
			'read',
			'bmw-marathon',
			array( __CLASS__, 'render_dashboard' ),
			'dashicons-universal-access',
			56
		);

		$items = array(
			'bmw-marathon'           => array( __( 'Dashboard', 'bmw-marathon' ), 'read', array( __CLASS__, 'render_dashboard' ) ),
			'bmw-participants'       => array( __( 'Participants', 'bmw-marathon' ), 'bmw_manage_participants', array( __CLASS__, 'render_participants' ) ),
			'bmw-registrations'      => array( __( 'Registrations', 'bmw-marathon' ), 'bmw_manage_participants', array( __CLASS__, 'render_registrations' ) ),
			'bmw-categories'         => array( __( 'Race Categories', 'bmw-marathon' ), 'bmw_manage_event', array( __CLASS__, 'render_categories' ) ),
			'bmw-route'              => array( __( 'Marathon Route', 'bmw-marathon' ), 'bmw_manage_event', array( __CLASS__, 'render_route' ) ),
			'bmw-bib'                => array( __( 'BIB Management', 'bmw-marathon' ), 'bmw_manage_participants', array( __CLASS__, 'render_bib' ) ),
			'bmw-documents'          => array( __( 'Document Management', 'bmw-marathon' ), 'bmw_manage_documents', array( __CLASS__, 'render_documents' ) ),
			'bmw-payments'           => array( __( 'Payments', 'bmw-marathon' ), 'bmw_manage_payments', array( __CLASS__, 'render_payments' ) ),
			'bmw-receipts'           => array( __( 'Receipts', 'bmw-marathon' ), 'bmw_manage_participants', array( __CLASS__, 'render_receipts' ) ),
			'bmw-reports'            => array( __( 'Reports', 'bmw-marathon' ), 'bmw_manage_reports', array( __CLASS__, 'render_reports' ) ),
			'bmw-gallery'            => array( __( 'Gallery', 'bmw-marathon' ), 'bmw_manage_event', array( __CLASS__, 'render_gallery' ) ),
			'bmw-admin-users'        => array( __( 'Admin Users', 'bmw-marathon' ), 'bmw_manage_settings', array( __CLASS__, 'render_users' ) ),
			'bmw-email-settings'     => array( __( 'Email Settings', 'bmw-marathon' ), 'bmw_manage_settings', array( __CLASS__, 'render_email' ) ),
			'bmw-backup'             => array( __( 'Backup & Export', 'bmw-marathon' ), 'bmw_manage_reports', array( __CLASS__, 'render_backup' ) ),
			'bmw-settings'           => array( __( 'Event Settings', 'bmw-marathon' ), 'bmw_manage_settings', array( __CLASS__, 'render_settings' ) ),
			'bmw-plugin-settings'    => array( __( 'Plugin Settings', 'bmw-marathon' ), 'bmw_manage_settings', array( __CLASS__, 'render_plugin_settings' ) ),
		);
		foreach ( $items as $slug => $item ) {
			add_submenu_page(
				'bmw-marathon',
				$item[0],
				$item[0],
				$item[1],
				$slug,
				$item[2]
			);
		}
	}

	/* ----------------------------- Views ------------------------------ */

	private static function header( string $title, string $sub = '' ): void {
		echo '<div class="wrap bmw-admin"><h1 class="bmw-title">' . esc_html( $title ) . '</h1>';
		if ( $sub ) {
			echo '<p class="bmw-sub">' . esc_html( $sub ) . '</p>';
		}
		echo '<div class="bmw-card">';
	}

	private static function footer(): void {
		echo '</div></div>';
	}

	private static function guard( string $cap ): void {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'bmw-marathon' ) );
		}
	}

	private static function save_notice(): void {
		if ( isset( $_GET['saved'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'bmw-marathon' ) . '</p></div>';
		}
	}

	public static function render_dashboard(): void {
		$stats = bmw_marathon()->reports->dashboard();
		self::header( __( 'Marathon Dashboard', 'bmw-marathon' ), __( 'MARATHON-2026 · BANKURA MORNING WALKERS GROUP', 'bmw-marathon' ) );
		?>
		<div class="bmw-stats">
			<?php
			$cards = array(
				__( 'Total Participants', 'bmw-marathon' ) => $stats['total_participants'],
				__( 'Total Registrations', 'bmw-marathon' ) => $stats['total_registrations'],
				__( "Today's Registrations", 'bmw-marathon' ) => $stats['today_registrations'],
				__( 'Approved', 'bmw-marathon' )           => $stats['approved'],
				__( 'Pending', 'bmw-marathon' )            => $stats['pending'],
				__( 'Rejected', 'bmw-marathon' )           => $stats['rejected'],
				__( 'Payment Completed', 'bmw-marathon' )  => $stats['payment_completed'],
				__( 'Payment Pending', 'bmw-marathon' )    => $stats['payment_pending'],
				__( 'Total Revenue', 'bmw-marathon' )      => '₹' . number_format( $stats['total_revenue'], 2 ),
			);
			foreach ( $cards as $label => $value ) :
				?>
				<div class="bmw-stat"><span class="bmw-stat-value"><?php echo esc_html( (string) $value ); ?></span><span class="bmw-stat-label"><?php echo esc_html( $label ); ?></span></div>
			<?php endforeach; ?>
		</div>
		<?php
		self::footer();
	}

	public static function render_participants(): void {
		self::guard( 'bmw_manage_participants' );
		self::header( __( 'Participants', 'bmw-marathon' ), __( 'Review, approve and manage marathon participants.', 'bmw-marathon' ) );
		self::participants_table( '' );
		self::footer();
	}

	public static function render_registrations(): void {
		self::guard( 'bmw_manage_participants' );
		self::header( __( 'Registrations', 'bmw-marathon' ), __( 'Pending registrations awaiting verification.', 'bmw-marathon' ) );
		self::participants_table( 'pending' );
		self::footer();
	}

	private static function participants_table( string $status ): void {
		global $wpdb;
		$reg   = bmw_marathon()->registrations;
		$args  = array(
			'search'   => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'status'   => $status ?: ( isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '' ),
			'page'     => isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1,
			'per_page' => 20,
		);

		// Handle quick actions before rendering.
		if ( isset( $_GET['action'], $_GET['participant'] ) && current_user_can( 'bmw_manage_participants' ) ) {
			check_admin_referer( 'bmw_participant_action' );
			$id     = (int) $_GET['participant'];
			$action = sanitize_key( wp_unslash( $_GET['action'] ) );
			if ( in_array( $action, array( 'approve', 'reject' ), true ) ) {
				$reg_status = 'approve' === $action ? 'approved' : 'rejected';
				$participant = $reg->get_participant( $id );
				$bib = $participant->bib_number;
				if ( 'approved' === $reg_status && '' === (string) $bib ) {
					$bib = $reg->generate_bib_number( (int) $participant->event_id );
				}
				$wpdb->update( BMW_Database::table( 'participants' ), array( 'registration_status' => $reg_status, 'bib_number' => $bib, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id ) );
				BMW_Audit::log( 'participant_status_' . $reg_status, 'participant', $id, '' );
				echo '<div class="notice notice-success"><p>' . esc_html__( 'Participant status updated.', 'bmw-marathon' ) . '</p></div>';
			}
		}

		$result = $reg->query_participants( $args );
		$nonce  = wp_create_nonce( 'bmw_participant_action' );
		?>
		<form method="get">
			<input type="hidden" name="page" value="<?php echo esc_attr( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'bmw-participants' ); ?>">
			<p class="search-box">
				<input type="search" name="s" value="<?php echo esc_attr( $args['search'] ); ?>" placeholder="<?php esc_attr_e( 'Name, Reg ID, BIB, mobile…', 'bmw-marathon' ); ?>">
				<button class="button"><?php esc_html_e( 'Search', 'bmw-marathon' ); ?></button>
			</p>
		</form>
		<table class="widefat striped">
			<thead><tr>
				<th><?php esc_html_e( 'Reg. ID', 'bmw-marathon' ); ?></th>
				<th><?php esc_html_e( 'Name', 'bmw-marathon' ); ?></th>
				<th><?php esc_html_e( 'BIB', 'bmw-marathon' ); ?></th>
				<th><?php esc_html_e( 'Category', 'bmw-marathon' ); ?></th>
				<th><?php esc_html_e( 'Mobile', 'bmw-marathon' ); ?></th>
				<th><?php esc_html_e( 'Status', 'bmw-marathon' ); ?></th>
				<th><?php esc_html_e( 'Payment', 'bmw-marathon' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'bmw-marathon' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( empty( $result['items'] ) ) : ?>
				<tr><td colspan="8"><?php esc_html_e( 'No participants found.', 'bmw-marathon' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $result['items'] as $row ) : ?>
					<tr>
						<td><code><?php echo esc_html( $row->registration_id ); ?></code></td>
						<td><strong><?php echo esc_html( $row->full_name ); ?></strong><br><small><?php echo esc_html( $row->age . ' yrs · ' . $row->gender ); ?></small></td>
						<td><?php echo esc_html( $row->bib_number ?: '—' ); ?></td>
						<td><?php echo esc_html( $row->race_category ); ?></td>
						<td><?php echo esc_html( $row->mobile_number ); ?></td>
						<td><?php echo esc_html( ucfirst( $row->registration_status ) ); ?></td>
						<td><?php echo esc_html( ucfirst( $row->payment_status ) ); ?></td>
						<td>
							<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=' . sanitize_key( wp_unslash( $_GET['page'] ?? 'bmw-participants' ) ) . '&action=approve&participant=' . (int) $row->id ), 'bmw_participant_action' ) ); ?>"><?php esc_html_e( 'Approve', 'bmw-marathon' ); ?></a>
							<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=' . sanitize_key( wp_unslash( $_GET['page'] ?? 'bmw-participants' ) ) . '&action=reject&participant=' . (int) $row->id ), 'bmw_participant_action' ) ); ?>"><?php esc_html_e( 'Reject', 'bmw-marathon' ); ?></a>
							<a class="button button-small" href="<?php echo esc_url( rest_url( 'bmw-marathon/v1/registration/receipt/' . rawurlencode( $row->registration_id ) ) ); ?>" target="_blank"><?php esc_html_e( 'Receipt', 'bmw-marathon' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
		<?php
		$pages = (int) ceil( $result['total'] / $result['per_page'] );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post( paginate_links( array(
				'base'    => add_query_arg( 'paged', '%#%' ),
				'total'   => $pages,
				'current' => $result['page'],
			) ) );
			echo '</div></div>';
		}
	}

	public static function render_categories(): void {
		self::guard( 'bmw_manage_event' );
		self::header( __( 'Race Categories', 'bmw-marathon' ), __( 'Edit race categories, fees and age limits.', 'bmw-marathon' ) );
		$cats = BMW_Categories::all( false );
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Name', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Distance (km)', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Fee', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Min Age', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Max Age', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Active', 'bmw-marathon' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $cats as $cat ) : ?>
				<tr>
					<td><?php echo esc_html( $cat->name ); ?></td>
					<td><?php echo esc_html( (string) $cat->distance_km ); ?></td>
					<td>₹<?php echo esc_html( number_format( $cat->fee, 2 ) ); ?></td>
					<td><?php echo esc_html( (string) $cat->min_age ); ?></td>
					<td><?php echo esc_html( $cat->max_age ?? '—' ); ?></td>
					<td><?php echo $cat->is_active ? '✔' : '—'; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=bmw_race_category' ) ); ?>"><?php esc_html_e( 'Manage Race Categories', 'bmw-marathon' ); ?></a>
		</p>
		<?php
		self::footer();
	}

	public static function render_route(): void {
		self::guard( 'bmw_manage_event' );
		self::save_notice();
		global $wpdb;
		$table = BMW_Database::table( 'routes' );

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['bmw_route_nonce'] ) ) {
			check_admin_referer( 'bmw_route_save', 'bmw_route_nonce' );
			if ( isset( $_POST['locations'] ) && is_array( $_POST['locations'] ) ) {
				foreach ( wp_unslash( $_POST['locations'] ) as $id => $loc ) {
					$id = (int) $id;
					$wpdb->update(
						$table,
						array(
							'location_name'  => sanitize_text_field( $loc['location_name'] ?? '' ),
							'latitude'       => (float) ( $loc['latitude'] ?? 0 ),
							'longitude'      => (float) ( $loc['longitude'] ?? 0 ),
							'sequence_order' => (int) ( $loc['sequence_order'] ?? 0 ),
							'description'    => sanitize_textarea_field( $loc['description'] ?? '' ),
							'is_start'       => empty( $loc['is_start'] ) ? 0 : 1,
							'is_finish'      => empty( $loc['is_finish'] ) ? 0 : 1,
							'is_active'      => empty( $loc['is_active'] ) ? 0 : 1,
						),
						array( 'id' => $id )
					);
				}
			}
			if ( ! empty( $_POST['new']['location_name'] ) ) {
				$new = wp_unslash( $_POST['new'] );
				$wpdb->insert( $table, array(
					'event_id'       => bmw_marathon()->registrations->current_event_id(),
					'location_name'  => sanitize_text_field( $new['location_name'] ),
					'latitude'       => (float) ( $new['latitude'] ?? 0 ),
					'longitude'      => (float) ( $new['longitude'] ?? 0 ),
					'sequence_order' => (int) ( $new['sequence_order'] ?? 99 ),
					'description'    => sanitize_textarea_field( $new['description'] ?? '' ),
					'is_start'       => 0,
					'is_finish'      => 0,
					'is_active'      => 1,
					'created_at'     => current_time( 'mysql' ),
				) );
			}
			BMW_Audit::log( 'route_updated', 'route', 0, '' );
			wp_safe_redirect( admin_url( 'admin.php?page=bmw-route&saved=1' ) );
			exit;
		}

		$rows = $wpdb->get_results( 'SELECT * FROM ' . $table . ' ORDER BY sequence_order ASC' );
		self::header( __( 'Marathon Route', 'bmw-marathon' ), __( 'Route locations, coordinates and sequence. Coordinates are provisional until verified.', 'bmw-marathon' ) );
		?>
		<form method="post">
			<?php wp_nonce_field( 'bmw_route_save', 'bmw_route_nonce' ); ?>
			<table class="widefat striped">
				<thead><tr>
					<th><?php esc_html_e( 'Seq', 'bmw-marathon' ); ?></th>
					<th><?php esc_html_e( 'Location', 'bmw-marathon' ); ?></th>
					<th><?php esc_html_e( 'Latitude', 'bmw-marathon' ); ?></th>
					<th><?php esc_html_e( 'Longitude', 'bmw-marathon' ); ?></th>
					<th><?php esc_html_e( 'Description', 'bmw-marathon' ); ?></th>
					<th>S</th><th>F</th><th><?php esc_html_e( 'Active', 'bmw-marathon' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><input type="number" name="locations[<?php echo (int) $row->id; ?>][sequence_order]" value="<?php echo (int) $row->sequence_order; ?>" style="width:70px"></td>
						<td><input type="text" name="locations[<?php echo (int) $row->id; ?>][location_name]" value="<?php echo esc_attr( $row->location_name ); ?>" class="regular-text"></td>
						<td><input type="number" step="0.0000001" name="locations[<?php echo (int) $row->id; ?>][latitude]" value="<?php echo esc_attr( $row->latitude ); ?>" style="width:130px"></td>
						<td><input type="number" step="0.0000001" name="locations[<?php echo (int) $row->id; ?>][longitude]" value="<?php echo esc_attr( $row->longitude ); ?>" style="width:130px"></td>
						<td><input type="text" name="locations[<?php echo (int) $row->id; ?>][description]" value="<?php echo esc_attr( $row->description ); ?>" class="regular-text"></td>
						<td><input type="checkbox" name="locations[<?php echo (int) $row->id; ?>][is_start]" value="1" <?php checked( $row->is_start ); ?>></td>
						<td><input type="checkbox" name="locations[<?php echo (int) $row->id; ?>][is_finish]" value="1" <?php checked( $row->is_finish ); ?>></td>
						<td><input type="checkbox" name="locations[<?php echo (int) $row->id; ?>][is_active]" value="1" <?php checked( $row->is_active ); ?>></td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<td><input type="number" name="new[sequence_order]" value="<?php echo count( $rows ) + 1; ?>" style="width:70px"></td>
					<td><input type="text" name="new[location_name]" class="regular-text" placeholder="<?php esc_attr_e( 'New location name', 'bmw-marathon' ); ?>"></td>
					<td><input type="number" step="0.0000001" name="new[latitude]" style="width:130px" placeholder="23.23"></td>
					<td><input type="number" step="0.0000001" name="new[longitude]" style="width:130px" placeholder="87.07"></td>
					<td><input type="text" name="new[description]" class="regular-text"></td>
					<td colspan="3"></td>
				</tr>
				</tbody>
			</table>
			<p><button class="button button-primary"><?php esc_html_e( 'Save Route', 'bmw-marathon' ); ?></button></p>
		</form>
		<?php
		self::footer();
	}

	public static function render_bib(): void {
		self::guard( 'bmw_manage_participants' );
		global $wpdb;
		$table = BMW_Database::table( 'participants' );
		$next  = bmw_marathon()->registrations->generate_bib_number( bmw_marathon()->registrations->current_event_id() );
		self::header( __( 'BIB Management', 'bmw-marathon' ), sprintf( __( 'Next auto BIB: %s', 'bmw-marathon' ), $next ) );
		$rows = $wpdb->get_results( "SELECT id, registration_id, full_name, bib_number, race_category FROM $table ORDER BY id ASC LIMIT 500" );
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Reg. ID', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Name', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Category', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'BIB', 'bmw-marathon' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><code><?php echo esc_html( $row->registration_id ); ?></code></td>
					<td><?php echo esc_html( $row->full_name ); ?></td>
					<td><?php echo esc_html( $row->race_category ); ?></td>
					<td><?php echo esc_html( $row->bib_number ?: '—' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		self::footer();
	}

	public static function render_documents(): void {
		self::guard( 'bmw_manage_documents' );
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT d.*, p.full_name, p.registration_id FROM ' . BMW_Database::table( 'documents' )
			. ' d LEFT JOIN ' . BMW_Database::table( 'participants' ) . ' p ON p.id = d.participant_id ORDER BY d.uploaded_at DESC LIMIT 200'
		);
		self::header( __( 'Document Management', 'bmw-marathon' ), __( 'Private storage — documents are served only through authenticated endpoints.', 'bmw-marathon' ) );
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Participant', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Type', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'File', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Size', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Uploaded', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'View', 'bmw-marathon' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row->full_name ); ?> <code><?php echo esc_html( $row->registration_id ); ?></code></td>
					<td><?php echo esc_html( $row->document_type ); ?></td>
					<td><?php echo esc_html( $row->original_filename ); ?></td>
					<td><?php echo esc_html( number_format( $row->file_size / 1024, 0 ) ); ?> KB</td>
					<td><?php echo esc_html( mysql2date( 'd M Y H:i', $row->uploaded_at ) ); ?></td>
					<td><a class="button button-small" href="<?php echo esc_url( rest_url( 'bmw-marathon/v1/admin/documents/' . (int) $row->id ) ); ?>" target="_blank"><?php esc_html_e( 'Open', 'bmw-marathon' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		self::footer();
	}

	public static function render_payments(): void {
		self::guard( 'bmw_manage_payments' );
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT pay.*, p.full_name, p.registration_id FROM ' . BMW_Database::table( 'payments' )
			. ' pay LEFT JOIN ' . BMW_Database::table( 'participants' ) . ' p ON p.id = pay.participant_id ORDER BY pay.created_at DESC LIMIT 300'
		);
		self::header( __( 'Payments', 'bmw-marathon' ) );
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Participant', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Amount', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Method', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Txn ID', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Status', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Paid At', 'bmw-marathon' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row->full_name ); ?> <code><?php echo esc_html( $row->registration_id ); ?></code></td>
					<td>₹<?php echo esc_html( number_format( (float) $row->amount, 2 ) ); ?></td>
					<td><?php echo esc_html( $row->payment_method ); ?></td>
					<td><?php echo esc_html( $row->transaction_id ?: '—' ); ?></td>
					<td><?php echo esc_html( ucfirst( $row->payment_status ) ); ?></td>
					<td><?php echo esc_html( $row->paid_at ? mysql2date( 'd M Y H:i', $row->paid_at ) : '—' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		self::footer();
	}

	public static function render_receipts(): void {
		self::guard( 'bmw_manage_participants' );
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT r.*, p.registration_id, p.full_name FROM ' . BMW_Database::table( 'receipts' )
			. ' r LEFT JOIN ' . BMW_Database::table( 'participants' ) . ' p ON p.id = r.participant_id ORDER BY r.generated_at DESC LIMIT 300'
		);
		self::header( __( 'Receipts', 'bmw-marathon' ) );
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Receipt No.', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Reg. ID', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Participant', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Generated', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'PDF', 'bmw-marathon' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><code><?php echo esc_html( $row->receipt_number ); ?></code></td>
					<td><code><?php echo esc_html( $row->registration_id ); ?></code></td>
					<td><?php echo esc_html( $row->full_name ); ?></td>
					<td><?php echo esc_html( mysql2date( 'd M Y H:i', $row->generated_at ) ); ?></td>
					<td><a class="button button-small" href="<?php echo esc_url( rest_url( 'bmw-marathon/v1/registration/receipt/' . rawurlencode( $row->registration_id ) ) ); ?>" target="_blank"><?php esc_html_e( 'Open', 'bmw-marathon' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		self::footer();
	}

	public static function render_reports(): void {
		self::guard( 'bmw_manage_reports' );
		$stats = bmw_marathon()->reports->dashboard();
		self::header( __( 'Reports', 'bmw-marathon' ) );
		?>
		<div class="bmw-stats">
			<div class="bmw-stat"><span class="bmw-stat-value"><?php echo esc_html( (string) $stats['total_participants'] ); ?></span><span class="bmw-stat-label"><?php esc_html_e( 'Participants', 'bmw-marathon' ); ?></span></div>
			<div class="bmw-stat"><span class="bmw-stat-value">₹<?php echo esc_html( number_format( $stats['total_revenue'], 2 ) ); ?></span><span class="bmw-stat-label"><?php esc_html_e( 'Revenue', 'bmw-marathon' ); ?></span></div>
		</div>
		<h2><?php esc_html_e( 'By Category', 'bmw-marathon' ); ?></h2>
		<table class="widefat striped" style="max-width:480px">
			<?php foreach ( $stats['categories'] as $cat ) : ?>
				<tr><td><?php echo esc_html( $cat['name'] ); ?></td><td><?php echo esc_html( (string) $cat['count'] ); ?></td></tr>
			<?php endforeach; ?>
		</table>
		<h2><?php esc_html_e( 'Recent Activity', 'bmw-marathon' ); ?></h2>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'When', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'User', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Action', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Entity', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Details', 'bmw-marathon' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( bmw_marathon()->reports->log_view() as $log ) : ?>
				<tr>
					<td><?php echo esc_html( mysql2date( 'd M H:i', $log->created_at ) ); ?></td>
					<td><?php echo esc_html( $log->display_name ?? '#' . $log->admin_user_id ); ?></td>
					<td><?php echo esc_html( $log->action ); ?></td>
					<td><?php echo esc_html( $log->entity_type . ( $log->entity_id ? ' #' . $log->entity_id : '' ) ); ?></td>
					<td><?php echo esc_html( $log->details ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		self::footer();
	}

	public static function render_gallery(): void {
		self::guard( 'bmw_manage_event' );
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT g.*, p.guid FROM ' . BMW_Database::table( 'gallery' )
			. ' g LEFT JOIN ' . $wpdb->posts . ' p ON p.ID = g.image_id ORDER BY g.sort_order ASC'
		);
		self::header( __( 'Gallery', 'bmw-marathon' ), __( 'Gallery images shown on the public website.', 'bmw-marathon' ) );
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Image', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Title', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Category', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Order', 'bmw-marathon' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo $row->guid ? '<img src="' . esc_url( $row->guid ) . '" style="height:48px">' : '—'; ?></td>
					<td><?php echo esc_html( $row->title ); ?></td>
					<td><?php echo esc_html( $row->category ); ?></td>
					<td><?php echo esc_html( (string) $row->sort_order ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">
			<?php esc_html_e( 'Add gallery entries via the REST API (POST /wp-json/bmw-marathon/v1/admin/gallery with an image upload) or via wp-admin media library + the gallery table.', 'bmw-marathon' ); ?>
		</p>
		<?php
		self::footer();
	}

	public static function render_users(): void {
		self::guard( 'bmw_manage_settings' );
		self::header( __( 'Admin Users', 'bmw-marathon' ) );
		$users = get_users( array( 'role__in' => array( 'bmw_super_admin', 'bmw_event_manager', 'bmw_registration_operator', 'administrator' ) ) );
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'User', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Email', 'bmw-marathon' ); ?></th><th><?php esc_html_e( 'Roles', 'bmw-marathon' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $users as $user ) : ?>
				<tr>
					<td><?php echo esc_html( $user->display_name ); ?></td>
					<td><?php echo esc_html( $user->user_email ); ?></td>
					<td><?php echo esc_html( implode( ', ', $user->roles ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Assign the roles “Marathon Super Admin”, “Marathon Event Manager” or “Marathon Registration Operator” under Users → Profile.', 'bmw-marathon' ); ?></p>
		<?php
		self::footer();
	}

	public static function render_email(): void {
		self::guard( 'bmw_manage_settings' );
		self::settings_form( array( 'email' ), __( 'Email Settings', 'bmw-marathon' ), __( 'SMTP and notification settings. SMTP credentials are stored server-side only.', 'bmw-marathon' ) );
	}

	public static function render_backup(): void {
		self::guard( 'bmw_manage_reports' );
		self::header( __( 'Backup & Export', 'bmw-marathon' ) );
		?>
		<p><?php esc_html_e( 'Export full participant data (CSV / Excel / JSON) from the Reports screen, or download a database backup with a tool such as WP-CLI / phpMyAdmin:', 'bmw-marathon' ); ?></p>
		<p><code>wp db export backup.sql</code></p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( rest_url( 'bmw-marathon/v1/admin/export?format=csv' ), 'wp_rest' ) ); ?>"><?php esc_html_e( 'Export CSV', 'bmw-marathon' ); ?></a>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( rest_url( 'bmw-marathon/v1/admin/export?format=excel' ), 'wp_rest' ) ); ?>"><?php esc_html_e( 'Export Excel', 'bmw-marathon' ); ?></a>
		</p>
		<?php
		self::footer();
	}

	public static function render_settings(): void {
		self::guard( 'bmw_manage_settings' );
		self::settings_form( array( 'event', 'branding', 'contact', 'registration', 'form' ), __( 'Event Settings', 'bmw-marathon' ), __( 'All public website content is driven by these settings.', 'bmw-marathon' ) );
	}

	public static function render_plugin_settings(): void {
		self::guard( 'bmw_manage_settings' );
		self::settings_form( array( 'security' ), __( 'Plugin Settings', 'bmw-marathon' ), __( 'Security and API configuration. Add one allowed frontend origin per line (e.g. https://marathon.example.com).', 'bmw-marathon' ) );
	}

	private static function settings_form( array $groups, string $title, string $sub ): void {
		self::save_notice();
		$settings = bmw_marathon()->settings->all();

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['bmw_settings_nonce'] ) ) {
			check_admin_referer( 'bmw_settings_save', 'bmw_settings_nonce' );
			$incoming = array();
			foreach ( $groups as $group ) {
				if ( isset( $_POST[ $group ] ) && is_array( $_POST[ $group ] ) ) {
					$incoming[ $group ] = self::sanitize_group( $group, wp_unslash( $_POST[ $group ] ) );
				}
			}
			bmw_marathon()->settings->update( $incoming );
			BMW_Audit::log( 'settings_updated', 'settings', 0, implode( ',', $groups ) );
			wp_safe_redirect( admin_url( 'admin.php?page=' . sanitize_key( wp_unslash( $_GET['page'] ?? 'bmw-settings' ) ) . '&saved=1' ) );
			exit;
		}

		self::header( $title, $sub );
		?>
		<form method="post">
			<?php wp_nonce_field( 'bmw_settings_save', 'bmw_settings_nonce' ); ?>
			<?php foreach ( $groups as $group ) : ?>
				<?php $group_data = (array) ( $settings[ $group ] ?? array() ); ?>
				<table class="form-table">
					<?php foreach ( $group_data as $key => $value ) : ?>
						<?php if ( in_array( $key, array( 'smtp_pass', 'smtp_user', 'smtp_host', 'smtp_port' ), true ) && ! current_user_can( 'manage_options' ) ) { continue; } ?>
						<tr>
							<th scope="row"><label for="bmw-<?php echo esc_attr( $group . '-' . $key ); ?>"><?php echo esc_html( ucwords( str_replace( '_', ' ', $key ) ) ); ?></label></th>
							<td>
								<?php if ( is_array( $value ) ) : ?>
									<input type="text" id="bmw-<?php echo esc_attr( $group . '-' . $key ); ?>" name="<?php echo esc_attr( $group ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( implode( ', ', $value ) ); ?>" class="regular-text">
								<?php elseif ( 'about_bengali' === $key || 'declaration_bengali' === $key || 'allowed_origins' === $key || 'event_description' === $key ) : ?>
									<textarea id="bmw-<?php echo esc_attr( $group . '-' . $key ); ?>" name="<?php echo esc_attr( $group ); ?>[<?php echo esc_attr( $key ); ?>]" rows="4" class="large-text bengali"><?php echo esc_textarea( (string) $value ); ?></textarea>
								<?php elseif ( is_bool( $value ) ) : ?>
									<input type="hidden" name="<?php echo esc_attr( $group ); ?>[<?php echo esc_attr( $key ); ?>]" value="0">
									<input type="checkbox" id="bmw-<?php echo esc_attr( $group . '-' . $key ); ?>" name="<?php echo esc_attr( $group ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $value ); ?>>
								<?php else : ?>
									<input type="text" id="bmw-<?php echo esc_attr( $group . '-' . $key ); ?>" name="<?php echo esc_attr( $group ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) $value ); ?>" class="regular-text">
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
			<?php endforeach; ?>
			<p><button class="button button-primary"><?php esc_html_e( 'Save Settings', 'bmw-marathon' ); ?></button></p>
		</form>
		<?php
		self::footer();
	}

	private static function sanitize_group( string $group, array $data ): array {
		$out = array();
		foreach ( $data as $key => $value ) {
			$key = sanitize_key( $key );
			if ( is_array( $value ) ) {
				$out[ $key ] = array_map( 'sanitize_text_field', $value );
			} elseif ( in_array( $key, array( 'about_bengali', 'declaration_bengali', 'allowed_origins' ), true ) ) {
				$out[ $key ] = sanitize_textarea_field( $value );
			} elseif ( is_numeric( $value ) ) {
				$out[ $key ] = false !== strpos( (string) $value, '.' ) ? (float) $value : (int) $value;
			} elseif ( '0' === $value || '1' === $value ) {
				$out[ $key ] = (bool) (int) $value;
			} else {
				$out[ $key ] = sanitize_text_field( (string) $value );
			}
		}
		return $out;
	}
}
