<?php
/**
 * Location aware navigation walker.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the theme's six navigation locations.
 */
class Nightshade_Walker_Nav extends Walker_Nav_Menu {

	/**
	 * 1 based counter used for the zero-padded sidebar numbering.
	 */
	protected $item_index = 0;

	/**
	 * These menus are flat: suppress the nested <ul> wrappers entirely.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * No nested list to close.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * No <li> to close — start_el emits a complete <a>.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ) {}

	/**
	 * One menu item as a complete anchor in the location's markup.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$this->item_index++;

		$style   = ( is_object( $args ) && ! empty( $args->nightshade_style ) ) ? $args->nightshade_style : 'sidebar';
		$url     = ! empty( $item->url ) ? $item->url : '#';
		$title   = apply_filters( 'the_title', $item->title, $item->ID );
		$icon    = (string) get_post_meta( $item->ID, '_nightshade_menu_icon', true );
		$classes = (array) $item->classes;
		$current = in_array( 'current-menu-item', $classes, true )
			|| in_array( 'current-menu-ancestor', $classes, true )
			|| in_array( 'current-menu-parent', $classes, true );
		$target  = ! empty( $item->target ) ? $item->target : '';
		$rel     = ! empty( $item->xfn ) ? $item->xfn : '';

		switch ( $style ) {
			case 'top':
				$output .= $this->render_top( $url, $title, $current, $target, $rel );
				break;
			case 'chips':
				$output .= $this->render_chip( $url, $title, $icon );
				break;
			case 'sites':
				$output .= $this->render_site( $url, $title, $icon, ( 1 === $this->item_index ) );
				break;
			case 'footer':
				$output .= $this->render_footer( $url, $title, $icon, $current, $target, $rel );
				break;
			case 'sidebar':
			default:
				$output .= $this->render_sidebar( $url, $title, $icon, $current, $this->item_index, $target, $rel );
				break;
		}
	}

	/**
	 * Icon fallback so every item keeps its icon slot.
	 */
	protected function icon_class( $icon, $default = 'fa-solid fa-hashtag' ) {
		return '' !== trim( $icon ) ? $icon : $default;
	}

	/**
	 * Header primary nav anchor. The current item carries the accent dot.
	 */
	protected function render_top( $url, $title, $current, $target, $rel ) {
		$attrs = ( $target ? ' target="' . esc_attr( $target ) . '"' : '' ) . ( $rel ? ' rel="' . esc_attr( $rel ) . '"' : '' );

		if ( $current ) {
			return sprintf(
				'<a href="%1$s"%2$s aria-current="page" class="text-paper flex items-center gap-2 hover:text-white"><span class="w-1 h-1 rounded-full bg-azure"></span>%3$s</a>',
				esc_url( $url ),
				$attrs,
				esc_html( $title )
			);
		}

		return sprintf(
			'<a href="%1$s"%2$s class="hover:text-paper">%3$s</a>',
			esc_url( $url ),
			$attrs,
			esc_html( $title )
		);
	}

	/**
	 * Partner chip anchor (top bar).
	 */
	protected function render_chip( $url, $title, $icon ) {
		return sprintf(
			'<a href="%1$s" target="_blank" rel="noopener" class="group shrink-0 h-control px-3.5 rounded-pill border border-iron bg-carbon flex items-center gap-2 text-ui font-medium text-bone hover:text-azure hover:border-cobalt hover:bg-cobalt-ink transition"><i class="%2$s text-meta text-smoke group-hover:text-azure transition"></i>%3$s</a>',
			esc_url( $url ),
			esc_attr( $this->icon_class( $icon, 'fa-solid fa-handshake' ) ),
			esc_html( $title )
		);
	}

