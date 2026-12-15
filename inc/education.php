<?php
/** Shared settings for starter previews and the published block pages. */
defined( 'ABSPATH' ) || exit;

function academia_can_build() {
	return current_user_can( 'edit_theme_options' ) && current_user_can( 'manage_options' ) && current_user_can( 'publish_pages' );
}

function academia_starter_variation( $site ) {
	$base = academia_compose_variation( $site['colors'] ?? '', $site['type'] ?? '' );
	if ( ! $base ) {
		$file = get_theme_file_path( 'styles/' . sanitize_key( $site['style'] ?? '' ) . '.json' );
		return is_file( $file ) ? wp_json_file_decode( $file, array( 'associative' => true ) ) : null;
	}
	// Button radius, heading weight, tracking and body spacing.
	$designs = array(
		'academy'    => array( '12px', '600', '-0.04em', '1.5rem' ),
		'university' => array( '0', '500', '-0.03em', '1.85rem' ),
		'school'     => array( '50px', '800', '-0.03em', '1.6rem' ),
		'bootcamp'   => array( '4px', '700', '-0.05em', '1.25rem' ),
		'language'   => array( '32px', '600', '-0.045em', '1.75rem' ),
		'studio'     => array( '0', '800', '-0.055em', '2rem' ),
	);
	$slug = $site['thumb'] ?? '';
	if ( ! isset( $designs[ $slug ] ) ) {
		return $base;
	}
	list( $radius, $weight, $space, $gap ) = $designs[ $slug ];
	$type = array( 'fontWeight' => $weight, 'letterSpacing' => $space );
	$styles = array(
		'elements' => array(
			'heading' => array( 'typography' => $type ),
			'button'  => array( 'border' => array( 'radius' => $radius ) ),
		),
		'blocks' => array(
			'core/site-title'   => array( 'typography' => $type ),
			'core/post-title'   => array( 'typography' => $type ),
			'core/post-content' => array( 'spacing' => array( 'blockGap' => $gap ) ),
			'core/navigation'   => array( 'typography' => array( 'fontWeight' => $weight ) ),
		),
	);
	return academia_merge_variation( $base, array( 'styles' => $styles ) );
}

function academia_home_sections() {
	return array(
		'choices' => __( 'Class or programme options', 'academia' ),
		'feature' => __( 'Learning experience', 'academia' ),
	);
}

/** Keep site identity changes and destination URLs out of query strings. */
function academia_starter_choices( $input ) {
	$value = static function ( $key ) use ( $input ) {
		return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : '';
	};
	$logo = absint( $value( 'logo' ) );
	$email = $value( 'email' );
	$link = $value( 'destination' );
	if ( ( $email && ! is_email( $email ) ) || ( $link && ( ! preg_match( '~^https?://~i', $link ) || ! wp_parse_url( $link, PHP_URL_HOST ) ) ) ) {
		return new WP_Error( 'academia_contact', __( 'Check the public email and enter a full web address for the action.', 'academia' ) );
	}
	if ( $logo && ( ! wp_attachment_is_image( $logo ) || ! current_user_can( 'read_post', $logo ) ) ) {
		return new WP_Error( 'academia_logo', __( 'Choose an image from your Media Library.', 'academia' ) );
	}
	return array(
		'title'           => sanitize_text_field( $value( 'site_title' ) ),
		'logo'            => $logo,
		'colors'          => sanitize_key( $value( 'colors' ) ),
		'type'            => sanitize_key( $value( 'type' ) ),
		'email'           => sanitize_email( $email ),
		'destination'     => esc_url_raw( $link, array( 'https', 'http' ) ),
		'label'           => sanitize_text_field( $value( 'label' ) ),
		'one_page'        => '1' === $value( 'one_page' ),
		'sections'        => '1' === $value( 'custom' ) ? array_intersect( array_keys( academia_home_sections() ), array_keys( (array) ( $input['sections'] ?? array() ) ) ) : array_keys( academia_home_sections() ),
		'include_samples' => '1' === $value( 'include_samples' ),
	);
}

