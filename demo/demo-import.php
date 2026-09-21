<?php
/**
 * Nightshade demo content importer, run with `wp eval-file demo/demo-import.php`.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/**
 * Builds a full Nightshade demo site: posts, galleries, videos, sponsors,
 * terms, users, comments, menus, widgets, and theme options.
 */
final class Nightshade_Demo_Import {

	/**
	 * Post, term, user, and comment flag marking an item as demo content.
	 */
	const FLAG = '_nightshade_demo';

	/**
	 * Option holding the ids of everything that is not flagged in place.
	 */
	const OBJECTS = '_nightshade_demo_objects';

	/**
	 * Option holding the pre-import settings snapshot.
	 */
	const BACKUP = '_nightshade_demo_settings_backup';

	/**
	 * Default number of demo items.
	 */
	const TARGET = 50;

	/**
	 * The repeating item cycle: three posts of each kind per sponsor.
	 */
	const CYCLE = [ 'video', 'gallery', 'standard', 'sponsor', 'video', 'gallery', 'standard', 'video', 'gallery', 'standard' ];

	/**
	 * Parsed positional arguments.
	 *
	 * @var array
	 */
	private $flags = [
		'reset'       => false,
		'purge'       => false,
		'verify'      => false,
		'no-comments' => false,
		'count'       => self::TARGET,
		'seed'        => 1,
	];

	/**
	 * Midnight UTC today: every generated date is an offset from this.
	 *
	 * @var int
	 */
	private $anchor = 0;

	/**
	 * Absolute path of the download cache.
	 *
	 * @var string
	 */
	private $cache = '';

	/**
	 * Photo fingerprints already used, so no two images are the same photo.
	 *
	 * @var array
	 */
	private $seen_photos = [];

	/**
	 * The last `picsum-id` response header seen, read through http_api_debug.
	 *
	 * @var string
	 */
	private $last_photo_id = '';

	/**
	 * Failed download counter for the success line.
	 *
	 * @var int
	 */
	private $failed = 0;

	/**
	 * Sideloaded attachment counter for the success line.
	 *
	 * @var int
	 */
	private $images = 0;

	/**
	 * The item plan: index => [ kind, slot ].
	 *
	 * @var array
	 */
	private $plan = [];

	/**
	 * Created ids by kind, keyed for later steps.
	 *
	 * @var array
	 */
	private $made = [
		'posts'     => [],
		'sponsors'  => [],
		'pages'     => [],
		'users'     => [],
		'cats'      => [],
		'tags'      => [],
		'menus'     => [],
		'gallery'   => [],
		'term_imgs' => [],
	];

	/**
	 * Per-post record used by later steps: post id => details.
	 *
	 * @var array
	 */
	private $records = [];

	/**
	 * Problems found by `verify`.
	 *
	 * @var array
	 */
	private $problems = [];

	/**
	 * Entry point.
	 */
	public function run( $args ) {
		$this->parse_args( $args );
		$this->boot();

		if ( $this->flags['verify'] ) {
			$this->verify();
			return;
		}

		if ( $this->flags['purge'] ) {
			$this->purge();
			WP_CLI::success( 'Nightshade demo content removed.' );
			return;
		}

		if ( $this->flags['reset'] ) {
			$this->purge();
		} elseif ( $this->has_demo_content() ) {
			WP_CLI::error( 'Nightshade demo content already exists. Run with `reset` to replace it, or `purge` to remove it and stop.' );
		}

		$this->import();
	}

	/**
	 * Read the positional arguments `wp eval-file` passes through.
	 */
	private function parse_args( $args ) {
		foreach ( (array) $args as $arg ) {
			$arg = (string) $arg;

			if ( 0 === strpos( $arg, 'count=' ) ) {
				$this->flags['count'] = max( 1, (int) substr( $arg, 6 ) );
				continue;
			}
			if ( 0 === strpos( $arg, 'seed=' ) ) {
				$this->flags['seed'] = (int) substr( $arg, 5 );
				continue;
			}
			if ( array_key_exists( $arg, $this->flags ) ) {
				$this->flags[ $arg ] = true;
			}
		}
	}

