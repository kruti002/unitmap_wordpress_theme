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
		$context['nav']       = $this->get_nav();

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
	 * Build the primary nav.
	 *
	 * Uses a WordPress menu assigned to the "primary" location when one
	 * exists; otherwise falls back to a sensible default so the theme
	 * navigates out of the box.
	 *
	 * @return array List of { label, url, current } items.
	 */
	protected function get_nav() {
		$items    = array();
		$location = 'primary';
		$locations = get_nav_menu_locations();

		if ( ! empty( $locations[ $location ] ) ) {
			$menu_items = wp_get_nav_menu_items( $locations[ $location ] );
			if ( is_array( $menu_items ) ) {
				foreach ( $menu_items as $mi ) {
					$items[] = array(
						'label'   => $mi->title,
						'url'     => $mi->url,
						'current' => untrailingslashit( $mi->url ) === untrailingslashit( home_url( add_query_arg( array() ) ) ),
					);
				}
			}
		}

		if ( empty( $items ) ) {
			$defaults = array(
				array( 'label' => __( 'Units', 'unitmap' ),     'url' => home_url( '/units/' ) ),
				array( 'label' => __( 'Floors', 'unitmap' ),    'url' => home_url( '/floors/' ) ),
				array( 'label' => __( 'About', 'unitmap' ),      'url' => home_url( '/about/' ) ),
				array( 'label' => __( 'Contact', 'unitmap' ),    'url' => home_url( '/contact/' ) ),
			);
			$current = untrailingslashit( home_url( add_query_arg( array() ) ) );
			foreach ( $defaults as $d ) {
				$d['current'] = untrailingslashit( $d['url'] ) === $current;
				$items[]      = $d;
			}
		}

		return $items;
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
