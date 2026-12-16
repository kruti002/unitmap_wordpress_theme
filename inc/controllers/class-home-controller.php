<?php
/**
 * Property home page controller: full floor plan + all units.
 *
 * @package UnitMap
 */

namespace UnitMap\Controllers;

defined( 'ABSPATH' ) || exit;

/**
 * Home controller.
 */
class Home_Controller extends Base_Controller {

	/**
	 * Build context and render the home template.
	 */
	public function render_page() {
		$context          = $this->base_context();
		$context['units'] = $this->get_units();
		$context['floors'] = get_terms(
			array(
				'taxonomy'   => 'floor',
				'hide_empty' => false,
			)
		);
		$this->render( 'home.twig', $context );
	}
}