function academia_prepare_starter_choices( $site, $brand ) {
	foreach ( array( 'colors', 'type' ) as $key ) {
		if ( ! empty( $brand[ $key ] ) ) {
			$site[ $key ] = sanitize_key( $brand[ $key ] );
		}
	}
	$site['one_page'] = ! empty( $brand['one_page'] );
	$site['email'] = $brand['email'] ?? '';
	$site['destination'] = $brand['destination'] ?? '';
	$site['original_cta'] = $site['cta'];
	if ( ! empty( $brand['label'] ) ) {
		$site['cta'] = $brand['label'];
	}
	$pages = academia_prepare_starter( $site );
	if ( is_wp_error( $pages ) ) {
		return $pages;
	}
	$site['samples'] = academia_example_lessons( $pages[ array_key_first( $site['pages'] ) ] ?? '' );
	$allowed = $brand['sections'] ?? array_keys( academia_home_sections() );
	$home = array();
	$site['anchors'] = array();
	foreach ( parse_blocks( $pages['home'] ) as $block ) {
		$classes = explode( ' ', $block['attrs']['className'] ?? '' );
		foreach ( academia_home_sections() + array( 'action' => __( 'Contact', 'academia' ) ) as $key => $title ) {
			if ( ! in_array( 'ac-' . $key, $classes, true ) ) {
				continue;
			}
			if ( 'action' !== $key && ! in_array( $key, $allowed, true ) ) {
				continue 2;
			}
			$anchor = 'learn-' . $key;
			$site['anchors'][ $anchor ] = $title;
			$block['attrs']['anchor'] = $anchor;
			$block['innerContent'][0] = preg_replace( '/<div /', '<div id="' . $anchor . '" ', $block['innerContent'][0], 1 );
		}
		$home[] = $block;
	}
	$pages['home'] = serialize_blocks( $home );
	if ( $site['one_page'] && ! isset( $site['anchors']['learn-choices'] ) ) {
		$pages['home'] = preg_replace( '~<!-- wp:button [^>]+-->\s*<div[^>]*><a [^>]+href="#ac-choices".*?<!-- /wp:button -->~s', '', $pages['home'] );
	}
	if ( $site['one_page'] ) {
		$site['pages'] = array();
		$pages = array( 'home' => $pages['home'] );
	}
	return array( 'site' => $site, 'pages' => $pages );
}

function academia_wizard_apply_brand( $brand ) {
	if ( ! empty( $brand['title'] ) ) {
		update_option( 'blogname', $brand['title'] );
	}
	if ( ! empty( $brand['logo'] ) ) {
		set_theme_mod( 'custom_logo', $brand['logo'] );
	}
	return true;
}

function academia_action_link( $site, $created ) {
	if ( ! empty( $site['destination'] ) ) {
		return $site['destination'];
	}
	if ( ! empty( $created['contact'] ) ) {
		return get_permalink( $created['contact'] );
	}
	return $site['email'] ? 'mailto:' . $site['email'] : home_url( '/#learn-action' );
}

function academia_resolve_links( $markup, $site, $created ) {
	$target = academia_action_link( $site, $created );
	$first = array_key_first( $site['pages'] );
	$choices = isset( $created[ $first ] ) ? get_permalink( $created[ $first ] ) : '#learn-choices';
	if ( ! $site['destination'] && ! $site['email'] ) {
		// Never publish a made-up email or expose the administrator's address.
		$markup = preg_replace( '~<!-- wp:buttons[^>]*-->\s*<div[^>]*>\s*<!-- wp:button -->\s*<div[^>]*><a [^>]+href="#ac-email".*?<!-- /wp:buttons -->~s', '', $markup );
		$markup = str_replace( esc_html__( 'Email the team to arrange the next step.', 'academia' ), esc_html__( 'Contact the team for current availability.', 'academia' ), $markup );
	}
	return strtr( $markup, array(
		esc_html__( 'Email the team to arrange the next step.', 'academia' ) => $site['destination'] ? esc_html__( 'Use the link below to take the next step.', 'academia' ) : esc_html__( 'Email the team to arrange the next step.', 'academia' ),
		'href="#ac-choices"' => 'href="' . esc_url( $choices ) . '"',
		'href="#ac-action"'  => 'href="' . esc_url( $target ) . '"',
		'href="#ac-email"'   => 'href="' . esc_url( $site['destination'] ?: 'mailto:' . ( $site['email'] ?: 'hello@example.com' ) ) . '"',
		'>' . esc_html( $site['original_cta'] ) . '</a>' => '>' . esc_html( $site['cta'] ) . '</a>',
		'>' . esc_html__( 'Send an email', 'academia' ) . '</a>' => '>' . esc_html( $site['destination'] ? $site['cta'] : __( 'Send an email', 'academia' ) ) . '</a>',
	) );
}

