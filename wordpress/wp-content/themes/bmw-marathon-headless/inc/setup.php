<?php
/**
 * Theme setup. The theme is headless: it stays backend-independent and only
 * prepares WordPress to serve data and media.
 *
 * @package BMW_Marathon_Headless
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'bmw-marathon', get_stylesheet_directory() . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption' ) );
	}
);

add_action(
	'rest_api_init',
	function () {
		register_rest_field(
			'attachment',
			'bmw_media',
			array(
				'get_callback' => function ( $post ) {
					$meta = wp_get_attachment_metadata( $post['id'] );
					return array(
						'width'  => (int) ( $meta['width'] ?? 0 ),
						'height' => (int) ( $meta['height'] ?? 0 ),
						'alt'    => (string) get_post_meta( $post['id'], '_wp_attachment_image_alt', true ),
					);
				},
				'schema'       => array( 'type' => 'object' ),
			)
		);
	}
);
