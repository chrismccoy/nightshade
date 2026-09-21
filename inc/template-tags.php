<?php
/**
 * Template tags functions that echo complete markup blocks.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'nightshade_breadcrumbs' ) ) :
	/**
	 * Breadcrumb trail: index / primary category / current.
	 */
	function nightshade_breadcrumbs() {
		echo '<nav class="flex items-center gap-2 font-mono text-meta text-smoke" aria-label="' . esc_attr__( 'Breadcrumb', 'nightshade' ) . '">';
		echo '<a href="' . esc_url( home_url( '/' ) ) . '" class="hover:text-azure">' . esc_html__( 'index', 'nightshade' ) . '</a>';

		$categories = get_the_category();
		if ( ! empty( $categories ) ) {
			$primary = $categories[0];
			echo '<span class="text-iron">/</span>';
			echo '<a href="' . esc_url( get_category_link( $primary->term_id ) ) . '" class="hover:text-azure">' . esc_html( $primary->slug ) . '</a>';
		}

		echo '<span class="text-iron">/</span>';
		echo '<span class="text-fog">' . esc_html( get_the_title() ) . '</span>';
		echo '</nav>';
	}
endif;

if ( ! function_exists( 'nightshade_posted_on' ) ) :
	/**
	 * The single-post meta row: author, date, reading time, comments, category, like count.
	 */
	function nightshade_posted_on() {
		$author_id = (int) get_the_author_meta( 'ID' );
		?>
		<div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 font-mono text-meta text-smoke">
			<a href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>" class="flex items-center gap-2 text-paper hover:text-azure leading-none">
				<?php echo get_avatar( $author_id, 40, '', '', [ 'class' => 'w-avatar h-avatar rounded-full border border-iron' ] ); ?>
				<?php echo esc_html( get_the_author() ); ?>
			</a>
			<span class="w-px h-3 bg-iron"></span>
			<a href="<?php echo esc_url( get_day_link( (int) get_the_time( 'Y' ), (int) get_the_time( 'm' ), (int) get_the_time( 'd' ) ) ); ?>" class="flex items-center gap-1.5 hover:text-paper leading-none">
				<i class="fa-regular fa-calendar text-meta"></i> <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
			</a>
			<span class="flex items-center gap-1.5 leading-none">
				<i class="fa-regular fa-file-lines text-meta"></i>
				<?php
				$minutes = nightshade_get_reading_time();
				printf(
					esc_html( _n( '%d min read', '%d min read', $minutes, 'nightshade' ) ),
					(int) $minutes
				);
				?>
			</span>
			<?php if ( nightshade_get_view_count() > 0 ) : ?>
				<span class="flex items-center gap-1.5 leading-none">
					<i class="fa-regular fa-eye text-meta"></i>
					<?php
					printf(
						esc_html__( '%s reads', 'nightshade' ),
						esc_html( nightshade_compact_number( nightshade_get_view_count() ) )
					);
					?>
				</span>
			<?php endif; ?>
			<a href="#comments" class="flex items-center gap-1.5 hover:text-paper leading-none">
				<i class="fa-regular fa-message text-meta"></i>
				<?php
				$comments = (int) get_comments_number();
				printf(
					esc_html( _n( '%s comment', '%s comments', $comments, 'nightshade' ) ),
					esc_html( number_format_i18n( $comments ) )
				);
				?>
			</a>
			<?php
			$categories = get_the_category();
			if ( ! empty( $categories ) ) :
				$primary = $categories[0];
				?>
				<a href="<?php echo esc_url( get_category_link( $primary->term_id ) ); ?>" class="flex items-center gap-1.5 hover:text-azure leading-none">
					<i class="fa-solid fa-tag text-meta"></i> <?php echo esc_html( $primary->name ); ?>
				</a>
			<?php endif; ?>
			<?php if ( nightshade_get_like_count() > 0 ) : ?>
				<span class="flex items-center gap-1.5 leading-none">
					<i class="fa-regular fa-heart text-meta"></i> <?php echo esc_html( nightshade_compact_number( nightshade_get_like_count() ) ); ?>
				</span>
			<?php endif; ?>
		</div>
		<?php
	}
endif;

if ( ! function_exists( 'nightshade_updated_on' ) ) :
	/**
	 * "Updated" date, shown only when the post changed well after publication.
	 */
	function nightshade_updated_on() {
		if ( ! nightshade_is_recently_updated() ) {
			return;
		}
		?>
		<span class="flex items-center gap-1.5 leading-none text-smoke/80">
			<i class="fa-solid fa-clock-rotate-left text-meta"></i>
			<?php
			printf(
				esc_html__( 'Updated %s', 'nightshade' ),
				'<time datetime="' . esc_attr( get_the_modified_date( 'c' ) ) . '">' . esc_html( get_the_modified_date() ) . '</time>' 
			);
			?>
		</span>
		<?php
	}
endif;

