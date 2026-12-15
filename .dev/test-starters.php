<?php
/** wp --user=admin eval-file .dev/test-starters.php on a disposable local site. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || ! academia_can_build() || wp_using_ext_object_cache() ) {
	throw new RuntimeException( 'Use a disposable local WordPress installation with an administrator and no persistent cache.' );
}
global $wpdb;
add_filter( 'pre_wp_mail', '__return_false' );
foreach ( academia_get_starter_sites() as $slug => $site ) {
	$wpdb->query( 'START TRANSACTION' );
	try {
		foreach ( array( false, true ) as $one_page ) {
			$id = wp_generate_uuid4();
			$before = get_option( 'page_on_front' );
			$brand = array( 'email' => 'tutor@example.org', 'one_page' => $one_page, 'sections' => $one_page ? array() : array_keys( academia_home_sections() ), 'include_samples' => ! $one_page && academia_can_sample() );
			$pages = academia_apply_starter_site( $slug, $brand, $id );
			if ( is_wp_error( $pages ) || $pages !== academia_apply_starter_site( $slug, $brand, $id ) || count( $pages ) !== ( $one_page ? 1 : 2 + count( $site['pages'] ) ) ) {
				throw new RuntimeException( $slug . ' import or replay failed' );
			}
			foreach ( $pages as $page ) {
				$content = get_post_field( 'post_content', $page, 'raw' );
				if ( false !== strpos( $content, 'href="#ac-' ) || ( $one_page && false !== strpos( $content, 'learn-choices' ) ) ) {
					throw new RuntimeException( $slug . ' unresolved link' );
				}
			}
			$undo = get_option( ACADEMIA_STARTER_UNDO_OPTION );
			if ( $one_page ) {
				wp_update_post( array( 'ID' => $pages['home'], 'post_title' => 'Edited after setup' ) );
				if ( ! is_wp_error( academia_undo_starter_site( $undo['id'] ) ) ) {
					throw new RuntimeException( $slug . ' edit was not protected' );
				}
			} elseif ( is_wp_error( academia_undo_starter_site( $undo['id'] ) ) || (int) get_option( 'page_on_front' ) !== (int) $before ) {
				throw new RuntimeException( $slug . ' undo failed' );
			}
		}
		WP_CLI::log( 'PASS ' . $slug );
	} finally {
		$wpdb->query( 'ROLLBACK' );
		wp_cache_flush();
	}
}