	/**
	 * Environment guards, runtime setup, and the item plan.
	 */
	private function boot() {
		if ( is_multisite() ) {
			WP_CLI::error( 'This importer does not run on multisite: users are network-wide and wp_delete_user() only removes them from one site.' );
		}

		if ( ! defined( 'WP_IMPORTING' ) ) {
			define( 'WP_IMPORTING', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- core's own constant, required so _publish_post_hook adds no ping meta.
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/user.php';

		if ( ! get_current_user_id() ) {
			$admins = get_users(
				[
					'role' => 'administrator',
					'number' => 1,
					'orderby' => 'ID',
					'order' => 'ASC',
				]
			);
			if ( empty( $admins ) ) {
				WP_CLI::error( 'No administrator found to run as.' );
			}
			wp_set_current_user( (int) $admins[0]->ID );
		}

		$this->anchor = (int) strtotime( gmdate( 'Y-m-d 00:00:00' ) . ' +0000' );
		$this->cache  = rtrim( sys_get_temp_dir(), '/\\' ) . '/nightshade-demo-cache';

		if ( ! is_dir( $this->cache ) ) {
			wp_mkdir_p( $this->cache );
		}

		$this->plan = $this->build_plan();
	}

	/**
	 * The ordered item plan, so `count=N` with N = 4 gives one of each kind.
	 */
	private function build_plan() {
		$plan  = [];
		$slots = [
			'video' => 0,
			'gallery' => 0,
			'standard' => 0,
			'sponsor' => 0,
		];

		for ( $i = 0; $i < $this->flags['count']; $i++ ) {
			$kind = self::CYCLE[ $i % count( self::CYCLE ) ];
			$plan[] = [
				'kind' => $kind,
				'slot' => $slots[ $kind ],
			];
			++$slots[ $kind ];
		}

		return $plan;
	}

	/* ---------------------------------------------------------------- import */

	/**
	 * Run every creation step in order.
	 */
	private function import() {
		$started = microtime( true );

		$this->backup_settings();
		$this->remove_default_content();

		wp_defer_term_counting( true );
		wp_defer_comment_counting( true );

		$progress = WP_CLI\Utils\make_progress_bar( 'Importing Nightshade demo content', count( $this->plan ) + 9 );

		$this->create_users();
		$progress->tick();
		$this->create_terms();
		$progress->tick();
		$this->create_pages();
		$progress->tick();

		foreach ( $this->plan as $index => $item ) {
			$this->create_item( $index, $item );
			$progress->tick();
		}

		$this->create_media();
		$progress->tick();
		$this->rewrite_bodies();
		$progress->tick();
		$this->create_meta();
		$progress->tick();
		$this->create_comments();
		$progress->tick();
		$this->create_menus_and_widgets();
		$progress->tick();
		$this->create_settings();
		$progress->tick();

		wp_defer_term_counting( false );
		wp_defer_comment_counting( false );

		$this->clear_caches();
		$progress->finish();

		WP_CLI::success(
			sprintf(
				'Nightshade demo content imported: %d posts, %d sponsors, %d pages, %d attachments, %d failed downloads, seed %d, %.1fs.',
				count( $this->made['posts'] ),
				count( $this->made['sponsors'] ),
				count( $this->made['pages'] ),
				$this->images,
				$this->failed,
				$this->flags['seed'],
				microtime( true ) - $started
			)
		);
	}

	/**
	 * Delete core's untouched Hello world!, Sample Page, and first comment.
	 */
	private function remove_default_content() {
		$defaults = [
			1 => [ 'post', 'hello-world' ],
			2 => [ 'page', 'sample-page' ],
		];

		foreach ( $defaults as $id => $spec ) {
			$post = get_post( $id );
			if ( ! $post || $spec[0] !== $post->post_type || $spec[1] !== $post->post_name ) {
				continue;
			}
			if ( $post->post_modified !== $post->post_date ) {
				continue;
			}
			wp_delete_post( $id, true );
		}

		$comment = get_comment( 1 );
		if ( $comment
			&& 'A WordPress Commenter' === $comment->comment_author
			&& 'wapuu@wordpress.example' === $comment->comment_author_email
		) {
			wp_delete_comment( 1, true );
		}
	}

	/* ----------------------------------------------------------------- users */

	/**
	 * Create the demo authors the cards, meta rows, and author archives show.
	 */
	private function create_users() {
		foreach ( $this->authors() as $index => $author ) {
			$this->seed_random( 'user', $index );

			$user_id = wp_insert_user(
				[
					'user_login'   => $author['login'],
					'user_pass'    => wp_generate_password( 24, true ),
					'user_email'   => $author['login'] . '@example.com',
					'display_name' => $author['name'],
					'first_name'   => $author['first'],
					'last_name'    => $author['last'],
					'role'         => 'author',
					'description'  => $author['bio'],
				]
			);

			if ( is_wp_error( $user_id ) ) {
				WP_CLI::warning( 'Could not create author ' . $author['login'] . ': ' . $user_id->get_error_message() );
				continue;
			}

			update_user_meta( $user_id, self::FLAG, 1 );
			$this->made['users'][] = (int) $user_id;
		}
	}

	/* ----------------------------------------------------------------- terms */

	/**
	 * Create the categories (with icons and images) and the tag pool.
	 */
	private function create_terms() {
		foreach ( $this->categories() as $index => $category ) {
			$this->seed_random( 'term', $index );

			$term = wp_insert_term(
				$category['name'],
				'category',
				[
					'slug'        => $category['slug'],
					'description' => $category['description'],
				]
			);

			if ( is_wp_error( $term ) ) {
				WP_CLI::warning( 'Could not create category ' . $category['slug'] . ': ' . $term->get_error_message() );
				continue;
			}

			$term_id = (int) $term['term_id'];
			add_term_meta( $term_id, self::FLAG, 1, true );
			$this->made['cats'][ $category['slug'] ] = $term_id;
		}

		foreach ( $this->tags() as $index => $tag ) {
			$this->seed_random( 'tag', $index );

			$term = wp_insert_term( $tag, 'post_tag' );
			if ( is_wp_error( $term ) ) {
				continue;
			}

			$term_id = (int) $term['term_id'];
			add_term_meta( $term_id, self::FLAG, 1, true );
			$this->made['tags'][] = $term_id;
		}
	}

	/* ----------------------------------------------------------------- pages */

	/**
	 * Create the page templates' pages plus About, Contact, and Privacy.
	 */
	private function create_pages() {
		foreach ( $this->pages() as $index => $page ) {
			$this->seed_random( 'page', $index );

			$offset = 60 + ( $index * 3 );
			$date   = $this->date_at( $offset, 10, 30 );

			$post_id = wp_insert_post(
				[
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_title'     => $page['title'],
					'post_name'      => $page['slug'],
					'post_excerpt'   => $page['excerpt'],
					'post_content'   => $page['content'],
					'post_author'    => $this->admin_id(),
					'post_date'      => $date['local'],
					'post_date_gmt'  => $date['gmt'],
					'comment_status' => empty( $page['comments'] ) ? 'closed' : 'open',
					'ping_status'    => 'closed',
					'menu_order'     => $index,
				],
				true
			);

			if ( is_wp_error( $post_id ) ) {
				WP_CLI::warning( 'Could not create page ' . $page['slug'] . ': ' . $post_id->get_error_message() );
				continue;
			}

			$post_id = (int) $post_id;
			update_post_meta( $post_id, self::FLAG, 1 );

			if ( ! empty( $page['template'] ) ) {
				update_post_meta( $post_id, '_wp_page_template', $page['template'] );
			}

			$this->made['pages'][ $page['slug'] ] = $post_id;
			$this->stamp_dates( $post_id, $date['local'], $date['gmt'] );
		}
	}

	/* ------------------------------------------------------------------ items */

	/**
	 * Create one planned item: a post of one content kind, or a sponsor.
	 */
	private function create_item( $index, $item ) {
		if ( 'sponsor' === $item['kind'] ) {
			$this->create_sponsor( $index, $item['slot'] );
			return;
		}

		$this->create_post( $index, $item['kind'], $item['slot'] );
	}

	/**
	 * Create one sponsor post; its meta is written later through the theme.
	 */
	private function create_sponsor( $index, $slot ) {
		$sponsors = $this->sponsors();
		$sponsor  = $sponsors[ $slot % count( $sponsors ) ];

		$this->seed_random( 'sponsor', $index );

		$date    = $this->date_at( 90 + $slot, 8, 20 );
		$post_id = wp_insert_post(
			[
				'post_type'      => 'nightshade_sponsor',
				'post_status'    => 'publish',
				'post_title'     => $sponsor['headline'],
				'post_name'      => $sponsor['slug'],
				'post_author'    => $this->admin_id(),
				'post_date'      => $date['local'],
				'post_date_gmt'  => $date['gmt'],
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			],
			true
		);

		if ( is_wp_error( $post_id ) ) {
			WP_CLI::warning( 'Could not create sponsor: ' . $post_id->get_error_message() );
			return;
		}

		$post_id = (int) $post_id;
		update_post_meta( $post_id, self::FLAG, 1 );
		$this->made['sponsors'][] = $post_id;
		$this->records[ $post_id ] = [
			'kind' => 'sponsor',
			'slot' => $slot,
			'data' => $sponsor,
		];
		$this->stamp_dates( $post_id, $date['local'], $date['gmt'] );
	}

	/**
	 * Create one post of the given content kind.
	 */
	private function create_post( $index, $kind, $slot ) {
		$this->seed_random( 'post', $index );

		$titles  = $this->titles( $kind );
		$title   = $titles[ $slot % count( $titles ) ];
		$authors = $this->made['users'];
		$author  = empty( $authors ) ? $this->admin_id() : $authors[ $slot % count( $authors ) ];

		$cat_slugs = array_keys( $this->made['cats'] );
		$primary   = empty( $cat_slugs ) ? '' : $cat_slugs[ ( $slot * 3 + $this->offset( $kind ) ) % count( $cat_slugs ) ];

		$length = $this->body_length( $kind, $slot );
		$body   = $this->build_body( $kind, $primary, $title, $length );
		$date   = $this->post_date( $index );

		$post_id = wp_insert_post(
			[
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'post_title'     => $title['title'],
				'post_name'      => sanitize_title( $title['title'] ),
				'post_excerpt'   => $title['blurb'],
				'post_content'   => $body,
				'post_author'    => $author,
				'post_date'      => $date['local'],
				'post_date_gmt'  => $date['gmt'],
				'comment_status' => 'open',
				'ping_status'    => 'closed',
			],
			true
		);

		if ( is_wp_error( $post_id ) ) {
			WP_CLI::warning( 'Could not create post: ' . $post_id->get_error_message() );
			return;
		}

		$post_id = (int) $post_id;
		update_post_meta( $post_id, self::FLAG, 1 );

		if ( 'standard' !== $kind ) {
			set_post_format( $post_id, $kind );
		}

		if ( '' !== $primary && isset( $this->made['cats'][ $primary ] ) ) {
			$secondary = $cat_slugs[ ( $slot * 5 + 2 ) % count( $cat_slugs ) ];
			$cat_ids   = [ $this->made['cats'][ $primary ] ];
			if ( $secondary !== $primary && 0 === $slot % 3 ) {
				$cat_ids[] = $this->made['cats'][ $secondary ];
			}
			wp_set_post_categories( $post_id, $cat_ids, false );
		}

		if ( ! empty( $this->made['tags'] ) ) {
			$want  = $this->rand_int( 2, 5 );
			$count = count( $this->made['tags'] );
			$pick  = [];
			for ( $i = 0; $i < $want; $i++ ) {
				$pick[] = $this->made['tags'][ ( $slot * 7 + $i * 5 + $this->offset( $kind ) ) % $count ];
			}
			wp_set_post_terms( $post_id, array_values( array_unique( $pick ) ), 'post_tag', false );
		}

		$modified = $date;
		if ( 0 === $index % 7 ) {
			$bump     = $this->rand_int( 2, 9 );
			$modified = $this->date_at( max( 0, $date['days'] - $bump ), 11, 45 );
		}

		$this->stamp_dates( $post_id, $modified['local'], $modified['gmt'], $date['local'], $date['gmt'] );

		$this->made['posts'][]     = $post_id;
		$this->records[ $post_id ] = [
			'kind'     => $kind,
			'slot'     => $slot,
			'index'    => $index,
			'title'    => $title,
			'primary'  => $primary,
			'date'     => $date,
			'featured' => ! $this->skips_featured( $kind, $slot ),
			'embed'    => ( 'video' === $kind && $this->uses_embed( $slot ) ),
			'frames'   => ( 'gallery' === $kind ) ? $this->gallery_size( $slot ) : 0,
		];

		if ( 'gallery' === $kind && 1 === $slot % 3 ) {
			$sticky = (array) get_option( 'sticky_posts', [] );
			if ( count( $sticky ) < 2 ) {
				$sticky[] = $post_id;
				update_option( 'sticky_posts', array_values( array_unique( $sticky ) ) );
			}
		}
	}

	/* ----------------------------------------------------------------- media */

	/**
	 * Sideload every image and video the demo items need.
	 */
	private function create_media() {
		$pool = $this->gallery_pool();

		foreach ( $this->records as $post_id => $record ) {
			if ( 'sponsor' === $record['kind'] ) {
				continue;
			}

			if ( $record['featured'] ) {
				$ratio = ( 'video' === $record['kind'] ) ? [ 1680, 945 ] : [ 1680, 2520 ];
				$image = $this->sideload_image(
					'featured-' . $record['index'],
					$ratio[0],
					$ratio[1],
					$post_id,
					[
						'post_title'   => $record['title']['title'],
						'post_excerpt' => $record['title']['caption'],
						'post_content' => 'Nocturne Reel original. Shot on assignment for “' . $record['title']['title'] . '”.',
						'menu_order'   => 0,
					],
					$record['title']['alt']
				);

				if ( $image ) {
					set_post_thumbnail( $post_id, $image );
					$this->records[ $post_id ]['thumb'] = $image;
				}
			}

			if ( 'gallery' === $record['kind'] && $record['frames'] > 0 ) {
				$this->records[ $post_id ]['gallery_ids'] = $this->attach_gallery( $post_id, $record, $pool );
			}

			if ( 'video' === $record['kind'] && ! $record['embed'] ) {
				$this->records[ $post_id ]['video'] = $this->attach_video( $post_id, $record );
			}
		}

		$this->create_site_media();
	}

	/**
	 * Pick this post's frames out of the shared gallery pool.
	 */
	private function attach_gallery( $post_id, $record, $pool ) {
		$this->seed_random( 'gallery', $record['index'] );

		$total  = count( $pool );
		$offset = $this->rand_int( 0, max( 0, $total - 1 ) );
		$ids    = [];

		for ( $i = 0; $i < $record['frames']; $i++ ) {
			$frame = $pool[ ( $offset + $i ) % $total ];
			$id    = $this->pool_attachment( $frame, $post_id );
			if ( $id ) {
				$ids[] = $id;
			}
		}

		return $ids;
	}

	/**
	 * The shared gallery frame pool: seed, caption, and alt for each photo.
	 */
	private function gallery_pool() {
		$pool     = [];
		$captions = $this->frame_captions();

		for ( $i = 0; $i < 48; $i++ ) {
			$caption = $captions[ $i % count( $captions ) ];
			$pool[]  = [
				'key'     => 'frame-' . $i,
				'index'   => $i,
				'title'   => 'Frame ' . str_pad( (string) ( $i + 1 ), 3, '0', STR_PAD_LEFT ) . ' — ' . $caption['title'],
				'caption' => $caption['caption'],
				'alt'     => $caption['alt'],
			];
		}

		return $pool;
	}

	/**
	 * Sideload a pooled frame once and reuse its id on later posts.
	 */
	private function pool_attachment( $frame, $post_id ) {
		if ( isset( $this->made['gallery'][ $frame['key'] ] ) ) {
			return $this->made['gallery'][ $frame['key'] ];
		}

		$id = $this->sideload_image(
			$frame['key'],
			1200,
			1800,
			$post_id,
			[
				'post_title'   => $frame['title'],
				'post_excerpt' => $frame['caption'],
				'post_content' => 'Nocturne Reel contact sheet frame. Credit: Nocturne Reel field team.',
				'menu_order'   => $frame['index'] + 1,
			],
			$frame['alt']
		);

		if ( $id ) {
			$this->made['gallery'][ $frame['key'] ] = $id;
		}

		return $id;
	}

	/**
	 * Sideload this post's own copy of a pooled video clip.
	 */
	private function attach_video( $post_id, $record ) {
		$clips = $this->video_clips();
		$clip  = $clips[ $record['slot'] % count( $clips ) ];
		$file  = $this->cached_video( $clip );

		if ( '' === $file ) {
			return 0;
		}

		$date = $this->post_date_of( $post_id );

		return $this->sideload_file(
			$file,
			$clip['slug'] . '-' . $record['slot'] . '.mp4',
			$post_id,
			[
				'post_title'    => $record['title']['title'] . ' — master file',
				'post_excerpt'  => $clip['caption'],
				'post_content'  => 'Source: ' . $clip['credit'],
				'menu_order'    => 0,
				'post_date'     => $date['local'],
				'post_date_gmt' => $date['gmt'],
			],
			''
		);
	}

	/**
	 * Draw the site icon and sideload the settings images.
	 */
	private function create_site_media() {
		$this->seed_random( 'site-media', 0 );

		$site_date = $this->date_at( 100, 9, 0 );
		$icon      = $this->draw_site_icon();
		if ( '' !== $icon ) {
			$this->made['site_icon'] = $this->sideload_file(
				$icon,
				'nocturne-reel-site-icon.png',
				0,
				[
					'post_title'    => 'Nocturne Reel site icon',
					'post_excerpt'  => 'Nocturne Reel monogram on the theme accent colour.',
					'menu_order'    => 0,
					'post_date'     => $site_date['local'],
					'post_date_gmt' => $site_date['gmt'],
				],
				'Nocturne Reel monogram'
			);
			wp_delete_file( $icon );
		}

		$this->made['default_thumb'] = $this->sideload_image(
			'default-thumbnail',
			1680,
			2520,
			0,
			[
				'post_title'   => 'Nocturne Reel fallback still',
				'post_excerpt' => 'Fallback still used when a post has no featured image.',
				'menu_order'   => 0,
			],
			'Empty street under a single sodium lamp'
		);

		$slugs = array_keys( $this->made['cats'] );
		foreach ( $slugs as $position => $slug ) {
			if ( 0 !== $position % 4 ) {
				continue;
			}

			$image = $this->sideload_image(
				'category-' . $slug,
				1680,
				945,
				0,
				[
					'post_title'   => 'Category still — ' . $slug,
					'post_excerpt' => 'Header still for the ' . str_replace( '-', ' ', $slug ) . ' section.',
					'menu_order'   => 0,
				],
				'Header still for the ' . str_replace( '-', ' ', $slug ) . ' section'
			);

			if ( $image ) {
				$this->made['term_imgs'][ $slug ] = $image;
			}
		}
	}

	/**
	 * Put the attachment ids and urls the templates read into the bodies.
	 */
	private function rewrite_bodies() {
		foreach ( $this->records as $post_id => $record ) {
			if ( 'sponsor' === $record['kind'] ) {
				continue;
			}

			$content = get_post_field( 'post_content', $post_id );
			$replace = '';

			if ( 'gallery' === $record['kind'] && ! empty( $record['gallery_ids'] ) ) {
				$replace = '[gallery ids="' . implode( ',', array_map( 'intval', $record['gallery_ids'] ) ) . '" columns="6" link="none"]';
			}

			if ( 'video' === $record['kind'] ) {
				if ( $record['embed'] ) {
					$clips   = $this->video_embeds();
					$replace = $clips[ $record['slot'] % count( $clips ) ];
				} elseif ( ! empty( $record['video'] ) ) {
					$url     = wp_get_attachment_url( (int) $record['video'] );
					$replace = $url ? '[video src="' . esc_url_raw( $url ) . '"]' : '';
				}
			}

			$updated = str_replace( '%%NIGHTSHADE_MEDIA%%', $replace, $content );
			if ( $updated === $content ) {
				continue;
			}

			$this->write_content( $post_id, $updated );
		}

		foreach ( $this->records as $post_id => $record ) {
			if ( 'sponsor' === $record['kind'] ) {
				continue;
			}
			// The theme owns _nightshade_gallery_count and _nightshade_duration.
			nightshade_cache_post_media_meta( $post_id );
		}
	}

	/* ------------------------------------------------------------------ meta */

	/**
	 * Write every meta field through the theme's own save handlers.
	 */
	private function create_meta() {
		$sponsor_ids = array_values( $this->made['sponsors'] );

		foreach ( $this->records as $post_id => $record ) {
			if ( 'sponsor' === $record['kind'] ) {
				$this->save_sponsor_meta( $post_id, $record['data'] );
				continue;
			}

			$this->seed_random( 'meta', $record['index'] );

			$layout = '';
			if ( 'gallery' === $record['kind'] ) {
				$pick = $record['slot'] % 3;
				if ( 0 === $pick ) {
					$layout = 'slider';
				} elseif ( 1 === $pick ) {
					$layout = 'grid';
				}
			}

			$live = ( 'video' === $record['kind'] && 0 === $record['slot'] % 5 ) ? '1' : '';

			$sponsor = '';
			if ( ! empty( $sponsor_ids ) ) {
				$choice = $record['index'] % 6;
				if ( 0 === $choice ) {
					$sponsor = (string) $sponsor_ids[ $record['slot'] % count( $sponsor_ids ) ];
				} elseif ( 1 === $choice ) {
					$sponsor = 'none';
				}
			}

			$this->with_post(
				[
					'nightshade_post_meta_nonce' => wp_create_nonce( 'nightshade_post_meta' ),
					'nightshade_gallery_layout'  => $layout,
					'nightshade_live'            => $live,
					'nightshade_sponsor'         => $sponsor,
				],
				static function () use ( $post_id ) {
					nightshade_save_post_meta( $post_id );
				}
			);

			update_post_meta( $post_id, '_nightshade_views', $this->counter( 40, 190000 ) );
			update_post_meta( $post_id, '_nightshade_likes', $this->counter( 0, 4200 ) );

			$this->records[ $post_id ]['layout']  = $layout;
			$this->records[ $post_id ]['live']    = ( '1' === $live );
			$this->records[ $post_id ]['sponsor'] = $sponsor;
		}

		$this->save_term_meta();
	}

	/**
	 * Store the sponsor copy fields through the theme's save handler.
	 */
	private function save_sponsor_meta( $post_id, $sponsor ) {
		$post = [ 'nightshade_sponsor_meta_nonce' => wp_create_nonce( 'nightshade_sponsor_meta' ) ];

		foreach ( [ 'badge', 'pill', 'label', 'detail', 'cta', 'url' ] as $field ) {
			$post[ 'nightshade_sponsor_' . $field ] = isset( $sponsor[ $field ] ) ? $sponsor[ $field ] : '';
		}

		$this->with_post(
			$post,
			static function () use ( $post_id ) {
				nightshade_save_sponsor_meta( $post_id );
			}
		);
	}

	/**
	 * Store the category icon and image through the theme's save handler.
	 */
	private function save_term_meta() {
		$icons = $this->category_icons();

		foreach ( $this->made['cats'] as $slug => $term_id ) {
			$icon  = isset( $icons[ $slug ] ) ? $icons[ $slug ] : '';
			$image = isset( $this->made['term_imgs'][ $slug ] ) ? (int) $this->made['term_imgs'][ $slug ] : 0;

			$this->with_post(
				[
					'nightshade_term_meta_nonce' => wp_create_nonce( 'nightshade_save_term_meta' ),
					'nightshade_cat_icon'        => $icon,
					'nightshade_cat_image'       => (string) $image,
				],
				static function () use ( $term_id ) {
					nightshade_save_term_meta( $term_id );
				}
			);
		}
	}

	/* -------------------------------------------------------------- comments */

	/**
	 * Create threaded comments on the post types whose templates show them.
	 */
	private function create_comments() {
		if ( $this->flags['no-comments'] ) {
			return;
		}

		$targets = $this->made['posts'];
		if ( isset( $this->made['pages']['about'] ) ) {
			$targets[] = $this->made['pages']['about'];
		}

		$bodies  = $this->comment_bodies();
		$people  = $this->commenters();
		$counter = 0;

		foreach ( $targets as $position => $post_id ) {
			$this->seed_random( 'comments', $position );

			$total = ( 0 === $position % 4 ) ? 0 : $this->rand_int( 1, 12 );
			$roots = [];

			for ( $i = 0; $i < $total; $i++ ) {
				$person = $people[ ( $position * 3 + $i ) % count( $people ) ];
				$body   = $bodies[ ( $position * 5 + $i * 3 ) % count( $bodies ) ];
				$parent = 0;

				if ( ! empty( $roots ) && 0 === $i % 3 ) {
					$parent = $roots[ $this->rand_int( 0, count( $roots ) - 1 ) ];
				}

				$post_date  = $this->post_date_of( $post_id );
				$after      = max( 1, (int) ( ( $this->anchor - strtotime( $post_date['gmt'] . ' +0000' ) ) / HOUR_IN_SECONDS ) );
				$hours      = $this->rand_int( 1, $after );
				$stamp      = strtotime( $post_date['gmt'] . ' +0000' ) + ( $hours * HOUR_IN_SECONDS );
				$stamp      = min( $stamp, $this->anchor );

				$comment_id = wp_insert_comment(
					[
						'comment_post_ID'      => $post_id,
						'comment_author'       => $person['name'],
						'comment_author_email' => $person['login'] . '@example.com',
						'comment_author_url'   => $person['url'],
						'comment_content'      => $body,
						'comment_parent'       => $parent,
						'comment_approved'     => 1,
						'comment_type'         => 'comment',
						'comment_date'         => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $stamp ) ),
						'comment_date_gmt'     => gmdate( 'Y-m-d H:i:s', $stamp ),
					]
				);

				if ( ! $comment_id ) {
					continue;
				}

				add_comment_meta( (int) $comment_id, self::FLAG, 1, true );
				++$counter;

				if ( 0 === $parent ) {
					$roots[] = (int) $comment_id;
				}
			}
		}

		$this->made['comments'] = $counter;
	}

