<?php
/**
 * In editor video frame picker.
 */

defined( 'ABSPATH' ) || exit;

define( 'NIGHTSHADE_THUMB_RATE_LIMIT', 30 );
define( 'NIGHTSHADE_THUMB_RATE_WINDOW', 5 * MINUTE_IN_SECONDS );

/**
 * Whether the frame picker is enabled.
 */
function nightshade_thumb_picker_enabled() {
	return (bool) nightshade_opt( 'nightshade_video_thumb_picker', 0 );
}

/**
 * Resolve a post's video URL from its first [video] shortcode.
 */
function nightshade_get_post_video_url( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || false === strpos( (string) $post->post_content, '[video' ) ) {
		return '';
	}
	if ( ! preg_match( '/\[video\b([^\]]*)\]/', $post->post_content, $m ) ) {
		return '';
	}
	$atts = shortcode_parse_atts( $m[1] );
	if ( ! is_array( $atts ) ) {
		return '';
	}
	foreach ( [ 'src', 'mp4', 'm4v', 'webm', 'ogv', 'flv' ] as $key ) {
		if ( ! empty( $atts[ $key ] ) ) {
			return (string) $atts[ $key ];
		}
	}
	return '';
}

/**
 * Register the frame picker meta box on video posts with a resolvable URL.
 */
function nightshade_register_thumb_picker_meta_box( $post_type, $post ) {
	if ( 'post' !== $post_type || ! nightshade_thumb_picker_enabled() ) {
		return;
	}
	if ( '' === nightshade_get_post_video_url( $post->ID ) ) {
		return;
	}
	add_meta_box(
		'nightshade_thumb_picker',
		esc_html__( 'Video frame', 'nightshade' ),
		'nightshade_thumb_picker_meta_box',
		'post',
		'normal',
		'low'
	);
}
add_action( 'add_meta_boxes', 'nightshade_register_thumb_picker_meta_box', 10, 2 );

/**
 * Render the frame picker meta box body.
 */
function nightshade_thumb_picker_meta_box( $post ) {
	$url = nightshade_get_post_video_url( $post->ID );
	?>
	<div class="nightshade-thumb-picker" data-nightshade-thumb-picker>
		<video
			data-nightshade-thumb-video
			data-deferred-src="<?php echo esc_url( $url ); ?>"
			crossorigin="anonymous"
			preload="none"
			controls
			playsinline
			class="nightshade-thumb-video"></video>

		<div class="nightshade-thumb-mode-bar" role="group" aria-label="<?php esc_attr_e( 'Capture mode', 'nightshade' ); ?>">
			<button type="button" class="button button-primary nightshade-thumb-mode-btn is-active" data-nightshade-thumb-mode="current" aria-pressed="true"><?php esc_html_e( 'Current time', 'nightshade' ); ?></button>
			<button type="button" class="button nightshade-thumb-mode-btn" data-nightshade-thumb-mode="first" aria-pressed="false"><?php esc_html_e( 'First frame', 'nightshade' ); ?></button>
			<button type="button" class="button nightshade-thumb-mode-btn" data-nightshade-thumb-mode="generate" aria-pressed="false"><?php esc_html_e( 'Generate N', 'nightshade' ); ?></button>
			<button type="button" class="button nightshade-thumb-mode-btn" data-nightshade-thumb-mode="random" aria-pressed="false"><?php esc_html_e( 'Random', 'nightshade' ); ?></button>
		</div>

		<div class="nightshade-thumb-pane" data-nightshade-thumb-pane="current">
			<button type="button" class="button button-primary" data-nightshade-thumb-capture><?php esc_html_e( 'Capture frame at current time', 'nightshade' ); ?></button>
		</div>

		<div class="nightshade-thumb-pane" data-nightshade-thumb-pane="first" hidden>
			<button type="button" class="button button-primary" data-nightshade-thumb-action="first"><?php esc_html_e( 'Capture first frame', 'nightshade' ); ?></button>
		</div>

		<div class="nightshade-thumb-pane" data-nightshade-thumb-pane="generate" hidden>
			<label class="nightshade-thumb-count-label" for="nightshade-thumb-count"><?php esc_html_e( 'How many:', 'nightshade' ); ?></label>
			<input type="number" id="nightshade-thumb-count" data-nightshade-thumb-count value="4" min="1" max="12" class="nightshade-thumb-count">
			<button type="button" class="button button-primary" data-nightshade-thumb-action="generate"><?php esc_html_e( 'Generate', 'nightshade' ); ?></button>
		</div>

		<div class="nightshade-thumb-pane" data-nightshade-thumb-pane="random" hidden>
			<label class="nightshade-thumb-count-label" for="nightshade-thumb-count-random"><?php esc_html_e( 'How many:', 'nightshade' ); ?></label>
			<input type="number" id="nightshade-thumb-count-random" data-nightshade-thumb-count-random value="4" min="1" max="12" class="nightshade-thumb-count">
			<button type="button" class="button button-primary" data-nightshade-thumb-action="random"><?php esc_html_e( 'Randomize', 'nightshade' ); ?></button>
		</div>

		<div class="nightshade-thumb-grid" data-nightshade-thumb-grid role="radiogroup" aria-label="<?php esc_attr_e( 'Pick a thumbnail', 'nightshade' ); ?>" hidden></div>

		<div class="nightshade-thumb-timecode-row">
			<label class="nightshade-thumb-count-label" for="nightshade-thumb-timecode"><?php esc_html_e( 'Timecode:', 'nightshade' ); ?></label>
			<input type="text" id="nightshade-thumb-timecode" data-nightshade-thumb-timecode placeholder="1:30" class="nightshade-thumb-timecode">
			<button type="button" class="button" data-nightshade-thumb-action="timecode"><?php esc_html_e( 'Capture at this time', 'nightshade' ); ?></button>
		</div>

		<p data-nightshade-thumb-status class="description nightshade-thumb-status" role="status" aria-live="polite"></p>
	</div>
	<?php
}

