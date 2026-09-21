<?php
/**
 * Front-end cleanup: disable the block editor and strip the wp_head/wp_footer
 * output this classic theme does not use.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'use_block_editor_for_post', '__return_false' );
add_filter( 'use_block_editor_for_post_type', '__return_false' );
add_filter( 'use_widgets_block_editor', '__return_false' );
add_filter( 'gutenberg_use_widgets_block_editor', '__return_false' );

/**
 * Dequeue block-library and global-styles CSS the classic theme never uses.
 */
function nightshade_dequeue_block_styles() {
	foreach ( [ 'wp-block-library', 'wp-block-library-theme', 'wc-blocks-style', 'global-styles', 'classic-theme-styles' ] as $handle ) {
		wp_dequeue_style( $handle );
		wp_deregister_style( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'nightshade_dequeue_block_styles', 100 );

remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles' );

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

/**
 * Remove the emoji TinyMCE plugin.
 */
function nightshade_disable_emoji_tinymce( $plugins ) {
	return is_array( $plugins ) ? array_diff( $plugins, [ 'wpemoji' ] ) : [];
}
add_filter( 'tiny_mce_plugins', 'nightshade_disable_emoji_tinymce' );

/**
 * Drop the s.w.org emoji DNS-prefetch hint.
 */
function nightshade_remove_emoji_dns_prefetch( $urls, $relation_type ) {
	if ( 'dns-prefetch' === $relation_type ) {
		$emoji_svg = apply_filters( 'emoji_svg_url', 'https://s.w.org/images/core/emoji/' );
		$urls      = array_filter(
			$urls,
			static function ( $url ) use ( $emoji_svg ) {
				return false === strpos( (string) $url, (string) $emoji_svg );
			}
		);
	}

	return $urls;
}
add_filter( 'wp_resource_hints', 'nightshade_remove_emoji_dns_prefetch', 10, 2 );

remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

add_filter( 'wp_speculation_rules_configuration', '__return_null' );
remove_action( 'wp_footer', 'wp_print_speculation_rules' );

add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
