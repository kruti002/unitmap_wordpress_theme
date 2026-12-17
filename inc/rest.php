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
				'baths'           => array(
					'description'       => __( 'Minimum number of bathrooms.', 'unitmap' ),
					'type'              => 'number',
					'required'          => false,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_half_step',
				),
				'available_now'   => array(
					'description'       => __( 'Only units available today or earlier.', 'unitmap' ),
					'type'              => 'boolean',
					'required'          => false,
					'sanitize_callback' => 'rest_sanitize_boolean',
				),
				'sort'            => array(
					'description'       => __( 'Sort order: rent_asc, rent_desc, size_asc, size_desc.', 'unitmap' ),
					'type'              => 'string',
					'required'          => false,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_sort',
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
 * Sanitize a bathrooms value to a non-negative 0.5 step.
 *
 * @param mixed $value Raw value.
 * @return float
 */
function sanitize_half_step( $value ) {
	$n = max( 0, (float) $value );
	return round( $n * 2 ) / 2;
}

/**
 * Sanitize the sort param against the whitelist; '' when invalid.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function sanitize_sort( $value ) {
	$value = sanitize_key( (string) $value );
	return in_array( $value, allowed_sorts(), true ) ? $value : '';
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

	if ( ! empty( $filters['baths'] ) ) {
		$meta_query[] = array(
			'key'     => 'baths',
			'value'   => (float) $filters['baths'],
			'type'    => 'DECIMAL(10,1)',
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

	// "Available now only": a non-empty availability date on or before today.
	if ( ! empty( $filters['available_now'] ) ) {
		$meta_query[] = array(
			'key'     => 'availability_date',
			'value'   => gmdate( 'Ymd' ),
			'type'    => 'NUMERIC',
			'compare' => '<=',
		);
		$meta_query[] = array(
			'key'     => 'availability_date',
			'value'   => '',
			'compare' => '!=',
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

	// Sorting. Whitelisted; defaults to title.
	$sort = isset( $filters['sort'] ) ? (string) $filters['sort'] : '';
	switch ( $sort ) {
		case 'rent_asc':
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = 'rent'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['order']    = 'ASC';
			break;
		case 'rent_desc':
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = 'rent'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['order']    = 'DESC';
			break;
		case 'size_desc':
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = 'square_feet'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['order']    = 'DESC';
			break;
		case 'size_asc':
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = 'square_feet'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['order']    = 'ASC';
			break;
	}

	return $args;
}

/**
 * The sort options the route accepts.
 *
 * @return string[]
 */
function allowed_sorts() {
	return array( 'rent_asc', 'rent_desc', 'size_asc', 'size_desc' );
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
		'baths'           => $request->get_param( 'baths' ),
		'max_rent'        => $request->get_param( 'max_rent' ),
		'available_after' => $request->get_param( 'available_after' ),
		'available_now'   => $request->get_param( 'available_now' ),
		'floor'           => $request->get_param( 'floor' ),
		'sort'            => $request->get_param( 'sort' ),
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
