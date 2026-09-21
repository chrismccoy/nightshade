<?php
/**
 * Pagination helper
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build the visible page number window with ellipsis gaps.
 */
function nightshade_pagination_window( $current, $total, $mid = 1 ) {
	$total = (int) $total;
	if ( $total < 1 ) {
		return [];
	}

	$candidates = [ 1, $total ];
	for ( $i = (int) $current - (int) $mid; $i <= (int) $current + (int) $mid; $i++ ) {
		$candidates[] = $i;
	}

	$candidates = array_filter(
		array_unique( $candidates ),
		static function ( $page ) use ( $total ) {
			return $page >= 1 && $page <= $total;
		}
	);
	sort( $candidates );

	$pages = [];
	$last  = 0;

	foreach ( $candidates as $page ) {
		if ( $last && $page - $last > 1 ) {
			$pages[] = 0;
		}
		$pages[] = $page;
		$last    = $page;
	}

	return $pages;
}

/**
 * Output the pagination block for a query.
 */
function nightshade_pagination( $query = null ) {
	if ( ! $query instanceof WP_Query ) {
		$query = $GLOBALS['wp_query'];
	}

	$total = (int) $query->max_num_pages;
	if ( $total < 2 ) {
		return;
	}

	$current  = max( 1, (int) ( get_query_var( 'paged' ) ? get_query_var( 'paged' ) : get_query_var( 'page' ) ) );
	$per_page = (int) $query->get( 'posts_per_page' );
	if ( $per_page < 1 ) {
		$per_page = (int) get_option( 'posts_per_page', 10 );
	}
	$found     = (int) $query->found_posts;
	$row_start = ( ( $current - 1 ) * $per_page ) + 1;
	$row_end   = min( $current * $per_page, $found );
	$mix_range = function_exists( 'nightshade_mix_range' ) ? nightshade_mix_range( $query ) : null;
	if ( $mix_range ) {
		$row_start = $mix_range['start'];
		$row_end   = $mix_range['end'];
	}
	$pad       = max( 2, strlen( (string) $total ) );

	$btn_base   = 'h-control min-w-page px-2.5 rounded-card border font-mono text-meta font-medium leading-none flex items-center justify-center';
	$btn_active = ' bg-azure-deep border-azure text-white';
	$btn_idle   = ' bg-carbon border-iron text-smoke hover:text-paper';
	$edge_btn   = 'h-control px-3.5 rounded-card border border-iron bg-carbon font-mono text-meta text-smoke hover:text-paper leading-none flex items-center justify-center';
	$edge_off   = 'h-control px-3.5 rounded-card border border-iron/60 bg-carbon font-mono text-meta text-smoke/50 leading-none cursor-default flex items-center justify-center';
	?>
	<nav class="border-t border-iron pt-6 flex flex-col md:flex-row items-center justify-between gap-4" aria-label="<?php esc_attr_e( 'Posts pagination', 'nightshade' ); ?>">
		<p class="font-mono text-eyebrow text-smoke">
			<?php
			printf(
				esc_html__( 'PAGE %1$s OF %2$s • ROWS %3$s–%4$s', 'nightshade' ),
				esc_html( str_pad( (string) $current, $pad, '0', STR_PAD_LEFT ) ),
				esc_html( str_pad( (string) $total, $pad, '0', STR_PAD_LEFT ) ),
				esc_html( str_pad( (string) $row_start, 3, '0', STR_PAD_LEFT ) ),
				esc_html( str_pad( (string) $row_end, 3, '0', STR_PAD_LEFT ) )
			);
			?>
		</p>

		<div class="flex items-center gap-2">
			<?php if ( $current > 1 ) : ?>
				<a class="<?php echo esc_attr( $edge_btn ); ?>" href="<?php echo esc_url( get_pagenum_link( $current - 1 ) ); ?>" rel="prev">‹ <?php esc_html_e( 'PREV', 'nightshade' ); ?></a>
			<?php else : ?>
				<span class="<?php echo esc_attr( $edge_off ); ?>" aria-hidden="true">‹ <?php esc_html_e( 'PREV', 'nightshade' ); ?></span>
			<?php endif; ?>

			<div class="flex items-center gap-1.5">
				<?php foreach ( nightshade_pagination_window( $current, $total ) as $page ) : ?>
					<?php if ( 0 === $page ) : ?>
						<span class="h-control min-w-page px-2.5 font-mono text-meta text-smoke/60 flex items-center justify-center" aria-hidden="true">…</span>
					<?php elseif ( $page === $current ) : ?>
						<span class="<?php echo esc_attr( $btn_base . $btn_active ); ?>" aria-current="page"><?php echo esc_html( str_pad( (string) $page, $pad, '0', STR_PAD_LEFT ) ); ?></span>
					<?php else : ?>
						<a class="<?php echo esc_attr( $btn_base . $btn_idle ); ?>" href="<?php echo esc_url( get_pagenum_link( $page ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Go to page %d', 'nightshade' ), $page ) ); ?>"><?php echo esc_html( str_pad( (string) $page, $pad, '0', STR_PAD_LEFT ) ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>

			<?php if ( $current < $total ) : ?>
				<a class="<?php echo esc_attr( $edge_btn ); ?>" href="<?php echo esc_url( get_pagenum_link( $current + 1 ) ); ?>" rel="next"><?php esc_html_e( 'NEXT', 'nightshade' ); ?> ›</a>
			<?php else : ?>
				<span class="<?php echo esc_attr( $edge_off ); ?>" aria-hidden="true"><?php esc_html_e( 'NEXT', 'nightshade' ); ?> ›</span>
			<?php endif; ?>
		</div>

		<div class="font-mono text-eyebrow text-smoke flex items-center gap-2">
			<span class="w-2 h-2 rounded-full bg-azure"></span> <?php esc_html_e( 'OPERATIONAL', 'nightshade' ); ?>
		</div>
	</nav>
	<?php
}
