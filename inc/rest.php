<?php
/**
 * REST route for AJAX comment submission.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the comment route.
 */
function nightshade_register_comment_route() {
	register_rest_route(
		'nightshade/v1',
		'/comment',
		[
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'nightshade_rest_comment',
			'permission_callback' => 'nightshade_rest_comment_permission',
			'args'                => [
				'post_id' => [
					'required'          => true,
					'sanitize_callback' => 'absint',
				],
			],
		]
	);
}
add_action( 'rest_api_init', 'nightshade_register_comment_route' );

/**
 * Register a public route that returns a fresh REST nonce.
 */
function nightshade_register_nonce_route() {
	register_rest_route(
		'nightshade/v1',
		'/nonce',
		[
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'nightshade_rest_nonce',
			'permission_callback' => '__return_true',
		]
	);
}
add_action( 'rest_api_init', 'nightshade_register_nonce_route' );

/**
 * Return a fresh `wp_rest` nonce.
 */
function nightshade_rest_nonce() {
	$response = new WP_REST_Response( [ 'nonce' => wp_create_nonce( 'wp_rest' ) ], 200 );
	$response->header( 'Cache-Control', 'no-store, max-age=0' );

	return $response;
}

/**
 * Permission check: valid nonce and comments open on the target post.
 */
function nightshade_rest_comment_permission( WP_REST_Request $request ) {
	$nonce_ok = nightshade_rest_nonce_permission( $request );
	if ( is_wp_error( $nonce_ok ) ) {
		return $nonce_ok;
	}

	if ( ! comments_open( absint( $request['post_id'] ) ) ) {
		return new WP_Error( 'nightshade_comments_closed', esc_html__( 'Comments are closed.', 'nightshade' ), [ 'status' => 403 ] );
	}

	return true;
}

/**
 * Handle a comment submission and return the rendered comment.
 */
function nightshade_rest_comment( WP_REST_Request $request ) {
	$data = [
		'comment_post_ID' => absint( $request['post_id'] ),
		'author'          => sanitize_text_field( (string) $request['author'] ),
		'email'           => sanitize_email( (string) $request['email'] ),
		'url'             => esc_url_raw( (string) $request['url'] ),
		'comment'         => trim( (string) $request['comment'] ),
		'comment_parent'  => absint( $request['parent'] ),
	];

	$comment = wp_handle_comment_submission( wp_slash( $data ) );

	if ( is_wp_error( $comment ) ) {
		$status = (int) ( $comment->get_error_data() ?: 400 );

		return new WP_Error( $comment->get_error_code(), $comment->get_error_message(), [ 'status' => $status ? $status : 400 ] );
	}

	$approved = ( '1' === $comment->comment_approved );

	return new WP_REST_Response(
		[
			'approved' => $approved,
			'html'     => $approved ? nightshade_render_comment_html( $comment ) : '',
			'message'  => $approved ? '' : esc_html__( 'Thanks — your comment is awaiting moderation.', 'nightshade' ),
		],
		201
	);
}
