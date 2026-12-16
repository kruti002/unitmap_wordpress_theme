<?php
/**
 * Tests for the REST units filter logic and availability derivation.
 *
 * These are pure-logic tests: build_units_query_args() turns a filter set
 * into WP_Query args, and derive_availability() maps a date to a state.
 * Neither needs a database, so they run in standalone mode.
 *
 * @package UnitMap
 */

use PHPUnit\Framework\TestCase;

use function UnitMap\build_units_query_args;
use function UnitMap\derive_availability;
use function UnitMap\sanitize_ymd;
use function UnitMap\build_aria_label;

use const UnitMap\AVAIL_AVAILABLE;
use const UnitMap\AVAIL_COMING_SOON;
use const UnitMap\AVAIL_LEASED;

final class RestUnitsTest extends TestCase {

	/** No filters => base query, no meta_query. */
	public function test_no_filters_has_no_meta_query() {
		$args = build_units_query_args( array() );

		$this->assertSame( 'unit', $args['post_type'] );
		$this->assertSame( 'publish', $args['post_status'] );
		$this->assertArrayNotHasKey( 'meta_query', $args );
		$this->assertArrayNotHasKey( 'tax_query', $args );
	}

	/** beds filter => a >= NUMERIC meta clause on 'beds'. */
	public function test_beds_filter_adds_min_clause() {
		$args = build_units_query_args( array( 'beds' => 2 ) );

		$this->assertArrayHasKey( 'meta_query', $args );
		$clause = $args['meta_query'][0];
		$this->assertSame( 'beds', $clause['key'] );
		$this->assertSame( 2, $clause['value'] );
		$this->assertSame( '>=', $clause['compare'] );
		$this->assertSame( 'NUMERIC', $clause['type'] );
	}

	/** max_rent filter => a <= NUMERIC clause on 'rent'. */
	public function test_max_rent_filter_adds_max_clause() {
		$args = build_units_query_args( array( 'max_rent' => 2000 ) );

		$clause = $args['meta_query'][0];
		$this->assertSame( 'rent', $clause['key'] );
		$this->assertSame( 2000, $clause['value'] );
		$this->assertSame( '<=', $clause['compare'] );
	}

	/** Combined beds + max_rent => AND relation with two clauses. */
	public function test_combined_filters_use_and_relation() {
		$args = build_units_query_args(
			array(
				'beds'     => 2,
				'max_rent' => 2000,
			)
		);

		$this->assertSame( 'AND', $args['meta_query']['relation'] );
		$keys = array_column(
			array_filter( $args['meta_query'], 'is_array' ),
			'key'
		);
		$this->assertContains( 'beds', $keys );
		$this->assertContains( 'rent', $keys );
	}

	/** available_after => a >= clause on availability_date. */
	public function test_available_after_filter() {
		$args = build_units_query_args( array( 'available_after' => '20250301' ) );

		$clause = $args['meta_query'][0];
		$this->assertSame( 'availability_date', $clause['key'] );
		$this->assertSame( '20250301', $clause['value'] );
		$this->assertSame( '>=', $clause['compare'] );
	}

	/** floor filter => a tax_query on the floor taxonomy by slug. */
	public function test_floor_filter_adds_tax_query() {
		$args = build_units_query_args( array( 'floor' => 'floor-2' ) );

		$this->assertArrayHasKey( 'tax_query', $args );
		$this->assertSame( 'floor', $args['tax_query'][0]['taxonomy'] );
		$this->assertSame( 'floor-2', $args['tax_query'][0]['terms'] );
	}

	/** Zero values are treated as "no filter" (empty()), not a 0 clause. */
	public function test_zero_values_are_ignored() {
		$args = build_units_query_args(
			array(
				'beds'     => 0,
				'max_rent' => 0,
			)
		);
		$this->assertArrayNotHasKey( 'meta_query', $args );
	}

	// --- availability derivation ---

	public function test_empty_date_is_leased() {
		$this->assertSame( AVAIL_LEASED, derive_availability( '' ) );
	}

	public function test_future_date_is_coming_soon() {
		$this->assertSame( AVAIL_COMING_SOON, derive_availability( '20250301', '20250101' ) );
	}

	public function test_today_is_available() {
		$this->assertSame( AVAIL_AVAILABLE, derive_availability( '20250101', '20250101' ) );
	}

	public function test_past_date_is_available() {
		$this->assertSame( AVAIL_AVAILABLE, derive_availability( '20240101', '20250101' ) );
	}

	// --- input sanitization ---

	public function test_sanitize_ymd_strips_separators() {
		$this->assertSame( '20250301', sanitize_ymd( '2025-03-01' ) );
	}

	public function test_sanitize_ymd_rejects_bad_length() {
		$this->assertSame( '', sanitize_ymd( '2025' ) );
		$this->assertSame( '', sanitize_ymd( 'not-a-date' ) );
	}

	// --- accessible label ---

	public function test_aria_label_shape() {
		$label = build_aria_label( 'Unit 204', 2, AVAIL_COMING_SOON, '20250301' );
		$this->assertStringContainsString( 'Unit 204', $label );
		$this->assertStringContainsString( '2 bed', $label );
		$this->assertStringContainsString( 'Available', $label );
	}
}
