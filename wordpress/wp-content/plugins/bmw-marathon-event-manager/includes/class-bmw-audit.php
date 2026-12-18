<?php
/**
 * Audit logging helper.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Audit {

	public static function log( string $action, string $entity_type = '', int $entity_id = 0, string $details = '' ): void {
		BMW_Database::audit( get_current_user_id(), $action, $entity_type, $entity_id, $details );
	}
}
