<?php
/**
 * Template helper functions.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Largest related-post set kept in the shared per-post cache.
 */
define( 'NIGHTSHADE_RELATED_CACHE_MAX', 6 );

define( 'NIGHTSHADE_VIEW_SHARD_MAX', 32 );

/**
 * Resolve the active site mode.
 */
function nightshade_get_site_mode() {
	$mode = nightshade_opt( 'nightshade_site_mode', 'video' );

	return in_array( $mode, [ 'gallery', 'video', 'mix' ], true ) ? $mode : 'video';
}

/**
 * Resolve the gallery layout for a post.
 */
function nightshade_get_gallery_layout( $post_id = null ) {
	$post_id  = $post_id ? (int) $post_id : get_the_ID();
	$override = get_post_meta( $post_id, '_nightshade_gallery_layout', true );

	if ( in_array( $override, [ 'grid', 'slider' ], true ) ) {
		return $override;
	}

	$default = nightshade_opt( 'nightshade_gallery_layout', 'grid' );

	return in_array( $default, [ 'grid', 'slider' ], true ) ? $default : 'grid';
}

/**
 * Resolve the active colour scheme slug.
 */
function nightshade_get_color_scheme() {
	$scheme = nightshade_opt( 'nightshade_color_scheme', 'blue' );

	return in_array( $scheme, [ 'blue', 'pink', 'lemon', 'purple', 'green', 'vapor' ], true ) ? $scheme : 'blue';
}

/**
 * Estimated reading time for a post, in whole minutes.
 */
function nightshade_get_reading_time( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( $post_id <= 0 ) {
		return 1;
	}

	$key     = 'nightshade_reading_time_' . $post_id;
	$minutes = get_transient( $key );

	if ( false === $minutes ) {
		$words   = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) );
		$minutes = max( 1, (int) ceil( $words / 225 ) );
		set_transient( $key, $minutes, WEEK_IN_SECONDS );
	}

	return (int) $minutes;
}

/**
 * Post IDs sharing tags or a category with the given post.
 */
function nightshade_query_related_ids( $post_id, $count ) {
	$tags = wp_get_post_tags( $post_id, [ 'fields' => 'ids' ] );
	$cats = wp_get_post_categories( $post_id, [ 'fields' => 'ids' ] );

	$tax_query = [ 'relation' => 'OR' ];
	if ( $tags ) {
		$tax_query[] = [ 'taxonomy' => 'post_tag', 'field' => 'term_id', 'terms' => $tags ];
	}
	if ( $cats ) {
		$tax_query[] = [ 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => $cats ];
	}

	if ( count( $tax_query ) < 2 ) {
		return [];
	}

	$query = new WP_Query(
		[
			'post_type'              => 'post',
			'posts_per_page'         => (int) $count,
			'post__not_in'           => [ $post_id ],
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => $tax_query,
			'fields'                 => 'ids',
		]
	);

	return array_map( 'intval', $query->posts );
}

/**
 * Load posts, their meta, and optionally their terms into the cache in a couple
 * of queries.
 */
function nightshade_prime_posts( $ids, $terms = true, $meta = true ) {
	$ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
	if ( empty( $ids ) ) {
		return [];
	}

	if ( function_exists( '_prime_post_caches' ) ) {
		_prime_post_caches( $ids, $terms, $meta );

		return $ids;
	}

	new WP_Query(
		[
			'post__in'               => $ids,
			'post_type'              => 'any',
			'post_status'            => 'any',
			'posts_per_page'         => count( $ids ),
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache'  => (bool) $terms,
			'update_post_meta_cache' => (bool) $meta,
		]
	);

	return $ids;
}

/**
 * Load the author of every given post in one query.
 */
function nightshade_prime_post_authors( $posts ) {
	if ( empty( $posts ) || ! function_exists( 'cache_users' ) ) {
		return;
	}

	$authors = [];
	foreach ( (array) $posts as $post ) {
		$post = is_object( $post ) ? $post : get_post( $post );
		if ( $post instanceof WP_Post && $post->post_author ) {
			$authors[] = (int) $post->post_author;
		}
	}

	$authors = array_values( array_unique( array_filter( $authors ) ) );
	if ( ! empty( $authors ) ) {
		cache_users( $authors );
	}
}

