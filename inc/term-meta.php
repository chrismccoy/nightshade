<?php
/**
 * Category term meta: a Font Awesome icon (sidebar list) and an image
 */

defined( 'ABSPATH' ) || exit;

/**
 * Icon class stored for a term.
 */
function nightshade_get_term_icon( $term_id, $default = 'fa-solid fa-hashtag' ) {
	$icon = (string) get_term_meta( (int) $term_id, 'nightshade_cat_icon', true );

	return '' !== trim( $icon ) ? $icon : $default;
}

/**
 * Image attachment ID stored for a term.
 */
function nightshade_get_term_image_id( $term_id ) {
	return (int) get_term_meta( (int) $term_id, 'nightshade_cat_image', true );
}

/**
 * Rendered image markup for a term, or empty string when none is set.
 */
function nightshade_get_term_image( $term_id, $size = 'nightshade-card', $attr = [] ) {
	$image_id = nightshade_get_term_image_id( $term_id );

	return $image_id ? wp_get_attachment_image( $image_id, $size, false, $attr ) : '';
}

/**
 * Icon + image fields on the "Add Category" screen.
 */
function nightshade_category_add_fields( $taxonomy ) {
	wp_nonce_field( 'nightshade_save_term_meta', 'nightshade_term_meta_nonce' );
	?>
	<div class="form-field term-nightshade-icon-wrap">
		<label for="nightshade_cat_icon"><?php esc_html_e( 'Icon (Font Awesome class)', 'nightshade' ); ?></label>
		<input type="text" name="nightshade_cat_icon" id="nightshade_cat_icon" value="" placeholder="fa-solid fa-gear">
		<p><?php esc_html_e( 'Shown next to the category in the sidebar. Example: fa-solid fa-database.', 'nightshade' ); ?></p>
	</div>
	<div class="form-field term-nightshade-image-wrap">
		<label><?php esc_html_e( 'Category image', 'nightshade' ); ?></label>
		<input type="hidden" name="nightshade_cat_image" id="nightshade_cat_image" value="">
		<span id="nightshade_cat_image_preview"></span>
		<button type="button" class="button nightshade-media-upload"><?php esc_html_e( 'Select image', 'nightshade' ); ?></button>
		<button type="button" class="button nightshade-media-remove" style="display:none"><?php esc_html_e( 'Remove', 'nightshade' ); ?></button>
		<p><?php esc_html_e( 'Used on the categories archive cards.', 'nightshade' ); ?></p>
	</div>
	<?php
}
add_action( 'category_add_form_fields', 'nightshade_category_add_fields' );

/**
 * Icon + image fields on the "Edit Category" screen.
 */
function nightshade_category_edit_fields( $term, $taxonomy ) {
	$icon     = (string) get_term_meta( $term->term_id, 'nightshade_cat_icon', true );
	$image_id = nightshade_get_term_image_id( $term->term_id );
	$preview  = $image_id ? wp_get_attachment_image( $image_id, 'thumbnail' ) : '';
	wp_nonce_field( 'nightshade_save_term_meta', 'nightshade_term_meta_nonce' );
	?>
	<tr class="form-field term-nightshade-icon-wrap">
		<th scope="row"><label for="nightshade_cat_icon"><?php esc_html_e( 'Icon (Font Awesome class)', 'nightshade' ); ?></label></th>
		<td>
			<input type="text" name="nightshade_cat_icon" id="nightshade_cat_icon" value="<?php echo esc_attr( $icon ); ?>" placeholder="fa-solid fa-gear">
			<p class="description"><?php esc_html_e( 'Shown next to the category in the sidebar. Example: fa-solid fa-database.', 'nightshade' ); ?></p>
		</td>
	</tr>
	<tr class="form-field term-nightshade-image-wrap">
		<th scope="row"><label><?php esc_html_e( 'Category image', 'nightshade' ); ?></label></th>
		<td>
			<input type="hidden" name="nightshade_cat_image" id="nightshade_cat_image" value="<?php echo esc_attr( $image_id ); ?>">
			<span id="nightshade_cat_image_preview"><?php echo wp_kses_post( $preview ); ?></span><br>
			<button type="button" class="button nightshade-media-upload"><?php esc_html_e( 'Select image', 'nightshade' ); ?></button>
			<button type="button" class="button nightshade-media-remove"<?php echo $image_id ? '' : ' style="display:none"'; ?>><?php esc_html_e( 'Remove', 'nightshade' ); ?></button>
			<p class="description"><?php esc_html_e( 'Used on the categories archive cards.', 'nightshade' ); ?></p>
		</td>
	</tr>
	<?php
}
add_action( 'category_edit_form_fields', 'nightshade_category_edit_fields', 10, 2 );

/**
 * Save the category icon and image meta.
 */
function nightshade_save_term_meta( $term_id ) {
	if ( ! isset( $_POST['nightshade_term_meta_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nightshade_term_meta_nonce'] ) ), 'nightshade_save_term_meta' ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}

	if ( isset( $_POST['nightshade_cat_icon'] ) ) {
		$icon = sanitize_text_field( wp_unslash( $_POST['nightshade_cat_icon'] ) );
		if ( '' !== $icon ) {
			update_term_meta( $term_id, 'nightshade_cat_icon', $icon );
		} else {
			delete_term_meta( $term_id, 'nightshade_cat_icon' );
		}
	}

	if ( isset( $_POST['nightshade_cat_image'] ) ) {
		$image_id = absint( wp_unslash( $_POST['nightshade_cat_image'] ) );
		if ( $image_id ) {
			update_term_meta( $term_id, 'nightshade_cat_image', $image_id );
		} else {
			delete_term_meta( $term_id, 'nightshade_cat_image' );
		}
	}
}
add_action( 'created_category', 'nightshade_save_term_meta' );
add_action( 'edited_category', 'nightshade_save_term_meta' );

/**
 * Load the media picker and its inline handler on the category admin screens.
 */
function nightshade_term_meta_admin_assets( $hook_suffix ) {
	if ( 'edit-tags.php' !== $hook_suffix && 'term.php' !== $hook_suffix ) {
		return;
	}

	$taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : 'category';
	if ( 'category' !== $taxonomy ) {
		return;
	}

	wp_enqueue_media();
	wp_add_inline_script( 'jquery-core', nightshade_term_meta_inline_js() );
}
add_action( 'admin_enqueue_scripts', 'nightshade_term_meta_admin_assets' );

/**
 * Inline JavaScript for the media frame to the image field.
 */
function nightshade_term_meta_inline_js() {
	return <<<'JS'
( function ( $ ) {
	var frame;
	$( document ).on( 'click', '.nightshade-media-upload', function ( e ) {
		e.preventDefault();
		if ( frame ) { frame.open(); return; }
		frame = wp.media( { title: 'Select category image', button: { text: 'Use image' }, multiple: false } );
		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			var url = ( att.sizes && att.sizes.thumbnail ) ? att.sizes.thumbnail.url : att.url;
			$( '#nightshade_cat_image' ).val( att.id );
			$( '#nightshade_cat_image_preview' ).html( '<img src="' + url + '" style="max-width:80px;height:auto" alt="">' );
			$( '.nightshade-media-remove' ).show();
		} );
		frame.open();
	} );
	$( document ).on( 'click', '.nightshade-media-remove', function ( e ) {
		e.preventDefault();
		$( '#nightshade_cat_image' ).val( '' );
		$( '#nightshade_cat_image_preview' ).empty();
		$( this ).hide();
	} );
} )( jQuery );
JS;
}
