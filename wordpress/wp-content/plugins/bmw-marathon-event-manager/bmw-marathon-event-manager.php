<?php
/**
 * Plugin Name:       BMW Marathon Event Manager
 * Plugin URI:        https://github.com/bankura-morning-walkers/bmw-marathon
 * Description:       Complete Marathon Registration, Participant Management, Event Administration, BIB Generation, Receipt Generation, Document Management, and Reporting System for MARATHON-2026 (BANKURA MORNING WALKERS GROUP).
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            BANKURA MORNING WALKERS GROUP
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bmw-marathon
 */

defined( 'ABSPATH' ) || exit;

define( 'BMW_MARATHON_VERSION', '1.0.0' );
define( 'BMW_MARATHON_FILE', __FILE__ );
define( 'BMW_MARATHON_PATH', plugin_dir_path( __FILE__ ) );
define( 'BMW_MARATHON_URL', plugin_dir_url( __FILE__ ) );
define( 'BMW_MARATHON_DB_VERSION', '1' );

require_once BMW_MARATHON_PATH . 'includes/class-bmw-plugin.php';

register_activation_hook( __FILE__, array( 'BMW_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BMW_Plugin', 'deactivate' ) );

/**
 * CLI / bootstrap helper used by activation and tests.
 */
function bmw_marathon(): BMW_Plugin {
	return BMW_Plugin::instance();
}

bmw_marathon();
