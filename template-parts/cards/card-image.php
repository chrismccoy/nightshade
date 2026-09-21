<?php
/**
 * Gallery / image post card
 */

defined( 'ABSPATH' ) || exit;

$nightshade_cats    = get_the_category();
$nightshade_primary = ! empty( $nightshade_cats ) ? $nightshade_cats[0] : null;
$nightshade_images  = nightshade_get_gallery_count();
$nightshade_title   = get_the_title();
$nightshade_views   = (int) nightshade_get_view_count();
?>
<article <?php post_class( 'group rounded-card bg-carbon border border-iron overflow-hidden hover:border-steel hover:bg-graphite transition' ); ?>>
	<div class="aspect-tile relative bg-void overflow-hidden">
		<a href="<?php the_permalink(); ?>" class="absolute inset-0" aria-label="<?php echo esc_attr( $nightshade_title ); ?>"></a>
		<?php if ( has_post_thumbnail() ) : ?>
			<?php
			the_post_thumbnail(
				'nightshade-tile',
				[
					'class'   => 'w-full h-full object-cover group-hover:scale-[1.02] transition duration-image',
					'loading' => 'lazy',
					'alt'     => $nightshade_title,
				]
			);
			?>
		<?php else : ?>
			<div class="w-full h-full grid place-items-center text-iron"><i class="fa-regular fa-image text-title"></i></div>
		<?php endif; ?>

		<?php if ( $nightshade_primary ) : ?>
			<a href="<?php echo esc_url( get_category_link( $nightshade_primary->term_id ) ); ?>" class="absolute top-2 right-2 inline-flex items-center px-2 py-1 rounded-tag bg-cobalt-ink border border-cobalt text-azure-bright text-eyebrow font-mono uppercase leading-none hover:bg-azure-deep hover:border-azure-deep hover:text-white transition"><?php echo esc_html( $nightshade_primary->name ); ?></a>
		<?php endif; ?>

		<?php if ( $nightshade_images > 0 ) : ?>
			<span class="absolute bottom-2 left-2 z-overlay font-mono text-eyebrow px-2 py-1 rounded-tag bg-badge text-white border border-hairline flex items-center gap-1"><i class="fa-regular fa-images text-meta"></i> <?php echo esc_html( (string) $nightshade_images ); ?></span>
		<?php endif; ?>
	</div>

	<div class="p-3">
		<a href="<?php the_permalink(); ?>" class="block"><h3 class="text-meta font-semibold leading-card text-white line-clamp-2 group-hover:text-azure transition"><?php echo esc_html( $nightshade_title ); ?></h3></a>
		<div class="mt-2 flex items-center gap-2 font-mono text-meta text-smoke">
			<a href="<?php echo esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ); ?>" class="truncate hover:text-azure"><?php echo esc_html( get_the_author() ); ?></a>
			<?php if ( $nightshade_views > 0 ) : ?>
				<span class="ml-auto flex items-center gap-1 shrink-0 text-meta"><i class="fa-regular fa-eye text-eyebrow" aria-hidden="true"></i> <?php echo esc_html( nightshade_compact_number( $nightshade_views ) ); ?></span>
			<?php endif; ?>
		</div>
	</div>
</article>
