<?php
/** Native starter selection, preview and launch links. */
defined( 'ABSPATH' ) || exit;

function academia_setup_url( $args = array() ) {
	return add_query_arg( array( 'page' => 'academia-starter-sites' ) + $args, admin_url( 'themes.php' ) );
}

function academia_setup_assets( $hook ) {
	if ( 'appearance_page_academia-starter-sites' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'academia-setup', get_theme_file_uri( 'assets/css/setup.css' ), array(), ACADEMIA_VERSION );
	wp_enqueue_script( 'academia-setup', get_theme_file_uri( 'assets/js/setup.js' ), array(), ACADEMIA_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'academia_setup_assets' );

function academia_handle_starter_request() {
	check_admin_referer( 'academia_apply_starter' );
	if ( ! academia_can_build() ) {
		wp_die( esc_html__( 'You cannot publish a starter on this site.', 'academia' ), 403 );
	}
	$input = wp_unslash( $_POST );
	$slug = sanitize_key( $input['starter'] ?? '' );
	$site = academia_get_starter_sites()[ $slug ] ?? null;
	$brand = academia_starter_choices( $input );
	if ( ! $site || is_wp_error( $brand ) ) {
		wp_die( is_wp_error( $brand ) ? esc_html( $brand->get_error_message() ) : esc_html__( 'Unknown starter.', 'academia' ), 400 );
	}
	if ( isset( $input['preview'] ) ) {
		$draft = academia_prepare_starter_choices( $site, $brand );
		if ( is_wp_error( $draft ) ) {
			wp_die( esc_html( $draft->get_error_message() ) );
		}
		$key = sanitize_key( $input['preview_page'] ?? 'home' );
		$site = $draft['site'];
		$page = $draft['pages'][ $key ] ?? $draft['pages']['home'];
		$markup = '<header class="wp-block-template-part">' . academia_site_part( 'header', $site ) . '</header>'
			. '<!-- wp:group {"tagName":"main","layout":{"type":"constrained"}} --><main class="wp-block-group">' . academia_resolve_links( $page, $site, array() ) . '</main><!-- /wp:group -->'
			. '<footer class="wp-block-template-part">' . academia_site_part( 'footer', $site ) . '</footer>';
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		$brand['tagline'] = get_option( 'blogdescription' );
		academia_render_starter_preview_document( array(
			'title' => $site['title'], 'personalized' => true, 'brand' => $brand, 'markup' => $markup,
			'variation' => academia_key_presets_by_origin( academia_starter_variation( $site ) ) + array( 'version' => WP_Theme_JSON::LATEST_SCHEMA ),
		) );
		exit;
	}
	if ( ! $brand['email'] && ! $brand['destination'] ) {
		wp_die( esc_html__( 'Add a public email or booking link before publishing.', 'academia' ), '', array( 'back_link' => true ) );
	}
	$request = sanitize_key( $input['request_id'] ?? '' );
	if ( ! wp_is_uuid( $request ) || ! isset( $input['publish_site'] ) ) {
		wp_die( esc_html__( 'Return to Starter Sites to review your selection.', 'academia' ), 400 );
	}
	$result = academia_apply_starter_site( $slug, $brand, $request );
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ), '', array( 'back_link' => true ) );
	}
	wp_safe_redirect( academia_setup_url( array( 'step' => 'done' ) ) );
	exit;
}
add_action( 'admin_post_academia_apply_starter', 'academia_handle_starter_request' );

function academia_setup_fields( $slug ) {
	wp_nonce_field( 'academia_apply_starter' );
	?>
	<input type="hidden" name="action" value="academia_apply_starter">
	<input type="hidden" name="starter" value="<?php echo esc_attr( $slug ); ?>">
	<input type="hidden" name="request_id" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
	<?php
}

function academia_publish_controls() {
	if ( academia_can_sample() ) {
		?>
		<p><label><input type="checkbox" name="include_samples" value="1"> <strong><?php esc_html_e( 'Include demo content', 'academia' ); ?></strong></label></p>
		<p><?php echo 'posts' === academia_course_source()['slug'] ? esc_html__( 'Publish up to three examples as regular posts in Courses. Use on a test site. Undo keeps the category.', 'academia' ) : esc_html__( 'Publish up to three example courses in Academia Library. Use on a test site.', 'academia' ); ?></p>
		<?php
	}
	?>
	<p><?php esc_html_e( 'Publishes new pages and changes your homepage, styles, menu, header and footer. Existing pages stay in Pages.', 'academia' ); ?></p>
	<button type="submit" name="publish_site" value="1" class="button button-primary"><?php esc_html_e( 'Publish starter site', 'academia' ); ?></button>
	<?php
}

