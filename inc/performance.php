<?php
/**
 * Responsive assets and resource discovery. Never resize images on a public request.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Built-in image variants, keyed by trusted theme filenames.
 *
 * @return array
 */
function ifo_responsive_sizes() {
	return array(
		'portrait.webp'        => array( 480, 768, 1024 ),
		'portrait-cutout.webp' => array( 240, 360 ),
		'logo.webp'            => array( 128, 256, 384 ),
	);
}

add_action(
	'after_setup_theme',
	static function () {
		foreach ( array( 160, 320, 480 ) as $width ) {
			add_image_size( 'ifo-cover-' . $width, $width, 0, false );
		}
	}
);

/**
 * Build small WebP files in uploads, keeping the theme originals intact.
 * Safe to run again via WP-CLI after fixing an image-library or storage error.
 *
 * @return array Variant widths keyed by filename.
 */
function ifo_generate_responsive_assets() {
	$uploads = wp_upload_dir( null, false );
	$variants = array();
	if ( ! empty( $uploads['error'] ) ) {
		return $variants;
	}
	$dir = trailingslashit( $uploads['basedir'] ) . 'ifo-responsive-' . IFO_VERSION;
	if ( ! wp_mkdir_p( $dir ) ) {
		return $variants;
	}
	foreach ( ifo_responsive_sizes() as $name => $widths ) {
		foreach ( $widths as $width ) {
			$dest = trailingslashit( $dir ) . pathinfo( $name, PATHINFO_FILENAME ) . '-' . $width . '.webp';
			// Do not expose incomplete files or accept a failed resize.
			if ( is_readable( $dest ) ) {
				$info = wp_getimagesize( $dest );
				if ( $info && $width === $info[0] && 'image/webp' === $info['mime'] ) {
					$variants[ $name ][] = $width;
					continue;
				}
			}
			$editor = wp_get_image_editor( IFO_DIR . '/assets/img/' . $name );
			if ( is_wp_error( $editor ) || is_wp_error( $editor->resize( $width, null, false ) ) ) {
				continue;
			}
			$editor->set_quality( 82 );
			$saved = $editor->save( $dest, 'image/webp' );
			if ( ! is_wp_error( $saved ) && $width === (int) $saved['width'] && 'image/webp' === $saved['mime-type'] ) {
				$variants[ $name ][] = $width;
			}
		}
	}
	update_option( 'ifo_responsive_assets', array( 'version' => IFO_VERSION, 'variants' => $variants ), false );
	return $variants;
}

// Generate once on an authenticated administrative request after activation or update.
add_action(
	'admin_init',
	static function () {
		if ( ! current_user_can( 'edit_theme_options' ) || wp_doing_ajax() || ! ifo_opt( 'perf_responsive' ) ) {
			return;
		}
		if ( IFO_VERSION === get_option( 'ifo_responsive_attempt' ) ) {
			return;
		}
		update_option( 'ifo_responsive_attempt', IFO_VERSION, false );
		ifo_generate_responsive_assets();
	}
);

/**
 * Produce a source set only from the successfully generated files.
 *
 * @param string $name Known bundled image filename.
 * @param int    $width Original image width.
 * @return string
 */
function ifo_bundled_srcset( $name, $width ) {
	$sizes = ifo_responsive_sizes();
	$map = get_option( 'ifo_responsive_assets', array() );
	if ( ! ifo_opt( 'perf_responsive' ) || ! isset( $sizes[ $name ], $map['version'], $map['variants'][ $name ] ) || IFO_VERSION !== $map['version'] ) {
		return '';
	}
	$uploads = wp_upload_dir( null, false );
	if ( ! empty( $uploads['error'] ) ) {
		return '';
	}
	$base = trailingslashit( $uploads['baseurl'] ) . 'ifo-responsive-' . IFO_VERSION . '/';
	$dir = trailingslashit( $uploads['basedir'] ) . 'ifo-responsive-' . IFO_VERSION . '/';
	$srcset = array();
	foreach ( array_intersect( $sizes[ $name ], (array) $map['variants'][ $name ] ) as $size ) {
		$file = pathinfo( $name, PATHINFO_FILENAME ) . '-' . $size . '.webp';
		if ( $size < $width && is_readable( $dir . $file ) ) {
			$srcset[] = esc_url_raw( $base . $file ) . ' ' . $size . 'w';
		}
	}
	if ( ! $srcset ) {
		return '';
	}
	$srcset[] = esc_url_raw( add_query_arg( 'ver', IFO_VERSION, IFO_URI . '/assets/img/' . $name ) ) . ' ' . $width . 'w';
	return implode( ', ', $srcset );
}

