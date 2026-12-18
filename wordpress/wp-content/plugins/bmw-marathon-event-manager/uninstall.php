<?php
/**
 * Uninstall: remove custom tables, options and private files.
 *
 * @package BMW_Marathon
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$tables = array(
	'bmw_participants',
	'bmw_documents',
	'bmw_routes',
	'bmw_payments',
	'bmw_counters',
	'bmw_receipts',
	'bmw_gallery',
	'bmw_audit_logs',
	'bmw_events',
);
foreach ( $tables as $table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . $table ); // phpcs:ignore
}

delete_option( 'bmw_marathon_settings' );
delete_option( 'bmw_marathon_db_version' );
delete_option( 'bmw_marathon_roles_version' );

$uploads = wp_upload_dir();
$private = trailingslashit( $uploads['basedir'] ) . 'bmw-private';
if ( is_dir( $private ) ) {
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $private, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $iterator as $file ) {
		$file->isDir() ? @rmdir( $file->getPathname() ) : @unlink( $file->getPathname() );
	}
	@rmdir( $private );
}

foreach ( array( 'bmw_super_admin', 'bmw_event_manager', 'bmw_registration_operator' ) as $role ) {
	remove_role( $role );
}
