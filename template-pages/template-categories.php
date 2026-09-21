<?php
/**
 * Template Name: Categories
 */

defined( 'ABSPATH' ) || exit;

get_header();

$nightshade_categories = get_categories(
	[
		'orderby'    => 'name',
		'order'      => 'ASC',
		'hide_empty' => true,
		'number'     => max( 1, (int) apply_filters( 'nightshade_categories_page_limit', 500 ) ),
	]
);
?>
<div class="px-5 md:px-7 pt-7 pb-4">
	<p class="text-eyebrow font-semibold tracking-label uppercase text-azure"><?php esc_html_e( 'Browse', 'nightshade' ); ?></p>
	<h1 class="mt-2 text-title-index md:text-title-index-lg font-black tracking-display leading-index text-white"><?php the_title(); ?><span class="text-azure">_</span></h1>
	<?php if ( '' !== trim( get_the_content() ) ) : ?>
		<div class="entry mt-3 max-w-intro text-ui text-bone leading-intro"><?php the_content(); ?></div>
	<?php endif; ?>
</div>

<div class="px-3 md:px-5 pb-8">
	<?php if ( ! empty( $nightshade_categories ) ) : ?>
		<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
			<?php foreach ( $nightshade_categories as $nightshade_category ) : ?>
				<a href="<?php echo esc_url( get_category_link( $nightshade_category->term_id ) ); ?>" class="group rounded-card bg-carbon border border-iron overflow-hidden hover:border-steel hover:bg-graphite transition block">
					<div class="aspect-card relative bg-void overflow-hidden">
						<?php
						$nightshade_image = nightshade_get_term_image( $nightshade_category->term_id, 'nightshade-card', [ 'class' => 'w-full h-full object-cover group-hover:scale-[1.02] transition duration-image', 'loading' => 'lazy' ] );
						if ( '' !== $nightshade_image ) :
							echo wp_kses_post( $nightshade_image );
						else :
							?>
							<div class="w-full h-full grid place-items-center text-iron"><i class="<?php echo esc_attr( nightshade_get_term_icon( $nightshade_category->term_id, 'fa-solid fa-border-all' ) ); ?> text-title"></i></div>
						<?php endif; ?>
						<span class="absolute bottom-2 left-2 z-overlay font-mono text-eyebrow px-2 py-1 rounded-tag bg-badge text-white border border-hairline"><?php echo esc_html( str_pad( (string) $nightshade_category->count, 2, '0', STR_PAD_LEFT ) ); ?></span>
					</div>
					<div class="p-3">
						<h3 class="text-meta font-semibold leading-card text-white line-clamp-1 group-hover:text-azure transition"><?php echo esc_html( $nightshade_category->name ); ?></h3>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<p class="px-2 text-ui text-smoke"><?php esc_html_e( 'No categories yet.', 'nightshade' ); ?></p>
	<?php endif; ?>
</div>

<?php
get_footer();
