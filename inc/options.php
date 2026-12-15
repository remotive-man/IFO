<?php
/**
 * Theme options: defaults, colour presets, getter and sanitiser.
 *
 * Everything is stored in one option row, `ifo_options`.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Colour roles, mapped to the theme.json palette slugs they drive.
 *
 * @return array<string,array{slug:string,label:string}>
 */
function ifo_colour_roles() {
	return array(
		'cream'       => array( 'slug' => 'base', 'label' => __( 'Cream (page background)', 'ifo' ) ),
		'ink'         => array( 'slug' => 'contrast', 'label' => __( 'Ink (body text)', 'ifo' ) ),
		'gold'        => array( 'slug' => 'accent-1', 'label' => __( 'Gold', 'ifo' ) ),
		'bronze'      => array( 'slug' => 'accent-2', 'label' => __( 'Bronze (dark gold)', 'ifo' ) ),
		'gold_light'  => array( 'slug' => 'ifo-gold-light', 'label' => __( 'Pale gold', 'ifo' ) ),
		'midnight'    => array( 'slug' => 'accent-3', 'label' => __( 'Midnight (header, bands)', 'ifo' ) ),
		'navy'        => array( 'slug' => 'accent-5', 'label' => __( 'Navy (footer, headings)', 'ifo' ) ),
		'royal'       => array( 'slug' => 'accent-4', 'label' => __( 'Royal navy (buttons, links)', 'ifo' ) ),
		'glow'        => array( 'slug' => 'ifo-glow', 'label' => __( 'Glow (menu bar, pattern stars)', 'ifo' ) ),
		'lights'      => array( 'slug' => 'ifo-lights', 'label' => __( 'Header light streaks', 'ifo' ) ),
		'line'        => array( 'slug' => 'accent-6', 'label' => __( 'Pattern line', 'ifo' ) ),
	);
}

/**
 * Built-in colour schemes. "classic" matches the 2024 design file.
 *
 * @return array<string,array{label:string,colours:array<string,string>}>
 */
function ifo_colour_presets() {
	return array(
		'classic'  => array(
			'label'   => __( 'Classic navy and gold', 'ifo' ),
			'colours' => array(
				'cream' => '#fdf5e0', 'ink' => '#1c2142', 'gold' => '#c5974b', 'bronze' => '#9e6d2f', 'gold_light' => '#e3c48a',
				'midnight' => '#0c112e', 'navy' => '#151d46', 'royal' => '#252f61', 'glow' => '#2c588b', 'lights' => '#45b4ff', 'line' => '#e4e2e8',
			),
		),
		'emerald'  => array(
			'label'   => __( 'Emerald and gold', 'ifo' ),
			'colours' => array(
				'cream' => '#fbf6e6', 'ink' => '#14261f', 'gold' => '#c39a4e', 'bronze' => '#94692c', 'gold_light' => '#e6cb8f',
				'midnight' => '#06201a', 'navy' => '#0d3328', 'royal' => '#165440', 'glow' => '#2f8a68', 'lights' => '#5fe0b0', 'line' => '#e3e8e2',
			),
		),
		'maroon'   => array(
			'label'   => __( 'Maroon and gold', 'ifo' ),
			'colours' => array(
				'cream' => '#fcf4e8', 'ink' => '#2a1517', 'gold' => '#c49a52', 'bronze' => '#946629', 'gold_light' => '#e5c893',
				'midnight' => '#230a0e', 'navy' => '#3a1218', 'royal' => '#5c1d27', 'glow' => '#9a3a47', 'lights' => '#ff9a7a', 'line' => '#ebe2e1',
			),
		),
		'graphite' => array(
			'label'   => __( 'Graphite and brass', 'ifo' ),
			'colours' => array(
				'cream' => '#f6f4ef', 'ink' => '#1d1f23', 'gold' => '#b8954f', 'bronze' => '#8a6a2e', 'gold_light' => '#dcc38e',
				'midnight' => '#121417', 'navy' => '#202329', 'royal' => '#33373f', 'glow' => '#5b6b80', 'lights' => '#c9d6ea', 'line' => '#e2e3e6',
			),
		),
	);
}

/**
 * Default option values.
 *
 * @return array<string,mixed>
 */
