<?php
/**
 * The footer
 */

defined( 'ABSPATH' ) || exit;

$nightshade_copyright = nightshade_opt( 'nightshade_copyright', '' );
if ( '' === trim( (string) $nightshade_copyright ) ) {
	$nightshade_copyright = sprintf(
		esc_html__( '© %1$s %2$s', 'nightshade' ),
		esc_html( wp_date( 'Y' ) ),
		esc_html( get_bloginfo( 'name' ) )
	);
}

$nightshade_social_icons = [
	'x'         => 'fa-brands fa-x-twitter',
	'youtube'   => 'fa-brands fa-youtube',
	'instagram' => 'fa-brands fa-instagram',
	'github'    => 'fa-brands fa-github',
];
?>
	</main>
</div>

<footer class="max-w-container mx-auto border-t border-iron px-5 md:px-6 py-6 flex flex-wrap items-center justify-between gap-4">
	<p class="font-mono text-eyebrow text-smoke"><?php echo wp_kses_post( $nightshade_copyright ); ?></p>

	<div class="flex items-center gap-2">
		<?php
		foreach ( $nightshade_social_icons as $nightshade_key => $nightshade_icon ) :
			$nightshade_url = nightshade_opt( 'nightshade_social_' . $nightshade_key, '' );
			if ( '' === trim( (string) $nightshade_url ) ) {
				continue;
			}
			$nightshade_networks = nightshade_social_networks();
			$nightshade_label    = isset( $nightshade_networks[ $nightshade_key ] ) ? $nightshade_networks[ $nightshade_key ] : $nightshade_key;
			?>
			<a href="<?php echo esc_url( $nightshade_url ); ?>" target="_blank" rel="noopener noreferrer" class="w-avatar-lg h-avatar-lg rounded-tag border border-iron bg-carbon grid place-items-center text-smoke hover:text-azure hover:border-cobalt transition" aria-label="<?php echo esc_attr( $nightshade_label ); ?>">
				<i class="<?php echo esc_attr( $nightshade_icon ); ?> text-railicon"></i>
			</a>
		<?php endforeach; ?>
	</div>
</footer>

<?php get_template_part( 'template-parts/nav/footer-sticky' ); ?>

<button id="nightshade-scroll-top" type="button" aria-label="<?php esc_attr_e( 'Scroll to top', 'nightshade' ); ?>">
	<i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
</button>
<style>
	#nightshade-scroll-top {
		position: fixed;
		right: 1.25rem;
		bottom: 5rem;
		z-index: 60;
		width: 2.75rem;
		height: 2.75rem;
		display: grid;
		place-items: center;
		border-radius: 0.75rem;
		border: 1px solid rgb( var( --iron ) );
		background: rgb( var( --carbon ) );
		color: rgb( var( --smoke ) );
		opacity: 0;
		visibility: hidden;
		pointer-events: none;
		transform: translateY( 0.5rem );
		transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s;
		cursor: pointer;
	}
	#nightshade-scroll-top:hover {
		color: rgb( var( --paper ) );
	}
	#nightshade-scroll-top.is-visible {
		opacity: 1;
		visibility: visible;
		pointer-events: auto;
		transform: translateY( 0 );
	}
	@media ( min-width: 1024px ) {
		#nightshade-scroll-top { bottom: 1.5rem; }
	}
	@media ( prefers-reduced-motion: reduce ) {
		#nightshade-scroll-top { transition: none; transform: none; }
	}
</style>

<?php wp_footer(); ?>
</body>
</html>
