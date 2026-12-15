<?php
/**
 * Appearance → IFO Options: tabbed settings screen.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function () {
		register_setting(
			'ifo_options_group',
			'ifo_options',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'ifo_sanitize_options',
				'default'           => array(),
			)
		);
	}
);

add_action(
	'admin_menu',
	static function () {
		$hook = add_theme_page(
			__( 'IFO Options', 'ifo' ),
			__( 'IFO Options', 'ifo' ),
			'edit_theme_options',
			'ifo-options',
			'ifo_render_options_page'
		);
		add_action(
			'admin_enqueue_scripts',
			static function ( $current ) use ( $hook ) {
				if ( $current !== $hook ) {
					return;
				}
				wp_enqueue_media();
				wp_enqueue_style( 'wp-color-picker' );
				wp_enqueue_style( 'ifo-admin', IFO_URI . '/css/admin.css', array(), IFO_VERSION );
				wp_enqueue_script( 'ifo-admin', IFO_URI . '/js/admin.js', array( 'jquery', 'wp-color-picker' ), IFO_VERSION, true );
				$presets = array();
				foreach ( ifo_colour_presets() as $key => $p ) {
					$presets[ $key ] = $p['colours'];
				}
				wp_localize_script(
					'ifo-admin',
					'ifoAdmin',
					array(
						'presets' => $presets,
						'i18n'    => array(
							'choose' => __( 'Choose image', 'ifo' ),
							'use'    => __( 'Use this image', 'ifo' ),
						),
					)
				);
			}
		);
	}
);

// Quick link from the Themes screen.
add_filter(
	'theme_action_links',
	static function ( $actions, $theme ) {
		if ( $theme instanceof WP_Theme && get_stylesheet() === $theme->get_stylesheet() && current_user_can( 'edit_theme_options' ) ) {
			$actions['ifo-options'] = '<a href="' . esc_url( admin_url( 'themes.php?page=ifo-options' ) ) . '">' . esc_html__( 'IFO Options', 'ifo' ) . '</a>';
		}
		return $actions;
	},
	10,
	2
);

/* --------------------------------------------------------------------------
 * Field helpers
 * ----------------------------------------------------------------------- */

/**
 * Open a field row.
 *
 * @param string $label Label.
 * @param string $for   Input id.
 * @param string $help  Help text.
 */
function ifo_row_open( $label, $for = '', $help = '' ) {
	echo '<div class="ifo-field">';
	echo '<div class="ifo-field__label">';
	if ( $for ) {
		echo '<label for="' . esc_attr( $for ) . '">' . esc_html( $label ) . '</label>';
	} else {
		echo '<span>' . esc_html( $label ) . '</span>';
	}
	if ( $help ) {
		echo '<p class="ifo-field__help">' . wp_kses( $help, array( 'code' => array(), 'strong' => array(), 'a' => array( 'href' => true ) ) ) . '</p>';
	}
	echo '</div><div class="ifo-field__control">';
}

/** Close a field row. */
function ifo_row_close() {
	echo '</div></div>';
}

/**
 * Text input.
 *
 * @param string $key   Option key.
 * @param string $label Label.
 * @param string $help  Help.
 * @param string $type  Input type.
 * @param array  $attrs Extra attributes.
 */
function ifo_text( $key, $label, $help = '', $type = 'text', $attrs = array() ) {
	$id = 'ifo-' . str_replace( '_', '-', $key );
	ifo_row_open( $label, $id, $help );
	$extra = '';
	foreach ( $attrs as $a => $v ) {
		$extra .= ' ' . esc_attr( $a ) . '="' . esc_attr( $v ) . '"';
	}
	printf(
		'<input type="%1$s" id="%2$s" name="ifo_options[%3$s]" value="%4$s" class="ifo-input"%5$s />',
		esc_attr( $type ),
		esc_attr( $id ),
		esc_attr( $key ),
		esc_attr( (string) ifo_opt( $key ) ),
		$extra // phpcs:ignore WordPress.Security.EscapeOutput
	);
	ifo_row_close();
}

/**
 * Textarea.
 *
 * @param string $key   Option key.
 * @param string $label Label.
 * @param string $help  Help.
 * @param int    $rows  Rows.
 * @param array  $attrs Extra attributes.
 */