/**
 * Turn a list of post IDs into post objects, priming their meta, terms, and
 * authors instead of letting each template tag fetch them one at a time.
 */
function nightshade_hydrate_posts( $ids ) {
	$ids = nightshade_prime_posts( $ids, true, true );
	if ( empty( $ids ) ) {
		return [];
	}

	$posts = array_values( array_filter( array_map( 'get_post', $ids ) ) );

	nightshade_prime_post_authors( $posts );

	return $posts;
}

/**
 * Related posts sharing tags or category with the given post.
 */
function nightshade_get_related_posts( $post_id = null, $count = 4 ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	$count   = max( 1, (int) $count );

	if ( $post_id <= 0 ) {
		return [];
	}

	if ( $count > NIGHTSHADE_RELATED_CACHE_MAX ) {
		return nightshade_hydrate_posts( nightshade_query_related_ids( $post_id, $count ) );
	}

	$key = 'nightshade_related_' . $post_id;
	$ids = get_transient( $key );

	if ( false === $ids ) {
		$ids = nightshade_query_related_ids( $post_id, NIGHTSHADE_RELATED_CACHE_MAX );
		set_transient( $key, $ids, HOUR_IN_SECONDS );
	}

	return nightshade_hydrate_posts( array_slice( (array) $ids, 0, $count ) );
}

/**
 * Whether a post was updated after publication.
 */
function nightshade_is_recently_updated( $post_id = null ) {
	$post_id   = $post_id ? (int) $post_id : get_the_ID();
	$published = (int) get_post_time( 'U', true, $post_id );
	$modified  = (int) get_post_modified_time( 'U', true, $post_id );

	return ( $modified - $published ) > DAY_IN_SECONDS;
}

/**
 * Whether archive term descriptions (category / tag) should be enabled
 */
function nightshade_term_description_enabled() {
	return (bool) nightshade_opt( 'nightshade_show_term_descriptions', 0 );
}

/**
 * Read a sponsor post into a render array.
 */
function nightshade_get_sponsor( $id ) {
	static $resolved = [];

	$id = (int) $id;
	if ( $id <= 0 ) {
		return null;
	}

	if ( array_key_exists( $id, $resolved ) ) {
		return $resolved[ $id ];
	}

	$post = get_post( $id );
	if ( ! $post || 'nightshade_sponsor' !== $post->post_type || 'publish' !== $post->post_status ) {
		$resolved[ $id ] = null;

		return null;
	}

	$resolved[ $id ] = [
		'headline' => (string) get_the_title( $post ),
		'badge'    => (string) get_post_meta( $id, '_nightshade_sponsor_badge', true ),
		'pill'     => (string) get_post_meta( $id, '_nightshade_sponsor_pill', true ),
		'label'    => (string) get_post_meta( $id, '_nightshade_sponsor_label', true ),
		'detail'   => (string) get_post_meta( $id, '_nightshade_sponsor_detail', true ),
		'cta'      => (string) get_post_meta( $id, '_nightshade_sponsor_cta', true ),
		'url'      => (string) get_post_meta( $id, '_nightshade_sponsor_url', true ),
	];

	return $resolved[ $id ];
}

/**
 * Resolve which sponsor (if any) a given slot should render.
 */
function nightshade_resolve_sponsor_id( $slot, $post_id = null ) {
	$disable = (bool) nightshade_opt( 'nightshade_sponsor_disable_fallback', 0 );

	if ( 'index' === $slot ) {
		return $disable ? 0 : (int) nightshade_opt( 'nightshade_sponsor_index_default', 0 );
	}

	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	$choice  = (string) get_post_meta( $post_id, '_nightshade_sponsor', true );

	if ( 'none' === $choice ) {
		return 0;
	}
	if ( ctype_digit( $choice ) && (int) $choice > 0 ) {
		return (int) $choice;
	}

	return $disable ? 0 : (int) nightshade_opt( 'nightshade_sponsor_single_default', 0 );
}

