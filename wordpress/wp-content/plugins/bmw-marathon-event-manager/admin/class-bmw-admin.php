<?php
/**
 * wp-admin interface for the marathon plugin (Bootstrap UI).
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
		wp_enqueue_style( 'bmw-bootstrap', BMW_MARATHON_URL . 'admin/assets/css/bootstrap.min.css', array(), '5.3.3' );
		wp_enqueue_style( 'bmw-bootstrap-icons', BMW_MARATHON_URL . 'admin/assets/css/bootstrap-icons.css', array( 'bmw-bootstrap' ), '1.11.3' );
		wp_enqueue_style( 'bmw-admin', BMW_MARATHON_URL . 'admin/assets/css/admin.css', array( 'bmw-bootstrap', 'bmw-bootstrap-icons' ), BMW_MARATHON_VERSION );
		wp_enqueue_script( 'bmw-bootstrap', BMW_MARATHON_URL . 'admin/assets/js/bootstrap.bundle.min.js', array(), '5.3.3', true );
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
			'bmw-marathon'        => array( __( 'Dashboard', 'bmw-marathon' ), 'read', array( __CLASS__, 'render_dashboard' ) ),
			'bmw-participants'    => array( __( 'Participants', 'bmw-marathon' ), 'bmw_manage_participants', array( __CLASS__, 'render_participants' ) ),
			'bmw-registrations'   => array( __( 'Registrations', 'bmw-marathon' ), 'bmw_manage_participants', array( __CLASS__, 'render_registrations' ) ),
			'bmw-categories'      => array( __( 'Race Categories', 'bmw-marathon' ), 'bmw_manage_event', array( __CLASS__, 'render_categories' ) ),
			'bmw-route'           => array( __( 'Marathon Route', 'bmw-marathon' ), 'bmw_manage_event', array( __CLASS__, 'render_route' ) ),
			'bmw-bib'             => array( __( 'BIB Management', 'bmw-marathon' ), 'bmw_manage_participants', array( __CLASS__, 'render_bib' ) ),
			'bmw-documents'       => array( __( 'Document Management', 'bmw-marathon' ), 'bmw_manage_documents', array( __CLASS__, 'render_documents' ) ),
			'bmw-payments'        => array( __( 'Payments', 'bmw-marathon' ), 'bmw_manage_payments', array( __CLASS__, 'render_payments' ) ),
			'bmw-receipts'        => array( __( 'Receipts', 'bmw-marathon' ), 'bmw_manage_participants', array( __CLASS__, 'render_receipts' ) ),
			'bmw-reports'         => array( __( 'Reports', 'bmw-marathon' ), 'bmw_manage_reports', array( __CLASS__, 'render_reports' ) ),
			'bmw-gallery'         => array( __( 'Gallery', 'bmw-marathon' ), 'bmw_manage_event', array( __CLASS__, 'render_gallery' ) ),
			'bmw-admin-users'     => array( __( 'Admin Users', 'bmw-marathon' ), 'bmw_manage_settings', array( __CLASS__, 'render_users' ) ),
			'bmw-email-settings'  => array( __( 'Email Settings', 'bmw-marathon' ), 'bmw_manage_settings', array( __CLASS__, 'render_email' ) ),
			'bmw-backup'          => array( __( 'Backup & Export', 'bmw-marathon' ), 'bmw_manage_reports', array( __CLASS__, 'render_backup' ) ),
			'bmw-settings'        => array( __( 'Event Settings', 'bmw-marathon' ), 'bmw_manage_settings', array( __CLASS__, 'render_settings' ) ),
			'bmw-plugin-settings' => array( __( 'Plugin Settings', 'bmw-marathon' ), 'bmw_manage_settings', array( __CLASS__, 'render_plugin_settings' ) ),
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

	private static function header( string $title, string $sub = '', string $icon = 'bi-trophy' ): void {
		?>
		<div class="wrap bmw-ui">
			<div class="bmw-hero">
				<div class="bmw-hero-accent"></div>
				<div class="d-flex align-items-center gap-3 flex-wrap">
					<span class="bmw-hero-icon"><i class="bi <?php echo esc_attr( $icon ); ?>"></i></span>
					<div class="flex-grow-1">
						<div class="d-flex align-items-center gap-2 flex-wrap">
							<h1 class="bmw-hero-title"><?php echo esc_html( $title ); ?></h1>
							<span class="bmw-chip">MARATHON-2026</span>
						</div>
						<?php if ( $sub ) : ?>
							<p class="bmw-hero-sub"><?php echo esc_html( $sub ); ?></p>
						<?php endif; ?>
					</div>
					<span class="bmw-hero-brand d-none d-md-inline">
						<i class="bi bi-people-fill me-1"></i><?php esc_html_e( 'BANKURA MORNING WALKERS GROUP', 'bmw-marathon' ); ?>
					</span>
				</div>
			</div>
			<div class="bmw-body">
		<?php
	}

	private static function footer(): void {
		?>
			</div>
			<p class="bmw-footer text-center">
				<i class="bi bi-heart-fill bmw-footer-heart"></i>
				<?php esc_html_e( 'MARATHON-2026 · organised by BANKURA MORNING WALKERS GROUP', 'bmw-marathon' ); ?>
			</p>
		</div>
		<?php
	}

	private static function card_open( string $title = '', string $icon = '', string $extra_class = '' ): void {
		?>
		<div class="card bmw-card shadow-sm <?php echo esc_attr( $extra_class ); ?>">
			<?php if ( $title ) : ?>
				<div class="card-header bg-white d-flex align-items-center gap-2">
					<?php if ( $icon ) : ?>
						<i class="bi <?php echo esc_attr( $icon ); ?> bmw-card-icon"></i>
					<?php endif; ?>
					<span class="fw-semibold"><?php echo esc_html( $title ); ?></span>
				</div>
			<?php endif; ?>
			<div class="card-body">
		<?php
	}

	private static function card_close(): void {
		?>
			</div>
		</div>
		<?php
	}

	private static function guard( string $cap ): void {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'bmw-marathon' ) );
		}
	}

	private static function save_notice(): void {
		if ( isset( $_GET['saved'] ) ) {
			echo '<div class="notice notice-success is-dismissible bmw-notice"><p><i class="bi bi-check-circle-fill me-1"></i>' . esc_html__( 'Settings saved.', 'bmw-marathon' ) . '</p></div>';
		}
	}

	private static function status_badge( string $status, string $fallback_label = '' ): string {
		$map = array(
			'approved'    => 'success',
			'completed'   => 'success',
			'pending'     => 'warning text-dark',
			'partial'     => 'warning text-dark',
			'rejected'    => 'danger',
			'failed'      => 'danger',
			'not_found'   => 'secondary',
			'refunded'    => 'info text-dark',
		);
		$tone = $map[ $status ] ?? 'secondary';
		return '<span class="badge rounded-pill text-bg-' . esc_attr( $tone ) . ' bmw-badge">' . esc_html( $fallback_label ? $fallback_label : ucwords( $status ) ) . '</span>';
	}

	public static function render_dashboard(): void {
		$stats = bmw_marathon()->reports->dashboard();
		self::header( __( 'Marathon Dashboard', 'bmw-marathon' ), __( 'Live overview of registrations, participants and payments.', 'bmw-marathon' ), 'bi-speedometer2' );
		?>
		<div class="row g-3 mb-4">
			<?php
			$cards = array(
				array( __( 'Total Participants', 'bmw-marathon' ), (string) $stats['total_participants'], 'bi-person-check', 'marathon' ),
				array( __( 'Total Registrations', 'bmw-marathon' ), (string) $stats['total_registrations'], 'bi-clipboard-check', 'royal' ),
				array( __( "Today's Registrations", 'bmw-marathon' ), (string) $stats['today_registrations'], 'bi-calendar-day', 'nature' ),
				array( __( 'Approved', 'bmw-marathon' ), (string) $stats['approved'], 'bi-patch-check', 'nature' ),
				array( __( 'Pending', 'bmw-marathon' ), (string) $stats['pending'], 'bi-hourglass-split', 'amber' ),
				array( __( 'Rejected', 'bmw-marathon' ), (string) $stats['rejected'], 'bi-x-circle', 'marathon' ),
				array( __( 'Payment Completed', 'bmw-marathon' ), (string) $stats['payment_completed'], 'bi-cash-coin', 'nature' ),
				array( __( 'Payment Pending', 'bmw-marathon' ), (string) $stats['payment_pending'], 'bi-wallet2', 'amber' ),
			);
			foreach ( $cards as $card ) :
				?>
				<div class="col-6 col-md-4 col-xl-3">
					<div class="card bmw-stat shadow-sm h-100">
						<div class="card-body d-flex align-items-center gap-3">
							<span class="bmw-stat-icon bmw-stat-icon-<?php echo esc_attr( $card[3] ); ?>"><i class="bi <?php echo esc_attr( $card[2] ); ?>"></i></span>
							<div>
								<div class="bmw-stat-value"><?php echo esc_html( $card[1] ); ?></div>
								<div class="bmw-stat-label"><?php echo esc_html( $card[0] ); ?></div>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="row g-3">
			<div class="col-12 col-lg-8">
				<?php self::card_open( __( 'Registration & Payment Summary', 'bmw-marathon' ), 'bi-bar-chart-line' ); ?>
					<div class="table-responsive">
						<table class="table table-hover align-middle mb-0">
							<tbody>
								<tr>
									<td><i class="bi bi-person-check me-2 bmw-td-icon"></i><?php esc_html_e( 'Approved participants', 'bmw-marathon' ); ?></td>
									<td class="text-end"><?php echo self::status_badge( 'approved', (string) $stats['approved'] ); ?></td>
								</tr>
								<tr>
									<td><i class="bi bi-hourglass-split me-2 bmw-td-icon"></i><?php esc_html_e( 'Registrations awaiting review', 'bmw-marathon' ); ?></td>
									<td class="text-end"><?php echo self::status_badge( 'pending', (string) $stats['pending'] ); ?></td>
								</tr>
								<tr>
									<td><i class="bi bi-cash-coin me-2 bmw-td-icon"></i><?php esc_html_e( 'Payments completed', 'bmw-marathon' ); ?></td>
									<td class="text-end"><?php echo self::status_badge( 'completed', (string) $stats['payment_completed'] ); ?></td>
								</tr>
								<tr>
									<td><i class="bi bi-wallet2 me-2 bmw-td-icon"></i><?php esc_html_e( 'Payments pending', 'bmw-marathon' ); ?></td>
									<td class="text-end"><?php echo self::status_badge( 'pending', (string) $stats['payment_pending'] ); ?></td>
								</tr>
								<tr class="table-light">
									<td class="fw-semibold"><i class="bi bi-graph-up-arrow me-2 bmw-td-icon"></i><?php esc_html_e( 'Total revenue collected', 'bmw-marathon' ); ?></td>
									<td class="text-end fw-bold bmw-revenue">₹<?php echo esc_html( number_format( (float) $stats['total_revenue'], 2 ) ); ?></td>
								</tr>
							</tbody>
						</table>
					</div>
				<?php self::card_close(); ?>
			</div>
			<div class="col-12 col-lg-4">
				<?php self::card_open( __( 'Quick Actions', 'bmw-marathon' ), 'bi-lightning-charge' ); ?>
					<div class="d-grid gap-2">
						<a class="btn bmw-btn-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=bmw-registrations' ) ); ?>"><i class="bi bi-inbox me-1"></i><?php esc_html_e( 'Review pending registrations', 'bmw-marathon' ); ?></a>
						<a class="btn bmw-btn-outline" href="<?php echo esc_url( admin_url( 'admin.php?page=bmw-bib' ) ); ?>"><i class="bi bi-person-badge me-1"></i><?php esc_html_e( 'BIB management', 'bmw-marathon' ); ?></a>
						<a class="btn bmw-btn-outline" href="<?php echo esc_url( admin_url( 'admin.php?page=bmw-reports' ) ); ?>"><i class="bi bi-file-earmark-bar-graph me-1"></i><?php esc_html_e( 'Reports & exports', 'bmw-marathon' ); ?></a>
						<a class="btn bmw-btn-outline" href="<?php echo esc_url( admin_url( 'admin.php?page=bmw-settings' ) ); ?>"><i class="bi bi-gear me-1"></i><?php esc_html_e( 'Event settings', 'bmw-marathon' ); ?></a>
					</div>
				<?php self::card_close(); ?>
			</div>
		</div>
		<?php
		self::footer();
	}

	public static function render_participants(): void {
		self::guard( 'bmw_manage_participants' );
		self::header( __( 'Participants', 'bmw-marathon' ), __( 'Review, approve and manage marathon participants.', 'bmw-marathon' ), 'bi-people' );
		self::participants_table( '' );
		self::footer();
	}

	public static function render_registrations(): void {
		self::guard( 'bmw_manage_participants' );
		self::header( __( 'Registrations', 'bmw-marathon' ), __( 'Pending registrations awaiting verification.', 'bmw-marathon' ), 'bi-inbox' );
		self::participants_table( 'pending' );
		self::footer();
	}

	private static function participants_table( string $status ): void {
		global $wpdb;
		$reg  = bmw_marathon()->registrations;
		$args = array(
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
				echo '<div class="notice notice-success is-dismissible bmw-notice"><p><i class="bi bi-check-circle-fill me-1"></i>' . esc_html__( 'Participant status updated.', 'bmw-marathon' ) . '</p></div>';
			}
		}

		$result = $reg->query_participants( $args );
		$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'bmw-participants';
		?>
		<?php self::card_open( __( 'Participant List', 'bmw-marathon' ), 'bi-table', 'p-0' ); ?>
		<div class="px-3 pt-3 pb-2 border-bottom d-flex flex-wrap gap-2 align-items-center justify-content-between">
			<form method="get" class="d-flex gap-2 flex-grow-1" style="max-width:480px">
				<input type="hidden" name="page" value="<?php echo esc_attr( $page ); ?>">
				<input type="search" name="s" value="<?php echo esc_attr( $args['search'] ); ?>" class="form-control" placeholder="<?php esc_attr_e( 'Search name, Reg ID, BIB, mobile…', 'bmw-marathon' ); ?>">
				<button class="btn bmw-btn-primary px-4"><?php esc_html_e( 'Search', 'bmw-marathon' ); ?></button>
			</form>
			<span class="text-muted small"><?php echo esc_html( sprintf( __( '%d participant(s) found', 'bmw-marathon' ), (int) $result['total'] ) ); ?></span>
		</div>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="bmw-thead">
					<tr>
						<th><?php esc_html_e( 'Reg. ID', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Name', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'BIB', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Category', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Mobile', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Status', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Payment', 'bmw-marathon' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Actions', 'bmw-marathon' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $result['items'] ) ) : ?>
					<tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-inbox me-2"></i><?php esc_html_e( 'No participants found.', 'bmw-marathon' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $result['items'] as $row ) : ?>
						<tr>
							<td><code class="bmw-code"><?php echo esc_html( $row->registration_id ); ?></code></td>
							<td>
								<span class="fw-semibold d-block"><?php echo esc_html( $row->full_name ); ?></span>
								<small class="text-muted"><?php echo esc_html( $row->age . ' yrs · ' . $row->gender ); ?></small>
							</td>
							<td><?php echo esc_html( $row->bib_number ?: '—' ); ?></td>
							<td><?php echo esc_html( $row->race_category ); ?></td>
							<td><?php echo esc_html( $row->mobile_number ); ?></td>
							<td><?php echo wp_kses_post( self::status_badge( (string) $row->registration_status ) ); ?></td>
							<td><?php echo wp_kses_post( self::status_badge( (string) $row->payment_status ) ); ?></td>
							<td class="text-end">
								<div class="d-inline-flex gap-1">
									<a class="btn btn-sm bmw-btn-approve" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=' . $page . '&action=approve&participant=' . (int) $row->id ), 'bmw_participant_action' ) ); ?>"><i class="bi bi-check-lg"></i> <?php esc_html_e( 'Approve', 'bmw-marathon' ); ?></a>
									<a class="btn btn-sm bmw-btn-reject" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=' . $page . '&action=reject&participant=' . (int) $row->id ), 'bmw_participant_action' ) ); ?>"><i class="bi bi-x-lg"></i> <?php esc_html_e( 'Reject', 'bmw-marathon' ); ?></a>
									<a class="btn btn-sm bmw-btn-outline" href="<?php echo esc_url( rest_url( 'bmw-marathon/v1/registration/receipt/' . rawurlencode( $row->registration_id ) ) ); ?>" target="_blank"><i class="bi bi-receipt"></i> <?php esc_html_e( 'Receipt', 'bmw-marathon' ); ?></a>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
		$pages = (int) ceil( $result['total'] / $result['per_page'] );
		if ( $pages > 1 ) {
			echo '<div class="px-3 py-3 border-top bg-light"><ul class="pagination bmw-pagination mb-0 justify-content-center">';
			echo wp_kses_post( paginate_links( array(
				'base'    => add_query_arg( 'paged', '%#%' ),
				'total'   => $pages,
				'current' => $result['page'],
				'prev_text' => '<i class="bi bi-chevron-left"></i>',
				'next_text' => '<i class="bi bi-chevron-right"></i>',
			) ) );
			echo '</ul></div>';
		}
		self::card_close();
	}

	public static function render_categories(): void {
		self::guard( 'bmw_manage_event' );
		self::header( __( 'Race Categories', 'bmw-marathon' ), __( 'Edit race categories, fees and age limits.', 'bmw-marathon' ), 'bi-signpost-split' );
		$cats = BMW_Categories::all( false );
		self::card_open( __( 'Categories', 'bmw-marathon' ), 'bi-list-ul', 'p-0' );
		?>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="bmw-thead">
					<tr>
						<th><?php esc_html_e( 'Name', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Distance (km)', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Fee', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Min Age', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Max Age', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Active', 'bmw-marathon' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $cats as $cat ) : ?>
					<tr>
						<td class="fw-semibold"><?php echo esc_html( $cat->name ); ?></td>
						<td><span class="bmw-distance"><?php echo esc_html( (string) $cat->distance_km ); ?></span> <?php esc_html_e( 'km', 'bmw-marathon' ); ?></td>
						<td>₹<?php echo esc_html( number_format( (float) $cat->fee, 2 ) ); ?></td>
						<td><?php echo esc_html( (string) $cat->min_age ); ?></td>
						<td><?php echo esc_html( $cat->max_age ?? '—' ); ?></td>
						<td><?php echo $cat->is_active ? '<i class="bi bi-check-circle-fill bmw-icon-yes"></i>' : '<i class="bi bi-dash-circle text-muted"></i>'; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="px-3 py-3 border-top bg-light d-flex flex-wrap gap-2">
			<a class="btn bmw-btn-primary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=bmw_race_category' ) ); ?>"><i class="bi bi-pencil-square me-1"></i><?php esc_html_e( 'Manage Race Categories', 'bmw-marathon' ); ?></a>
		</div>
		<?php
		self::card_close();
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
		self::header( __( 'Marathon Route', 'bmw-marathon' ), __( 'Route locations, coordinates and sequence. Coordinates are provisional until verified.', 'bmw-marathon' ), 'bi-signpost-2' );
		?>
		<form method="post">
			<?php wp_nonce_field( 'bmw_route_save', 'bmw_route_nonce' ); ?>
			<?php self::card_open( __( 'Route Locations', 'bmw-marathon' ), 'bi-geo-alt', 'p-0' ); ?>
			<div class="alert alert-warning d-flex align-items-center gap-2 mx-3 mt-3 mb-0 py-2 small">
				<i class="bi bi-exclamation-triangle-fill"></i>
				<?php esc_html_e( 'Mark the route as verified in Event Settings once coordinates are confirmed — the public map badge follows this flag.', 'bmw-marathon' ); ?>
			</div>
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead class="bmw-thead">
						<tr>
							<th style="width:80px"><?php esc_html_e( 'Seq', 'bmw-marathon' ); ?></th>
							<th><?php esc_html_e( 'Location', 'bmw-marathon' ); ?></th>
							<th style="width:150px"><?php esc_html_e( 'Latitude', 'bmw-marathon' ); ?></th>
							<th style="width:150px"><?php esc_html_e( 'Longitude', 'bmw-marathon' ); ?></th>
							<th><?php esc_html_e( 'Description', 'bmw-marathon' ); ?></th>
							<th class="text-center"><?php esc_html_e( 'Start', 'bmw-marathon' ); ?></th>
							<th class="text-center"><?php esc_html_e( 'Finish', 'bmw-marathon' ); ?></th>
							<th class="text-center"><?php esc_html_e( 'Active', 'bmw-marathon' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><input type="number" name="locations[<?php echo (int) $row->id; ?>][sequence_order]" value="<?php echo (int) $row->sequence_order; ?>" class="form-control form-control-sm"></td>
							<td><input type="text" name="locations[<?php echo (int) $row->id; ?>][location_name]" value="<?php echo esc_attr( $row->location_name ); ?>" class="form-control form-control-sm"></td>
							<td><input type="number" step="0.0000001" name="locations[<?php echo (int) $row->id; ?>][latitude]" value="<?php echo esc_attr( (string) $row->latitude ); ?>" class="form-control form-control-sm"></td>
							<td><input type="number" step="0.0000001" name="locations[<?php echo (int) $row->id; ?>][longitude]" value="<?php echo esc_attr( (string) $row->longitude ); ?>" class="form-control form-control-sm"></td>
							<td><input type="text" name="locations[<?php echo (int) $row->id; ?>][description]" value="<?php echo esc_attr( $row->description ); ?>" class="form-control form-control-sm"></td>
							<td class="text-center"><input type="checkbox" name="locations[<?php echo (int) $row->id; ?>][is_start]" value="1" <?php checked( $row->is_start ); ?> class="form-check-input"></td>
							<td class="text-center"><input type="checkbox" name="locations[<?php echo (int) $row->id; ?>][is_finish]" value="1" <?php checked( $row->is_finish ); ?> class="form-check-input"></td>
							<td class="text-center"><input type="checkbox" name="locations[<?php echo (int) $row->id; ?>][is_active]" value="1" <?php checked( $row->is_active ); ?> class="form-check-input"></td>
						</tr>
					<?php endforeach; ?>
					<tr class="bmw-new-row">
						<td><input type="number" name="new[sequence_order]" value="<?php echo count( $rows ) + 1; ?>" class="form-control form-control-sm"></td>
						<td><input type="text" name="new[location_name]" class="form-control form-control-sm" placeholder="<?php esc_attr_e( 'New location name', 'bmw-marathon' ); ?>"></td>
						<td><input type="number" step="0.0000001" name="new[latitude]" class="form-control form-control-sm" placeholder="23.23"></td>
						<td><input type="number" step="0.0000001" name="new[longitude]" class="form-control form-control-sm" placeholder="87.07"></td>
						<td><input type="text" name="new[description]" class="form-control form-control-sm"></td>
						<td colspan="3"></td>
					</tr>
					</tbody>
				</table>
			</div>
			<div class="px-3 py-3 border-top bg-light">
				<button class="btn bmw-btn-primary"><i class="bi bi-save me-1"></i><?php esc_html_e( 'Save Route', 'bmw-marathon' ); ?></button>
			</div>
			<?php self::card_close(); ?>
		</form>
		<?php
		self::footer();
	}

	public static function render_bib(): void {
		self::guard( 'bmw_manage_participants' );
		global $wpdb;
		$table = BMW_Database::table( 'participants' );
		$next  = bmw_marathon()->registrations->generate_bib_number( bmw_marathon()->registrations->current_event_id() );
		self::header( __( 'BIB Management', 'bmw-marathon' ), sprintf( __( 'Next auto BIB: %s', 'bmw-marathon' ), $next ), 'bi-person-badge' );
		$rows = $wpdb->get_results( "SELECT id, registration_id, full_name, bib_number, race_category FROM $table ORDER BY id ASC LIMIT 500" );
		self::card_open( __( 'Assigned BIBs', 'bmw-marathon' ), 'bi-collection', 'p-0' );
		?>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="bmw-thead">
					<tr>
						<th><?php esc_html_e( 'Reg. ID', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Name', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Category', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'BIB', 'bmw-marathon' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><code class="bmw-code"><?php echo esc_html( $row->registration_id ); ?></code></td>
						<td class="fw-semibold"><?php echo esc_html( $row->full_name ); ?></td>
						<td><?php echo esc_html( $row->race_category ); ?></td>
						<td><?php echo $row->bib_number ? '<span class="badge text-bg-royal bmw-badge">' . esc_html( $row->bib_number ) . '</span>' : '—'; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		self::card_close();
		self::footer();
	}

	public static function render_documents(): void {
		self::guard( 'bmw_manage_documents' );
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT d.*, p.full_name, p.registration_id FROM ' . BMW_Database::table( 'documents' )
			. ' d LEFT JOIN ' . BMW_Database::table( 'participants' ) . ' p ON p.id = d.participant_id ORDER BY d.uploaded_at DESC LIMIT 200'
		);
		self::header( __( 'Document Management', 'bmw-marathon' ), __( 'Private storage — documents are served only through authenticated endpoints.', 'bmw-marathon' ), 'bi-file-earmark-lock' );
		self::card_open( __( 'Uploaded Documents', 'bmw-marathon' ), 'bi-folder2-open', 'p-0' );
		?>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="bmw-thead">
					<tr>
						<th><?php esc_html_e( 'Participant', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Type', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'File', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Size', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Uploaded', 'bmw-marathon' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'View', 'bmw-marathon' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row->full_name ); ?> <code class="bmw-code"><?php echo esc_html( $row->registration_id ); ?></code></td>
						<td><span class="badge text-bg-light border bmw-badge"><?php echo esc_html( $row->document_type ); ?></span></td>
						<td><i class="bi bi-file-earmark-text me-1 text-muted"></i><?php echo esc_html( $row->original_filename ); ?></td>
						<td><?php echo esc_html( number_format( (float) $row->file_size / 1024, 0 ) ); ?> KB</td>
						<td><?php echo esc_html( mysql2date( 'd M Y H:i', $row->uploaded_at ) ); ?></td>
						<td class="text-end"><a class="btn btn-sm bmw-btn-outline" href="<?php echo esc_url( rest_url( 'bmw-marathon/v1/admin/documents/' . (int) $row->id ) ); ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i> <?php esc_html_e( 'Open', 'bmw-marathon' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		self::card_close();
		self::footer();
	}

	public static function render_payments(): void {
		self::guard( 'bmw_manage_payments' );
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT pay.*, p.full_name, p.registration_id FROM ' . BMW_Database::table( 'payments' )
			. ' pay LEFT JOIN ' . BMW_Database::table( 'participants' ) . ' p ON p.id = pay.participant_id ORDER BY pay.created_at DESC LIMIT 300'
		);
		self::header( __( 'Payments', 'bmw-marathon' ), __( 'Registration fee payments and transactions.', 'bmw-marathon' ), 'bi-cash-stack' );
		self::card_open( __( 'Transactions', 'bmw-marathon' ), 'bi-receipt-cutoff', 'p-0' );
		?>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="bmw-thead">
					<tr>
						<th><?php esc_html_e( 'Participant', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Amount', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Method', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Txn ID', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Status', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Paid At', 'bmw-marathon' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row->full_name ); ?> <code class="bmw-code"><?php echo esc_html( $row->registration_id ); ?></code></td>
						<td class="fw-semibold">₹<?php echo esc_html( number_format( (float) $row->amount, 2 ) ); ?></td>
						<td><?php echo esc_html( $row->payment_method ); ?></td>
						<td><?php echo esc_html( $row->transaction_id ?: '—' ); ?></td>
						<td><?php echo wp_kses_post( self::status_badge( (string) $row->payment_status ) ); ?></td>
						<td><?php echo esc_html( $row->paid_at ? mysql2date( 'd M Y H:i', $row->paid_at ) : '—' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		self::card_close();
		self::footer();
	}

	public static function render_receipts(): void {
		self::guard( 'bmw_manage_participants' );
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT r.*, p.registration_id, p.full_name FROM ' . BMW_Database::table( 'receipts' )
			. ' r LEFT JOIN ' . BMW_Database::table( 'participants' ) . ' p ON p.id = r.participant_id ORDER BY r.generated_at DESC LIMIT 300'
		);
		self::header( __( 'Receipts', 'bmw-marathon' ), __( 'Generated registration receipts with QR verification.', 'bmw-marathon' ), 'bi-receipt' );
		self::card_open( __( 'Generated Receipts', 'bmw-marathon' ), 'bi-files', 'p-0' );
		?>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="bmw-thead">
					<tr>
						<th><?php esc_html_e( 'Receipt No.', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Reg. ID', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Participant', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Generated', 'bmw-marathon' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'PDF', 'bmw-marathon' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><code class="bmw-code"><?php echo esc_html( $row->receipt_number ); ?></code></td>
						<td><code class="bmw-code"><?php echo esc_html( $row->registration_id ); ?></code></td>
						<td class="fw-semibold"><?php echo esc_html( $row->full_name ); ?></td>
						<td><?php echo esc_html( mysql2date( 'd M Y H:i', $row->generated_at ) ); ?></td>
						<td class="text-end"><a class="btn btn-sm bmw-btn-outline" href="<?php echo esc_url( rest_url( 'bmw-marathon/v1/registration/receipt/' . rawurlencode( $row->registration_id ) ) ); ?>" target="_blank"><i class="bi bi-file-earmark-pdf"></i> <?php esc_html_e( 'Open', 'bmw-marathon' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		self::card_close();
		self::footer();
	}

	public static function render_reports(): void {
		self::guard( 'bmw_manage_reports' );
		$stats = bmw_marathon()->reports->dashboard();
		self::header( __( 'Reports', 'bmw-marathon' ), __( 'Registration statistics, exports and audit trail.', 'bmw-marathon' ), 'bi-file-earmark-bar-graph' );
		?>
		<div class="row g-3 mb-4">
			<div class="col-12 col-md-6 col-xl-3">
				<div class="card bmw-stat shadow-sm h-100"><div class="card-body d-flex align-items-center gap-3">
					<span class="bmw-stat-icon bmw-stat-icon-marathon"><i class="bi bi-person-check"></i></span>
					<div><div class="bmw-stat-value"><?php echo esc_html( (string) $stats['total_participants'] ); ?></div><div class="bmw-stat-label"><?php esc_html_e( 'Participants', 'bmw-marathon' ); ?></div></div>
				</div></div>
			</div>
			<div class="col-12 col-md-6 col-xl-3">
				<div class="card bmw-stat shadow-sm h-100"><div class="card-body d-flex align-items-center gap-3">
					<span class="bmw-stat-icon bmw-stat-icon-nature"><i class="bi bi-cash-coin"></i></span>
					<div><div class="bmw-stat-value">₹<?php echo esc_html( number_format( (float) $stats['total_revenue'], 2 ) ); ?></div><div class="bmw-stat-label"><?php esc_html_e( 'Revenue', 'bmw-marathon' ); ?></div></div>
				</div></div>
			</div>
		</div>

		<div class="row g-3">
			<div class="col-12 col-lg-5">
				<?php self::card_open( __( 'Registrations by Category', 'bmw-marathon' ), 'bi-signpost-split' ); ?>
					<?php
					$max = 1;
					foreach ( (array) $stats['categories'] as $cat ) {
						$max = max( $max, (int) $cat['count'] );
					}
					?>
					<?php foreach ( (array) $stats['categories'] as $cat ) : ?>
						<div class="mb-3">
							<div class="d-flex justify-content-between small mb-1">
								<span class="fw-semibold"><?php echo esc_html( $cat['name'] ); ?></span>
								<span class="text-muted"><?php echo esc_html( (string) $cat['count'] ); ?></span>
							</div>
							<div class="progress bmw-progress" role="progressbar" aria-valuenow="<?php echo (int) ( 100 * $cat['count'] / $max ); ?>" aria-valuemin="0" aria-valuemax="100">
								<div class="progress-bar bmw-progress-bar" style="width:<?php echo (int) ( 100 * $cat['count'] / $max ); ?>%"></div>
							</div>
						</div>
					<?php endforeach; ?>
					<?php if ( empty( $stats['categories'] ) ) : ?>
						<p class="text-muted mb-0"><?php esc_html_e( 'No registrations yet.', 'bmw-marathon' ); ?></p>
					<?php endif; ?>
				<?php self::card_close(); ?>
			</div>
			<div class="col-12 col-lg-7">
				<?php self::card_open( __( 'Recent Activity', 'bmw-marathon' ), 'bi-clock-history', 'p-0' ); ?>
					<div class="table-responsive">
						<table class="table table-sm table-hover align-middle mb-0">
							<thead class="bmw-thead">
								<tr>
									<th><?php esc_html_e( 'When', 'bmw-marathon' ); ?></th>
									<th><?php esc_html_e( 'User', 'bmw-marathon' ); ?></th>
									<th><?php esc_html_e( 'Action', 'bmw-marathon' ); ?></th>
									<th><?php esc_html_e( 'Entity', 'bmw-marathon' ); ?></th>
									<th><?php esc_html_e( 'Details', 'bmw-marathon' ); ?></th>
								</tr>
							</thead>
							<tbody>
							<?php foreach ( bmw_marathon()->reports->log_view() as $log ) : ?>
								<tr>
									<td class="text-nowrap"><?php echo esc_html( mysql2date( 'd M H:i', $log->created_at ) ); ?></td>
									<td><?php echo esc_html( $log->display_name ?? '#' . $log->admin_user_id ); ?></td>
									<td><span class="badge text-bg-light border bmw-badge"><?php echo esc_html( $log->action ); ?></span></td>
									<td><?php echo esc_html( $log->entity_type . ( $log->entity_id ? ' #' . $log->entity_id : '' ) ); ?></td>
									<td class="text-muted small"><?php echo esc_html( $log->details ); ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php self::card_close(); ?>
			</div>
		</div>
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
		self::header( __( 'Gallery', 'bmw-marathon' ), __( 'Gallery images shown on the public website.', 'bmw-marathon' ), 'bi-images' );
		self::card_open( __( 'Gallery Images', 'bmw-marathon' ), 'bi-grid-3x3', 'p-0' );
		?>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="bmw-thead">
					<tr>
						<th><?php esc_html_e( 'Image', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Title', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Category', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Order', 'bmw-marathon' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo $row->guid ? '<img src="' . esc_url( $row->guid ) . '" class="bmw-thumb" alt="">' : '—'; ?></td>
						<td class="fw-semibold"><?php echo esc_html( $row->title ); ?></td>
						<td><span class="badge text-bg-light border bmw-badge"><?php echo esc_html( $row->category ); ?></span></td>
						<td><?php echo esc_html( (string) $row->sort_order ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="px-3 py-3 border-top bg-light">
			<p class="description mb-0">
				<i class="bi bi-info-circle me-1"></i>
				<?php esc_html_e( 'Add gallery entries via the REST API (POST /wp-json/bmw-marathon/v1/admin/gallery with an image upload) or via wp-admin media library + the gallery table.', 'bmw-marathon' ); ?>
			</p>
		</div>
		<?php
		self::card_close();
		self::footer();
	}

	public static function render_users(): void {
		self::guard( 'bmw_manage_settings' );
		self::header( __( 'Admin Users', 'bmw-marathon' ), __( 'Team members with marathon management roles.', 'bmw-marathon' ), 'bi-person-gear' );
		$users = get_users( array( 'role__in' => array( 'bmw_super_admin', 'bmw_event_manager', 'bmw_registration_operator', 'administrator' ) ) );
		self::card_open( __( 'Users', 'bmw-marathon' ), 'bi-people-fill', 'p-0' );
		?>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="bmw-thead">
					<tr>
						<th><?php esc_html_e( 'User', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Email', 'bmw-marathon' ); ?></th>
						<th><?php esc_html_e( 'Roles', 'bmw-marathon' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $users as $user ) : ?>
					<tr>
						<td class="fw-semibold"><i class="bi bi-person-circle me-2 text-muted"></i><?php echo esc_html( $user->display_name ); ?></td>
						<td><?php echo esc_html( $user->user_email ); ?></td>
						<td>
							<?php foreach ( (array) $user->roles as $role ) : ?>
								<span class="badge text-bg-royal bmw-badge me-1"><?php echo esc_html( $role ); ?></span>
							<?php endforeach; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="px-3 py-3 border-top bg-light">
			<p class="description mb-0">
				<i class="bi bi-info-circle me-1"></i>
				<?php esc_html_e( 'Assign the roles “Marathon Super Admin”, “Marathon Event Manager” or “Marathon Registration Operator” under Users → Profile.', 'bmw-marathon' ); ?>
			</p>
		</div>
		<?php
		self::card_close();
		self::footer();
	}

	public static function render_email(): void {
		self::guard( 'bmw_manage_settings' );
		self::settings_form( array( 'email' ), __( 'Email Settings', 'bmw-marathon' ), __( 'SMTP and notification settings. SMTP credentials are stored server-side only.', 'bmw-marathon' ), 'bi-envelope-gear' );
	}

	public static function render_backup(): void {
		self::guard( 'bmw_manage_reports' );
		self::header( __( 'Backup & Export', 'bmw-marathon' ), __( 'Download participant data and database backups.', 'bmw-marathon' ), 'bi-cloud-arrow-down' );
		?>
		<div class="row g-3">
			<div class="col-12 col-lg-6">
				<?php self::card_open( __( 'Participant Data Export', 'bmw-marathon' ), 'bi-download' ); ?>
					<p class="text-muted small"><?php esc_html_e( 'Export full participant data (CSV / Excel / JSON). CSV and Excel are available here; JSON via the REST API.', 'bmw-marathon' ); ?></p>
					<div class="d-flex flex-wrap gap-2">
						<a class="btn bmw-btn-primary" href="<?php echo esc_url( wp_nonce_url( rest_url( 'bmw-marathon/v1/admin/export?format=csv' ), 'wp_rest' ) ); ?>"><i class="bi bi-filetype-csv me-1"></i><?php esc_html_e( 'Export CSV', 'bmw-marathon' ); ?></a>
						<a class="btn bmw-btn-outline" href="<?php echo esc_url( wp_nonce_url( rest_url( 'bmw-marathon/v1/admin/export?format=excel' ), 'wp_rest' ) ); ?>"><i class="bi bi-filetype-xlsx me-1"></i><?php esc_html_e( 'Export Excel', 'bmw-marathon' ); ?></a>
					</div>
				<?php self::card_close(); ?>
			</div>
			<div class="col-12 col-lg-6">
				<?php self::card_open( __( 'Database Backup', 'bmw-marathon' ), 'bi-database' ); ?>
					<p class="text-muted small"><?php esc_html_e( 'Download a full database backup with a tool such as WP-CLI or phpMyAdmin:', 'bmw-marathon' ); ?></p>
					<p><code class="bmw-code bmw-code-lg">wp db export backup.sql</code></p>
				<?php self::card_close(); ?>
			</div>
		</div>
		<?php
		self::footer();
	}

	public static function render_settings(): void {
		self::guard( 'bmw_manage_settings' );
		self::settings_form( array( 'event', 'branding', 'contact', 'registration', 'form' ), __( 'Event Settings', 'bmw-marathon' ), __( 'All public website content is driven by these settings.', 'bmw-marathon' ), 'bi-gear' );
	}

	public static function render_plugin_settings(): void {
		self::guard( 'bmw_manage_settings' );
		self::settings_form( array( 'security' ), __( 'Plugin Settings', 'bmw-marathon' ), __( 'Security and API configuration. Add one allowed frontend origin per line (e.g. https://marathon.example.com).', 'bmw-marathon' ), 'bi-shield-lock' );
	}

	private static function settings_form( array $groups, string $title, string $sub, string $icon = 'bi-gear' ): void {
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

		self::header( $title, $sub, $icon );
		?>
		<form method="post">
			<?php wp_nonce_field( 'bmw_settings_save', 'bmw_settings_nonce' ); ?>
			<?php foreach ( $groups as $group ) : ?>
				<?php
				$group_data = (array) ( $settings[ $group ] ?? array() );
				$group_titles = array(
					'event'        => __( 'Event', 'bmw-marathon' ),
					'branding'     => __( 'Branding', 'bmw-marathon' ),
					'contact'      => __( 'Contact', 'bmw-marathon' ),
					'registration' => __( 'Registration', 'bmw-marathon' ),
					'form'         => __( 'Registration Form', 'bmw-marathon' ),
					'security'     => __( 'Security', 'bmw-marathon' ),
					'email'        => __( 'Email', 'bmw-marathon' ),
				);
				self::card_open( $group_titles[ $group ] ?? ucwords( $group ), 'bi-sliders', 'mb-3' );
				?>
				<div class="row">
					<?php foreach ( $group_data as $key => $value ) : ?>
						<?php if ( in_array( $key, array( 'smtp_pass', 'smtp_user', 'smtp_host', 'smtp_port' ), true ) && ! current_user_can( 'manage_options' ) ) { continue; } ?>
						<div class="col-12 col-lg-6 mb-3">
							<label class="form-label fw-semibold" for="bmw-<?php echo esc_attr( $group . '-' . $key ); ?>">
								<?php echo esc_html( ucwords( str_replace( '_', ' ', $key ) ) ); ?>
							</label>
							<?php if ( is_array( $value ) ) : ?>
								<input type="text" id="bmw-<?php echo esc_attr( $group . '-' . $key ); ?>" name="<?php echo esc_attr( $group ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( implode( ', ', $value ) ); ?>" class="form-control">
							<?php elseif ( 'about_bengali' === $key || 'declaration_bengali' === $key || 'guardian_consent_bengali' === $key || 'allowed_origins' === $key || 'event_description' === $key ) : ?>
								<textarea id="bmw-<?php echo esc_attr( $group . '-' . $key ); ?>" name="<?php echo esc_attr( $group ); ?>[<?php echo esc_attr( $key ); ?>]" rows="4" class="form-control bengali"><?php echo esc_textarea( (string) $value ); ?></textarea>
							<?php elseif ( is_bool( $value ) ) : ?>
								<div class="form-check form-switch">
									<input type="hidden" name="<?php echo esc_attr( $group ); ?>[<?php echo esc_attr( $key ); ?>]" value="0">
									<input type="checkbox" id="bmw-<?php echo esc_attr( $group . '-' . $key ); ?>" name="<?php echo esc_attr( $group ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $value ); ?> class="form-check-input">
								</div>
							<?php else : ?>
								<input type="text" id="bmw-<?php echo esc_attr( $group . '-' . $key ); ?>" name="<?php echo esc_attr( $group ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) $value ); ?>" class="form-control">
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
				<?php self::card_close(); ?>
			<?php endforeach; ?>
			<div class="d-flex gap-2 align-items-center">
				<button class="btn bmw-btn-primary btn-lg"><i class="bi bi-save me-1"></i><?php esc_html_e( 'Save Settings', 'bmw-marathon' ); ?></button>
				<span class="text-muted small"><?php esc_html_e( 'Changes apply to the public website immediately.', 'bmw-marathon' ); ?></span>
			</div>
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
			} elseif ( in_array( $key, array( 'about_bengali', 'declaration_bengali', 'guardian_consent_bengali', 'event_description', 'allowed_origins' ), true ) ) {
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
