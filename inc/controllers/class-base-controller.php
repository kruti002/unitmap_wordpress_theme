<?php
/**
 * Base context controller.
 *
 * @package UnitMap
 */

namespace UnitMap\Controllers;

defined( 'ABSPATH' ) || exit;

use UnitMap;

/**
 * Shared Timber context building.
 */
abstract class Base_Controller {

	/**
	 * Build the base Timber context, when Timber is available.
	 *
	 * @return array
	 */
	protected function base_context() {
		$context = array();
		if ( class_exists( 'Timber\\Timber' ) ) {
			$context = \Timber\Timber::context();
		}
		$context['site_name'] = get_bloginfo( 'name' );
		$context['rest_url']  = esc_url_raw( rest_url( 'unitmap/v1/units' ) );

		// Availability legend used by the map legend partial.
		$context['legend'] = array(
			array(
				'state' => \UnitMap\AVAIL_AVAILABLE,
				'label' => \UnitMap\availability_label( \UnitMap\AVAIL_AVAILABLE ),
			),
			array(
				'state' => \UnitMap\AVAIL_COMING_SOON,
				'label' => __( 'Coming soon', 'unitmap' ),
			),
			array(
				'state' => \UnitMap\AVAIL_LEASED,
				'label' => \UnitMap\availability_label( \UnitMap\AVAIL_LEASED ),
			),
		);

		return $context;
	}

	/**
	 * Fetch units as normalized arrays.
	 *
	 * @param array $query_args Optional WP_Query overrides.
	 * @return array
	 */
	protected function get_units( array $query_args = array() ) {
		$defaults = array(
			'post_type'      => 'unit',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
		$query = new \WP_Query( array_merge( $defaults, $query_args ) );

		$units = array();
		foreach ( $query->posts as $post ) {
			$units[] = \UnitMap\get_unit_data( $post );
		}
		return $units;
	}

	/**
	 * Render a Twig template with context, or a graceful fallback.
	 *
	 * @param string $template Template name.
	 * @param array  $context  Context.
	 */
	protected function render( $template, array $context ) {
		if ( class_exists( 'Timber\\Timber' ) ) {
			\Timber\Timber::render( $template, $context );
			return;
		}
		echo '<p>' . esc_html__( 'Timber is not installed. Run composer install in the theme folder.', 'unitmap' ) . '</p>';
	}
}
