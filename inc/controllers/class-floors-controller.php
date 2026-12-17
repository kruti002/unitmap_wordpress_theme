<?php
/**
 * Floors index controller: lists every floor with a unit summary.
 *
 * @package UnitMap
 */

namespace UnitMap\Controllers;

defined( 'ABSPATH' ) || exit;

/**
 * Floors index controller.
 */
class Floors_Controller extends Base_Controller {

	/**
	 * Build context and render the floors index.
	 */
	public function render_page() {
		$context = $this->base_context();

		$terms = get_terms(
			array(
				'taxonomy'   => 'floor',
				'hide_empty' => false,
			)
		);

		$floors = array();
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$units = $this->get_units(
					array(
						'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
							array(
								'taxonomy' => 'floor',
								'field'    => 'term_id',
								'terms'    => $term->term_id,
							),
						),
					)
				);

				$available = 0;
				$min_rent  = 0;
				foreach ( $units as $u ) {
					if ( 'available' === $u['availability'] ) {
						$available++;
					}
					if ( $u['rent'] > 0 && ( 0 === $min_rent || $u['rent'] < $min_rent ) ) {
						$min_rent = $u['rent'];
					}
				}

				$floors[] = array(
					'name'            => $term->name,
					'url'             => get_term_link( $term ),
					'total'           => count( $units ),
					'available'       => $available,
					'min_rent'        => $min_rent,
					'units'           => $units,
				);
			}
		}

		$context['floors']       = $floors;
		$context['total_units']  = array_sum( array_column( $floors, 'total' ) );
		$context['page_title']   = __( 'Floors', 'unitmap' );

		$this->render( 'floors.twig', $context );
	}
}
