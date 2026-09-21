<?php
/**
 * Generic archive
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;
$nightshade_found = (int) $wp_query->found_posts;

if ( is_author() ) {
	$nightshade_eyebrow = __( 'Author', 'nightshade' );
} elseif ( is_date() ) {
	$nightshade_eyebrow = __( 'Date', 'nightshade' );
} else {
	$nightshade_eyebrow = __( 'Archive', 'nightshade' );
}

get_template_part(
	'template-parts/archive-hero',
	null,
	[
		'eyebrow' => $nightshade_eyebrow,
		'title'   => wp_strip_all_tags( get_the_archive_title() ),
		'intro'   => get_the_archive_description(),
		'meta'    => sprintf(
			_n( '%s post', '%s posts', $nightshade_found, 'nightshade' ),
			number_format_i18n( $nightshade_found )
		),
	]
);

get_template_part( 'template-parts/loop' );

get_footer();
