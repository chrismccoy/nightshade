<?php
/**
 * 404 not found.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$nightshade_search_id = wp_unique_id( 'nightshade-404-search-' );
$nightshade_tags      = get_tags(
	[
		'orderby'    => 'count',
		'order'      => 'DESC',
		'number'     => 10,
		'hide_empty' => true,
	]
);
?>
<div class="px-5 md:px-7 pt-10 md:pt-16 pb-6">
	<p class="font-mono text-eyebrow uppercase tracking-label text-smoke"><?php esc_html_e( 'Error', 'nightshade' ); ?></p>
	<h1 class="mt-2 font-mono text-error md:text-error-lg font-bold leading-flat tracking-code text-white">404<span class="text-azure">_</span></h1>
	<p class="mt-5 max-w-[52ch] text-lead leading-snug font-medium text-white"><?php esc_html_e( 'That page is not here.', 'nightshade' ); ?></p>
	<p class="mt-2 max-w-[60ch] text-body leading-comment text-bone"><?php esc_html_e( 'It may have been moved, or the address may be mistyped. Search below, or start again from the index.', 'nightshade' ); ?></p>

	<form role="search" method="get" class="mt-6 max-w-searchbox" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label for="<?php echo esc_attr( $nightshade_search_id ); ?>" class="block mb-1.5 font-mono text-label uppercase tracking-label text-fog"><?php esc_html_e( 'Search the index', 'nightshade' ); ?></label>
		<div class="flex gap-2">
			<div class="flex-1 h-field flex items-center gap-2 px-3 rounded-card bg-carbon border border-iron focus-within:border-steel focus-within:bg-graphite">
				<i class="fa-solid fa-magnifying-glass text-meta text-smoke" aria-hidden="true"></i>
				<input id="<?php echo esc_attr( $nightshade_search_id ); ?>" name="s" type="search" placeholder="<?php esc_attr_e( 'title, tag, category', 'nightshade' ); ?>" class="w-full bg-transparent outline-none text-card text-paper placeholder:text-smoke/70">
			</div>
			<button type="submit" class="h-field px-5 rounded-card bg-azure-deep text-white font-semibold text-ui flex items-center gap-2 leading-none hover:shadow-[0_0_16px_rgb(var(--azure)/0.4)]"><?php esc_html_e( 'Search', 'nightshade' ); ?> <i class="fa-solid fa-arrow-right text-meta" aria-hidden="true"></i></button>
		</div>
	</form>

	<div class="mt-5 flex flex-wrap gap-2">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="h-control-lg px-5 rounded-card border border-iron bg-carbon text-ui font-medium text-paper hover:border-steel hover:bg-graphite flex items-center gap-2 leading-none"><i class="fa-solid fa-house text-meta" aria-hidden="true"></i> <?php esc_html_e( 'Back to the index', 'nightshade' ); ?></a>
	</div>

	<?php if ( ! empty( $nightshade_tags ) ) : ?>
		<div class="mt-8">
			<p class="font-mono text-label uppercase tracking-label text-fog"><?php esc_html_e( 'Popular tags', 'nightshade' ); ?></p>
			<div class="mt-3 flex flex-wrap gap-1.5">
				<?php foreach ( $nightshade_tags as $nightshade_tag ) : ?>
					<a href="<?php echo esc_url( get_tag_link( $nightshade_tag->term_id ) ); ?>" class="px-2.5 py-1 rounded-tag bg-void border border-iron text-meta font-mono text-bone hover:border-azure hover:text-azure transition">#<?php echo esc_html( $nightshade_tag->name ); ?></a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</div>

<?php
get_footer();
