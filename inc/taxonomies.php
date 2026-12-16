<?php
/**
 * Register the "floor" taxonomy for units.
 *
 * @package UnitMap
 */

namespace UnitMap;

defined( 'ABSPATH' ) || exit;

/**
 * Register the Floor taxonomy.
 */
function register_floor_taxonomy() {
	$labels = array(
		'name'              => __( 'Floors', 'unitmap' ),
		'singular_name'     => __( 'Floor', 'unitmap' ),
		'search_items'      => __( 'Search Floors', 'unitmap' ),
		'all_items'         => __( 'All Floors', 'unitmap' ),
		'parent_item'       => __( 'Parent Floor', 'unitmap' ),
		'parent_item_colon' => __( 'Parent Floor:', 'unitmap' ),
		'edit_item'         => __( 'Edit Floor', 'unitmap' ),
		'update_item'       => __( 'Update Floor', 'unitmap' ),
		'add_new_item'      => __( 'Add New Floor', 'unitmap' ),
		'new_item_name'     => __( 'New Floor Name', 'unitmap' ),
		'menu_name'         => __( 'Floors', 'unitmap' ),
	);

	$args = array(
		'labels'            => $labels,
		'public'            => true,
		'hierarchical'      => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'floor' ),
	);

	register_taxonomy( 'floor', array( 'unit' ), $args );
}
add_action( 'init', __NAMESPACE__ . '\\register_floor_taxonomy' );
