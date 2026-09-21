<?php
/**
 * Tag archive
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;
$nightshade_found = (int) $wp_query->found_posts;

get_template_part(
	'template-parts/archive-hero',
	null,
	[
		'eyebrow' => __( 'Tag', 'nightshade' ),
		'prefix'  => '#',
		'title'   => single_tag_title( '', false ),
		'intro'   => nightshade_term_description_enabled() ? tag_description() : '',
		'meta'    => sprintf(
			_n( '%s post', '%s posts', $nightshade_found, 'nightshade' ),
			number_format_i18n( $nightshade_found )
		),
	]
);

get_template_part( 'template-parts/loop' );

get_footer();
