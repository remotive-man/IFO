<?php
/**
 * Regression checks executed by WP-CLI against a disposable WordPress site.
 * Never run against production.
 *
 * @package IFO
 */
defined( 'WP_CLI' ) && WP_CLI || exit;

function ifo_test( $condition, $message ) {
	if ( ! $condition ) {
		WP_CLI::error( $message );
	}
	WP_CLI::log( 'PASS: ' . $message );
}

ifo_test( function_exists( 'ifo_plugin_still_active' ), 'Feature helper loads before citations' );
ifo_test( 3 === (int) ifo_opt( 'ty_dc_lines' ), 'Default typography settings are available' );
ifo_test( shortcode_exists( 'cite' ), 'Native citation shortcode is registered' );
$original = get_option( 'ifo_options' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'ty_dc_lines' => 4 ) ) );
ifo_test( 4 === (int) ifo_opt( 'ty_dc_lines' ), 'Options cache refreshes on update' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'ty_dc_lines' => 0, 'fn_tooltips' => 0 ) ) );
$notes = ifo_footnotes_process( '<p title="((attribute))">Text ((Note <em>one</em>)) ((ref:1))</p><pre>((code))</pre>', 123 );
ifo_test( false !== strpos( $notes, 'title="((attribute))"' ), 'Footnotes do not modify attributes' );
ifo_test( false !== strpos( $notes, '<pre>((code))</pre>' ), 'Footnotes leave code untouched' );
ifo_test( false !== strpos( $notes, 'fnref-123-1-2' ), 'Repeated footnotes link to the original note' );
ifo_test( false === strpos( $notes, 'data-note=' ), 'Disabled tooltips are not rendered' );
$malformed = ifo_footnotes_process( '<p>((note)) <!--ifo-keep-999--></p>', 124 );
ifo_test( false !== strpos( $malformed, '<!--ifo-keep-999-->' ), 'Unknown placeholders are not dereferenced' );
$token = ifo_contact_token( time() - 5 );
ifo_test( ifo_contact_token_age( $token ) >= 5, 'Valid signed contact token' );
ifo_test( -1 === ifo_contact_token_age( $token . 'x' ), 'Tampered contact token rejected' );
$root = wp_insert_post( array( 'post_type' => 'ifo_book', 'post_status' => 'publish', 'post_title' => 'Test Book', 'post_name' => 'ci-book' ), true );
ifo_test( ! is_wp_error( $root ) && $root > 0, 'Book type is available' );
$chapter = wp_insert_post( array( 'post_type' => 'ifo_book', 'post_status' => 'draft', 'post_parent' => $root, 'post_title' => 'Test Chapter', 'post_name' => 'test-chapter', 'post_content' => 'Original text' ), true );
ifo_test( ! is_wp_error( $chapter ) && $chapter > 0, 'Chapter can be created' );
update_post_meta( $chapter, '_ifo_imported_content_hash', hash( 'sha256', 'Original text' ) );
ifo_test( ! ifo_bf_edited( $chapter, 'ci-book', 'test-chapter' ), 'Unchanged imported text is recognized' );
wp_update_post( array( 'ID' => $chapter, 'post_content' => 'Manually edited text' ) );
ifo_test( ifo_bf_edited( $chapter, 'ci-book', 'test-chapter' ), 'Content hash detects manual edits' );
update_post_meta( $chapter, '_ifo_unlisted', 1 );
ifo_test( $chapter === ifo_seed_find( 'ifo_book', 'test-chapter', $root ), 'Internal imports can find unlisted chapters' );
wp_delete_post( $chapter, true );
wp_delete_post( $root, true );
ifo_test( 1 === (int) ifo_opt( 'perf_responsive' ), 'Responsive images enabled by default' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'hero_button_label' => 'Read More', 'hero_button_url' => '/biography/' ) ) );
ifo_test( 'Read al Faruqi’s Biography' === ifo_opt( 'hero_button_label' ), 'Legacy biography label is descriptive' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'hero_button_label' => 'Read More', 'hero_button_url' => '/custom/' ) ) );
ifo_test( 'Read More' === ifo_opt( 'hero_button_label' ), 'Custom CTA destination is respected' );
$portrait = ifo_responsive_portrait( array( 'portrait_id' => 0 ), false );
ifo_test( false !== strpos( $portrait, 'fetchpriority="high"' ) && false !== strpos( $portrait, 'loading="eager"' ), 'Portrait is prioritised' );
ifo_test( false !== strpos( $portrait, 'width="1600"' ), 'Portrait retains intrinsic dimensions' );
ifo_test( false !== strpos( ifo_responsive_logo( true ), 'loading="lazy"' ), 'Footer logo is lazy loaded' );
ifo_test( in_array( 'ifo-cover-320', get_intermediate_image_sizes(), true ), 'Responsive book cover size is registered' );
update_option( 'ifo_options', $original );
WP_CLI::success( 'IFO regression checks passed.' );
