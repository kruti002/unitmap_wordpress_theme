<?php
/**
 * Seed sample units and floors for local development.
 *
 * Run from the WordPress root (e.g. inside Local's site shell):
 *   wp eval-file wp-content/themes/unitmap/bin/seed-units.php
 *
 * Creates two floors and a handful of units spanning the three
 * availability states (available, coming soon, leased).
 *
 * @package UnitMap
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	fwrite( STDERR, "Run this via: wp eval-file bin/seed-units.php\n" );
	return;
}

// Floors.
$floor_ids = array();
foreach ( array( 'Floor 1', 'Floor 2' ) as $name ) {
	$term = term_exists( $name, 'floor' );
	if ( ! $term ) {
		$term = wp_insert_term( $name, 'floor' );
	}
	$floor_ids[ $name ] = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
}

// Dates are computed with strtotime so arithmetic stays valid (Ymd is not
// a number you can add/subtract days from directly).
$today    = gmdate( 'Ymd' );
$past_30  = gmdate( 'Ymd', strtotime( '-30 days' ) );
$past_5   = gmdate( 'Ymd', strtotime( '-5 days' ) );
$future   = gmdate( 'Ymd', strtotime( '+45 days' ) );

$units = array(
	array( 'title' => 'Unit 101', 'floor' => 'Floor 1', 'beds' => 1, 'baths' => 1,   'sqft' => 650,  'rent' => 1500, 'date' => $past_30 ),
	array( 'title' => 'Unit 102', 'floor' => 'Floor 1', 'beds' => 2, 'baths' => 2,   'sqft' => 950,  'rent' => 2100, 'date' => $future ),
	array( 'title' => 'Unit 103', 'floor' => 'Floor 1', 'beds' => 0, 'baths' => 1,   'sqft' => 480,  'rent' => 1250, 'date' => '' ),
	array( 'title' => 'Unit 104', 'floor' => 'Floor 1', 'beds' => 2, 'baths' => 1.5, 'sqft' => 1000, 'rent' => 1950, 'date' => $today ),
	array( 'title' => 'Unit 201', 'floor' => 'Floor 2', 'beds' => 3, 'baths' => 2,   'sqft' => 1300, 'rent' => 2800, 'date' => $future ),
	array( 'title' => 'Unit 202', 'floor' => 'Floor 2', 'beds' => 1, 'baths' => 1,   'sqft' => 700,  'rent' => 1600, 'date' => $past_5 ),
	array( 'title' => 'Unit 203', 'floor' => 'Floor 2', 'beds' => 2, 'baths' => 2,   'sqft' => 980,  'rent' => 2000, 'date' => '' ),
	array( 'title' => 'Unit 204', 'floor' => 'Floor 2', 'beds' => 2, 'baths' => 2,   'sqft' => 1020, 'rent' => 2200, 'date' => $future ),
);

foreach ( $units as $u ) {
	// Skip if a unit with this title already exists.
	$existing = get_page_by_title( $u['title'], OBJECT, 'unit' );
	if ( $existing ) {
		WP_CLI::log( "Skipping existing {$u['title']}" );
		continue;
	}

	$post_id = wp_insert_post(
		array(
			'post_title'  => $u['title'],
			'post_type'   => 'unit',
			'post_status' => 'publish',
		)
	);

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		WP_CLI::warning( "Failed to create {$u['title']}" );
		continue;
	}

	wp_set_object_terms( $post_id, $floor_ids[ $u['floor'] ], 'floor' );

	$meta = array(
		'beds'              => $u['beds'],
		'baths'             => $u['baths'],
		'square_feet'       => $u['sqft'],
		'rent'              => $u['rent'],
		'availability_date' => $u['date'],
		'map_shape_id'      => 'unit-' . $post_id,
	);
	foreach ( $meta as $key => $value ) {
		if ( function_exists( 'update_field' ) ) {
			update_field( $key, $value, $post_id );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}

	WP_CLI::log( "Created {$u['title']} (#{$post_id})" );
}

WP_CLI::success( 'Seed complete.' );
