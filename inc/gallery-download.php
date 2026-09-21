<?php
/**
 * Gallery ZIP downloads.
 */

defined( 'ABSPATH' ) || exit;

define( 'NIGHTSHADE_GALLERY_ZIP_RATE_LIMIT', 5 );
define( 'NIGHTSHADE_GALLERY_ZIP_RATE_WINDOW', 10 * MINUTE_IN_SECONDS );
define( 'NIGHTSHADE_GALLERY_ZIP_DIRNAME', 'nightshade-gallery-zips' );
define( 'NIGHTSHADE_GALLERY_ZIP_CACHE_TTL', WEEK_IN_SECONDS );
define( 'NIGHTSHADE_GALLERY_ZIP_LOCK_TTL', 10 * MINUTE_IN_SECONDS );

/**
 * Ceiling on the whole ZIP cache, in bytes.
 */
function nightshade_gallery_zip_cache_max_bytes() {
	return (int) apply_filters( 'nightshade_gallery_zip_cache_max_bytes', 2 * 1024 * 1024 * 1024 );
}

/**
 * Whether the gallery download feature is enabled.
 */
function nightshade_gallery_download_enabled() {
	return (bool) nightshade_opt( 'nightshade_gallery_download', 0 );
}

/**
 * The configured max images per ZIP
 */
function nightshade_gallery_zip_max_files() {
	$n = absint( nightshade_opt( 'nightshade_gallery_zip_max_files', 100 ) );
	if ( $n < 1 ) {
		return 100;
	}
	return min( 500, $n );
}

/**
 * Collect readable image file paths for a post's gallery, capped to the max.
 */
function nightshade_gallery_collect_files( $post_id ) {
	$ids = nightshade_get_gallery_ids( $post_id );
	if ( empty( $ids ) ) {
		return [];
	}
	$ids = array_slice( $ids, 0, nightshade_gallery_zip_max_files() );

	nightshade_prime_posts( $ids, false, true );

	$paths = [];
	foreach ( $ids as $id ) {
		if ( ! wp_attachment_is_image( $id ) ) {
			continue;
		}
		$path = get_attached_file( $id );
		if ( $path && is_readable( $path ) ) {
			$paths[] = $path;
		}
	}
	return $paths;
}

/**
 * A ZIP entry name that does not collide with names already added.
 */
function nightshade_gallery_unique_entry_name( $filename, $seen ) {
	if ( ! isset( $seen[ $filename ] ) ) {
		return $filename;
	}
	$info  = pathinfo( $filename );
	$base  = isset( $info['filename'] ) ? $info['filename'] : $filename;
	$ext   = isset( $info['extension'] ) ? '.' . $info['extension'] : '';
	$count = 1;
	do {
		$candidate = $base . '-' . $count . $ext;
		++$count;
	} while ( isset( $seen[ $candidate ] ) );
	return $candidate;
}

/**
 * The directory built ZIPs are cached in, or '' when it cannot be created.
 */
function nightshade_gallery_zip_dir( $create = false ) {
	$uploads = wp_upload_dir( null, false );

	if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
		return '';
	}

	$dir = trailingslashit( $uploads['basedir'] ) . NIGHTSHADE_GALLERY_ZIP_DIRNAME;

	if ( ! is_dir( $dir ) ) {
		if ( ! $create || ! wp_mkdir_p( $dir ) ) {
			return '';
		}

		$index = trailingslashit( $dir ) . 'index.html';
		if ( ! file_exists( $index ) ) {
			@file_put_contents( $index, '' );
		}
	}

	return trailingslashit( $dir );
}

/**
 * Cache filename for a post's ZIP, keyed so any change to the gallery, the
 * file cap, or the post itself produces a different name.
 */
function nightshade_gallery_zip_cache_name( $post_id, $files ) {
	$parts = [];

	foreach ( $files as $file ) {
		$parts[] = $file . ':' . (int) @filemtime( $file );
	}

	$parts[] = nightshade_gallery_zip_max_files();
	$parts[] = get_post_modified_time( 'U', true, $post_id );

	return sprintf( 'gallery-%d-%s.zip', (int) $post_id, substr( md5( implode( '|', $parts ) ), 0, 16 ) );
}

