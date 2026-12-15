<?php
/** Refresh an allowlisted Colorlib demo in place; requires a private backup directory. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { throw new RuntimeException( 'Use WP-CLI.' ); }
$map = require __DIR__ . '/demo-sites.php';
$url = wp_parse_url( home_url() );
$key = trim( $url['path'] ?? '', '/' );
$backup = getenv( 'ACADEMIA_DEMO_BACKUP' );
if ( 'colorlibhub.com' !== $url['host'] || ! isset( $map[ $key ] ) || ! $backup || ! is_dir( $backup ) || 'academia' !== get_stylesheet() ) { throw new RuntimeException( 'Only allowlisted public Academia demos with a backup directory may be refreshed.' ); }
list( $slug, $name ) = $map[ $key ];
global $wpdb;
$file = $backup . '/' . $key . '.json';
if ( file_exists( $file ) ) { throw new RuntimeException( 'Backup already exists; use a new backup directory.' ); }
$snapshot = array( 'url' => home_url(), 'posts' => $wpdb->get_results( "SELECT * FROM {$wpdb->posts}", ARRAY_A ), 'postmeta' => $wpdb->get_results( "SELECT * FROM {$wpdb->postmeta}", ARRAY_A ), 'relationships' => $wpdb->get_results( "SELECT * FROM {$wpdb->term_relationships}", ARRAY_A ), 'options' => $wpdb->get_results( "SELECT * FROM {$wpdb->options}", ARRAY_A ) );
$data = wp_json_encode( $snapshot );
if ( ! $data || file_put_contents( $file, $data ) !== strlen( $data ) || $data !== file_get_contents( $file ) ) { throw new RuntimeException( 'Backup failed.' ); }
chmod( $file, 0600 );
add_filter( 'pre_wp_mail', '__return_false' );
$admins = get_super_admins();
$user = get_user_by( 'login', reset( $admins ) );
wp_set_current_user( $user->ID );
$active = get_option( ACADEMIA_STARTER_OPTION, array() );
if ( $slug !== ( $active['slug'] ?? '' ) || (int) get_option( 'page_on_front' ) !== $active['pages']['home'] ) { throw new RuntimeException( 'Existing starter does not match demo.' ); }
$wpdb->query( 'START TRANSACTION' );
try {
	kses_remove_filters();
	$draft = academia_prepare_starter_choices( academia_get_starter_sites()[ $slug ], array( 'email' => 'admissions@example.com' ) );
	if ( is_wp_error( $draft ) ) { throw new RuntimeException( $draft->get_error_message() ); }
	$site = $draft['site'];
	$created = array_filter( $active['pages'], 'is_numeric' );
	foreach ( array( 'home' => array( 'title' => $site['title'] ) ) + $site['pages'] as $page_key => $page ) {
		$args = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $page['title'], 'post_content' => wp_slash( $draft['pages'][ $page_key ] ), 'post_author' => $user->ID, 'page_template' => 'page-no-title', 'comment_status' => 'closed', 'ping_status' => 'closed' );
		if ( ! empty( $created[ $page_key ] ) && 'page' === get_post_type( $created[ $page_key ] ) ) { $args['ID'] = $created[ $page_key ]; }
		if ( ! isset( $args['ID'] ) && academia_starter_archive_url( $page['title'] ) ) {
			$args['post_name'] = sanitize_title( $page['title'] ) . '-overview';
		}
		$id = wp_insert_post( $args, true );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
		$created[ $page_key ] = $id;
	}
	$created['blog'] = ! empty( $created['blog'] ) ? $created['blog'] : academia_starter_blog_page( $user->ID );
	foreach ( $draft['pages'] as $page_key => $markup ) {
		$content = academia_resolve_links( $markup, $site, $created );
		$saved = wp_update_post( array( 'ID' => $created[ $page_key ], 'post_content' => wp_slash( $content ) ), true );
		if ( is_wp_error( $saved ) || get_post_field( 'post_content', $saved, 'raw' ) !== $content ) {
			throw new RuntimeException( 'Page verification failed: ' . $page_key );
		}
	}

	// Retain the full filter demonstration on the academy. Elsewhere retire only
	// the original, known generic sample set and use this starter's own examples.
	if ( 'academy' !== $slug ) {
		$old_samples = explode( ' ', 'foundations-of-interface-design typography-for-screens accessible-by-default javascript-for-the-web html-and-css-from-scratch building-for-performance analysis-with-python statistics-without-fear telling-the-story-in-the-data' );
		foreach ( $old_samples as $sample ) {
			$post = get_page_by_path( $sample, OBJECT, array( 'academia_course' ) );
			if ( $post && 'publish' === $post->post_status && is_wp_error( wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'draft' ), true ) ) ) {
				throw new RuntimeException( 'Could not archive demo course.' );
			}
		}
		$new = array();
		$rows = academia_prepare_samples( $site );
		if ( is_wp_error( $rows ) || is_wp_error( academia_add_samples( $rows, $new ) ) || count( academia_get_courses()['items'] ) < 3 ) {
			throw new RuntimeException( 'Could not create niche examples.' );
		}
	}
	$news = get_post( 1 );
	if ( $news && 'post' === $news->post_type && 'hello-world' === $news->post_name ) {
		$copy = $site['samples'][0];
		$post = array( 'ID' => 1, 'post_title' => $copy[0], 'post_content' => '<!-- wp:paragraph --><p>' . esc_html( $copy[1] ) . '</p><!-- /wp:paragraph -->' );
		foreach ( parse_blocks( $draft['pages']['home'] ) as $section ) {
			if ( false !== strpos( $section['attrs']['className'] ?? '', 'ac-feature' ) ) {
				$post['post_content'] = '<!-- wp:paragraph --><p>' . esc_html( $copy[1] ) . '</p><!-- /wp:paragraph -->' . serialize_block( $section );
				break;
			}
		}
		if ( is_wp_error( wp_update_post( wp_slash( $post ), true ) ) ) { throw new RuntimeException( 'Demo news failed.' ); }
	}
	foreach ( array( 'academia_apply_starter_styles', 'academia_build_starter_menu', 'academia_apply_starter_header', 'academia_apply_starter_footer' ) as $save ) {
		$result = call_user_func( $save, $site, $created );
		if ( is_wp_error( $result ) ) { throw new RuntimeException( $result->get_error_message() ); }
	}
	update_option( 'blogname', $name );
	update_option( 'blogdescription', '' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $created['home'] );
	update_option( 'page_for_posts', $created['blog'] );
	update_option( ACADEMIA_STARTER_OPTION, array( 'slug' => $slug, 'pages' => $created, 'layout' => 'full', 'time' => time(), 'rebuilt' => ACADEMIA_VERSION, 'menu_hash' => academia_starter_post_fingerprint( (int) get_option( ACADEMIA_STARTER_NAV_OPTION ) ) ) );
	update_option( ACADEMIA_SETUP_OPTION, array( 'home' => $created['home'], 'blog' => $created['blog'], 'version' => ACADEMIA_VERSION, 'time' => time() ) );
	delete_option( ACADEMIA_OFFER_OPTION );
	$wpdb->query( 'COMMIT' );
	clean_blog_cache( get_current_blog_id() );
	flush_rewrite_rules( false );
	echo wp_json_encode( array( 'url' => home_url(), 'version' => ACADEMIA_VERSION, 'pages' => $created ) ) . "\n";
} catch ( Throwable $error ) { $wpdb->query( 'ROLLBACK' ); clean_blog_cache( get_current_blog_id() ); throw $error; }
