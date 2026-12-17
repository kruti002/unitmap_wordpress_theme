<?php
/**
 * Contact / tour-request page controller.
 *
 * @package UnitMap
 */

namespace UnitMap\Controllers;

defined( 'ABSPATH' ) || exit;

/**
 * Contact controller.
 */
class Contact_Controller extends Base_Controller {

	/**
	 * Build context and render the contact template.
	 */
	public function render_page() {
		$context = $this->base_context();

		$post_id = get_queried_object_id();
		$context['page_title']   = $post_id ? get_the_title( $post_id ) : __( 'Contact', 'unitmap' );
		$context['page_content'] = $post_id ? apply_filters( 'the_content', get_post_field( 'post_content', $post_id ) ) : '';

		$context['enquiry_url'] = esc_url_raw( rest_url( 'unitmap/v1/enquiry' ) );
		$context['nonce']       = wp_create_nonce( 'wp_rest' );

		// Optional ?unit=ID to pre-fill which unit the enquiry is about.
		$unit_id = isset( $_GET['unit'] ) ? absint( wp_unslash( $_GET['unit'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$context['unit_id']    = $unit_id;
		$context['unit_title'] = $unit_id ? get_the_title( $unit_id ) : '';

		$this->render( 'contact.twig', $context );
	}
}
