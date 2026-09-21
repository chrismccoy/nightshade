<?php
/**
 * Template Name: Tags A–Z
 */

defined( 'ABSPATH' ) || exit;

get_header();

$nightshade_tags = get_transient( 'nightshade_tags_az' );
if ( false === $nightshade_tags ) {
	$nightshade_terms = get_tags(
		[
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
			'number'     => max( 1, (int) apply_filters( 'nightshade_tags_az_limit', 2000 ) ),
		]
	);

	$nightshade_tags = [];
	foreach ( $nightshade_terms as $nightshade_term ) {
		$nightshade_link = get_tag_link( $nightshade_term->term_id );

		$nightshade_tags[] = (object) [
			'name'  => (string) $nightshade_term->name,
			'count' => (int) $nightshade_term->count,
			'link'  => is_wp_error( $nightshade_link ) ? '' : (string) $nightshade_link,
		];
	}

	set_transient( 'nightshade_tags_az', $nightshade_tags, DAY_IN_SECONDS );
}

$nightshade_groups = [];
foreach ( $nightshade_tags as $nightshade_tag ) {
	$nightshade_letter = strtoupper( mb_substr( $nightshade_tag->name, 0, 1 ) );
	if ( ! ctype_alpha( $nightshade_letter ) ) {
		$nightshade_letter = '#';
	}
	$nightshade_groups[ $nightshade_letter ][] = $nightshade_tag;
}
ksort( $nightshade_groups );

$nightshade_az_idle   = 'border border-iron bg-carbon text-smoke hover:text-azure hover:border-cobalt hover:bg-cobalt-ink transition';
$nightshade_az_active = 'bg-azure-deep text-white';
?>
<div class="px-5 md:px-7 pt-7 pb-4">
	<p class="text-eyebrow font-semibold tracking-label uppercase text-azure"><?php esc_html_e( 'Index', 'nightshade' ); ?></p>
	<h1 class="mt-2 text-title-index md:text-title-index-lg font-black tracking-display leading-index text-white"><?php the_title(); ?><span class="text-azure">_</span></h1>
</div>

<?php if ( ! empty( $nightshade_groups ) ) : ?>
	<div class="sticky top-header z-sticky bg-void/90 backdrop-blur-xl border-y border-iron px-5 md:px-7 py-3">
		<div class="flex flex-wrap gap-1.5">
			<button type="button" data-letter="all" class="az-btn shrink-0 h-8 px-3 uppercase tracking-[0.08em] rounded-card font-mono text-[11px] leading-none <?php echo esc_attr( $nightshade_az_active ); ?>"><?php esc_html_e( 'All', 'nightshade' ); ?></button>
			<?php foreach ( array_keys( $nightshade_groups ) as $nightshade_letter ) : ?>
				<button type="button" data-letter="<?php echo esc_attr( $nightshade_letter ); ?>" class="az-btn shrink-0 w-8 h-8 rounded-card font-mono text-[11px] leading-none <?php echo esc_attr( $nightshade_az_idle ); ?>"><?php echo esc_html( $nightshade_letter ); ?></button>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="px-5 md:px-7 py-6">
		<?php foreach ( $nightshade_groups as $nightshade_letter => $nightshade_letter_tags ) : ?>
			<div data-section="<?php echo esc_attr( $nightshade_letter ); ?>" class="mt-8 first:mt-0">
				<h2 class="font-mono text-section text-white"><?php echo esc_html( $nightshade_letter ); ?></h2>
				<div class="mt-3 flex flex-wrap gap-1.5">
					<?php foreach ( $nightshade_letter_tags as $nightshade_tag ) : ?>
						<a href="<?php echo esc_url( $nightshade_tag->link ); ?>" class="px-2.5 py-1 rounded-tag bg-void border border-iron text-meta font-mono text-bone hover:border-azure hover:text-azure transition">#<?php echo esc_html( $nightshade_tag->name ); ?><span class="ml-1 text-label text-smoke/70"><?php echo esc_html( (string) $nightshade_tag->count ); ?></span></a>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
<?php else : ?>
	<div class="px-5 md:px-7 py-10"><p class="text-ui text-smoke"><?php esc_html_e( 'No tags yet.', 'nightshade' ); ?></p></div>
<?php endif; ?>

<?php
get_footer();
