<?php
/**
 * Theme setup: supports, menus, image sizes, text domain.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register theme supports, navigation locations, and image sizes.
 */
function nightshade_setup() {
	load_theme_textdomain( 'nightshade', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'customize-selective-refresh-widgets' );

	add_theme_support(
		'html5',
		[
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		]
	);

	add_theme_support(
		'custom-logo',
		[
			'height'      => 32,
			'width'       => 32,
			'flex-height' => true,
			'flex-width'  => true,
		]
	);

	add_theme_support( 'post-formats', [ 'video', 'gallery' ] );

	register_nav_menus(
		[
			'partner_chips'        => esc_html__( 'Partner Chips (top bar)', 'nightshade' ),
			'top_primary'          => esc_html__( 'Top Primary (index / live / docs / library)', 'nightshade' ),
			'sidebar_primary'      => esc_html__( 'Sidebar Navigation', 'nightshade' ),
			'sites_we_like'        => esc_html__( 'Sites We Like (sidebar)', 'nightshade' ),
			'footer_sticky_mobile' => esc_html__( 'Sticky Footer — Mobile', 'nightshade' ),
			'footer_sticky_desktop' => esc_html__( 'Sticky Footer — Desktop', 'nightshade' ),
		]
	);

	add_image_size( 'nightshade-card', 640, 360, true );      // 16:9 — video/mixed cards.
	add_image_size( 'nightshade-tile', 480, 720, true );      // 2:3  — gallery/portrait tiles.
	add_image_size( 'nightshade-feature', 1680, 720, true );  // 21:9 — post featured image.
	add_image_size( 'nightshade-strip', 184, 115, true );     // 16:10 — filmstrip thumbnail.
	add_image_size( 'nightshade-sheet', 320, 240, true );     // 4:3  — contact-sheet tile.
}

/**
 * Human readable labels for the theme's custom image sizes in the media UI.
 */
function nightshade_image_size_names( $sizes ) {
	return array_merge(
		$sizes,
		[
			'nightshade-card'    => esc_html__( 'Nightshade Card (16:9)', 'nightshade' ),
			'nightshade-tile'    => esc_html__( 'Nightshade Tile (2:3)', 'nightshade' ),
			'nightshade-feature' => esc_html__( 'Nightshade Feature (21:9)', 'nightshade' ),
			'nightshade-strip'   => esc_html__( 'Nightshade Strip (16:10)', 'nightshade' ),
			'nightshade-sheet'   => esc_html__( 'Nightshade Sheet (4:3)', 'nightshade' ),
		]
	);
}
add_filter( 'image_size_names_choose', 'nightshade_image_size_names' );

/**
 * Preselect a new post's format to match the Customizer site mode
 */
function nightshade_default_post_format( $format ) {
	if ( ! is_admin() ) {
		return $format;
	}

	$mode = nightshade_get_site_mode();
	if ( 'video' === $mode ) {
		return 'video';
	}
	if ( 'gallery' === $mode ) {
		return 'gallery';
	}
	return $format;
}
add_filter( 'option_default_post_format', 'nightshade_default_post_format' );
