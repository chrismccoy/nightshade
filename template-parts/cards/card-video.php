<?php
/**
 * Video post card
 */

defined( 'ABSPATH' ) || exit;

$nightshade_index   = isset( $args['index'] ) ? (int) $args['index'] : 0;
$nightshade_cats    = get_the_category();
$nightshade_primary = ! empty( $nightshade_cats ) ? $nightshade_cats[0] : null;
$nightshade_title   = get_the_title();
$nightshade_author  = (int) get_the_author_meta( 'ID' );
$nightshade_tags    = get_the_tags();
$nightshade_live    = (bool) get_post_meta( get_the_ID(), '_nightshade_live', true );
$nightshade_comments = (int) get_comments_number();
$nightshade_views    = (int) nightshade_get_view_count();
$nightshade_likes    = (int) nightshade_get_like_count();

$nightshade_duration = nightshade_get_video_duration();
?>
<article <?php post_class( 'group rounded-card bg-carbon border border-iron overflow-hidden hover:border-steel hover:bg-graphite transition' ); ?>>
	<div class="aspect-card relative bg-void overflow-hidden">
		<a href="<?php the_permalink(); ?>" class="absolute inset-0" aria-label="<?php echo esc_attr( $nightshade_title ); ?>"></a>
		<?php if ( has_post_thumbnail() ) : ?>
			<?php
			the_post_thumbnail(
				'nightshade-card',
				[
					'class'   => 'w-full h-full object-cover group-hover:scale-[1.02] transition duration-image',
					'loading' => 'lazy',
					'alt'     => $nightshade_title,
				]
			);
			?>
		<?php else : ?>
			<div class="w-full h-full grid place-items-center text-iron"><i class="fa-solid fa-play text-title"></i></div>
		<?php endif; ?>

		<div class="absolute top-2.5 left-2.5 right-2.5 z-overlay flex justify-between pointer-events-none">
			<?php if ( $nightshade_index > 0 ) : ?>
				<span class="font-mono text-meta px-2 py-1 rounded-tag bg-badge border border-hairline text-white pointer-events-auto"><?php echo esc_html( str_pad( (string) $nightshade_index, 3, '0', STR_PAD_LEFT ) ); ?></span>
			<?php else : ?>
				<span></span>
			<?php endif; ?>
			<div class="flex gap-1.5 pointer-events-auto">
				<?php if ( $nightshade_live ) : ?>
					<span class="inline-flex items-center px-2 py-1 rounded-tag bg-live-hot text-white text-eyebrow font-bold leading-none"><?php echo esc_html_x( '● LIVE', 'live video badge', 'nightshade' ); ?></span>
				<?php endif; ?>
				<?php if ( $nightshade_primary ) : ?>
					<a href="<?php echo esc_url( get_category_link( $nightshade_primary->term_id ) ); ?>" class="inline-flex items-center px-2 py-1 rounded-tag bg-cobalt-ink border border-cobalt text-azure-bright text-eyebrow font-mono uppercase leading-none hover:bg-azure-deep hover:border-azure-deep hover:text-white transition"><?php echo esc_html( $nightshade_primary->name ); ?></a>
				<?php endif; ?>
			</div>
		</div>

		<div class="absolute bottom-2.5 left-2.5 right-2.5 z-overlay flex justify-between pointer-events-none">
			<?php if ( $nightshade_live ) : ?>
				<span class="font-mono text-eyebrow px-2 py-1 rounded-tag bg-badge text-white border border-hairline flex items-center gap-1"><i class="fa-regular fa-clock text-meta"></i> <?php echo esc_html_x( 'LIVE', 'live video duration', 'nightshade' ); ?></span>
			<?php elseif ( '' !== $nightshade_duration ) : ?>
				<span class="font-mono text-eyebrow px-2 py-1 rounded-tag bg-badge text-white border border-hairline flex items-center gap-1"><i class="fa-regular fa-clock text-meta"></i> <?php echo esc_html( $nightshade_duration ); ?></span>
			<?php else : ?>
				<span></span>
			<?php endif; ?>
			<?php if ( $nightshade_views > 0 ) : ?>
				<span class="font-mono text-eyebrow px-2 py-1 rounded-tag bg-badge text-white border border-hairline"><?php echo esc_html( nightshade_compact_number( $nightshade_views ) ); ?></span>
			<?php else : ?>
				<span></span>
			<?php endif; ?>
		</div>
	</div>

	<div class="p-4">
		<a href="<?php the_permalink(); ?>" class="block">
			<h3 class="text-ui font-semibold leading-card text-white line-clamp-2 group-hover:text-azure transition"><?php echo esc_html( $nightshade_title ); ?></h3>
		</a>

		<div class="mt-3 flex items-center gap-2">
			<?php echo get_avatar( $nightshade_author, 40, '', '', [ 'class' => 'w-avatar h-avatar rounded-full border border-iron' ] );?>
			<a href="<?php echo esc_url( get_author_posts_url( $nightshade_author ) ); ?>" class="text-meta text-paper leading-none hover:text-azure"><?php echo esc_html( get_the_author() ); ?></a>
			<?php if ( $nightshade_likes > 0 ) : ?>
				<span class="ml-auto flex items-center gap-1 text-meta font-mono text-smoke leading-none"><i class="fa-regular fa-heart text-meta"></i> <?php echo esc_html( nightshade_compact_number( $nightshade_likes ) ); ?></span>
			<?php endif; ?>
		</div>

		<div class="mt-3 flex flex-wrap gap-x-3 gap-y-1 font-mono text-meta text-smoke border-t border-iron/70 pt-3">
			<a href="<?php echo esc_url( get_day_link( (int) get_the_time( 'Y' ), (int) get_the_time( 'm' ), (int) get_the_time( 'd' ) ) ); ?>" class="flex gap-1 items-center leading-none hover:text-paper"><i class="fa-regular fa-calendar text-meta"></i> <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'Y-m-d' ) ); ?></time></a>
			<?php if ( $nightshade_views > 0 ) : ?>
				<span class="flex gap-1 items-center leading-none"><i class="fa-regular fa-eye text-meta"></i> <?php echo esc_html( nightshade_compact_number( $nightshade_views ) ); ?></span>
			<?php endif; ?>
			<?php if ( $nightshade_comments > 0 ) : ?>
				<a href="<?php the_permalink(); ?>#comments" class="flex gap-1 items-center leading-none hover:text-paper"><i class="fa-regular fa-message text-meta"></i> <?php echo esc_html( number_format_i18n( $nightshade_comments ) ); ?></a>
			<?php endif; ?>
			<?php if ( $nightshade_primary ) : ?>
				<a href="<?php echo esc_url( get_category_link( $nightshade_primary->term_id ) ); ?>" class="flex gap-1 items-center leading-none hover:text-azure"><i class="fa-solid fa-tag text-meta"></i> <?php echo esc_html( $nightshade_primary->name ); ?></a>
			<?php endif; ?>
		</div>

		<?php if ( ! empty( $nightshade_tags ) ) : ?>
			<div class="mt-3 flex flex-wrap gap-1.5">
				<?php foreach ( $nightshade_tags as $nightshade_tag ) : ?>
					<a href="<?php echo esc_url( get_tag_link( $nightshade_tag->term_id ) ); ?>" class="px-2.5 py-1 rounded-tag bg-void border border-iron text-meta font-mono text-bone hover:border-azure hover:text-azure transition">#<?php echo esc_html( $nightshade_tag->name ); ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</article>
