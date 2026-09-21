<?php
/**
 * Front end asset enqueuing.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The theme's declared version.
 */
function nightshade_theme_version() {
	static $version = null;

	if ( null === $version ) {
		$version = (string) wp_get_theme( get_template() )->get( 'Version' );

		if ( '' === $version ) {
			$version = '1.0.0';
		}
	}

	return $version;
}

/**
 * Cache busting version for a theme asset.
 */
function nightshade_asset_version( $relative_path ) {
	static $versions = [];

	if ( defined( 'NIGHTSHADE_STATIC_ASSET_VERSION' ) && NIGHTSHADE_STATIC_ASSET_VERSION ) {
		return nightshade_theme_version();
	}

	if ( isset( $versions[ $relative_path ] ) ) {
		return $versions[ $relative_path ];
	}

	$absolute = NIGHTSHADE_DIR . '/' . ltrim( $relative_path, '/' );
	$mtime    = file_exists( $absolute ) ? (int) filemtime( $absolute ) : 0;

	$versions[ $relative_path ] = $mtime ? (string) $mtime : nightshade_theme_version();

	return $versions[ $relative_path ];
}

/**
 * Permalinks of the posts either side of the given post.
 */
function nightshade_adjacent_permalinks( $post_id ) {
	$key    = 'adjacent_' . (int) $post_id . '_' . wp_cache_get_last_changed( 'posts' );
	$cached = wp_cache_get( $key, 'nightshade' );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	$urls = [ 'prev' => '', 'next' => '' ];

	$previous = get_adjacent_post( false, '', true );  // older
	$next     = get_adjacent_post( false, '', false ); // newer

	if ( $previous instanceof WP_Post ) {
		$urls['prev'] = (string) get_permalink( $previous );
	}
	if ( $next instanceof WP_Post ) {
		$urls['next'] = (string) get_permalink( $next );
	}

	wp_cache_set( $key, $urls, 'nightshade', HOUR_IN_SECONDS );

	return $urls;
}

/**
 * Register and enqueue front-end styles and scripts.
 */
