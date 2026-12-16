<?php
/**
 * Floor view controller: units on a single floor.
 *
 * @package UnitMap
 */

namespace UnitMap\Controllers;

defined( 'ABSPATH' ) || exit;

/**
 * Floor controller.
 */
class Floor_Controller extends Base_Controller {

	/**
	 * Build context and render the floor template.
	 *
	 * @param \WP_Term|null $term The floor term being viewed.
	 */
	public function render_page( $term = null ) {
		$context = $this->base_context();

		if ( ! $term ) {
			$term = get_queried_object();
		}
		$context['floor'] = $term;

		$query_args = array();
		if ( $term instanceof \WP_Term ) {
			$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => 'floor',
					'field'    => 'term_id',
					'terms'    => $term->term_id,
				),
			);
		}

		$context['units'] = $this->get_units( $query_args );
		$this->render( 'floor.twig', $context );
	}
}
