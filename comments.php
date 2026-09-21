<?php
/**
 * Comments area.
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}

$nightshade_commenter = wp_get_current_commenter();
$nightshade_req       = (bool) get_option( 'require_name_email' );
$nightshade_aria_req  = $nightshade_req ? ' aria-required="true" required' : '';
$nightshade_input     = 'w-full h-control-lg px-3 rounded-card bg-void border border-iron text-ui text-paper placeholder:text-smoke/70 focus:border-steel outline-none';
$nightshade_label     = 'block mb-1.5 font-mono text-label uppercase tracking-label text-fog';

$nightshade_fields = [
	'author' => '<div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3"><label class="block"><span class="' . esc_attr( $nightshade_label ) . '">' . esc_html__( 'Name', 'nightshade' ) . ' <span class="text-azure">*</span></span>'
		. '<input class="' . esc_attr( $nightshade_input ) . '" id="author" name="author" type="text" value="' . esc_attr( $nightshade_commenter['comment_author'] ) . '"' . $nightshade_aria_req . ' placeholder="' . esc_attr__( 'Your name', 'nightshade' ) . '"></label>',
	'email'  => '<label class="block"><span class="' . esc_attr( $nightshade_label ) . '">' . esc_html__( 'Email', 'nightshade' ) . ' <span class="text-azure">*</span></span>'
		. '<input class="' . esc_attr( $nightshade_input ) . '" id="email" name="email" type="email" value="' . esc_attr( $nightshade_commenter['comment_author_email'] ) . '"' . $nightshade_aria_req . ' placeholder="name@example.com"></label></div>',
	'url'    => '',
	'cookies' => '<label class="mt-3 flex items-start gap-2.5 text-meta text-smoke"><input type="checkbox" name="wp-comment-cookies-consent" id="wp-comment-cookies-consent" value="yes" class="mt-0.5 w-4 h-4 accent-azure"><span>' . esc_html__( 'Save my name and email in this browser for next time.', 'nightshade' ) . '</span></label>',
];

$nightshade_args = [
	'class_container'      => 'nightshade-comments',
	'class_form'           => 'mt-2 max-w-measure p-5 rounded-card border border-iron bg-carbon',
	'title_reply'          => esc_html__( 'Leave a comment', 'nightshade' ),
	'title_reply_before'   => '<p class="mt-6 max-w-measure font-mono text-label uppercase tracking-label text-fog" id="reply-title">',
	'title_reply_after'    => '</p>',
	'comment_notes_before' => '<p class="text-ui text-bone">' . esc_html__( 'Leave a comment. Your email stays private.', 'nightshade' ) . '</p>',
	'comment_notes_after'  => '',
	'fields'               => $nightshade_fields,
	'comment_field'        => '<label class="block mt-3"><span class="' . esc_attr( $nightshade_label ) . '">' . esc_html__( 'Comment', 'nightshade' ) . '</span>'
		. '<textarea class="w-full p-3 rounded-card bg-void border border-iron text-ui leading-lead text-paper placeholder:text-smoke/70 focus:border-steel outline-none resize-y" id="comment" name="comment" rows="4" required placeholder="' . esc_attr__( 'Add to the thread…', 'nightshade' ) . '"></textarea></label>',
	'logged_in_as'         => '<div class="flex items-center gap-2.5 text-meta text-smoke">' . get_avatar( get_current_user_id(), 32, '', '', [ 'class' => 'w-8 h-control-sm rounded-full border border-iron' ] )
		. '<span>' . sprintf(
			wp_kses_post( __( 'Commenting as %1$s. <a href="%2$s" class="text-azure hover:underline">Log out</a>', 'nightshade' ) ),
			esc_html( wp_get_current_user()->display_name ),
			esc_url( wp_logout_url( get_permalink() ) )
		) . '</span></div>',
	'submit_button'        => '<button type="submit" name="%1$s" id="%2$s" class="h-control px-5 rounded-card bg-azure-deep text-white font-semibold text-ui flex items-center gap-2 leading-none hover:shadow-[0_0_16px_rgb(var(--azure)/0.4)]">' . esc_html__( 'Post comment', 'nightshade' ) . ' <i class="fa-solid fa-arrow-right text-meta"></i></button>',
	'submit_field'         => '<div class="mt-4 flex flex-wrap items-center gap-3">%1$s %2$s<span class="font-mono text-eyebrow text-smoke">' . esc_html__( 'Comments are held for review on first post.', 'nightshade' ) . '</span></div>',
];
?>
<section id="comments" class="mt-12 scroll-mt-header">
	<div class="flex flex-wrap items-center justify-between gap-3 border-t border-iron pt-6">
		<h2 class="text-section font-black tracking-tighter text-white">
			<?php esc_html_e( 'Comments', 'nightshade' ); ?>
			<span class="font-mono text-ui font-normal text-smoke"><?php echo esc_html( str_pad( (string) get_comments_number(), 2, '0', STR_PAD_LEFT ) ); ?></span>
		</h2>
	</div>

	<?php comment_form( $nightshade_args ); ?>

	<?php if ( have_comments() ) : ?>
		<ol id="commentList" class="mt-8 max-w-measure space-y-5">
			<?php
			wp_list_comments(
				[
					'callback'     => 'nightshade_comment_callback',
					'end-callback' => 'nightshade_comment_end',
					'style'        => 'ol',
					'avatar_size'  => 40,
				]
			);
			?>
		</ol>

		<?php if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) : ?>
			<div class="mt-6 max-w-measure flex items-center justify-between gap-3 font-mono text-meta text-smoke">
				<div><?php previous_comments_link( esc_html__( '‹ Newer comments', 'nightshade' ) ); ?></div>
				<div><?php next_comments_link( esc_html__( 'Older comments ›', 'nightshade' ) ); ?></div>
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() > 0 ) : ?>
		<p class="mt-6 max-w-measure font-mono text-meta text-smoke"><?php esc_html_e( 'Comments are closed.', 'nightshade' ); ?></p>
	<?php endif; ?>
</section>