	/* --------------------------------------------------------- menus, widgets */

	/**
	 * Create a menu for every location a template displays, and fill the sidebar.
	 */
	private function create_menus_and_widgets() {
		$locations = [];

		foreach ( $this->menus() as $location => $menu ) {
			$existing = wp_get_nav_menu_object( $menu['name'] );
			if ( $existing ) {
				continue;
			}

			$menu_id = wp_create_nav_menu( $menu['name'] );
			if ( is_wp_error( $menu_id ) ) {
				WP_CLI::warning( 'Could not create menu ' . $menu['name'] . ': ' . $menu_id->get_error_message() );
				continue;
			}

			$menu_id = (int) $menu_id;
			add_term_meta( $menu_id, self::FLAG, 1, true );
			$this->made['menus'][ $location ] = $menu_id;
			$locations[ $location ]           = $menu_id;

			foreach ( $menu['items'] as $order => $entry ) {
				$item_id = $this->add_menu_item( $menu_id, $entry, $order + 1 );
				if ( $item_id && ! empty( $entry['icon'] ) ) {
					$this->save_menu_icon( $menu_id, $item_id, $entry['icon'] );
				}
			}
		}

		if ( ! empty( $locations ) ) {
			$mods = (array) get_theme_mod( 'nav_menu_locations', [] );
			set_theme_mod( 'nav_menu_locations', array_merge( $mods, $locations ) );
		}

		$this->create_widgets();
	}

	/**
	 * Insert one nav menu item.
	 */
	private function add_menu_item( $menu_id, $entry, $order ) {
		$args = [
			'menu-item-title'     => $entry['title'],
			'menu-item-status'    => 'publish',
			'menu-item-position'  => $order,
			'menu-item-target'    => isset( $entry['target'] ) ? $entry['target'] : '',
		];

		if ( ! empty( $entry['page'] ) && isset( $this->made['pages'][ $entry['page'] ] ) ) {
			$args['menu-item-type']      = 'post_type';
			$args['menu-item-object']    = 'page';
			$args['menu-item-object-id'] = (int) $this->made['pages'][ $entry['page'] ];
		} elseif ( ! empty( $entry['category'] ) && isset( $this->made['cats'][ $entry['category'] ] ) ) {
			$args['menu-item-type']      = 'taxonomy';
			$args['menu-item-object']    = 'category';
			$args['menu-item-object-id'] = (int) $this->made['cats'][ $entry['category'] ];
		} else {
			$args['menu-item-type'] = 'custom';
			$args['menu-item-url']  = 'home' === $entry['url'] ? home_url( '/' ) : $entry['url'];
		}

		$item_id = wp_update_nav_menu_item( $menu_id, 0, $args );
		if ( is_wp_error( $item_id ) || ! $item_id ) {
			return 0;
		}

		update_post_meta( (int) $item_id, self::FLAG, 1 );

		return (int) $item_id;
	}

	/**
	 * Store a menu item's icon through the theme's save handler.
	 */
	private function save_menu_icon( $menu_id, $item_id, $icon ) {
		$this->with_post(
			[
				'update-nav-menu-nonce' => wp_create_nonce( 'update-nav_menu' ),
				'nightshade_menu_icon'  => [ $item_id => $icon ],
			],
			static function () use ( $menu_id, $item_id ) {
				nightshade_save_menu_item_icon( $menu_id, $item_id );
			}
		);
	}

	/**
	 * Put the theme's own widgets into its one sidebar.
	 */
	private function create_widgets() {
		$sidebars = (array) get_option( 'sidebars_widgets', [] );
		if ( ! empty( $sidebars['sidebar-main'] ) ) {
			return;
		}

		$categories = (array) get_option( 'widget_nightshade_categories', [] );
		$tags       = (array) get_option( 'widget_nightshade_tags', [] );

		$cat_index = $this->next_widget_index( $categories );
		$tag_index = $this->next_widget_index( $tags );

		$categories[ $cat_index ] = [
			'title' => 'Sections',
			'count' => 8,
		];
		$tags[ $tag_index ]       = [
			'title' => 'Tag index',
			'count' => 18,
		];

		$categories['_multiwidget'] = 1;
		$tags['_multiwidget']       = 1;

		update_option( 'widget_nightshade_categories', $categories );
		update_option( 'widget_nightshade_tags', $tags );

		$sidebars['sidebar-main'] = [
			'nightshade_categories-' . $cat_index,
			'nightshade_tags-' . $tag_index,
		];

		update_option( 'sidebars_widgets', $sidebars );

		$objects                  = $this->objects();
		$objects['widgets']       = [
			'widget_nightshade_categories' => $cat_index,
			'widget_nightshade_tags'       => $tag_index,
		];
		$this->save_objects( $objects );
	}

	/**
	 * The next free instance number in a widget option.
	 */
	private function next_widget_index( $option ) {
		$max = 1;
		foreach ( array_keys( $option ) as $key ) {
			if ( is_numeric( $key ) ) {
				$max = max( $max, (int) $key );
			}
		}

		return $max + 1;
	}

	/* -------------------------------------------------------------- settings */

	/**
	 * Fill the core identity settings and every theme options field.
	 */
	private function create_settings() {
		$brand = $this->brand();

		$this->write_customizer_values(
			[
				'blogname'        => $brand['name'],
				'blogdescription' => $brand['tagline'],
				'site_icon'       => (int) ( isset( $this->made['site_icon'] ) ? $this->made['site_icon'] : 0 ),
			]
		);

		update_option( 'show_on_front', 'posts' );

		$sponsors = array_values( $this->made['sponsors'] );
		$values   = [
			'nightshade_site_mode'               => 'mix',
			'nightshade_gallery_layout'          => 'grid',
			'nightshade_color_scheme'            => 'purple',
			'nightshade_default_thumbnail'       => (int) ( isset( $this->made['default_thumb'] ) ? $this->made['default_thumb'] : 0 ),
			'nightshade_gallery_download'        => 1,
			'nightshade_gallery_zip_max_files'   => 48,
			'nightshade_video_thumb_picker'      => 1,
			'nightshade_sponsor_single_default'  => isset( $sponsors[0] ) ? (int) $sponsors[0] : 0,
			'nightshade_sponsor_index_default'   => isset( $sponsors[1] ) ? (int) $sponsors[1] : ( isset( $sponsors[0] ) ? (int) $sponsors[0] : 0 ),
			'nightshade_sponsor_disable_fallback' => 0,
			'nightshade_show_term_descriptions'  => 1,
			'nightshade_social_x'                => $brand['social']['x'],
			'nightshade_social_youtube'          => $brand['social']['youtube'],
			'nightshade_social_instagram'        => $brand['social']['instagram'],
			'nightshade_social_github'           => $brand['social']['github'],
			'nightshade_hero_title'              => $brand['hero_title'],
			'nightshade_hero_text'               => $brand['hero_text'],
			'nightshade_copyright'               => $brand['copyright'],
		];

		$current = get_option( 'nightshade_options', [] );
		$current = is_array( $current ) ? $current : [];

		// nightshade_sanitize_options() is the theme's own save path for this option.
		update_option( 'nightshade_options', nightshade_sanitize_options( array_merge( $current, $values ) ) );
	}

