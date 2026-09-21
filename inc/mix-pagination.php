<?php
/**
 * Row aware pagination for the mix site mode
 */

defined( 'ABSPATH' ) || exit;

define( 'NIGHTSHADE_MIX_VIDEO_ROW', 4 );
define( 'NIGHTSHADE_MIX_OTHER_ROW', 6 );
define( 'NIGHTSHADE_MIX_UNCACHED_LIMIT', 500 );
define( 'NIGHTSHADE_MIX_LOCK_TTL', 60 );

/**
 * Stores or retrieves the mix pagination for the current request.
 */
function nightshade_mix_state( $state = null ) {
	static $stored = null;

	if ( null !== $state ) {
		$stored = $state;
	}

	return $stored;
}

/**
 * Splits an ordered list of post IDs into pages of whole rows.
 */
function nightshade_mix_plan( array $ids, array $video_ids, $per, array $pinned = [] ) {
	$per      = max( 1, (int) $per );
	$is_video = array_fill_keys( array_map( 'intval', $video_ids ), true );
	$position = array_flip( array_map( 'intval', $ids ) );
	$waiting  = array_intersect_key( array_fill_keys( array_map( 'intval', $pinned ), true ), $position );
	$buckets  = [
		'video' => [],
		'other' => [],
	];
	$units    = [
		'video' => NIGHTSHADE_MIX_VIDEO_ROW,
		'other' => NIGHTSHADE_MIX_OTHER_ROW,
	];
	$pages    = [];
	$page     = [];

	/**
	 * Closes the open page: sorts it into query order, adds it to the pages,
	 * and starts a new one.
	 */
	$close_page = static function () use ( &$pages, &$page, $position ) {
		/**
		 * Compares two post IDs by their position in the original query.
		 */
		usort(
			$page,
			static function ( $a, $b ) use ( $position ) {
				return $position[ $a ] <=> $position[ $b ];
			}
		);
		$pages[] = $page;
		$page    = [];
	};

	// Finished rows waiting for a row of the other type to pair with.
	$rows = [
		'video' => [],
		'other' => [],
	];

	/**
	 * Adds a row to the open page and closes the page when it is full.
	 */
	$place = static function ( array $row ) use ( &$page, &$pages, &$waiting, $per, $close_page ) {
		foreach ( $row as $placed ) {
			$page[] = $placed;
			unset( $waiting[ $placed ] );
		}

		if ( count( $page ) >= $per && ( $pages || ! $waiting ) ) {
			$close_page();
		}
	};

	foreach ( $ids as $id ) {
		$id   = (int) $id;
		$type = isset( $is_video[ $id ] ) ? 'video' : 'other';

		$buckets[ $type ][] = $id;

		if ( count( $buckets[ $type ] ) < $units[ $type ] ) {
			continue;
		}

		$rows[ $type ][]  = $buckets[ $type ];
		$buckets[ $type ] = [];

		// Pair rows so each placement mixes one video row with one other row.
		while ( $rows['video'] && $rows['other'] ) {
			$place( array_merge( array_shift( $rows['video'] ), array_shift( $rows['other'] ) ) );
		}
	}

	$left = array_merge( $rows['video'], $rows['other'] );

	/**
	 * Picks the leftover rows that hold a pinned post still waiting.
	 */
	$first = array_filter(
		$left,
		static function ( array $row ) use ( $waiting ) {
			return (bool) array_intersect_key( array_flip( $row ), $waiting );
		}
	);

	// Pinned posts go first, so page one can close once they are all placed.
	foreach ( $first as $row ) {
		$place( $row );
	}

	// A pinned post in a row that never filled is placed with its unfinished row.
	foreach ( [ 'video', 'other' ] as $type ) {
		if ( $waiting && array_intersect_key( array_flip( $buckets[ $type ] ), $waiting ) ) {
			$place( $buckets[ $type ] );
			$buckets[ $type ] = [];
		}
	}

	foreach ( array_diff_key( $left, $first ) as $row ) {
		$place( $row );
	}

	$rest = array_merge( $page, $buckets['video'], $buckets['other'] );

	if ( $rest ) {
		/*
		 * With no open page, add the leftovers into the last page instead of
		 * ending on a short page of incomplete rows.
		 */
		if ( ! $page && $pages ) {
			$page = array_merge( array_pop( $pages ), $rest );
		} else {
			$page = $rest;
		}
		$close_page();
	}

	return $pages;
}

