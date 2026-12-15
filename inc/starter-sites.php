<?php
/**
 * Starter sites.
 *
 * Each starter site is a complete look for one kind of website: a colour
 * palette, a typography preset, a home page built from patterns, the supporting
 * pages and a matching menu. Applying one writes the style variation into
 * Global Styles, creates the pages and points Settings → Reading at them.
 *
 * Nothing is ever deleted. Applying a second starter creates a new home page
 * and leaves the previous one in the Pages list.
 *
 * @package Academia
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/** Option holding the slug of the starter site last applied. */
const ACADEMIA_STARTER_OPTION = 'academia_active_starter';

/** Transient holding the result of the last apply ("done" | "error"). */
const ACADEMIA_STARTER_RESULT = 'academia_starter_result';

/**
 * The starter site definitions.
 *
 * @return array[] Keyed by slug.
 */
function academia_get_starter_sites() {
	$sites = array(
		'academy'    => array(
			'title'    => __( 'Online academy', 'academia' ),
			'summary'  => __( 'Study in short sessions with project-based courses, instructor feedback and flexible fees.', 'academia' ),
			'cta'      => _x( 'Ask about a course', 'Header call-to-action button', 'academia' ),
			'style'    => 'academy',
			'colors'   => 'colors-1-teal',
			'type'     => 'typography-1-academy',
			'swatches' => array( '#0f766e', '#b45309' ),
			'home'     => 'academia/demo-academy',
			'thumb'    => 'academy',
			'footer'   => 'academia/end-academy',
			'pages'    => array(
				'courses'     => array(
					'title'    => __( 'Courses', 'academia' ),
					'patterns' => array( 'academia/academy-courses' ),
				),
				'instructors' => array(
					'title'    => __( 'Instructors', 'academia' ),
					'patterns' => array( 'academia/academy-instructors' ),
				),
				'pricing'     => array(
					'title'    => __( 'Pricing', 'academia' ),
					'patterns' => array( 'academia/academy-pricing' ),
				),
				'about'       => array(
					'title'    => __( 'About', 'academia' ),
					'patterns' => array( 'academia/academy-about' ),
				),
				'contact'     => array(
					'title'    => __( 'Contact', 'academia' ),
					'patterns' => array( 'academia/academy-contact' ),
				),
			),
		),
		'university'  => array(
			'title'    => __( 'University & college', 'academia' ),
			'summary'  => __( 'Explore faculties, admissions, research and a self-guided campus walk.', 'academia' ),
			'cta'      => _x( 'Plan a visit', 'Header call-to-action button', 'academia' ),
			'style'    => 'university',
			'colors'   => 'colors-2-indigo',
			'type'     => 'typography-2-editorial',
			'swatches' => array( '#4338ca', '#b45309' ),
			'home'     => 'academia/demo-university',
			'thumb'    => 'university',
			'footer'   => 'academia/end-university',
			'pages'    => array(
				'programmes' => array(
					'title'    => __( 'Programmes', 'academia' ),
					'patterns' => array( 'academia/university-programmes' ),
				),
				'admissions' => array(
					'title'    => __( 'Admissions', 'academia' ),
					'patterns' => array( 'academia/university-admissions' ),
				),
				'faculty'    => array(
					'title'    => __( 'Faculty', 'academia' ),
					'patterns' => array( 'academia/university-faculty' ),
				),
				'campus'     => array(
					'title'    => __( 'Campus', 'academia' ),
					'patterns' => array( 'academia/university-campus' ),
				),
				'contact'    => array(
					'title'    => __( 'Contact', 'academia' ),
					'patterns' => array( 'academia/university-contact' ),
				),
			),
		),
		'school'      => array(
			'title'    => __( 'School & kindergarten', 'academia' ),
			'summary'  => __( 'Help families choose a class, meet the teachers and arrange a school tour.', 'academia' ),
			'cta'      => _x( 'Book a visit', 'Header call-to-action button', 'academia' ),
			'style'    => 'kindergarten',
			'colors'   => 'colors-6-ember',
			'type'     => 'typography-3-friendly',
			'swatches' => array( '#c2410c', '#0f766e' ),
			'home'     => 'academia/demo-school',
			'thumb'    => 'school',
			'footer'   => 'academia/end-school',
			'pages'    => array(
				'classes'  => array(
					'title'    => __( 'Classes', 'academia' ),
					'patterns' => array( 'academia/school-classes' ),
				),
				'teachers' => array(
					'title'    => __( 'Teachers', 'academia' ),
					'patterns' => array( 'academia/school-teachers' ),
				),
				'admissions' => array(
					'title'    => __( 'Admissions', 'academia' ),
					'patterns' => array( 'academia/school-admissions' ),
				),
				'about'    => array(
					'title'    => __( 'Our school', 'academia' ),
					'patterns' => array( 'academia/school-about' ),
				),
				'contact'  => array(
					'title'    => __( 'Visit us', 'academia' ),
					'patterns' => array( 'academia/school-contact' ),
				),
			),
		),
		'bootcamp'    => array(
			'title'    => __( 'Coding bootcamp', 'academia' ),
			'summary'  => __( 'Compare cohort schedules, build a working app and review financing options.', 'academia' ),
			'cta'      => _x( 'Join a cohort', 'Header call-to-action button', 'academia' ),
			'style'    => 'bootcamp',
			'colors'   => 'colors-4-slate',
			'type'     => 'typography-4-technical',
			'swatches' => array( '#334155', '#b45309' ),
			'home'     => 'academia/demo-bootcamp',
			'thumb'    => 'bootcamp',
			'footer'   => 'academia/end-bootcamp',
			'pages'    => array(
				'syllabus' => array(
					'title'    => __( 'Syllabus', 'academia' ),
					'patterns' => array( 'academia/bootcamp-syllabus' ),
				),
				'outcomes' => array(
					'title'    => __( 'Outcomes', 'academia' ),
					'patterns' => array( 'academia/bootcamp-outcomes' ),
				),
				'mentors'  => array(
					'title'    => __( 'Mentors', 'academia' ),
					'patterns' => array( 'academia/bootcamp-mentors' ),
				),
				'pricing'  => array(
					'title'    => __( 'Financing', 'academia' ),
					'patterns' => array( 'academia/bootcamp-pricing' ),
				),
				'contact'  => array(
					'title'    => __( 'Contact', 'academia' ),
					'patterns' => array( 'academia/bootcamp-contact' ),
				),
			),
		),
		'language'    => array(
			'title'    => __( 'Language school', 'academia' ),
			'summary'  => __( 'Find a conversation class by level and see how a placement call works.', 'academia' ),
			'cta'      => _x( 'Check my level', 'Header call-to-action button', 'academia' ),
			'style'    => 'campus',
			'colors'   => 'colors-3-forest',
			'type'     => 'typography-1-academy',
			'swatches' => array( '#15803d', '#a16207' ),
			'home'     => 'academia/demo-language',
			'thumb'    => 'language',
			'footer'   => 'academia/end-language',
			'pages'    => array(
				'courses' => array(
					'title'    => __( 'Levels', 'academia' ),
					'patterns' => array( 'academia/language-courses' ),
				),
				'tutors'  => array(
					'title'    => __( 'Tutors', 'academia' ),
					'patterns' => array( 'academia/language-tutors' ),
				),
				'fees'    => array(
					'title'    => __( 'Fees', 'academia' ),
					'patterns' => array( 'academia/language-fees' ),
				),
				'contact' => array(
					'title'    => __( 'Contact', 'academia' ),
					'patterns' => array( 'academia/language-contact' ),
				),
			),
		),
		'studio'      => array(
			'title'    => __( 'Arts & music studio', 'academia' ),
			'summary'  => __( 'Browse printmaking, drawing and music workshops and book time in the studio.', 'academia' ),
			'cta'      => _x( 'Book a lesson', 'Header call-to-action button', 'academia' ),
			'style'    => 'studio',
			'colors'   => 'colors-5-plum',
			'type'     => 'typography-5-neutral',
			'swatches' => array( '#9333ea', '#0f766e' ),
			'home'     => 'academia/demo-studio',
			'thumb'    => 'studio',
			'footer'   => 'academia/end-studio',
			'pages'    => array(
				'workshops' => array(
					'title'    => __( 'Workshops', 'academia' ),
					'patterns' => array( 'academia/studio-workshops' ),
				),
				'teachers'  => array(
					'title'    => __( 'Teachers', 'academia' ),
					'patterns' => array( 'academia/studio-teachers' ),
				),
				'about'     => array(
					'title'    => __( 'The studio', 'academia' ),
					'patterns' => array( 'academia/studio-about' ),
				),
				'contact'   => array(
					'title'    => __( 'Book', 'academia' ),
					'patterns' => array( 'academia/studio-contact' ),
				),
			),
		),
	);

	/**
	 * Filters the starter sites offered by the theme.
	 *
	 * @since 1.0.0
	 *
	 * @param array[] $sites Starter site definitions keyed by slug.
	 */
	return apply_filters( 'academia_starter_sites', $sites );
}