function ifo_option_defaults() {
	// Six cards across the site's sections: books, articles, reviews, in the press and
	// obituary. Each card names what it is from the content it points to.
	// Links to items not on the site yet are shown without a link.
	$items = array(
		array( 'title' => __( 'Al Tawhid: Its Implications for Thought and Life', 'ifo' ), 'url' => '/books/al-tawhid/' ),
		array( 'title' => __( 'Christian Ethics', 'ifo' ), 'url' => '/books/christian-ethics/' ),
		array( 'title' => __( 'Islam and Human Rights', 'ifo' ), 'url' => '/articles/islam-and-human-rights/' ),
		array( 'title' => __( 'Review of “Islam and the Problem of Israel”', 'ifo' ), 'url' => '/reviews/review-of-islam-and-the-problem-of-israel/' ),
		array( 'title' => __( 'Prof. John Voll delivers annual Isma’il Faruqi lecture', 'ifo' ), 'url' => '/in-the-press/prof-john-voll-delivers-annual-ismail-faruqi-lecture/' ),
		array( 'title' => __( 'Paying tribute to the Faruqis', 'ifo' ), 'url' => '/obituary/paying-tribute-to-the-faruqis/' ),
	);

	$defaults = array(
		// General.
		'header_quote'       => '…for truth wants to be known. It exerts pressure on the knower to share his vision of it with his peers.',
		'header_quote_cite'  => 'Isma’il R. al Faruqi',
		'logo_id'            => 0,
		'show_pennant'       => 1,
		// Hero.
		'hero_arabic'        => 'إسماعيل راجي الفاروقي',
		'hero_name'          => 'Isma’il Raji’ al Faruqi',
		'hero_text'          => __( 'Isma’il Raji al Faruqi (January 1, 1921 – May 27, 1986) was a prominent Palestinian-American philosopher, author, and educator who made significant contributions to Islamic and interfaith studies. He authored over 100 articles and 25 books, including the influential “Christian Ethics: A Historical and Systematic Analysis of Its Dominant Ideas,” and established the International Institute of Islamic Thought. al Faruqi’s impact on academic discourse and interfaith dialogue was considerable, both during his lifetime and beyond.', 'ifo' ),
		'hero_button_label'  => __( 'Read al Faruqi’s Biography', 'ifo' ),
		'hero_button_url'    => '/biography/',
		'portrait_id'        => 0,
		'hero_arabic_image'  => 1,
		'hero_portrait'      => 'smoke',
		// Works grid.
		'features_heading'   => __( 'al Faruqi’s Works & Tribute', 'ifo' ),
		'features_auto'      => 1,
		'features_numbered'  => 1,
		'features'           => $items,
		// Video.
		'video_heading'      => __( 'Every Muslim is a Scientist', 'ifo' ),
		'video_url'          => 'https://www.youtube.com/watch?v=cdRPVHUhdJM',
		'video_title'        => 'Every Muslim is a Scientist | Isma’il al Faruqi',
		'video_text'         => __( 'This clip is from the documentary “The Book of Signs (Science in the Quran),” based on the work of Dr. Maurice Bucaille and features the insights of almarhum Dr. Isma’il al Faruqi. Dr. al Faruqi emphasized Islam’s harmony with science, suggesting that being a Muslim entails being a scientist. Understanding nature fulfils the terms of the Khilafah, allowing Muslims to uncover God’s Laws and glorify Him. This contrasts with the Greeks, who saw nature as hostile. al Faruqi encouraged scientific inquiry to understand and appreciate God’s creation, highlighting Islam’s connection to science.', 'ifo' ),
		// Search band.
		'search_heading'     => __( 'Search Ismail Faruqi Online', 'ifo' ),
		'search_text'        => __( 'Explore Dr. Isma’il al Faruqi’s intellectual contributions and discover the depth of his scholarly legacy.', 'ifo' ),
		'search_placeholder' => __( 'Keyword Search', 'ifo' ),
		// Footer.
		'footer_about_title' => __( 'About Ismail Faruqi Online', 'ifo' ),
		'footer_about'       => __( 'Ismail Faruqi Online is a dedicated platform celebrating the life, works, and intellectual contributions of the esteemed scholar, Dr. Ismail al Faruqi. Our mission is to preserve his legacy and promote his teachings on Islam, interfaith dialogue, and Islamic thought. We aim to provide a comprehensive resource for scholars, students, and admirers of Dr. Faruqi, offering a wealth of information, articles, and insights into his profound impact on Islamic studies and interfaith understanding.', 'ifo' ),
		'footer_email'       => '',
		'footer_phone'       => '',
		'footer_contact'     => '',
		'contact_email'      => '',
		'contact_success'    => __( 'Thank you. Your message has been sent, and we aim to reply within 2–3 business days.', 'ifo' ),
		'footer_copyright'   => '© {year} Ismail Faruqi Online · <a href="/legal-notice/">Legal Notice</a> · <a href="/privacy-policy/">Privacy Policy</a>',
		// Colours.
		'colour_preset'      => 'classic',
		'colours'            => ifo_colour_presets()['classic']['colours'],
		// Performance.
		'perf_responsive'       => 1,
		'perf_min_css'          => 1,
		'perf_preload_font'     => 1,
		// Security.
		'disable_app_passwords' => 1,
		'disable_xmlrpc'        => 1,
		'hide_generator'        => 1,
		'disable_file_edit'     => 1,
		'block_user_enum'       => 1,
		'custom_login'          => 1,
		// Legacy content.
		'legacy_shortcodes'     => 1,
		'legacy_video_meta'     => 1,
		'redirect_news'         => 1,
		'strip_category_base'   => 1,
		// Structured data.
		'schema_markup'         => 1,
		// Content seed.
		'seed_on_activate'      => 1,
		'book_files_auto'       => 1,
	);

	/**
	 * Filter the default theme options.
	 *
	 * @param array $defaults Default values.
	 */
	return apply_filters( 'ifo_option_defaults', $defaults );
}

