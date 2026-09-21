<?php
/**
 * Sticky posts pinned to the top of the index
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores or retrieves the sticky state for the current request.
 */
function nightshade_sticky_state( $state = null ) {
	static $stored = null;

	if ( null !== $state ) {
		$stored = $state;
	}

	return $stored;
}

/**
 * Works out how many pages the sticky home listing has.
 */
function nightshade_sticky_page_count( array $state ) {
	return $state['found'] <= $state['first']
		? 1
		: 1 + (int) ceil( ( $state['found'] - $state['first'] ) / $state['per'] );
}

/**
 * Retrieves the newest published sticky posts.
 */
function nightshade_sticky_pinned( $limit, $objects = false ) {
	$sticky = get_option( 'sticky_posts' );

	if ( $limit < 1 || ! is_array( $sticky ) || ! $sticky ) {
		return [];
	}

	$args = [
		'post__in'            => $sticky,
		'posts_per_page'      => $limit,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	];

	if ( ! $objects ) {
		$args['fields']                 = 'ids';
		$args['update_post_meta_cache'] = false;
		$args['update_post_term_cache'] = false;
	}

	return get_posts( $args );
}

/**
 * Pins sticky posts and shifts the main query
 */
function nightshade_sticky_pin_query( $query ) {
	if ( $query->is_main_query() ) {
		nightshade_sticky_state( [] );
	}

	if ( is_admin() || ! $query->is_main_query() || ! $query->is_home() || $query->is_feed() ) {
		return;
	}

	if ( $query->get( 'nopaging' ) ) {
		return;
	}

	if ( 'mix' === nightshade_get_site_mode() ) {
		return;
	}

	$per = (int) $query->get( 'posts_per_page' );

	if ( 0 === $per ) {
		$per = (int) get_option( 'posts_per_page' );
	}

	if ( $per < 2 ) {
		return;
	}

	$paged   = max( 1, (int) $query->get( 'paged' ) );
	$posts   = nightshade_sticky_pinned( $per - 1, 1 === $paged );
	/**
	 * Turns each pinned post, as an object or an ID, into an integer ID.
	 */
	$pinned  = array_map(
		static function ( $post ) {
			return $post instanceof WP_Post ? (int) $post->ID : absint( $post );
		},
		(array) $posts
	);

	if ( ! $pinned ) {
		return;
	}

	$first   = $per - count( $pinned );
	$exclude = array_filter( array_map( 'absint', (array) $query->get( 'post__not_in' ) ) );

	$query->set( 'ignore_sticky_posts', true );
	$query->set( 'post__not_in', array_merge( $exclude, $pinned ) );
	$query->set( 'posts_per_page', 1 === $paged ? $first : $per );

	if ( $paged > 1 ) {
		$query->set( 'offset', $first + $per * ( $paged - 2 ) );
	}

	nightshade_sticky_state(
		[
			'pinned' => $pinned,
			'posts'  => 1 === $paged ? (array) $posts : [],
			'per'    => $per,
			'first'  => $first,
			'paged'  => $paged,
			'found'  => 0,
		]
	);
}
add_action( 'pre_get_posts', 'nightshade_sticky_pin_query' );

/**
 * Adjusts the found post count so the page count is right.
 */
function nightshade_sticky_found_posts( $found, $query ) {
	$state = nightshade_sticky_state();

	if ( ! $state || ! $query->is_main_query() ) {
		return $found;
	}

	$found          = (int) $found;
	$state['found'] = $found;

	nightshade_sticky_state( $state );

	$pages = nightshade_sticky_page_count( $state );

	return $pages * max( 1, (int) $query->get( 'posts_per_page' ) );
}
add_filter( 'found_posts', 'nightshade_sticky_found_posts', 10, 2 );

/**
 * Adds the pinned posts to the top of page one and fixes found_posts.
 */
function nightshade_sticky_the_posts( $posts, $query ) {
	$state = nightshade_sticky_state();

	if ( ! $state || ! $query->is_main_query() ) {
		return $posts;
	}

	$query->found_posts   = $state['found'] + count( $state['pinned'] );
	$query->max_num_pages = nightshade_sticky_page_count( $state );

	if ( 1 !== $state['paged'] ) {
		return $posts;
	}

	return array_merge( (array) $state['posts'], (array) $posts );
}
add_filter( 'the_posts', 'nightshade_sticky_the_posts', 10, 2 );
