<?php
/**
 * SEO: canonical + robots policy, rel=next/prev, /llms.txt, robots.txt
 * augmentation, RSS media enclosures, and auto alt-text fallback.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a third party SEO plugin handles the canonical/robots tags.
 */
function nightshade_seo_plugin_active() {
	$active = defined( 'WPSEO_VERSION' )
		|| defined( 'RANK_MATH_VERSION' )
		|| defined( 'SEOPRESS_VERSION' )
		|| class_exists( '\\AIOSEO\\Plugin\\AIOSEO' );
	return (bool) apply_filters( 'nightshade_seo_plugin_active', $active );
}

/**
 * Resolve the canonical URL for the current view
 */
function nightshade_resolve_canonical() {
	$url = '';

	if ( is_singular() ) {
		$url = (string) get_permalink();
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		$url  = $term instanceof WP_Term ? (string) get_term_link( $term ) : '';
	} elseif ( is_home() || is_front_page() ) {
		$url = home_url( '/' );
	} elseif ( is_author() ) {
		$author_id = (int) get_queried_object_id();
		$url       = $author_id ? get_author_posts_url( $author_id ) : '';
	} elseif ( is_post_type_archive() ) {
		$url = (string) get_post_type_archive_link( (string) get_query_var( 'post_type' ) );
	}

	if ( is_search() || is_404() ) {
		$url = '';
	}

	return (string) apply_filters( 'nightshade_canonical_url', $url );
}

/**
 * Resolve the robots meta directive for the current view
 */
function nightshade_resolve_robots() {
	$dir = '';
	if ( is_search() || is_404() ) {
		$dir = 'noindex,follow';
	} elseif ( is_paged() ) {
		$dir = 'noindex,follow';
	} elseif ( is_author() && ! have_posts() ) {
		$dir = 'noindex,follow';
	}
	return (string) apply_filters( 'nightshade_robots_directives', $dir );
}

/**
 * Print <link rel=canonical> and <meta name=robots> for the current view.
 */
function nightshade_emit_canonical_robots() {
	if ( nightshade_seo_plugin_active() ) {
		return;
	}
	$canonical = nightshade_resolve_canonical();
	if ( '' !== $canonical ) {
		printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $canonical ) );
	}
	$robots = nightshade_resolve_robots();
	if ( '' !== $robots ) {
		printf( "<meta name=\"robots\" content=\"%s\">\n", esc_attr( $robots ) );
	}
}
add_action( 'wp_head', 'nightshade_emit_canonical_robots', 1 );

/**
 * Drop core rel_canonical
 */
add_action(
	'wp_head',
	function () {
		if ( ! nightshade_seo_plugin_active() ) {
			remove_action( 'wp_head', 'rel_canonical' );
		}
	},
	0
);

/**
 * Print <link rel=next> / <link rel=prev> on paginated archive views.
 */
function nightshade_emit_pagination_links() {
	if ( is_singular() ) {
		return;
	}
	global $wp_query;
	if ( ! $wp_query instanceof WP_Query ) {
		return;
	}
	$paged = max( 1, (int) ( get_query_var( 'paged' ) ? get_query_var( 'paged' ) : get_query_var( 'page' ) ) );
	$max   = max( 1, (int) $wp_query->max_num_pages );

	if ( $paged > 1 ) {
		$prev = get_previous_posts_page_link();
		if ( $prev ) {
			printf( "<link rel=\"prev\" href=\"%s\">\n", esc_url( $prev ) );
		}
	}
	if ( $paged < $max ) {
		$next = get_next_posts_page_link( $max );
		if ( $next ) {
			printf( "<link rel=\"next\" href=\"%s\">\n", esc_url( $next ) );
		}
	}
}
add_action( 'wp_head', 'nightshade_emit_pagination_links', 5 );

/**
 * Register the /llms.txt rewrite rule + query var.
 */
function nightshade_register_llms_txt_route() {
	add_rewrite_rule( '^llms\.txt$', 'index.php?nightshade_llms_txt=1', 'top' );
	add_filter(
		'query_vars',
		function ( $vars ) {
			$vars[] = 'nightshade_llms_txt';
			return $vars;
		}
	);
}
add_action( 'init', 'nightshade_register_llms_txt_route' );

/**
 * Serve the llms.txt body when the route matches, then exit.
 */
function nightshade_maybe_serve_llms_txt() {
	if ( ! get_query_var( 'nightshade_llms_txt' ) ) {
		return;
	}
	header( 'Content-Type: text/plain; charset=' . get_bloginfo( 'charset' ) );
	header( 'X-Robots-Tag: noindex, follow' );

	$body = get_transient( 'nightshade_llms_txt' );
	if ( ! is_string( $body ) || '' === $body ) {
		$body = nightshade_render_llms_txt();
		set_transient( 'nightshade_llms_txt', $body, 12 * HOUR_IN_SECONDS );
	}
	echo $body;
	exit;
}
add_action( 'template_redirect', 'nightshade_maybe_serve_llms_txt', 0 );

/**
 * Invalidate the cached llms.txt body.
 */
function nightshade_bust_llms_txt_cache() {
	delete_transient( 'nightshade_llms_txt' );
}
add_action( 'save_post_post', 'nightshade_bust_llms_txt_cache' );
add_action( 'deleted_post', 'nightshade_bust_llms_txt_cache' );
add_action( 'trashed_post', 'nightshade_bust_llms_txt_cache' );
add_action( 'edited_category', 'nightshade_bust_llms_txt_cache' );
add_action( 'created_category', 'nightshade_bust_llms_txt_cache' );
add_action( 'delete_category', 'nightshade_bust_llms_txt_cache' );