	/**
	 * "Sites we like" anchor. The first item carries the accent tile.
	 */
	protected function render_site( $url, $title, $icon, $is_first ) {
		$anchor_class = $is_first
			? 'group flex items-center gap-3 h-control-lg px-3 rounded-card border border-iron bg-carbon hover:border-steel hover:bg-graphite'
			: 'group flex items-center gap-3 h-control-lg px-3 rounded-card border border-iron hover:border-steel hover:bg-carbon';
		$tile_class   = $is_first
			? 'w-avatar-lg h-avatar-lg rounded-tag bg-cobalt-ink border border-cobalt grid place-items-center text-azure-bright'
			: 'w-avatar-lg h-avatar-lg rounded-tag bg-void border border-iron grid place-items-center text-paper';
		$label_class  = $is_first ? 'text-ui font-medium leading-none' : 'text-ui font-medium leading-none text-bone';

		return sprintf(
			'<a href="%1$s" target="_blank" rel="noopener" class="%2$s"><span class="%3$s"><i class="%4$s text-railicon"></i></span><span class="%5$s">%6$s</span><span class="ml-auto"><i class="fa-solid fa-arrow-up-right-from-square text-railarrow text-smoke"></i></span></a>',
			esc_url( $url ),
			esc_attr( $anchor_class ),
			esc_attr( $tile_class ),
			esc_attr( $this->icon_class( $icon, 'fa-solid fa-globe' ) ),
			esc_attr( $label_class ),
			esc_html( $title )
		);
	}

	/**
	 * Sticky footer item (icon over label).
	 */
	protected function render_footer( $url, $title, $icon, $current, $target, $rel ) {
		$state = $current
			? 'text-azure border-t-2 border-t-azure bg-carbon/60'
			: 'text-smoke hover:text-paper hover:bg-carbon transition';

		return sprintf(
			'<a href="%1$s"%2$s%3$s class="bottom-item flex-1 md:flex-none flex flex-col items-center justify-center gap-1 px-3 py-2.5 min-w-navitem md:min-w-0 %4$s"%5$s><i class="%6$s text-navicon leading-none"></i><span class="text-navlabel font-medium leading-none tracking-wide">%7$s</span></a>',
			esc_url( $url ),
			$target ? ' target="' . esc_attr( $target ) . '"' : '',
			$rel ? ' rel="' . esc_attr( $rel ) . '"' : '',
			esc_attr( $state ),
			$current ? ' aria-current="page"' : '',
			esc_attr( $this->icon_class( $icon, 'fa-solid fa-circle' ) ),
			esc_html( $title )
		);
	}

	/**
	 * Sidebar navigation row (icon, zero-padded index, label, ACTIVE badge).
	 */
	protected function render_sidebar( $url, $title, $icon, $current, $index, $target, $rel ) {
		$num       = str_pad( (string) $index, 3, '0', STR_PAD_LEFT );
		$icon_full = $this->icon_class( $icon, 'fa-solid fa-hashtag' );
		$attrs     = ( $target ? ' target="' . esc_attr( $target ) . '"' : '' ) . ( $rel ? ' rel="' . esc_attr( $rel ) . '"' : '' );

		if ( $current ) {
			return sprintf(
				'<a href="%1$s"%2$s aria-current="page" class="flex items-center gap-2.5 h-control px-3 rounded-card bg-carbon border border-iron text-paper hover:border-steel"><i class="%3$s text-railicon w-4 text-center text-azure"></i><span class="opacity-60 mr-1 leading-none">%4$s</span><span class="font-inter font-medium text-ui leading-none">%5$s</span><span class="ml-auto text-label px-1.5 py-0.5 rounded-tag bg-cobalt-ink border border-cobalt text-azure-bright leading-none">%6$s</span></a>',
				esc_url( $url ),
				$attrs,
				esc_attr( $icon_full ),
				esc_html( $num ),
				esc_html( $title ),
				esc_html_x( 'ACTIVE', 'sidebar navigation current item badge', 'nightshade' )
			);
		}

		return sprintf(
			'<a href="%1$s"%2$s class="flex items-center gap-2.5 h-control px-3 rounded-card text-smoke hover:bg-carbon hover:text-paper"><i class="%3$s text-railicon w-4 text-center"></i><span class="opacity-50 mr-1 leading-none">%4$s</span><span class="leading-none">%5$s</span></a>',
			esc_url( $url ),
			$attrs,
			esc_attr( $icon_full ),
			esc_html( $num ),
			esc_html( $title )
		);
	}
}
