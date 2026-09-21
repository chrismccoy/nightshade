<?php
/**
 * Shared listing loop.
 */

defined( 'ABSPATH' ) || exit;

$nightshade_mode   = nightshade_get_site_mode();
$nightshade_has_ad = nightshade_resolve_sponsor_id( 'index' ) > 0;

if ( ! have_posts() ) {
	get_template_part( 'template-parts/content-none' );
	return;
}

nightshade_prime_post_authors( $GLOBALS['wp_query']->posts );

$nightshade_render_card = static function ( $post_id, $variant, $index ) {
	global $post;
	$post = get_post( $post_id );
	setup_postdata( $post );
	get_template_part( 'template-parts/cards/card', $variant, [ 'index' => $index ] );
};
?>
<div class="px-3 md:px-5 pt-6 pb-4">
	<?php if ( 'mix' === $nightshade_mode ) : ?>
		<?php
		$nightshade_videos = [];
		$nightshade_others = [];
		while ( have_posts() ) :
			the_post();
			if ( has_post_format( 'video' ) ) {
				$nightshade_videos[] = get_the_ID();
			} else {
				$nightshade_others[] = get_the_ID();
			}
		endwhile;

		$nightshade_vchunks = array_chunk( $nightshade_videos, NIGHTSHADE_MIX_VIDEO_ROW );
		$nightshade_gchunks = array_chunk( $nightshade_others, NIGHTSHADE_MIX_OTHER_ROW );
		$nightshade_blocks  = max( count( $nightshade_vchunks ), count( $nightshade_gchunks ) );
		$nightshade_n       = 0;

		for ( $nightshade_b = 0; $nightshade_b < $nightshade_blocks; $nightshade_b++ ) :
			if ( isset( $nightshade_vchunks[ $nightshade_b ] ) ) :
				?>
				<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 <?php echo $nightshade_b > 0 ? 'mt-8' : ''; ?>">
					<?php
					foreach ( $nightshade_vchunks[ $nightshade_b ] as $nightshade_pid ) {
						$nightshade_render_card( $nightshade_pid, 'video', ++$nightshade_n );
					}
					?>
				</div>
				<?php
			endif;

			if ( isset( $nightshade_gchunks[ $nightshade_b ] ) ) :
				?>
				<section class="mt-8">
					<div class="flex items-center justify-between px-1 pb-3">
						<p class="text-eyebrow font-semibold tracking-label uppercase text-azure"><?php esc_html_e( 'Galleries', 'nightshade' ); ?></p>
					</div>
					<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
						<?php
						foreach ( $nightshade_gchunks[ $nightshade_b ] as $nightshade_pid ) {
							$nightshade_render_card( $nightshade_pid, 'image', ++$nightshade_n );
						}
						?>
					</div>
				</section>
				<?php
			endif;

			if ( $nightshade_has_ad && $nightshade_b < $nightshade_blocks - 1 ) :
				nightshade_render_ad( 'index' );
			endif;
		endfor;

		wp_reset_postdata();
		?>
	<?php else : ?>
		<?php
		$nightshade_is_video = ( 'video' === $nightshade_mode );
		$nightshade_grid     = $nightshade_is_video
			? 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4'
			: 'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3';
		$nightshade_per_row  = $nightshade_is_video ? 4 : 6;
		?>
		<div class="<?php echo esc_attr( $nightshade_grid ); ?>">
			<?php
			$nightshade_i = 0;
			while ( have_posts() ) :
				the_post();
				$nightshade_i++;

				get_template_part(
					'template-parts/cards/card',
					$nightshade_is_video ? 'video' : 'image',
					[ 'index' => $nightshade_i ]
				);

				$nightshade_more = ( $GLOBALS['wp_query']->current_post + 1 ) < $GLOBALS['wp_query']->post_count;
				if ( $nightshade_has_ad && $nightshade_more && 0 === $nightshade_i % $nightshade_per_row ) :
					nightshade_render_ad( 'index' );
				endif;
			endwhile;
			?>
		</div>
	<?php endif; ?>

	<div class="mt-8 mb-10">
		<?php get_template_part( 'template-parts/pagination' ); ?>
	</div>
</div>
