<?php
/**
 * Site wide default thumbnail.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The configured default thumbnail attachment ID, validated.
 */
function nightshade_default_thumbnail_id() {
	$id = (int) nightshade_opt( 'nightshade_default_thumbnail', 0 );
	if ( $id > 0 && wp_attachment_is_image( $id ) ) {
		return $id;
	}
	return 0;
}

/**
 * Whether the default thumbnail should be used in for a given post.
 */
function nightshade_should_default_thumbnail( $post_id ) {
	if ( is_admin() || is_feed() ) {
		return false;
	}
	if ( 'post' !== get_post_type( $post_id ) ) {
		return false;
	}
	return nightshade_default_thumbnail_id() > 0;
}

/**
 * Make has_post_thumbnail() true for a post that will use the default.
 */
function nightshade_filter_has_post_thumbnail( $has_thumbnail, $post, $thumbnail_id ) {
	if ( $has_thumbnail ) {
		return $has_thumbnail;
	}
	$post_id = $post ? ( $post instanceof WP_Post ? $post->ID : (int) $post ) : (int) get_the_ID();
	if ( $post_id <= 0 ) {
		return $has_thumbnail;
	}
	return nightshade_should_default_thumbnail( $post_id ) ? true : $has_thumbnail;
}
add_filter( 'has_post_thumbnail', 'nightshade_filter_has_post_thumbnail', 10, 3 );

/**
 * Supply the default image markup when a post has no real thumbnail.
 */
function nightshade_filter_post_thumbnail_html( $html, $post_id, $post_thumbnail_id, $size, $attr ) {
	if ( '' !== $html ) {
		return $html;
	}
	if ( ! nightshade_should_default_thumbnail( $post_id ) ) {
		return $html;
	}
	return wp_get_attachment_image( nightshade_default_thumbnail_id(), $size, false, $attr );
}
add_filter( 'post_thumbnail_html', 'nightshade_filter_post_thumbnail_html', 10, 5 );
