<?php
/**
 * Theme options panel
 */

defined( 'ABSPATH' ) || exit;

/**
 * The theme options array, resolved once per request.
 */
function nightshade_options() {
	if ( ! isset( $GLOBALS['nightshade_options_cache'] ) ) {
		$options = get_option( 'nightshade_options', [] );

		$GLOBALS['nightshade_options_cache'] = is_array( $options ) ? $options : [];
	}

	return $GLOBALS['nightshade_options_cache'];
}

/**
 * Drop the resolved options when they are written.
 */
function nightshade_flush_options_cache( $option ) {
	if ( 'nightshade_options' === $option ) {
		unset( $GLOBALS['nightshade_options_cache'] );
	}
}
add_action( 'added_option', 'nightshade_flush_options_cache' );
add_action( 'updated_option', 'nightshade_flush_options_cache' );
add_action( 'deleted_option', 'nightshade_flush_options_cache' );

/**
 * Read a single theme option.
 */
function nightshade_opt( $key, $default = false ) {
	$options = nightshade_options();

	return array_key_exists( $key, $options ) ? $options[ $key ] : $default;
}

/**
 * Sanitize the site mode.
 */
function nightshade_sanitize_site_mode( $value ) {
	return in_array( $value, [ 'gallery', 'video', 'mix' ], true ) ? $value : 'video';
}

/**
 * Sanitize the gallery layout.
 */
function nightshade_sanitize_gallery_layout( $value ) {
	return in_array( $value, [ 'grid', 'slider' ], true ) ? $value : 'grid';
}

/**
 * Sanitize the colour scheme.
 */
function nightshade_sanitize_color_scheme( $value ) {
	return in_array( $value, [ 'blue', 'pink', 'lemon', 'purple', 'green' , 'vapor'], true ) ? $value : 'blue';
}

/**
 * Sanitize a sponsor-ID option: a published sponsor ID or 0.
 */
function nightshade_sanitize_sponsor_id( $value ) {
	$id = absint( $value );
	if ( $id > 0 && 'nightshade_sponsor' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
		return $id;
	}
	return 0;
}

/**
 * Sanitize a checkbox to 0 or 1.
 */
function nightshade_sanitize_checkbox( $value ) {
	return ( '1' === (string) $value || 1 === $value || true === $value ) ? 1 : 0;
}

/**
 * Gallery-ZIP max files option to [1, 500].
 */
function nightshade_sanitize_zip_max_files( $value ) {
	$n = absint( $value );
	if ( $n < 1 ) {
		return 100;
	}
	return min( 500, $n );
}

/**
 * The social networks exposed as profile URL settings.
 */
function nightshade_social_networks() {
	return [
		'x'         => esc_html__( 'X / Twitter', 'nightshade' ),
		'youtube'   => esc_html__( 'YouTube', 'nightshade' ),
		'instagram' => esc_html__( 'Instagram', 'nightshade' ),
		'github'    => esc_html__( 'GitHub', 'nightshade' ),
	];
}

/**
 * Published sponsors for the admin pickers.
 *
 * Bounded rather than unbounded: the pickers are simple <select> lists, and an
 * uncapped query here would load every sponsor on every post editor screen.
 */
function nightshade_get_sponsor_posts() {
	static $sponsors = null;

	if ( null !== $sponsors ) {
		return $sponsors;
	}

	$limit = max( 1, (int) apply_filters( 'nightshade_sponsor_list_limit', 200 ) );

	$sponsors = get_posts(
		[
			'post_type'              => 'nightshade_sponsor',
			'post_status'            => 'publish',
			'numberposts'            => $limit,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'suppress_filters'       => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		]
	);

	return $sponsors;
}

/**
 * Select choices for the sponsor pickers: 0 => None, then published sponsors.
 */
function nightshade_sponsor_choices() {
	$choices = [ 0 => esc_html__( 'None', 'nightshade' ) ];

	foreach ( nightshade_get_sponsor_posts() as $nightshade_sponsor ) {
		$choices[ (int) $nightshade_sponsor->ID ] = get_the_title( $nightshade_sponsor );
	}

	return $choices;
}

/**
 * Section definitions (id => title), in display order.
 */
function nightshade_options_sections() {
	return [
		'layout'   => esc_html__( 'Layout', 'nightshade' ),
		'sponsors' => esc_html__( 'Sponsors', 'nightshade' ),
		'archives' => esc_html__( 'Archives', 'nightshade' ),
		'social'   => esc_html__( 'Social', 'nightshade' ),
		'hero'     => esc_html__( 'Hero', 'nightshade' ),
		'footer'   => esc_html__( 'Footer', 'nightshade' ),
	];
}

