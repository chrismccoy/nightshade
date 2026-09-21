<?php
/**
 * Standard blog post layout.
 */

defined( 'ABSPATH' ) || exit;
?>
<article <?php post_class( 'px-5 md:px-7 pt-7' ); ?>>
	<?php nightshade_breadcrumbs(); ?>

	<h1 class="mt-3 max-w-headline text-title-index md:text-title-blog font-black tracking-display leading-display text-white"><?php the_title(); ?><span class="text-azure">_</span></h1>

	<?php nightshade_posted_on(); ?>

	<?php if ( nightshade_is_recently_updated() ) : ?>
		<div class="mt-2 flex font-mono text-meta text-smoke"><?php nightshade_updated_on(); ?></div>
	<?php endif; ?>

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

	<?php nightshade_entry_tags( '<div class="mt-6 flex flex-wrap gap-1.5">', '</div>' ); ?>

	<div class="mt-6 flex flex-wrap items-center gap-2">
		<?php nightshade_like_button(); ?>
		<?php get_template_part( 'template-parts/social-share' ); ?>
		<a href="#comments" class="h-control px-4 rounded-card border border-iron bg-carbon text-ui font-medium text-paper hover:border-steel hover:bg-graphite flex items-center gap-2 leading-none">
			<i class="fa-regular fa-message text-meta" aria-hidden="true"></i> <?php echo esc_html( number_format_i18n( get_comments_number() ) ); ?>
		</a>
	</div>

	<?php nightshade_render_ad( 'single' ); ?>
</article>

<div class="px-5 md:px-7">
	<?php
	get_template_part( 'template-parts/related-posts' );

	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
	?>
</div>