function nightshade_scripts() {
	$defer = [ 'in_footer' => true, 'strategy' => 'defer' ];

	wp_enqueue_style(
		'nightshade-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Inconsolata:wght@400;600&display=swap',
		[],
		null
	);

	wp_enqueue_style(
		'nightshade-fontawesome',
		'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css',
		[],
		'6.5.2'
	);

	wp_enqueue_style(
		'nightshade-style',
		NIGHTSHADE_URI . '/assets/css/theme.css',
		[ 'nightshade-fonts', 'nightshade-fontawesome' ],
		nightshade_asset_version( 'assets/css/theme.css' )
	);

	wp_enqueue_script( 'nightshade-navigation', NIGHTSHADE_URI . '/assets/js/navigation.js', [], nightshade_asset_version( 'assets/js/navigation.js' ), $defer );
	wp_enqueue_script( 'nightshade-scroll-top', NIGHTSHADE_URI . '/assets/js/scroll-top.js', [], nightshade_asset_version( 'assets/js/scroll-top.js' ), $defer );

	if ( is_page_template( 'template-pages/template-tags-az.php' ) ) {
		wp_enqueue_script( 'nightshade-tag-filter', NIGHTSHADE_URI . '/assets/js/tag-filter.js', [], nightshade_asset_version( 'assets/js/tag-filter.js' ), $defer );
	}

	$nightshade_kn_prev = '';
	$nightshade_kn_next = '';

	if ( is_home() || is_archive() || is_search() ) {
		$nightshade_kn_paged = max( 1, (int) get_query_var( 'paged' ) );
		$nightshade_kn_total = (int) $GLOBALS['wp_query']->max_num_pages;
		if ( $nightshade_kn_paged > 1 ) {
			$nightshade_kn_prev = (string) get_pagenum_link( $nightshade_kn_paged - 1 );
		}
		if ( $nightshade_kn_paged < $nightshade_kn_total ) {
			$nightshade_kn_next = (string) get_pagenum_link( $nightshade_kn_paged + 1 );
		}
	} elseif ( is_singular( 'post' ) ) {
		$nightshade_kn_adjacent = nightshade_adjacent_permalinks( get_queried_object_id() );
		$nightshade_kn_prev     = $nightshade_kn_adjacent['prev'];
		$nightshade_kn_next     = $nightshade_kn_adjacent['next'];
	}

	if ( '' !== $nightshade_kn_prev || '' !== $nightshade_kn_next ) {
		wp_enqueue_script( 'nightshade-keyboard-nav', NIGHTSHADE_URI . '/assets/js/keyboard-nav.js', [], nightshade_asset_version( 'assets/js/keyboard-nav.js' ), $defer );
		wp_localize_script(
			'nightshade-keyboard-nav',
			'nightshadeKeyNav',
			[
				'prev' => esc_url_raw( $nightshade_kn_prev ),
				'next' => esc_url_raw( $nightshade_kn_next ),
			]
		);
	}

	if ( is_singular() ) {
		$post_id = get_queried_object_id();
		$format  = get_post_format( $post_id );

		wp_enqueue_script( 'nightshade-reading-progress', NIGHTSHADE_URI . '/assets/js/reading-progress.js', [], nightshade_asset_version( 'assets/js/reading-progress.js' ), $defer );

		wp_enqueue_script( 'nightshade-like', NIGHTSHADE_URI . '/assets/js/like.js', [], nightshade_asset_version( 'assets/js/like.js' ), $defer );
		wp_localize_script(
			'nightshade-like',
			'nightshadeLike',
			[
				'root'   => esc_url_raw( rest_url( 'nightshade/v1/' ) ),
				'nonce'  => wp_create_nonce( 'wp_rest' ),
				'postId' => $post_id,
			]
		);

		if ( 'gallery' === $format ) {
			wp_enqueue_script( 'nightshade-gallery', NIGHTSHADE_URI . '/assets/js/gallery.js', [], nightshade_asset_version( 'assets/js/gallery.js' ), $defer );

			if ( nightshade_gallery_download_enabled() ) {
				wp_enqueue_script( 'nightshade-gallery-download', NIGHTSHADE_URI . '/assets/js/gallery-download.js', [], nightshade_asset_version( 'assets/js/gallery-download.js' ), $defer );
				wp_localize_script(
					'nightshade-gallery-download',
					'nightshadeGalleryZip',
					[
						'endpoint'  => esc_url_raw( rest_url( 'nightshade/v1/post/' . $post_id . '/gallery-zip' ) ),
						'restNonce' => wp_create_nonce( 'wp_rest' ),
						'i18n'      => [
							'preparing'    => __( 'Preparing ZIP…', 'nightshade' ),
							'errorGeneric' => __( 'Download failed. Please try again.', 'nightshade' ),
						],
					]
				);
			}
		}

		if ( 'video' === $format ) {
			wp_enqueue_script( 'nightshade-video-player', NIGHTSHADE_URI . '/assets/js/video-player.js', [], nightshade_asset_version( 'assets/js/video-player.js' ), $defer );
		}

		if ( comments_open( $post_id ) || get_comments_number( $post_id ) ) {
			wp_enqueue_script( 'nightshade-ajax-comments', NIGHTSHADE_URI . '/assets/js/ajax-comments.js', [], nightshade_asset_version( 'assets/js/ajax-comments.js' ), $defer );
			wp_localize_script(
				'nightshade-ajax-comments',
				'nightshadeComments',
				[
					'root'   => esc_url_raw( rest_url( 'nightshade/v1/' ) ),
					'nonce'  => wp_create_nonce( 'wp_rest' ),
					'postId' => $post_id,
				]
			);
		}

		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
}

/**
 * Preconnect to the font and icon hosts
 */
function nightshade_resource_hints( $hints, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$hints[] = [ 'href' => 'https://fonts.googleapis.com' ];
		$hints[] = [ 'href' => 'https://fonts.gstatic.com', 'crossorigin' ];
		$hints[] = [ 'href' => 'https://cdnjs.cloudflare.com' ];
	}

	return $hints;
}
add_filter( 'wp_resource_hints', 'nightshade_resource_hints', 10, 2 );
