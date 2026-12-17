<?php
/**
 * Single unit detail controller.
 *
 * @package UnitMap
 */

namespace UnitMap\Controllers;

defined( 'ABSPATH' ) || exit;

/**
 * Unit controller.
 */
class Unit_Controller extends Base_Controller {

	/**
	 * Build context and render the single unit template.
	 *
	 * @param int|null $post_id Unit post ID.
	 */
	public function render_page( $post_id = null ) {
		$context = $this->base_context();

		if ( ! $post_id ) {
			$post_id = get_queried_object_id();
		}

		$unit = \UnitMap\get_unit_data( $post_id );
		$context['unit'] = $unit;

		// Floor-plan image (ACF image field => attachment ID or array).
		$image = \UnitMap\get_field_safe( 'floor_plan_image', $post_id );
		if ( is_array( $image ) && isset( $image['ID'] ) ) {
			$image = $image['ID'];
		}
		$context['floor_plan_image_id'] = $image ? (int) $image : 0;

		// Floor terms for breadcrumb / linking.
		$context['floor_terms'] = wp_get_post_terms( $post_id, 'floor' );

		// Enquiry form (embedded tour request on this page).
		$context['enquiry_url'] = esc_url_raw( rest_url( 'unitmap/v1/enquiry' ) );
		$context['nonce']       = wp_create_nonce( 'wp_rest' );

		$this->render( 'unit.twig', $context );
	}
}
