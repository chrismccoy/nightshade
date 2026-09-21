<?php
/**
 * Nightshade theme functions and definitions.
 */

defined( 'ABSPATH' ) || exit;

define( 'NIGHTSHADE_DIR', get_template_directory() );
define( 'NIGHTSHADE_URI', get_template_directory_uri() );

if ( ! isset( $content_width ) ) {
	$content_width = 720;
}

require NIGHTSHADE_DIR . '/inc/template-functions.php';
require NIGHTSHADE_DIR . '/inc/template-tags.php';
require NIGHTSHADE_DIR . '/inc/comments.php';
require NIGHTSHADE_DIR . '/inc/pagination.php';
require NIGHTSHADE_DIR . '/inc/setup.php';
require NIGHTSHADE_DIR . '/inc/enqueue.php';
require NIGHTSHADE_DIR . '/inc/cleanup.php';
require NIGHTSHADE_DIR . '/inc/options.php';
require NIGHTSHADE_DIR . '/inc/widgets.php';
require NIGHTSHADE_DIR . '/inc/class-nightshade-walker-nav.php';
require NIGHTSHADE_DIR . '/inc/nav-menu-icons.php';
require NIGHTSHADE_DIR . '/inc/nav-menu-cache.php';
require NIGHTSHADE_DIR . '/inc/term-meta.php';
require NIGHTSHADE_DIR . '/inc/post-meta.php';
require NIGHTSHADE_DIR . '/inc/sponsors.php';
require NIGHTSHADE_DIR . '/inc/default-thumbnail.php';
require NIGHTSHADE_DIR . '/inc/rate-limiter.php';
require NIGHTSHADE_DIR . '/inc/gallery-download.php';
require NIGHTSHADE_DIR . '/inc/thumbnail-picker.php';
require NIGHTSHADE_DIR . '/inc/schema.php';
require NIGHTSHADE_DIR . '/inc/seo.php';
require NIGHTSHADE_DIR . '/inc/likes.php';
require NIGHTSHADE_DIR . '/inc/rest.php';
require NIGHTSHADE_DIR . '/inc/video.php';
require NIGHTSHADE_DIR . '/inc/sticky-posts.php';
require NIGHTSHADE_DIR . '/inc/mix-pagination.php';

add_action( 'after_setup_theme', 'nightshade_setup' );
add_action( 'widgets_init', 'nightshade_widgets_init' );
add_action( 'wp_enqueue_scripts', 'nightshade_scripts' );
