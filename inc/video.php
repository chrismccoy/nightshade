<?php
/**
 * Custom markup for the WordPress [video] shortcode.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build the theme's video player from the shortcode attributes.
 */
function nightshade_video_player( $output, $atts, $video, $post_id, $library ) {
	$source_keys = [ 'src', 'mp4', 'm4v', 'webm', 'ogv', 'flv' ];
	$sources     = '';
	$mime_types  = wp_get_mime_types(); // Filtered, ~80 entries: built once, not per source.
	foreach ( $source_keys as $key ) {
		if ( empty( $atts[ $key ] ) ) {
			continue;
		}
		$url  = $atts[ $key ];
		$type = wp_check_filetype( $url, $mime_types );
		$mime = ! empty( $type['type'] ) ? $type['type'] : '';
		$sources .= sprintf(
			'<source src="%1$s"%2$s>',
			esc_url( $url ),
			$mime ? ' type="' . esc_attr( $mime ) . '"' : ''
		);
	}

	if ( '' === $sources ) {
		return $output;
	}

	$poster = ! empty( $atts['poster'] ) ? $atts['poster'] : get_the_post_thumbnail_url( $post_id, 'nightshade-feature' );
	$loop   = ! empty( $atts['loop'] ) ? ' loop' : '';

	ob_start();
	?>
	<div class="nightshade-player mt-1">
		<div id="player" class="relative aspect-card bg-void group overflow-hidden rounded-card">
			<video
				id="nsVideo"
				class="w-full h-full object-cover"
				playsinline
				preload="metadata"
				<?php echo $poster ? 'poster="' . esc_url( $poster ) . '"' : ''; ?>
				<?php echo $loop; ?>
			>
				<?php echo $sources; ?>
			</video>
			<button id="playBtn" type="button" class="absolute inset-0 grid place-items-center" aria-label="<?php esc_attr_e( 'Play video', 'nightshade' ); ?>">
				<span class="w-[72px] h-[72px] rounded-full bg-azure-deep text-white grid place-items-center shadow-[0_0_40px_rgb(var(--azure)/0.25)] group-hover:shadow-[0_0_60px_rgb(var(--azure)/0.45)] transition">
					<i class="fa-solid fa-play text-play ml-1"></i>
				</span>
			</button>
		</div>
		<div class="mt-3 flex items-center gap-3">
			<button id="playSmall" type="button" class="w-8 h-control-sm rounded-card bg-azure-deep text-white grid place-items-center shrink-0" aria-label="<?php esc_attr_e( 'Play', 'nightshade' ); ?>">
				<i class="fa-solid fa-play text-eyebrow ml-0.5"></i>
			</button>
			<div id="scrub" class="relative flex-1 h-1.5 rounded-pill overflow-hidden bg-iron cursor-pointer" role="slider" aria-label="<?php esc_attr_e( 'Seek', 'nightshade' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" tabindex="0">
				<div id="scrubFill" class="absolute inset-y-0 left-0 bg-azure" style="width:0%"></div>
			</div>
			<span id="chapNow" class="font-mono text-eyebrow text-smoke tabular-nums shrink-0">0:00</span>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_filter( 'wp_video_shortcode', 'nightshade_video_player', 10, 5 );
