<?php
/**
 * The header search form.
 */

defined( 'ABSPATH' ) || exit;

$nightshade_field_id = wp_unique_id( 'nightshade-search-' );
?>
<form role="search" method="get" class="flex items-center gap-3" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="hidden md:flex h-control w-rail items-center gap-2 px-3 rounded-card bg-carbon border border-iron focus-within:border-steel focus-within:bg-graphite" for="<?php echo esc_attr( $nightshade_field_id ); ?>">
		<span class="sr-only"><?php esc_html_e( 'Search', 'nightshade' ); ?></span>
		<i class="fa-solid fa-magnifying-glass text-meta text-smoke" aria-hidden="true"></i>
		<input
			type="search"
			id="<?php echo esc_attr( $nightshade_field_id ); ?>"
			name="s"
			value="<?php echo esc_attr( get_search_query() ); ?>"
			placeholder="<?php esc_attr_e( 'filter — title, tag, category', 'nightshade' ); ?>"
			class="w-full bg-transparent outline-none text-ui placeholder:text-fog"
		>
		<span class="font-mono text-label border border-iron rounded-tag px-1 text-fog" aria-hidden="true">/</span>
	</label>
	<button type="submit" class="h-control px-4 rounded-card bg-azure-deep text-white font-semibold text-ui flex items-center justify-center gap-1.5 leading-none hover:shadow-[0_0_16px_rgb(var(--azure)/0.4)]">
		<i class="fa-solid fa-magnifying-glass text-meta" aria-hidden="true"></i><span class="leading-none"><?php esc_html_e( 'Search', 'nightshade' ); ?></span>
	</button>
</form>