/**
 * Remove previously cached ZIPs for a post other than the current one.
 */
function nightshade_gallery_prune_cached_zips( $dir, $post_id, $keep ) {
	$existing = glob( $dir . sprintf( 'gallery-%d-*.zip', (int) $post_id ) );

	if ( ! is_array( $existing ) ) {
		return;
	}

	foreach ( $existing as $path ) {
		if ( basename( $path ) !== $keep ) {
			wp_delete_file( $path );
		}
	}
}

/**
 * Take a short lived build lock, or return false when someone else holds it.
 */
function nightshade_gallery_acquire_lock( $name ) {
	if ( wp_using_ext_object_cache() ) {
		return (bool) wp_cache_add( $name, time(), 'nightshade_locks', NIGHTSHADE_GALLERY_ZIP_LOCK_TTL );
	}

	$held = get_option( $name );

	if ( false !== $held ) {
		if ( (int) $held + NIGHTSHADE_GALLERY_ZIP_LOCK_TTL > time() ) {
			return false;
		}

		delete_option( $name );
	}

	return (bool) add_option( $name, time(), '', false );
}

/**
 * Release a build lock.
 */
function nightshade_gallery_release_lock( $name ) {
	if ( wp_using_ext_object_cache() ) {
		wp_cache_delete( $name, 'nightshade_locks' );

		return;
	}

	delete_option( $name );
}

/**
 * Keep the ZIP cache inside its ceiling.
 */
function nightshade_gallery_sweep_zip_cache( $dir ) {
	$now = time();

	foreach ( (array) glob( $dir . '*.part' ) as $partial ) {
		if ( is_string( $partial ) && ( $now - (int) @filemtime( $partial ) ) > NIGHTSHADE_GALLERY_ZIP_LOCK_TTL ) {
			wp_delete_file( $partial );
		}
	}

	$archives = glob( $dir . 'gallery-*.zip' );
	if ( ! is_array( $archives ) || empty( $archives ) ) {
		return;
	}

	$entries = [];
	$total   = 0;

	foreach ( $archives as $path ) {
		$mtime = (int) @filemtime( $path );
		$size  = (int) @filesize( $path );

		if ( ( $now - $mtime ) > NIGHTSHADE_GALLERY_ZIP_CACHE_TTL ) {
			wp_delete_file( $path );
			continue;
		}

		$entries[] = [ 'path' => $path, 'mtime' => $mtime, 'size' => $size ];
		$total    += $size;
	}

	$max = nightshade_gallery_zip_cache_max_bytes();
	if ( $max <= 0 || $total <= $max ) {
		return;
	}

	usort(
		$entries,
		static function ( $a, $b ) {
			return $a['mtime'] <=> $b['mtime'];
		}
	);

	foreach ( $entries as $entry ) {
		if ( $total <= $max ) {
			break;
		}

		wp_delete_file( $entry['path'] );
		$total -= $entry['size'];
	}
}

/**
 * Build a ZIP of the given files at the given path.
 */
function nightshade_gallery_write_zip( $files, $target ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'nightshade_zip_unavailable', esc_html__( 'ZIP downloads require the PHP ZipArchive extension.', 'nightshade' ), [ 'status' => 500 ] );
	}
	if ( empty( $files ) ) {
		return new WP_Error( 'nightshade_zip_empty', esc_html__( 'No downloadable images were found.', 'nightshade' ), [ 'status' => 404 ] );
	}

	register_shutdown_function(
		static function () use ( $target ) {
			if ( file_exists( $target ) ) {
				wp_delete_file( $target );
			}
		}
	);

	$zip  = new ZipArchive();
	$code = $zip->open( $target, ZipArchive::CREATE | ZipArchive::OVERWRITE );
	if ( true !== $code ) {
		return new WP_Error( 'nightshade_zip_create_failed', esc_html__( 'Could not create the ZIP file.', 'nightshade' ), [ 'status' => 500 ] );
	}

	$seen  = [];
	$added = 0;
	foreach ( $files as $file_path ) {
		$entry          = nightshade_gallery_unique_entry_name( basename( $file_path ), $seen );
		$seen[ $entry ] = true;
		if ( $zip->addFile( $file_path, $entry ) ) {
			++$added;
		}
	}

	if ( ! $zip->close() ) {
		if ( file_exists( $target ) ) {
			wp_delete_file( $target );
		}
		return new WP_Error( 'nightshade_zip_create_failed', esc_html__( 'Could not write the ZIP file.', 'nightshade' ), [ 'status' => 500 ] );
	}

	if ( 0 === $added || ! file_exists( $target ) || ! filesize( $target ) ) {
		if ( file_exists( $target ) ) {
			wp_delete_file( $target );
		}
		return new WP_Error( 'nightshade_zip_empty', esc_html__( 'The generated ZIP was empty.', 'nightshade' ), [ 'status' => 500 ] );
	}

	return $added;
}