const ACADEMIA_STARTER_NAV_OPTION = 'academia_starter_navigation';

function academia_merge_variation( $base, $added ) {
	foreach ( $added as $key => $value ) {
		if ( is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] )
			&& ! wp_is_numeric_array( $value ) && ! wp_is_numeric_array( $base[ $key ] ) ) {
			$base[ $key ] = academia_merge_variation( $base[ $key ], $value );
			continue;
		}

		$base[ $key ] = $value;
	}

	return $base;
}

/**
 * Compose a style variation from a colour partial and a typography partial.
 *
 * @param string $colors Colour variation slug, e.g. colors-7-stone.
 * @param string $type   Typography variation slug, e.g. typography-3-editorial.
 * @return array|null Composed variation, or null when either part is missing.
 */
function academia_compose_variation( $colors, $type ) {
	if ( ! $colors || ! $type ) {
		return null;
	}

	$out = array();

	foreach ( array( 'colors/' . $colors, 'typography/' . $type ) as $relative ) {
		$path = get_theme_file_path( 'styles/' . $relative . '.json' );

		if ( ! file_exists( $path ) ) {
			return null;
		}

		$part = wp_json_file_decode( $path, array( 'associative' => true ) );

		if ( ! is_array( $part ) ) {
			return null;
		}

		unset( $part['$schema'], $part['title'], $part['slug'], $part['version'] );
		$out = academia_merge_variation( $out, $part );
	}

	return $out;
}

