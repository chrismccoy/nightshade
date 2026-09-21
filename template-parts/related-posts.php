<?php
/**
 * Related posts
 */

defined( 'ABSPATH' ) || exit;

$nightshade_related = nightshade_get_related_posts( get_the_ID(), 4 );

if ( empty( $nightshade_related ) ) {
	return;
}
?>
<section class="mt-12">
	<h2 class="text-section font-black tracking-tighter text-white border-t border-iron pt-6"><?php esc_html_e( 'Related', 'nightshade' ); ?></h2>

	<div class="mt-5 grid grid-cols-2 lg:grid-cols-4 gap-4">
		<?php
		$nightshade_mode    = nightshade_get_site_mode();
		$nightshade_variant = ( 'gallery' === $nightshade_mode ) ? 'image' : 'video';

		foreach ( $nightshade_related as $nightshade_post ) :
			$GLOBALS['post'] = $nightshade_post;
			setup_postdata( $nightshade_post );

			get_template_part( 'template-parts/cards/card', $nightshade_variant );
		endforeach;
		wp_reset_postdata();
		?>
	</div>
</section>
