<?php
/**
 * WordPress admin/branding touches consistent with the marathon identity.
 *
 * @package BMW_Marathon_Headless
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'login_display_language_dropdown',
	'__return_false'
);

add_filter(
	'login_headertext',
	function () {
		return 'MARATHON-2026 · BANKURA MORNING WALKERS GROUP';
	}
);

add_action(
	'admin_head',
	function () {
		echo '<style>#wpadminbar { background: #101828; } #adminmenu li.current > a { border-left-color: #e31e24 !important; }</style>';
	}
);

add_action(
	'admin_footer_text',
	function () {
		return 'MARATHON-2026 · BANKURA MORNING WALKERS GROUP — powered by BMW Marathon Event Manager';
	}
);