/**
 * Enqueue the picker assets on the post editor when applicable.
 */
function nightshade_thumb_picker_enqueue( $hook ) {
	if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
		return;
	}
	if ( ! nightshade_thumb_picker_enabled() ) {
		return;
	}
	$post = get_post();
	if ( ! $post || 'post' !== $post->post_type ) {
		return;
	}
	if ( '' === nightshade_get_post_video_url( $post->ID ) ) {
		return;
	}

	wp_enqueue_style( 'nightshade-admin-thumb-picker', NIGHTSHADE_URI . '/assets/css/admin-thumb-picker.css', [], nightshade_asset_version( 'assets/css/admin-thumb-picker.css' ) );
	wp_enqueue_script( 'nightshade-admin-thumb-picker', NIGHTSHADE_URI . '/assets/js/admin-thumb-picker.js', [], nightshade_asset_version( 'assets/js/admin-thumb-picker.js' ), true );
	wp_localize_script(
		'nightshade-admin-thumb-picker',
		'nightshadeThumbPicker',
		[
			'mediaUrl'     => esc_url_raw( rest_url( 'wp/v2/media' ) ),
			'thumbnailUrl' => esc_url_raw( rest_url( 'nightshade/v1/post/' . $post->ID . '/thumbnail' ) ),
			'restNonce'    => wp_create_nonce( 'wp_rest' ),
			'postId'       => $post->ID,
			'i18n'         => [
				'capturing'     => __( 'Capturing frame…', 'nightshade' ),
				'uploading'     => __( 'Uploading to Media Library…', 'nightshade' ),
				'setting'       => __( 'Setting featured image…', 'nightshade' ),
				'success'       => __( 'Featured image updated.', 'nightshade' ),
				'noDuration'    => __( 'Wait for the video to load before capturing.', 'nightshade' ),
				'tainted'       => __( 'This video is served from another domain without CORS headers. Upload it to the Media Library or enable CORS on your CDN.', 'nightshade' ),
				'uploadFail'    => __( 'Upload failed.', 'nightshade' ),
				'setFail'       => __( 'Could not attach the new image to this post.', 'nightshade' ),
				'seekFail'      => __( 'Could not seek the video frame.', 'nightshade' ),
				'frameProgress' => __( 'Capturing %1 of %2', 'nightshade' ),
				'tileLabel'     => __( 'Thumbnail at %s', 'nightshade' ),
				'pickOne'       => __( 'Pick the best frame.', 'nightshade' ),
				'badTimecode'   => __( 'Bad timecode. Try 1:30 or 90.', 'nightshade' ),
			],
		]
	);
}
add_action( 'admin_enqueue_scripts', 'nightshade_thumb_picker_enqueue' );

