<?php
/**
 * Search results.
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;
$nightshade_found = (int) $wp_query->found_posts;

get_template_part(
	'template-parts/archive-hero',
	null,
	[
		'eyebrow' => __( 'Search', 'nightshade' ),
		'crumb'   => get_search_query( false ),
		'title'   => sprintf(
			__( 'Results for “%s”', 'nightshade' ),
			get_search_query( false )
		),
		'meta'    => sprintf(
			_n( '%s result', '%s results', $nightshade_found, 'nightshade' ),
			number_format_i18n( $nightshade_found )
		),
	]
);

get_template_part( 'template-parts/loop' );

get_footer();
