<?php
/**
 * Gallery post grid layout. Thumbnails open a shared lightbox.
 */

defined( 'ABSPATH' ) || exit;

$nightshade_frames = nightshade_get_gallery_frames();
$nightshade_count  = count( $nightshade_frames );
?>
<article <?php post_class( 'px-5 md:px-7 pt-7' ); ?>>
	<?php nightshade_breadcrumbs(); ?>

	<h1 class="mt-3 max-w-headline text-title md:text-title-lg font-black tracking-display leading-display text-white"><?php the_title(); ?><span class="text-azure">_</span></h1>

	<?php nightshade_posted_on(); ?>

	<?php if ( nightshade_is_recently_updated() ) : ?>
		<div class="mt-2 flex font-mono text-meta text-smoke"><?php nightshade_updated_on(); ?></div>
	<?php endif; ?>

	<div class="mt-5 flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-iron">
		<p class="font-mono text-eyebrow text-smoke">
			<?php
			printf(
				esc_html( _n( '%s frame • click any frame for full size', '%s frames • click any frame for full size', $nightshade_count, 'nightshade' ) ),
				esc_html( number_format_i18n( $nightshade_count ) )
			);
			?>
		</p>
		<?php nightshade_gallery_download_button( get_the_ID() ); ?>
	</div>

	<?php if ( $nightshade_count > 0 ) : ?>
		<div id="grid" class="grid gap-2.5 grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 mt-4">
			<?php foreach ( $nightshade_frames as $nightshade_index => $nightshade_frame ) : ?>
				<button data-frame="<?php echo esc_attr( $nightshade_index ); ?>" data-full="<?php echo esc_url( $nightshade_frame['full'] ); ?>" data-caption="<?php echo esc_attr( $nightshade_frame['caption'] ); ?>" class="group relative block w-full aspect-tile rounded-card overflow-hidden border border-iron hover:border-azure bg-carbon text-left" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: frame number. */ __( 'Open frame %d full size', 'nightshade' ), $nightshade_index + 1 ) ); ?>">
					<img loading="lazy" src="<?php echo esc_url( $nightshade_frame['thumb'] ); ?>" alt="<?php echo esc_attr( $nightshade_frame['alt'] ); ?>" class="w-full h-full object-cover">
					<span class="absolute top-2 left-2 z-overlay font-mono text-meta px-2 py-1 rounded-tag bg-badge border border-hairline text-white"><?php echo esc_html( str_pad( (string) ( $nightshade_index + 1 ), 3, '0', STR_PAD_LEFT ) ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( '' !== trim( get_the_content() ) ) : ?>
		<div class="entry mt-7 max-w-measure text-body leading-body text-bone">
			<?php
			nightshade_suppress_content_galleries();
			the_content();
			nightshade_restore_content_galleries();
			?>
		</div>
	<?php endif; ?>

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

<?php get_template_part( 'template-parts/single/gallery-lightbox' ); ?>