/**
 * Resolve a ready-to-stream ZIP for a post, building it only when the cached
 * copy is missing or stale.
 */
function nightshade_gallery_prepare_zip( $post_id ) {
	$files = nightshade_gallery_collect_files( $post_id );
	if ( empty( $files ) ) {
		return new WP_Error( 'nightshade_zip_empty', esc_html__( 'No downloadable images were found.', 'nightshade' ), [ 'status' => 404 ] );
	}

	$count = count( $files );
	$dir   = nightshade_gallery_zip_dir( true );

	if ( '' === $dir ) {
		$tmp = tempnam( get_temp_dir(), 'nightshade-gallery-zip-' );
		if ( ! $tmp ) {
			return new WP_Error( 'nightshade_zip_create_failed', esc_html__( 'Could not allocate a temporary file.', 'nightshade' ), [ 'status' => 500 ] );
		}

		$built = nightshade_gallery_write_zip( $files, $tmp );
		if ( is_wp_error( $built ) ) {
			return $built;
		}

		return [ $tmp, $count, true ];
	}

	$name   = nightshade_gallery_zip_cache_name( $post_id, $files );
	$cached = $dir . $name;

	if ( file_exists( $cached ) && filesize( $cached ) ) {
		return [ $cached, $count, false ];
	}

	$lock = 'nightshade_zip_lock_' . $post_id . '_' . substr( $name, -20 );

	if ( ! nightshade_gallery_acquire_lock( $lock ) ) {
		return new WP_Error(
			'nightshade_zip_building',
			esc_html__( 'This download is already being prepared. Try again in a moment.', 'nightshade' ),
			[ 'status' => 503 ]
		);
	}

	$staging = $dir . $name . '.' . wp_generate_password( 8, false ) . '.part';

	$built = nightshade_gallery_write_zip( $files, $staging );
	if ( is_wp_error( $built ) ) {
		nightshade_gallery_release_lock( $lock );

		return $built;
	}

	$moved = @rename( $staging, $cached );

	nightshade_gallery_release_lock( $lock );

	if ( ! $moved ) {
		return [ $staging, $count, true ];
	}

	nightshade_gallery_prune_cached_zips( $dir, $post_id, $name );
	nightshade_gallery_sweep_zip_cache( $dir );

	return [ $cached, $count, false ];
}

/**
 * Stream a built ZIP to the client and exit.
 */
function nightshade_gallery_stream_zip( $path, $basename, $delete_after = true ) {
	$size     = filesize( $path );
	$filename = sanitize_file_name( $basename ) . '.zip';
	$ascii    = preg_replace( '/[^A-Za-z0-9._-]/', '_', $filename );
	$ascii    = '' === $ascii ? 'gallery.zip' : $ascii;

	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}

	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( sprintf( 'Content-Disposition: attachment; filename="%s"; filename*=UTF-8\'\'%s', $ascii, rawurlencode( $filename ) ) );
	header( 'Content-Length: ' . (int) $size );

	readfile( $path );

	if ( $delete_after && file_exists( $path ) ) {
		wp_delete_file( $path );
	}
	exit;
}

/**
 * Render the download button on a gallery post.
 */
