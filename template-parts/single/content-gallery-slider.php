<?php
/**
 * Gallery post slider layout.
 */

defined( 'ABSPATH' ) || exit;

$nightshade_frames = nightshade_get_gallery_frames();
$nightshade_count  = count( $nightshade_frames );
$nightshade_first  = $nightshade_count > 0 ? $nightshade_frames[0] : null;
?>
<article <?php post_class( 'px-5 md:px-7 pt-7' ); ?>>
	<?php nightshade_breadcrumbs(); ?>

	<h1 class="mt-3 max-w-headline text-title md:text-title-lg font-black tracking-display leading-display text-white"><?php the_title(); ?><span class="text-azure">_</span></h1>

	<?php nightshade_posted_on(); ?>

	<?php if ( nightshade_is_recently_updated() ) : ?>
		<div class="mt-2 flex font-mono text-meta text-smoke"><?php nightshade_updated_on(); ?></div>
	<?php endif; ?>

	<?php if ( $nightshade_first ) : ?>
		<div class="mt-6 relative aspect-card bg-void rounded-card overflow-hidden border border-iron">
			<img id="stageImg" src="<?php echo esc_url( $nightshade_first['full'] ); ?>" alt="<?php echo esc_attr( $nightshade_first['alt'] ); ?>" class="w-full h-full object-cover">
			<span id="stageNum" class="absolute top-3 left-3 font-mono text-meta px-2 py-1 rounded-tag bg-badge border border-hairline text-white">001</span>
		</div>
		<p id="stageCap" class="mt-3 text-ui leading-snug text-bone max-w-intro"><?php echo esc_html( $nightshade_first['caption'] ); ?></p>

		<div class="mt-4 flex items-center justify-between gap-3">
			<div class="flex gap-2 overflow-x-auto scrollbar-hide py-1">
				<?php foreach ( $nightshade_frames as $nightshade_index => $nightshade_frame ) : ?>
					<button data-frame="<?php echo esc_attr( $nightshade_index ); ?>" data-full="<?php echo esc_url( $nightshade_frame['full'] ); ?>" data-caption="<?php echo esc_attr( $nightshade_frame['caption'] ); ?>" class="strip-btn relative shrink-0 w-thumb aspect-strip rounded-tag overflow-hidden border <?php echo 0 === $nightshade_index ? 'border-azure' : 'border-iron hover:border-steel'; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: frame number. */ __( 'Frame %d', 'nightshade' ), $nightshade_index + 1 ) ); ?>">
						<img src="<?php echo esc_url( $nightshade_frame['strip'] ); ?>" alt="<?php echo esc_attr( $nightshade_frame['alt'] ); ?>" class="w-full h-full object-cover <?php echo 0 === $nightshade_index ? '' : 'opacity-60 hover:opacity-100'; ?> transition">
					</button>
				<?php endforeach; ?>
			</div>
			<div class="flex items-center gap-2 shrink-0">
				<?php nightshade_gallery_download_button( get_the_ID() ); ?>
				<button id="gridToggle" type="button" class="shrink-0 h-control-sm px-3 rounded-card border border-iron font-mono text-eyebrow text-smoke hover:text-paper hover:border-steel leading-none flex items-center gap-2"><i class="fa-solid fa-border-all text-meta" aria-hidden="true"></i> <span id="gridToggleLabel"><?php esc_html_e( 'Contact sheet', 'nightshade' ); ?></span></button>
			</div>
		</div>

		<div id="sheet" class="hidden grid gap-2 grid-cols-4 sm:grid-cols-6 lg:grid-cols-8 mt-4">
			<?php foreach ( $nightshade_frames as $nightshade_index => $nightshade_frame ) : ?>
				<button data-frame="<?php echo esc_attr( $nightshade_index ); ?>" data-full="<?php echo esc_url( $nightshade_frame['full'] ); ?>" data-caption="<?php echo esc_attr( $nightshade_frame['caption'] ); ?>" class="relative block w-full aspect-sheet rounded-tag overflow-hidden border border-iron hover:border-azure bg-carbon" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: frame number. */ __( 'Open frame %d', 'nightshade' ), $nightshade_index + 1 ) ); ?>">
					<img loading="lazy" src="<?php echo esc_url( $nightshade_frame['sheet'] ); ?>" alt="<?php echo esc_attr( $nightshade_frame['alt'] ); ?>" class="w-full h-full object-cover">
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
