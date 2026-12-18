<?php
/**
 * Email notifications and SMTP configuration.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Mailer {

	public static function configure_smtp( PHPMailer $phpmailer ): void {
		$host = (string) bmw_marathon()->settings->get( 'email.smtp_host', '' );
		if ( '' === $host ) {
			return;
		}
		$phpmailer->isSMTP();
		$phpmailer->Host       = $host;
		$phpmailer->Port       = (int) bmw_marathon()->settings->get( 'email.smtp_port', 587 );
		$phpmailer->SMTPAuth   = true;
		$phpmailer->Username   = (string) bmw_marathon()->settings->get( 'email.smtp_user', '' );
		$phpmailer->Password   = (string) bmw_marathon()->settings->get( 'email.smtp_pass', '' );
		$phpmailer->SMTPSecure = 465 === (int) bmw_marathon()->settings->get( 'email.smtp_port', 587 ) ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
		$from                  = (string) bmw_marathon()->settings->get( 'email.smtp_user', '' );
		if ( '' !== $from && is_email( $from ) ) {
			$phpmailer->From     = $from;
			$phpmailer->FromName = (string) bmw_marathon()->settings->get( 'email.smtp_from_name', 'MARATHON-2026' );
		}
	}

	public static function registration_received( ?object $participant, ?object $receipt ): void {
		if ( ! $participant ) {
			return;
		}
		$settings = bmw_marathon()->settings;
		$event    = $settings->get( 'event', array() );
		$receipt_url = $participant->registration_id
			? rest_url( 'bmw-marathon/v1/registration/receipt/' . rawurlencode( $participant->registration_id ) )
			: '';

		$body = '<p>নমস্কার ' . esc_html( $participant->full_name ) . ',</p>'
			. '<p>আপনার ' . esc_html( (string) ( $event['event_name'] ?? 'MARATHON-2026' ) ) . ' রেজিস্ট্রেশন গৃহীত হয়েছে।</p>'
			. '<p><strong>Registration ID:</strong> ' . esc_html( $participant->registration_id ) . '<br>'
			. '<strong>BIB Number:</strong> ' . esc_html( $participant->bib_number ?: 'অনুমোদনের পর দেওয়া হবে' ) . '<br>'
			. '<strong>Race Category:</strong> ' . esc_html( $participant->race_category ) . '<br>'
			. '<strong>Event Date:</strong> ' . esc_html( mysql2date( 'd M Y', (string) ( $event['event_date'] ?? '' ) ) ) . '</p>'
			. ( $receipt_url ? '<p><a href="' . esc_url( $receipt_url ) . '">Download your receipt (PDF)</a></p>' : '' )
			. '<p>ধন্যবাদ,<br>' . esc_html( (string) $settings->get( 'branding.organizer_name', '' ) ) . '</p>';

		if ( $settings->get( 'email.notify_participant', true ) && is_email( $participant->email ) ) {
			wp_mail(
				$participant->email,
				sprintf( '[%s] Registration received — %s', (string) ( $event['event_name'] ?? 'MARATHON' ), $participant->registration_id ),
				$body,
				array( 'Content-Type: text/html; charset=UTF-8' )
			);
		}

		if ( $settings->get( 'email.notify_admin', true ) ) {
			$admin = (string) $settings->get( 'email.admin_email', get_option( 'admin_email' ) );
			wp_mail(
				$admin,
				sprintf( '[%s] New registration: %s', (string) ( $event['event_name'] ?? 'MARATHON' ), $participant->registration_id ),
				$body,
				array( 'Content-Type: text/html; charset=UTF-8' )
			);
		}
	}
}
