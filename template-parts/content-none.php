<?php
/**
 * "Nothing found" state for empty listings and searches.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="px-5 md:px-7 py-16 max-w-measure">
	<p class="text-eyebrow font-semibold tracking-label uppercase text-azure"><?php esc_html_e( 'Nothing here', 'nightshade' ); ?></p>
	<h2 class="mt-2 text-title-index font-black tracking-display leading-index text-white"><?php esc_html_e( 'No posts found', 'nightshade' ); ?><span class="text-azure">_</span></h2>

	<?php if ( is_search() ) : ?>
		<p class="mt-3 text-ui text-bone"><?php esc_html_e( 'No results matched that search. Try different keywords.', 'nightshade' ); ?></p>
		<div class="mt-6"><?php get_search_form(); ?></div>
	<?php else : ?>
		<p class="mt-3 text-ui text-bone"><?php esc_html_e( 'There is nothing to show here yet. Please check back soon.', 'nightshade' ); ?></p>
		<div class="mt-6"><?php get_search_form(); ?></div>
	<?php endif; ?>
</div>