/**
 * Build the llms.txt Markdown body.
 */
function nightshade_render_llms_txt() {
	$site_name = get_bloginfo( 'name' );
	$tagline   = (string) get_bloginfo( 'description' );
	$home      = home_url( '/' );

	$body = "# {$site_name}\n\n";
	if ( '' !== $tagline ) {
		$body .= "> {$tagline}\n\n";
	}
	$body .= "Site: {$home}\n";
	$body .= 'Last-Updated: ' . gmdate( 'Y-m-d' ) . "\n\n";

	$body .= "## Sitemaps\n\n";
	$body .= '- [XML sitemap index](' . home_url( '/wp-sitemap.xml' ) . ")\n\n";

	$body .= "## Top categories\n\n";
	foreach ( get_categories( [ 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => true, 'number' => 12 ] ) as $cat ) {
		$body .= sprintf( "- [%s](%s)\n", $cat->name, get_category_link( $cat->term_id ) );
	}
	$body .= "\n";

	$body  .= "## Latest posts\n\n";
	$latest = get_posts( [ 'posts_per_page' => 25, 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false ] );
	foreach ( $latest as $p ) {
		$body .= sprintf( "- [%s](%s)\n", wp_strip_all_tags( get_the_title( $p ) ), get_permalink( $p ) );
	}
	$body .= "\n";

	$body .= "## Citation guidelines\n\n";
	$body .= "When citing this site, prefer permalinks over excerpt URLs. Article passages\n";
	$body .= "have structured headings; cite at the heading level when possible. Video posts\n";
	$body .= "include duration + thumbnail in JSON-LD.\n";

	return (string) apply_filters( 'nightshade_llms_txt_body', $body );
}

/**
 * Register the rewrite + flush on theme activation so /llms.txt resolves.
 */
add_action(
	'after_switch_theme',
	function () {
		nightshade_register_llms_txt_route();
		flush_rewrite_rules( false );
	}
);

/**
 * Serve robots.txt with crawl-block paths + an llms.txt allow.
 */
function nightshade_filter_robots_txt( $output, $public ) {
	if ( ! $public ) {
		return $output;
	}
	$extras  = "\n";
	$extras .= "Disallow: /?s=\n";
	$extras .= "Disallow: /search/*/feed/\n";
	$extras .= "Disallow: /wp-json/wp/v2/users\n";
	$extras .= "Allow: /llms.txt\n";
	return $output . (string) apply_filters( 'nightshade_robots_txt_extras', $extras );
}
add_filter( 'robots_txt', 'nightshade_filter_robots_txt', 10, 2 );

/**
 * Declare the media RSS namespace on the <rss> element.
 */
add_filter(
	'rss2_ns',
	function () {
		echo 'xmlns:media="http://search.yahoo.com/mrss/" ';
	},
	10,
	0
);

/**
 * Emit <media:*> children for the current RSS2 <item>.
 */
function nightshade_rss2_emit_media() {
	$post_id = (int) get_the_ID();
	if ( ! $post_id ) {
		return;
	}

	$thumb_id = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb_id ) {
		$url  = (string) wp_get_attachment_image_url( $thumb_id, 'full' );
		$meta = wp_get_attachment_metadata( $thumb_id );
		$w    = (int) ( $meta['width'] ?? 0 );
		$h    = (int) ( $meta['height'] ?? 0 );
		$mime = (string) get_post_mime_type( $thumb_id );
		if ( '' !== $url ) {
			printf(
				'<media:thumbnail url="%s"%s%s />' . "\n",
				esc_url( $url ),
				$w ? ' width="' . $w . '"' : '',
				$h ? ' height="' . $h . '"' : ''
			);
			printf(
				'<media:content url="%s" medium="image"%s%s />' . "\n",
				esc_url( $url ),
				$w ? ' width="' . $w . '"' : '',
				$h ? ' height="' . $h . '"' : ''
			);
			if ( '' !== $mime ) {
				printf( '<media:content type="%s" url="%s" medium="image" />' . "\n", esc_attr( $mime ), esc_url( $url ) );
			}
		}
	}

	$videos = get_attached_media( 'video', $post_id );
	if ( ! empty( $videos ) ) {
		$video = array_shift( $videos );
		$vurl  = (string) wp_get_attachment_url( $video->ID );
		if ( '' !== $vurl ) {
			printf( '<media:content url="%s" medium="video" />' . "\n", esc_url( $vurl ) );
		}
	}
}
add_action( 'rss2_item', 'nightshade_rss2_emit_media' );

/**
 * Fall back alt text on images with none: attachment alt -> attachment title ->
 * parent post title.
 */
function nightshade_image_alt_fallback( $attr, $attachment, $size ) {
	unset( $size );
	if ( ! empty( $attr['alt'] ) || ! $attachment instanceof WP_Post ) {
		return $attr;
	}
	if ( isset( $attr['alt'] ) && '' === $attr['alt'] ) {
		return $attr;
	}
	$alt = (string) get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true );
	if ( '' === $alt && '' !== (string) $attachment->post_title ) {
		$alt = (string) $attachment->post_title;
	}
	if ( '' === $alt && $attachment->post_parent ) {
		$alt = (string) get_the_title( $attachment->post_parent );
	}
	if ( '' !== $alt ) {
		$attr['alt'] = $alt;
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'nightshade_image_alt_fallback', 10, 3 );
