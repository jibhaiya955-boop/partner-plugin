<?php
/**
 * License Manager – CPT registration and helpers.
 *
 * @package PartnerPortalManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_License_Manager
 */
class PPM_License_Manager {

	/** Register license CPT. Called on 'init'. */
	public function register_licenses() {

		$labels = array(
			'name'               => _x( 'Licenses', 'post type general name', 'partner-portal-manager' ),
			'singular_name'      => _x( 'License', 'post type singular name', 'partner-portal-manager' ),
			'add_new'            => __( 'Add New License', 'partner-portal-manager' ),
			'add_new_item'       => __( 'Add New License', 'partner-portal-manager' ),
			'edit_item'          => __( 'Edit License', 'partner-portal-manager' ),
			'new_item'           => __( 'New License', 'partner-portal-manager' ),
			'view_item'          => __( 'View License', 'partner-portal-manager' ),
			'search_items'       => __( 'Search Licenses', 'partner-portal-manager' ),
			'not_found'          => __( 'No licenses found.', 'partner-portal-manager' ),
			'not_found_in_trash' => __( 'No licenses found in Trash.', 'partner-portal-manager' ),
			'menu_name'          => __( 'Licenses', 'partner-portal-manager' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => false,
			'show_ui'            => true,
			'show_in_menu'       => false,
			'hierarchical'       => true,
			'supports'           => array(
				'title',
				'editor',
				'excerpt',
				'thumbnail',
				'custom-fields',
				'page-attributes',
			),
			'map_meta_cap'       => true,
			'rewrite'            => false,
			'show_in_rest'       => true, // Enable Gutenberg editor
			'menu_position'      => 25,
			'menu_icon'          => 'dashicons-admin-network',
		);

		register_post_type(
			'partner_license',
			apply_filters( 'ppm_license_post_type_args', $args )
		);
	}

	/** Return child licenses for a parent ID. */
	public static function get_child_licenses( $parent_id = 0 ) {

		$args = array(
			'post_type'      => 'partner_license',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'post_parent'    => absint( $parent_id ),
		);

		$posts = get_posts( $args );

		$out = array();

		foreach ( $posts as $p ) {
			$out[] = array(
				'id'    => $p->ID,
				'title' => get_the_title( $p ),
			);
		}

		return $out;
	}
}