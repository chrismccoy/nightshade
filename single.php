<?php
/**
 * Single post.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$nightshade_format = get_post_format();

	if ( 'video' === $nightshade_format ) {
		$nightshade_part = 'video';
	} elseif ( 'gallery' === $nightshade_format ) {
		$nightshade_part = 'gallery-' . nightshade_get_gallery_layout();
	} else {
		$nightshade_part = 'standard';
	}

	get_template_part( 'template-parts/single/content', $nightshade_part );

endwhile;

get_footer();