/**
 * Build the content of one starter page.
 *
 * A page is defined either as a single 'pattern' or as a 'patterns' list of
 * section slugs, which are concatenated in order. Missing patterns are skipped
 * so a page still renders on WordPress versions where one of its blocks is
 * unavailable.
 *
 * @param array $page Page definition from the starter registry.
 * @return string Block markup, or an empty string when nothing resolved.
 */
function academia_get_starter_page_markup( $page ) {
	$slugs = array();

	if ( ! empty( $page['patterns'] ) && is_array( $page['patterns'] ) ) {
		$slugs = $page['patterns'];
	} elseif ( ! empty( $page['pattern'] ) ) {
		$slugs = array( $page['pattern'] );
	}

	$parts = array();

	foreach ( $slugs as $slug ) {
		$markup = academia_get_pattern_markup( $slug );
		if ( '' !== $markup ) {
			$parts[] = $markup;
		}
	}

	return academia_lock_starter_sections( implode( "\n\n", $parts ) );
}

/**
 * Lock the structure of a starter page, leaving its text and images editable.
 *
 * A starter page is a stack of finished sections. Without this, opening one in
 * the editor exposes every group, column and spacer, and the usual result is a
 * layout pulled apart by accident. Marking each top-level section
 * 'contentOnly' turns the page into fields to fill in: headings, paragraphs,
 * images and buttons stay editable, the scaffolding does not move.
 *
 * A user who wants the structure back can unlock a section from the block
 * toolbar, so this is a default rather than a restriction.
 *
 * Note: core/cover accepts the attribute but does not pass it to its inner
 * blocks, so a Cover hero stays fully editable. Its children are a heading, a
 * paragraph and buttons — content rather than scaffolding — so little is lost.
 *
 * @param string $markup Serialized block markup.
 * @return string Markup with top-level sections locked.
 */
function academia_lock_starter_sections( $markup ) {
	$blocks = parse_blocks( $markup );
	$locked = array();

	foreach ( $blocks as $block ) {
		if ( in_array( $block['blockName'], array( 'core/group', 'core/cover', 'core/columns' ), true ) ) {
			$block['attrs']['templateLock'] = 'contentOnly';
		}
		$locked[] = $block;
	}

	return serialize_blocks( $locked );
}

/**
 * Author for starter content: the current user, or the first administrator.
 *
 * @return int User ID, or 0.
 */
function academia_starter_author_id() {
	$author_id = get_current_user_id();

	if ( ! $author_id ) {
		$admins    = get_users(
			array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ID' )
		);
		$author_id = $admins ? (int) $admins[0] : 0;
	}

	return $author_id;
}

/**
 * Find or create the posts page.
 *
 * @param int $author_id Author for a newly created page.
 * @return int Page ID, or 0.
 */