	/**
	 * Write core settings through a Customizer manager, as the theme's own
	 * settings would be written if it registered any.
	 */
	private function write_customizer_values( $values ) {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Customizer settings are not registered under wp eval-file; the manager must be created by hand.
		$GLOBALS['wp_customize'] = new WP_Customize_Manager();
		$manager                 = $GLOBALS['wp_customize'];

		do_action( 'customize_register', $manager ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook: Customizer settings are not registered under wp eval-file.

		foreach ( $values as $id => $value ) {
			$setting = $manager->get_setting( $id );
			if ( ! $setting ) {
				WP_CLI::warning( 'No registered Customizer setting for ' . $id . '; skipped.' );
				continue;
			}

			$manager->set_post_value( $id, $value );
			$setting->save();
		}

		do_action( 'customize_save_after', $manager ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook: themes build derived values on it.
	}

	/* ---------------------------------------------------------------- backup */

	/**
	 * Snapshot every setting the import touches, once.
	 */
	private function backup_settings() {
		if ( false !== get_option( self::BACKUP, false ) ) {
			return;
		}

		$backup = [];
		foreach ( $this->backed_up_options() as $name ) {
			$value             = get_option( $name, null );
			$backup[ $name ] = [
				'existed' => ( null !== $value ),
				'value'   => $value,
			];
		}

		add_option( self::BACKUP, $backup, '', false );
	}

	/**
	 * The options `reset` and `purge` restore exactly.
	 */
	private function backed_up_options() {
		return [
			'theme_mods_' . get_stylesheet(),
			'site_logo',
			'sidebars_widgets',
			'sticky_posts',
			'widget_nightshade_categories',
			'widget_nightshade_tags',
			'blogname',
			'blogdescription',
			'site_icon',
			'show_on_front',
			'page_on_front',
			'page_for_posts',
			'nightshade_options',
		];
	}

	/**
	 * Put every backed-up setting back and drop the backup.
	 */
	private function restore_settings() {
		$backup = get_option( self::BACKUP, false );
		if ( ! is_array( $backup ) ) {
			return;
		}

		$mods_key = 'theme_mods_' . get_stylesheet();

		$this->restore_option( $mods_key, $backup );
		$this->restore_option( 'site_logo', $backup );
		$this->restore_option( $mods_key, $backup );

		foreach ( $backup as $name => $entry ) {
			if ( $mods_key === $name || 'site_logo' === $name ) {
				continue;
			}
			$this->restore_option( $name, $backup );
		}

		delete_option( self::BACKUP );
	}

	/**
	 * Restore one option to its recorded state.
	 */
	private function restore_option( $name, $backup ) {
		if ( ! isset( $backup[ $name ] ) ) {
			return;
		}

		if ( empty( $backup[ $name ]['existed'] ) ) {
			delete_option( $name );
			return;
		}

		$value = $backup[ $name ]['value'];

		if ( 'theme_mods_' . get_stylesheet() === $name && is_array( $value ) ) {
			$live = get_option( $name, [] );
			if ( is_array( $live ) && isset( $live['custom_css_post_id'] ) ) {
				$value['custom_css_post_id'] = $live['custom_css_post_id'];
			}
		}

		update_option( $name, $value );
	}

	/* ----------------------------------------------------------------- purge */

	/**
	 * Whether any flagged demo item is still on the site.
	 */
	private function has_demo_content() {
		return ! empty( $this->flagged_posts() ) || ! empty( $this->flagged_terms() ) || ! empty( $this->flagged_users() );
	}

	/**
	 * Every flagged post, attachment, sponsor, page, and menu item.
	 */
	private function flagged_posts() {
		$ids = get_posts(
			[
				'post_type'        => [ 'post', 'page', 'attachment', 'nav_menu_item', 'nightshade_sponsor' ],
				'post_status'      => 'any',
				'numberposts'      => -1,
				'fields'           => 'ids',
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => false,
			]
		);

		$flagged = [];
		foreach ( $ids as $id ) {
			if ( '' !== (string) get_post_meta( (int) $id, self::FLAG, true ) ) {
				$flagged[] = (int) $id;
			}
		}

		return $flagged;
	}

	/**
	 * Every flagged term, including the nav menu terms.
	 */
	private function flagged_terms() {
		$terms = get_terms(
			[
				'taxonomy'   => [ 'category', 'post_tag', 'nav_menu', 'post_format' ],
				'hide_empty' => false,
				'fields'     => 'ids',
			]
		);

		if ( is_wp_error( $terms ) ) {
			return [];
		}

		$flagged = [];
		foreach ( $terms as $term_id ) {
			if ( '' !== (string) get_term_meta( (int) $term_id, self::FLAG, true ) ) {
				$flagged[] = (int) $term_id;
			}
		}

		return $flagged;
	}

	/**
	 * Every flagged user.
	 */
	private function flagged_users() {
		$flagged = [];
		foreach ( get_users( [ 'fields' => 'ids' ] ) as $user_id ) {
			if ( '' !== (string) get_user_meta( (int) $user_id, self::FLAG, true ) ) {
				$flagged[] = (int) $user_id;
			}
		}

		return $flagged;
	}

	/**
	 * Delete every flagged item and restore the pre-import settings.
	 */
	private function purge() {
		$posts = $this->flagged_posts();
		$terms = $this->flagged_terms();

		$this->unschedule_demo_events( array_merge( $posts, $terms ) );
		$this->remove_widgets();

		foreach ( $posts as $post_id ) {
			if ( 'attachment' === get_post_type( $post_id ) ) {
				wp_delete_attachment( $post_id, true );
			}
		}

		foreach ( $posts as $post_id ) {
			$type = get_post_type( $post_id );
			if ( ! $type ) {
				continue;
			}
			if ( 'nav_menu_item' === $type ) {
				wp_delete_post( $post_id, true );
				continue;
			}
			wp_delete_post( $post_id, true );
		}

		$taxonomies = [];
		foreach ( $terms as $term_id ) {
			$term = get_term( $term_id );
			if ( ! $term instanceof WP_Term ) {
				continue;
			}
			$taxonomies[ $term->taxonomy ][] = $term_id;

			if ( 'nav_menu' === $term->taxonomy ) {
				wp_delete_nav_menu( $term_id );
				continue;
			}

			wp_delete_term( $term_id, $term->taxonomy );
		}

		foreach ( $this->flagged_users() as $user_id ) {
			wp_delete_user( $user_id, $this->admin_id() );
		}

		foreach ( $taxonomies as $taxonomy => $ids ) {
			if ( in_array( $taxonomy, [ 'category', 'post_tag' ], true ) ) {
				wp_update_term_count_now( $ids, $taxonomy );
			}
		}

		$this->restore_settings();
		delete_option( self::OBJECTS );

		$this->clear_caches();
	}

	/**
	 * Remove the demo widget instances from their widget options.
	 */
	private function remove_widgets() {
		$objects = $this->objects();
		if ( empty( $objects['widgets'] ) ) {
			return;
		}

		$sidebars = (array) get_option( 'sidebars_widgets', [] );

		foreach ( (array) $objects['widgets'] as $option_name => $index ) {
			$option = (array) get_option( $option_name, [] );
			unset( $option[ $index ] );
			update_option( $option_name, $option );

			$id_base = preg_replace( '/^widget_/', '', $option_name );
			foreach ( $sidebars as $sidebar => $widgets ) {
				if ( ! is_array( $widgets ) ) {
					continue;
				}
				$sidebars[ $sidebar ] = array_values( array_diff( $widgets, [ $id_base . '-' . $index ] ) );
			}
		}

		update_option( 'sidebars_widgets', $sidebars );
	}

	/**
	 * Unschedule cron events whose arguments name a demo item.
	 */
	private function unschedule_demo_events( $ids ) {
		$crons = _get_cron_array();
		if ( ! is_array( $crons ) ) {
			return;
		}

		$ids = array_map( 'intval', $ids );

		foreach ( $crons as $timestamp => $hooks ) {
			foreach ( (array) $hooks as $hook => $events ) {
				foreach ( (array) $events as $event ) {
					$args = isset( $event['args'] ) ? (array) $event['args'] : [];
					foreach ( $args as $arg ) {
						if ( is_scalar( $arg ) && in_array( (int) $arg, $ids, true ) ) {
							wp_unschedule_event( (int) $timestamp, $hook, $args );
							break 2;
						}
					}
				}
			}
		}
	}

	/* ---------------------------------------------------------------- caches */

	/**
	 * Drop the theme's own per-post caches and bump its menu cache version.
	 */
	private function clear_caches() {
		foreach ( $this->flagged_posts() as $post_id ) {
			delete_transient( 'nightshade_related_' . $post_id );
			delete_transient( 'nightshade_reading_time_' . $post_id );
			delete_transient( 'nightshade_gallery_ids_' . $post_id );
		}

		foreach ( $this->made['posts'] as $post_id ) {
			delete_transient( 'nightshade_related_' . $post_id );
			delete_transient( 'nightshade_reading_time_' . $post_id );
			delete_transient( 'nightshade_gallery_ids_' . $post_id );
		}

		nightshade_flush_tags_az_cache();
		nightshade_bust_llms_txt_cache();
		nightshade_bump_nav_menu_generation();

		unset( $GLOBALS['nightshade_options_cache'] );
	}

	/* ---------------------------------------------------------------- verify */

	/**
	 * Check every demo item against the data model, changing nothing.
	 */
	private function verify() {
		$posts     = 0;
		$sponsors  = 0;
		$icons     = $this->category_icons();
		$schema    = nightshade_options_schema();
		$options   = get_option( 'nightshade_options', [] );
		$options   = is_array( $options ) ? $options : [];

		foreach ( $this->flagged_posts() as $post_id ) {
			$type = get_post_type( $post_id );

			if ( 'nightshade_sponsor' === $type ) {
				++$sponsors;
				if ( '' === trim( (string) get_the_title( $post_id ) ) ) {
					$this->problem( $post_id, 'sponsor has no headline (post title)' );
				}
				foreach ( [ 'label', 'url' ] as $field ) {
					if ( '' === (string) get_post_meta( $post_id, '_nightshade_sponsor_' . $field, true ) ) {
						$this->problem( $post_id, 'sponsor meta _nightshade_sponsor_' . $field . ' is empty' );
					}
				}
				$url   = (string) get_post_meta( $post_id, '_nightshade_sponsor_url', true );
				$parts = $url ? wp_parse_url( $url ) : [];
				if ( '' !== $url && ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) ) {
					$this->problem( $post_id, 'sponsor url is not an absolute URL: ' . $url );
				}
				continue;
			}

			if ( 'post' !== $type ) {
				continue;
			}

			++$posts;
			$format = get_post_format( $post_id );
			$format = $format ? $format : 'standard';

			if ( '' === trim( (string) get_post_field( 'post_excerpt', $post_id ) ) ) {
				$this->problem( $post_id, 'post_excerpt is empty' );
			}
			if ( '' === trim( (string) get_post_field( 'post_content', $post_id ) ) ) {
				$this->problem( $post_id, 'post_content is empty' );
			}
			if ( empty( wp_get_post_categories( $post_id ) ) ) {
				$this->problem( $post_id, 'no category assigned' );
			}
			if ( count( wp_get_post_tags( $post_id, [ 'fields' => 'ids' ] ) ) < 2 ) {
				$this->problem( $post_id, 'fewer than 2 tags' );
			}
			if ( ! metadata_exists( 'post', $post_id, '_nightshade_views' ) ) {
				$this->problem( $post_id, '_nightshade_views is missing' );
			}
			if ( ! metadata_exists( 'post', $post_id, '_nightshade_likes' ) ) {
				$this->problem( $post_id, '_nightshade_likes is missing' );
			}

			$layout = (string) get_post_meta( $post_id, '_nightshade_gallery_layout', true );
			if ( '' !== $layout && ! in_array( $layout, [ 'grid', 'slider' ], true ) ) {
				$this->problem( $post_id, '_nightshade_gallery_layout holds an invalid value: ' . $layout );
			}
			if ( '' !== $layout && 'gallery' !== $format ) {
				$this->problem( $post_id, '_nightshade_gallery_layout set on a non-gallery post' );
			}

			$sponsor = (string) get_post_meta( $post_id, '_nightshade_sponsor', true );
			if ( '' !== $sponsor && 'none' !== $sponsor && 'nightshade_sponsor' !== get_post_type( (int) $sponsor ) ) {
				$this->problem( $post_id, '_nightshade_sponsor does not point at a sponsor: ' . $sponsor );
			}

			if ( 'gallery' === $format ) {
				$ids = nightshade_get_gallery_ids( $post_id );
				if ( count( $ids ) < 6 ) {
					$this->problem( $post_id, 'gallery post has ' . count( $ids ) . ' frames, expected at least 6' );
				}
				if ( 0 !== count( $ids ) % 6 ) {
					$this->problem( $post_id, 'gallery frame count ' . count( $ids ) . ' does not fill whole 6-column rows' );
				}
				if ( (int) get_post_meta( $post_id, '_nightshade_gallery_count', true ) !== count( $ids ) ) {
					$this->problem( $post_id, '_nightshade_gallery_count disagrees with the gallery shortcode' );
				}
			}

			if ( 'video' === $format ) {
				$content = (string) get_post_field( 'post_content', $post_id );
				$has     = ( false !== strpos( $content, '[video' ) ) || ( false !== strpos( $content, 'youtube.com/watch' ) );
				if ( ! $has ) {
					$this->problem( $post_id, 'video post carries neither a [video] shortcode nor an embed URL' );
				}
				if ( false !== strpos( $content, '[video' ) && '' === (string) get_post_meta( $post_id, '_nightshade_duration', true ) ) {
					$this->problem( $post_id, '_nightshade_duration is empty on a post with an attached video' );
				}
			}
		}

		foreach ( $this->flagged_terms() as $term_id ) {
			$term = get_term( $term_id );
			if ( ! $term instanceof WP_Term || 'category' !== $term->taxonomy ) {
				continue;
			}

			$icon = (string) get_term_meta( $term_id, 'nightshade_cat_icon', true );
			if ( '' === $icon && isset( $icons[ $term->slug ] ) && '' !== $icons[ $term->slug ] ) {
				$this->problem( $term_id, 'category ' . $term->slug . ' is missing nightshade_cat_icon' );
			}

			$image = (int) get_term_meta( $term_id, 'nightshade_cat_image', true );
			if ( $image && ! wp_attachment_is_image( $image ) ) {
				$this->problem( $term_id, 'category ' . $term->slug . ' nightshade_cat_image is not an image' );
			}
		}

		foreach ( array_keys( $schema ) as $key ) {
			if ( ! array_key_exists( $key, $options ) ) {
				$this->problem( 0, 'theme option ' . $key . ' is missing' );
			}
		}

		if ( nightshade_sanitize_options( $options ) !== $options ) {
			$this->problem( 0, 'nightshade_options does not survive the theme\'s own sanitizer unchanged' );
		}

		foreach ( [ 'nightshade_hero_title', 'nightshade_hero_text', 'nightshade_copyright', 'nightshade_social_x', 'nightshade_social_youtube', 'nightshade_social_instagram', 'nightshade_social_github' ] as $key ) {
			if ( '' === trim( (string) ( isset( $options[ $key ] ) ? $options[ $key ] : '' ) ) ) {
				$this->problem( 0, 'theme option ' . $key . ' is empty' );
			}
		}

		if ( 'ORIGINAL-TITLE' === get_option( 'blogname' ) || '' === trim( (string) get_option( 'blogname' ) ) ) {
			$this->problem( 0, 'blogname was not set to the demo brand' );
		}
		if ( '' === trim( (string) get_option( 'blogdescription' ) ) ) {
			$this->problem( 0, 'blogdescription is empty' );
		}
		if ( ! (int) get_option( 'site_icon' ) ) {
			$this->problem( 0, 'site_icon is not set' );
		}

		foreach ( [ 'partner_chips', 'top_primary', 'sidebar_primary', 'sites_we_like', 'footer_sticky_mobile', 'footer_sticky_desktop' ] as $location ) {
			if ( ! has_nav_menu( $location ) ) {
				$this->problem( 0, 'nav menu location ' . $location . ' has no menu' );
			}
		}

		$sidebars = (array) get_option( 'sidebars_widgets', [] );
		if ( empty( $sidebars['sidebar-main'] ) ) {
			$this->problem( 0, 'sidebar-main has no widgets' );
		}

		foreach ( [ 'about', 'contact', 'privacy', 'categories', 'tags' ] as $slug ) {
			if ( ! get_page_by_path( $slug ) ) {
				$this->problem( 0, 'page /' . $slug . '/ is missing' );
			}
		}

		WP_CLI::line( sprintf( 'Checked %d posts and %d sponsors.', $posts, $sponsors ) );

		if ( empty( $this->problems ) ) {
			WP_CLI::success( 'verify: every demo field holds a valid value in the shape the theme stores.' );
			return;
		}

		foreach ( $this->problems as $problem ) {
			WP_CLI::line( $problem );
		}

		WP_CLI::error( sprintf( 'verify found %d problem(s).', count( $this->problems ) ) );
	}

	/**
	 * Record one verify problem.
	 */
	private function problem( $id, $message ) {
		$this->problems[] = $id ? '#' . (int) $id . ': ' . $message : $message;
	}

	/* ----------------------------------------------------------- media helpers */

	/**
	 * Download a deterministic picsum photo, cached, and sideload it.
	 */
	private function sideload_image( $key, $width, $height, $parent_id, $post_data, $alt ) {
		$file = $this->cached_photo( $key, $width, $height );
		if ( '' === $file ) {
			return 0;
		}

		if ( ! isset( $post_data['post_date'] ) ) {
			$date                       = $this->post_date_of( $parent_id );
			$post_data['post_date']     = $date['local'];
			$post_data['post_date_gmt'] = $date['gmt'];
		}

		return $this->sideload_file( $file, basename( $file ), $parent_id, $post_data, $alt );
	}

	/**
	 * Copy a cached file into the media library and flag the attachment.
	 */
	private function sideload_file( $file, $filename, $parent_id, $post_data, $alt ) {
		$temp = wp_tempnam( $filename );
		if ( ! $temp || ! copy( $file, $temp ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy -- media_handle_sideload() deletes tmp_name, so the cached download is copied first.
			if ( $temp ) {
				wp_delete_file( $temp );
			}
			++$this->failed;

			return 0;
		}

		$attachment_id = media_handle_sideload(
			[
				'name' => $filename,
				'tmp_name' => $temp,
			],
			(int) $parent_id,
			null,
			$post_data
		);

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $temp );
			WP_CLI::warning( 'Sideload failed for ' . $filename . ': ' . $attachment_id->get_error_message() );
			++$this->failed;

			return 0;
		}

		$attachment_id = (int) $attachment_id;
		update_post_meta( $attachment_id, self::FLAG, 1 );

		if ( '' !== $alt ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
		}

		++$this->images;

		return $attachment_id;
	}

