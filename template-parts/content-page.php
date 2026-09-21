<?php
/**
 * Static page content.
 */

defined( 'ABSPATH' ) || exit;
?>
<article <?php post_class( 'px-5 md:px-7 pt-7 pb-4' ); ?>>
	<header>
		<h1 class="text-title-index md:text-title-lg font-black tracking-display leading-display text-white"><?php the_title(); ?><span class="text-azure">_</span></h1>
	</header>

	<?php if ( has_post_thumbnail() ) : ?>
		<div class="mt-6 rounded-card overflow-hidden border border-iron">
			<?php the_post_thumbnail( 'nightshade-feature', [ 'class' => 'w-full h-auto object-cover', 'fetchpriority' => 'high' ] ); ?>
		</div>
	<?php endif; ?>

	<div class="entry mt-7 max-w-measure text-body leading-body text-bone">
		<?php
		the_content();

		wp_link_pages(
			[
				'before' => '<div class="mt-6 font-mono text-meta text-smoke flex items-center gap-2">' . esc_html__( 'Pages:', 'nightshade' ),
				'after'  => '</div>',
			]
		);
		?>
	</div>
</article>