function academia_starter_blog_page( $author_id ) {
	$blog_id = absint( get_option( 'page_for_posts' ) );
	if ( $blog_id && 'publish' === get_post_status( $blog_id ) ) {
		return $blog_id;
	}

	$existing = get_page_by_path( 'blog' );
	if ( $existing instanceof WP_Post && 'publish' === $existing->post_status ) {
		return $existing->ID;
	}

	$blog_id = wp_insert_post(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => _x( 'Blog', 'Title of the posts page created on activation', 'academia' ),
			'post_name'      => 'blog',
			'post_author'    => $author_id,
			'post_content'   => '',
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		true
	);

	return is_wp_error( $blog_id ) ? 0 : $blog_id;
}

function academia_starter_archive_url( $title ) {
	$slug = sanitize_title( $title );

	if ( '' === $slug ) {
		return '';
	}

	foreach ( get_post_types( array(), 'objects' ) as $type ) {
		if ( ! $type->has_archive ) {
			continue;
		}
		$archive_slug = is_string( $type->has_archive ) ? $type->has_archive : $type->name;

		if ( true === $type->has_archive && isset( $type->rewrite['slug'] ) && is_string( $type->rewrite['slug'] ) ) {
			$archive_slug = $type->rewrite['slug'];
		}

		if ( $slug !== $archive_slug ) {
			continue;
		}

		$url = get_post_type_archive_link( $type->name );

		if ( $url ) {
			return $url;
		}
	}

	return '';
}

function academia_apply_starter_styles( $site ) {
	// A starter names both a palette and a typeface. Composing the variation
	// from those two partials — rather than loading the curated look that pairs
	// them — is what lets the setup wizard swap either one independently. The
	// curated file remains the fallback for a starter that names only a look.
	$variation = academia_starter_variation( $site );
	if ( ! is_array( $variation ) ) {
		return new WP_Error( 'academia_starter_save', __( 'The starter styles could not be saved.', 'academia' ) );
	}

	unset( $variation['$schema'], $variation['title'], $variation['slug'] );
	$variation                                = academia_key_presets_by_origin( $variation );
	$variation['version']                     = WP_Theme_JSON::LATEST_SCHEMA;
	$variation['isGlobalStylesUserThemeJSON'] = true;

	$user_cpt = WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme(), true );

	if ( empty( $user_cpt['ID'] ) ) {
		return new WP_Error( 'academia_starter_save', __( 'The starter styles could not be saved.', 'academia' ) );
	}

	// Core finds the global styles post through the `wp_theme` taxonomy, and
	// creates it with `tax_input` — which wp_insert_post() silently discards
	// when there is no logged-in user with permission to assign terms. Under
	// WP-CLI there is no such user, so the term never lands, the next lookup
	// finds nothing and creates *another* post, and the variation is written to
	// one the site never reads. Attaching the term ourselves is idempotent in
	// the browser and is what makes headless provisioning work at all.
	$terms = wp_set_object_terms( $user_cpt['ID'], wp_get_theme()->get_stylesheet(), 'wp_theme' );
	if ( is_wp_error( $terms ) ) {
		return $terms;
	}

	// Keep the styles the site had, so Styles → Revisions can bring them back.
	academia_keep_revision( $user_cpt['ID'] );

	$result = wp_update_post(
		array(
			'ID'           => $user_cpt['ID'],
			'post_content' => wp_slash( wp_json_encode( $variation ) ),
		),
		true
	);

	// The resolver caches user data per request; a starter applied and then read
	// back in the same run would otherwise see the old styles.
	WP_Theme_JSON_Resolver::clean_cached_data();
	return is_wp_error( $result ) ? $result : ( $result ? true : new WP_Error( 'academia_starter_save', __( 'The starter styles could not be saved.', 'academia' ) ) );
}

/**
 * Store preset lists the way the Site Editor stores a chosen style variation.
 *
 * A variation file writes a palette as a plain list. Saved into the user's
 * Global Styles as-is, WordPress files that list under the "custom" origin, so
 * the Site Editor showed the theme's default palette and the starter's colours
 * side by side, listed every font twice and marked no variation as active.
 * Keying each list by "theme" is exactly what the editor saves when a user
 * picks the variation themselves.
 *
 * @param array $variation Decoded variation.
 * @return array
 */
