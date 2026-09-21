<?php
/**
 * Ad slot wrapper.
 */

defined( 'ABSPATH' ) || exit;

$nightshade_slot = ( isset( $args['slot'] ) && 'index' === $args['slot'] ) ? 'index' : 'single';
nightshade_render_ad( $nightshade_slot );