function academia_finish_screen() {
	$active = get_option( ACADEMIA_STARTER_OPTION, array() );
	$site = academia_get_starter_sites()[ $active['slug'] ?? '' ] ?? null;
	if ( ! $site ) {
		return;
	}
	?>
	<div class="ac-panel">
	<h2><?php esc_html_e( 'Finish your website', 'academia' ); ?></h2>
	<p><?php esc_html_e( 'Replace example names, dates, fees and images. Check your public contact details and try the main button on your phone before sharing.', 'academia' ); ?></p>
	<p><a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View site', 'academia' ); ?></a>
	<a class="button" href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>"><?php esc_html_e( 'Edit design', 'academia' ); ?></a>
	<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . academia_course_source()['post_type'] ) ); ?>"><?php esc_html_e( 'Review courses', 'academia' ); ?></a></p>
	<h3><?php esc_html_e( 'Edit your pages', 'academia' ); ?></h3>
	<div class="ac-links">
	<?php foreach ( $active['pages'] as $key => $id ) : ?>
		<?php if ( is_numeric( $id ) && 'blog' !== $key && get_edit_post_link( $id ) ) : ?>
			<a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo esc_html( 'home' === $key ? __( 'Homepage', 'academia' ) : get_the_title( $id ) ); ?></a>
		<?php endif; ?>
	<?php endforeach; ?>
	</div>
	<p><a href="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>"><?php echo has_site_icon() ? esc_html__( 'Review site icon', 'academia' ) : esc_html__( 'Add a site icon', 'academia' ); ?></a> ·
	<a href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>"><?php echo get_option( 'blog_public' ) ? esc_html__( 'Review search visibility', 'academia' ) : esc_html__( 'Search engines are discouraged', 'academia' ); ?></a></p>
	<?php academia_render_starter_undo(); ?>
	</div>
	<?php
}

function academia_render_starter_screen() {
	if ( ! academia_can_build() ) {
		wp_die( esc_html__( 'An administrator can set up these sites.', 'academia' ), 403 );
	}
	$sites = academia_get_starter_sites();
	$slug = isset( $_GET['starter'] ) ? sanitize_key( wp_unslash( $_GET['starter'] ) ) : '';
	?>
	<div class="wrap ac-setup">
	<?php if ( isset( $sites[ $slug ] ) ) : ?>
		<?php academia_customize_screen( $slug, $sites[ $slug ] ); ?>
	<?php else : ?>
		<h1><?php esc_html_e( 'Academia starter sites', 'academia' ); ?></h1>
		<?php
		$result = get_transient( ACADEMIA_STARTER_RESULT . get_current_user_id() );
		if ( $result ) {
			delete_transient( ACADEMIA_STARTER_RESULT . get_current_user_id() );
			echo '<p role="status">' . ( 'undone' === $result ? esc_html__( 'Setup undone.', 'academia' ) : esc_html__( 'Undo was unavailable. Check your latest changes.', 'academia' ) ) . '</p>';
		}
		academia_finish_screen();
		?>
		<p><?php esc_html_e( 'Choose a design. Start with a private preview or publish the full site using your current name. No plugin required.', 'academia' ); ?></p>
		<label for="ac-find"><strong><?php esc_html_e( 'Find a starter', 'academia' ); ?></strong></label>
		<input id="ac-find" type="search" placeholder="<?php esc_attr_e( 'Try music, coding or nursery', 'academia' ); ?>">
		<p id="ac-empty" hidden role="status"><?php esc_html_e( 'No matching starters. Try a different subject.', 'academia' ); ?></p>
		<div class="ac-cards">
		<?php foreach ( $sites as $key => $site ) : ?>
			<section class="ac-card" data-starter="<?php echo esc_attr( $key ); ?>">
				<?php $thumb = $site['thumb_url'] ?? get_theme_file_uri( 'assets/images/starters/' . sanitize_key( $site['thumb'] ?? $key ) . '.webp' ); ?>
				<a href="<?php echo esc_url( academia_setup_url( array( 'starter' => $key ) ) ); ?>"><img src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( $site['title'] ); ?>" width="640" height="456"></a>
				<div><h2><?php echo esc_html( $site['title'] ); ?></h2>
				<p><?php echo esc_html( $site['summary'] ); ?></p>
				<a class="button button-primary" href="<?php echo esc_url( academia_setup_url( array( 'starter' => $key ) ) ); ?>"><?php esc_html_e( 'Preview and personalise', 'academia' ); ?></a>
				<details><summary><?php esc_html_e( 'Quick setup', 'academia' ); ?></summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php academia_setup_fields( $key ); ?>
					<label><?php esc_html_e( 'Public contact email', 'academia' ); ?> <input type="email" name="email" required></label>
					<?php academia_publish_controls(); ?>
				</form></details></div>
			</section>
		<?php endforeach; ?>
		</div>
	<?php endif; ?>
	</div>
	<?php
}

