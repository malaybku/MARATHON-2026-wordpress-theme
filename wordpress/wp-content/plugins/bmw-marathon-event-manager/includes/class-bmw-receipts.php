<?php
/**
 * Receipt generation: numbered receipts, QR-coded A4 PDF and print HTML.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Receipts {

	public BMW_Settings $settings;
	public BMW_Document_Store $documents;

	public function __construct( BMW_Settings $settings, BMW_Document_Store $documents ) {
		$this->settings  = $settings;
		$this->documents = $documents;
	}

	public function issue( int $participant_id ): ?object {
		global $wpdb;
		$table  = BMW_Database::table( 'receipts' );
		$exists = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE participant_id = %d", $participant_id ) );
		if ( $exists ) {
			return $exists;
		}
		$participant = $this->registrations()->get_participant( $participant_id );
		if ( ! $participant ) {
			return null;
		}
		$prefix = 'RCPT';
		$number = sprintf( '%s-%s', $prefix, strtoupper( wp_generate_password( 8, false, false ) ) );
		$wpdb->insert(
			$table,
			array(
				'participant_id' => $participant_id,
				'receipt_number' => $number,
				'generated_at'   => current_time( 'mysql' ),
			)
		);
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $wpdb->insert_id ) );
	}

	private function registrations(): BMW_Registrations {
		static $reg = null;
		if ( null === $reg ) {
			$reg = new BMW_Registrations( $this->settings, $this->documents );
		}
		return $reg;
	}

	public function verify_url( object $participant ): string {
		$frontend = untrailingslashit( (string) $this->settings->get( 'security.frontend_url', '' ) );
		if ( '' !== $frontend ) {
			return $frontend . '/verify/' . rawurlencode( $participant->registration_id );
		}
		return rest_url( 'bmw-marathon/v1/registration/verify/' . rawurlencode( $participant->registration_id ) );
	}

	/**
	 * A4 receipt PDF. Latin-1 safe; Bengali-only values are transliterated away
	 * by BMW_PDF (the HTML receipt covers full Unicode printing).
	 */
	public function pdf( object $participant ): string {
		$pdf      = new BMW_PDF();
		$settings = $this->settings;
		$red      = array( 227 / 255, 30 / 255, 36 / 255 );

		$pdf->set_color( 1, 1, 1 );
		$pdf->rect( 0, 0, 595.28, 70, true );
		$pdf->set_color( 227 / 255, 30 / 255, 36 / 255 );
		$pdf->rect( 0, 70, 595.28, 4, true );

		$pdf->set_font( 'bold', 20 );
		$pdf->set_color( 227 / 255, 30 / 255, 36 / 255 );
		$pdf->text( 40, 34, (string) $settings->get( 'event.event_name', 'MARATHON-2026' ) );
		$pdf->set_font( 'regular', 9 );
		$pdf->set_color( 0.1, 0.12, 0.2 );
		$pdf->text( 40, 52, (string) $settings->get( 'branding.organizer_name', 'BANKURA MORNING WALKERS GROUP' ) );
		$pdf->set_font( 'bold', 12 );
		$pdf->text( 420, 34, 'REGISTRATION RECEIPT' );
		$pdf->set_font( 'regular', 9 );
		$pdf->text( 420, 52, 'Receipt: ' . ( $participant->receipt_number ?? '' ) );

		$qr  = BMW_QR_Code::matrix_for( $this->verify_url( $participant ) );
		$pdf->qr_matrix( 455, 100, $qr, 2.6 );
		$pdf->set_font( 'italic', 7 );
		$pdf->set_color( 0.4, 0.42, 0.5 );
		$pdf->text( 445, 158, 'Scan to verify registration' );

		$pdf->set_color( 227 / 255, 30 / 255, 36 / 255 );
		$pdf->set_font( 'bold', 14 );
		$pdf->text( 40, 110, $participant->registration_id );
		$pdf->set_font( 'regular', 10 );
		$pdf->set_color( 0.1, 0.12, 0.2 );
		$pdf->text( 40, 128, 'BIB: ' . ( $participant->bib_number ?: 'To be assigned' ) );

		$pdf->set_color( 0.85, 0.85, 0.87 );
		$pdf->line( 40, 145, 420, 145 );

		$pdf->set_font( 'regular', 9 );
		$pdf->set_color( 0.45, 0.47, 0.55 );
		$rows = array(
			array( 'Participant Name', $participant->full_name ),
			array( 'Age / Gender', $participant->age . ' / ' . $participant->gender ),
			array( 'Race Category', $participant->race_category ),
			array( 'T-shirt Size', $participant->t_shirt_size ),
			array( 'Mobile Number', $participant->mobile_number ),
			array( 'Registered On', mysql2date( 'd M Y, h:i A', $participant->created_at ) ),
			array( 'Event Date', mysql2date( 'd M Y', (string) $settings->get( 'event.event_date', '' ) ) ),
			array( 'Event Venue', (string) $settings->get( 'event.start_location', '' ) ),
			array( 'Registration Fee', 'INR ' . number_format( (float) $participant->registration_fee, 2 ) ),
			array( 'Payment Status', ucfirst( $participant->payment_status ) ),
			array( 'Registration Status', ucfirst( $participant->registration_status ) ),
		);
		$y = 190;
		foreach ( $rows as $row ) {
			$pdf->text( 60, $y, $row[0] );
			$pdf->set_font( 'bold', 9 );
			$pdf->set_color( 0.1, 0.12, 0.2 );
			$pdf->text( 220, $y, $row[1] );
			$pdf->set_font( 'regular', 9 );
			$pdf->set_color( 0.45, 0.47, 0.55 );
			$y += 22;
		}

		$pdf->set_color( 0.85, 0.85, 0.87 );
		$pdf->line( 40, 460, 555, 460 );
		$pdf->set_font( 'regular', 8 );
		$pdf->set_color( 0.4, 0.42, 0.5 );
		$pdf->text( 40, 480, 'This receipt confirms receipt of the registration. Carry a printed copy and a photo ID on race day.' );

		$pdf->set_font( 'italic', 9 );
		$pdf->set_color( 0.1, 0.12, 0.2 );
		$pdf->text( 40, 760, 'For BANKURA MORNING WALKERS GROUP' );
		$pdf->set_color( 0.7, 0.7, 0.72 );
		$pdf->line( 40, 800, 240, 800 );
		$pdf->set_font( 'regular', 8 );
		$pdf->text( 40, 812, 'Authorized Signature' );

		return $pdf->output();
	}

	/**
	 * Unicode-safe print receipt (browser prints to PDF, supports Bengali).
	 */
	public function render_html( object $participant ): string {
		$settings = $this->settings;
		$verify   = esc_url( $this->verify_url( $participant ) );
		$qr_svg   = BMW_QR_Code::svg( $this->verify_url( $participant ), 3 );
		ob_start();
		?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Receipt — <?php echo esc_html( $participant->registration_id ); ?></title>
<style>
  @page { size: A4; margin: 14mm; }
  body { font-family: 'Noto Sans Bengali', 'Segoe UI', Arial, sans-serif; color: #101828; margin: 0; }
  .wrap { max-width: 760px; margin: 0 auto; }
  header { border-bottom: 4px solid #e31e24; padding-bottom: 12px; display: flex; justify-content: space-between; align-items: flex-start; }
  h1 { color: #e31e24; margin: 0; font-size: 26px; letter-spacing: 1px; }
  .org { font-size: 12px; color: #475066; margin-top: 4px; }
  .rid { font-family: monospace; font-size: 22px; font-weight: 700; color: #e31e24; margin: 18px 0 2px; }
  table { width: 100%; border-collapse: collapse; margin-top: 16px; }
  td { padding: 7px 6px; border-bottom: 1px solid #eceef2; font-size: 13px; }
  td:first-child { color: #67708a; width: 38%; }
  .qr { text-align: right; }
  .qr svg { width: 110px; height: 110px; }
  .qr p { font-size: 10px; color: #67708a; margin: 4px 0 0; }
  .sign { margin-top: 70px; display: flex; justify-content: space-between; }
  .sign div { width: 200px; border-top: 1px solid #9aa2b5; padding-top: 4px; font-size: 11px; color: #475066; }
  .note { font-size: 11px; color: #67708a; margin-top: 24px; }
  .actions { margin: 18px 0; display: none; }
  @media screen { .actions { display: flex; gap: 10px; } }
  button { padding: 9px 18px; border: 0; border-radius: 999px; background: #e31e24; color: #fff; font-weight: 600; cursor: pointer; }
</style>
</head>
<body>
<div class="wrap">
  <div class="actions no-print">
    <button onclick="window.print()">Print / Save as PDF</button>
    <a href="<?php echo $verify; ?>" target="_blank" rel="noreferrer"><button type="button">Verify online</button></a>
  </div>
  <header>
    <div>
      <h1><?php echo esc_html( $settings->get( 'event.event_name', 'MARATHON-2026' ) ); ?></h1>
      <div class="org"><?php echo esc_html( $settings->get( 'branding.organizer_name', '' ) ); ?></div>
    </div>
    <div class="qr">
      <?php echo $qr_svg; ?>
      <p>Scan to verify</p>
    </div>
  </header>
  <p class="rid"><?php echo esc_html( $participant->registration_id ); ?></p>
  <div>Receipt No: <strong><?php echo esc_html( $participant->receipt_number ?? '' ); ?></strong>
   · BIB: <strong><?php echo esc_html( $participant->bib_number ?: 'To be assigned' ); ?></strong></div>
  <table>
    <tr><td>Participant Name</td><td><?php echo esc_html( $participant->full_name ); ?></td></tr>
    <tr><td>Age / Gender</td><td><?php echo esc_html( $participant->age . ' / ' . $participant->gender ); ?></td></tr>
    <tr><td>Race Category</td><td><?php echo esc_html( $participant->race_category ); ?></td></tr>
    <tr><td>T-shirt Size</td><td><?php echo esc_html( $participant->t_shirt_size ); ?></td></tr>
    <tr><td>Mobile Number</td><td><?php echo esc_html( $participant->mobile_number ); ?></td></tr>
    <tr><td>Registered On</td><td><?php echo esc_html( mysql2date( 'd M Y, h:i A', $participant->created_at ) ); ?></td></tr>
    <tr><td>Event Date</td><td><?php echo esc_html( mysql2date( 'd M Y', (string) $settings->get( 'event.event_date', '' ) ) ); ?></td></tr>
    <tr><td>Event Venue</td><td><?php echo esc_html( (string) $settings->get( 'event.start_location', '' ) ); ?></td></tr>
    <tr><td>Registration Fee</td><td>INR <?php echo esc_html( number_format( (float) $participant->registration_fee, 2 ) ); ?></td></tr>
    <tr><td>Payment Status</td><td><?php echo esc_html( ucfirst( $participant->payment_status ) ); ?></td></tr>
    <tr><td>Registration Status</td><td><?php echo esc_html( ucfirst( $participant->registration_status ) ); ?></td></tr>
  </table>
  <p class="note">This receipt confirms receipt of the registration. Carry a printed copy and a photo ID on race day.</p>
  <div class="sign">
    <div>Authorized Signature — <?php echo esc_html( $settings->get( 'branding.organizer_name', '' ) ); ?></div>
    <div>Participant Signature</div>
  </div>
</div>
</body>
</html>
		<?php
		return (string) ob_get_clean();
	}
}