function nightshade_gallery_download_button( $post_id ) {
	if ( ! nightshade_gallery_download_enabled() ) {
		return;
	}
	$count = nightshade_get_gallery_count( $post_id );
	if ( $count < 1 ) {
		return;
	}
	$label = sprintf( _n( 'Download %d image', 'Download all %d images', $count, 'nightshade' ), $count );
	?>
	<div class="nightshade-gallery-download-wrap inline-flex flex-col items-end gap-1 shrink-0">
		<button type="button"
			class="nightshade-gallery-download h-control-sm px-3 rounded-card border border-iron font-mono text-eyebrow text-smoke hover:text-paper hover:border-steel leading-none flex items-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed"
			data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
			data-count="<?php echo esc_attr( (string) $count ); ?>"
			aria-label="<?php echo esc_attr( $label ); ?>"
			title="<?php echo esc_attr( $label ); ?>">
			<i class="nightshade-gallery-download-icon fa-solid fa-download text-meta" aria-hidden="true"></i>
			<span class="nightshade-gallery-download-label"><?php printf( esc_html__( 'zip · %d', 'nightshade' ), (int) $count ); ?></span>
		</button>
		<span class="nightshade-gallery-download-error font-mono text-eyebrow text-azure hidden" role="alert" aria-live="polite"></span>
	</div>
	<?php
}

/**
 * Register the ZIP REST route when the feature is enabled.
 */
function nightshade_register_gallery_zip_route() {
	if ( ! nightshade_gallery_download_enabled() ) {
		return;
	}
	register_rest_route(
		'nightshade/v1',
		'/post/(?P<id>\d+)/gallery-zip',
		[
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'nightshade_rest_gallery_zip',
			'permission_callback' => 'nightshade_rest_nonce_permission',
			'args'                => [
				'id' => [
					'required'          => true,
					'sanitize_callback' => 'absint',
				],
			],
		]
	);
}
add_action( 'rest_api_init', 'nightshade_register_gallery_zip_route' );

/**
 * Drop a post's cached ZIPs when it changes.
 */
function nightshade_gallery_flush_cached_zips( $post_id ) {
	$post_id = (int) $post_id;

	if ( wp_is_post_revision( $post_id ) || 'post' !== get_post_type( $post_id ) ) {
		return;
	}

	$dir = nightshade_gallery_zip_dir();
	if ( '' === $dir ) {
		return;
	}

	nightshade_gallery_prune_cached_zips( $dir, $post_id, '' );
}
add_action( 'save_post_post', 'nightshade_gallery_flush_cached_zips' );
add_action( 'before_delete_post', 'nightshade_gallery_flush_cached_zips' );

/**
 * REST callback: stream a ZIP of the gallery post's images.
 */
function nightshade_rest_gallery_zip( WP_REST_Request $request ) {
	$post_id = absint( $request['id'] );
	$post    = get_post( $post_id );

	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status
		|| ! has_post_format( 'gallery', $post ) || nightshade_get_gallery_count( $post_id ) < 1
	) {
		return new WP_Error( 'nightshade_not_a_gallery', esc_html__( 'No gallery images to download.', 'nightshade' ), [ 'status' => 404 ] );
	}

	if ( nightshade_rate_limit_too_many( 'gallery_zip', NIGHTSHADE_GALLERY_ZIP_RATE_LIMIT, NIGHTSHADE_GALLERY_ZIP_RATE_WINDOW ) ) {
		return new WP_Error( 'nightshade_rate_limited', esc_html__( 'Too many downloads. Please wait a few minutes and try again.', 'nightshade' ), [ 'status' => 429 ] );
	}

	$prepared = nightshade_gallery_prepare_zip( $post_id );
	if ( is_wp_error( $prepared ) ) {
		return $prepared;
	}
	list( $path, $count, $delete_after ) = $prepared;

	$slug     = get_post_field( 'post_name', $post_id );
	$slug     = '' !== $slug ? $slug : ( 'post-' . $post_id );
	$basename = sprintf( 'gallery-%s-%d-images', $slug, $count );

	nightshade_gallery_stream_zip( $path, $basename, $delete_after );
	return null;
}