/**
 * Render a trusted bundled image with intrinsic dimensions.
 *
 * @param string $name Image filename.
 * @param int    $width Original width.
 * @param int    $height Original height.
 * @param string $sizes Responsive slot sizes.
 * @param array  $attrs Additional trusted attributes.
 * @return string
 */
function ifo_bundled_image( $name, $width, $height, $sizes, $attrs ) {
	$attrs = array_merge(
		array( 'src' => add_query_arg( 'ver', IFO_VERSION, IFO_URI . '/assets/img/' . $name ), 'width' => $width, 'height' => $height ),
		$attrs
	);
	$srcset = ifo_bundled_srcset( $name, $width );
	if ( $srcset ) {
		$attrs['srcset'] = $srcset;
		$attrs['sizes'] = $sizes;
	}
	$html = '<img';
	foreach ( $attrs as $key => $value ) {
		$html .= ' ' . esc_attr( $key ) . '="' . esc_attr( $value ) . '"';
	}
	return $html . ' />';
}

/**
 * Render the configured portrait, using core attachment sizes for uploads.
 *
 * @param array $options Theme options.
 * @param bool  $cutout Whether the bundled cutout is selected.
 * @return string
 */
function ifo_responsive_portrait( $options, $cutout ) {
	$sizes = $cutout ? '(max-width: 1100px) min(78vw, 420px), min(63.5vw, 920px)' : '(max-width: 1100px) min(100vw, 640px), min(63.5vw, 920px)';
	$attrs = array( 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async' );
	if ( ! empty( $options['portrait_id'] ) ) {
		$custom = wp_get_attachment_image( (int) $options['portrait_id'], 'full', false, array_merge( $attrs, array( 'sizes' => $sizes ) ) );
		if ( $custom ) {
			return $custom;
		}
	}
	return $cutout ? ifo_bundled_image( 'portrait-cutout.webp', 443, 538, $sizes, $attrs ) : ifo_bundled_image( 'portrait.webp', 1600, 1098, $sizes, $attrs );
}

/**
 * Render the header or footer logo, including custom Media Library logos.
 *
 * @param bool $footer Whether this is the footer image.
 * @return string
 */
function ifo_responsive_logo( $footer ) {
	$sizes = $footer ? '(max-width: 1000px) 110px, min(11vw, 160px)' : 'clamp(96px, 16.5vw, 236px)';
	$attrs = array( 'alt' => get_bloginfo( 'name' ), 'loading' => $footer ? 'lazy' : 'eager', 'decoding' => 'async' );
	if ( ! $footer ) {
		$attrs['class'] = 'ifo-brand__logo';
	}
	$id = (int) ifo_opt( 'logo_id' );
	if ( $id ) {
		$custom = wp_get_attachment_image( $id, 'medium', false, array_merge( $attrs, array( 'sizes' => $sizes ) ) );
		if ( $custom ) {
			return $custom;
		}
	}
	return ifo_bundled_image( 'logo.webp', 480, 480, $sizes, $attrs );
}

/**
 * Responsive catalogue covers, with a fallback for existing attachments.
 *
 * @param WP_Post $book Book post.
 * @return string
 */
function ifo_cover_thumbnail( $book ) {
	$attrs = array( 'loading' => 'lazy', 'alt' => '', 'decoding' => 'async' );
	$size = 'medium';
	if ( ifo_opt( 'perf_responsive' ) ) {
		$id = get_post_thumbnail_id( $book );
		if ( $id && image_get_intermediate_size( $id, 'ifo-cover-320' ) ) {
			$size = 'ifo-cover-320';
		}
		$attrs['sizes'] = '(max-width: 599px) 42vw, (max-width: 1100px) 28vw, (max-width: 1280px) 14vw, 180px';
	}
	return get_the_post_thumbnail( $book, $size, $attrs );
}

// Preload only the primary Latin font on the homepage; other fonts load on demand.
add_filter(
	'wp_preload_resources',
	static function ( $resources ) {
		if ( is_front_page() && ifo_opt( 'perf_preload_font' ) ) {
			$resources[] = array(
				'href'        => IFO_URI . '/assets/fonts/montserrat-latin-wght-normal.woff2',
				'as'          => 'font',
				'type'        => 'font/woff2',
				'crossorigin' => 'anonymous',
			);
		}
		return $resources;
	}
);
