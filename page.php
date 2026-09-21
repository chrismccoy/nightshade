<?php
/**
 * Static page.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	get_template_part( 'template-parts/content-page' );

	if ( comments_open() || get_comments_number() ) {
		?>
		<div class="px-5 md:px-7 pb-4"><?php comments_template(); ?></div>
		<?php
	}
endwhile;

get_footer();
