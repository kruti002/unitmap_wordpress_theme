<?php
/**
 * Custom virtual routes that are not backed by a post or term.
 *
 * Currently: /floors/ -> the floors index, rendered by Floors_Controller.
 * About and Contact are real WordPress Pages using page templates, so they
 * do not need a rewrite here.
 *
 * @package UnitMap
 */

namespace UnitMap;

defined( 'ABSPATH' ) || exit;

/**
 * Register the /floors/ rewrite and query var.
 */
function register_virtual_routes() {
	add_rewrite_rule( '^floors/?$', 'index.php?unitmap_view=floors', 'top' );
}
add_action( 'init', __NAMESPACE__ . '\\register_virtual_routes' );

/**
 * Register the query var used by virtual routes.
 *
 * @param string[] $vars Query vars.
 * @return string[]
 */
function register_query_vars( $vars ) {
	$vars[] = 'unitmap_view';
	return $vars;
}
add_filter( 'query_vars', __NAMESPACE__ . '\\register_query_vars' );

/**
 * Render a virtual route before the normal template loader runs.
 */
function maybe_render_virtual_route() {
	$view = get_query_var( 'unitmap_view' );
	if ( 'floors' !== $view ) {
		return;
	}

	status_header( 200 );
	( new Controllers\Floors_Controller() )->render_page();
	exit;
}
add_action( 'template_redirect', __NAMESPACE__ . '\\maybe_render_virtual_route' );

/**
 * Flush rewrite rules once on theme switch so /floors/ resolves.
 */
function flush_virtual_routes() {
	register_virtual_routes();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', __NAMESPACE__ . '\\flush_virtual_routes' );
