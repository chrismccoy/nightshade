<?php
/**
 * Sticky bottom navigation.
 */

defined( 'ABSPATH' ) || exit;

if ( ! has_nav_menu( 'footer_sticky_mobile' ) && ! has_nav_menu( 'footer_sticky_desktop' ) ) {
	return;
}
?>
<nav aria-label="<?php esc_attr_e( 'Bottom navigation', 'nightshade' ); ?>" class="fixed bottom-0 inset-x-0 z-bar border-t border-iron bg-void/95 backdrop-blur-xl">
	<div class="max-w-container mx-auto">
		<div class="flex md:grid md:grid-cols-6 items-stretch overflow-x-auto scrollbar-hide">
			<button type="button" id="bottomMenuBtn" aria-label="<?php esc_attr_e( 'Open menu', 'nightshade' ); ?>" aria-controls="sidebar" class="bottom-item lg:hidden flex-1 md:flex-none flex flex-col items-center justify-center gap-1 px-3 py-2.5 min-w-navitem md:min-w-0 text-smoke hover:text-paper hover:bg-carbon transition">
				<i id="bottomMenuIcon" class="fa-solid fa-bars text-navicon leading-none"></i>
				<span class="text-navlabel font-medium leading-none tracking-wide"><?php esc_html_e( 'Menu', 'nightshade' ); ?></span>
			</button>

			<?php if ( has_nav_menu( 'footer_sticky_mobile' ) ) : ?>
				<div class="contents md:hidden">
					<?php
					wp_nav_menu(
						[
							'theme_location'   => 'footer_sticky_mobile',
							'container'        => false,
							'items_wrap'       => '%3$s',
							'depth'            => 1,
							'fallback_cb'      => false,
							'walker'           => new Nightshade_Walker_Nav(),
							'nightshade_style' => 'footer',
						]
					);
					?>
				</div>
			<?php endif; ?>

			<?php if ( has_nav_menu( 'footer_sticky_desktop' ) ) : ?>
				<div class="hidden md:contents">
					<?php
					wp_nav_menu(
						[
							'theme_location'   => 'footer_sticky_desktop',
							'container'        => false,
							'items_wrap'       => '%3$s',
							'depth'            => 1,
							'fallback_cb'      => false,
							'walker'           => new Nightshade_Walker_Nav(),
							'nightshade_style' => 'footer',
						]
					);
					?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</nav>