/**
 * Like count for a post.
 */
function nightshade_get_like_count( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();

	return max( 0, (int) get_post_meta( $post_id, '_nightshade_likes', true ) );
}

/**
 * Add to a post's counter meta in one statement, so concurrent requests cannot
 * lose an increment the way a read-modify-write does.
 */
function nightshade_increment_post_counter( $post_id, $meta_key, $delta = 1 ) {
	global $wpdb;

	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return;
	}

	$sql = $wpdb->prepare(
		"UPDATE {$wpdb->postmeta} SET meta_value = GREATEST( 0, CAST( meta_value AS SIGNED ) + %d ) WHERE post_id = %d AND meta_key = %s",
		(int) $delta,
		$post_id,
		$meta_key
	);

	if ( ! $wpdb->query( $sql ) && ! metadata_exists( 'post', $post_id, $meta_key ) ) {
		add_post_meta( $post_id, $meta_key, 0, true );
		$wpdb->query( $sql );
	}

	wp_cache_delete( $post_id, 'post_meta' );
}

/**
 * Attachment IDs that make up a post's gallery. Reads the post's galleries
 * first (so reused attachments count), then falls back to attached media.
 */
function nightshade_get_gallery_ids( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( $post_id <= 0 ) {
		return [];
	}

	$key    = 'nightshade_gallery_ids_' . $post_id;
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return (array) $cached;
	}

	$ids = [];

	if ( function_exists( 'get_post_galleries' ) ) {
		foreach ( get_post_galleries( $post_id, false ) as $gallery ) {
			if ( ! empty( $gallery['ids'] ) ) {
				$ids = array_merge( $ids, wp_parse_id_list( $gallery['ids'] ) );
			}
		}
	}

	$ids = array_values( array_unique( array_filter( $ids ) ) );

	if ( empty( $ids ) && has_post_format( 'gallery', $post_id ) ) {
		$thumbnail_id = (int) get_post_thumbnail_id( $post_id );

		foreach ( get_attached_media( 'image', $post_id ) as $image ) {
			if ( (int) $image->ID === $thumbnail_id ) {
				continue;
			}

			$ids[] = (int) $image->ID;
		}
	}

	set_transient( $key, $ids, WEEK_IN_SECONDS );

	return $ids;
}

/**
 * Number of images in a post's gallery. Listings read the count stored at save
 * time so a grid of cards costs no extra queries.
 */
function nightshade_get_gallery_count( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( $post_id <= 0 ) {
		return 0;
	}

	if ( metadata_exists( 'post', $post_id, '_nightshade_gallery_count' ) ) {
		return max( 0, (int) get_post_meta( $post_id, '_nightshade_gallery_count', true ) );
	}

	return count( nightshade_get_gallery_ids( $post_id ) );
}

/**
 * Gallery frames (thumb, strip, full, alt, caption) for the lightbox and
 * grid/slider layouts, resolved from the post's gallery IDs.
 */
function nightshade_get_gallery_frames( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	$ids     = nightshade_get_gallery_ids( $post_id );

	if ( empty( $ids ) ) {
		return [];
	}

	nightshade_prime_posts( $ids, false, true );

	$frames = [];

	foreach ( $ids as $id ) {
		$frames[] = [
			'id'      => (int) $id,
			'thumb'   => (string) wp_get_attachment_image_url( $id, 'nightshade-tile' ),
			'sheet'   => (string) wp_get_attachment_image_url( $id, 'nightshade-sheet' ),
			'strip'   => (string) wp_get_attachment_image_url( $id, 'nightshade-strip' ),
			'full'    => (string) wp_get_attachment_image_url( $id, 'full' ),
			'alt'     => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'caption' => (string) wp_get_attachment_caption( $id ),
		];
	}

	return $frames;
}

/**
 * Silent gallery output inside post content.
 */
function nightshade_suppress_content_galleries() {
	add_shortcode( 'gallery', '__return_empty_string' );
	add_filter( 'render_block_core/gallery', '__return_empty_string' );
}

