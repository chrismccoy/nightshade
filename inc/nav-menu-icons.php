<?php
/**
 * Per-item icon picker for navigation menus.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Normalize a menu icon value to a render ready Font Awesome class string.
 */
function nightshade_normalize_menu_icon( $value ) {
	$value = is_string( $value ) ? $value : '';
	$value = preg_replace( '/[^A-Za-z0-9 _-]/', '', $value );
	$value = preg_replace( '/\s+/', ' ', $value );
	$value = trim( $value );

	if ( '' === $value ) {
		return '';
	}

	$parts     = explode( ' ', $value );
	$styles    = array( 'fa', 'fas', 'far', 'fab', 'fal', 'fad', 'fa-solid', 'fa-regular', 'fa-brands', 'fa-light', 'fa-thin', 'fa-duotone' );
	$has_style = (bool) array_intersect( $styles, $parts );

	if ( ! $has_style ) {
		$value = 'fa-solid ' . $value;
	}

	return $value;
}

/**
 * Render the icon field on a nav menu item in the admin menu editor.
 */
function nightshade_menu_item_icon_field( $item_id, $item, $depth, $args ) {
	$value   = (string) get_post_meta( $item_id, '_nightshade_menu_icon', true );
	$preview = nightshade_normalize_menu_icon( $value );
	?>
	<p class="field-nightshade-icon description description-wide nightshade-field">
		<label class="nightshade-field-label" for="nightshade-menu-icon-<?php echo esc_attr( $item_id ); ?>">
			<?php esc_html_e( 'Font Awesome icon', 'nightshade' ); ?>
		</label>
		<span class="nightshade-field-row">
			<span class="nightshade-input-wrap<?php echo $value ? ' nightshade-has-icon' : ''; ?>">
				<i class="nightshade-input-icon <?php echo esc_attr( $preview ); ?>" aria-hidden="true"></i>
				<input
					type="text"
					id="nightshade-menu-icon-<?php echo esc_attr( $item_id ); ?>"
					class="nightshade-icon-input widefat code"
					name="nightshade_menu_icon[<?php echo esc_attr( $item_id ); ?>]"
					value="<?php echo esc_attr( $value ); ?>"
					placeholder="<?php esc_attr_e( 'No icon selected', 'nightshade' ); ?>"
					readonly
				>
			</span>
			<button type="button" class="button button-primary nightshade-open-picker" data-item-id="<?php echo esc_attr( $item_id ); ?>">
				<?php esc_html_e( 'Pick', 'nightshade' ); ?>
			</button>
			<button type="button" class="button nightshade-clear-icon" data-item-id="<?php echo esc_attr( $item_id ); ?>">
				<?php esc_html_e( 'Clear', 'nightshade' ); ?>
			</button>
		</span>
	</p>
	<?php
}
add_action( 'wp_nav_menu_item_custom_fields', 'nightshade_menu_item_icon_field', 10, 4 );

/**
 * Save the icon field for a nav menu item.
 */
function nightshade_save_menu_item_icon( $menu_id, $menu_item_db_id ) {
	if ( ! isset( $_POST['update-nav-menu-nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['update-nav-menu-nonce'] ) ), 'update-nav_menu' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	if ( isset( $_POST['nightshade_menu_icon'][ $menu_item_db_id ] ) ) {
		$icon = nightshade_normalize_menu_icon( wp_unslash( $_POST['nightshade_menu_icon'][ $menu_item_db_id ] ) );

		if ( '' !== $icon ) {
			update_post_meta( $menu_item_db_id, '_nightshade_menu_icon', $icon );
		} else {
			delete_post_meta( $menu_item_db_id, '_nightshade_menu_icon' );
		}
	}
}
add_action( 'wp_update_nav_menu_item', 'nightshade_save_menu_item_icon', 10, 2 );

/**
 * Enqueue the icon picker assets on the nav menus screen only.
 */
function nightshade_menu_icon_picker_assets( $hook ) {
	if ( 'nav-menus.php' !== $hook ) {
		return;
	}

	wp_enqueue_style(
		'nightshade-menu-icon-fontawesome',
		'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css',
		array(),
		'6.5.2'
	);

	wp_enqueue_style(
		'nightshade-menu-icon-picker',
		NIGHTSHADE_URI . '/assets/css/menu-icon-picker.css',
		array( 'nightshade-menu-icon-fontawesome' ),
		nightshade_asset_version( 'assets/css/menu-icon-picker.css' )
	);

	wp_enqueue_script(
		'nightshade-menu-icon-picker',
		NIGHTSHADE_URI . '/assets/js/menu-icon-picker.js',
		array( 'jquery' ),
		nightshade_asset_version( 'assets/js/menu-icon-picker.js' ),
		true
	);

	wp_localize_script(
		'nightshade-menu-icon-picker',
		'nightshadeMenuIconPicker',
		array(
			'i18n' => array(
				'noResults' => esc_html__( 'No icons found.', 'nightshade' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'nightshade_menu_icon_picker_assets' );

/**
 * Render the icon picker modal in the nav menus admin footer.
 */
function nightshade_menu_icon_picker_modal() {
	?>
	<div id="nightshade-icon-picker-modal" class="nightshade-modal-overlay" style="display:none;">
		<div class="nightshade-modal-box">
			<div class="nightshade-modal-header">
				<h3><?php esc_html_e( 'Select Icon', 'nightshade' ); ?></h3>
				<button type="button" class="nightshade-modal-close" aria-label="<?php esc_attr_e( 'Close', 'nightshade' ); ?>">&times;</button>
			</div>
			<div class="nightshade-modal-search">
				<input type="text" id="nightshade-icon-search-input" placeholder="<?php esc_attr_e( 'Search icons... (e.g. home, user, cart)', 'nightshade' ); ?>">
			</div>
			<div class="nightshade-modal-body">
				<div id="nightshade-icon-grid" class="nightshade-icon-grid"></div>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'admin_footer-nav-menus.php', 'nightshade_menu_icon_picker_modal' );
