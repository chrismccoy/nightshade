<?php
/**
 * Widgets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the sidebar area and the theme widgets, and unregister core widgets.
 */
function nightshade_widgets_init() {
	register_sidebar(
		[
			'name'          => esc_html__( 'Sidebar', 'nightshade' ),
			'id'            => 'sidebar-main',
			'description'   => esc_html__( 'Categories and Tags blocks in the left rail.', 'nightshade' ),
			'before_widget' => '<div class="px-4 py-4">',
			'after_widget'  => '<div class="mt-5 h-px bg-iron"></div></div>',
			'before_title'  => '<p class="px-3 mb-3 text-eyebrow tracking-label uppercase font-semibold text-fog">',
			'after_title'   => '</p>',
		]
	);

	register_widget( 'Nightshade_Categories_Widget' );
	register_widget( 'Nightshade_Tags_Widget' );

	$core = [
		'WP_Widget_Pages', 'WP_Widget_Calendar', 'WP_Widget_Archives',
		'WP_Widget_Media_Audio', 'WP_Widget_Media_Image', 'WP_Widget_Media_Gallery',
		'WP_Widget_Media_Video', 'WP_Widget_Meta', 'WP_Widget_Search', 'WP_Widget_Text',
		'WP_Widget_Categories', 'WP_Widget_Recent_Posts', 'WP_Widget_Recent_Comments',
		'WP_Widget_RSS', 'WP_Widget_Tag_Cloud', 'WP_Nav_Menu_Widget',
		'WP_Widget_Custom_HTML', 'WP_Widget_Block',
	];
	foreach ( $core as $widget ) {
		unregister_widget( $widget );
	}
}

/**
 * Categories widget
 */
class Nightshade_Categories_Widget extends WP_Widget {

	/**
	 * Register the widget.
	 */
	public function __construct() {
		parent::__construct(
			'nightshade_categories',
			esc_html__( 'Nightshade — Categories', 'nightshade' ),
			[ 'description' => esc_html__( 'Category list with icons and counts.', 'nightshade' ) ]
		);
	}

	/**
	 * Row class for a category button, by active state.
	 */
	protected function row_class( $active ) {
		return $active
			? 'bg-azure-deep text-white font-medium text-ui leading-none'
			: 'border border-iron text-smoke hover:text-paper hover:border-steel hover:bg-carbon text-ui leading-none';
	}

	/**
	 * Front end output.
	 */
	public function widget( $args, $instance ) {
		$title = ! empty( $instance['title'] ) ? $instance['title'] : esc_html__( 'Categories', 'nightshade' );
		$limit = ! empty( $instance['count'] ) ? absint( $instance['count'] ) : 6;

		$categories = get_categories(
			[
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => $limit,
				'hide_empty' => true,
			]
		);

		echo $args['before_widget']; 
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; 

		echo '<div class="space-y-1.5">';

		$all_active = ! is_category();
		$total      = (int) wp_count_posts()->publish;
		printf(
			'<a href="%1$s" class="cat-btn w-full flex items-center justify-between h-control px-3 rounded-card %2$s"><span class="flex items-center gap-2.5 leading-none"><i class="fa-solid fa-border-all w-4 text-center text-railicon"></i> %3$s</span><span class="font-mono text-eyebrow leading-none">%4$s</span></a>',
			esc_url( home_url( '/' ) ),
			esc_attr( $this->row_class( $all_active ) ),
			esc_html__( 'All categories', 'nightshade' ),
			esc_html( str_pad( (string) $total, 2, '0', STR_PAD_LEFT ) )
		);

		foreach ( $categories as $category ) {
			$active = is_category( $category->term_id );
			printf(
				'<a href="%1$s" class="cat-btn w-full flex items-center justify-between h-control px-3 rounded-card %2$s"><span class="flex items-center gap-2.5 leading-none"><i class="%3$s w-4 text-center text-railicon"></i> %4$s</span><span class="font-mono text-eyebrow leading-none">%5$s</span></a>',
				esc_url( get_category_link( $category->term_id ) ),
				esc_attr( $this->row_class( $active ) ),
				esc_attr( nightshade_get_term_icon( $category->term_id, 'fa-solid fa-folder' ) ),
				esc_html( $category->name ),
				esc_html( str_pad( (string) $category->count, 2, '0', STR_PAD_LEFT ) )
			);
		}

		echo '</div>';
		echo $args['after_widget']; 
	}