/**
 * Restore default gallery output after nightshade_suppress_content_galleries().
 */
function nightshade_restore_content_galleries() {
	add_shortcode( 'gallery', 'gallery_shortcode' );
	remove_filter( 'render_block_core/gallery', '__return_empty_string' );
}

/**
 * Format a number in the compact style the designs use (6.2K, 138K, 1.2M).
 */
function nightshade_compact_number( $number ) {
	$number = (int) $number;

	if ( $number >= 1000000 ) {
		return rtrim( rtrim( number_format( $number / 1000000, 1 ), '0' ), '.' ) . 'M';
	}
	if ( $number >= 1000 ) {
		return rtrim( rtrim( number_format( $number / 1000, 1 ), '0' ), '.' ) . 'K';
	}

	return (string) $number;
}

/**
 * Read the duration of a post's first attached video from its metadata.
 */
function nightshade_lookup_video_duration( $post_id ) {
	$videos = get_attached_media( 'video', (int) $post_id );
	if ( empty( $videos ) ) {
		return '';
	}

	$video = array_shift( $videos );
	$meta  = wp_get_attachment_metadata( $video->ID );

	return ! empty( $meta['length_formatted'] ) ? (string) $meta['length_formatted'] : '';
}

/**
 * Formatted duration of a post's first attached video, cached in post meta.
 */
function nightshade_get_video_duration( $post_id = null, $lookup = false ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( $post_id <= 0 ) {
		return '';
	}

	if ( metadata_exists( 'post', $post_id, '_nightshade_duration' ) ) {
		return (string) get_post_meta( $post_id, '_nightshade_duration', true );
	}

	if ( ! $lookup ) {
		return '';
	}

	$duration = nightshade_lookup_video_duration( $post_id );
	update_post_meta( $post_id, '_nightshade_duration', $duration );

	return $duration;
}

/**
 * Store the gallery count and video duration a post's cards read, so rendering
 * a listing never has to query attachments or write meta.
 */
function nightshade_cache_post_media_meta( $post_id ) {
	$post_id = (int) $post_id;

	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( 'post' !== get_post_type( $post_id ) ) {
		return;
	}

	delete_transient( 'nightshade_gallery_ids_' . $post_id );

	update_post_meta( $post_id, '_nightshade_gallery_count', count( nightshade_get_gallery_ids( $post_id ) ) );

	if ( 'video' === get_post_format( $post_id ) ) {
		update_post_meta( $post_id, '_nightshade_duration', nightshade_lookup_video_duration( $post_id ) );
	} else {
		delete_post_meta( $post_id, '_nightshade_duration' );
	}
}
add_action( 'save_post', 'nightshade_cache_post_media_meta', 30 );

/**
 * Drop the cached gallery/video values for an attachment's parent post when the
 * media it was built from changes.
 */
function nightshade_flush_attachment_parent_cache( $attachment_id ) {
	$parent = (int) wp_get_post_parent_id( (int) $attachment_id );

	if ( $parent <= 0 || 'post' !== get_post_type( $parent ) ) {
		return;
	}

	delete_transient( 'nightshade_gallery_ids_' . $parent );
	delete_post_meta( $parent, '_nightshade_gallery_count' );
	delete_post_meta( $parent, '_nightshade_duration' );
}
add_action( 'add_attachment', 'nightshade_flush_attachment_parent_cache' );
add_action( 'edit_attachment', 'nightshade_flush_attachment_parent_cache' );
add_action( 'delete_attachment', 'nightshade_flush_attachment_parent_cache' );

/**
 * View count for a post.
 */
function nightshade_get_view_count( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();

	return max( 0, (int) get_post_meta( $post_id, '_nightshade_views', true ) );
}

/**
 * Whether the request looks like a crawler rather than a reader.
 */