/**
 * Permission check for the set-thumbnail route: nonce + edit_post.
 */
function nightshade_thumb_rest_permission( WP_REST_Request $request ) {
	$nonce_ok = nightshade_rest_nonce_permission( $request );
	if ( is_wp_error( $nonce_ok ) ) {
		return $nonce_ok;
	}
	$post_id = absint( $request['id'] );
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new WP_Error( 'nightshade_forbidden', esc_html__( 'You cannot edit this post.', 'nightshade' ), [ 'status' => 403 ] );
	}
	return true;
}

/**
 * Register the set-thumbnail REST route.
 */
function nightshade_register_thumbnail_route() {
	register_rest_route(
		'nightshade/v1',
		'/post/(?P<id>\d+)/thumbnail',
		[
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'nightshade_rest_set_thumbnail',
			'permission_callback' => 'nightshade_thumb_rest_permission',
			'args'                => [
				'id'            => [
					'required'          => true,
					'sanitize_callback' => 'absint',
				],
				'attachment_id' => [
					'required'          => true,
					'type'              => 'integer',
					'minimum'           => 1,
					'sanitize_callback' => 'absint',
				],
			],
		]
	);
}
add_action( 'rest_api_init', 'nightshade_register_thumbnail_route' );

/**
 * REST callback: set the post's featured image from an uploaded attachment.
 */
function nightshade_rest_set_thumbnail( WP_REST_Request $request ) {
	$post_id       = absint( $request['id'] );
	$attachment_id = absint( $request['attachment_id'] );

	$attachment = get_post( $attachment_id );
	if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
		return new WP_Error( 'nightshade_invalid_attachment', esc_html__( 'Attachment not found.', 'nightshade' ), [ 'status' => 404 ] );
	}

	$mime    = (string) get_post_mime_type( $attachment_id );
	$allowed = (array) apply_filters( 'nightshade_thumbnail_allowed_mimes', [ 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif' ] );
	if ( ! in_array( $mime, $allowed, true ) ) {
		return new WP_Error( 'nightshade_invalid_mime', esc_html__( 'Attachment is not a supported image format.', 'nightshade' ), [ 'status' => 415 ] );
	}

	if ( nightshade_rate_limit_too_many( 'thumbnail_set', NIGHTSHADE_THUMB_RATE_LIMIT, NIGHTSHADE_THUMB_RATE_WINDOW ) ) {
		return new WP_Error( 'nightshade_rate_limited', esc_html__( 'Too many captures. Please wait a moment and try again.', 'nightshade' ), [ 'status' => 429 ] );
	}

	set_post_thumbnail( $post_id, $attachment_id );
	$current = (int) get_post_thumbnail_id( $post_id );
	if ( $current !== $attachment_id ) {
		update_post_meta( $post_id, '_thumbnail_id', $attachment_id );
		$current = (int) get_post_thumbnail_id( $post_id );
	}
	if ( $current !== $attachment_id ) {
		return new WP_Error( 'nightshade_thumbnail_failed', esc_html__( 'Could not set the featured image.', 'nightshade' ), [ 'status' => 500 ] );
	}

	global $wpdb;
	$wpdb->update(
		$wpdb->posts,
		[
			'post_modified'     => current_time( 'mysql' ),
			'post_modified_gmt' => current_time( 'mysql', true ),
		],
		[ 'ID' => $post_id ],
		[ '%s', '%s' ],
		[ '%d' ]
	);
	clean_post_cache( $post_id );

	$preview_html = function_exists( '_wp_post_thumbnail_html' ) ? (string) _wp_post_thumbnail_html( $attachment_id, $post_id ) : '';

	return new WP_REST_Response(
		[
			'attachment_id' => $attachment_id,
			'thumbnail_url' => (string) wp_get_attachment_image_url( $attachment_id, 'thumbnail' ),
			'preview_html'  => $preview_html,
		]
	);
}
