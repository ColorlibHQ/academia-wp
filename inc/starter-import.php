<?php
/**
 * Validate and recover starter imports before changing the live site.
 *
 * @package Academia
 */

defined( 'ABSPATH' ) || exit;

const ACADEMIA_STARTER_LOCK = 'academia_starter_import_lock';

/**
 * Check every nested reference instead of silently dropping missing sections.
 *
 * @param string $slug Pattern slug.
 * @param array  $path Ancestor slugs, for cycle detection.
 * @return true|WP_Error
 */
function academia_validate_starter_pattern( $slug, $path = array() ) {
	$registry = WP_Block_Patterns_Registry::get_instance();
	if ( count( $path ) > 5 || in_array( $slug, $path, true ) || ! $registry->is_registered( $slug ) ) {
		return new WP_Error( 'academia_missing_pattern', __( 'A required starter section is missing or contains a circular reference.', 'academia' ) );
	}
	$pattern = $registry->get_registered( $slug );
	if ( empty( $pattern['content'] ) ) {
		return new WP_Error( 'academia_missing_pattern', __( 'A required starter section is empty.', 'academia' ) );
	}
	$path[] = $slug;
	preg_match_all( '/<!--\s+wp:pattern\s+(\{.*?\})\s+\/-->/', $pattern['content'], $matches );
	foreach ( $matches[1] as $json ) {
		$attrs  = json_decode( $json, true );
		$result = academia_validate_starter_pattern( $attrs['slug'] ?? '', $path );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
	}
	return true;
}

/**
 * Prepare every page before creating the first one.
 *
 * @param array $site Starter definition.
 * @return array|WP_Error Prepared page markup keyed by page key.
 */