function academia_key_presets_by_origin( $variation ) {
	if ( empty( $variation['settings'] ) || ! is_array( $variation['settings'] ) ) {
		return $variation;
	}

	$paths = array();
	foreach ( WP_Theme_JSON::PRESETS_METADATA as $meta ) {
		$paths[] = $meta['path'];
	}

	$wrap = static function ( $settings ) use ( $paths ) {
		foreach ( $paths as $path ) {
			$value = _wp_array_get( $settings, $path, null );
			if ( is_array( $value ) && ( array() === $value || wp_is_numeric_array( $value ) ) ) {
				_wp_array_set( $settings, $path, array( 'theme' => $value ) );
			}
		}
		return $settings;
	};

	$variation['settings'] = $wrap( $variation['settings'] );

	if ( ! empty( $variation['settings']['blocks'] ) && is_array( $variation['settings']['blocks'] ) ) {
		foreach ( $variation['settings']['blocks'] as $block => $block_settings ) {
			if ( is_array( $block_settings ) ) {
				$variation['settings']['blocks'][ $block ] = $wrap( $block_settings );
			}
		}
	}

	return $variation;
}

function academia_get_customised_part( $name ) {
	$parts = get_posts(
		array(
			'post_type'      => 'wp_template_part',
			'post_status'    => 'publish',
			'name'           => $name,
			'posts_per_page' => 1,
			'tax_query'      => array(
				array(
					'taxonomy' => 'wp_theme',
					'field'    => 'name',
					'terms'    => get_stylesheet(),
				),
			),
		)
	);

	return $parts ? $parts[0] : null;
}

/**
 * The customised header template part saved by a starter site, if any.
 *
 * @return WP_Post|null
 */
function academia_get_customised_header() {
	return academia_get_customised_part( 'header' );
}

/**
 * Save a template part, always as an update when one already exists.
 *
 * Force-deleting a customised part (as 2.5.4 did when a starter used the theme's
 * own header or footer) also destroyed its revisions, so a header the user had
 * edited in the Site Editor was gone for good. Updating instead keeps the
 * previous version one click away under Revisions.
 *
 * @param string $name    Part slug: 'header' or 'footer'.
 * @param string $title   Part title.
 * @param string $content Block markup.
 */
function academia_save_part( $name, $title, $content ) {
	$existing = academia_get_customised_part( $name );

	$args = array(
		'post_type'    => 'wp_template_part',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => $name,
		'post_content' => wp_slash( $content ),
	);

	// The markup is the theme's own; kses would mangle block attributes when this
	// runs without a logged-in user (WP-CLI).
	$kses_active = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	if ( $kses_active ) {
		kses_remove_filters();
	}

	if ( $existing ) {
		if ( $existing->post_content === $content ) {
			if ( $kses_active ) {
				kses_init_filters();
			}
			return $existing->ID;
		}
		academia_keep_revision( $existing->ID );
		$args['ID'] = $existing->ID;
		$part_id    = wp_update_post( $args, true );
	} else {
		$part_id = wp_insert_post( $args, true );
	}

	if ( $kses_active ) {
		kses_init_filters();
	}

	if ( $part_id && ! is_wp_error( $part_id ) ) {
		foreach ( array( 'wp_theme' => get_stylesheet(), 'wp_template_part_area' => $name ) as $taxonomy => $term ) {
			$result = wp_set_object_terms( $part_id, $term, $taxonomy );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
	}
	return is_wp_error( $part_id ) ? $part_id : ( $part_id ? $part_id : new WP_Error( 'academia_starter_save', __( 'A template part could not be saved.', 'academia' ) ) );
}

/**
 * Make sure a post's current content exists as a revision before replacing it.
 *
 * WordPress stores a revision when a post is updated, of the new content. A
 * header saved once in the Site Editor was inserted, never updated, so it had
 * no revision at all, and overwriting it would have lost it. This records the
 * current state first (wp_save_post_revision() skips it when the latest
 * revision already matches).
 *
 * @param int $post_id Post ID.
 */
function academia_keep_revision( $post_id ) {
	if ( wp_revisions_enabled( get_post( $post_id ) ) ) {
		wp_save_post_revision( $post_id );
	}
}

function academia_starter_menu() {
	add_theme_page(
		__( 'Starter Sites', 'academia' ),
		__( 'Starter Sites', 'academia' ),
		'edit_theme_options',
		'academia-starter-sites',
		'academia_render_starter_screen'
	);
}

add_action( 'admin_menu', 'academia_starter_menu' );
