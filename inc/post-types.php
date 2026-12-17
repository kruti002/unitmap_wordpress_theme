<?php
/**
 * Register the "unit" custom post type.
 *
 * @package UnitMap
 */

namespace UnitMap;

defined( 'ABSPATH' ) || exit;

/**
 * Register the Unit post type.
 */
function register_unit_post_type() {
	$labels = array(
		'name'               => __( 'Units', 'unitmap' ),
		'singular_name'      => __( 'Unit', 'unitmap' ),
		'add_new'            => __( 'Add New', 'unitmap' ),
		'add_new_item'       => __( 'Add New Unit', 'unitmap' ),
		'edit_item'          => __( 'Edit Unit', 'unitmap' ),
		'new_item'           => __( 'New Unit', 'unitmap' ),
		'view_item'          => __( 'View Unit', 'unitmap' ),
		'search_items'       => __( 'Search Units', 'unitmap' ),
		'not_found'          => __( 'No units found', 'unitmap' ),
		'not_found_in_trash' => __( 'No units found in Trash', 'unitmap' ),
		'all_items'          => __( 'All Units', 'unitmap' ),
		'menu_name'          => __( 'Units', 'unitmap' ),
	);

	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'has_archive'        => true,
		'show_in_rest'       => true,
		'menu_icon'          => 'dashicons-building',
		'menu_position'      => 5,
		'rewrite'            => array( 'slug' => 'units' ),
		'supports'           => array( 'title', 'thumbnail', 'editor', 'custom-fields' ),
		'capability_type'    => 'post',
		'hierarchical'       => false,
	);

	register_post_type( 'unit', $args );
}
add_action( 'init', __NAMESPACE__ . '\\register_unit_post_type' );

/**
 * Register the Enquiry post type to store tour/contact requests.
 *
 * Private (not public), admin-only, so submissions are viewable in
 * wp-admin but never exposed on the front end or in the public REST API.
 */
function register_enquiry_post_type() {
	$labels = array(
		'name'          => __( 'Enquiries', 'unitmap' ),
		'singular_name' => __( 'Enquiry', 'unitmap' ),
		'edit_item'     => __( 'View Enquiry', 'unitmap' ),
		'all_items'     => __( 'Enquiries', 'unitmap' ),
		'menu_name'     => __( 'Enquiries', 'unitmap' ),
	);

	$args = array(
		'labels'              => $labels,
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'has_archive'         => false,
		'menu_icon'           => 'dashicons-email',
		'menu_position'       => 6,
		'supports'            => array( 'title' ),
		'capability_type'     => 'post',
	);

	register_post_type( 'enquiry', $args );
}
add_action( 'init', __NAMESPACE__ . '\\register_enquiry_post_type' );