function nightshade_is_bot_request() {
	$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';

	if ( '' === trim( $agent ) ) {
		return true;
	}

	$pattern = (string) apply_filters(
		'nightshade_bot_user_agents',
		'bot|crawl|spider|slurp|archiver|scrape|monitor|preview|headless|phantom|curl|wget|python-requests|libwww|feedfetcher|facebookexternalhit|embedly|lighthouse|pingdom|gtmetrix|semrush|ahrefs'
	);

	return (bool) preg_match( '#(' . str_replace( '#', '\\#', $pattern ) . ')#i', $agent );
}

/**
 * A short, stable fingerprint for the current visitor.
 */
function nightshade_view_fingerprint() {
	$agent = isset( $_SERVER['HTTP_USER_AGENT'] )
		? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) )
		: '';

	return substr( wp_hash( nightshade_client_ip() . '|' . $agent ), 0, 12 );
}

/**
 * Whether this visitor already counted towards the post today, marking them as
 * seen when they have not.
 */
function nightshade_view_seen( $post_id ) {
	$post_id     = (int) $post_id;
	$fingerprint = nightshade_view_fingerprint();

	if ( wp_using_ext_object_cache() ) {
		$key = 'view_' . $post_id . '_' . $fingerprint;

		if ( false !== wp_cache_get( $key, 'nightshade_views' ) ) {
			return true;
		}

		wp_cache_set( $key, 1, 'nightshade_views', DAY_IN_SECONDS );

		return false;
	}

	$shard = substr( $fingerprint, 0, 1 );
	$key   = 'nightshade_views_seen_' . $post_id . '_' . $shard;
	$seen  = get_transient( $key );
	$seen  = is_array( $seen ) ? $seen : [];
	$now   = time();

	if ( isset( $seen[ $fingerprint ] ) && (int) $seen[ $fingerprint ] > $now ) {
		return true;
	}

	$seen = array_filter(
		$seen,
		static function ( $expires ) use ( $now ) {
			return (int) $expires > $now;
		}
	);

	if ( count( $seen ) >= NIGHTSHADE_VIEW_SHARD_MAX ) {
		asort( $seen );
		$seen = array_slice( $seen, (int) ceil( NIGHTSHADE_VIEW_SHARD_MAX / 4 ), null, true );
	}

	$seen[ $fingerprint ] = $now + DAY_IN_SECONDS;
	set_transient( $key, $seen, DAY_IN_SECONDS );

	return false;
}

/**
 * Count a single post view once per visitor per day.
 */
function nightshade_register_view() {
	if ( is_admin() || ! is_singular( 'post' ) ) {
		return;
	}

	if ( nightshade_is_bot_request() ) {
		return;
	}

	$post_id = get_queried_object_id();
	if ( ! $post_id || current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( nightshade_view_seen( $post_id ) ) {
		return;
	}

	$GLOBALS['nightshade_pending_view'] = $post_id;
}
add_action( 'wp', 'nightshade_register_view' );

/**
 * Save the pending view increment after the response is sent.
 */
function nightshade_flush_view() {
	if ( empty( $GLOBALS['nightshade_pending_view'] ) ) {
		return;
	}

	$post_id = (int) $GLOBALS['nightshade_pending_view'];
	unset( $GLOBALS['nightshade_pending_view'] );

	nightshade_increment_post_counter( $post_id, '_nightshade_views' );
}
add_action( 'shutdown', 'nightshade_flush_view' );

/**
 * Invalidate the per-post caches when a post changes.
 */
function nightshade_flush_post_transients( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	$post_id = (int) $post_id;

	delete_transient( 'nightshade_related_' . $post_id );
	delete_transient( 'nightshade_reading_time_' . $post_id );
	delete_transient( 'nightshade_gallery_ids_' . $post_id );
}
add_action( 'save_post', 'nightshade_flush_post_transients' );
add_action( 'deleted_post', 'nightshade_flush_post_transients' );

/**
 * Invalidate the cached Tags A–Z listing.
 */
function nightshade_flush_tags_az_cache() {
	delete_transient( 'nightshade_tags_az' );
}
add_action( 'created_post_tag', 'nightshade_flush_tags_az_cache' );
add_action( 'edited_post_tag', 'nightshade_flush_tags_az_cache' );
add_action( 'delete_post_tag', 'nightshade_flush_tags_az_cache' );
