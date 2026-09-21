<?php
/**
 * Category archive
 */

defined( 'ABSPATH' ) || exit;

get_header();

$nightshade_term  = get_queried_object();
$nightshade_image = $nightshade_term ? nightshade_get_term_image( $nightshade_term->term_id, 'nightshade-feature', [ 'class' => 'w-full h-full object-cover' ] ) : '';
?>
<?php if ( '' !== $nightshade_image ) : ?>
	<div class="px-5 md:px-7 pt-5">
		<div class="aspect-feature rounded-card overflow-hidden border border-iron bg-void">
			<?php echo wp_kses_post( $nightshade_image ); ?>
		</div>
	</div>
<?php endif; ?>

<?php
global $wp_query;
$nightshade_found = (int) $wp_query->found_posts;

get_template_part(
	'template-parts/archive-hero',
	null,
	[
		'eyebrow' => __( 'Category', 'nightshade' ),
		'title'   => single_cat_title( '', false ),
		'intro'   => nightshade_term_description_enabled() ? category_description() : '',
		'meta'    => sprintf(
			_n( '%s post', '%s posts', $nightshade_found, 'nightshade' ),
			number_format_i18n( $nightshade_found )
		),
	]
);

get_template_part( 'template-parts/loop' );

get_footer();
