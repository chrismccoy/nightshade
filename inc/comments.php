<?php
/**
 * Comment list rendering.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render one comment
 */
function nightshade_comment_callback( $comment, $args, $depth ) {
	$indent    = $depth > 1 ? ' mt-4 ml-5 pl-5 border-l border-iron' : '';
	$author    = get_comment_author( $comment );
	$author_url = get_comment_author_url( $comment );
	$post       = get_post( $comment->comment_post_ID );
	$is_author  = ( $comment->user_id && $post && (int) $comment->user_id === (int) $post->post_author );
	?>
	<li id="comment-<?php echo esc_attr( get_comment_ID() ); ?>" <?php comment_class( $indent, $comment ); ?>>
		<article class="rounded-card border border-iron bg-carbon p-4">
			<div class="flex items-center gap-2.5">
				<?php echo get_avatar( $comment, 40, '', '', [ 'class' => 'w-avatar-lg h-avatar-lg rounded-full border border-iron' ] );?>
				<?php
				if ( $author_url && '#' !== $author_url ) {
					printf(
						'<a href="%1$s" rel="nofollow ugc" class="text-ui font-semibold text-white hover:text-azure leading-none">%2$s</a>',
						esc_url( $author_url ),
						esc_html( $author )
					);
				} else {
					printf( '<span class="text-ui font-semibold text-white leading-none">%s</span>', esc_html( $author ) );
				}

				if ( $is_author ) {
					echo '<span class="px-1.5 py-0.5 rounded-tag bg-cobalt-ink border border-cobalt text-azure-bright font-mono text-label leading-none">' . esc_html_x( 'AUTHOR', 'comment badge', 'nightshade' ) . '</span>';
				}
				?>
				<span class="ml-auto font-mono text-eyebrow text-smoke leading-none">
					<?php
					printf(
						esc_html__( '%s ago', 'nightshade' ),
						esc_html( human_time_diff( (int) get_comment_time( 'U' ) ) )
					);
					?>
				</span>
			</div>

			<div class="mt-3 text-card leading-comment text-bone">
				<?php if ( '1' !== $comment->comment_approved ) : ?>
					<p class="font-mono text-eyebrow text-warn"><?php esc_html_e( 'Your comment is awaiting moderation.', 'nightshade' ); ?></p>
				<?php endif; ?>
				<?php comment_text(); ?>
			</div>

			<div class="mt-3 flex items-center gap-4 font-mono text-eyebrow text-smoke">
				<?php
				comment_reply_link(
					array_merge(
						$args,
						[
							'add_below'  => 'comment',
							'depth'      => $depth,
							'max_depth'  => $args['max_depth'],
							'before'     => '<span class="flex items-center gap-1.5 hover:text-paper leading-none">',
							'after'      => '</span>',
							'reply_text' => '<i class="fa-solid fa-reply text-meta"></i> ' . esc_html__( 'Reply', 'nightshade' ),
						]
					),
					$comment
				);
				?>
			</div>
		</article>
	<?php
}

/**
 * Close a comment list item.
 */
function nightshade_comment_end() {
	echo "</li>\n";
}

/**
 * Render a complete, self contained comment <li> for the REST endpoint.
 */
function nightshade_render_comment_html( $comment ) {
	$args = [
		'style'       => 'ol',
		'max_depth'   => (int) get_option( 'thread_comments_depth', 5 ),
		'avatar_size' => 40,
	];

	ob_start();
	nightshade_comment_callback( $comment, $args, 1 );
	echo '</li>';

	return ob_get_clean();
}