/**
 * Checks whether mix pagination should take over a query.
 */
function nightshade_mix_applies( $query ) {
	if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
		return false;
	}

	if ( $query->is_feed() || $query->is_singular() || $query->get( 'nopaging' ) ) {
		return false;
	}

	if ( ! ( $query->is_home() || $query->is_archive() || $query->is_search() ) ) {
		return false;
	}

	return 'mix' === nightshade_get_site_mode();
}

/**
 * Returns the current version of every mix state.
 */
function nightshade_mix_version() {
	return (string) get_option( 'nightshade_mix_version', '0' );
}

/**
 * Marks every stored mix state as stale.
 */
function nightshade_mix_bump_version( $object_id = 0, $post = null ) {
	if ( is_object( $post ) && isset( $post->post_type ) && 'revision' === $post->post_type ) {
		return;
	}

	update_option( 'nightshade_mix_version', uniqid( '', true ), true );
}
add_action( 'clean_post_cache', 'nightshade_mix_bump_version', 10, 2 );
add_action( 'set_object_terms', 'nightshade_mix_bump_version', 10, 0 );
add_action( 'deleted_term_relationships', 'nightshade_mix_bump_version', 10, 0 );
add_action( 'clean_term_cache', 'nightshade_mix_bump_version', 10, 0 );

/**
 * Loads the mix page for a query from cache, or builds it.
 */
function nightshade_mix_pages( WP_Query $query, $per ) {
	/**
	 * Drops empty query vars, so equivalent queries share one cache key.
	 */
	$vars = array_filter(
		$query->query_vars,
		static function ( $value ) {
			return ! in_array( $value, [ '', null, false, 0, [] ], true );
		}
	);

	// The plan covers every page, so the paging vars must not limit or split the key.
	foreach ( [ 'paged', 'page', 'offset', 'posts_per_page', 'posts_per_archive_page', 'fields', 'nopaging', 'no_found_rows', 'post__not_in' ] as $key ) {
		unset( $vars[ $key ] );
	}

	$exclude = array_filter( array_map( 'absint', (array) $query->get( 'post__not_in' ) ) );
	$pinned  = [];

	// Leave room for at least one regular post on the first page.
	if ( $query->is_home() && $per >= 2 ) {
		$pinned = array_values( array_diff( array_map( 'intval', nightshade_sticky_pinned( $per - 1 ) ), $exclude ) );
	}

	// The key names the query alone, so a content change overwrites
	$key = 'nightshade_mix_' . md5(
		wp_json_encode( [ $vars, $exclude, $per, $pinned, NIGHTSHADE_MIX_VIDEO_ROW, NIGHTSHADE_MIX_OTHER_ROW ] )
	);

	$version = nightshade_mix_version();

	// Visitors control the URL, so only canonical archive requests get a transient.
	$store = nightshade_mix_cacheable( $query );

	$cached = $store ? get_transient( $key ) : wp_cache_get( $key, 'nightshade_mix' );
	if ( is_array( $cached ) && isset( $cached['pages'], $cached['total'], $cached['version'] ) ) {
		$plan = [
			'pages' => $cached['pages'],
			'total' => $cached['total'],
		];

		if ( $version === $cached['version'] ) {
			return $plan;
		}

		if ( $store ) {
			nightshade_mix_rebuild_later( $key, $vars, $exclude, $per, $pinned );

			return $plan;
		}
	}

	$plan = nightshade_mix_build( $vars, $exclude, $per, $pinned, ! $store );
	nightshade_mix_save( $key, $plan, $version, $store );

	return $plan;
}

/**
 * Checks whether a request may store in a transient.
 */