function academia_customize_screen( $slug, $site ) {
	?>
	<p><a href="<?php echo esc_url( academia_setup_url() ); ?>"><?php esc_html_e( 'All starter sites', 'academia' ); ?></a></p>
	<h1><?php echo esc_html( $site['title'] ); ?></h1>
	<form class="ac-custom" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php academia_setup_fields( $slug ); ?>
		<input type="hidden" name="custom" value="1">
		<div class="ac-panel">
		<h2><?php esc_html_e( 'Make it yours', 'academia' ); ?></h2>
		<label><?php esc_html_e( 'Site name', 'academia' ); ?><input type="text" name="site_title" value="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" maxlength="90"></label>
		<label><?php esc_html_e( 'Public contact email', 'academia' ); ?><input type="email" name="email"></label>
		<p><?php esc_html_e( 'Add an email address or a booking link before publishing.', 'academia' ); ?></p>
		<label><?php esc_html_e( 'Main button', 'academia' ); ?><input type="text" name="label" maxlength="32" value="<?php echo esc_attr( $site['cta'] ); ?>"></label>
		<label><?php esc_html_e( 'Booking or application URL (optional)', 'academia' ); ?><input type="url" name="destination" placeholder="https://"></label>
		<details><summary><?php esc_html_e( 'Logo, colours and fonts', 'academia' ); ?></summary>
		<input type="hidden" name="logo" value="0">
		<button type="button" class="button ac-logo"><?php esc_html_e( 'Choose logo', 'academia' ); ?></button>
		<button type="button" class="button ac-reset"><?php esc_html_e( 'Reset logo', 'academia' ); ?></button>
		<?php foreach ( array( 'colors' => __( 'Colours', 'academia' ), 'type' => __( 'Fonts', 'academia' ) ) as $field => $title ) : ?>
			<label><?php echo esc_html( $title ); ?><select name="<?php echo esc_attr( $field ); ?>">
				<?php foreach ( glob( get_parent_theme_file_path( 'styles/' . ( 'type' === $field ? 'typography' : 'colors' ) . '/*.json' ) ) as $file ) : ?>
					<?php $choice = wp_json_file_decode( $file, array( 'associative' => true ) ); ?>
					<option value="<?php echo esc_attr( $choice['slug'] ); ?>" <?php selected( $site[ $field ] ?? '', $choice['slug'] ); ?>><?php echo esc_html( $choice['title'] ); ?></option>
				<?php endforeach; ?>
			</select></label>
		<?php endforeach; ?>
		</details>
		<details><summary><?php esc_html_e( 'Pages and homepage sections', 'academia' ); ?></summary>
		<label><input name="one_page" value="1" type="checkbox"> <?php esc_html_e( 'One-page website', 'academia' ); ?></label>
		<?php foreach ( academia_home_sections() as $key => $name ) : ?>
			<label><input type="checkbox" name="sections[<?php echo esc_attr( $key ); ?>]" value="1" checked> <?php echo esc_html( $name ); ?></label>
		<?php endforeach; ?>
		</details>
		<?php academia_publish_controls(); ?>
		</div>
		<div class="ac-view">
			<div class="ac-toolbar">
				<label><?php esc_html_e( 'Preview page', 'academia' ); ?> <select name="preview_page">
				<option value="home"><?php esc_html_e( 'Homepage', 'academia' ); ?></option>
				<?php foreach ( $site['pages'] as $key => $page ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $page['title'] ); ?></option>
				<?php endforeach; ?>
				</select></label>
				<button type="submit" name="preview" value="1" formtarget="ac-preview" class="button" formnovalidate><?php esc_html_e( 'Refresh preview', 'academia' ); ?></button>
				<button type="button" class="button ac-mobile" aria-pressed="false"><?php esc_html_e( 'Mobile', 'academia' ); ?></button>
			</div>
			<iframe name="ac-preview" title="<?php esc_attr_e( 'Private website preview', 'academia' ); ?>" sandbox="allow-scripts allow-same-origin"></iframe>
		</div>
	</form>
	<?php
}