if ( ! function_exists( 'nightshade_reading_time' ) ) :
	/**
	 * Reading time badge.
	 */
	function nightshade_reading_time() {
		$minutes = nightshade_get_reading_time();
		echo '<span class="flex items-center gap-1.5 leading-none"><i class="fa-regular fa-file-lines text-meta"></i> ';
		printf(
			esc_html( _n( '%d min read', '%d min read', $minutes, 'nightshade' ) ),
			(int) $minutes
		);
		echo '</span>';
	}
endif;

if ( ! function_exists( 'nightshade_like_button' ) ) :
	/**
	 * The like button.
	 */
	function nightshade_like_button( $post_id = null ) {
		$post_id = $post_id ? (int) $post_id : get_the_ID();
		$count   = nightshade_get_like_count( $post_id );
		?>
		<button id="likeBtn" type="button" data-post="<?php echo esc_attr( $post_id ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'Like this post', 'nightshade' ); ?>" class="h-control px-4 rounded-card border border-iron bg-carbon text-ui font-medium text-paper hover:border-steel hover:bg-graphite flex items-center gap-2 leading-none">
			<i class="fa-regular fa-heart text-meta"></i><span id="likeCount"><?php echo esc_html( nightshade_compact_number( $count ) ); ?></span>
		</button>
		<?php
	}
endif;

if ( ! function_exists( 'nightshade_entry_tags' ) ) :
	/**
	 * Clickable tag chips for the current post.
	 */
	function nightshade_entry_tags( $before = '<div class="flex flex-wrap gap-1.5">', $after = '</div>' ) {
		$tags = get_the_tags();
		if ( empty( $tags ) ) {
			return;
		}

		echo $before; 
		foreach ( $tags as $tag ) {
			printf(
				'<a href="%1$s" class="px-2 py-0.5 rounded-tag bg-void border border-iron font-mono text-meta text-paper hover:border-azure hover:text-azure transition leading-none">#%2$s</a>',
				esc_url( get_tag_link( $tag->term_id ) ),
				esc_html( $tag->name )
			);
		}
		echo $after; 
	}
endif;

if ( ! function_exists( 'nightshade_render_ad' ) ) :
	/**
	 * Output the global sponsor ad card in a slot, or nothing when no ad is configured
	 */
	function nightshade_render_ad( $slot = 'single' ) {
		$ad = nightshade_get_sponsor( nightshade_resolve_sponsor_id( $slot ) );
		if ( null === $ad || '' === trim( $ad['headline'] ) ) {
			return;
		}

		$wrapper = ( 'index' === $slot ) ? 'col-span-full my-4' : 'mt-7';
		$url     = '' !== $ad['url'] ? $ad['url'] : '#';
		?>
		<div class="<?php echo esc_attr( $wrapper ); ?>" aria-label="<?php esc_attr_e( 'Advertisement', 'nightshade' ); ?>">
			<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener" class="group relative flex flex-col md:flex-row items-start md:items-center justify-between gap-4 p-5 rounded-card border border-iron bg-carbon hover:bg-graphite hover:border-steel transition-all">
				<div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-azure/60 to-transparent opacity-0 group-hover:opacity-100 transition"></div>
				<div class="flex items-center gap-4">
					<?php if ( '' !== $ad['badge'] ) : ?>
						<div class="w-10 h-control-lg rounded-card bg-azure-deep grid place-items-center text-white font-black text-card leading-none"><?php echo esc_html( $ad['badge'] ); ?></div>
					<?php endif; ?>
					<div>
						<p class="flex items-center gap-2 text-eyebrow font-mono tracking-label uppercase text-smoke">
							<?php if ( '' !== $ad['pill'] ) : ?>
								<span class="px-1.5 py-0.5 rounded-tag bg-cobalt-ink border border-cobalt text-azure-bright leading-none hover:bg-azure-deep hover:border-azure-deep hover:text-white transition"><?php echo esc_html( $ad['pill'] ); ?></span>
							<?php endif; ?>
							<?php
							if ( '' !== $ad['label'] ) {
								echo ( '' !== $ad['pill'] ) ? '&bull; ' : '';
								echo esc_html( $ad['label'] );
							}
							?>
						</p>
						<p class="mt-1 text-body font-semibold leading-tight text-white group-hover:text-azure"><?php echo esc_html( $ad['headline'] ); ?></p>
						<?php if ( '' !== $ad['detail'] ) : ?>
							<p class="mt-1 text-ui text-bone"><?php echo esc_html( $ad['detail'] ); ?></p>
						<?php endif; ?>
					</div>
				</div>
				<?php if ( '' !== $ad['cta'] ) : ?>
					<span class="h-control px-5 rounded-card bg-azure-deep text-white font-semibold text-ui flex items-center justify-center gap-1.5 leading-none shrink-0"><?php echo esc_html( $ad['cta'] ); ?> <i class="fa-solid fa-arrow-right text-meta"></i></span>
				<?php endif; ?>
			</a>
		</div>
		<?php
	}
endif;