function academia_menu_blocks( $site, $created ) {
	$items = '';
	if ( $site['one_page'] ) {
		foreach ( $site['anchors'] as $anchor => $title ) {
			if ( 'learn-choices' === $anchor ) {
				$title = __( 'Explore', 'academia' );
			}
			$items .= '<!-- wp:navigation-link ' . serialize_block_attributes( array( 'label' => $title, 'url' => home_url( '/#' . $anchor ) ) ) . ' /-->';
		}
	} else {
		foreach ( $site['pages'] + array( 'blog' => array( 'title' => __( 'News', 'academia' ) ) ) as $key => $page ) {
			$link = array( 'label' => $page['title'], 'url' => '#academia-preview-notice' );
			if ( ! empty( $created[ $key ] ) ) {
				$link = array_merge( $link, array( 'url' => get_permalink( $created[ $key ] ), 'kind' => 'post-type', 'type' => 'page', 'id' => (int) $created[ $key ] ) );
			}
			$items .= '<!-- wp:navigation-link ' . serialize_block_attributes( $link ) . ' /-->';
		}
	}
	return $items;
}

function academia_build_starter_menu( $site, $created ) {
	$id = wp_insert_post( array(
		'post_type' => 'wp_navigation', 'post_status' => 'publish',
		'post_title' => $site['title'], 'post_content' => wp_slash( academia_menu_blocks( $site, $created ) ),
	), true );
	if ( ! $id || is_wp_error( $id ) ) {
		return new WP_Error( 'academia_menu', __( 'Could not save your navigation.', 'academia' ) );
	}
	update_option( ACADEMIA_STARTER_NAV_OPTION, $id, false );
	return (int) get_option( ACADEMIA_STARTER_NAV_OPTION ) === $id ? true : new WP_Error( 'academia_menu', __( 'Could not select the new menu.', 'academia' ) );
}

function academia_site_part( $name, $site, $created = array() ) {
	$markup = academia_get_pattern_markup( $site[ $name ] ?? 'academia/' . $name );
	if ( 'header' === $name ) {
		$markup = preg_replace_callback( '~(<a [^>]*href=")#("[^>]*>).*?</a>~s', static function ( $m ) use ( $site, $created ) {
			return $m[1] . esc_url( academia_action_link( $site, $created ) ) . $m[2] . esc_html( $site['cta'] ) . '</a>';
		}, $markup, 1 );
		$markup = str_replace( 'academia-header-row', 'academia-header-row ac-bar-' . sanitize_html_class( $site['thumb'] ?? '' ), $markup );
	}
	if ( ! $created ) {
		return academia_starter_preview_menu( $markup, academia_menu_blocks( $site, array() ) );
	}
	return preg_replace_callback( '~<!-- wp:navigation (\{.*?\}) /-->~', static function ( $m ) {
		$attrs = json_decode( $m[1], true );
		$attrs['ref'] = absint( get_option( ACADEMIA_STARTER_NAV_OPTION ) );
		return '<!-- wp:navigation ' . serialize_block_attributes( $attrs ) . ' /-->';
	}, $markup );
}

function academia_apply_starter_header( $site, $created ) {
	return academia_save_part( 'header', __( 'Header', 'academia' ), academia_site_part( 'header', $site, $created ) );
}

function academia_apply_starter_footer( $site, $created ) {
	return academia_save_part( 'footer', __( 'Footer', 'academia' ), academia_site_part( 'footer', $site, $created ) );
}