function ifo_textarea( $key, $label, $help = '', $rows = 3, $attrs = array() ) {
	$id = 'ifo-' . str_replace( '_', '-', $key );
	ifo_row_open( $label, $id, $help );
	$extra = '';
	foreach ( $attrs as $a => $v ) {
		$extra .= ' ' . esc_attr( $a ) . '="' . esc_attr( $v ) . '"';
	}
	printf(
		'<textarea id="%1$s" name="ifo_options[%2$s]" rows="%3$d" class="ifo-input"%5$s>%4$s</textarea>',
		esc_attr( $id ),
		esc_attr( $key ),
		(int) $rows,
		esc_textarea( (string) ifo_opt( $key ) ),
		$extra // phpcs:ignore WordPress.Security.EscapeOutput
	);
	ifo_row_close();
}

/**
 * Toggle switch.
 *
 * @param string $key   Option key.
 * @param string $label Label.
 * @param string $help  Help.
 */
function ifo_toggle( $key, $label, $help = '' ) {
	$id = 'ifo-' . str_replace( '_', '-', $key );
	ifo_row_open( $label, $id, $help );
	printf(
		'<label class="ifo-switch"><input type="checkbox" id="%1$s" name="ifo_options[%2$s]" value="1" %3$s /><span class="ifo-switch__track" aria-hidden="true"></span></label>',
		esc_attr( $id ),
		esc_attr( $key ),
		checked( (int) ifo_opt( $key ), 1, false )
	);
	ifo_row_close();
}

/**
 * Media picker storing an attachment ID.
 *
 * @param string $key      Option key.
 * @param string $label    Label.
 * @param string $help     Help.
 * @param string $fallback Default image URL for the preview.
 */
function ifo_media( $key, $label, $help, $fallback ) {
	$id  = (int) ifo_opt( $key );
	$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
	ifo_row_open( $label, '', $help );
	printf(
		'<div class="ifo-media" data-fallback="%1$s">
			<div class="ifo-media__preview"><img src="%2$s" alt="" /></div>
			<input type="hidden" name="ifo_options[%3$s]" value="%4$d" class="ifo-media__id" />
			<div class="ifo-media__actions">
				<button type="button" class="button ifo-media__choose">%5$s</button>
				<button type="button" class="button-link ifo-media__reset"%7$s>%6$s</button>
			</div>
		</div>',
		esc_url( $fallback ),
		esc_url( $url ? $url : $fallback ),
		esc_attr( $key ),
		(int) $id,
		esc_html__( 'Choose image', 'ifo' ),
		esc_html__( 'Use the default', 'ifo' ),
		$id ? '' : ' hidden'
	);
	ifo_row_close();
}

/* --------------------------------------------------------------------------
 * Page
 * ----------------------------------------------------------------------- */

