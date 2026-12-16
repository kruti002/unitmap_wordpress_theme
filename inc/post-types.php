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
