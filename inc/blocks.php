<?php
/**
 * Dynamic blocks. Each section of the design is a server-rendered block that
 * reads its content from IFO Options, so the Site Editor can move, remove or
 * reuse sections while the wording is edited in one place.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block definitions.
 *
 * @return array<string,array{title:string,icon:string,render:callable,section:bool}>
 */
function ifo_block_list() {
	return array(
		'brand'        => array( 'title' => __( 'IFO Pennant Logo', 'ifo' ), 'icon' => 'shield', 'render' => 'ifo_render_brand', 'section' => false ),
		'header-quote' => array( 'title' => __( 'IFO Header Quote', 'ifo' ), 'icon' => 'format-quote', 'render' => 'ifo_render_header_quote', 'section' => false ),
		'hero'         => array( 'title' => __( 'IFO Hero', 'ifo' ), 'icon' => 'id-alt', 'render' => 'ifo_render_hero', 'section' => true ),
		'features'     => array( 'title' => __( 'IFO Works Grid', 'ifo' ), 'icon' => 'book', 'render' => 'ifo_render_features', 'section' => true ),
		'video'        => array( 'title' => __( 'IFO Video Feature', 'ifo' ), 'icon' => 'video-alt3', 'render' => 'ifo_render_video', 'section' => true ),
		'search-band'  => array( 'title' => __( 'IFO Search Band', 'ifo' ), 'icon' => 'search', 'render' => 'ifo_render_search_band', 'section' => true ),
		'contact'      => array( 'title' => __( 'IFO Footer Contact', 'ifo' ), 'icon' => 'email', 'render' => 'ifo_render_contact', 'section' => false ),
		'logo'         => array( 'title' => __( 'IFO Round Logo', 'ifo' ), 'icon' => 'marker', 'render' => 'ifo_render_logo', 'section' => false ),
		'copyright'    => array( 'title' => __( 'IFO Copyright', 'ifo' ), 'icon' => 'editor-code', 'render' => 'ifo_render_copyright', 'section' => false ),
	);
}

add_filter(
	'block_categories_all',
	static function ( $cats ) {
		array_unshift( $cats, array( 'slug' => 'ifo', 'title' => __( 'Ismail Faruqi Online', 'ifo' ), 'icon' => null ) );
		return $cats;
	}
);

add_action(
	'init',
	static function () {
		wp_register_script(
			'ifo-editor-blocks',
			IFO_URI . '/js/editor-blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			IFO_VERSION,
			true
		);

		$client = array();
		foreach ( ifo_block_list() as $slug => $def ) {
			$attributes = array(
				'className' => array( 'type' => 'string' ),
			);
			$supports   = array( 'html' => false, 'customClassName' => true );
			if ( $def['section'] ) {
				$attributes['align'] = array( 'type' => 'string', 'default' => 'full' );
				$supports['align']   = array( 'wide', 'full' );
			}
			register_block_type(
				'ifo/' . $slug,
				array(
					'api_version'           => 3,
					'title'                 => $def['title'],
					'category'              => 'ifo',
					'icon'                  => $def['icon'],
					'attributes'            => $attributes,
					'supports'              => $supports,
					'editor_script_handles' => array( 'ifo-editor-blocks' ),
					'render_callback'       => $def['render'],
				)
			);
			$client[] = array( 'name' => 'ifo/' . $slug, 'title' => $def['title'], 'icon' => $def['icon'] );
		}

		wp_add_inline_script(
			'ifo-editor-blocks',
			'window.ifoBlocks = ' . wp_json_encode(
				array(
					'blocks'     => apply_filters( 'ifo_editor_blocks', $client ),
					'optionsUrl' => admin_url( 'themes.php?page=ifo-options' ),
				)
			) . ';',
			'before'
		);
	}
);

/* --------------------------------------------------------------------------
 * Helpers
 * ----------------------------------------------------------------------- */

/**
 * Logo URL: the uploaded one, or the bundled emblem.
 *
 * @return string
 */
function ifo_logo_url() {
	$id = (int) ifo_opt( 'logo_id' );
	if ( $id ) {
		$url = wp_get_attachment_image_url( $id, 'medium_large' );
		if ( $url ) {
			return $url;
		}
	}
	return IFO_URI . '/assets/img/logo.webp';
}

