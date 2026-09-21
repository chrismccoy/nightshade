<?php
/**
 * Post likes: a REST route that toggles a like and returns the new count.
 */

defined( 'ABSPATH' ) || exit;

define( 'NIGHTSHADE_LIKE_RATE_LIMIT', 30 );
define( 'NIGHTSHADE_LIKE_RATE_WINDOW', 5 * MINUTE_IN_SECONDS );

/**
 * Register the like route.
 */
function nightshade_register_like_route() {
	register_rest_route(
		'nightshade/v1',
		'/like',
		[
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'nightshade_rest_like',
			'permission_callback' => 'nightshade_rest_nonce_permission',
			'args'                => [
				'post_id' => [
					'required'          => true,
					'sanitize_callback' => 'absint',
					'validate_callback' => static function ( $value ) {
						return absint( $value ) > 0;
					},
				],
				'liked'   => [
					'required' => false,
					'type'     => 'boolean',
					'default'  => false,
				],
			],
		]
	);
}
add_action( 'rest_api_init', 'nightshade_register_like_route' );

/**
 * Shared REST permission check: require a valid cookie nonce.
 */
function nightshade_rest_nonce_permission( WP_REST_Request $request ) {
	$nonce = $request->get_header( 'X-WP-Nonce' );

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error(
			'nightshade_bad_nonce',
			esc_html__( 'Security check failed. Please reload and try again.', 'nightshade' ),
			[ 'status' => 403 ]
		);
	}

	return true;
}

/**
 * Toggle the like for a post and return the updated count.
 */
function nightshade_rest_like( WP_REST_Request $request ) {
	$post_id = absint( $request['post_id'] );

	if ( 'publish' !== get_post_status( $post_id ) ) {
		return new WP_Error( 'nightshade_invalid_post', esc_html__( 'Post not found.', 'nightshade' ), [ 'status' => 404 ] );
	}

	if ( nightshade_rate_limit_too_many( 'like', NIGHTSHADE_LIKE_RATE_LIMIT, NIGHTSHADE_LIKE_RATE_WINDOW ) ) {
		return new WP_Error(
			'nightshade_rate_limited',
			esc_html__( 'Too many likes. Please wait a moment and try again.', 'nightshade' ),
			[ 'status' => 429 ]
		);
	}

	$was_liked = (bool) rest_sanitize_boolean( $request['liked'] );

	nightshade_increment_post_counter( $post_id, '_nightshade_likes', $was_liked ? -1 : 1 );

	$count = nightshade_get_like_count( $post_id );

	return new WP_REST_Response(
		[
			'count'   => $count,
			'liked'   => ! $was_liked,
			'display' => nightshade_compact_number( $count ),
		],
		200
	);
}