	/**
	 * Settings form.
	 */
	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : esc_html__( 'Categories', 'nightshade' );
		$count = isset( $instance['count'] ) ? absint( $instance['count'] ) : 6;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'nightshade' ); ?></label>
			<input class="widefat" type="text" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e( 'Number of categories:', 'nightshade' ); ?></label>
			<input class="tiny-text" type="number" min="1" max="20" id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" value="<?php echo esc_attr( $count ); ?>">
		</p>
		<?php
	}

	/**
	 * Sanitise settings on save.
	 */
	public function update( $new_instance, $old_instance ) {
		return [
			'title' => sanitize_text_field( $new_instance['title'] ?? '' ),
			'count' => min( 20, max( 1, absint( $new_instance['count'] ?? 6 ) ) ),
		];
	}
}

/**
 * Tags widget a count weighted tag cloud in three size steps.
 */
class Nightshade_Tags_Widget extends WP_Widget {

	/**
	 * Register the widget.
	 */
	public function __construct() {
		parent::__construct(
			'nightshade_tags',
			esc_html__( 'Nightshade — Tags', 'nightshade' ),
			[ 'description' => esc_html__( 'Tag cloud sized by post count.', 'nightshade' ) ]
		);
	}

	/**
	 * Front end output.
	 */
	public function widget( $args, $instance ) {
		$title = ! empty( $instance['title'] ) ? $instance['title'] : esc_html__( 'Tags', 'nightshade' );
		$limit = ! empty( $instance['count'] ) ? absint( $instance['count'] ) : 14;

		$tags = get_tags(
			[
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => $limit,
				'hide_empty' => true,
			]
		);

		echo $args['before_widget']; 
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; 

		if ( empty( $tags ) ) {
			echo '<p class="px-3 text-meta text-smoke">' . esc_html__( 'No tags yet.', 'nightshade' ) . '</p>';
			echo $args['after_widget']; 
			return;
		}

		echo '<div class="px-1 flex flex-wrap gap-1.5">';

		$counts = wp_list_pluck( $tags, 'count' );
		$min    = min( $counts );
		$max    = max( $counts );
		$range  = $max - $min;
		foreach ( $tags as $tag ) {
			if ( 0 === $range ) {
				$size = 'text-card text-paper';
			} else {
				$ratio = ( $tag->count - $min ) / $range;
				if ( $ratio >= 2 / 3 ) {
					$size = 'text-card text-paper';
				} elseif ( $ratio >= 1 / 3 ) {
					$size = 'text-tag text-bone';
				} else {
					$size = 'text-eyebrow text-smoke';
				}
			}

			printf(
				'<a href="%1$s" class="inline-flex items-center px-2 py-0.5 rounded-tag bg-void border border-iron font-mono %2$s hover:border-azure hover:text-azure transition leading-none">#%3$s<span class="ml-1 text-label text-smoke/70">%4$s</span></a>',
				esc_url( get_tag_link( $tag->term_id ) ),
				esc_attr( $size ),
				esc_html( $tag->name ),
				esc_html( (string) $tag->count )
			);
		}

		echo '</div>';
		echo $args['after_widget']; 
	}

	/**
	 * Settings form.
	 */
	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : esc_html__( 'Tags', 'nightshade' );
		$count = isset( $instance['count'] ) ? absint( $instance['count'] ) : 14;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'nightshade' ); ?></label>
			<input class="widefat" type="text" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e( 'Number of tags:', 'nightshade' ); ?></label>
			<input class="tiny-text" type="number" min="1" max="40" id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" value="<?php echo esc_attr( $count ); ?>">
		</p>
		<?php
	}

	/**
	 * Sanitise settings on save.
	 */
	public function update( $new_instance, $old_instance ) {
		return [
			'title' => sanitize_text_field( $new_instance['title'] ?? '' ),
			'count' => min( 40, max( 1, absint( $new_instance['count'] ?? 14 ) ) ),
		];
	}
}