function academia_prepare_starter( $site ) {
	$templates = wp_get_theme()->get_page_templates();
	if ( ! isset( $templates['page-no-title'] ) ) {
		return new WP_Error( 'academia_missing_template', __( 'The starter page template is unavailable.', 'academia' ) );
	}
	$pages    = array( 'home' => array( 'patterns' => array( $site['home'] ) ) ) + $site['pages'];
	$prepared = array();
	foreach ( $pages as $key => $page ) {
		$slugs = $page['patterns'] ?? array( $page['pattern'] ?? '' );
		if ( ! $slugs ) {
			return new WP_Error( 'academia_missing_pattern', __( 'A starter page has no sections.', 'academia' ) );
		}
		foreach ( $slugs as $slug ) {
			$result = academia_validate_starter_pattern( $slug );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		$prepared[ $key ] = academia_get_starter_page_markup( $page );
		if ( '' === $prepared[ $key ] ) {
			return new WP_Error( 'academia_missing_pattern', __( 'A starter page could not be prepared.', 'academia' ) );
		}
	}
	foreach ( array_filter( array( $site['header'] ?? 'academia/header', $site['footer'] ?? 'academia/footer' ) ) as $slug ) {
		$result = academia_validate_starter_pattern( $slug );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
	}
	$variation = academia_starter_variation( $site );
	if ( ! is_array( $variation ) ) {
		return new WP_Error( 'academia_missing_style', __( 'The starter style could not be loaded.', 'academia' ) );
	}
	return $prepared;
}

/**
 * Apply a starter once per submitted request, with a site-wide concurrency lock.
 *
 * Failed runs restore existing posts and options; newly created pages stay in
 * the Trash for recovery. No pre-existing page, post or image is deleted.
 *
 * @param string $slug       Starter slug.
 * @param array  $brand      Optional wizard branding and public contact details.
 * @param string $request_id Form submission identifier, empty for deliberate API runs.
 * @return array|WP_Error Created page IDs or an actionable error.
 */
function academia_apply_starter_site( $slug, $brand = array(), $request_id = '' ) {
	$cache_key = 'academia_import_' . md5( $request_id );
	$completed = $request_id ? get_transient( $cache_key ) : false;
	if ( is_array( $completed ) ) {
		return ! empty( $completed['undone'] ) ? new WP_Error( 'academia_import_undone', __( 'This setup was undone. Choose a starter again to create a new site.', 'academia' ) ) : $completed;
	}
	$lock = academia_acquire_starter_lock();
	if ( is_wp_error( $lock ) ) {
		return $lock;
	}

	$before = array();
	$new    = array();
	$options = array();
	$capture = static function ( $id ) use ( &$before, &$new ) {
		$post = get_post( $id, ARRAY_A );
		if ( $post && ! isset( $before[ $id ] ) && ! isset( $new[ $id ] )
			&& in_array( $post['post_type'], array( 'page', 'wp_navigation', 'wp_template_part', 'wp_global_styles' ), true ) ) {
			$before[ $id ] = $post;
		}
	};
	$record = static function ( $id, $post, $update ) use ( &$new ) {
		if ( ! $update && in_array( $post->post_type, array( 'page', 'wp_navigation', 'wp_template_part', 'wp_global_styles' ), true ) ) {
			$new[ $id ] = $post->post_type;
		}
	};
	$kses_active = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	$watching    = false;
	$result     = null;
	$previous_undo = get_option( ACADEMIA_STARTER_UNDO_OPTION, null );

	try {
		// Recheck after taking the lock: the preceding request may have just finished.
		$completed = $request_id ? get_transient( $cache_key ) : false;
		if ( is_array( $completed ) ) {
			return ! empty( $completed['undone'] ) ? new WP_Error( 'academia_import_undone', __( 'This setup was undone. Choose a starter again to create a new site.', 'academia' ) ) : $completed;
		}
		$sites = academia_get_starter_sites();
		if ( ! isset( $sites[ $slug ] ) ) {
			return new WP_Error( 'academia_unknown_starter', __( 'That starter site does not exist.', 'academia' ) );
		}
		$draft = academia_prepare_starter_choices( $sites[ $slug ], $brand );
		if ( is_wp_error( $draft ) ) { return $draft; }
		$site = $draft['site'];
		$prepared = $draft['pages'];

		$samples  = ! empty( $brand['include_samples'] ) ? academia_prepare_samples( $site ) : array();
		if ( is_wp_error( $samples ) ) {
			return $samples;
		}
		unset( $brand['include_samples'] );

		foreach ( array( 'show_on_front', 'page_on_front', 'page_for_posts', ACADEMIA_STARTER_OPTION, ACADEMIA_SETUP_OPTION, ACADEMIA_OFFER_OPTION, ACADEMIA_STARTER_NAV_OPTION, 'blogname', 'blogdescription', 'theme_mods_' . get_option( 'stylesheet' ) ) as $name ) {
			$options[ $name ] = get_option( $name, null );
		}
		add_action( 'pre_post_update', $capture );
		add_action( 'wp_after_insert_post', $record, 10, 3 );
		$watching = true;
		if ( $kses_active ) {
			kses_remove_filters();
		}
		$result = academia_build_starter_site( $slug, $site, $prepared );
		if ( ! is_wp_error( $result ) && $brand ) {
			$branding = academia_wizard_apply_brand( $brand );
			if ( is_wp_error( $branding ) ) {
				$result = $branding;
			}
		}
		if ( ! is_wp_error( $result ) && $samples ) {
			if ( $kses_active ) {
				kses_init_filters();
			}
			$added = academia_add_samples( $samples, $new );
			if ( is_wp_error( $added ) ) {
				$result = $added;
			}
		}
		if ( ! is_wp_error( $result ) ) {
			$history = academia_record_starter_undo( $before, $new, $options, $request_id );
			if ( is_wp_error( $history ) ) {
				$result = $history;
			}
		}
		if ( $request_id && ! is_wp_error( $result ) ) {
			set_transient( $cache_key, $result, DAY_IN_SECONDS );
		}
	} catch ( Throwable $error ) {
		$result = new WP_Error( 'academia_starter_save', __( 'Setup stopped before it finished. Please try again.', 'academia' ) );
	} finally {
		remove_action( 'pre_post_update', $capture );
		remove_action( 'wp_after_insert_post', $record, 10 );
		try {
			if ( is_wp_error( $result ) && $watching ) {
				$restored = academia_restore_starter_state( $before, $new, $options );
				if ( null === $previous_undo ) {
					delete_option( ACADEMIA_STARTER_UNDO_OPTION );
				} else {
					update_option( ACADEMIA_STARTER_UNDO_OPTION, $previous_undo, false );
				}
				$result = new WP_Error( $restored ? 'academia_import_restored' : 'academia_import_recovery', $result->get_error_message() );
			}
		} catch ( Throwable $recovery_error ) {
			$result = new WP_Error( 'academia_import_recovery', __( 'Some setup changes could not be restored.', 'academia' ) );
		}
		if ( $kses_active ) {
			kses_init_filters();
		}
		if ( get_option( ACADEMIA_STARTER_LOCK ) === $lock ) {
			delete_option( ACADEMIA_STARTER_LOCK );
		}
	}

	return $result;
}

function academia_build_starter_site( $slug, $site, $prepared ) {
	$author_id = academia_starter_author_id();
	$created   = array();
	$pages     = array( 'home' => array( 'title' => $site['title'] ) ) + $site['pages'];

	foreach ( $pages as $key => $page ) {
		// Keep editable overviews reachable even when an LMS owns /courses/.
		$archive = 'home' !== $key && academia_starter_archive_url( $page['title'] );
		$page_id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => $page['title'],
				'post_name'      => $archive ? sanitize_title( $page['title'] ) . '-overview' : '',
				'post_author'    => $author_id,
				'post_content'   => wp_slash( $prepared[ $key ] ),
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'page_template'  => 'page-no-title',
			),
			true
		);
		if ( is_wp_error( $page_id ) || ! $page_id ) {
			return is_wp_error( $page_id ) ? $page_id : new WP_Error( 'academia_starter_save', __( 'A starter page could not be saved.', 'academia' ) );
		}
		$created[ $key ] = $page_id;
	}

	// Resolve links only after WordPress has assigned unique permalinks.
	foreach ( $created as $key => $id ) {
		$content = academia_resolve_links( $prepared[ $key ], $site, $created );
		if ( $content !== $prepared[ $key ] ) {
			$saved = wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $content ) ), true );
			if ( is_wp_error( $saved ) || ! $saved ) {
				return new WP_Error( 'academia_links', __( 'The starter links could not be saved.', 'academia' ) );
			}
		}
	}

	$blog_id = ! empty( $site['one_page'] ) ? (int) get_option( 'page_for_posts' ) : academia_starter_blog_page( $author_id );
	if ( ! $blog_id && empty( $site['one_page'] ) ) {
		return new WP_Error( 'academia_starter_save', __( 'The blog page could not be saved.', 'academia' ) );
	}
	if ( empty( $site['one_page'] ) ) {
		$created['blog'] = $blog_id;
	}

	foreach ( array( 'academia_apply_starter_styles', 'academia_build_starter_menu', 'academia_apply_starter_header', 'academia_apply_starter_footer' ) as $save ) {
		$result = call_user_func( $save, $site, $created );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
	}

	// Change the live front page only after all required content has been saved.
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $created['home'] );
	update_option( 'page_for_posts', $blog_id );
	$active = array( 'slug' => $slug, 'pages' => $created, 'time' => time(), 'layout' => ! empty( $site['one_page'] ) ? 'one-page' : 'full' );
	$active['menu_hash'] = academia_starter_post_fingerprint( (int) get_option( ACADEMIA_STARTER_NAV_OPTION ) );

	update_option( ACADEMIA_STARTER_OPTION, $active );
	update_option( ACADEMIA_SETUP_OPTION, array( 'home' => $created['home'], 'blog' => $blog_id, 'version' => ACADEMIA_VERSION, 'time' => time() ) );
	delete_option( ACADEMIA_OFFER_OPTION );
	if ( 'page' !== get_option( 'show_on_front' ) || (int) get_option( 'page_on_front' ) !== $created['home']
		|| (int) get_option( 'page_for_posts' ) !== $blog_id || get_option( ACADEMIA_STARTER_OPTION ) !== $active ) {
		return new WP_Error( 'academia_starter_save', __( 'The starter settings could not be saved.', 'academia' ) );
	}

	return $created;
}
