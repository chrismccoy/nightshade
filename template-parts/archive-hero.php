<?php
/**
 * Archive hero card, shared by archive / category / tag / search.
 */

defined( 'ABSPATH' ) || exit;

$nightshade_hero = wp_parse_args(
	$args,
	[
		'eyebrow' => '',
		'prefix'  => '',
		'title'   => '',
		'crumb'   => '',
		'intro'   => '',
		'meta'    => '',
	]
);

$nightshade_crumb = '' !== $nightshade_hero['crumb']
	? $nightshade_hero['crumb']
	: $nightshade_hero['prefix'] . $nightshade_hero['title'];
?>
<div class="px-3 md:px-5 pt-5 pb-6">
	<div class="rounded-card border border-iron bg-carbon p-5 md:p-7">
		<nav class="flex items-center gap-2 font-mono text-meta text-smoke mb-4" aria-label="<?php esc_attr_e( 'Breadcrumb', 'nightshade' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:text-azure"><?php esc_html_e( 'index', 'nightshade' ); ?></a>
			<span class="text-iron">/</span>
			<span class="text-fog"><?php echo esc_html( $nightshade_crumb ); ?></span>
		</nav>
		<?php if ( '' !== $nightshade_hero['eyebrow'] ) : ?>
			<p class="text-eyebrow font-semibold tracking-label uppercase text-azure"><?php echo esc_html( $nightshade_hero['eyebrow'] ); ?></p>
		<?php endif; ?>
		<h1 class="mt-2 text-title md:text-title-hero font-black tracking-display leading-display text-white"><?php echo esc_html( $nightshade_hero['prefix'] . $nightshade_hero['title'] ); ?><span class="text-azure">_</span></h1>
		<?php if ( '' !== trim( wp_strip_all_tags( (string) $nightshade_hero['intro'] ) ) ) : ?>
			<div class="mt-2 max-w-intro text-card leading-intro text-bone"><?php echo wp_kses_post( $nightshade_hero['intro'] ); ?></div>
		<?php endif; ?>
		<?php if ( '' !== trim( wp_strip_all_tags( (string) $nightshade_hero['meta'] ) ) ) : ?>
			<p class="mt-3 font-mono text-eyebrow text-smoke"><?php echo wp_kses_post( $nightshade_hero['meta'] ); ?></p>
		<?php endif; ?>
	</div>
</div>
