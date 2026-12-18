<?php
/**
 * Custom roles and capabilities.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Roles {

	public const CAPS = array(
		'bmw_manage_event',
		'bmw_manage_participants',
		'bmw_manage_documents',
		'bmw_manage_payments',
		'bmw_manage_reports',
		'bmw_manage_settings',
	);

	public static function init(): void {
		// Roles are created on activation; keep capabilities in sync on upgrade.
		if ( get_option( 'bmw_marathon_roles_version' ) !== BMW_MARATHON_VERSION ) {
			self::install();
		}
	}

	public static function install(): void {
		$administrator = get_role( 'administrator' );
		foreach ( self::CAPS as $cap ) {
			if ( $administrator && ! $administrator->has_cap( $cap ) ) {
				$administrator->add_cap( $cap );
			}
		}

		add_role(
			'bmw_super_admin',
			__( 'Marathon Super Admin', 'bmw-marathon' ),
			array(
				'read'                   => true,
				'bmw_manage_event'       => true,
				'bmw_manage_participants' => true,
				'bmw_manage_documents'   => true,
				'bmw_manage_payments'    => true,
				'bmw_manage_reports'     => true,
				'bmw_manage_settings'    => true,
			)
		);

		add_role(
			'bmw_event_manager',
			__( 'Marathon Event Manager', 'bmw-marathon' ),
			array(
				'read'                    => true,
				'bmw_manage_event'        => true,
				'bmw_manage_participants' => true,
				'bmw_manage_documents'    => true,
				'bmw_manage_payments'     => true,
				'bmw_manage_reports'      => true,
			)
		);

		add_role(
			'bmw_registration_operator',
			__( 'Marathon Registration Operator', 'bmw-marathon' ),
			array(
				'read'                    => true,
				'bmw_manage_participants' => true,
				'bmw_manage_documents'    => true,
			)
		);

		update_option( 'bmw_marathon_roles_version', BMW_MARATHON_VERSION );
	}
}
