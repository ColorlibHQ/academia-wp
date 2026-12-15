<?php
/**
 * Restore starter setup without overwriting edits made since it completed.
 *
 * @package Academia
 */
defined( 'ABSPATH' ) || exit;
const ACADEMIA_STARTER_UNDO_OPTION = 'academia_starter_undo';

/** @return array|WP_Error Exclusive import/undo lock. */
function academia_acquire_starter_lock() {
	global $wpdb;
	$lock = array( 'time' => time(), 'id' => wp_generate_uuid4() );
	$old  = get_option( ACADEMIA_STARTER_LOCK );
	if ( is_array( $old ) && isset( $old['time'] ) && $old['time'] < time() - 10 * MINUTE_IN_SECONDS ) {
		$wpdb->delete( $wpdb->options, array( 'option_name' => ACADEMIA_STARTER_LOCK, 'option_value' => maybe_serialize( $old ) ) );
		wp_cache_delete( ACADEMIA_STARTER_LOCK, 'options' );
	}
	return add_option( ACADEMIA_STARTER_LOCK, $lock, '', false ) ? $lock : new WP_Error( 'academia_import_busy', __( 'Another starter is being built. Wait for it to finish before trying again.', 'academia' ) );
}

/**
 * Fingerprint meaningful edits; merely opening the editor must not block Undo.
 *
 * @param int $id Post ID.
 * @return string
 */
function academia_starter_post_fingerprint( $id ) {
	$post = get_post( $id, ARRAY_A );
	if ( ! $post ) {
		return '';
	}
	$post = array_intersect_key( $post, array_flip( array( 'ID', 'post_title', 'post_content', 'post_excerpt', 'post_status', 'post_name', 'post_parent', 'menu_order', 'post_author', 'comment_status', 'ping_status', 'post_date', 'post_date_gmt', 'post_type' ) ) );
	ksort( $post );
	$meta = get_post_meta( $id );
	unset( $meta['_edit_lock'], $meta['_edit_last'] );
	if ( isset( $meta['_academia_sample'] ) ) {
		$meta['_academia_terms'] = wp_get_object_terms( $id, get_object_taxonomies( $post['post_type'] ), array( 'fields' => 'tt_ids', 'orderby' => 'term_id' ) );
	}
	ksort( $meta );
	return hash( 'sha256', wp_json_encode( array( $post, $meta ) ) );
}

/**
 * Keep only the most recent setup's snapshot, without nesting earlier backups.
 *
 * @param array  $before     Existing posts before setup.
 * @param array  $new        Created post IDs and types.
 * @param array  $options    Previous option values.
 * @param string $request_id Completed form identifier.
 * @param string $kind       Recovery operation type.
 * @return true|WP_Error
 */
function academia_record_starter_undo( $before, $new, $options, $request_id, $kind = 'setup' ) {
	$after_options = array();
	foreach ( $options as $name => $unused ) {
		$after_options[ $name ] = get_option( $name, null );
	}
	$hashes = array();
	foreach ( array_unique( array_merge( array_keys( $before ), array_keys( $new ) ) ) as $id ) {
		$hashes[ $id ] = academia_starter_post_fingerprint( $id );
	}
	$record = array( 'id' => wp_generate_uuid4(), 'theme' => get_stylesheet(), 'before' => $before, 'new' => $new, 'options' => $options, 'hashes' => $hashes, 'after_options' => $after_options, 'request' => $request_id, 'kind' => $kind );
	update_option( ACADEMIA_STARTER_UNDO_OPTION, $record, false );
	return get_option( ACADEMIA_STARTER_UNDO_OPTION ) === $record ? true : new WP_Error( 'academia_starter_save', __( 'The setup recovery copy could not be saved.', 'academia' ) );
}

/**
 * Restore original records and settings; retain created pages in the Trash.
 *
 * @param array $before  Original post records.
 * @param array $new     New IDs and post types.
 * @param array $options Original options.
 * @return bool Whether every operation succeeded.
 */
function academia_restore_starter_state( $before, $new, $options ) {
	$restored = true;
	foreach ( $before as $post ) {
		academia_keep_revision( $post['ID'] );
		$saved = wp_update_post( wp_slash( $post ), true );
		$restored = $restored && $saved && ! is_wp_error( $saved );
	}
	foreach ( $new as $id => $type ) {
		// With Trash disabled, retain a draft rather than permanently delete a page.
		$saved = in_array( $type, array( 'page', 'post', 'academia_course' ), true )
			? ( EMPTY_TRASH_DAYS ? wp_trash_post( $id ) : wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true ) )
			: wp_delete_post( $id, true );
		$restored = $restored && $saved && ! is_wp_error( $saved );
	}
	foreach ( $options as $name => $value ) {
		if ( null === $value ) {
			delete_option( $name );
		} else {
			update_option( $name, $value );
		}
		$restored = $restored && academia_starter_options_equal( get_option( $name, null ), $value );
	}
	WP_Theme_JSON_Resolver::clean_cached_data();
	return (bool) $restored;
}

/**
 * Compare options as stored; WordPress caches numbers as integers but reads strings.
 *
 * @param mixed $first First value, null means absent.
 * @param mixed $second Second value.
 * @return bool
 */
function academia_starter_options_equal( $first, $second ) {
	return null === $first || null === $second ? $first === $second : (string) maybe_serialize( $first ) === (string) maybe_serialize( $second );
}

