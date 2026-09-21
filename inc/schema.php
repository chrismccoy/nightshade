<?php
/**
 * Schema.org JSON-LD output.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Convert a formatted duration (MM:SS or HH:MM:SS) to an ISO 8601 string.
 */
function nightshade_duration_to_iso8601( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return '';
	}
	$parts = explode( ':', $raw );
	if ( 2 === count( $parts ) ) {
		return sprintf( 'PT%dM%dS', (int) $parts[0], (int) $parts[1] );
	}
	if ( 3 === count( $parts ) ) {
		return sprintf( 'PT%dH%dM%dS', (int) $parts[0], (int) $parts[1], (int) $parts[2] );
	}
	return '';
}

/**
 * Print the JSON-LD graph for the current view.
 */
function nightshade_json_ld() {
	$graph = [];

	if ( is_front_page() || is_home() ) {
		$graph[] = [
			'@type'           => 'WebSite',
			'name'            => get_bloginfo( 'name' ),
			'url'             => home_url( '/' ),
			'potentialAction' => [
				'@type'       => 'SearchAction',
				'target'      => [
					'@type'       => 'EntryPoint',
					'urlTemplate' => home_url( '/?s={search_term_string}' ),
				],
				'query-input' => 'required name=search_term_string',
			],
		];
	}

	if ( is_singular( 'post' ) ) {
		$post_id = get_the_ID();
		$format  = get_post_format( $post_id ) ? get_post_format( $post_id ) : 'standard';
		$type    = 'video' === $format ? 'VideoObject' : ( 'gallery' === $format ? 'ImageGallery' : 'Article' );
		$thumb   = get_the_post_thumbnail_url( $post_id, 'full' );
		$excerpt = wp_strip_all_tags( get_the_excerpt() );

		$node = [
			'@type'            => $type,
			'headline'         => wp_strip_all_tags( get_the_title() ),
			'name'             => wp_strip_all_tags( get_the_title() ),
			'mainEntityOfPage' => get_permalink(),
			'datePublished'    => get_the_date( 'c' ),
			'dateModified'     => get_the_modified_date( 'c' ),
			'author'           => [
				'@type' => 'Person',
				'name'  => get_the_author(),
				'url'   => get_author_posts_url( (int) get_the_author_meta( 'ID' ) ),
			],
			'publisher'        => [
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
			],
		];

		if ( '' !== $excerpt ) {
			$node['description'] = $excerpt;
		}
		if ( $thumb ) {
			$node['thumbnailUrl'] = $thumb;
			$node['image']        = $thumb;
		}

		if ( 'VideoObject' === $type ) {
			$node['uploadDate'] = get_the_date( 'c' );
			$videos             = get_attached_media( 'video', $post_id );
			if ( ! empty( $videos ) ) {
				$video = array_shift( $videos );
				$url   = wp_get_attachment_url( $video->ID );
				if ( $url ) {
					$node['contentUrl'] = $url;
				}
			}

			$nightshade_iso = nightshade_duration_to_iso8601( nightshade_get_video_duration( $post_id ) );
			if ( '' !== $nightshade_iso ) {
				$node['duration'] = $nightshade_iso;
			}
		}

		$graph[] = $node;

		$items = [
			[
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => esc_html__( 'index', 'nightshade' ),
				'item'     => home_url( '/' ),
			],
		];
		$position   = 2;
		$categories = get_the_category();
		if ( ! empty( $categories ) ) {
			$items[]    = [
				'@type'    => 'ListItem',
				'position' => $position++,
				'name'     => $categories[0]->name,
				'item'     => get_category_link( $categories[0]->term_id ),
			];
		}
		$items[] = [
			'@type'    => 'ListItem',
			'position' => $position,
			'name'     => wp_strip_all_tags( get_the_title() ),
			'item'     => get_permalink(),
		];

		$graph[] = [
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		];
	}

	if ( is_category() || is_tag() || is_tax() || is_author() || is_post_type_archive() || is_date() ) {
		$nightshade_term = get_queried_object();

		$nightshade_page = [
			'@type'      => 'CollectionPage',
			'name'       => wp_strip_all_tags( get_the_archive_title() ),
			'url'        => '',
			'inLanguage' => get_bloginfo( 'language' ),
		];

		if ( $nightshade_term instanceof WP_Term ) {
			$nightshade_page['name'] = $nightshade_term->name;
			$nightshade_page['url']  = (string) get_term_link( $nightshade_term );
			if ( '' !== (string) $nightshade_term->description ) {
				$nightshade_page['description'] = wp_strip_all_tags( $nightshade_term->description );
			}
		} elseif ( is_author() ) {
			$nightshade_author_id    = (int) get_queried_object_id();
			$nightshade_page['name'] = get_the_author_meta( 'display_name', $nightshade_author_id );
			$nightshade_page['url']  = get_author_posts_url( $nightshade_author_id );
		} elseif ( is_post_type_archive() ) {
			$nightshade_page['url'] = (string) get_post_type_archive_link( (string) get_query_var( 'post_type' ) );
		}

		if ( '' === $nightshade_page['url'] ) {
			$nightshade_req         = isset( $GLOBALS['wp']->request ) ? (string) $GLOBALS['wp']->request : '';
			$nightshade_page['url'] = '' !== $nightshade_req ? home_url( '/' . $nightshade_req . '/' ) : home_url( '/' );
		}

		$nightshade_list = nightshade_schema_archive_itemlist();
		if ( null !== $nightshade_list ) {
			$nightshade_page['mainEntity'] = $nightshade_list;
		}

		$graph[] = $nightshade_page;
	}

	if ( empty( $graph ) ) {
		return;
	}

	$payload = [
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	];

	echo '<script type="application/ld+json">' . wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n";
}
add_action( 'wp_head', 'nightshade_json_ld', 20 );

/**
 * ItemList of the current archive query's posts, or null when empty.
 */
function nightshade_schema_archive_itemlist() {
	global $wp_query;
	if ( ! $wp_query instanceof WP_Query || empty( $wp_query->posts ) ) {
		return null;
	}
	$items = [];
	$pos   = 1;
	foreach ( $wp_query->posts as $nightshade_post ) {
		if ( ! $nightshade_post instanceof WP_Post ) {
			continue;
		}
		$items[] = [
			'@type'    => 'ListItem',
			'position' => $pos++,
			'url'      => get_permalink( $nightshade_post ),
			'name'     => wp_strip_all_tags( get_the_title( $nightshade_post ) ),
		];
	}
	if ( empty( $items ) ) {
		return null;
	}
	return [
		'@type'           => 'ItemList',
		'numberOfItems'   => count( $items ),
		'itemListElement' => $items,
	];
}
