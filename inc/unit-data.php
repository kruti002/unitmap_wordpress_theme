<?php
/**
 * Shared helpers for reading unit data and deriving availability.
 *
 * Used by both the page controllers and the REST route so the same
 * availability logic drives the map colors, the list, and the API.
 *
 * @package UnitMap
 */

namespace UnitMap;

defined( 'ABSPATH' ) || exit;

const AVAIL_AVAILABLE   = 'available';
const AVAIL_COMING_SOON = 'coming_soon';
const AVAIL_LEASED      = 'leased';

/**
 * Read an ACF field with a plain-meta fallback so the theme works
 * even before ACF is active.
 *
 * @param string $key     Field key.
 * @param int    $post_id Post ID.
 * @return mixed
 */
function get_field_safe( $key, $post_id ) {
	if ( function_exists( 'get_field' ) ) {
		return get_field( $key, $post_id );
	}
	return get_post_meta( $post_id, $key, true );
}

/**
 * Derive an availability state from a unit's availability date.
 *
 * - No date         => leased
 * - Date in future  => coming_soon
 * - Date today/past => available
 *
 * @param string $date_ymd Availability date as Ymd, or empty.
 * @param string $today    Optional "today" as Ymd (for tests).
 * @return string One of the AVAIL_* constants.
 */
function derive_availability( $date_ymd, $today = '' ) {
	$date_ymd = is_string( $date_ymd ) ? trim( $date_ymd ) : '';
	if ( '' === $date_ymd ) {
		return AVAIL_LEASED;
	}
	if ( '' === $today ) {
		$today = gmdate( 'Ymd' );
	}
	return ( (int) $date_ymd > (int) $today ) ? AVAIL_COMING_SOON : AVAIL_AVAILABLE;
}

/**
 * Human-readable label for an availability state.
 *
 * @param string $state   Availability state.
 * @param string $date_ymd Availability date as Ymd.
 * @return string
 */
function availability_label( $state, $date_ymd = '' ) {
	switch ( $state ) {
		case AVAIL_AVAILABLE:
			return __( 'Available now', 'unitmap' );
		case AVAIL_COMING_SOON:
			$pretty = '' !== $date_ymd ? date_i18n( 'M j', strtotime( $date_ymd ) ) : '';
			/* translators: %s: date like "Mar 1". */
			return $pretty ? sprintf( __( 'Available %s', 'unitmap' ), $pretty ) : __( 'Coming soon', 'unitmap' );
		case AVAIL_LEASED:
		default:
			return __( 'Leased', 'unitmap' );
	}
}

/**
 * Build a normalized data array for a single unit post.
 *
 * @param int|\WP_Post $post Post or ID.
 * @return array
 */
function get_unit_data( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$id = $post->ID;

	$beds   = (int) get_field_safe( 'beds', $id );
	$baths  = (float) get_field_safe( 'baths', $id );
	$sqft   = (int) get_field_safe( 'square_feet', $id );
	$rent   = (int) get_field_safe( 'rent', $id );
	$date   = (string) get_field_safe( 'availability_date', $id );
	$shape  = (string) get_field_safe( 'map_shape_id', $id );

	$state = derive_availability( $date );
	$title = get_the_title( $id );

	// Floor term (first assigned), for display.
	$floor_name = '';
	$terms      = get_the_terms( $id, 'floor' );
	if ( is_array( $terms ) && ! empty( $terms ) ) {
		$floor_name = $terms[0]->name;
	}

	// Amenities (names), for display and filtering.
	$amenities      = array();
	$amenity_terms  = get_the_terms( $id, 'amenity' );
	if ( is_array( $amenity_terms ) ) {
		foreach ( $amenity_terms as $t ) {
			$amenities[] = $t->name;
		}
	}

	// Price per square foot, rounded; 0 when sqft is unknown.
	$per_sqft = ( $sqft > 0 ) ? round( $rent / $sqft, 2 ) : 0;

	// Human move-in date, e.g. "Jan 30, 2027".
	$date_pretty = '';
	if ( '' !== $date ) {
		$ts = strtotime( $date );
		if ( $ts ) {
			$date_pretty = date_i18n( 'M j, Y', $ts );
		}
	}

	return array(
		'id'            => $id,
		'title'         => $title,
		'permalink'     => get_permalink( $id ),
		'beds'          => $beds,
		'beds_label'    => ( 0 === $beds ) ? __( 'Studio', 'unitmap' ) : $beds,
		'baths'         => $baths,
		'square_feet'   => $sqft,
		'rent'          => $rent,
		'rent_display'  => '$' . number_format_i18n( $rent ),
		'per_sqft'      => $per_sqft,
		'date'          => $date,
		'date_pretty'   => $date_pretty,
		'floor_name'    => $floor_name,
		'amenities'     => $amenities,
		'shape_id'      => '' !== $shape ? $shape : 'unit-' . $id,
		'availability'  => $state,
		'avail_label'   => availability_label( $state, $date ),
		'aria_label'    => build_aria_label( $title, $beds, $state, $date ),
	);
}

/**
 * Build an accessible label such as
 * "Unit 204, 2 bed, available Mar 1".
 *
 * @param string $title    Unit title.
 * @param int    $beds     Bedroom count.
 * @param string $state    Availability state.
 * @param string $date_ymd Availability date as Ymd.
 * @return string
 */
function build_aria_label( $title, $beds, $state, $date_ymd = '' ) {
	/* translators: %d: number of bedrooms. */
	$bed_part = sprintf( _n( '%d bed', '%d bed', $beds, 'unitmap' ), $beds );
	return sprintf( '%s, %s, %s', $title, $bed_part, availability_label( $state, $date_ymd ) );
}
