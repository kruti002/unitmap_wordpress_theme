<?php
/**
 * UnitMap theme bootstrap.
 *
 * Wires Timber, registers the data model, the REST route, and theme assets.
 *
 * @package UnitMap
 */

defined( 'ABSPATH' ) || exit;

define( 'UNITMAP_DIR', get_template_directory() );
define( 'UNITMAP_URI', get_template_directory_uri() );
define( 'UNITMAP_VERSION', '0.1.0' );

// Composer autoload (Timber + theme classes).
if ( file_exists( UNITMAP_DIR . '/vendor/autoload.php' ) ) {
	require_once UNITMAP_DIR . '/vendor/autoload.php';
}

// Initialize Timber v2 if present.
if ( class_exists( 'Timber\\Timber' ) ) {
	Timber\Timber::init();
}

// Data model + helpers + REST.
require_once UNITMAP_DIR . '/inc/post-types.php';
require_once UNITMAP_DIR . '/inc/taxonomies.php';
require_once UNITMAP_DIR . '/inc/unit-data.php';
require_once UNITMAP_DIR . '/inc/rest.php';
require_once UNITMAP_DIR . '/inc/enquiry.php';

// Page controllers.
require_once UNITMAP_DIR . '/inc/controllers/class-base-controller.php';
require_once UNITMAP_DIR . '/inc/controllers/class-home-controller.php';
require_once UNITMAP_DIR . '/inc/controllers/class-floor-controller.php';
require_once UNITMAP_DIR . '/inc/controllers/class-floors-controller.php';
require_once UNITMAP_DIR . '/inc/controllers/class-unit-controller.php';
require_once UNITMAP_DIR . '/inc/controllers/class-page-controller.php';
require_once UNITMAP_DIR . '/inc/controllers/class-contact-controller.php';
require_once UNITMAP_DIR . '/inc/routes.php';

/**
 * Theme setup.
 */
function unitmap_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'script', 'style', 'navigation-widgets' ) );
	add_theme_support( 'automatic-feed-links' );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'unitmap' ),
		)
	);
}
add_action( 'after_setup_theme', 'unitmap_setup' );

/**
 * Tell Timber where the Twig templates live, and expose the ACF JSON path.
 */
function unitmap_timber_locations( $paths ) {
	$paths['__main__'] = array( UNITMAP_DIR . '/templates' );
	return $paths;
}
add_filter( 'timber/locations', 'unitmap_timber_locations' );

/**
 * Save/load ACF field groups as JSON in the repo for reproducibility.
 */
function unitmap_acf_json_save_point() {
	return UNITMAP_DIR . '/acf-json';
}
add_filter( 'acf/settings/save_json', 'unitmap_acf_json_save_point' );

function unitmap_acf_json_load_point( $paths ) {
	$paths[] = UNITMAP_DIR . '/acf-json';
	return $paths;
}
add_filter( 'acf/settings/load_json', 'unitmap_acf_json_load_point' );

/**
 * Enqueue the compiled bundles.
 */
function unitmap_assets() {
	$css = UNITMAP_DIR . '/assets/css/main.css';
	$js  = UNITMAP_DIR . '/assets/js/main.js';

	if ( file_exists( $css ) ) {
		wp_enqueue_style( 'unitmap-main', UNITMAP_URI . '/assets/css/main.css', array(), (string) filemtime( $css ) );
	}
	if ( file_exists( $js ) ) {
		wp_enqueue_script( 'unitmap-main', UNITMAP_URI . '/assets/js/main.js', array(), (string) filemtime( $js ), true );
		wp_localize_script(
			'unitmap-main',
			'UnitMapData',
			array(
				'restUrl' => esc_url_raw( rest_url( 'unitmap/v1/units' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'unitmap_assets' );