/**
 * Field schema: key => definition. Drives rendering, sanitizing, and defaults.
 */
function nightshade_options_schema() {
	static $cached = null;

	if ( null !== $cached ) {
		return $cached;
	}

	$schema = [
		'nightshade_site_mode' => [
			'type'        => 'radio',
			'section'     => 'layout',
			'label'       => esc_html__( 'Site mode', 'nightshade' ),
			'default'     => 'video',
			'sanitize'    => 'nightshade_sanitize_site_mode',
			'choices'     => [
				'video'   => esc_html__( 'Video', 'nightshade' ),
				'gallery' => esc_html__( 'Gallery', 'nightshade' ),
				'mix'     => esc_html__( 'Mixed', 'nightshade' ),
			],
			'description' => esc_html__( 'Drives the index, archive, category, tag, and search layouts.', 'nightshade' ),
		],
		'nightshade_gallery_layout' => [
			'type'        => 'radio',
			'section'     => 'layout',
			'label'       => esc_html__( 'Gallery layout', 'nightshade' ),
			'default'     => 'grid',
			'sanitize'    => 'nightshade_sanitize_gallery_layout',
			'choices'     => [
				'grid'   => esc_html__( 'Grid', 'nightshade' ),
				'slider' => esc_html__( 'Slideshow', 'nightshade' ),
			],
			'description' => esc_html__( 'Default layout for gallery posts. A per-post override is available in the editor.', 'nightshade' ),
		],
		'nightshade_color_scheme' => [
			'type'     => 'select',
			'section'  => 'layout',
			'label'    => esc_html__( 'Colour scheme', 'nightshade' ),
			'default'  => 'blue',
			'sanitize' => 'nightshade_sanitize_color_scheme',
			'choices'  => [
				'blue'   => esc_html__( 'Blue', 'nightshade' ),
				'pink'   => esc_html__( 'Pink', 'nightshade' ),
				'lemon'  => esc_html__( 'Lemon', 'nightshade' ),
				'purple' => esc_html__( 'Purple', 'nightshade' ),
				'green'  => esc_html__( 'Green', 'nightshade' ),
				'vapor'  => esc_html__( 'Vapor', 'nightshade' ),
			],
		],
		'nightshade_default_thumbnail' => [
			'type'        => 'media',
			'section'     => 'layout',
			'label'       => esc_html__( 'Default thumbnail', 'nightshade' ),
			'default'     => 0,
			'sanitize'    => 'absint',
			'description' => esc_html__( 'Fallback image for posts with no featured image. Shown on cards and single posts.', 'nightshade' ),
		],
		'nightshade_gallery_download' => [
			'type'        => 'checkbox',
			'section'     => 'layout',
			'label'       => esc_html__( 'Gallery ZIP downloads', 'nightshade' ),
			'default'     => 0,
			'sanitize'    => 'nightshade_sanitize_checkbox',
			'description' => esc_html__( 'Show a "Download all images" button on gallery posts. Requires the PHP ZipArchive extension.', 'nightshade' ),
		],
		'nightshade_gallery_zip_max_files' => [
			'type'        => 'number',
			'section'     => 'layout',
			'label'       => esc_html__( 'Max images per ZIP', 'nightshade' ),
			'default'     => 100,
			'sanitize'    => 'nightshade_sanitize_zip_max_files',
			'input_attrs' => [
				'min'  => 1,
				'max'  => 500,
				'step' => 1,
			],
			'description' => esc_html__( 'Upper bound on images bundled into one ZIP (1–500).', 'nightshade' ),
		],
		'nightshade_video_thumb_picker' => [
			'type'        => 'checkbox',
			'section'     => 'layout',
			'label'       => esc_html__( 'Video frame picker', 'nightshade' ),
			'default'     => 0,
			'sanitize'    => 'nightshade_sanitize_checkbox',
			'description' => esc_html__( 'Add a meta box on video posts to capture any frame as the featured image, in the browser (no ffmpeg). Works on same-origin (Media Library) videos; external/CDN videos must send CORS headers.', 'nightshade' ),
		],
		'nightshade_sponsor_single_default' => [
			'type'        => 'select_sponsor',
			'section'     => 'sponsors',
			'label'       => esc_html__( 'Default sponsor (single posts)', 'nightshade' ),
			'default'     => 0,
			'sanitize'    => 'nightshade_sanitize_sponsor_id',
			'description' => esc_html__( 'Shown at the bottom of posts left on "Use default".', 'nightshade' ),
		],
		'nightshade_sponsor_index_default' => [
			'type'        => 'select_sponsor',
			'section'     => 'sponsors',
			'label'       => esc_html__( 'Default sponsor (index rows)', 'nightshade' ),
			'default'     => 0,
			'sanitize'    => 'nightshade_sanitize_sponsor_id',
			'description' => esc_html__( 'Shown between posts on index / archive listings.', 'nightshade' ),
		],
		'nightshade_sponsor_disable_fallback' => [
			'type'        => 'checkbox',
			'section'     => 'sponsors',
			'label'       => esc_html__( 'Disable default sponsor where none is set', 'nightshade' ),
			'default'     => 0,
			'sanitize'    => 'nightshade_sanitize_checkbox',
			'description' => esc_html__( 'When on, posts left on "Use default" and the index slot show no sponsor. Explicit per-post sponsors still show.', 'nightshade' ),
		],
		'nightshade_show_term_descriptions' => [
			'type'        => 'checkbox',
			'section'     => 'archives',
			'label'       => esc_html__( 'Show term descriptions on archives', 'nightshade' ),
			'default'     => 0,
			'sanitize'    => 'nightshade_sanitize_checkbox',
			'description' => esc_html__( 'Surface the category / tag description (set in the term editor) under the archive hero. Empty descriptions are skipped.', 'nightshade' ),
		],
	];

	foreach ( nightshade_social_networks() as $nightshade_net => $nightshade_label ) {
		$schema[ 'nightshade_social_' . $nightshade_net ] = [
			'type'     => 'url',
			'section'  => 'social',
			'label'    => sprintf( esc_html__( '%s URL', 'nightshade' ), $nightshade_label ),
			'default'  => '',
			'sanitize' => 'esc_url_raw',
		];
	}

	$schema['nightshade_hero_title'] = [
		'type'     => 'text',
		'section'  => 'hero',
		'label'    => esc_html__( 'Hero title', 'nightshade' ),
		'default'  => '',
		'sanitize' => 'sanitize_text_field',
	];
	$schema['nightshade_hero_text'] = [
		'type'     => 'textarea',
		'section'  => 'hero',
		'label'    => esc_html__( 'Hero description', 'nightshade' ),
		'default'  => '',
		'sanitize' => 'wp_kses_post',
	];
	$schema['nightshade_copyright'] = [
		'type'        => 'text',
		'section'     => 'footer',
		'label'       => esc_html__( 'Copyright text', 'nightshade' ),
		'default'     => '',
		'sanitize'    => 'wp_kses_post',
		'description' => esc_html__( 'Shown in the footer. Leave empty for the site name and year.', 'nightshade' ),
	];

	$cached = $schema;

	return $cached;
}