/**
 * All saved options merged over defaults (cached per request).
 *
 * @return array<string,mixed>
 */
function ifo_options() {
	static $cache = null;
	static $previous = null;
	static $blog_id = null;
	$saved = get_option( 'ifo_options', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$blog  = get_current_blog_id();
	if ( null === $cache || $saved !== $previous || $blog !== $blog_id ) {
		$defaults = ifo_option_defaults();
		$cache    = wp_parse_args( $saved, $defaults );
		// Migrate only the former built-in copy; do not rewrite custom text or links.
		foreach ( array( 'header_quote_cite', 'hero_name', 'hero_text', 'features_heading', 'video_title', 'video_text', 'search_text', 'footer_about' ) as $key ) {
			if ( is_string( $cache[ $key ] ) && str_replace( 'Al Faruqi', 'al Faruqi', $cache[ $key ] ) === $defaults[ $key ] ) {
				$cache[ $key ] = $defaults[ $key ];
			}
		}
		if ( 'Read More' === $cache['hero_button_label'] && '/biography/' === $cache['hero_button_url'] ) {
			$cache['hero_button_label'] = $defaults['hero_button_label'];
		}
		if ( ! is_string( $cache['video_url'] ) || '' === trim( $cache['video_url'] ) ) {
			$cache['video_url'] = $defaults['video_url'];
		}
		$cache['colours'] = wp_parse_args( (array) $cache['colours'], $defaults['colours'] );
		$previous = $saved;
		$blog_id  = $blog;
	}
	return $cache;
}

/**
 * On/off switch read straight from the database, safe to call before `init`
 * (it never touches translated defaults). Used by the security and legacy
 * modules, which hook in while the theme loads.
 *
 * @param string $key Switch key.
 * @return bool
 */
function ifo_flag( $key ) {
	$on_by_default = array(
		'disable_app_passwords' => 1,
		'disable_xmlrpc'        => 1,
		'hide_generator'        => 1,
		'disable_file_edit'     => 1,
		'block_user_enum'       => 1,
		'custom_login'          => 1,
		'legacy_shortcodes'     => 1,
		'legacy_video_meta'     => 1,
		'redirect_news'         => 1,
		'strip_category_base'   => 1,
		// Structured data.
		'schema_markup'         => 1,
		'seed_on_activate'      => 1,
		'book_files_auto'       => 1,
	);
	$saved = get_option( 'ifo_options', array() );
	if ( is_array( $saved ) && array_key_exists( $key, $saved ) ) {
		return (bool) $saved[ $key ];
	}
	return ! empty( $on_by_default[ $key ] );
}

/**
 * One option value.
 *
 * @param string $key     Option key.
 * @param mixed  $default Fallback when the key is unknown.
 * @return mixed
 */
function ifo_opt( $key, $default = null ) {
	$o = ifo_options();
	return array_key_exists( $key, $o ) ? $o[ $key ] : $default;
}

/**
 * Normalise a link field: allow site-relative paths, anchors and full URLs.
 *
 * @param string $url Raw value.
 * @return string
 */
function ifo_sanitize_link( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( '/' === $url[0] || '#' === $url[0] ) {
		return esc_url_raw( $url, array( 'http', 'https' ) ) ? sanitize_text_field( $url ) : '';
	}
	return esc_url_raw( $url, array( 'http', 'https', 'mailto' ) );
}

/**
 * Resolve a stored link for output (relative paths become absolute).
 *
 * @param string $url Stored value.
 * @return string
 */
function ifo_link( $url ) {
	$url = (string) $url;
	if ( '' !== $url && '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
		return home_url( $url );
	}
	return $url;
}

/**
 * Sanitise the whole options array on save.
 *
 * @param mixed $input Posted values.
 * @return array<string,mixed>
 */
function ifo_sanitize_options( $input ) {
	$d   = ifo_option_defaults();
	// The Settings API already unslashes POST data before sanitizing an option.
	$in  = is_array( $input ) ? $input : array();
	if ( empty( $in['_ifo_features_form'] ) ) {
		$in = wp_parse_args( $in, $d );
	}
	$out = array();

	$text = array( 'header_quote_cite', 'hero_arabic', 'hero_name', 'hero_button_label', 'features_heading', 'video_heading', 'video_title', 'search_heading', 'search_placeholder', 'footer_about_title', 'footer_contact', 'footer_phone' );
	foreach ( $text as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : $d[ $k ];
	}

	$area = array( 'header_quote', 'hero_text', 'search_text', 'footer_about', 'contact_success' );
	foreach ( $area as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : $d[ $k ];
	}

	$allowed = array(
		'a'      => array( 'href' => true, 'title' => true, 'target' => true, 'rel' => true ),
		'strong' => array(), 'em' => array(), 'b' => array(), 'i' => array(), 'br' => array(), 'p' => array(),
		'span'   => array( 'lang' => true, 'dir' => true, 'class' => true ),
	);
	$out['video_text']       = isset( $in['video_text'] ) ? wp_kses( is_string( $in['video_text'] ) ? $in['video_text'] : '', $allowed ) : $d['video_text'];
	$out['footer_copyright'] = isset( $in['footer_copyright'] ) ? wp_kses( is_string( $in['footer_copyright'] ) ? $in['footer_copyright'] : '', $allowed ) : $d['footer_copyright'];

	$out['hero_button_url'] = isset( $in['hero_button_url'] ) ? ifo_sanitize_link( is_string( $in['hero_button_url'] ) ? $in['hero_button_url'] : '' ) : $d['hero_button_url'];
	$out['video_url']       = isset( $in['video_url'] ) ? esc_url_raw( trim( is_string( $in['video_url'] ) ? $in['video_url'] : '' ), array( 'http', 'https' ) ) : '';
	$out['footer_email']    = isset( $in['footer_email'] ) ? sanitize_email( $in['footer_email'] ) : '';
	$out['contact_email']   = isset( $in['contact_email'] ) ? sanitize_email( $in['contact_email'] ) : '';

	foreach ( array( 'logo_id', 'portrait_id' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? absint( $in[ $k ] ) : 0;
	}

	$checks = array( 'show_pennant', 'features_auto', 'features_numbered', 'disable_app_passwords', 'disable_xmlrpc', 'hide_generator', 'disable_file_edit', 'block_user_enum', 'custom_login', 'legacy_shortcodes', 'legacy_video_meta', 'redirect_news', 'strip_category_base', 'seed_on_activate', 'book_files_auto', 'schema_markup', 'hero_arabic_image', 'perf_responsive', 'perf_min_css', 'perf_preload_font' );
	foreach ( $checks as $k ) {
		$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
	}

	$out['hero_portrait'] = isset( $in['hero_portrait'] ) && 'cutout' === $in['hero_portrait'] ? 'cutout' : 'smoke';

	$out['features'] = array();
	$rows            = isset( $in['features'] ) && is_array( $in['features'] ) ? $in['features'] : array();
	for ( $i = 0; $i < 6; $i++ ) {
		$row               = isset( $rows[ $i ] ) && is_array( $rows[ $i ] ) ? $rows[ $i ] : array();
		$out['features'][] = array(
			'title' => isset( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '',
			'url'   => isset( $row['url'] ) ? ifo_sanitize_link( is_string( $row['url'] ) ? $row['url'] : '' ) : '',
		);
	}

	$presets              = ifo_colour_presets();
	$preset               = isset( $in['colour_preset'] ) ? sanitize_key( $in['colour_preset'] ) : 'classic';
	$out['colour_preset'] = ( isset( $presets[ $preset ] ) || 'custom' === $preset ) ? $preset : 'classic';
	$out['colours']       = array();
	$base                 = isset( $presets[ $out['colour_preset'] ] ) ? $presets[ $out['colour_preset'] ]['colours'] : $d['colours'];
	foreach ( ifo_colour_roles() as $role => $meta ) {
		$hex                     = isset( $in['colours'][ $role ] ) ? sanitize_hex_color( is_string( $in['colours'][ $role ] ) ? $in['colours'][ $role ] : '' ) : '';
		$out['colours'][ $role ] = $hex ? $hex : $base[ $role ];
	}

	return array_merge( $out, ifo_feature_sanitize( $in ) );
}
