<?php
/**
 * Generic WordPress Page controller.
 *
 * Renders a standard Page's title and content through a Twig template,
 * so Pages share the theme's layout and partials.
 *
 * @package UnitMap
 */

namespace UnitMap\Controllers;

defined( 'ABSPATH' ) || exit;

/**
 * Page controller.
 */
class Page_Controller extends Base_Controller {

	/**
	 * Build context and render a page template.
	 *
	 * @param string $template Twig template to use. Defaults to page.twig.
	 */
	public function render_page( $template = 'page.twig' ) {
		$context = $this->base_context();

		$post_id = get_queried_object_id();
		if ( class_exists( 'Timber\\Timber' ) && $post_id ) {
			$context['post'] = \Timber\Timber::get_post( $post_id );
		}
		$context['page_title']   = $post_id ? get_the_title( $post_id ) : '';
		$context['page_content'] = $post_id ? apply_filters( 'the_content', get_post_field( 'post_content', $post_id ) ) : '';

		$this->render( $template, $context );
	}
}