/**
 * key => default map from the schema.
 */
function nightshade_options_defaults() {
	$defaults = [];
	foreach ( nightshade_options_schema() as $key => $field ) {
		$defaults[ $key ] = $field['default'];
	}
	return $defaults;
}

/**
 * Sanitize the whole options array against the schema.
 */
function nightshade_sanitize_options( $input ) {
	$input  = is_array( $input ) ? $input : [];
	$output = [];

	foreach ( nightshade_options_schema() as $key => $field ) {
		if ( 'checkbox' === $field['type'] ) {
			$output[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
			continue;
		}
		$raw            = array_key_exists( $key, $input ) ? $input[ $key ] : $field['default'];
		$callback       = $field['sanitize'];
		$output[ $key ] = call_user_func( $callback, $raw );
	}

	return $output;
}

/**
 * Register the setting, sections, and fields.
 */
function nightshade_options_register() {
	register_setting(
		'nightshade_options_group',
		'nightshade_options',
		[
			'type'              => 'array',
			'sanitize_callback' => 'nightshade_sanitize_options',
			'default'           => nightshade_options_defaults(),
		]
	);

	foreach ( nightshade_options_sections() as $section_id => $section_title ) {
		add_settings_section(
			'nightshade_section_' . $section_id,
			$section_title,
			'__return_false',
			'nightshade-options'
		);
	}

	foreach ( nightshade_options_schema() as $key => $field ) {
		add_settings_field(
			$key,
			$field['label'],
			'nightshade_options_render_field',
			'nightshade-options',
			'nightshade_section_' . $field['section'],
			array_merge( $field, [ 'key' => $key, 'label_for' => $key ] )
		);
	}
}
add_action( 'admin_init', 'nightshade_options_register' );

/**
 * Add the Appearance submenu page.
 */
function nightshade_options_menu() {
	$hook = add_theme_page(
		esc_html__( 'Nightshade Options', 'nightshade' ),
		esc_html__( 'Nightshade', 'nightshade' ),
		'edit_theme_options',
		'nightshade-options',
		'nightshade_options_render_page'
	);
	if ( $hook ) {
		add_action(
			'admin_enqueue_scripts',
			function ( $current ) use ( $hook ) {
				if ( $current !== $hook ) {
					return;
				}
				wp_enqueue_media();
				wp_enqueue_script( 'nightshade-admin-options', NIGHTSHADE_URI . '/assets/js/admin-options.js', [ 'jquery' ], nightshade_asset_version( 'assets/js/admin-options.js' ), true );
			}
		);
	}
}
add_action( 'admin_menu', 'nightshade_options_menu' );

/**
 * Render the options page.
 */
function nightshade_options_render_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<form method="post" action="options.php">
			<?php
			settings_fields( 'nightshade_options_group' );
			do_settings_sections( 'nightshade-options' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}

/**
 * Render one settings field by type.
 */
function nightshade_options_render_field( $args ) {
	$key   = $args['key'];
	$type  = $args['type'];
	$name  = 'nightshade_options[' . $key . ']';
	$value = nightshade_opt( $key, $args['default'] );

	switch ( $type ) {
		case 'text':
			printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text">', esc_attr( $key ), esc_attr( $name ), esc_attr( (string) $value ) );
			break;

		case 'url':
			printf( '<input type="url" id="%1$s" name="%2$s" value="%3$s" class="regular-text">', esc_attr( $key ), esc_attr( $name ), esc_attr( (string) $value ) );
			break;

		case 'textarea':
			printf( '<textarea id="%1$s" name="%2$s" rows="4" class="large-text">%3$s</textarea>', esc_attr( $key ), esc_attr( $name ), esc_textarea( (string) $value ) );
			break;

		case 'number':
			$attrs = '';
			foreach ( ( $args['input_attrs'] ?? [] ) as $ak => $av ) {
				$attrs .= sprintf( ' %s="%s"', esc_attr( $ak ), esc_attr( (string) $av ) );
			}
			printf( '<input type="number" id="%1$s" name="%2$s" value="%3$s"%4$s>', esc_attr( $key ), esc_attr( $name ), esc_attr( (string) (int) $value ), $attrs ); 
			break;

		case 'checkbox':
			printf( '<label><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s> %4$s</label>', esc_attr( $key ), esc_attr( $name ), checked( 1, (int) $value, false ), esc_html( $args['label'] ) );
			break;

		case 'radio':
			foreach ( $args['choices'] as $choice_val => $choice_label ) {
				printf(
					'<label style="margin-right:1em"><input type="radio" name="%1$s" value="%2$s"%3$s> %4$s</label>',
					esc_attr( $name ),
					esc_attr( (string) $choice_val ),
					checked( (string) $value, (string) $choice_val, false ),
					esc_html( $choice_label )
				);
			}
			break;

		case 'select':
		case 'select_sponsor':
			$choices = 'select_sponsor' === $type ? nightshade_sponsor_choices() : $args['choices'];
			printf( '<select id="%1$s" name="%2$s">', esc_attr( $key ), esc_attr( $name ) );
			foreach ( $choices as $choice_val => $choice_label ) {
				printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( (string) $choice_val ), selected( (string) $value, (string) $choice_val, false ), esc_html( $choice_label ) );
			}
			echo '</select>';
			break;

		case 'media':
			$img_id = (int) $value;
			$markup = $img_id ? wp_get_attachment_image( $img_id, [ 80, 80 ], false, [ 'style' => 'display:block;margin-bottom:8px;height:auto;' ] ) : '';
			printf( '<div class="nightshade-media-field"><div class="nightshade-media-preview">%1$s</div>', $markup ); 
			printf( '<input type="hidden" id="%1$s" name="%2$s" value="%3$s" class="nightshade-media-id">', esc_attr( $key ), esc_attr( $name ), esc_attr( (string) $img_id ) );
			printf(
				'<button type="button" class="button nightshade-media-set">%1$s</button> <button type="button" class="button nightshade-media-remove"%2$s>%3$s</button></div>',
				esc_html__( 'Select image', 'nightshade' ),
				$img_id ? '' : ' style="display:none"',
				esc_html__( 'Remove', 'nightshade' )
			);
			break;
	}

	if ( ! empty( $args['description'] ) && 'checkbox' !== $type ) {
		printf( '<p class="description">%s</p>', esc_html( $args['description'] ) );
	}
}
