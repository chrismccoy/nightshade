<?php
/**
 * The left sidebar
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="sidebarBackdrop" class="fixed inset-0 top-header z-header bg-scrim backdrop-blur-sm hidden lg:hidden"></div>

<aside id="sidebar" class="fixed lg:sticky top-header left-0 z-drawer w-rail shrink-0 h-[calc(100dvh-var(--h-header))] lg:h-[calc(100vh-var(--h-header))] bg-void border-r border-iron flex flex-col overflow-auto scrollbar-hide pb-bar lg:pb-0 -translate-x-full lg:translate-x-0 transition-transform duration-ui will-change-transform" aria-label="<?php esc_attr_e( 'Sidebar', 'nightshade' ); ?>">

	<?php if ( has_nav_menu( 'sidebar_primary' ) ) : ?>
		<div class="p-4 pt-6">
			<p class="px-3 mb-3 text-eyebrow tracking-label uppercase font-semibold text-fog"><?php esc_html_e( 'Navigation', 'nightshade' ); ?></p>
			<nav aria-label="<?php esc_attr_e( 'Browse', 'nightshade' ); ?>" class="space-y-1 font-mono text-meta">
				<?php
				wp_nav_menu(
					[
						'theme_location'   => 'sidebar_primary',
						'container'        => false,
						'items_wrap'       => '%3$s',
						'depth'            => 1,
						'fallback_cb'      => false,
						'walker'           => new Nightshade_Walker_Nav(),
						'nightshade_style' => 'sidebar',
					]
				);
				?>
			</nav>
			<div class="mt-5 h-px bg-iron"></div>
		</div>
	<?php endif; ?>

	<?php
	if ( is_active_sidebar( 'sidebar-main' ) ) {
		dynamic_sidebar( 'sidebar-main' );
	}
	?>

	<?php if ( has_nav_menu( 'sites_we_like' ) ) : ?>
		<div class="p-4">
			<p class="px-3 mb-3 text-eyebrow tracking-label uppercase font-semibold text-fog"><?php esc_html_e( 'Sites we like', 'nightshade' ); ?></p>
			<nav aria-label="<?php esc_attr_e( 'Sites we like', 'nightshade' ); ?>" class="space-y-1.5">
				<?php
				wp_nav_menu(
					[
						'theme_location'   => 'sites_we_like',
						'container'        => false,
						'items_wrap'       => '%3$s',
						'depth'            => 1,
						'fallback_cb'      => false,
						'walker'           => new Nightshade_Walker_Nav(),
						'nightshade_style' => 'sites',
					]
				);
				?>
			</nav>
		</div>
	<?php endif; ?>
</aside>