/** Render the options screen. */
function ifo_render_options_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$tabs = array(
		'general'  => __( 'General', 'ifo' ),
		'front'    => __( 'Front Page', 'ifo' ),
		'footer'   => __( 'Footer', 'ifo' ),
		'colours'  => __( 'Colours', 'ifo' ),
		'authors'  => __( 'Authors & Posts', 'ifo' ),
		'typography' => __( 'Typography', 'ifo' ),
		'reading'  => __( 'Reading Tools', 'ifo' ),
		'performance' => __( 'Performance', 'ifo' ),
		'security' => __( 'Security', 'ifo' ),
		'schema'   => __( 'Structured Data', 'ifo' ),
		'legacy'   => __( 'Legacy Content', 'ifo' ),
		'content'  => __( 'Content', 'ifo' ),
	);
	$o = ifo_options();
	?>
	<div class="wrap ifo-admin">
		<header class="ifo-admin__head">
			<img src="<?php echo esc_url( ifo_logo_url() ); ?>" width="48" height="48" alt="" />
			<div>
				<h1><?php esc_html_e( 'IFO Options', 'ifo' ); ?></h1>
				<p><?php echo esc_html( sprintf( /* translators: %s: version */ __( 'Ismail Faruqi Online theme %s', 'ifo' ), IFO_VERSION ) ); ?></p>
			</div>
		</header>

		<?php settings_errors(); ?>

		<form method="post" action="options.php" class="ifo-admin__form">
			<?php settings_fields( 'ifo_options_group' ); ?>
			<input type="hidden" name="ifo_options[_ifo_features_form]" value="1" />

			<nav class="ifo-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Option groups', 'ifo' ); ?>">
				<?php
				$first = true;
				foreach ( $tabs as $slug => $label ) :
					?>
					<button type="button" role="tab" class="ifo-tabs__tab" id="ifo-tab-<?php echo esc_attr( $slug ); ?>" aria-controls="ifo-panel-<?php echo esc_attr( $slug ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-tab="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php
					$first = false;
				endforeach;
				?>
			</nav>

			<?php /* ---------------- General ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-general" aria-labelledby="ifo-tab-general">
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Header', 'ifo' ); ?></h2>
				<?php
				ifo_media( 'logo_id', __( 'Emblem', 'ifo' ), __( 'Round logo used in the header pennant, the footer and this screen. A square image with a transparent background works best.', 'ifo' ), IFO_URI . '/assets/img/logo.webp' );
				ifo_toggle( 'show_pennant', __( 'Pennant behind the emblem', 'ifo' ), __( 'The navy, gold-edged banner that hangs from the top of the header.', 'ifo' ) );
				ifo_textarea( 'header_quote', __( 'Header quote', 'ifo' ), __( 'Short quote shown at the top right of every page. Leave empty to show the site tagline from Settings → General instead.', 'ifo' ), 3 );
				ifo_text( 'header_quote_cite', __( 'Quote source', 'ifo' ), __( 'Optional, e.g. the book and page.', 'ifo' ) );
				?>
				<p class="ifo-note"><?php echo wp_kses( sprintf( /* translators: %s: Site Editor URL */ __( 'Menu links live in the header and footer template parts. Edit them in the <a href="%s">Site Editor</a> under Patterns → Template Parts.', 'ifo' ), esc_url( admin_url( 'site-editor.php?postType=wp_template_part' ) ) ), array( 'a' => array( 'href' => true ) ) ); ?></p>
			</section>

			<?php /* ---------------- Front page ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-front" aria-labelledby="ifo-tab-front" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Hero', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'hero_arabic', __( 'Name in Arabic', 'ifo' ), '', 'text', array( 'dir' => 'rtl', 'lang' => 'ar' ) );
				ifo_toggle( 'hero_arabic_image', __( 'Calligraphy for the Arabic name', 'ifo' ), __( 'Shows the lettered artwork instead of typeset text. It is only used while the Arabic name above is unchanged; if you change the name, the text is shown.', 'ifo' ) );
				ifo_text( 'hero_name', __( 'Name', 'ifo' ) );
				ifo_textarea( 'hero_text', __( 'Introduction', 'ifo' ), '', 4 );
				ifo_text( 'hero_button_label', __( 'Button label', 'ifo' ) );
				ifo_text( 'hero_button_url', __( 'Button link', 'ifo' ), __( 'A full URL, or a path on this site such as <code>/about/</code>.', 'ifo' ) );
				ifo_row_open( __( 'Portrait style', 'ifo' ), 'ifo-hero-portrait', __( 'The cut-out sits in front of the hero background; the smoke version is the original blended artwork. A portrait chosen below replaces both.', 'ifo' ) );
				printf( '<select id="ifo-hero-portrait" name="ifo_options[hero_portrait]" class="ifo-input"><option value="cutout"%1$s>%2$s</option><option value="smoke"%3$s>%4$s</option></select>', selected( ifo_opt( 'hero_portrait' ), 'cutout', false ), esc_html__( 'Cut-out', 'ifo' ), selected( ifo_opt( 'hero_portrait' ), 'smoke', false ), esc_html__( 'Smoke', 'ifo' ) );
				ifo_row_close();
				ifo_media( 'portrait_id', __( 'Portrait', 'ifo' ), __( 'Blended onto the hero background with a multiply effect, so white areas disappear. Use a photo on a white or very light background.', 'ifo' ), IFO_URI . '/assets/img/portrait.webp' );
				?>

				<h2 class="ifo-panel__title"><?php esc_html_e( 'Works grid', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'features_heading', __( 'Heading', 'ifo' ) );
				ifo_toggle( 'features_auto', __( 'Build the grid from the site', 'ifo' ), __( 'Shows the books, oldest first, with their covers, then a card for each section with its count. The hand-typed items below are used only when this is off.', 'ifo' ) );
				ifo_toggle( 'features_numbered', __( 'Show numbers (001–006)', 'ifo' ) );
				ifo_row_open( __( 'Items', 'ifo' ), '', __( 'Up to six. Empty titles are skipped. Links are optional.', 'ifo' ) );
				echo '<div class="ifo-repeater">';
				for ( $i = 0; $i < 6; $i++ ) {
					$row = isset( $o['features'][ $i ] ) ? $o['features'][ $i ] : array( 'title' => '', 'url' => '' );
					printf(
						'<div class="ifo-repeater__row"><span class="ifo-repeater__num">%1$s</span><input type="text" class="ifo-input" name="ifo_options[features][%2$d][title]" value="%3$s" placeholder="%4$s" aria-label="%4$s" /><input type="text" class="ifo-input" name="ifo_options[features][%2$d][url]" value="%5$s" placeholder="%6$s" aria-label="%6$s" /></div>',
						esc_html( sprintf( '%03d', $i + 1 ) ),
						(int) $i,
						esc_attr( $row['title'] ),
						esc_attr__( 'Title', 'ifo' ),
						esc_attr( $row['url'] ),
						esc_attr__( 'Link (optional)', 'ifo' )
					);
				}
				echo '</div>';
				ifo_row_close();
				?>

				<h2 class="ifo-panel__title"><?php esc_html_e( 'Video feature', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'video_heading', __( 'Heading', 'ifo' ) );
				ifo_text( 'video_url', __( 'YouTube link', 'ifo' ), __( 'Any YouTube watch, share, Shorts or embed link. The player loads from youtube-nocookie.com only when a visitor presses play.', 'ifo' ), 'url' );
				ifo_text( 'video_title', __( 'Video title', 'ifo' ), __( 'Shown under the player and read out by screen readers.', 'ifo' ) );
				ifo_textarea( 'video_text', __( 'Text beside the video', 'ifo' ), __( 'Basic HTML allowed: links, bold, italic. A blank line starts a new paragraph.', 'ifo' ), 8 );
				?>

				<h2 class="ifo-panel__title"><?php esc_html_e( 'Search band', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'search_heading', __( 'Heading', 'ifo' ) );
				ifo_textarea( 'search_text', __( 'Introduction', 'ifo' ), '', 2 );
				ifo_text( 'search_placeholder', __( 'Search box placeholder', 'ifo' ) );
				?>
			</section>

			<?php /* ---------------- Footer ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-footer" aria-labelledby="ifo-tab-footer" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'About column', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'footer_about_title', __( 'Heading', 'ifo' ) );
				ifo_textarea( 'footer_about', __( 'About text', 'ifo' ), '', 3 );
				ifo_text( 'footer_email', __( 'Email', 'ifo' ), __( 'Shown obfuscated to slow down address harvesters.', 'ifo' ), 'email' );
				ifo_text( 'footer_phone', __( 'Phone', 'ifo' ) );
				ifo_text( 'footer_contact', __( 'Contact person', 'ifo' ) );
				?>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Contact form', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'contact_email', __( 'Send messages to', 'ifo' ), sprintf( /* translators: %s: admin email */ __( 'Leave empty to use the site’s admin email (%s). Used by the IFO Contact Form block on the Contact page.', 'ifo' ), esc_html( get_option( 'admin_email' ) ) ), 'email' );
				ifo_textarea( 'contact_success', __( 'Thank-you message', 'ifo' ), __( 'Shown after a message is sent.', 'ifo' ), 2 );
				?>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Bottom line', 'ifo' ); ?></h2>
				<?php ifo_text( 'footer_copyright', __( 'Copyright', 'ifo' ), __( '<code>{year}</code> becomes the current year. Links allowed.', 'ifo' ) ); ?>
			</section>

			<?php /* ---------------- Colours ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-colours" aria-labelledby="ifo-tab-colours" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Colour scheme', 'ifo' ); ?></h2>
				<?php ifo_row_open( __( 'Scheme', 'ifo' ), '', __( 'Pick a scheme, then fine-tune any colour below. Changing a colour switches the scheme to Custom.', 'ifo' ) ); ?>
				<div class="ifo-presets" role="radiogroup">
					<?php foreach ( ifo_colour_presets() as $key => $preset ) : ?>
						<label class="ifo-preset">
							<input type="radio" name="ifo_options[colour_preset]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $o['colour_preset'], $key ); ?> />
							<span class="ifo-preset__swatches" aria-hidden="true">
								<?php foreach ( array( 'midnight', 'royal', 'gold', 'cream' ) as $r ) : ?>
									<i style="background:<?php echo esc_attr( $preset['colours'][ $r ] ); ?>"></i>
								<?php endforeach; ?>
							</span>
							<span class="ifo-preset__name"><?php echo esc_html( $preset['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
					<label class="ifo-preset is-custom">
						<input type="radio" name="ifo_options[colour_preset]" value="custom" <?php checked( $o['colour_preset'], 'custom' ); ?> />
						<span class="ifo-preset__swatches" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
						<span class="ifo-preset__name"><?php esc_html_e( 'Custom', 'ifo' ); ?></span>
					</label>
				</div>
				<?php ifo_row_close(); ?>

				<div class="ifo-colours">
					<?php foreach ( ifo_colour_roles() as $role => $meta ) : ?>
						<div class="ifo-colour">
							<label for="ifo-colour-<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $meta['label'] ); ?></label>
							<input type="text" class="ifo-colour__input" id="ifo-colour-<?php echo esc_attr( $role ); ?>" name="ifo_options[colours][<?php echo esc_attr( $role ); ?>]" value="<?php echo esc_attr( $o['colours'][ $role ] ); ?>" data-role="<?php echo esc_attr( $role ); ?>" />
						</div>
					<?php endforeach; ?>
				</div>
				<p class="ifo-note"><?php esc_html_e( 'These colours also replace the theme palette in the block editor, so anything coloured from the palette follows the scheme.', 'ifo' ); ?></p>
			</section>

			<?php /* ---------------- Security ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-performance" aria-labelledby="ifo-tab-performance" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Asset delivery', 'ifo' ); ?></h2>
				<?php
				ifo_toggle( 'perf_responsive', __( 'Responsive images', 'ifo' ), __( 'Use smaller portraits, logos and book covers where available. Original files remain untouched.', 'ifo' ) );
				ifo_toggle( 'perf_min_css', __( 'Minified stylesheet', 'ifo' ), __( 'Serve the production stylesheet to visitors; the editor keeps the original stylesheet.', 'ifo' ) );
				ifo_toggle( 'perf_preload_font', __( 'Preload primary font', 'ifo' ), __( 'Discover the homepage body font earlier. Disable if network testing shows a regression.', 'ifo' ) );
				?>
				<p><?php esc_html_e( 'See docs/performance.md in the theme for image regeneration, server caching and verification instructions.', 'ifo' ); ?></p>
			</section>

			<section class="ifo-panel" role="tabpanel" id="ifo-panel-security" aria-labelledby="ifo-tab-security" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Hardening', 'ifo' ); ?></h2>
				<?php
				ifo_toggle( 'disable_app_passwords', __( 'Disable application passwords', 'ifo' ), __( 'Removes REST API application passwords, which give long-lived logins that skip two-factor checks.', 'ifo' ) );
				ifo_toggle( 'disable_xmlrpc', __( 'Disable XML-RPC', 'ifo' ), __( 'Blocks the legacy remote-publishing API, a frequent brute-force and pingback target. Turn off only if Jetpack or a desktop editor needs it.', 'ifo' ) );
				ifo_toggle( 'hide_generator', __( 'Hide the WordPress version', 'ifo' ), __( 'Removes the generator tag from pages and feeds.', 'ifo' ) );
				ifo_toggle( 'disable_file_edit', __( 'Disable the file editors', 'ifo' ), __( 'Removes Appearance → Theme File Editor and Plugins → Plugin File Editor, so a stolen admin login cannot be used to write PHP.', 'ifo' ) );
				ifo_toggle( 'block_user_enum', __( 'Block username discovery', 'ifo' ), __( 'Stops <code>?author=1</code> lookups, hides the public users REST endpoint from visitors, and leaves author pages out of the core sitemap.', 'ifo' ) );
				ifo_text( 'login_slug', __( 'Login address', 'ifo' ), __( 'Move the login form from <code>wp-login.php</code> to <code>/your-word/</code>. Visitors who are not logged in get a 404 at the old address and at wp-admin. Empty keeps WordPress\'s own. Locked out? Add <code>define( \'IFO_LOGIN_SLUG_OFF\', true );</code> to wp-config.php.', 'ifo' ) );
				ifo_text( 'login_redirect', __( 'Send blocked visitors to', 'ifo' ), __( 'Page slug; default 404.', 'ifo' ) );
				ifo_toggle( 'custom_login', __( 'Branded login page', 'ifo' ), __( 'Shows the emblem and the site colours on the login screen, links the emblem to the site, and gives the same message for a wrong username or a wrong password.', 'ifo' ) );
				?>
			</section>

			<section class="ifo-panel" role="tabpanel" id="ifo-panel-authors" aria-labelledby="ifo-tab-authors" hidden>
				<?php ifo_render_feature_panel( 'authors' ); ?>
			</section>

			<section class="ifo-panel" role="tabpanel" id="ifo-panel-typography" aria-labelledby="ifo-tab-typography" hidden>
				<?php ifo_render_feature_panel( 'typography' ); ?>
			</section>

			<section class="ifo-panel" role="tabpanel" id="ifo-panel-reading" aria-labelledby="ifo-tab-reading" hidden>
				<?php ifo_render_feature_panel( 'reading' ); ?>
			</section>

			<?php /* ---------------- Structured data ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-schema" aria-labelledby="ifo-tab-schema" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Schema.org markup', 'ifo' ); ?></h2>
				<?php
				ifo_toggle( 'schema_markup', __( 'Describe pages for search engines', 'ifo' ), __( 'Adds schema.org data (JSON-LD) to every page: the site, the page, its breadcrumb trail, articles, books and chapters, archive lists, the homepage video and the person in the hero. While Rank Math’s Schema module is on, Rank Math describes the site, pages, articles and breadcrumbs, and the theme adds only what Rank Math does not: books, chapters, lists, videos and the hero person.', 'ifo' ) );
				$ifo_modes = array(
					'theme'     => __( 'No SEO plugin with its own schema is active: the theme prints the full description of every page.', 'ifo' ),
					'rank_math' => __( 'Rank Math’s Schema module is active: the theme adds its books, chapters, lists, videos and hero person to Rank Math’s graph and leaves everything else to Rank Math. Set the Schema Type of the Books post type to “None” in Rank Math → Titles & Meta → Books, so books and chapters are not also described as articles.', 'ifo' ),
					'other'     => __( 'Another SEO plugin describes the site and its pages: the theme prints only its books, chapters, lists, videos and hero person.', 'ifo' ),
				);
				?>
				<p class="ifo-note"><?php echo esc_html( $ifo_modes[ ifo_schema_mode() ] ); ?></p>
			</section>

			<?php /* ---------------- Legacy ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-legacy" aria-labelledby="ifo-tab-legacy" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Content from the Newspaper theme', 'ifo' ); ?></h2>
				<?php
				ifo_toggle( 'legacy_shortcodes', __( 'Clean page-builder shortcodes', 'ifo' ), __( 'Strips leftover <code>[vc_*]</code> and <code>[td_*]</code> shortcodes when posts are shown, keeping the text inside them. Images and videos from <code>[vc_single_image]</code> and <code>[vc_video]</code> are converted. The database is not touched.', 'ifo' ) );
				ifo_toggle( 'legacy_video_meta', __( 'Show Newspaper featured videos', 'ifo' ), __( 'Posts that had a featured video in Newspaper show it in place of the featured image.', 'ifo' ) );
				?>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Addresses', 'ifo' ); ?></h2>
				<?php
				ifo_toggle( 'strip_category_base', __( 'Remove /category/ from category addresses', 'ifo' ), __( 'Categories live at <code>/articles/</code>, <code>/in-the-press/</code> and so on, as on the 2024 site; old <code>/category/…</code> links redirect. Skipped automatically while Rank Math’s “Strip Category Base” is on.', 'ifo' ) );
				ifo_toggle( 'redirect_news', __( 'Redirect Journal and News to In The Press', 'ifo' ), __( 'Sends <code>/journal/…</code>, <code>/news/…</code> and their <code>/category/…</code> forms to the same address under <code>/in-the-press/</code> with a permanent (301) redirect. The section was earlier called Journal, then News.', 'ifo' ) );
				?>
			</section>

			<?php /* ---------------- Content seed ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-content" aria-labelledby="ifo-tab-content" hidden>
				<?php ifo_render_seed_panel(); ?>
				<?php ifo_render_book_files_panel(); ?>
			</section>

			<div class="ifo-admin__actions">
				<?php submit_button( __( 'Save changes', 'ifo' ), 'primary', 'submit', false ); ?>
			</div>
		</form>

		<form id="ifo-seed-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ifo_seed_import" />
			<?php wp_nonce_field( 'ifo_seed_import' ); ?>
		</form>

		<form id="ifo-book-files-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ifo_book_files_import" />
			<?php wp_nonce_field( 'ifo_book_files_import' ); ?>
		</form>
	</div>
	<?php
}

/**
 * Content tab: seed status, the activation switch and the import button.
 * The button and its checkbox belong to #ifo-seed-form (outside the options
 * form) through the HTML form attribute.
 */
