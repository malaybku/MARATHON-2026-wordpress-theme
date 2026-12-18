<?php
/**
 * REST: authenticated file endpoints (documents + receipts by id).
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Api_Files {

	public function register_routes(): void {
		$ns = 'bmw-marathon/v1';

		register_rest_route( $ns, '/admin/documents/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'document' ),
			'permission_callback' => '__return_true',
		) );
		register_rest_route( $ns, '/admin/receipts/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'receipt' ),
			'permission_callback' => '__return_true',
			'args'                => array(
				'format' => array( 'type' => 'string', 'default' => 'pdf', 'enum' => array( 'pdf', 'html' ) ),
			),
		) );
	}

	private function authorized( string $cap ): bool {
		if ( is_user_logged_in() && current_user_can( $cap ) ) {
			return true;
		}
		$user = BMW_Api_Auth::user_from_request();
		return $user && user_can( $user, $cap );
	}

	public function document( WP_REST_Request $request ) {
		if ( ! $this->authorized( 'bmw_manage_documents' ) && ! $this->authorized( 'bmw_manage_participants' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You are not allowed to view documents.', 'bmw-marathon' ), array( 'status' => 403 ) );
		}
		return bmw_marathon()->documents->serve( (int) $request->get_param( 'id' ) );
	}

	public function receipt( WP_REST_Request $request ) {
		if ( ! $this->authorized( 'bmw_manage_participants' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You are not allowed to view receipts.', 'bmw-marathon' ), array( 'status' => 403 ) );
		}
		global $wpdb;
		$id = (int) $request->get_param( 'id' );
		$participant = bmw_marathon()->registrations->get_participant( $id );
		if ( ! $participant ) {
			$receipt = $wpdb->get_row( $wpdb->prepare( 'SELECT participant_id FROM ' . BMW_Database::table( 'receipts' ) . ' WHERE id = %d', $id ) );
			if ( ! $receipt ) {
				return new WP_Error( 'rest_not_found', __( 'Receipt not found.', 'bmw-marathon' ), array( 'status' => 404 ) );
			}
			$participant = bmw_marathon()->registrations->get_participant( (int) $receipt->participant_id );
		}
		if ( ! $participant ) {
			return new WP_Error( 'rest_not_found', __( 'Participant not found.', 'bmw-marathon' ), array( 'status' => 404 ) );
		}
		$receipts = bmw_marathon()->receipts;
		$receipt  = $receipts->issue( (int) $participant->id );
		if ( $receipt ) {
			$participant->receipt_number = $receipt->receipt_number;
		}
		BMW_Audit::log( 'receipt_viewed', 'participant', (int) $participant->id, $participant->registration_id );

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