function nightshade_mix_cacheable( WP_Query $query ) {
	if ( $query->is_search() ) {
		return false;
	}

	$number = '/^[1-9][0-9]{0,19}$/';
	$slug   = '/^[a-z0-9_%-]{1,200}(\/[a-z0-9_%-]{1,200}){0,10}$/';
	$vars   = [
		'paged'         => $number,
		'page'          => $number,
		'cat'           => '/^-?[1-9][0-9]{0,19}$/',
		'tag_id'        => $number,
		'author'        => $number,
		'year'          => '/^[0-9]{4}$/',
		'monthnum'      => '/^(0?[1-9]|1[0-2])$/',
		'day'           => '/^(0?[1-9]|[12][0-9]|3[01])$/',
		'w'             => '/^[0-9]{1,2}$/',
		'm'             => '/^[0-9]{4,14}$/',
		'category_name' => $slug,
		'tag'           => $slug,
		'author_name'   => $slug,
		'post_type'     => $slug,
		'post_format'   => $slug,
		'taxonomy'      => $slug,
		'term'          => $slug,
	];

	foreach ( get_taxonomies( [ 'public' => true ], 'objects' ) as $taxonomy ) {
		if ( is_string( $taxonomy->query_var ) && '' !== $taxonomy->query_var ) {
			$vars[ $taxonomy->query_var ] = $slug;
		}
	}

	/**
	 * Filters the request vars that may appear in a cached mix archive.
	 */
	$vars = apply_filters( 'nightshade_mix_cacheable_vars', $vars, $query );

	foreach ( (array) $query->query as $name => $value ) {
		if ( '' === $value || null === $value ) {
			continue;
		}

		if ( ! isset( $vars[ $name ] ) || ! is_scalar( $value ) || ! preg_match( $vars[ $name ], (string) $value ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Stores a fresh build with its version.
 */
function nightshade_mix_save( $key, array $plan, $version, $store ) {
	$entry = $plan + [ 'version' => $version ];

	if ( ! $store ) {
		wp_cache_set( $key, $entry, 'nightshade_mix', HOUR_IN_SECONDS );
	} elseif ( $plan['total'] > 0 ) {
		set_transient( $key, $entry, DAY_IN_SECONDS );
	}
}

/**
 * Arranges for a stale state to be rebuilt at the end of the request.
 */
function nightshade_mix_rebuild_later( $key, array $vars, array $exclude, $per, array $pinned ) {
	$lock = 'nightshade_mix_lock_' . substr( $key, strlen( 'nightshade_mix_' ) );

	if ( ! nightshade_mix_lock( $lock ) ) {
		return;
	}

	/**
	 * Rebuilds after the page is out, then releases the lock.
	 */
	add_action(
		'shutdown',
		static function () use ( $key, $vars, $exclude, $per, $pinned, $lock ) {
			try {
				nightshade_mix_rebuild( $key, $vars, $exclude, $per, $pinned );
			} finally {
				nightshade_mix_unlock( $lock );
			}
		},
		999
	);
}

/**
 * Takes a rebuild lock, so only one request rebuilds a given state.
 */
function nightshade_mix_lock( $name ) {
	global $wpdb;

	$now = time();

	if ( $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO `$wpdb->options` ( `option_name`, `option_value`, `autoload` ) VALUES ( %s, %s, 'no' )", $name, $now ) ) ) {
		return true;
	}

	$since = $wpdb->get_var( $wpdb->prepare( "SELECT `option_value` FROM `$wpdb->options` WHERE `option_name` = %s", $name ) );

	if ( null === $since || (int) $since > $now - NIGHTSHADE_MIX_LOCK_TTL ) {
		return false;
	}

	return (bool) $wpdb->query( $wpdb->prepare( "UPDATE `$wpdb->options` SET `option_value` = %s WHERE `option_name` = %s AND `option_value` = %s", $now, $name, $since ) );
}

/**
 * Releases a rebuild lock taken with nightshade_mix_lock().
 */
function nightshade_mix_unlock( $name ) {
	global $wpdb;

	$wpdb->delete( $wpdb->options, [ 'option_name' => $name ] );
}

/**
 * Rebuilds a stale mix and stores it.
 */
function nightshade_mix_rebuild( $key, array $vars, array $exclude, $per, array $pinned ) {
	ignore_user_abort( true );

	if ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	} elseif ( function_exists( 'litespeed_finish_request' ) ) {
		litespeed_finish_request();
	}

	$version = nightshade_mix_version();
	$cached  = get_transient( $key );

	if ( is_array( $cached ) && ( $cached['version'] ?? null ) === $version ) {
		return;
	}

	nightshade_mix_save( $key, nightshade_mix_build( $vars, $exclude, $per, $pinned, false ), $version, true );
}

/**
 * Builds the mix page from the database.
 * }
 */
function nightshade_mix_build( array $vars, array $exclude, $per, array $pinned, $capped ) {
	$base = array_merge(
		$vars,
		[
			'fields'                 => 'ids',
			'nopaging'               => true,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'post__not_in'           => array_merge( $exclude, $pinned ),
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'suppress_filters'       => false,
		]
	);

	if ( $capped ) {
		$base['nopaging']       = false;
		$base['posts_per_page'] = NIGHTSHADE_MIX_UNCACHED_LIMIT;
	}

	$ids = array_map( 'intval', ( new WP_Query( $base ) )->posts );

	if ( $pinned ) {
		$ids = array_merge( $pinned, $ids );
	}

	$video_ids = [];
	if ( $ids ) {
		$video = [
			'taxonomy' => 'post_format',
			'field'    => 'slug',
			'terms'    => [ 'post-format-video' ],
		];

		$tax = [ 'relation' => 'AND', $video ];
		if ( ! empty( $base['tax_query'] ) && is_array( $base['tax_query'] ) ) {
			$tax[] = $base['tax_query'];
		}

		$video_ids = ( new WP_Query( array_merge( $base, [ 'tax_query' => $tax ] ) ) )->posts;

		if ( $pinned ) {
			$video_ids = array_merge(
				$video_ids,
				get_posts(
					[
						'post_type'              => 'any',
						'post_status'            => 'any',
						'post__in'               => $pinned,
						'fields'                 => 'ids',
						'nopaging'               => true,
						'no_found_rows'          => true,
						'ignore_sticky_posts'    => true,
						'update_post_meta_cache' => false,
						'update_post_term_cache' => false,
						'tax_query'              => [ $video ],
					]
				)
			);
		}

		$video_ids = array_keys( array_intersect_key( array_flip( array_map( 'intval', $video_ids ) ), array_flip( $ids ) ) );
	}

	return [
		'pages' => nightshade_mix_plan( $ids, $video_ids, $per, $pinned ),
		'total' => count( $ids ),
	];
}

/**
 * Limits the main query to the posts of the current mix page.
 */
function nightshade_mix_query( $query ) {
	if ( $query instanceof WP_Query && $query->is_main_query() ) {
		nightshade_mix_state( [] );
	}

	if ( ! nightshade_mix_applies( $query ) ) {
		return;
	}

	$per = (int) $query->get( 'posts_per_page' );
	if ( 0 === $per ) {
		$per = (int) get_option( 'posts_per_page' );
	}
	if ( $per < 1 ) {
		return;
	}

	$plan  = nightshade_mix_pages( $query, $per );
	$paged = max( 1, (int) $query->get( 'paged' ) );
	$ids   = $plan['pages'][ $paged - 1 ] ?? [];
	$start = 0;

	// Pages differ in size, so count the posts on the earlier pages one by one.
	for ( $i = 0; $i < $paged - 1 && isset( $plan['pages'][ $i ] ); $i++ ) {
		$start += count( $plan['pages'][ $i ] );
	}

	$query->set( 'post__in', $ids ? $ids : [ 0 ] );
	$query->set( 'orderby', 'post__in' );
	$query->set( 'posts_per_page', max( 1, count( $ids ) ) );
	$query->set( 'offset', 0 );
	$query->set( 'ignore_sticky_posts', true );

	nightshade_mix_state(
		[
			'pages' => count( $plan['pages'] ),
			'total' => $plan['total'],
			'start' => $start + 1,
			'end'   => $start + count( $ids ),
		]
	);
}
add_action( 'pre_get_posts', 'nightshade_mix_query', 20 );

/**
 * Puts the mix totals on the main query.
 */
function nightshade_mix_the_posts( $posts, $query ) {
	$state = nightshade_mix_state();

	if ( ! $state || ! $query->is_main_query() ) {
		return $posts;
	}

	$query->found_posts   = $state['total'];
	$query->max_num_pages = $state['pages'];

	return $posts;
}
add_filter( 'the_posts', 'nightshade_mix_the_posts', 10, 2 );

/**
 * Returns the positions of the first and last post on the current mix page.
 */
function nightshade_mix_range( $query ) {
	$state = nightshade_mix_state();

	if ( ! $state || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
		return null;
	}

	if ( $state['end'] < $state['start'] ) {
		return null;
	}

	return [
		'start' => $state['start'],
		'end'   => $state['end'],
	];
}

