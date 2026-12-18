<?php
/**
 * Seed sample data for the WordPress Playground demo.
 *
 * Unlike bin/seed-units.php (which uses WP-CLI), this runs inside a
 * bootstrapped WordPress via Playground's runPHP step. It creates floors,
 * amenities, and units spanning all three availability states, then flushes
 * rewrite rules so /floors/ and pretty permalinks resolve.
 *
 * @package UnitMap
 */

require_once '/wordpress/wp-load.php';

if ( get_option( 'unitmap_demo_seeded' ) ) {
	echo "already seeded\n";
	return;
}

// Pretty permalinks (needed for /units/, /floors/, taxonomy archives).
update_option( 'permalink_structure', '/%postname%/' );

// Floors.
$floor_ids = array();
foreach ( array( 'Floor 1', 'Floor 2' ) as $name ) {
	$t = term_exists( $name, 'floor' );
	if ( ! $t ) {
		$t = wp_insert_term( $name, 'floor' );
	}
	$floor_ids[ $name ] = is_array( $t ) ? (int) $t['term_id'] : (int) $t;
}

// Amenities.
$amenities = array( 'In-unit laundry', 'Balcony', 'Parking', 'Pet friendly', 'Dishwasher' );
foreach ( $amenities as $a ) {
	if ( ! term_exists( $a, 'amenity' ) ) {
		wp_insert_term( $a, 'amenity' );
	}
}

$today   = gmdate( 'Ymd' );
$past30  = gmdate( 'Ymd', strtotime( '-30 days' ) );
$past5   = gmdate( 'Ymd', strtotime( '-5 days' ) );
$future  = gmdate( 'Ymd', strtotime( '+45 days' ) );

$units = array(
	array( 'Unit 101', 'Floor 1', 1, 1,   650,  1500, $past30 ),
	array( 'Unit 102', 'Floor 1', 2, 2,   950,  2100, $future ),
	array( 'Unit 103', 'Floor 1', 0, 1,   480,  1250, '' ),
	array( 'Unit 104', 'Floor 1', 2, 1.5, 1000, 1950, $today ),
	array( 'Unit 201', 'Floor 2', 3, 2,   1300, 2800, $future ),
	array( 'Unit 202', 'Floor 2', 1, 1,   700,  1600, $past5 ),
	array( 'Unit 203', 'Floor 2', 2, 2,   980,  2000, '' ),
	array( 'Unit 204', 'Floor 2', 2, 2,   1020, 2200, $future ),
);

$i = 0;
foreach ( $units as $u ) {
	list( $title, $floor, $beds, $baths, $sqft, $rent, $date ) = $u;

	$post_id = wp_insert_post(
		array(
			'post_title'  => $title,
			'post_type'   => 'unit',
			'post_status' => 'publish',
		)
	);
	if ( is_wp_error( $post_id ) || ! $post_id ) {
		continue;
	}

	wp_set_object_terms( $post_id, $floor_ids[ $floor ], 'floor' );
	wp_set_object_terms( $post_id, array_slice( $amenities, 0, ( $i % 3 ) + 2 ), 'amenity' );

	$meta = array(
		'beds'              => $beds,
		'baths'             => $baths,
		'square_feet'       => $sqft,
		'rent'              => $rent,
		'availability_date' => $date,
		'map_shape_id'      => 'unit-' . $post_id,
	);
	foreach ( $meta as $k => $v ) {
		if ( function_exists( 'update_field' ) ) {
			update_field( $k, $v, $post_id );
		} else {
			update_post_meta( $post_id, $k, $v );
		}
	}
	$i++;
}

// About + Contact pages so the nav links resolve.
foreach ( array( 'About' => 'about', 'Contact' => 'contact' ) as $t => $slug ) {
	if ( ! get_page_by_path( $slug ) ) {
		wp_insert_post(
			array(
				'post_title'  => $t,
				'post_name'   => $slug,
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
	}
}

// Make /units/ the front page.
$units_page = wp_insert_post(
	array(
		'post_title'  => 'Home',
		'post_name'   => 'home',
		'post_type'   => 'page',
		'post_status' => 'publish',
	)
);
// Simpler: let the unit archive be the landing; flush rules below.

flush_rewrite_rules();
update_option( 'unitmap_demo_seeded', 1 );

echo "seeded\n";
