<?php
/**
 * Sponsors custom post type.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Sponsor post type.
 */
function nightshade_register_sponsor_cpt() {
	register_post_type(
		'nightshade_sponsor',
		[
			'labels'              => [
				'name'          => esc_html__( 'Sponsors', 'nightshade' ),
				'singular_name' => esc_html__( 'Sponsor', 'nightshade' ),
				'add_new_item'  => esc_html__( 'Add New Sponsor', 'nightshade' ),
				'edit_item'     => esc_html__( 'Edit Sponsor', 'nightshade' ),
				'menu_name'     => esc_html__( 'Sponsors', 'nightshade' ),
			],
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'menu_icon'           => 'dashicons-megaphone',
			'supports'            => [ 'title' ],
		]
	);
}
add_action( 'init', 'nightshade_register_sponsor_cpt' );

/**
 * Register the sponsor details meta box.
 */
function nightshade_register_sponsor_meta_box() {
	add_meta_box(
		'nightshade_sponsor_details',
		esc_html__( 'Sponsor details', 'nightshade' ),
		'nightshade_sponsor_details_meta_box',
		'nightshade_sponsor',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes_nightshade_sponsor', 'nightshade_register_sponsor_meta_box' );

/**
 * The six sponsor copy fields: meta suffix => [ label, input type ].
 */
function nightshade_sponsor_fields() {
	return [
		'badge'  => [ esc_html__( 'Badge text', 'nightshade' ), 'text' ],
		'pill'   => [ esc_html__( 'Pill text', 'nightshade' ), 'text' ],
		'label'  => [ esc_html__( 'Eyebrow label', 'nightshade' ), 'text' ],
		'detail' => [ esc_html__( 'Detail line', 'nightshade' ), 'text' ],
		'cta'    => [ esc_html__( 'Button text', 'nightshade' ), 'text' ],
		'url'    => [ esc_html__( 'Button link (URL)', 'nightshade' ), 'url' ],
	];
}

/**
 * Render the sponsor details meta box.
 */
function nightshade_sponsor_details_meta_box( $post ) {
	wp_nonce_field( 'nightshade_sponsor_meta', 'nightshade_sponsor_meta_nonce' );
	echo '<p class="description" style="margin-top:0">' . esc_html__( 'The post title above is the bold sponsor headline.', 'nightshade' ) . '</p>';
	foreach ( nightshade_sponsor_fields() as $nightshade_suffix => $nightshade_field ) {
		$nightshade_value = (string) get_post_meta( $post->ID, '_nightshade_sponsor_' . $nightshade_suffix, true );
		printf(
			'<p><label for="nightshade_sponsor_%1$s"><strong>%2$s</strong></label><br><input type="%3$s" id="nightshade_sponsor_%1$s" name="nightshade_sponsor_%1$s" value="%4$s" class="widefat"></p>',
			esc_attr( $nightshade_suffix ),
			esc_html( $nightshade_field[0] ),
			esc_attr( $nightshade_field[1] ),
			esc_attr( $nightshade_value )
		);
	}
}

/**
 * Save sponsor meta.
 */
function nightshade_save_sponsor_meta( $post_id ) {
	if ( ! isset( $_POST['nightshade_sponsor_meta_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nightshade_sponsor_meta_nonce'] ) ), 'nightshade_sponsor_meta' )
	) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( nightshade_sponsor_fields() as $nightshade_suffix => $nightshade_field ) {
		$nightshade_key   = 'nightshade_sponsor_' . $nightshade_suffix;
		$nightshade_raw   = isset( $_POST[ $nightshade_key ] ) ? wp_unslash( $_POST[ $nightshade_key ] ) : '';
		$nightshade_clean = ( 'url' === $nightshade_field[1] )
			? esc_url_raw( $nightshade_raw )
			: sanitize_text_field( $nightshade_raw );
		if ( '' !== $nightshade_clean ) {
			update_post_meta( $post_id, '_nightshade_sponsor_' . $nightshade_suffix, $nightshade_clean );
		} else {
			delete_post_meta( $post_id, '_nightshade_sponsor_' . $nightshade_suffix );
		}
	}
}
add_action( 'save_post_nightshade_sponsor', 'nightshade_save_sponsor_meta' );