/** @return true|WP_Error Whether the last setup is still safe to undo. */
function academia_starter_can_undo() {
	$record = get_option( ACADEMIA_STARTER_UNDO_OPTION );
	if ( ! is_array( $record ) || ( $record['theme'] ?? '' ) !== get_stylesheet() ) {
		return new WP_Error( 'academia_no_undo', __( 'There is no starter setup to undo.', 'academia' ) );
	}
	foreach ( $record['hashes'] as $id => $hash ) {
		if ( $hash !== academia_starter_post_fingerprint( $id ) || ( isset( $record['new'][ $id ] ) && in_array( $record['new'][ $id ], array( 'post', 'academia_course' ), true ) && ! current_user_can( 'delete_post', $id ) ) ) {
			return new WP_Error( 'academia_undo_changed', __( 'Pages or design settings have changed since setup. Undo is unavailable to protect your edits. Use page and style revisions to restore individual changes.', 'academia' ) );
		}
	}
	foreach ( $record['after_options'] as $name => $value ) {
		$current = get_option( $name, null );
		// The first front-end view caches a missing Custom CSS post. This
		// sentinel is not a user edit. A real CSS post must still block Undo.
		if ( 'theme_mods_' . get_stylesheet() === $name && ! isset( $value['custom_css_post_id'] )
			&& is_array( $current ) && -1 === ( $current['custom_css_post_id'] ?? null ) ) {
			unset( $current['custom_css_post_id'] );
			if ( null === $value && ! $current ) {
				$current = null;
			}
		}
		if ( ! academia_starter_options_equal( $current, $value ) ) {
			return new WP_Error( 'academia_undo_changed', __( 'Pages or design settings have changed since setup. Undo is unavailable to protect your edits. Use page and style revisions to restore individual changes.', 'academia' ) );
		}
	}
	return true;
}

/**
 * Undo the reviewed setup only; an old browser tab must not undo a newer run.
 *
 * @param string $record_id Snapshot identifier from the form.
 * @return true|WP_Error
 */
function academia_undo_starter_site( $record_id ) {
	$lock = academia_acquire_starter_lock();
	if ( is_wp_error( $lock ) ) {
		return $lock;
	}
	$kses_active = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	try {
		$record = get_option( ACADEMIA_STARTER_UNDO_OPTION );
		if ( ! is_array( $record ) || $record['id'] !== $record_id ) {
			return new WP_Error( 'academia_no_undo', __( 'This setup is no longer the latest one. Refresh the starter screen.', 'academia' ) );
		}
		$allowed = academia_starter_can_undo();
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		if ( $kses_active ) {
			kses_remove_filters();
		}
		if ( ! academia_restore_starter_state( $record['before'], $record['new'], $record['options'] ) ) {
			return new WP_Error( 'academia_import_recovery', __( 'Some setup changes could not be restored.', 'academia' ) );
		}
		delete_option( ACADEMIA_STARTER_UNDO_OPTION );
		if ( $record['request'] ) {
			set_transient( 'academia_import_' . md5( $record['request'] ), array( 'undone' => true ), DAY_IN_SECONDS );
		}
		return true;
	} catch ( Throwable $error ) {
		return new WP_Error( 'academia_import_recovery', __( 'Some setup changes could not be restored.', 'academia' ) );
	} finally {
		if ( $kses_active ) {
			kses_init_filters();
		}
		if ( get_option( ACADEMIA_STARTER_LOCK ) === $lock ) {
			delete_option( ACADEMIA_STARTER_LOCK );
		}
	}
}

/** Handle the nonce-protected Undo form. */
function academia_handle_starter_undo() {
	check_admin_referer( 'academia_undo_starter' );
	if ( ! academia_can_build() ) {
		wp_die( esc_html__( 'You are not allowed to change the site design.', 'academia' ), 403 );
	}
	$id = isset( $_POST['record_id'] ) ? sanitize_key( wp_unslash( $_POST['record_id'] ) ) : '';
	$result = academia_undo_starter_site( $id );
	set_transient( ACADEMIA_STARTER_RESULT . get_current_user_id(), is_wp_error( $result ) ? 'error:' . $result->get_error_code() : 'undone', HOUR_IN_SECONDS );
	wp_safe_redirect( admin_url( 'themes.php?page=academia-starter-sites' ) );
	exit;
}
add_action( 'admin_post_academia_undo_starter', 'academia_handle_starter_undo' );

/** Show the recovery action and explain edit conflicts. */
function academia_render_starter_undo() {
	$record = get_option( ACADEMIA_STARTER_UNDO_OPTION );
	if ( ! is_array( $record ) || ( $record['theme'] ?? '' ) !== get_stylesheet() ) {
		return;
	}
	$allowed = academia_starter_can_undo();
	?>
	<div class="academia-wizard__panel">
		<h3><?php echo 'pages' === ( $record['kind'] ?? '' ) ? esc_html__( 'Undo the last page addition', 'academia' ) : esc_html__( 'Undo the last setup', 'academia' ); ?></h3>
		<?php if ( is_wp_error( $allowed ) ) : ?>
			<p><?php echo esc_html( $allowed->get_error_message() ); ?></p>
		<?php else : ?>
			<p><?php echo 'pages' === ( $record['kind'] ?? '' ) ? esc_html__( 'Restore the one-page page list and previous menu. Newly added pages move to the Trash or become drafts. Later page or menu edits prevent Undo.', 'academia' ) : esc_html__( 'Restore the previous design, menu, branding and front-page settings. New pages, example courses move to the Trash or become drafts if Trash is disabled. Categories stay available. Editing imported content or the design disables Undo.', 'academia' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'academia_undo_starter' ); ?>
				<input type="hidden" name="action" value="academia_undo_starter">
				<input type="hidden" name="record_id" value="<?php echo esc_attr( $record['id'] ); ?>">
				<button type="submit" class="button"><?php echo 'pages' === ( $record['kind'] ?? '' ) ? esc_html__( 'Undo page addition', 'academia' ) : esc_html__( 'Undo this setup', 'academia' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
