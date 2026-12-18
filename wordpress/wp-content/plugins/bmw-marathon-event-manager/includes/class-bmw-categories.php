<?php
/**
 * Race categories as a WordPress custom post type.
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Categories {

	public const POST_TYPE = 'bmw_race_category';

	public static function register_cpt(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Race Categories', 'bmw-marathon' ),
					'singular_name' => __( 'Race Category', 'bmw-marathon' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => false,
				'supports'     => array( 'title', 'editor', 'page-attributes' ),
				'capability_type' => 'post',
			)
		);
	}

	public static function get( int $id ): ?object {
		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}
		return (object) array(
			'id'          => (int) $post->ID,
			'name'        => $post->post_title,
			'slug'        => $post->post_name,
			'distance_km' => (float) get_post_meta( $post->ID, 'bmw_distance_km', true ),
			'fee'         => (float) get_post_meta( $post->ID, 'bmw_fee', true ),
			'min_age'     => (int) get_post_meta( $post->ID, 'bmw_min_age', true ),
			'max_age'     => ( null !== get_post_meta( $post->ID, 'bmw_max_age', true ) && '' !== get_post_meta( $post->ID, 'bmw_max_age', true ) ) ? (int) get_post_meta( $post->ID, 'bmw_max_age', true ) : null,
			'description' => wp_strip_all_tags( $post->post_content ),
			'is_active'   => (bool) ( (int) get_post_meta( $post->ID, 'bmw_active', true ) ),
			'sort_order'  => (int) $post->menu_order,
		);
	}

	public static function all( bool $active_only = true ): array {
		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'posts_per_page' => 50,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
				'post_status'    => 'publish',
			)
		);
		$out = array();
		foreach ( $query->posts as $post ) {
			$cat = self::get( (int) $post->ID );
			if ( $cat && ( ! $active_only || $cat->is_active ) ) {
				$out[] = $cat;
			}
		}
		return $out;
	}

	public static function create_defaults(): void {
		if ( get_posts( array( 'post_type' => self::POST_TYPE, 'posts_per_page' => 1 ) ) ) {
			return;
		}
		$defaults = array(
			array( 'Half Marathon', 21.1, 200, 16, null, 'The flagship 21.1 km course through Bankura town and beyond.' ),
			array( '10K Run', 10.0, 150, 14, null, 'A energetic 10 km run for regular runners.' ),
			array( '5K Fun Run', 5.0, 100, 10, null, 'Community fun run open to all age groups.' ),
		);
		$order = 0;
		foreach ( $defaults as $d ) {
			$id = wp_insert_post(
				array(
					'post_type'    => self::POST_TYPE,
					'post_title'   => $d[0],
					'post_content' => $d[5],
					'post_status'  => 'publish',
					'menu_order'   => $order++,
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				update_post_meta( $id, 'bmw_distance_km', $d[1] );
				update_post_meta( $id, 'bmw_fee', $d[2] );
				update_post_meta( $id, 'bmw_min_age', $d[3] );
				update_post_meta( $id, 'bmw_max_age', $d[4] );
				update_post_meta( $id, 'bmw_active', 1 );
			}
		}
	}
}
