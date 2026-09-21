<?php
/**
 * Rendered navigation caching.
 */

defined( 'ABSPATH' ) || exit;

/**
 * A counter bumped whenever menus, their items, or their locations change.
 */
function nightshade_nav_menu_generation() {
	return (string) (int) get_option( 'nightshade_nav_menu_gen', 1 );
}

/**
 * Invalidate every cached menu.
 */
function nightshade_bump_nav_menu_generation() {
	update_option( 'nightshade_nav_menu_gen', (int) get_option( 'nightshade_nav_menu_gen', 1 ) + 1, true );
}
add_action( 'wp_update_nav_menu', 'nightshade_bump_nav_menu_generation' );
add_action( 'wp_update_nav_menu_item', 'nightshade_bump_nav_menu_generation' );
add_action( 'wp_delete_nav_menu', 'nightshade_bump_nav_menu_generation' );
add_action( 'after_switch_theme', 'nightshade_bump_nav_menu_generation' );
add_action( 'customize_save_after', 'nightshade_bump_nav_menu_generation' );
add_action( 'update_option_theme_mods_' . get_stylesheet(), 'nightshade_bump_nav_menu_generation' );

/**
 * The cache key for a menu render, or '' when this render must not be cached.
 */
function nightshade_nav_menu_cache_key( $args ) {
	if ( ! wp_using_ext_object_cache() || is_admin() || is_user_logged_in() ) {
		return '';
	}
	if ( is_customize_preview() ) {
		return '';
	}

	$args = (object) $args;

	if ( empty( $args->theme_location ) || empty( $args->nightshade_style ) ) {
		return '';
	}

	$queried = get_queried_object();
	$context = 'none';

	if ( $queried instanceof WP_Post ) {
		$context = 'post:' . $queried->ID;
	} elseif ( $queried instanceof WP_Term ) {
		$context = 'term:' . $queried->term_id;
	} elseif ( $queried instanceof WP_Post_Type ) {
		$context = 'type:' . $queried->name;
	} elseif ( $queried instanceof WP_User ) {
		$context = 'user:' . $queried->ID;
	}

	$signature = implode(
		'|',
		[
			(string) $args->theme_location,
			(string) $args->nightshade_style,
			nightshade_nav_menu_generation(),
			$context,
			is_front_page() ? '1' : '0',
			is_home() ? '1' : '0',
			(string) get_locale(),
		]
	);

	return 'nav_' . md5( $signature );
}

/**
 * Serve a cached render when one is warm.
 */
function nightshade_nav_menu_from_cache( $output, $args ) {
	if ( null !== $output ) {
		return $output;
	}

	$key = nightshade_nav_menu_cache_key( $args );
	if ( '' === $key ) {
		return $output;
	}

	$cached = wp_cache_get( $key, 'nightshade_nav' );

	return is_string( $cached ) ? $cached : $output;
}
add_filter( 'pre_wp_nav_menu', 'nightshade_nav_menu_from_cache', 10, 2 );

/**
 * Store a fresh render.
 */
function nightshade_nav_menu_to_cache( $output, $args ) {
	$key = nightshade_nav_menu_cache_key( $args );

	if ( '' !== $key && is_string( $output ) && '' !== $output ) {
		wp_cache_set( $key, $output, 'nightshade_nav', HOUR_IN_SECONDS );
	}

	return $output;
}
add_filter( 'wp_nav_menu', 'nightshade_nav_menu_to_cache', 10, 2 );
