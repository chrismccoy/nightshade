<?php
/**
 * Partner chips row at the top of the main column.
 */

defined( 'ABSPATH' ) || exit;

if ( ! has_nav_menu( 'partner_chips' ) ) {
	return;
}
?>
<div class="px-3 md:px-5 pt-5">
	<div class="flex items-center gap-2 overflow-x-auto scrollbar-hide">
		<span class="shrink-0 font-mono text-label uppercase tracking-label text-fog pr-1"><?php esc_html_e( 'Partners', 'nightshade' ); ?></span>
		<?php
		wp_nav_menu(
			[
				'theme_location'   => 'partner_chips',
				'container'        => false,
				'items_wrap'       => '%3$s',
				'depth'            => 1,
				'fallback_cb'      => false,
				'walker'           => new Nightshade_Walker_Nav(),
				'nightshade_style' => 'chips',
			]
		);
		?>
	</div>
</div>