function ifo_render_seed_panel() {
	$status = ifo_seed_status();
	$seed   = ifo_seed_data();
	$report = get_option( 'ifo_seed_report' );
	?>
	<h2 class="ifo-panel__title"><?php esc_html_e( 'Site content', 'ifo' ); ?></h2>
	<?php if ( is_wp_error( $status ) ) : ?>
		<p class="ifo-note"><?php echo esc_html( $status->get_error_message() ); ?></p>
		<?php
		return;
	endif;
	?>
	<div class="ifo-stats">
		<div><strong><?php echo (int) $status['pages']; ?></strong><span><?php esc_html_e( 'pages', 'ifo' ); ?></span></div>
		<div><strong><?php echo (int) $status['posts']; ?></strong><span><?php esc_html_e( 'posts', 'ifo' ); ?></span></div>
		<div><strong><?php echo (int) $status['books']; ?></strong><span><?php echo esc_html( sprintf( /* translators: %d: chapters */ _n( 'book, %d chapter', 'books, %d chapters', (int) $status['chapters'], 'ifo' ), (int) $status['chapters'] ) ); ?></span></div>
		<div><strong><?php echo (int) count( (array) $seed['media'] ); ?></strong><span><?php esc_html_e( 'images', 'ifo' ); ?></span></div>
		<div><strong><?php echo (int) $status['categories']; ?></strong><span><?php esc_html_e( 'categories', 'ifo' ); ?></span></div>
		<div class="<?php echo $status['present'] === $status['total'] ? 'is-done' : 'is-pending'; ?>"><strong><?php echo (int) $status['present']; ?>/<?php echo (int) $status['total']; ?></strong><span><?php esc_html_e( 'already on this site', 'ifo' ); ?></span></div>
	</div>
	<p class="ifo-field__help">
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: seed source, 2: date */
				__( 'Seed file: content/seed.json, from %1$s, generated %2$s.', 'ifo' ),
				$seed['source'] ? $seed['source'] : __( 'unknown source', 'ifo' ),
				$seed['generated'] ? $seed['generated'] : '—'
			)
		);
		?>
	</p>
	<?php
	ifo_toggle( 'seed_on_activate', __( 'Import when the theme is activated', 'ifo' ), __( 'Adds any seed page, post, book, chapter, category or image that is not already on the site. Existing items, matched by slug, are never changed.', 'ifo' ) );

	ifo_row_open( __( 'Import now', 'ifo' ), '', __( 'Runs the same import by hand. Images are copied into the uploads folder under their original names, so old image links in the content keep working.', 'ifo' ) );
	?>
	<label class="ifo-check"><input type="checkbox" name="ifo_seed_overwrite" value="1" form="ifo-seed-form" /> <?php esc_html_e( 'Overwrite pages and posts that already exist with the seed version', 'ifo' ); ?></label>
	<p><button type="submit" class="button button-secondary" form="ifo-seed-form"><?php esc_html_e( 'Import seed content', 'ifo' ); ?></button></p>
	<?php
	ifo_row_close();

	if ( is_array( $report ) ) :
		?>
		<div class="ifo-note">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: date, 2: created, 3: updated, 4: skipped, 5: categories, 6: images */
					__( 'Last import %1$s: %2$d added, %3$d updated, %4$d skipped, %5$d categories and %6$d images created.', 'ifo' ),
					$report['time'],
					$report['created'],
					$report['updated'],
					$report['skipped'],
					$report['categories'],
					isset( $report['media'] ) ? $report['media'] : 0
				)
			);
			if ( ! empty( $report['errors'] ) ) {
				echo '<ul class="ifo-errors">';
				foreach ( $report['errors'] as $error ) {
					echo '<li>' . esc_html( $error ) . '</li>';
				}
				echo '</ul>';
			}
			?>
		</div>
		<?php
	endif;
}

