<?php
/**
 * The header
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> data-theme="<?php echo esc_attr( nightshade_get_color_scheme() ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>

<body <?php body_class( 'font-inter bg-void text-paper antialiased pb-bar lg:pb-bar' ); ?>>
<?php wp_body_open(); ?>
<?php if ( is_singular() ) : ?>
<div id="progress" class="fixed top-header inset-x-0 h-[2px] bg-azure z-drawer origin-left" style="width:0"></div>
<?php endif; ?>

<a class="sr-only focus:not-sr-only focus:absolute focus:z-lightbox focus:top-2 focus:left-2 focus:h-control focus:px-4 focus:rounded-card focus:bg-azure-deep focus:text-white focus:grid focus:place-items-center" href="#primary">
	<?php esc_html_e( 'Skip to content', 'nightshade' ); ?>
</a>

<header class="sticky top-0 z-header h-header border-b border-iron bg-void/90 backdrop-blur-xl flex items-center px-5 md:px-6">
	<div class="flex items-center gap-3 lg:gap-8">
		<button id="menuBtn" type="button" aria-label="<?php esc_attr_e( 'Open menu', 'nightshade' ); ?>" aria-controls="sidebar" aria-expanded="false" class="lg:hidden w-9 h-control -ml-1 rounded-card border border-iron bg-carbon text-paper grid place-items-center hover:border-steel hover:text-azure transition">
			<i id="menuIcon" class="fa-solid fa-bars text-card"></i>
		</button>

		<?php if ( has_custom_logo() ) : ?>
			<span class="flex items-center"><?php the_custom_logo(); ?></span>
		<?php else : ?>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center gap-2.5 group">
				<div class="w-8 h-control-sm rounded-tag bg-azure-deep grid place-items-center text-white font-black text-ui leading-none group-hover:shadow-[0_0_12px_rgb(var(--azure)/0.5)] transition"><?php echo esc_html( strtoupper( mb_substr( get_bloginfo( 'name' ), 0, 1 ) ) ); ?></div>
				<span class="font-semibold tracking-tight text-body group-hover:text-white"><?php echo esc_html( get_bloginfo( 'name' ) ); ?><span class="text-azure">.</span></span>
			</a>
		<?php endif; ?>

		<?php if ( has_nav_menu( 'top_primary' ) ) : ?>
			<nav aria-label="<?php esc_attr_e( 'Primary', 'nightshade' ); ?>" class="hidden lg:flex items-center gap-6 text-ui font-medium text-smoke">
				<?php
				wp_nav_menu(
					[
						'theme_location'  => 'top_primary',
						'container'       => false,
						'items_wrap'      => '%3$s',
						'depth'           => 1,
						'fallback_cb'     => false,
						'walker'          => new Nightshade_Walker_Nav(),
						'nightshade_style' => 'top',
					]
				);
				?>
			</nav>
		<?php endif; ?>
	</div>

	<div class="ml-auto flex items-center gap-3">
		<?php get_search_form(); ?>
	</div>
</header>

<div class="max-w-container mx-auto flex items-start">
	<?php get_sidebar(); ?>

	<main id="primary" tabindex="-1" class="flex-1 min-w-0 pb-10">
		<?php get_template_part( 'template-parts/nav/partner-chips' ); ?>
