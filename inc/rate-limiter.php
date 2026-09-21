<?php
/**
 * Minimal per visitor rate limiter.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The client's IP address.
 */
function nightshade_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] )
		? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
		: '';

	if ( defined( 'NIGHTSHADE_TRUST_PROXY' ) && NIGHTSHADE_TRUST_PROXY ) {
		foreach ( [ 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR' ] as $header ) {
			if ( empty( $_SERVER[ $header ] ) ) {
				continue;
			}

			$candidates = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) );
			$candidate  = trim( (string) reset( $candidates ) );

			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				$ip = $candidate;
				break;
			}
		}
	}

	if ( '' === $ip ) {
		$ip = '0.0.0.0';
	}

	return (string) apply_filters( 'nightshade_client_ip', $ip );
}

/**
 * A stable, identity for the current visitor (hashed client IP).
 */
function nightshade_rate_limit_identity() {
	return md5( nightshade_client_ip() );
}

/**
 * Whether the visitor has hit the limit for the current window.
 */
function nightshade_rate_limit_too_many( $bucket, $limit, $window ) {
	$window = max( 1, (int) $window );
	$slot   = (int) floor( time() / $window );
	$key    = 'nightshade_rl_' . $bucket . '_' . nightshade_rate_limit_identity() . '_' . $slot;

	if ( wp_using_ext_object_cache() ) {
		$count = wp_cache_incr( $key, 1, 'nightshade_rate_limit' );

		if ( false === $count ) {
			wp_cache_add( $key, 1, 'nightshade_rate_limit', $window );
			$count = (int) wp_cache_get( $key, 'nightshade_rate_limit' );
			$count = $count > 0 ? $count : 1;
		}

		return (int) $count > (int) $limit;
	}

	$count = (int) get_transient( $key );
	if ( $count >= (int) $limit ) {
		return true;
	}

	set_transient( $key, $count + 1, $window );

	return false;
}
