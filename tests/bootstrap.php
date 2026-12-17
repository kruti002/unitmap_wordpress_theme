<?php
/**
 * PHPUnit bootstrap for UnitMap.
 *
 * Two modes:
 *  - Full WP test suite: set WP_TESTS_DIR (or WP_PHPUNIT__DIR) to the WP
 *    PHPUnit library and it will load the WP test framework + the theme.
 *  - Standalone unit tests: when no WP test suite is present, we stub the
 *    few WP functions the pure logic in inc/rest.php and inc/unit-data.php
 *    needs, so filter-logic tests run without a database.
 *
 * @package UnitMap
 */

$theme_dir = dirname( __DIR__ );

$wp_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $wp_tests_dir ) {
	$wp_tests_dir = getenv( 'WP_PHPUNIT__DIR' );
}

if ( $wp_tests_dir && file_exists( $wp_tests_dir . '/includes/functions.php' ) ) {
	// --- Full WordPress integration test mode ---
	require_once $wp_tests_dir . '/includes/functions.php';

	tests_add_filter(
		'muplugins_loaded',
		static function () use ( $theme_dir ) {
			switch_theme( basename( $theme_dir ) );
		}
	);

	require $wp_tests_dir . '/includes/bootstrap.php';
} else {
	// --- Standalone mode: stub just enough WP for pure logic tests ---
	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', $theme_dir . '/' );
	}

	// Minimal i18n + escaping stubs.
	if ( ! function_exists( '__' ) ) {
		function __( $text, $domain = 'default' ) { return $text; }
	}
	if ( ! function_exists( '_n' ) ) {
		function _n( $single, $plural, $number, $domain = 'default' ) {
			return ( 1 === (int) $number ) ? $single : $plural;
		}
	}
	if ( ! function_exists( 'esc_url_raw' ) ) {
		function esc_url_raw( $url ) { return $url; }
	}
	if ( ! function_exists( 'sanitize_title' ) ) {
		function sanitize_title( $t ) { return strtolower( preg_replace( '/[^a-z0-9-]+/i', '-', (string) $t ) ); }
	}
	if ( ! function_exists( 'sanitize_key' ) ) {
		function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); }
	}
	if ( ! function_exists( 'absint' ) ) {
		function absint( $n ) { return abs( (int) $n ); }
	}
	if ( ! function_exists( 'date_i18n' ) ) {
		function date_i18n( $format, $ts ) { return gmdate( $format, $ts ); }
	}
	if ( ! function_exists( 'number_format_i18n' ) ) {
		function number_format_i18n( $n, $decimals = 0 ) { return number_format( (float) $n, $decimals ); }
	}
	if ( ! function_exists( 'get_the_terms' ) ) {
		function get_the_terms( $id, $tax ) { return array(); }
	}
	if ( ! class_exists( 'WP_REST_Server' ) ) {
		class WP_REST_Server {
			const READABLE  = 'GET';
			const CREATABLE = 'POST';
		}
	}

	// Only load the pure-logic pieces (no CPT/REST registration side effects
	// since add_action is not defined, those files still define the functions).
	if ( ! function_exists( 'add_action' ) ) {
		function add_action( ...$args ) {}
	}
	if ( ! function_exists( 'add_filter' ) ) {
		function add_filter( ...$args ) {}
	}
	if ( ! function_exists( 'register_rest_route' ) ) {
		function register_rest_route( ...$args ) {}
	}

	require_once $theme_dir . '/inc/unit-data.php';
	require_once $theme_dir . '/inc/rest.php';
	require_once $theme_dir . '/inc/enquiry.php';
}
