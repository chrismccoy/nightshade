<?php
/**
 * Post editor meta boxes.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the theme's post meta boxes.
 */
function nightshade_register_post_meta_boxes() {
	add_meta_box(
		'nightshade_gallery_layout',
		esc_html__( 'Gallery Layout', 'nightshade' ),
		'nightshade_gallery_layout_meta_box',
		'post',
		'side',
		'default'
	);
	add_meta_box(
		'nightshade_video_live',
		esc_html__( 'Live Video', 'nightshade' ),
		'nightshade_video_live_meta_box',
		'post',
		'side',
		'default'
	);
	add_meta_box(
		'nightshade_sponsor_pick',
		esc_html__( 'Sponsor', 'nightshade' ),
		'nightshade_sponsor_pick_meta_box',
		'post',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes', 'nightshade_register_post_meta_boxes' );

/**
 * Render the gallery layout override control.
 */
function nightshade_gallery_layout_meta_box( $post ) {
	$value   = (string) get_post_meta( $post->ID, '_nightshade_gallery_layout', true );
	$options = [
		''       => __( 'Default (Customizer)', 'nightshade' ),
		'grid'   => __( 'Grid', 'nightshade' ),
		'slider' => __( 'Slideshow', 'nightshade' ),
	];
	wp_nonce_field( 'nightshade_post_meta', 'nightshade_post_meta_nonce' );
	?>
	<p class="description" style="margin-top:0"><?php esc_html_e( 'Applies to posts using the Gallery format.', 'nightshade' ); ?></p>
	<select name="nightshade_gallery_layout" class="widefat">
		<?php foreach ( $options as $nightshade_key => $nightshade_label ) : ?>
			<option value="<?php echo esc_attr( $nightshade_key ); ?>" <?php selected( $value, $nightshade_key ); ?>><?php echo esc_html( $nightshade_label ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}

/**
 * Render the live video toggle.
 */
function nightshade_video_live_meta_box( $post ) {
	$live = (bool) get_post_meta( $post->ID, '_nightshade_live', true );
	?>
	<p class="description" style="margin-top:0"><?php esc_html_e( 'Show the LIVE badge on this post’s video card.', 'nightshade' ); ?></p>
	<label>
		<input type="checkbox" name="nightshade_live" value="1" <?php checked( $live ); ?>>
		<?php esc_html_e( 'This video is live', 'nightshade' ); ?>
	</label>
	<?php
}

/**
 * Render the per post sponsor picker.
 */
function nightshade_sponsor_pick_meta_box( $post ) {
	$value    = (string) get_post_meta( $post->ID, '_nightshade_sponsor', true );
	$sponsors = nightshade_get_sponsor_posts();
	?>
	<p class="description" style="margin-top:0"><?php esc_html_e( 'Sponsor block shown at the bottom of this post.', 'nightshade' ); ?></p>
	<select name="nightshade_sponsor" class="widefat">
		<option value="" <?php selected( $value, '' ); ?>><?php esc_html_e( 'Use default (Customizer)', 'nightshade' ); ?></option>
		<option value="none" <?php selected( $value, 'none' ); ?>><?php esc_html_e( 'None (hide sponsor)', 'nightshade' ); ?></option>
		<?php foreach ( $sponsors as $nightshade_sponsor ) : ?>
			<option value="<?php echo esc_attr( (string) $nightshade_sponsor->ID ); ?>" <?php selected( $value, (string) $nightshade_sponsor->ID ); ?>><?php echo esc_html( get_the_title( $nightshade_sponsor ) ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}

/**
 * Save the theme's post meta.
*/
function nightshade_save_post_meta( $post_id ) {
	if ( ! isset( $_POST['nightshade_post_meta_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nightshade_post_meta_nonce'] ) ), 'nightshade_post_meta' )
	) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$layout = isset( $_POST['nightshade_gallery_layout'] ) ? sanitize_text_field( wp_unslash( $_POST['nightshade_gallery_layout'] ) ) : '';
	if ( in_array( $layout, [ 'grid', 'slider' ], true ) ) {
		update_post_meta( $post_id, '_nightshade_gallery_layout', $layout );
	} else {
		delete_post_meta( $post_id, '_nightshade_gallery_layout' );
	}

	if ( ! empty( $_POST['nightshade_live'] ) ) {
		update_post_meta( $post_id, '_nightshade_live', 1 );
	} else {
		delete_post_meta( $post_id, '_nightshade_live' );
	}

	$sponsor_choice = isset( $_POST['nightshade_sponsor'] ) ? sanitize_text_field( wp_unslash( $_POST['nightshade_sponsor'] ) ) : '';
	if ( 'none' === $sponsor_choice ) {
		update_post_meta( $post_id, '_nightshade_sponsor', 'none' );
	} elseif ( ctype_digit( $sponsor_choice ) && 'nightshade_sponsor' === get_post_type( (int) $sponsor_choice ) && 'publish' === get_post_status( (int) $sponsor_choice ) ) {
		update_post_meta( $post_id, '_nightshade_sponsor', $sponsor_choice );
	} else {
		delete_post_meta( $post_id, '_nightshade_sponsor' );
	}

}
add_action( 'save_post_post', 'nightshade_save_post_meta' );