/**
 * Inline SVG icon.
 *
 * @param string $name Icon name.
 * @return string
 */
function ifo_icon( $name ) {
	$paths = array(
		'play'   => '<path d="M8 5.5v13l11-6.5z" fill="currentColor"/>',
		'search' => '<circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		'home'   => '<path d="M4 11 12 4l8 7v8.5a.5.5 0 0 1-.5.5H15v-6H9v6H4.5a.5.5 0 0 1-.5-.5z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
		'mail'   => '<rect x="3.5" y="6" width="17" height="12" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="m4 7 8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.6"/>',
		'phone'  => '<path d="M7.5 4h2.6l1.4 4-2 1.3a10 10 0 0 0 5.2 5.2l1.3-2 4 1.4v2.6A1.5 1.5 0 0 1 18.5 18 14.5 14.5 0 0 1 6 5.5 1.5 1.5 0 0 1 7.5 4z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
		'user'   => '<circle cx="12" cy="8.5" r="3.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M5 19.5a7 7 0 0 1 14 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="ifo-icon ifo-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Pull the video ID out of any common YouTube URL form.
 *
 * @param string $url URL.
 * @return string Empty when not YouTube.
 */
function ifo_youtube_id( $url ) {
	if ( preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~', (string) $url, $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * Whether a site-relative link points at something that exists. Full URLs,
 * anchors and empty values are trusted as they are.
 *
 * @param string $url Stored link.
 * @return bool
 */
function ifo_link_exists( $url ) {
	$url = (string) $url;
	if ( '' === $url || '/' !== $url[0] || ( isset( $url[1] ) && '/' === $url[1] ) ) {
		return '' !== $url;
	}
	$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	if ( '' === $path ) {
		return true;
	}
	if ( url_to_postid( home_url( '/' . $path . '/' ) ) ) {
		return true;
	}
	if ( get_page_by_path( $path, OBJECT, array( 'page', 'ifo_book' ) ) ) {
		return true;
	}
	if ( get_category_by_path( $path, true ) ) {
		return true;
	}
	$archive = get_post_type_archive_link( 'ifo_book' );
	return $archive && trim( (string) wp_parse_url( $archive, PHP_URL_PATH ), '/' ) === $path;
}

/**
 * Wrapper attributes with the theme's own classes added.
 *
 * @param string $class Extra classes.
 * @return string
 */
function ifo_wrap( $class ) {
	return get_block_wrapper_attributes( array( 'class' => $class ) );
}

/* --------------------------------------------------------------------------
 * Renderers
 * ----------------------------------------------------------------------- */

/** Pennant with the emblem, top left of the header. */
function ifo_render_brand() {
	$pennant = ifo_opt( 'show_pennant' ) ? ' has-pennant' : '';
	return sprintf(
		'<div %1$s><a class="ifo-brand__link" href="%2$s" rel="home">%3$s</a></div>',
		ifo_wrap( 'ifo-brand' . $pennant ),
		esc_url( home_url( '/' ) ),
		ifo_responsive_logo( false )
	);
}

/** Short quote (or the site tagline) at the top right of the header. */
function ifo_render_header_quote() {
	$quote = trim( (string) ifo_opt( 'header_quote' ) );
	if ( '' === $quote ) {
		$tagline = get_bloginfo( 'description' );
		if ( '' === $tagline ) {
			return '';
		}
		return '<p ' . ifo_wrap( 'ifo-header-quote is-tagline' ) . '>' . esc_html( $tagline ) . '</p>';
	}
	$cite = ifo_opt( 'header_quote_cite' );
	return sprintf(
		'<figure %1$s><blockquote><p>%2$s</p></blockquote>%3$s</figure>',
		ifo_wrap( 'ifo-header-quote' ),
		nl2br( esc_html( $quote ) ),
		$cite ? '<figcaption>' . esc_html( $cite ) . '</figcaption>' : ''
	);
}

/** Hero: Arabic and Latin name, introduction, button and portrait. */
function ifo_render_hero() {
	$o        = ifo_options();
	$cutout   = 'cutout' === $o['hero_portrait'] && empty( $o['portrait_id'] );
	$portrait = ifo_responsive_portrait( $o, $cutout );
	$heading = is_front_page() ? 'h1' : 'h2';

	ob_start();
	?>
	<section <?php echo ifo_wrap( 'ifo-hero' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<div class="ifo-hero__portrait<?php echo $cutout ? ' ifo-hero__portrait--cutout' : ''; ?>" aria-hidden="true">
			<?php echo $portrait; // phpcs:ignore WordPress.Security.EscapeOutput -- Image attributes escaped by the renderer. ?>
		</div>
		<div class="ifo-hero__inner">
			<div class="ifo-hero__text">
				<div class="ifo-hero__names">
					<?php if ( $o['hero_arabic'] && $o['hero_arabic_image'] && ifo_option_defaults()['hero_arabic'] === $o['hero_arabic'] ) : ?>
						<p class="ifo-hero__arabic ifo-hero__arabic--image" lang="ar" dir="rtl"><img src="<?php echo esc_url( IFO_URI . '/assets/img/title-arabic.webp' ); ?>" width="726" height="142" alt="<?php echo esc_attr( $o['hero_arabic'] ); ?>" decoding="async" /></p>
					<?php elseif ( $o['hero_arabic'] ) : ?>
						<p class="ifo-hero__arabic ifo-gold-text" lang="ar" dir="rtl"><?php echo esc_html( $o['hero_arabic'] ); ?></p>
					<?php endif; ?>
					<<?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput ?> class="ifo-hero__name ifo-gold-text"><?php echo esc_html( $o['hero_name'] ); ?></<?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
				</div>
				<?php if ( $o['hero_text'] ) : ?>
					<p class="ifo-hero__intro"><?php echo nl2br( esc_html( $o['hero_text'] ) ); ?></p>
				<?php endif; ?>
				<?php if ( $o['hero_button_label'] && $o['hero_button_url'] ) : ?>
					<p class="ifo-hero__cta"><a class="ifo-button" href="<?php echo esc_url( ifo_link( $o['hero_button_url'] ) ); ?>"><?php echo esc_html( $o['hero_button_label'] ); ?></a></p>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * What a homepage card points to, read from the content: "Book", "Chapter ·
 * <book>", or the section of a post (Article, Review, In The Press, Obituary).
 *
 * @param string $url Stored link.
 * @return string Label, or '' when the link is not to content on this site.
 */
function ifo_feature_kind( $url ) {
	$url = (string) $url;
	if ( '' === $url || '/' !== $url[0] ) {
		return '';
	}
	$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	$post = null;
	if ( 0 === strpos( $path, 'books/' ) && strlen( $path ) > 6 ) {
		$post = get_page_by_path( substr( $path, 6 ), OBJECT, 'ifo_book' );
	}
	if ( ! $post ) {
		$id   = url_to_postid( home_url( '/' . $path . '/' ) );
		$post = $id ? get_post( $id ) : null;
	}
	if ( ! $post ) {
		return '';
	}
	if ( 'ifo_book' === $post->post_type ) {
		if ( $post->post_parent ) {
			/* translators: %s: book title */
			return sprintf( __( 'Chapter · %s', 'ifo' ), get_the_title( $post->post_parent ) );
		}
		return __( 'Book', 'ifo' );
	}
	$kinds = array(
		'articles' => __( 'Article', 'ifo' ),
		'reviews'  => __( 'Review', 'ifo' ),
		'in-the-press' => __( 'In The Press', 'ifo' ),
		'obituary' => __( 'Obituary', 'ifo' ),
	);
	foreach ( (array) get_the_category( $post->ID ) as $cat ) {
		if ( isset( $kinds[ $cat->slug ] ) ) {
			return $kinds[ $cat->slug ];
		}
	}
	return 'page' === $post->post_type ? __( 'Page', 'ifo' ) : '';
}

/** Six numbered items (works, topics or links) on a navy band. */
function ifo_render_features() {
	$o = ifo_options();
	if ( ! empty( $o['features_auto'] ) ) {
		$auto = ifo_render_works_auto( $o );
		if ( '' !== $auto ) {
			return $auto;
		}
	}
	$items = array_values(
		array_filter(
			(array) $o['features'],
			static function ( $row ) {
				return ! empty( $row['title'] );
			}
		)
	);
	if ( ! $items ) {
		return '';
	}
	$icon = IFO_URI . '/assets/img/book-icon.png';

	ob_start();
	?>
	<section <?php echo ifo_wrap( 'ifo-features ifo-band' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<div class="ifo-shell">
			<?php if ( $o['features_heading'] ) : ?>
				<h2 class="ifo-band__title"><?php echo esc_html( $o['features_heading'] ); ?></h2>
			<?php endif; ?>
			<ol class="ifo-features__grid">
				<?php
				foreach ( $items as $i => $row ) :
					$live = $row['url'] && ifo_link_exists( $row['url'] );
					$tag  = $live ? 'a' : 'div';
					$href = $live ? ' href="' . esc_url( ifo_link( $row['url'] ) ) . '"' : '';
					?>
					<li class="ifo-features__item">
						<<?php echo $tag . $href; // phpcs:ignore WordPress.Security.EscapeOutput ?> class="ifo-features__card">
							<span class="ifo-features__icon"><img src="<?php echo esc_url( $icon ); ?>" width="64" height="64" alt="" loading="lazy" /></span>
							<span class="ifo-features__body">
								<?php if ( $o['features_numbered'] ) : ?>
									<span class="ifo-features__num"><?php echo esc_html( sprintf( '%03d', $i + 1 ) ); ?></span>
								<?php endif; ?>
								<span class="ifo-features__title"><?php echo esc_html( $row['title'] ); ?></span>
								<?php $kind = $live ? ifo_feature_kind( $row['url'] ) : ''; ?>
								<?php if ( '' !== $kind ) : ?>
									<span class="ifo-features__kind"><?php echo esc_html( $kind ); ?></span>
								<?php endif; ?>
							</span>
						</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * Works grid built from the site itself: the books, oldest first, then one
 * card for each section with the number of items in it.
 *
 * @param array $o Options.
 * @return string
 */
function ifo_render_works_auto( $o ) {
	$books = get_posts(
		array(
			'post_type'   => 'ifo_book',
			'post_parent' => 0,
			'post_status' => 'publish',
			'numberposts' => -1,
		)
	);
	if ( ! $books ) {
		return '';
	}
	$years = array();
	foreach ( $books as $b ) {
		$y                = (int) get_post_meta( $b->ID, 'ifo_book_year', true );
		$years[ $b->ID ] = $y > 0 ? $y : PHP_INT_MAX;
	}
	usort(
		$books,
		static function ( $a, $b ) use ( $years ) {
			$by_year = $years[ $a->ID ] <=> $years[ $b->ID ];
			return 0 !== $by_year ? $by_year : $a->menu_order <=> $b->menu_order;
		}
	);

	$sections = array(
		'articles'     => __( 'By and about al Faruqi', 'ifo' ),
		'reviews'      => __( 'Reviews of books', 'ifo' ),
		'in-the-press' => __( 'Press coverage, events and honours', 'ifo' ),
		'obituary'     => __( 'Tributes to Isma’il and Lois Lamya’ al Faruqi', 'ifo' ),
	);

	ob_start();
	?>
	<section <?php echo ifo_wrap( 'ifo-features ifo-band' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<div class="ifo-shell">
			<?php if ( $o['features_heading'] ) : ?>
				<h2 class="ifo-band__title"><?php echo esc_html( $o['features_heading'] ); ?></h2>
			<?php endif; ?>
			<h3 class="ifo-features__group"><?php esc_html_e( 'Books', 'ifo' ); ?></h3>
			<ul class="ifo-features__grid ifo-features__grid--books">
				<?php
				foreach ( $books as $b ) :
					$count = count( ifo_book_chapters( $b->ID ) );
					$cover = ifo_cover_thumbnail( $b );
					$year  = (int) get_post_meta( $b->ID, 'ifo_book_year', true );
					$kind  = ifo_book_kind( $b->ID );
					?>
					<li class="ifo-features__item">
						<a class="ifo-features__book" href="<?php echo esc_url( get_permalink( $b ) ); ?>">
							<span class="ifo-features__cover"><?php echo $cover ? $cover : '<span class="ifo-features__blank" aria-hidden="true">' . esc_html( get_the_title( $b ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="ifo-features__title"><?php echo esc_html( get_the_title( $b ) ); ?></span>
							<span class="ifo-features__kind">
								<?php
								echo esc_html(
									trim(
										( '' !== $kind ? $kind . ( $year ? ' · ' : '' ) : '' ) . ( $year ? $year : '' )
										/* translators: %d: number of chapters */
										. ( $count ? ( $year ? ' · ' : '' ) . sprintf( _n( '%d chapter', '%d chapters', $count, 'ifo' ), $count ) : '' )
									)
								);
								?>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<h3 class="ifo-features__group"><?php esc_html_e( 'Writings and tribute', 'ifo' ); ?></h3>
			<ul class="ifo-features__grid ifo-features__grid--sections">
				<?php
				foreach ( $sections as $slug => $desc ) :
					$term = get_term_by( 'slug', $slug, 'category' );
					if ( ! $term || is_wp_error( $term ) ) {
						continue;
					}
					?>
					<li class="ifo-features__item">
						<a class="ifo-features__section" href="<?php echo esc_url( get_term_link( $term ) ); ?>">
							<span class="ifo-features__count"><?php echo esc_html( number_format_i18n( (int) $term->count ) ); ?></span>
							<span class="ifo-features__title"><?php echo esc_html( $term->name ); ?></span>
							<span class="ifo-features__desc"><?php echo esc_html( $desc ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/** Video feature: privacy-friendly YouTube player and text. */
function ifo_render_video() {
	$o      = ifo_options();
	$id     = ifo_youtube_id( $o['video_url'] );
	$text   = trim( (string) $o['video_text'] );
	$editor = current_user_can( 'edit_theme_options' );

	if ( ! $id && '' === $text && ! $editor ) {
		return '';
	}

	ob_start();
	?>
	<section <?php echo ifo_wrap( 'ifo-video' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<div class="ifo-shell">
			<?php if ( $o['video_heading'] ) : ?>
				<h2 class="ifo-video__title"><span class="ifo-video__badge"><?php echo ifo_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( $o['video_heading'] ); ?></h2>
			<?php endif; ?>
			<div class="ifo-video__grid<?php echo $text ? ( $id || $editor ? '' : ' is-text-only' ) : ' is-video-only'; ?>">
				<?php if ( $id ) : ?>
					<div class="ifo-player" data-ifo-youtube="<?php echo esc_attr( $id ); ?>">
						<a class="ifo-player__link" href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $id ); ?>" target="_blank" rel="noopener">
							<img class="ifo-player__thumb" src="<?php echo esc_url( 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg' ); ?>" width="480" height="360" alt="" loading="lazy" decoding="async" />
							<span class="ifo-player__play"><?php echo ifo_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="screen-reader-text"><?php echo esc_html( $o['video_title'] ? $o['video_title'] : __( 'Play video', 'ifo' ) ); ?></span>
						</a>
						<?php if ( $o['video_title'] ) : ?>
							<p class="ifo-player__caption"><?php echo esc_html( $o['video_title'] ); ?></p>
						<?php endif; ?>
					</div>
				<?php elseif ( $editor ) : ?>
					<div class="ifo-player is-empty">
						<p><?php esc_html_e( 'Add a YouTube link under Appearance → IFO Options → Front Page. Only editors see this note.', 'ifo' ); ?></p>
					</div>
				<?php endif; ?>
				<?php if ( $text ) : ?>
					<div class="ifo-video__text"><?php echo wp_kses_post( wpautop( $text ) ); ?></div>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/** Search band with girih side panels and gold borders. */
function ifo_render_search_band() {
	$o = ifo_options();
	ob_start();
	?>
	<section <?php echo ifo_wrap( 'ifo-search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<?php if ( $o['search_heading'] ) : ?>
			<div class="ifo-search__head ifo-band">
				<h2 class="ifo-band__title"><?php echo esc_html( $o['search_heading'] ); ?></h2>
			</div>
		<?php endif; ?>
		<div class="ifo-search__row">
			<div class="ifo-search__panel" aria-hidden="true"></div>
			<div class="ifo-search__center">
				<?php if ( $o['search_text'] ) : ?>
					<p class="ifo-search__text"><?php echo esc_html( $o['search_text'] ); ?></p>
				<?php endif; ?>
				<form class="ifo-search__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<label class="screen-reader-text" for="ifo-search-field"><?php esc_html_e( 'Search for:', 'ifo' ); ?></label>
					<input id="ifo-search-field" class="ifo-search__input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php echo esc_attr( $o['search_placeholder'] ); ?>" />
					<button class="ifo-search__submit" type="submit"><?php echo ifo_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="screen-reader-text"><?php esc_html_e( 'Search', 'ifo' ); ?></span></button>
				</form>
			</div>
			<div class="ifo-search__panel is-right" aria-hidden="true"></div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/** Footer "About us" column. */
function ifo_render_contact() {
	$o    = ifo_options();
	$rows = array();
	if ( $o['footer_about'] ) {
		$rows[] = '<li>' . ifo_icon( 'home' ) . '<span>' . nl2br( esc_html( $o['footer_about'] ) ) . '</span></li>';
	}
	if ( $o['footer_email'] ) {
		$rows[] = '<li>' . ifo_icon( 'mail' ) . '<a href="mailto:' . antispambot( sanitize_email( $o['footer_email'] ) ) . '">' . antispambot( sanitize_email( $o['footer_email'] ) ) . '</a></li>';
	}
	if ( $o['footer_phone'] ) {
		$tel    = preg_replace( '/[^0-9+]/', '', $o['footer_phone'] );
		$rows[] = '<li>' . ifo_icon( 'phone' ) . '<a href="' . esc_url( 'tel:' . $tel ) . '">' . esc_html( $o['footer_phone'] ) . '</a></li>';
	}
	if ( $o['footer_contact'] ) {
		$rows[] = '<li>' . ifo_icon( 'user' ) . '<span>' . esc_html( $o['footer_contact'] ) . '</span></li>';
	}
	return sprintf(
		'<div %1$s>%2$s<ul class="ifo-contact__list">%3$s</ul></div>',
		ifo_wrap( 'ifo-contact' ),
		$o['footer_about_title'] ? '<h2 class="ifo-footer__heading">' . esc_html( $o['footer_about_title'] ) . '</h2>' : '',
		implode( '', $rows )
	);
}

/** Round emblem for the footer. */
function ifo_render_logo() {
	return sprintf(
		'<div %1$s><a href="%2$s">%3$s</a></div>',
		ifo_wrap( 'ifo-logo' ),
		esc_url( home_url( '/' ) ),
		ifo_responsive_logo( true )
	);
}

/** Copyright line; {year} becomes the current year. */
function ifo_render_copyright() {
	$text = str_replace( '{year}', wp_date( 'Y' ), (string) ifo_opt( 'footer_copyright' ) );
	return '<p ' . ifo_wrap( 'ifo-copyright' ) . '>' . wp_kses_post( $text ) . '</p>';
}

/* --------------------------------------------------------------------------
 * Post author (byline)
 * ----------------------------------------------------------------------- */

add_action(
	'init',
	static function () {
		register_block_type(
			'ifo/post-author',
			array(
				'api_version'           => 3,
				'title'                 => __( 'IFO Post Author', 'ifo' ),
				'category'              => 'ifo',
				'icon'                  => 'admin-users',
				'uses_context'          => array( 'postId', 'postType' ),
				'supports'              => array( 'html' => false ),
				'editor_script_handles' => array( 'ifo-editor-blocks' ),
				'render_callback'       => 'ifo_render_post_author',
			)
		);
	},
	11
);

add_action(
	'init',
	static function () {
		register_block_type(
			'ifo/post-source',
			array(
				'api_version'           => 3,
				'title'                 => __( 'IFO Where Published', 'ifo' ),
				'category'              => 'ifo',
				'icon'                  => 'media-document',
				'attributes'            => array( 'part' => array( 'type' => 'string', 'default' => '' ) ),
				'uses_context'          => array( 'postId', 'postType' ),
				'supports'              => array( 'html' => false ),
				'editor_script_handles' => array( 'ifo-editor-blocks' ),
				'render_callback'       => 'ifo_render_post_source',
			)
		);
	},
	11
);

/**
 * Where and when a piece first appeared, from the "Published in" and "Year"
 * fields of the Page options box.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Content.
 * @param WP_Block $block      Block.
 * @return string
 */
function ifo_render_post_source( $attributes, $content, $block ) {
	$id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();
	if ( ! $id ) {
		return '';
	}
	$source = trim( (string) get_post_meta( $id, '_ifo_source', true ) );
	$year   = trim( (string) get_post_meta( $id, '_ifo_year', true ) );
	$part = isset( $attributes['part'] ) ? (string) $attributes['part'] : '';
	if ( 'year' === $part ) {
		// Date rail of the Obituary timeline: the year only, an empty cell when unknown so the grid keeps its shape.
		return '<span ' . ifo_wrap( 'ifo-post-source' ) . '>' . esc_html( $year ) . '</span>';
	}
	if ( '' === $source && '' === $year ) {
		return '';
	}
	$text = '' !== $source ? '<i>' . esc_html( $source ) . '</i>' . ( '' !== $year ? ', ' . esc_html( $year ) : '' ) : esc_html( $year );
	return '<span ' . ifo_wrap( 'ifo-post-source' ) . '>' . $text . '</span>';
}

add_filter(
	'ifo_editor_blocks',
	static function ( $list ) {
		$list[] = array( 'name' => 'ifo/post-source', 'title' => __( 'IFO Where Published', 'ifo' ), 'icon' => 'media-document' );
		$list[] = array( 'name' => 'ifo/post-author', 'title' => __( 'IFO Post Author', 'ifo' ), 'icon' => 'admin-users' );
		return $list;
	}
);

/**
 * Author line. Uses the guest authors saved with the post when there are any. Posts restored from the content seed
 * have no real author account, so without a guest author they show none;
 * posts written later show their WordPress author.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Inner content.
 * @param WP_Block $block      Block instance.
 * @return string
 */
function ifo_render_post_author( $attributes, $content, $block ) {
	$id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();
	if ( ! $id ) {
		return '';
	}
	$people = ifo_post_people( $id );
	if ( ! $people ) {
		return '';
	}
	$parts = array();
	foreach ( $people as $person ) {
		$parts[] = $person['url'] ? '<a href="' . esc_url( $person['url'] ) . '" rel="author">' . esc_html( $person['name'] ) . '</a>' : esc_html( $person['name'] );
	}
	$count = count( $parts );
	if ( $count > 1 ) {
		$last = array_pop( $parts );
		$who  = implode( ', ', $parts ) . ' ' . esc_html__( 'and', 'ifo' ) . ' ' . $last;
	} else {
		$who = $parts[0];
	}
	return '<span ' . ifo_wrap( 'ifo-post-author' ) . '>' . esc_html__( 'By', 'ifo' ) . ' ' . $who . '</span>';
}

/*
 * Articles are listed in two groups: by al Faruqi, and about him. The two query
 * blocks of the Articles list carry a class that says which; the field is
 * "Article is" in Page options (`_ifo_article_kind`, "about"; empty means by).
 */
add_filter(
	'query_loop_block_query_vars',
	static function ( $query, $block ) {
		$class = isset( $block->parsed_block['attrs']['className'] ) ? (string) $block->parsed_block['attrs']['className'] : '';
		$by    = false !== strpos( $class, 'ifo-articles-by' );
		$about = false !== strpos( $class, 'ifo-articles-about' );
		if ( ! $by && ! $about ) {
			return $query;
		}
		$query['category_name'] = 'articles';
		$query['nopaging']      = true;
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		$query['meta_query'] = $about
			? array( array( 'key' => '_ifo_article_kind', 'value' => 'about' ) )
			: array(
				'relation' => 'OR',
				array( 'key' => '_ifo_article_kind', 'compare' => 'NOT EXISTS' ),
				array( 'key' => '_ifo_article_kind', 'value' => 'about', 'compare' => '!=' ),
			);
		return $query;
	},
	10,
	2
);

/*
 * The Obituary timeline runs by the year each piece was written (the "Year
 * first published" field), newest first; pieces without a year come last.
 */
add_filter(
	'query_loop_block_query_vars',
	static function ( $query, $block ) {
		$class = isset( $block->parsed_block['attrs']['className'] ) ? (string) $block->parsed_block['attrs']['className'] : '';
		if ( false === strpos( $class, 'ifo-list--obituary' ) ) {
			return $query;
		}
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		$query['meta_query'] = array(
			'relation' => 'OR',
			'ifo_year' => array(
				'key'     => '_ifo_year',
				'type'    => 'NUMERIC',
				'compare' => 'EXISTS',
			),
			'ifo_none' => array(
				'key'     => '_ifo_year',
				'compare' => 'NOT EXISTS',
			),
		);
		$query['orderby']    = array( 'ifo_year' => 'DESC', 'date' => 'DESC' );
		return $query;
	},
	10,
	2
);