/** Derive example courses from the same editable blocks as the overview. */
function academia_example_lessons( $content ) {
	$rows = array();
	foreach ( parse_blocks( $content ) as $section ) {
		if ( false === strpos( $section['attrs']['className'] ?? '', 'ac-choices' ) ) {
			continue;
		}
		foreach ( $section['innerBlocks'][0]['innerBlocks'][1]['innerBlocks'] ?? array() as $row ) {
			if ( isset( $row['innerBlocks'][2] ) ) {
				$rows[] = array_map( static function ( $block ) {
					return html_entity_decode( trim( wp_strip_all_tags( $block['innerHTML'] ) ), ENT_QUOTES, 'UTF-8' );
				}, array_slice( $row['innerBlocks'], 1, 2 ) );
			}
		}
	}
	return $rows;
}

function academia_can_sample() {
	$source = academia_course_source();
	$type = get_post_type_object( $source['post_type'] );
	return $type && in_array( $source['slug'], array( 'academia', 'posts' ), true ) && current_user_can( $type->cap->publish_posts ) && current_user_can( $type->cap->delete_published_posts ) && current_user_can( 'manage_categories' );
}

function academia_prepare_samples( $site ) {
	if ( ! academia_can_sample() || empty( $site['samples'] ) ) {
		return new WP_Error( 'academia_samples', __( 'Use your existing course provider or build without examples.', 'academia' ) );
	}
	$source = academia_course_source();
	$rows = array();
	foreach ( $site['samples'] as $row ) {
		$name = sanitize_title( $row[0] );
		$existing = get_posts( array(
			'post_type' => $source['post_type'], 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => 1,
			'meta_key' => '_academia_sample', 'meta_value' => $name,
		) );
		if ( $name && ! $existing && ! get_page_by_path( $name, OBJECT, array( $source['post_type'] ) ) ) {
			$rows[] = $row;
		}
	}
	return $rows;
}

function academia_add_samples( $rows, &$new ) {
	if ( ! $rows ) {
		return true;
	}
	$source = academia_course_source();
	$cat = 0;
	if ( 'posts' === $source['slug'] ) {
		$term = get_category_by_slug( 'courses' );
		$insert = $term ? null : wp_insert_term( __( 'Courses', 'academia' ), 'category', array( 'slug' => 'courses' ) );
		$cat = $term ? $term->term_id : ( is_wp_error( $insert ) ? 0 : $insert['term_id'] );
		if ( is_wp_error( $cat ) || ! $cat ) {
			return new WP_Error( 'academia_category', __( 'Could not create the course category.', 'academia' ) );
		}
	}
	foreach ( array_reverse( $rows ) as $row ) {
		$args = array(
			'post_type' => $source['post_type'], 'post_status' => 'publish',
			'post_title' => $row[0], 'post_excerpt' => $row[1],
			'post_content' => '<!-- wp:paragraph --><p>' . esc_html( $row[1] ) . '</p><!-- /wp:paragraph -->',
			'meta_input' => array( '_academia_sample' => sanitize_title( $row[0] ) ),
		);
		if ( $cat ) {
			$args['post_category'] = array( $cat );
		}
		$id = wp_insert_post( wp_slash( $args ), true );
		if ( is_wp_error( $id ) || ! $id ) {
			return new WP_Error( 'academia_sample', __( 'Could not save an example course.', 'academia' ) );
		}
		$new[ $id ] = $source['post_type'];
	}
	return true;
}

/** Give course template buttons the same destination as the active starter. */
function academia_course_button_links( $html ) {
	if ( ! is_singular( 'academia_course' ) || false === strpos( $html, 'href="#' ) ) {
		return $html;
	}
	$active = get_option( ACADEMIA_STARTER_OPTION, array() );
	$site = academia_get_starter_sites()[ $active['slug'] ?? '' ] ?? null;
	if ( ! $site ) {
		return $html;
	}
	$pages = $active['pages'] ?? array();
	$contact = ! empty( $pages['contact'] ) ? get_permalink( $pages['contact'] ) : home_url( '/#learn-action' );
	$overview = $pages[ array_key_first( $site['pages'] ) ] ?? 0;
	return strtr( $html, array(
		'href="#enrol"'   => 'href="' . esc_url( $contact ) . '"',
		'href="#contact"' => 'href="' . esc_url( $contact ) . '"',
		'href="#courses"' => 'href="' . esc_url( $overview ? get_permalink( $overview ) : get_post_type_archive_link( 'academia_course' ) ) . '"',
	) );
}
add_filter( 'render_block_core/button', 'academia_course_button_links' );
