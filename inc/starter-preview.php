<?php
/** Private, read-only WordPress block previews. */
defined( 'ABSPATH' ) || exit;

function academia_starter_preview_menu( $markup, $menu ) {
	$walk = static function ( $blocks ) use ( &$walk, $menu ) {
		foreach ( $blocks as &$block ) {
			if ( 'core/navigation' === $block['blockName'] && ! $block['innerBlocks'] ) {
				unset( $block['attrs']['ref'] );
				$block['innerBlocks'] = parse_blocks( $menu );
				$block['innerContent'] = array_fill( 0, count( $block['innerBlocks'] ), null );
				$block['innerHTML'] = '';
			} else { $block['innerBlocks'] = $walk( $block['innerBlocks'] ); }
		}
		return $blocks;
	};
	return serialize_blocks( $walk( parse_blocks( $markup ) ) );
}

function academia_personalized_preview_links( $html ) {
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		if ( 'A' === $tags->get_tag() ) {
			$url = (string) $tags->get_attribute( 'href' );
			$fragment = wp_parse_url( $url, PHP_URL_FRAGMENT );
			$base = strtok( $url, '#' );
			if ( $fragment && false !== strpos( $html, 'id="' . esc_attr( $fragment ) . '"' ) && ( 0 === strpos( $url, '#' ) || untrailingslashit( $base ) === untrailingslashit( home_url( '/' ) ) ) ) {
				$tags->set_attribute( 'href', '#' . $fragment );
			} elseif ( ! $fragment && untrailingslashit( $url ) === untrailingslashit( home_url( '/' ) ) ) {
				$tags->set_attribute( 'href', '#academia-preview-top' );
			} else {
				$tags->set_attribute( 'data-academia-preview-destination', $url );
				$tags->set_attribute( 'title', $url );
				$tags->set_attribute( 'href', '#academia-preview-notice' );
				$tags->set_attribute( 'inert', '' );
				$tags->set_attribute( 'aria-disabled', 'true' );
			}
			$tags->remove_attribute( 'target' );
		} elseif ( 'FORM' === $tags->get_tag() ) {
			$tags->set_attribute( 'inert', '' );
			$tags->set_attribute( 'aria-disabled', 'true' );
		} elseif ( 'BUTTON' === $tags->get_tag() && false === strpos( (string) $tags->get_attribute( 'class' ), 'wp-block-navigation' ) ) {
			$tags->set_attribute( 'inert', '' );
			$tags->set_attribute( 'aria-disabled', 'true' );
		}
	}
	return $tags->get_updated_html();
}

function academia_render_starter_preview_document( $data ) {
	// admin-post.php runs in the dashboard context where WordPress ignores
	// the show_admin_bar filter. These previews are standalone iframe documents.
	if ( is_admin() && ! defined( 'IFRAME_REQUEST' ) ) {
		define( 'IFRAME_REQUEST', true );
	}
	$filters = array();
	$add = static function ( $hook, $callback ) use ( &$filters ) {
		add_filter( $hook, $callback, PHP_INT_MAX );
		$filters[] = array( $hook, $callback );
	};
	// Core normally persists its first Custom CSS lookup in theme mods. Preview
	// resolves that ID for this request instead, including sites with no CSS yet.
	$css_id = (int) get_theme_mod( 'custom_css_post_id' );
	if ( ! $css_id || ( $css_id > 0 && ! get_post( $css_id ) ) ) {
		$css_posts = get_posts( array( 'post_type' => 'custom_css', 'post_status' => get_post_stati(), 'name' => sanitize_title( get_stylesheet() ), 'numberposts' => 1, 'fields' => 'ids' ) );
		$css_id = $css_posts ? (int) $css_posts[0] : -1;
	}
	$add( 'theme_mod_custom_css_post_id', static function () use ( $css_id ) { return $css_id; } );
	$add( 'pre_get_document_title', static function () use ( $data ) { return $data['title']; } );
	$add( 'show_admin_bar', static function () { return false; } );
	if ( isset( $data['variation'] ) ) {
		$add( 'wp_theme_json_data_user', static function () use ( $data ) { return new WP_Theme_JSON_Data( $data['variation'], 'custom' ); } );
	}
	if ( ! empty( $data['personalized'] ) ) {
		$brand = $data['brand'];
		if ( current_user_can( 'manage_options' ) ) {
			if ( ! empty( $brand['title'] ) ) { $add( 'pre_option_blogname', static function () use ( $brand ) { return sanitize_option( 'blogname', $brand['title'] ); } ); }
			$add( 'pre_option_blogdescription', static function () use ( $brand ) { return sanitize_option( 'blogdescription', $brand['tagline'] ?? '' ); } );
		}
		$logo = ! empty( $brand['logo'] ) ? (int) $brand['logo'] : ( ! empty( $brand['logo_was'] ) ? 0 : (int) get_theme_mod( 'custom_logo' ) );
		$add( 'theme_mod_custom_logo', static function () use ( $logo ) { return $logo; } );
		$add( 'academia_detected_form', static function () { return null; } );
	}
	try {
		WP_Theme_JSON_Resolver::clean_cached_data();
		wp_cache_delete( 'wp_get_global_stylesheet', 'theme_json' );
		foreach ( array( 'global-styles', 'global-styles-css-custom-properties' ) as $handle ) { wp_dequeue_style( $handle ); wp_deregister_style( $handle ); }
		// Render first so WordPress knows which native block assets to print.
		$content = do_blocks( $data['markup'] );
		if ( ! empty( $data['personalized'] ) || ! empty( $data['inert'] ) ) { $content = academia_personalized_preview_links( $content ); }
		?>
		<!doctype html><html <?php language_attributes(); ?>><head>
		<meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer">
		<?php wp_head(); ?>
		<?php if ( ! empty( $data['personalized'] ) ) : ?><style>#academia-preview-notice{padding:24px;font:14px/1.5 system-ui;background:#f0f0f1;color:#1e1e1e;overflow-wrap:anywhere}form[inert]{opacity:.65}</style><?php endif; ?>
		</head><body id="academia-preview-top" <?php body_class(); ?>><?php wp_body_open(); ?>
		<div class="wp-site-blocks"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered registered blocks. ?>
		<?php if ( ! empty( $data['personalized'] ) ) : ?><aside id="academia-preview-notice"><p><?php esc_html_e( 'Private preview. Use the page selector to explore the site. Forms and external links are disabled.', 'academia' ); ?></p><?php if ( ! empty( $data['action']['url'] ) ) : ?><p><?php echo esc_html( $data['action']['label'] . ' → ' . $data['action']['url'] ); ?></p><?php endif; ?></aside><?php endif; ?>
		</div><?php wp_footer(); ?></body></html>
		<?php
	} finally {
		foreach ( $filters as $filter ) { remove_filter( $filter[0], $filter[1], PHP_INT_MAX ); }
		WP_Theme_JSON_Resolver::clean_cached_data();
		wp_cache_delete( 'wp_get_global_stylesheet', 'theme_json' );
	}
}
