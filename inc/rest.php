<?php
/**
 * Custom REST route for filtering units.
 *
 * GET /wp-json/unitmap/v1/units?beds=2&max_rent=2000&available_after=20250301
 *
 * @package UnitMap
 */

namespace UnitMap;

defined( 'ABSPATH' ) || exit;

/**
 * Register the units route.
 */
function register_units_route() {
	register_rest_route(
		'unitmap/v1',
		'/units',
		array(
			'methods'             => \WP_REST_Server::READABLE,
			'callback'            => __NAMESPACE__ . '\\rest_get_units',
			'permission_callback' => '__return_true',
			'args'                => array(
				'beds'            => array(
					'description'       => __( 'Minimum number of bedrooms.', 'unitmap' ),
					'type'              => 'integer',
					'required'          => false,
					'sanitize_callback' => 'absint',
				),
				'max_rent'        => array(
					'description'       => __( 'Maximum monthly rent.', 'unitmap' ),
					'type'              => 'integer',
					'required'          => false,
					'sanitize_callback' => 'absint',
				),
				'available_after' => array(
					'description'       => __( 'Only units available on or after this date (Ymd).', 'unitmap' ),
					'type'              => 'string',
					'required'          => false,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_ymd',
				),
				'floor'           => array(
					'description'       => __( 'Floor taxonomy term slug.', 'unitmap' ),
					'type'              => 'string',
					'required'          => false,
					'sanitize_callback' => 'sanitize_title',
				),
			),
		)
	);
}
add_action( 'rest_api_init', __NAMESPACE__ . '\\register_units_route' );

/**
 * Sanitize an Ymd date string; return '' if invalid.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function sanitize_ymd( $value ) {
	$value = preg_replace( '/\D/', '', (string) $value );
	return ( 8 === strlen( $value ) ) ? $value : '';
}

/**
 * Build the WP_Query args for a set of filters.
 *
 * Kept separate from the request so it can be unit-tested directly.
 *
 * @param array $filters beds, max_rent, available_after, floor.
 * @return array WP_Query arguments.
 */
function build_units_query_args( array $filters ) {
	$args = array(
		'post_type'      => 'unit',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	);

	$meta_query = array( 'relation' => 'AND' );

	if ( ! empty( $filters['beds'] ) ) {
		$meta_query[] = array(
			'key'     => 'beds',
			'value'   => (int) $filters['beds'],
			'type'    => 'NUMERIC',
			'compare' => '>=',
		);
	}

	if ( ! empty( $filters['max_rent'] ) ) {
		$meta_query[] = array(
			'key'     => 'rent',
			'value'   => (int) $filters['max_rent'],
			'type'    => 'NUMERIC',
			'compare' => '<=',
		);
	}

	if ( ! empty( $filters['available_after'] ) ) {
		$meta_query[] = array(
			'key'     => 'availability_date',
			'value'   => $filters['available_after'],
			'type'    => 'NUMERIC',
			'compare' => '>=',
		);
	}

	if ( count( $meta_query ) > 1 ) {
		$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	if ( ! empty( $filters['floor'] ) ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'floor',
				'field'    => 'slug',
				'terms'    => $filters['floor'],
			),
		);
	}

	return $args;
}

/**
 * REST callback: return filtered units as normalized JSON.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response
 */
function rest_get_units( \WP_REST_Request $request ) {
	$filters = array(
		'beds'            => $request->get_param( 'beds' ),
		'max_rent'        => $request->get_param( 'max_rent' ),
		'available_after' => $request->get_param( 'available_after' ),
		'floor'           => $request->get_param( 'floor' ),
	);

	$query = new \WP_Query( build_units_query_args( $filters ) );

	$units = array();
	foreach ( $query->posts as $post ) {
		$units[] = get_unit_data( $post );
	}

	return new \WP_REST_Response(
		array(
			'count' => count( $units ),
			'units' => $units,
		),
		200
	);
}