/**
 * Content tab: book files status and import.
 */
function ifo_render_book_files_panel() {
	$status = ifo_book_files_status();
	$labels = array(
		'missing'   => __( 'Waiting for file', 'ifo' ),
		'new'       => __( 'Ready to import', 'ifo' ),
		'current'   => __( 'Imported', 'ifo' ),
		'changed'   => __( 'File changed', 'ifo' ),
		'edited'    => __( 'Edited on the site', 'ifo' ),
		'site-only' => __( 'On the site, no file', 'ifo' ),
	);
	$uploads = wp_upload_dir( null, false );
	?>
	<h2 class="ifo-panel__title"><?php esc_html_e( 'Book files', 'ifo' ); ?></h2>
	<p class="ifo-field__help">
		<?php
		echo wp_kses(
			sprintf(
				/* translators: 1: uploads folder, 2: theme folder */
				__( 'Chapter text is read from <code>%1$s/&lt;book&gt;/</code> (kept across theme updates) or the theme’s <code>%2$s/&lt;book&gt;/</code>, as Markdown (.md), plain text (.txt) or HTML (.html), named as in the book’s <code>book.json</code>. See the theme’s readme for the format.', 'ifo' ),
				esc_html( str_replace( ABSPATH, '', trailingslashit( $uploads['basedir'] ) . 'ifo-books' ) ),
				'content/books'
			),
			array( 'code' => array() )
		);
		?>
	</p>
	<?php if ( ! $status ) : ?>
		<p class="ifo-note"><?php esc_html_e( 'No book has a book.json yet.', 'ifo' ); ?></p>
		<?php
		return;
	endif;
	foreach ( $status as $book => $info ) :
		?>
		<table class="widefat striped ifo-bookfiles">
			<thead><tr><th colspan="3"><?php echo esc_html( $info['title'] ); ?> <code><?php echo esc_html( $book ); ?></code></th></tr></thead>
			<tbody>
				<?php foreach ( $info['chapters'] as $ch ) : ?>
					<tr>
						<td class="ifo-bookfiles__label"><?php echo esc_html( $ch['label'] ); ?></td>
						<td><?php echo $ch['id'] ? '<a href="' . esc_url( get_edit_post_link( $ch['id'] ) ) . '">' . esc_html( $ch['title'] ) . '</a>' : esc_html( $ch['title'] ); ?><br /><code><?php echo esc_html( $ch['file'] ? basename( $ch['file'] ) : sprintf( '%02d-%s.md|.txt|.html', $ch['order'], $ch['slug'] ) ); ?></code></td>
						<td><span class="ifo-state is-<?php echo esc_attr( $ch['state'] ); ?>"><?php echo esc_html( $labels[ $ch['state'] ] ); ?></span></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	endforeach;
	ifo_toggle( 'book_files_auto', __( 'Import automatically', 'ifo' ), __( 'Checks the book folders every hour and on admin visits, and imports new or changed files in the background, including after a theme update. A book whose page is missing gets it from the site content first. Chapters edited on the site are never replaced.', 'ifo' ) );
	ifo_row_open( __( 'Import book files', 'ifo' ), '', __( 'Creates chapters whose file is new and updates those whose file changed. Unchanged files are skipped. Chapters edited on the site are left alone unless you tick the box.', 'ifo' ) );
	?>
	<label class="ifo-check"><input type="checkbox" name="ifo_book_files_force" value="1" form="ifo-book-files-form" /> <?php esc_html_e( 'Also replace chapters edited on the site', 'ifo' ); ?></label>
	<p><button type="submit" class="button button-secondary" form="ifo-book-files-form"><?php esc_html_e( 'Import book files', 'ifo' ); ?></button></p>
	<?php
	ifo_row_close();
	$report = get_option( 'ifo_book_files_report' );
	if ( is_array( $report ) ) :
		?>
		<div class="ifo-note">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: time, 2: created, 3: updated, 4: unchanged, 5: kept, 6: waiting, 7: manual or automatic */
					__( 'Last book import (%7$s) %1$s: %2$d created, %3$d updated, %4$d unchanged, %5$d edited on the site and kept, %6$d waiting for a file.', 'ifo' ),
					$report['time'],
					$report['created'],
					$report['updated'],
					$report['unchanged'],
					$report['kept'],
					$report['waiting'],
					empty( $report['auto'] ) ? __( 'manual', 'ifo' ) : __( 'automatic', 'ifo' )
				)
			);
			if ( ! empty( $report['errors'] ) ) {
				echo '<ul class="ifo-errors">';
				foreach ( $report['errors'] as $error ) {
					echo '<li>' . esc_html( $error ) . '</li>';
				}
				echo '</ul>';
			}
			?>
		</div>
		<?php
	endif;
}
