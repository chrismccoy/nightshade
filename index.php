<?php
/**
 * Main index
 */

defined( 'ABSPATH' ) || exit;

get_header();

$nightshade_mode   = nightshade_get_site_mode();
$nightshade_labels = [
	'video'   => __( 'Videos', 'nightshade' ),
	'gallery' => __( 'Galleries', 'nightshade' ),
	'mix'     => __( 'Index', 'nightshade' ),
];
$nightshade_hero  = nightshade_opt( 'nightshade_hero_title', '' );
$nightshade_intro = nightshade_opt( 'nightshade_hero_text', '' );
?>
<div class="px-5 md:px-7 pt-7 pb-4">
	<p class="text-eyebrow font-semibold tracking-label uppercase text-azure">
		<?php
		printf(
			esc_html__( 'Home / %s', 'nightshade' ),
			esc_html( $nightshade_labels[ $nightshade_mode ] ?? $nightshade_labels['mix'] )
		);
		?>
	</p>
	<h1 class="mt-2 text-title-index md:text-title-index-lg font-black tracking-display leading-index text-white">
		<?php echo '' !== $nightshade_hero ? esc_html( $nightshade_hero ) : esc_html( get_bloginfo( 'name' ) ); ?><span class="text-azure">_</span>
	</h1>
	<?php if ( '' !== trim( (string) $nightshade_intro ) ) : ?>
		<p class="mt-3 max-w-intro text-ui text-bone leading-intro"><?php echo wp_kses_post( $nightshade_intro ); ?></p>
	<?php endif; ?>
</div>

<?php
get_template_part( 'template-parts/loop' );

get_footer();
