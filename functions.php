<?php
/**
 * Ismail Faruqi Online: child theme of Twenty Twenty-Five.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

define( 'IFO_VERSION', '1.16.0' );
define( 'IFO_DIR', get_stylesheet_directory() );
define( 'IFO_URI', get_stylesheet_directory_uri() );

require_once IFO_DIR . '/inc/options.php';
// Register feature defaults and plugin detection before loading dependent modules.
require_once IFO_DIR . '/inc/feature-options.php';
require_once IFO_DIR . '/inc/performance.php';
require_once IFO_DIR . '/inc/citations.php';
require_once IFO_DIR . '/inc/colours.php';
require_once IFO_DIR . '/inc/security.php';
require_once IFO_DIR . '/inc/login.php';
require_once IFO_DIR . '/inc/legacy.php';
require_once IFO_DIR . '/inc/blocks.php';
require_once IFO_DIR . '/inc/books.php';
require_once IFO_DIR . '/inc/contact.php';
require_once IFO_DIR . '/inc/permalinks.php';
require_once IFO_DIR . '/inc/seed.php';
require_once IFO_DIR . '/inc/book-files.php';
require_once IFO_DIR . '/inc/schema.php';
require_once IFO_DIR . '/inc/guest-authors.php';
require_once IFO_DIR . '/inc/modified.php';
require_once IFO_DIR . '/inc/reading-time.php';
require_once IFO_DIR . '/inc/search-urls.php';
require_once IFO_DIR . '/inc/post-options.php';
require_once IFO_DIR . '/inc/unlist.php';
require_once IFO_DIR . '/inc/endmark.php';
require_once IFO_DIR . '/inc/footnotes.php';
require_once IFO_DIR . '/inc/abstract.php';
require_once IFO_DIR . '/inc/typography.php';
require_once IFO_DIR . '/inc/hreflang.php';
require_once IFO_DIR . '/inc/login-url.php';
require_once IFO_DIR . '/inc/reorder.php';
require_once IFO_DIR . '/inc/wikipedia-preview.php';
if ( is_admin() ) {
	require_once IFO_DIR . '/inc/admin.php';
	require_once IFO_DIR . '/inc/admin-features.php';
}

add_action(
	'after_setup_theme',
	static function () {
		load_child_theme_textdomain( 'ifo', IFO_DIR . '/languages' );
	}
);

/**
 * Theme stylesheet and colour scheme, on the front end and inside the
 * editor canvas (enqueue_block_assets runs in both).
 */
add_action(
	'enqueue_block_assets',
	static function () {
		$file = ! is_admin() && ifo_opt( 'perf_min_css' ) && is_readable( IFO_DIR . '/css/ifo.min.css' ) ? 'ifo.min.css' : 'ifo.css';
		wp_enqueue_style( 'ifo', IFO_URI . '/css/' . $file, array(), IFO_VERSION );
		wp_add_inline_style( 'ifo', ifo_colour_css() . ifo_asset_css() );
	}
);

/**
 * Asset URLs as custom properties, so the stylesheet needs no hard-coded paths.
 *
 * @return string
 */
function ifo_asset_css() {
	$img = IFO_URI . '/assets/img/';
	return sprintf(
		'body,.editor-styles-wrapper{--ifo-img-lights:url("%1$sheader-lights.webp");--ifo-img-lights-core:url("%1$sheader-lights-core.webp");--ifo-img-girih:url("%1$sgirih-lines.png");--ifo-img-stars:url("%1$sgirih-stars.png");--ifo-img-chain:url("%1$schain.png")}',
		esc_url( $img )
	);
}

// Shared reading-tool stylesheet must exist even when the typography plugin is active.
add_action( 'init', static function () {
	wp_register_style( 'ifo-content', IFO_URI . '/css/content.css', array( 'ifo' ), IFO_VERSION );
} );

// Front-end script for the click-to-load YouTube player.
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_register_script( 'ifo-video', IFO_URI . '/js/ifo-video.js', array(), IFO_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);
add_filter(
	'render_block_ifo/video',
	static function ( $html ) {
		if ( false !== strpos( $html, 'data-ifo-youtube' ) && ! is_admin() ) {
			wp_enqueue_script( 'ifo-video' );
		}
		return $html;
	}
);

// Editor-only styles for the server-rendered block previews (loads inside the canvas iframe).
add_action(
	'enqueue_block_assets',
	static function () {
		if ( is_admin() ) {
			wp_enqueue_style( 'ifo-editor', IFO_URI . '/css/editor.css', array( 'ifo' ), IFO_VERSION );
		}
	}
);

// Use the emblem as the favicon until a Site Icon is set in Settings → General.
add_filter(
	'get_site_icon_url',
	// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- filter signature.
	static function ( $url, $size ) {
		if ( $url ) {
			return $url;
		}
		return IFO_URI . '/assets/img/site-icon.png';
	},
	10,
	2
);