	/**
	 * The cached path of a picsum photo, downloading it if needed.
	 */
	private function cached_photo( $key, $width, $height ) {
		$attempt = 0;

		while ( $attempt < 4 ) {
			$seed     = 0 === $attempt ? $key : $key . '-r' . $attempt;
			$existing = glob( $this->cache . '/' . $seed . '-' . $width . 'x' . $height . '-p*.jpg' );

			if ( is_array( $existing ) && ! empty( $existing ) ) {
				$path  = $existing[0];
				$photo = $this->photo_id_from_path( $path );
				if ( ! isset( $this->seen_photos[ $photo ] ) ) {
					$this->seen_photos[ $photo ] = $path;

					return $path;
				}
				if ( $this->seen_photos[ $photo ] === $path ) {
					return $path;
				}
				++$attempt;
				continue;
			}

			$url  = 'https://picsum.photos/seed/' . rawurlencode( $seed ) . '/' . (int) $width . '/' . (int) $height . '.jpg';
			$temp = $this->download( $url );

			if ( '' === $temp ) {
				return '';
			}

			$photo = '' !== $this->last_photo_id ? $this->last_photo_id : md5_file( $temp );

			if ( isset( $this->seen_photos[ $photo ] ) ) {
				wp_delete_file( $temp );
				++$attempt;
				continue;
			}

			$path = $this->cache . '/' . $seed . '-' . $width . 'x' . $height . '-p' . $photo . '.jpg';
			if ( ! rename( $temp, $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- moving a download into the importer's own cache directory.
				wp_delete_file( $temp );

				return '';
			}

			$this->seen_photos[ $photo ] = $path;

			return $path;
		}

		WP_CLI::warning( 'Could not find an unused photo for seed ' . $key . '.' );

		return '';
	}

	/**
	 * Read the picsum photo id back out of a cached file name.
	 */
	private function photo_id_from_path( $path ) {
		if ( preg_match( '/-p([A-Za-z0-9]+)\.jpg$/', basename( $path ), $match ) ) {
			return $match[1];
		}

		return md5_file( $path );
	}

	/**
	 * The cached path of a video clip, downloading it if needed.
	 */
	private function cached_video( $clip ) {
		$path = $this->cache . '/' . $clip['slug'] . '.mp4';

		if ( file_exists( $path ) && filesize( $path ) > 0 ) {
			return $path;
		}

		$temp = $this->download( $clip['url'] );
		if ( '' === $temp ) {
			return '';
		}

		if ( ! rename( $temp, $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- moving a download into the importer's own cache directory.
			wp_delete_file( $temp );

			return '';
		}

		return $path;
	}

	/**
	 * Download one URL with retries, recording the picsum photo id.
	 */
	private function download( $url ) {
		$this->last_photo_id = '';

		add_action( 'http_api_debug', [ $this, 'capture_photo_id' ], 10, 5 );

		$file = '';
		for ( $try = 1; $try <= 3; $try++ ) {
			$result = download_url( $url, 60 );
			if ( ! is_wp_error( $result ) ) {
				$file = $result;
				break;
			}
			WP_CLI::warning( 'Download attempt ' . $try . ' failed for ' . $url . ': ' . $result->get_error_message() );
		}

		remove_action( 'http_api_debug', [ $this, 'capture_photo_id' ], 10 );

		if ( '' === $file ) {
			++$this->failed;
		}

		return $file;
	}

	/**
	 * Read picsum's photo id off the response, so two seeds cannot share a photo.
	 */
	public function capture_photo_id( $response, $context, $transport, $parsed_args, $url ) {
		unset( $context, $transport, $parsed_args, $url );

		if ( is_wp_error( $response ) || ! is_array( $response ) ) {
			return;
		}

		$headers = isset( $response['headers'] ) ? $response['headers'] : null;
		if ( ! $headers ) {
			return;
		}

		$id = is_object( $headers ) && method_exists( $headers, 'offsetGet' ) ? $headers->offsetGet( 'picsum-id' ) : null;
		if ( ! $id && is_array( $headers ) && isset( $headers['picsum-id'] ) ) {
			$id = $headers['picsum-id'];
		}

		if ( $id ) {
			$this->last_photo_id = preg_replace( '/[^A-Za-z0-9]/', '', (string) $id );
		}
	}

	/**
	 * Draw the brand's site icon with GD, at 512px square.
	 */
	private function draw_site_icon() {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			WP_CLI::warning( 'GD is unavailable, so no site icon was drawn.' );

			return '';
		}

		$size  = 512;
		$image = imagecreatetruecolor( $size, $size );
		$plum  = imagecolorallocate( $image, 45, 22, 66 );
		$lilac = imagecolorallocate( $image, 196, 164, 255 );

		imagefilledrectangle( $image, 0, 0, $size, $size, $plum );

		$font = $this->find_font();
		if ( '' !== $font ) {
			$box  = imagettfbbox( 300, 0, $font, 'N' );
			$left = (int) ( ( $size - ( $box[2] - $box[0] ) ) / 2 ) - $box[0];
			$top  = (int) ( ( $size + ( $box[1] - $box[7] ) ) / 2 );
			imagettftext( $image, 300, 0, $left, $top, $lilac, $font, 'N' );
		} else {
			$small = imagecreatetruecolor( 32, 32 );
			imagefilledrectangle( $small, 0, 0, 32, 32, $plum );
			imagestring( $small, 5, 12, 10, 'N', $lilac );
			imagecopyresampled( $image, $small, 0, 0, 0, 0, $size, $size, 32, 32 );
		}

		$path = wp_tempnam( 'nocturne-reel-site-icon.png' );
		imagepng( $image, $path );

		return $path;
	}

	/**
	 * The first usable TrueType font on this machine, or '' when there is none.
	 */
	private function find_font() {
		if ( ! function_exists( 'imagettftext' ) ) {
			return '';
		}

		$candidates = [
			'/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
			'/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
			'/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
			'/usr/share/fonts/liberation-sans/LiberationSans-Bold.ttf',
			'/Library/Fonts/Arial Bold.ttf',
			'/System/Library/Fonts/Supplemental/Arial Bold.ttf',
		];

		foreach ( $candidates as $candidate ) {
			if ( is_readable( $candidate ) ) {
				return $candidate;
			}
		}

		return '';
	}

	/* ------------------------------------------------------------- utilities */

	/**
	 * Seed the generator for one item, then discard a draw so a skipped item
	 * cannot shift the ones after it.
	 */
	private function seed_random( $type, $index ) {
		mt_srand( crc32( $this->flags['seed'] . ':' . $type . ':' . (int) $index ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_seeding_mt_srand -- seed=N must make every choice repeatable.
		mt_rand(); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- the discarded draw keeps later items stable.
	}

	/**
	 * One seeded integer.
	 */
	private function rand_int( $min, $max ) {
		if ( $max <= $min ) {
			return (int) $min;
		}

		return mt_rand( (int) $min, (int) $max ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seed=N must make every choice repeatable.
	}

	/**
	 * A counter value with a realistic long tail.
	 */
	private function counter( $min, $max ) {
		$roll = $this->rand_int( 0, 100 );

		if ( $roll > 94 ) {
			return $this->rand_int( (int) ( $max * 0.6 ), $max );
		}
		if ( $roll > 70 ) {
			return $this->rand_int( (int) ( $max * 0.12 ), (int) ( $max * 0.45 ) );
		}
		if ( $roll > 8 ) {
			return $this->rand_int( $min, (int) ( $max * 0.08 ) );
		}

		return $min;
	}

	/**
	 * A date that many whole days before the anchor, at the given local time.
	 */
	private function date_at( $days, $hour, $minute ) {
		$stamp = $this->anchor - ( max( 0, (int) $days ) * DAY_IN_SECONDS ) + ( (int) $hour * HOUR_IN_SECONDS ) + ( (int) $minute * MINUTE_IN_SECONDS );
		$stamp = min( $stamp, $this->anchor );

		$gmt = gmdate( 'Y-m-d H:i:s', $stamp );

		return [
			'gmt'   => $gmt,
			'local' => get_date_from_gmt( $gmt ),
			'days'  => (int) $days,
			'stamp' => $stamp,
		];
	}

	/**
	 * The publication date of one planned post: a third inside the last week.
	 */
	private function post_date( $index ) {
		$this->seed_random( 'date', $index );

		$roll = $this->rand_int( 0, 99 );

		if ( $roll < 34 ) {
			$days = $this->rand_int( 0, 6 );
		} elseif ( $roll < 70 ) {
			$days = $this->rand_int( 7, 45 );
		} else {
			$days = $this->rand_int( 46, 120 );
		}

		return $this->date_at( $days, $this->rand_int( 6, 23 ), $this->rand_int( 0, 59 ) );
	}

	/**
	 * A stored post's own date, for attachments and comments.
	 */
	private function post_date_of( $post_id ) {
		$post = $post_id ? get_post( (int) $post_id ) : null;

		if ( ! $post ) {
			return $this->date_at( 100, 9, 0 );
		}

		return [
			'gmt'   => $post->post_date_gmt,
			'local' => $post->post_date,
			'days'  => 0,
			'stamp' => (int) strtotime( $post->post_date_gmt . ' +0000' ),
		];
	}

	/**
	 * Set a post's dates without letting wp_update_post() stamp "now".
	 */
	private function stamp_dates( $post_id, $modified, $modified_gmt, $date = '', $date_gmt = '' ) {
		global $wpdb;

		$data   = [
			'post_modified'     => $modified,
			'post_modified_gmt' => $modified_gmt,
		];
		$format = [ '%s', '%s' ];

		if ( '' !== $date ) {
			$data['post_date']     = $date;
			$data['post_date_gmt'] = $date_gmt;
			$format[]              = '%s';
			$format[]              = '%s';
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- wp_update_post() would stamp post_modified with the current time, which must stay at or before the anchor.
		$wpdb->update( $wpdb->posts, $data, [ 'ID' => (int) $post_id ], $format, [ '%d' ] );

		clean_post_cache( (int) $post_id );
	}

	/**
	 * Replace a post's body after media ids are known, keeping its dates.
	 */
	private function write_content( $post_id, $content ) {
		global $wpdb;

		$post = get_post( (int) $post_id );
		if ( ! $post ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- the body carries attachment ids known only after sideloading; wp_update_post() would move post_modified past the anchor.
		$wpdb->update(
			$wpdb->posts,
			[ 'post_content' => $content ],
			[ 'ID' => (int) $post_id ],
			[ '%s' ],
			[ '%d' ]
		);

		clean_post_cache( (int) $post_id );
	}

	/**
	 * Run a callback with a temporary $_POST, then put the original back.
	 */
	private function with_post( $values, $callback ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- $_POST is being written, not read: the theme's own save handlers require it.
		$original = $_POST;
		$_POST    = $values; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___POST -- the theme's save handlers read their fields and nonce from $_POST.

		$callback();

		$_POST = $original; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- restoring the request state.
	}

	/**
	 * The ids the purge needs that are not flagged in place.
	 */
	private function objects() {
		$objects = get_option( self::OBJECTS, [] );

		return is_array( $objects ) ? $objects : [];
	}

	/**
	 * Store the object list.
	 */
	private function save_objects( $objects ) {
		update_option( self::OBJECTS, $objects, false );
	}

	/**
	 * The first administrator's id.
	 */
	private function admin_id() {
		static $admin = 0;

		if ( ! $admin ) {
			$admins = get_users(
				[
					'role' => 'administrator',
					'number' => 1,
					'orderby' => 'ID',
					'order' => 'ASC',
					'fields' => 'ids',
				]
			);
			$admin  = empty( $admins ) ? get_current_user_id() : (int) $admins[0];
		}

		return $admin;
	}

	/**
	 * A stable per-kind offset, so the three kinds do not share term picks.
	 */
	private function offset( $kind ) {
		$offsets = [
			'video' => 0,
			'gallery' => 4,
			'standard' => 8,
		];

		return isset( $offsets[ $kind ] ) ? $offsets[ $kind ] : 0;
	}

	/**
	 * Whether this post is one of the two left without a featured image, so the
	 * theme's default-thumbnail fallback shows.
	 */
	private function skips_featured( $kind, $slot ) {
		return ( 'standard' === $kind && 4 === $slot ) || ( 'gallery' === $kind && 7 === $slot );
	}

	/**
	 * Whether this video post uses an oEmbed URL instead of an attached file.
	 */
	private function uses_embed( $slot ) {
		return in_array( $slot, [ 3, 11 ], true );
	}

	/**
	 * Frames in one gallery: whole rows of the six-column desktop grid, and
	 * the count each post's own title or blurb names.
	 */
	private function gallery_size( $slot ) {
		$sizes = [ 18, 12, 6, 12, 12, 6, 12, 18, 18, 12, 12, 12, 6, 6, 12 ];

		return $sizes[ $slot % count( $sizes ) ];
	}

	/**
	 * Target word count, so reading times spread from 1 to 6 minutes.
	 */
	private function body_length( $kind, $slot ) {
		if ( 'standard' === $kind ) {
			$steps = [ 3, 6, 9, 12, 14, 5, 8, 11 ];

			return $steps[ $slot % count( $steps ) ];
		}

		$steps = [ 1, 2, 3, 1, 2, 4 ];

		return $steps[ $slot % count( $steps ) ];
	}

	/* ------------------------------------------------------------------ copy */

	/**
	 * The one brand profile every setting and page is written from.
	 */
	private function brand() {
		return [
			'name'       => 'Nocturne Reel',
			'tagline'    => 'Night-shift film and photography from cities after dark',
			'hero_title' => 'The Night Index',
			'hero_text'  => 'Short video essays and photo sets shot between dusk and the first train. A new reel every Thursday, a new set every Sunday, and field notes in between.',
			'copyright'  => '© ' . gmdate( 'Y', $this->anchor ) . ' Nocturne Reel — shot after dark in Ashvale.',
			'email'      => 'desk@example.com',
			'phone'      => '555-0142',
			'address'    => '214 Lantern Row, Studio 9, Ashvale OR 97001',
			'hours'      => 'Desk hours: Tuesday to Saturday, 6pm – 2am',
			'social'     => [
				'x'         => 'https://x.com/nocturnereel',
				'youtube'   => 'https://www.youtube.com/@nocturnereel',
				'instagram' => 'https://www.instagram.com/nocturnereel',
				'github'    => 'https://github.com/nocturnereel',
			],
		];
	}

	/**
	 * The demo authors.
	 */
	private function authors() {
		return [
			[
				'login' => 'mara-okonkwo',
				'name' => 'Mara Okonkwo',
				'first' => 'Mara',
				'last' => 'Okonkwo',
				'bio' => 'Shoots the last hour before sunrise and writes the Thursday reel notes.',
			],
			[
				'login' => 'elias-varga',
				'name' => 'Elias Varga',
				'first' => 'Elias',
				'last' => 'Varga',
				'bio' => 'Long-exposure work on bridges, freight yards, and anything that hums.',
			],
			[
				'login' => 'jun-tabata',
				'name' => 'Jun Tabata',
				'first' => 'Jun',
				'last' => 'Tabata',
				'bio' => 'Handheld 35mm, pushed two stops, mostly in weather nobody asked for.',
			],
			[
				'login' => 'sofia-brandt',
				'name' => 'Sofia Brandt',
				'first' => 'Sofia',
				'last' => 'Brandt',
				'bio' => '',
			],
			[
				'login' => 'daniel-reyes',
				'name' => 'Daniel Reyes',
				'first' => 'Daniel',
				'last' => 'Reyes',
				'bio' => 'Cuts the video essays and keeps the archive honest.',
			],
			[
				'login' => 'ines-halloran',
				'name' => 'Inés Halloran',
				'first' => 'Inés',
				'last' => 'Halloran',
				'bio' => 'Interviews night workers; carries two recorders and no tripod.',
			],
		];
	}

	/**
	 * The categories, their slugs, and their archive descriptions.
	 */
	private function categories() {
		return [
			[
				'name' => 'Neon Streets',
				'slug' => 'neon-streets',
				'description' => 'Signage, shopfronts, and the colour cast they throw across a wet pavement.',
			],
			[
				'name' => 'Night Transit',
				'slug' => 'night-transit',
				'description' => 'Last trains, night buses, and the platforms between them.',
			],
			[
				'name' => 'Rooftops',
				'slug' => 'rooftops',
				'description' => 'Work made above the fourth floor, usually with permission.',
			],
			[
				'name' => 'Rain and Reflections',
				'slug' => 'rain-and-reflections',
				'description' => 'Everything the city does twice when the ground is wet.',
			],
			[
				'name' => 'Diners and Bars',
				'slug' => 'diners-and-bars',
				'description' => '',
			],
			[
				'name' => 'Harbour Nights',
				'slug' => 'harbour-nights',
				'description' => 'Container cranes, fish markets, and the two hours before a tide turns.',
			],
			[
				'name' => 'Long Exposure',
				'slug' => 'long-exposure',
				'description' => 'Thirty seconds and up: what stays still and what does not.',
			],
			[
				'name' => 'Film Stocks',
				'slug' => 'film-stocks',
				'description' => 'Notes on the emulsions we still shoot, and the ones we gave up on.',
			],
			[
				'name' => 'Gear Notes',
				'slug' => 'gear-notes',
				'description' => 'What we actually carry, and what stayed in the bag all season.',
			],
			[
				'name' => 'Interviews',
				'slug' => 'interviews',
				'description' => '',
			],
			[
				'name' => 'Field Reports',
				'slug' => 'field-reports',
				'description' => 'Where we went, what it cost, and whether it was worth the taxi home.',
			],
			[
				'name' => 'Archive Finds',
				'slug' => 'archive-finds',
				'description' => 'Frames pulled back out of the drive, two or three years late.',
			],
		];
	}

	/**
	 * The Font Awesome class stored on each category, with one left empty so the
	 * theme's icon fallback shows too.
	 */
	private function category_icons() {
		return [
			'neon-streets'         => 'fa-solid fa-lightbulb',
			'night-transit'        => 'fa-solid fa-train-subway',
			'rooftops'             => 'fa-solid fa-building',
			'rain-and-reflections' => 'fa-solid fa-cloud-rain',
			'diners-and-bars'      => 'fa-solid fa-mug-hot',
			'harbour-nights'       => 'fa-solid fa-anchor',
			'long-exposure'        => 'fa-solid fa-stopwatch',
			'film-stocks'          => 'fa-solid fa-film',
			'gear-notes'           => '',
			'interviews'           => 'fa-solid fa-microphone-lines',
			'field-reports'        => 'fa-solid fa-map-location-dot',
			'archive-finds'        => 'fa-solid fa-box-archive',
		];
	}

	/**
	 * The tag pool.
	 */
	private function tags() {
		return [
			'neon',
			'sodium light',
			'wet pavement',
			'long exposure',
			'handheld',
			'tripod',
			'35mm',
			'120 film',
			'push processing',
			'Portra 800',
			'Cinestill 800T',
			'HP5',
			'last train',
			'night bus',
			'platform',
			'freight yard',
			'bridge',
			'underpass',
			'rooftop',
			'fire escape',
			'skyline',
			'crane',
			'harbour',
			'dry dock',
			'diner',
			'late bar',
			'jukebox',
			'kitchen pass',
			'night shift',
			'security desk',
			'rain',
			'fog',
			'frost',
			'steam vent',
			'puddle',
			'reflection',
			'blue hour',
			'first light',
			'closing time',
			'four am',
			'street portrait',
			'interview',
			'field notes',
			'contact sheet',
			'gear test',
			'archive',
			'colour grade',
			'sound design',
		];
	}

	/**
	 * The pages the theme's templates, menus, and footer link to.
	 */
	private function pages() {
		$brand = $this->brand();

		return [
			[
				'title'    => 'About Nocturne Reel',
				'slug'     => 'about',
				'excerpt'  => 'Who makes the reels, where we shoot, and what we will not publish.',
				'comments' => true,
				'content'  => '<p>Nocturne Reel is a small crew of six that works between dusk and the first train. We publish one video essay a week and one photo set on Sunday, plus field notes when a shoot is interesting enough to write about.</p>'
					. '<h2>What we publish</h2>'
					. '<p>Every reel is shot on location, cut in one sitting, and released with the frame stills that did not make it. Photo sets are contact sheets first: we would rather show you eighteen frames in order than three that have been argued over for a month.</p>'
					. '<ul><li>Video essays, six to twelve minutes, released Thursday.</li><li>Photo sets of six to eighteen frames, released Sunday.</li><li>Interviews with people whose shift starts when ours does.</li></ul>'
					. '<h2>What we will not publish</h2>'
					. '<p>No frames of anyone asleep in public, no addresses, and no rooftop we reached by climbing a fence. If you appear in a set and want out, mail the desk and it is gone the same night.</p>'
					. '<blockquote><p>The city is not more honest at night. It is just quieter, and you can hear yourself decide what to point the camera at.</p></blockquote>',
			],
			[
				'title'    => 'Contact the desk',
				'slug'     => 'contact',
				'excerpt'  => 'Pitches, corrections, takedown requests, and where to find the studio.',
				'comments' => false,
				'content'  => '<p>The desk reads everything, usually within two nights. Pitches should be one paragraph and one link; we will ask for more if it lands.</p>'
					. '<h2>Studio</h2>'
					. '<p>' . esc_html( $brand['address'] ) . '<br>' . esc_html( $brand['hours'] ) . '<br>Telephone ' . esc_html( $brand['phone'] ) . '<br>Email <a href="mailto:' . esc_attr( $brand['email'] ) . '">' . esc_html( $brand['email'] ) . '</a></p>'
					. '<h2>Corrections and takedowns</h2>'
					. '<p>Mark the subject line <strong>CORRECTION</strong> or <strong>TAKEDOWN</strong> and it jumps the queue. Takedowns are honoured without argument.</p>'
					. '<ul><li>Pitches: one paragraph, one link.</li><li>Prints and licensing: tell us the frame number.</li><li>Press: we answer before 2am.</li></ul>',
			],
			[
				'title'    => 'Privacy',
				'slug'     => 'privacy',
				'excerpt'  => 'What this site stores, what it counts, and what it never keeps.',
				'comments' => false,
				'content'  => '<p>This site counts a view once per reader per day and stores a short, one-way fingerprint to do it. The fingerprint cannot be turned back into an address.</p>'
					. '<h2>Comments</h2>'
					. '<p>Leaving a comment stores the name and email you type, and nothing else. Tick the box and your browser remembers them for next time; leave it and nothing is saved.</p>'
					. '<h2>Third parties</h2>'
					. '<p>Fonts and icons load from public content networks. There is no advertising network, no analytics product, and no tracking pixel anywhere on the site.</p>'
					. '<ul><li>Views: counted once a day, anonymously.</li><li>Likes: stored against the post, never against you.</li><li>Email: only what you type into a comment.</li></ul>',
			],
			[
				'title'    => 'Sections',
				'slug'     => 'categories',
				'excerpt'  => 'Every section of the archive, with a still and a post count.',
				'comments' => false,
				'template' => 'template-pages/template-categories.php',
				'content'  => '<p>Twelve sections, ordered the way we file them in the studio. Pick one to see every reel and set it holds.</p>',
			],
			[
				'title'    => 'Tags A–Z',
				'slug'     => 'tags',
				'excerpt'  => 'Every tag in the archive, grouped by first letter.',
				'comments' => false,
				'template' => 'template-pages/template-tags-az.php',
				'content'  => '<p>Tags are how the archive is really organised: stock, weather, hour, and place.</p>',
			],
		];
	}

	/**
	 * One menu per navigation location a template displays, with a Font Awesome
	 * icon on the items whose location renders one.
	 */
	private function menus() {
		return [
			'partner_chips'         => [
				'name'  => 'Nocturne Reel — Partners',
				'items' => [
					[
						'title' => 'Lantern Row Film Lab',
						'url' => 'https://example.com/lantern-row-film-lab',
						'icon' => 'fa-solid fa-flask',
						'target' => '_blank',
					],
					[
						'title' => 'Halide Press',
						'url' => 'https://example.com/halide-press',
						'icon' => 'fa-solid fa-print',
						'target' => '_blank',
					],
					[
						'title' => 'Blue Hour Supply',
						'url' => 'https://example.com/blue-hour-supply',
						'icon' => 'fa-solid fa-screwdriver-wrench',
						'target' => '_blank',
					],
					[
						'title' => 'Grain Society',
						'url' => 'https://example.com/grain-society',
						'icon' => 'fa-solid fa-users',
						'target' => '_blank',
					],
				],
			],
			'top_primary'           => [
				'name'  => 'Nocturne Reel — Top',
				'items' => [
					[
						'title' => 'index',
						'url' => 'home',
					],
					[
						'title' => 'sections',
						'page' => 'categories',
					],
					[
						'title' => 'tags',
						'page' => 'tags',
					],
					[
						'title' => 'about',
						'page' => 'about',
					],
				],
			],
			'sidebar_primary'       => [
				'name'  => 'Nocturne Reel — Sidebar',
				'items' => [
					[
						'title' => 'Index',
						'url' => 'home',
						'icon' => 'fa-solid fa-terminal',
					],
					[
						'title' => 'Sections',
						'page' => 'categories',
						'icon' => 'fa-solid fa-border-all',
					],
					[
						'title' => 'Tags A–Z',
						'page' => 'tags',
						'icon' => 'fa-solid fa-hashtag',
					],
					[
						'title' => 'Long Exposure',
						'category' => 'long-exposure',
						'icon' => 'fa-solid fa-stopwatch',
					],
					[
						'title' => 'Night Transit',
						'category' => 'night-transit',
						'icon' => 'fa-solid fa-train-subway',
					],
					[
						'title' => 'About',
						'page' => 'about',
						'icon' => 'fa-solid fa-circle-info',
					],
					[
						'title' => 'Contact',
						'page' => 'contact',
						'icon' => 'fa-solid fa-envelope',
					],
				],
			],
			'sites_we_like'         => [
				'name'  => 'Nocturne Reel — Sites We Like',
				'items' => [
					[
						'title' => 'Ashvale Transit Museum',
						'url' => 'https://example.com/ashvale-transit-museum',
						'icon' => 'fa-solid fa-landmark',
						'target' => '_blank',
					],
					[
						'title' => 'The Blue Hour Almanac',
						'url' => 'https://example.com/blue-hour-almanac',
						'icon' => 'fa-solid fa-book-open',
						'target' => '_blank',
					],
					[
						'title' => 'Harbour Watch',
						'url' => 'https://example.com/harbour-watch',
						'icon' => 'fa-solid fa-anchor',
						'target' => '_blank',
					],
					[
						'title' => 'Night Shift Radio',
						'url' => 'https://example.com/night-shift-radio',
						'icon' => 'fa-solid fa-radio',
						'target' => '_blank',
					],
				],
			],
			'footer_sticky_mobile'  => [
				'name'  => 'Nocturne Reel — Footer (mobile)',
				'items' => [
					[
						'title' => 'Index',
						'url' => 'home',
						'icon' => 'fa-solid fa-house',
					],
					[
						'title' => 'Sections',
						'page' => 'categories',
						'icon' => 'fa-solid fa-border-all',
					],
					[
						'title' => 'Tags',
						'page' => 'tags',
						'icon' => 'fa-solid fa-hashtag',
					],
					[
						'title' => 'About',
						'page' => 'about',
						'icon' => 'fa-solid fa-circle-info',
					],
				],
			],
			'footer_sticky_desktop' => [
				'name'  => 'Nocturne Reel — Footer (desktop)',
				'items' => [
					[
						'title' => 'Index',
						'url' => 'home',
						'icon' => 'fa-solid fa-house',
					],
					[
						'title' => 'Sections',
						'page' => 'categories',
						'icon' => 'fa-solid fa-border-all',
					],
					[
						'title' => 'Tags A–Z',
						'page' => 'tags',
						'icon' => 'fa-solid fa-hashtag',
					],
					[
						'title' => 'Long Exposure',
						'category' => 'long-exposure',
						'icon' => 'fa-solid fa-stopwatch',
					],
					[
						'title' => 'About',
						'page' => 'about',
						'icon' => 'fa-solid fa-circle-info',
					],
					[
						'title' => 'Contact',
						'page' => 'contact',
						'icon' => 'fa-solid fa-envelope',
					],
				],
			],
		];
	}

	/**
	 * The sponsor blocks, with the optional fields left empty on some so the
	 * theme's badge, pill, and detail fallbacks all show.
	 */
	private function sponsors() {
		return [
			[
				'slug'     => 'lantern-row-film-lab',
				'headline' => 'Lantern Row Film Lab develops night rolls overnight',
				'badge'    => 'LR',
				'pill'     => 'PARTNER',
				'label'    => 'Sponsored',
				'detail'   => 'Push processing to 3200, scanned at 4000dpi, back by noon.',
				'cta'      => 'See the price list',
				'url'      => 'https://example.com/lantern-row-film-lab',
			],
			[
				'slug'     => 'ashvale-transit-museum',
				'headline' => 'Ashvale Transit Museum opens the night depot tours',
				'badge'    => '',
				'pill'     => 'FRIENDS OF THE REEL',
				'label'    => 'Sponsored',
				'detail'   => 'Two hours in the yard, one guide, no flash photography.',
				'cta'      => 'Book a tour',
				'url'      => 'https://example.com/ashvale-transit-museum',
			],
			[
				'slug'     => 'halide-press',
				'headline' => 'Halide Press prints contact sheets on real baryta',
				'badge'    => 'HP',
				'pill'     => '',
				'label'    => 'Sponsored',
				'detail'   => '',
				'cta'      => 'Order a sheet',
				'url'      => 'https://example.com/halide-press',
			],
			[
				'slug'     => 'blue-hour-supply',
				'headline' => 'Blue Hour Supply stocks the tripod head we actually use',
				'badge'    => 'BH',
				'pill'     => 'GEAR',
				'label'    => 'Sponsored',
				'detail'   => 'Ships the same night if you order before eleven.',
				'cta'      => 'Browse the bench',
				'url'      => 'https://example.com/blue-hour-supply',
			],
			[
				'slug'     => 'grain-society',
				'headline' => 'Grain Society meets on the first Tuesday, upstairs',
				'badge'    => 'GS',
				'pill'     => 'COMMUNITY',
				'label'    => 'Sponsored',
				'detail'   => 'Bring six frames and an opinion you can defend.',
				'cta'      => '',
				'url'      => 'https://example.com/grain-society',
			],
		];
	}

	/**
	 * The three pooled video clips, all freely licensed.
	 */
	private function video_clips() {
		return [
			[
				'slug'    => 'blender-big-buck-bunny-720',
				'url'     => 'https://test-videos.co.uk/vids/bigbuckbunny/mp4/h264/720/Big_Buck_Bunny_720_10s_1MB.mp4',
				'caption' => 'Ten-second reference clip, 720p.',
				'credit'  => 'Big Buck Bunny, Blender Foundation, CC BY 3.0, via test-videos.co.uk.',
			],
			[
				'slug'    => 'blender-sintel-trailer',
				'url'     => 'https://media.w3.org/2010/05/sintel/trailer.mp4',
				'caption' => 'Sintel trailer, used as a timing reference.',
				'credit'  => 'Sintel, Blender Foundation, CC BY 3.0, hosted by media.w3.org.',
			],
			[
				'slug'    => 'w3c-movie-300',
				'url'     => 'https://media.w3.org/2010/05/video/movie_300.mp4',
				'caption' => 'Reference clip used to check the scrub bar and timecode.',
				'credit'  => 'Public sample clip hosted by media.w3.org.',
			],
		];
	}

	/**
	 * The oEmbed URLs used on the two video posts with no attached file.
	 */
	private function video_embeds() {
		return [
			'https://www.youtube.com/watch?v=YE7VzlLtp-4',
			'https://www.youtube.com/watch?v=eRsGyueVLvQ',
		];
	}

	/**
	 * Titles, blurbs, captions, and alt text per content kind.
	 */
	private function titles( $kind ) {
		$sets = [
			'video' => [
				[
					'title' => 'The last train out of Ashvale Central',
					'blurb' => 'Nine minutes on the 00:42 service, from the guard\'s door to the depot.',
					'caption' => 'The 00:42 service waiting at platform four.',
					'alt' => 'Empty lit train carriage at a night platform',
				],
				[
					'title' => 'Sodium and LED: watching a street change colour',
					'blurb' => 'The council swapped 400 lamps in six weeks. We filmed the seam.',
					'caption' => 'Old and new lamps on the same street.',
					'alt' => 'Street half-lit orange and half-lit white',
				],
				[
					'title' => 'Two hours on the fish market floor',
					'blurb' => 'The market opens at three. We arrived at two and got in the way.',
					'caption' => 'Crates coming off the first truck.',
					'alt' => 'Workers stacking crates under harsh market lights',
				],
				[
					'title' => 'How we light a rooftop with nothing',
					'blurb' => 'No generator, no panel, no permission slip. Just the building opposite.',
					'caption' => 'Rooftop lit only by the office block opposite.',
					'alt' => 'Rooftop at night lit from a nearby office building',
				],
				[
					'title' => 'A night shift with the bridge inspectors',
					'blurb' => 'They close one lane at midnight and walk the whole span with a torch.',
					'caption' => 'Inspection lamp on the lower chord of the bridge.',
					'alt' => 'Inspector with a torch under a steel bridge',
				],
				[
					'title' => 'Freight yard, four in the morning',
					'blurb' => 'Twelve minutes of shunting, filmed from a footbridge we should not mention.',
					'caption' => 'Wagons under floodlight in the yard.',
					'alt' => 'Railway wagons under tall floodlights',
				],
				[
					'title' => 'The diner that never turns the sign off',
					'blurb' => 'Forty years, one neon sign, and a grill that starts at ten.',
					'caption' => 'The sign, photographed from the car park.',
					'alt' => 'Neon diner sign glowing above a dark car park',
				],
				[
					'title' => 'Rain on a long lens: a practical test',
					'blurb' => 'Eight minutes of us discovering what a wet front element really does.',
					'caption' => 'Test frame with rain on the filter.',
					'alt' => 'Blurred city lights through a rain-covered lens',
				],
				[
					'title' => 'Cutting a six-minute essay in one sitting',
					'blurb' => 'Screen recording, timeline and all, with the bad decisions left in.',
					'caption' => 'The timeline at the end of the session.',
					'alt' => 'Video editing timeline on a dark monitor',
				],
				[
					'title' => 'Blue hour on the container cranes',
					'blurb' => 'The twenty minutes when the sky and the floodlights agree.',
					'caption' => 'Cranes at the exact turn of blue hour.',
					'alt' => 'Harbour cranes silhouetted against a deep blue sky',
				],
				[
					'title' => 'Walking the underpass with a single light',
					'blurb' => 'One handheld panel, four hundred metres, and a lot of echo.',
					'caption' => 'Tunnel mouth, lit from inside.',
					'alt' => 'Concrete underpass lit by one handheld lamp',
				],
				[
					'title' => 'Night porter, thirty years on the same door',
					'blurb' => 'An interview cut against the lobby he has watched since 1994.',
					'caption' => 'The lobby desk at half past two.',
					'alt' => 'Hotel lobby desk lit by a single lamp',
				],
				[
					'title' => 'What a thirty-second exposure sounds like',
					'blurb' => 'We put a recorder next to the camera. It is not silent.',
					'caption' => 'Camera mid-exposure on the bridge parapet.',
					'alt' => 'Camera on a tripod during a long exposure',
				],
				[
					'title' => 'Frost on the fire escape, filmed from below',
					'blurb' => 'Six minutes of a metal staircase doing something unexpected.',
					'caption' => 'Frost forming on the lowest landing.',
					'alt' => 'Frost on a metal fire escape at night',
				],
				[
					'title' => 'One street, four hours, one fixed frame',
					'blurb' => 'A locked-off camera and everything that walked through it.',
					'caption' => 'The locked-off frame, hour three.',
					'alt' => 'Fixed view of a quiet street at night',
				],
			],
			'gallery' => [
				[
					'title' => 'Eighteen frames from the Lantern Row arcade',
					'blurb' => 'Shot on one roll of 800T, developed the same night.',
					'caption' => 'Arcade frontage, shop lights still on.',
					'alt' => 'Lit shop arcade with reflections on tiled floor',
				],
				[
					'title' => 'Contact sheet: night buses, route 9',
					'blurb' => 'Twelve stops, twelve frames, one very patient driver.',
					'caption' => 'Route 9 pulling out of the interchange.',
					'alt' => 'Night bus leaving a lit interchange',
				],
				[
					'title' => 'Wet pavement, six ways',
					'blurb' => 'The same fifty metres of street after three different showers.',
					'caption' => 'Reflected signage on a flooded kerb.',
					'alt' => 'Shop signs reflected in a wet pavement',
				],
				[
					'title' => 'Rooftop set: the fourth floor and up',
					'blurb' => 'A set built from four rooftops we could reach by stairwell.',
					'caption' => 'Plant room roof, looking east.',
					'alt' => 'Rooftop plant room against a city skyline at night',
				],
				[
					'title' => 'The harbour at low tide, after midnight',
					'blurb' => 'Mud, rope, and a lot of sodium light on very old concrete.',
					'caption' => 'Mooring rings above the waterline.',
					'alt' => 'Harbour wall and mooring rings at low tide',
				],
				[
					'title' => 'Diner interiors, closing time',
					'blurb' => 'Six rooms photographed in the last ten minutes of service.',
					'caption' => 'Counter stools, chairs already up.',
					'alt' => 'Empty diner counter with stools at closing time',
				],
				[
					'title' => 'Long exposure set: bridges of the lower river',
					'blurb' => 'Twelve frames, none shorter than twenty seconds.',
					'caption' => 'Rail bridge, thirty-second exposure.',
					'alt' => 'Railway bridge over still water in a long exposure',
				],
				[
					'title' => 'Cinestill 800T against the shop windows',
					'blurb' => 'A whole set testing what halation does to a display case.',
					'caption' => 'Display case, halation on every highlight.',
					'alt' => 'Shop display case with glowing red halation',
				],
				[
					'title' => 'Steam vents and the streets above them',
					'blurb' => 'Eighteen frames of a city venting at three in the morning.',
					'caption' => 'Vent grille under a street lamp.',
					'alt' => 'Steam rising from a street vent under a lamp',
				],
				[
					'title' => 'Portraits from the night market',
					'blurb' => 'Traders who agreed to stand still for a second and a half.',
					'caption' => 'Trader at the flower stall, 03:10.',
					'alt' => 'Market trader standing at a lit flower stall',
				],
				[
					'title' => 'Frost set: the coldest week of the year',
					'blurb' => 'Railings, windscreens, and one very unhappy bicycle.',
					'caption' => 'Frost on a bicycle saddle.',
					'alt' => 'Heavy frost on a bicycle at night',
				],
				[
					'title' => 'Archive: frames we filed and forgot',
					'blurb' => 'Twelve frames from three winters ago, found on a spare drive.',
					'caption' => 'Unfiled frame, winter three years back.',
					'alt' => 'Grainy archive photograph of a night street',
				],
				[
					'title' => 'Underpass murals after the lights failed',
					'blurb' => 'The council fixed them a week later. This is the dark version.',
					'caption' => 'Mural lit only by passing headlights.',
					'alt' => 'Painted underpass wall lit by car headlights',
				],
				[
					'title' => 'Six frames from the dry dock',
					'blurb' => 'One row of the grid, one hull, one floodlight.',
					'caption' => 'Hull plating under the dock floodlight.',
					'alt' => 'Ship hull in a dry dock under floodlights',
				],
				[
					'title' => 'Platform set: waiting rooms at 1am',
					'blurb' => 'Every heated waiting room on the branch line, in order.',
					'caption' => 'Waiting room, lit and empty.',
					'alt' => 'Empty lit railway waiting room at night',
				],
			],
			'standard' => [
				[
					'title' => 'Why we stopped metering for the highlights',
					'blurb' => 'Two seasons of blown neon taught us to meter the wall instead.',
					'caption' => 'Test frame metered off the brickwork.',
					'alt' => 'Neon sign against brickwork, correctly exposed',
				],
				[
					'title' => 'A field guide to sodium, mercury, and LED',
					'blurb' => 'What each street lamp does to skin, cloth, and wet tarmac.',
					'caption' => 'Three lamp types on one street corner.',
					'alt' => 'Street corner lit by three different lamp types',
				],
				[
					'title' => 'The case for shooting the whole roll in one place',
					'blurb' => 'Thirty-six frames of the same doorway beats one of thirty-six doorways.',
					'caption' => 'Doorway, frame twenty-two of thirty-six.',
					'alt' => 'Lit doorway photographed at night',
				],
				[
					'title' => 'How we keep a tripod honest on a road bridge',
					'blurb' => 'Traffic shakes everything. Here is what actually helps.',
					'caption' => 'Tripod braced against the parapet.',
					'alt' => 'Tripod legs braced on a bridge walkway',
				],
				[
					'title' => 'Notes on asking strangers at two in the morning',
					'blurb' => 'Consent is easier at night, and it matters more.',
					'caption' => 'Portrait made after a two-minute conversation.',
					'alt' => 'Night portrait of a person on a quiet street',
				],
				[
					'title' => 'The archive problem nobody warns you about',
					'blurb' => 'Four drives, two naming schemes, and one very bad winter.',
					'caption' => 'Drive shelf in the studio.',
					'alt' => 'Shelf of hard drives in a dim studio',
				],
				[
					'title' => 'What a video essay owes the frames it uses',
					'blurb' => 'If a still does the work, credit the still.',
					'caption' => 'Frame still pulled for the Thursday reel.',
					'alt' => 'Single film frame on a light box',
				],
				[
					'title' => 'Push processing without ruining the shadows',
					'blurb' => 'Two stops is fine. Three is a decision, not a rescue.',
					'caption' => 'Two-stop push, shadow detail intact.',
					'alt' => 'Grainy pushed film frame with deep shadows',
				],
				[
					'title' => 'On walking the same route for a year',
					'blurb' => 'The route stopped being interesting in March and got good again in October.',
					'caption' => 'The route, month eleven.',
					'alt' => 'Familiar night street photographed in winter',
				],
				[
					'title' => 'Sound is half of a night reel',
					'blurb' => 'We spend longer on the audio than on the grade, and it shows.',
					'caption' => 'Recorder taped to a railing.',
					'alt' => 'Audio recorder clamped to a metal railing',
				],
				[
					'title' => 'The weather we stopped cancelling for',
					'blurb' => 'Rain, fog, and frost each fix a different problem.',
					'caption' => 'Fog doing the work of a diffuser.',
					'alt' => 'Foggy street with soft lamp halos',
				],
				[
					'title' => 'Reading a contact sheet in the right order',
					'blurb' => 'The sequence is the edit. Shuffling it is a different photograph.',
					'caption' => 'Contact sheet, frames in shooting order.',
					'alt' => 'Contact sheet of night photographs',
				],
				[
					'title' => 'Everything that lives in the bag in November',
					'blurb' => 'Five items earn their weight. The rest are sentimental.',
					'caption' => 'Bag contents laid out on the studio floor.',
					'alt' => 'Camera bag contents arranged on a floor',
				],
				[
					'title' => 'Why the reel goes out on Thursday',
					'blurb' => 'A scheduling decision that turned into an editorial one.',
					'caption' => 'Thursday\'s cut, waiting to upload.',
					'alt' => 'Monitor showing a finished video cut',
				],
				[
					'title' => 'What we got wrong about night portraits',
					'blurb' => 'Two years of lighting people badly, and the fix that took a week.',
					'caption' => 'Portrait lit off a shop window.',
					'alt' => 'Night portrait lit by a shop window',
				],
			],
		];

		return $sets[ $kind ];
	}

	/**
	 * Captions and alt text for the shared gallery frame pool.
	 */
	private function frame_captions() {
		return [
			[
				'title' => 'arcade frontage',
				'caption' => 'Arcade frontage, shutters half down.',
				'alt' => 'Lit shop arcade with half-closed shutters',
			],
			[
				'title' => 'wet kerb',
				'caption' => 'Signage doubled in a flooded kerb.',
				'alt' => 'Shop sign reflected in water on a kerb',
			],
			[
				'title' => 'platform four',
				'caption' => 'Platform four, nobody waiting.',
				'alt' => 'Empty railway platform under fluorescent light',
			],
			[
				'title' => 'night bus',
				'caption' => 'Night bus pulling away from the stop.',
				'alt' => 'Lit bus leaving a dark bus stop',
			],
			[
				'title' => 'rooftop plant',
				'caption' => 'Plant room roof, looking east.',
				'alt' => 'Rooftop machinery against a city skyline',
			],
			[
				'title' => 'fire escape',
				'caption' => 'Fire escape, third landing.',
				'alt' => 'Metal fire escape landing at night',
			],
			[
				'title' => 'mooring rings',
				'caption' => 'Mooring rings above the waterline.',
				'alt' => 'Iron mooring rings on a harbour wall',
			],
			[
				'title' => 'container crane',
				'caption' => 'Crane arm against the floodlights.',
				'alt' => 'Harbour crane lit by floodlights',
			],
			[
				'title' => 'diner counter',
				'caption' => 'Counter, chairs already up.',
				'alt' => 'Empty diner counter at closing time',
			],
			[
				'title' => 'kitchen pass',
				'caption' => 'Kitchen pass, last order gone through.',
				'alt' => 'Stainless steel kitchen pass under a heat lamp',
			],
			[
				'title' => 'rail bridge',
				'caption' => 'Rail bridge, thirty-second exposure.',
				'alt' => 'Railway bridge reflected in still water',
			],
			[
				'title' => 'underpass',
				'caption' => 'Underpass mouth, lit from inside.',
				'alt' => 'Concrete underpass entrance at night',
			],
			[
				'title' => 'display case',
				'caption' => 'Display case, halation on every highlight.',
				'alt' => 'Shop display case with glowing highlights',
			],
			[
				'title' => 'steam vent',
				'caption' => 'Vent grille under a street lamp.',
				'alt' => 'Steam rising from a pavement vent',
			],
			[
				'title' => 'flower stall',
				'caption' => 'Flower stall, ten past three.',
				'alt' => 'Lit flower stall at a night market',
			],
			[
				'title' => 'frosted railing',
				'caption' => 'Frost on the park railings.',
				'alt' => 'Frost crystals on a metal railing',
			],
			[
				'title' => 'windscreen',
				'caption' => 'Windscreen, scraped once.',
				'alt' => 'Frosted car windscreen at night',
			],
			[
				'title' => 'archive frame',
				'caption' => 'Unfiled frame, three winters back.',
				'alt' => 'Grainy archive night photograph',
			],
			[
				'title' => 'mural wall',
				'caption' => 'Mural lit by passing headlights.',
				'alt' => 'Painted wall lit by car headlights',
			],
			[
				'title' => 'dry dock',
				'caption' => 'Hull plating under the dock lamp.',
				'alt' => 'Ship hull in a dry dock at night',
			],
			[
				'title' => 'waiting room',
				'caption' => 'Waiting room, heater on, nobody in.',
				'alt' => 'Empty lit railway waiting room',
			],
			[
				'title' => 'signal box',
				'caption' => 'Signal box, lamps burning.',
				'alt' => 'Lit railway signal box at night',
			],
			[
				'title' => 'loading bay',
				'caption' => 'Loading bay, shutter up.',
				'alt' => 'Open loading bay lit from inside',
			],
			[
				'title' => 'phone box',
				'caption' => 'Phone box, still working.',
				'alt' => 'Illuminated telephone box on a dark street',
			],
		];
	}

	/**
	 * Paragraphs used across every post, so bodies vary in length and reading time.
	 */
	private function craft_paragraphs() {
		return [
			'The first decision on any night shoot is what to meter. Point a meter at a neon sign and it will protect the sign and throw away the street; point it at the brick two metres to the left and the sign blows out but the pavement, the doorway, and the person standing in it all survive. We meter the wall now, almost every time, and accept the clipped highlight as part of how the city looks.',
			'Tripods are not optional below a certain light level, but they are also not enough. A road bridge transmits every lorry through the deck and into the legs, and a thirty-second exposure will record all of it as a soft double image. Bracing one leg against the parapet, hanging the bag off the centre column, and waiting for a gap in traffic each help; doing all three is what actually works.',
			'Colour at night is not one colour. A single junction can carry sodium orange on one side, mercury green under the railway arch, and cold white LED from the new lamps the council fitted last spring. A grade that fixes one ruins the others, so we grade for the lamp nearest the subject and let the rest of the frame drift.',
			'Film still earns its place after dark, mostly because of how it fails. Digital sensors clip a highlight into a flat white patch; an emulsion rolls the same highlight off gently and keeps a trace of the colour that caused it. On a street full of signage that difference is the whole photograph.',
			'Handheld work at a sixtieth of a second is a numbers game, and the way to win it is to take more frames than feel reasonable. Three exposures of the same doorway will usually give one that is sharp enough to print, and the two that are not often turn out to be the more interesting frames anyway.',
			'The hour matters more than the location. A street at eleven at night is full of people who have chosen to be out; the same street at four in the morning belongs to people who have to be. The photographs are not interchangeable, and neither are the conversations you have while making them.',
			'We shoot wide open less than people expect. A fast lens at its maximum aperture throws a street into a soft wash that reads as atmospheric for about two frames and then starts to look like an excuse. Stopping down two thirds and raising the exposure time gives up nothing that matters and keeps the architecture legible.',
			'Rain is the most useful weather there is. Dry tarmac absorbs light and gives nothing back; wet tarmac turns every lamp, sign, and headlight into a second version of itself, stretched towards the camera. Fog does something different, softening the lamps into halos and hiding everything past thirty metres, which is often exactly what a cluttered frame needs.',
			'Consent is easier to get at night than most people think, and it matters more. A person alone on a quiet street has fewer ways to walk away from a camera, so we ask first, explain where the frame will be published, and stop if there is any hesitation at all. Nothing is worth the frame that was taken from someone who did not want to give it.',
			'Sound is half of a night reel and gets a quarter of the credit. A six-minute essay cut over clean room tone reads as observed; the same cut over a music bed reads as advertising. We record everything, even when we have no plan for it, because the noise a bridge makes at two in the morning is not something you can reconstruct later.',
			'Long exposures record what stayed still, which means the choice of subject is really a choice about time. Thirty seconds of a river makes a mirror; thirty seconds of a crowd makes an empty street with ghosts in it. Neither is a documentary record, and pretending otherwise is the most common mistake in the genre.',
			'The archive is the part of the work nobody warns you about. Four drives, two naming schemes, and one winter where the numbering restarted at zero cost us most of a season. Now everything lands in one folder per night, named for the date and the place, and the edit happens in a copy so the original order survives.',
			'Push processing is a decision, not a rescue. Two stops on a fast black-and-white stock buys real shadow detail at a cost in grain that mostly looks like the subject. Three stops buys contrast and nothing else, and once the shadows are gone there is no version of the scan that puts them back.',
			'Walking the same route for a year teaches you something a hundred different locations cannot. The route stops being interesting around the third month, stays flat through the summer when the nights are short, and then becomes unrecognisable in October when the light returns and the shopfronts come back on.',
			'A contact sheet in shooting order is a document; the same frames reordered are an argument. We publish sets in order, including the frames that did not work, because the sequence carries the decision-making and the reader can see where we got it wrong. It also stops us pretending a set was planned when it was not.',
			'Everything in the bag in November has to justify its weight over four hours of walking. One body, two lenses, a meter, a torch with a red filter, and a plate to get the camera onto the small tripod. Everything else goes back on the shelf, and the season goes better for it.',
		];
	}

	/**
	 * Two extra paragraphs tailored to each section.
	 */
	private function topic_paragraphs( $slug ) {
		$topics = [
			'neon-streets'         => [ 'Lantern Row still carries eleven working neon signs, which makes it the last street in Ashvale where you can meter for a single colour and get away with it. The tubes run warm and uneven, and the older ones flicker at a rate that will ruin roughly one frame in eight.', 'Signage is also the fastest thing about this street to disappear. Four of the eleven signs have been replaced with backlit vinyl since we started, and vinyl is flat, even, and photographically dead. The set exists partly as a record.' ],
			'night-transit'        => [ 'The last service out of Ashvale Central leaves at 00:42 and arrives at the depot empty, which gives about nine minutes of carriage interior with nobody in it. The guards know us now and will hold a door if the light is doing something unusual.', 'Platforms are lit for safety, not for photography, which means hard overhead fluorescent and almost no fill. Standing under the canopy edge, where the light spills sideways off a tiled wall, is the only place the exposure makes sense.' ],
			'rooftops'            => [ 'Every rooftop in this section was reached by a stairwell with permission from someone whose name we wrote down. Nothing here involved a fence, and we will not publish work that did, which rules out most of the skyline on the east side of the river.', 'A rooftop is almost never lit by the sky. It is lit by the building opposite, which means the quality of light changes completely depending on whether the offices across the street are working late.' ],
			'rain-and-reflections' => [ 'A shower that has just stopped is worth more than one still falling. The pavement is still holding water, the air has cleared, and the lamps have something to land on, which usually gives about twenty minutes of the best surface in the city.', 'Reflections are also the easiest way to get a frame wrong. A puddle doubles the sign and the lamp post and the parked van, and unless you are deliberate about what is in the water the frame turns into a list.' ],
			'diners-and-bars'      => [ 'Interiors at closing time are a specific problem: the overheads come up, the warm lamps go off, and the room you wanted to photograph stops existing about ninety seconds after last orders. We shoot these in the final ten minutes of service or not at all.', 'The grill at the Lantern Row diner starts at ten and runs until four, and the pass is the brightest surface in the room by a wide margin. Metering for the pass and letting the booths fall away is the only version that looks like the place.' ],
			'harbour-nights'       => [ 'The harbour works on the tide, not the clock, which makes it the only location in this archive where the shoot time is set by a table rather than a preference. Low tide after midnight exposes mud, rope, and about two metres of very old concrete.', 'Container cranes are floodlit from below and move slowly enough to hold a fifteen-second exposure, which is the one piece of luck the harbour offers. Everything else there is either too dark to record or moving too fast.' ],
			'long-exposure'        => [ 'Nothing in this section is shorter than twenty seconds, which rules out anything with people in it and most things with weather. What is left is architecture, water, and the occasional set of tail lights drawn across a bridge deck.', 'Reciprocity failure is the part of this that still catches us out. A meter reading of thirty seconds on a slow colour stock is really more like fifty, and the shift is not linear, so we bracket and write the times on the back of the negative sleeve.' ],
			'film-stocks'          => [ 'Cinestill 800T is the stock people ask about most, and the halation is the whole reason. Every bright highlight picks up a red bloom that no digital file reproduces convincingly, which on a street of shop windows is either the best thing about the frame or completely overwhelming.', 'HP5 pushed two stops remains the default for anything that involves people, because it holds a face in mixed light and the grain reads as texture rather than noise. We have given up on anything slower than 400 after dark.' ],
			'gear-notes'           => [ 'The bench test that mattered most was the tripod head, not the lens. A head that creeps under load will lose a thirty-second exposure without any visible cause, and the only way to find out is to shoot a wall and look at the corners.', 'We carry a torch with a red filter, which sounds like an affectation until the third time you need to read an aperture ring without destroying your night vision or anyone else\'s.' ],
			'interviews'          => [ 'People on a night shift talk differently, and the recordings are better for it. There is less performance at two in the morning, longer pauses, and a willingness to say the unflattering version of something that daytime interviews almost never produce.', 'We record with two machines because a night interview cannot be repeated. One on the table, one clipped out of sight, both running the whole time, and the room tone from the end of the session usually carries the whole cut.' ],
			'field-reports'        => [ 'A field report exists so the next shoot costs less. Where the gate was, who to ask, which entrance is lit, what the taxi home came to, and whether the whole thing was worth doing twice.', 'Most of these end with a recommendation not to bother. That is useful information and it is almost never published anywhere, which is why we keep writing them up even when the photographs are unremarkable.' ],
			'archive-finds'        => [ 'Everything in this section was shot at least two years before it was published, usually because the frame did not fit the set it was made for. Time has a way of making the leftover frame the interesting one.', 'The scans here are deliberately unretouched. Dust, edge markings, and the odd fingerprint all stay, partly for honesty and partly because cleaning a three-year-old scan is a very efficient way to waste a night.' ],
		];

		return isset( $topics[ $slug ] ) ? $topics[ $slug ] : [
			'This one sits outside the usual sections, which normally means it started as a field note and grew. The frames are in the order they were made, and the notes underneath are the ones written on the night.',
			'Nothing here was reshot. Where a frame is soft or a level is wrong we have left it, because the point of publishing the whole run is that the mistakes are part of the record.',
		];
	}

	/**
	 * Classic-editor HTML for one post, sized to spread reading times.
	 */
	private function build_body( $kind, $primary, $title, $length ) {
		$topic = $this->topic_paragraphs( $primary );
		$craft = $this->craft_paragraphs();
		$total = count( $craft );

		$parts = [];
		$parts[] = '<p>' . $title['blurb'] . '</p>';

		if ( 'video' === $kind || 'gallery' === $kind ) {
			$parts[] = '%%NIGHTSHADE_MEDIA%%';
		}

		$parts[] = '<p>' . $topic[0] . '</p>';

		$headings = [ 'How it was made', 'What the light was doing', 'Notes from the night', 'What we would change', 'The part that went wrong' ];
		$start    = $this->rand_int( 0, $total - 1 );

		for ( $i = 0; $i < $length; $i++ ) {
			if ( 0 === $i % 4 && $i > 0 ) {
				$parts[] = '<h2>' . $headings[ ( $i / 4 ) % count( $headings ) ] . '</h2>';
			}
			$parts[] = '<p>' . $craft[ ( $start + $i ) % $total ] . '</p>';
		}

		$parts[] = '<p>' . $topic[1] . '</p>';

		if ( $length >= 5 ) {
			$parts[] = '<h2>Kit and settings</h2>';
			$parts[] = '<ul><li>One body, two primes, and the small tripod.</li><li>Metered off the nearest wall, never off the sign.</li><li>Everything bracketed once either side.</li><li>Notes written on the negative sleeve before leaving.</li></ul>';
			$parts[] = '<blockquote><p>' . $title['blurb'] . ' Everything after that was a matter of standing still long enough.</p><cite>' . $title['caption'] . '</cite></blockquote>';
		}

		return implode( "\n\n", $parts );
	}

	/**
	 * The commenters.
	 */
	private function commenters() {
		return [
			[
				'login' => 'pnowak',
				'name' => 'Petra Nowak',
				'url' => 'https://example.com/petra-nowak',
			],
			[
				'login' => 'tobrien',
				'name' => 'Tom O\'Brien',
				'url' => '',
			],
			[
				'login' => 'lmarchetti',
				'name' => 'Luca Marchetti',
				'url' => 'https://example.com/luca-marchetti',
			],
			[
				'login' => 'hsundqvist',
				'name' => 'Hanna Sundqvist',
				'url' => '',
			],
			[
				'login' => 'rkapoor',
				'name' => 'Rohan Kapoor',
				'url' => 'https://example.com/rohan-kapoor',
			],
			[
				'login' => 'agarcia',
				'name' => 'Alba García',
				'url' => '',
			],
			[
				'login' => 'mwhitfield',
				'name' => 'Marcus Whitfield',
				'url' => 'https://example.com/marcus-whitfield',
			],
			[
				'login' => 'ykoizumi',
				'name' => 'Yuki Koizumi',
				'url' => '',
			],
		];
	}

	/**
	 * The comment bodies.
	 */
	private function comment_bodies() {
		return [
			'The bit about metering the wall instead of the sign has already fixed two rolls for me. Thank you.',
			'Which head are you using on the small tripod? Mine creeps badly past twenty seconds.',
			'Frame eleven is the one. Everything else in the set is good but that one is doing something else entirely.',
			'I walked this route last winter and did not notice half of what you have found here.',
			'Genuine question: how long does the grade take once the cut is locked?',
			'The audio on this one is better than the pictures, and the pictures are very good.',
			'Please do a follow-up on the LED swap. Our council is doing the same thing and nobody is documenting it.',
			'Third time reading this. The paragraph about consent should be required for anyone shooting at night.',
			'I would have cropped the ninth frame tighter but I can see the argument for leaving it.',
			'Shot the same arcade in 2019 and the two signs on the left were still working then. Good record.',
			'Any chance of the full-resolution frames? Happy to pay for a print of the bridge.',
			'This is the only place I have seen anyone admit that three stops of push does not work.',
			'The locked-off frame idea is great. Going to try it on our high street this weekend.',
			'Small correction: the 00:42 has been the 00:38 since the timetable change in March.',
			'Been following since the first harbour set. This is the strongest one yet.',
			'The order of the contact sheet really does matter. I had never thought about it that way.',
		];
	}
}

$nightshade_demo = new Nightshade_Demo_Import();
$nightshade_demo->run( isset( $args ) ? $args : [] );
