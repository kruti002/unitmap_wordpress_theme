<?php
/**
 * Contact / tour-request handling.
 *
 * POST /wp-json/unitmap/v1/enquiry
 * Body: { name, email, message, unit? }  (plus an X-WP-Nonce header)
 *
 * Validation lives in validate_enquiry() as a pure function so it can be
 * unit-tested without WordPress or a database.
 *
 * @package UnitMap
 */

namespace UnitMap;

defined( 'ABSPATH' ) || exit;

/**
 * Register the enquiry route.
 */
function register_enquiry_route() {
	register_rest_route(
		'unitmap/v1',
		'/enquiry',
		array(
			'methods'             => \WP_REST_Server::CREATABLE,
			'callback'            => __NAMESPACE__ . '\\rest_create_enquiry',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', __NAMESPACE__ . '\\register_enquiry_route' );

/**
 * Validate and normalize a raw enquiry payload.
 *
 * Returns array( 'valid' => bool, 'errors' => array<field,msg>, 'data' => array ).
 * Pure function: no WordPress, no I/O.
 *
 * @param array $input Raw input (name, email, message, unit).
 * @return array
 */
function validate_enquiry( array $input ) {
	$errors = array();

	$name    = isset( $input['name'] ) ? trim( (string) $input['name'] ) : '';
	$email   = isset( $input['email'] ) ? trim( (string) $input['email'] ) : '';
	$message = isset( $input['message'] ) ? trim( (string) $input['message'] ) : '';
	$unit    = isset( $input['unit'] ) ? (int) $input['unit'] : 0;

	if ( '' === $name ) {
		$errors['name'] = 'Please enter your name.';
	} elseif ( mb_strlen( $name ) > 100 ) {
		$errors['name'] = 'Name is too long.';
	}

	if ( '' === $email ) {
		$errors['email'] = 'Please enter your email.';
	} elseif ( ! is_valid_email( $email ) ) {
		$errors['email'] = 'Please enter a valid email address.';
	}

	if ( '' === $message ) {
		$errors['message'] = 'Please enter a message.';
	} elseif ( mb_strlen( $message ) < 10 ) {
		$errors['message'] = 'Message must be at least 10 characters.';
	} elseif ( mb_strlen( $message ) > 2000 ) {
		$errors['message'] = 'Message is too long.';
	}

	return array(
		'valid'  => empty( $errors ),
		'errors' => $errors,
		'data'   => array(
			'name'    => $name,
			'email'   => $email,
			'message' => $message,
			'unit'    => $unit,
		),
	);
}

/**
 * Lightweight email check that does not depend on WordPress.
 *
 * @param string $email Email.
 * @return bool
 */
function is_valid_email( $email ) {
	return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
}

/**
 * REST callback: validate, store as an enquiry post, return a result.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response
 */
function rest_create_enquiry( \WP_REST_Request $request ) {
	// Nonce check: the front end sends X-WP-Nonce; reject stale/forged ones.
	$nonce = $request->get_header( 'X-WP-Nonce' );
	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new \WP_REST_Response(
			array( 'ok' => false, 'message' => __( 'Your session expired. Please reload and try again.', 'unitmap' ) ),
			403
		);
	}

	$result = validate_enquiry(
		array(
			'name'    => $request->get_param( 'name' ),
			'email'   => $request->get_param( 'email' ),
			'message' => $request->get_param( 'message' ),
			'unit'    => $request->get_param( 'unit' ),
		)
	);

	if ( ! $result['valid'] ) {
		return new \WP_REST_Response(
			array( 'ok' => false, 'errors' => $result['errors'] ),
			422
		);
	}

	$d = $result['data'];

	$unit_title = $d['unit'] ? get_the_title( $d['unit'] ) : __( 'General enquiry', 'unitmap' );
	$post_id    = wp_insert_post(
		array(
			'post_type'   => 'enquiry',
			'post_status' => 'publish',
			/* translators: %s: unit title or "General enquiry". */
			'post_title'  => sprintf( __( 'Enquiry: %s', 'unitmap' ), $unit_title ),
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return new \WP_REST_Response(
			array( 'ok' => false, 'message' => __( 'Could not save your request. Please try again.', 'unitmap' ) ),
			500
		);
	}

	// Store the submitted fields as sanitized meta.
	update_post_meta( $post_id, 'enquiry_name', sanitize_text_field( $d['name'] ) );
	update_post_meta( $post_id, 'enquiry_email', sanitize_email( $d['email'] ) );
	update_post_meta( $post_id, 'enquiry_message', sanitize_textarea_field( $d['message'] ) );
	if ( $d['unit'] ) {
		update_post_meta( $post_id, 'enquiry_unit', $d['unit'] );
	}

	return new \WP_REST_Response(
		array( 'ok' => true, 'message' => __( 'Thanks! We’ll be in touch shortly.', 'unitmap' ) ),
		201
	);
}
