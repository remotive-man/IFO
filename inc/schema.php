<?php
/**
 * Structured data (schema.org, JSON-LD).
 *
 * Without an SEO plugin the theme prints one @graph for every page:
 * Organization, WebSite (with SearchAction), the page itself (WebPage,
 * CollectionPage, SearchResultsPage, ContactPage …), BreadcrumbList, and what
 * the page is about: Article, Book, Chapter, ItemList, VideoObject, Person.
 *
 * With Rank Math's Schema module on, Rank Math owns the site, page, article
 * and breadcrumb entities. The theme adds to Rank Math's own graph only what
 * Rank Math does not produce: Book and Chapter for the books, the archive
 * lists, the homepage video and portrait subject, and videos saved by the
 * old theme. Nothing Rank Math outputs is replaced. With another SEO plugin
 * (Yoast, AIOSEO, SEOPress) those same theme-only entities are printed on
 * their own.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Who owns the main entities.
 *
 * @return string "rank_math", "other" (another SEO plugin) or "theme".
 */
function ifo_schema_mode() {
	if ( defined( 'RANK_MATH_VERSION' ) ) {
		$schema_on = ! class_exists( '\\RankMath\\Helper' ) || ! method_exists( '\\RankMath\\Helper', 'is_module_active' ) || \RankMath\Helper::is_module_active( 'rich-snippet' );
		if ( $schema_on ) {
			return 'rank_math';
		}
	}
	if ( defined( 'WPSEO_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
		return 'other';
	}
	return 'theme';
}

/* --------------------------------------------------------------------------
 * What the page's blocks show (recorded while the template renders, which in
 * a block theme happens before wp_head).
 * ----------------------------------------------------------------------- */

/**
 * Blocks seen on this request.
 *
 * @param string|null $name Block to record.
 * @return array<string,bool>
 */
function ifo_schema_seen( $name = null ) {
	static $seen = array();
	if ( null !== $name ) {
		$seen[ $name ] = true;
	}
	return $seen;
}

foreach ( array( 'ifo/hero', 'ifo/video', 'ifo/contact-form', 'ifo/book-shelf' ) as $ifo_schema_block ) {
	add_filter(
		'render_block_' . $ifo_schema_block,
		static function ( $html, $block ) {
			if ( '' !== trim( (string) $html ) && ! is_admin() ) {
				ifo_schema_seen( $block['blockName'] );
			}
			return $html;
		},
		10,
		2
	);
}
unset( $ifo_schema_block );

/* --------------------------------------------------------------------------
 * Helpers
 * ----------------------------------------------------------------------- */

/**
 * Address of the current view.
 *
 * @return string
 */
function ifo_schema_url() {
	if ( is_singular() ) {
		return (string) get_permalink( get_queried_object_id() );
	}
	if ( is_paged() ) {
		return (string) get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ), false );
	}
	if ( is_search() ) {
		return get_search_link( get_search_query( false ) );
	}
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	$object = get_queried_object();
	if ( $object instanceof WP_Term ) {
		$link = get_term_link( $object );
		if ( ! is_wp_error( $link ) ) {
			return $link;
		}
	}
	if ( is_post_type_archive() && $object instanceof WP_Post_Type ) {
		$link = get_post_type_archive_link( $object->name );
		if ( $link ) {
			return $link;
		}
	}
	if ( is_home() && get_option( 'page_for_posts' ) ) {
		return (string) get_permalink( (int) get_option( 'page_for_posts' ) );
	}
	return home_url( user_trailingslashit( ifo_request_path() ) );
}

/**
 * Address part of an @id (without its fragment).
 *
 * @param string $id @id.
 * @return string
 */
function ifo_schema_base( $id ) {
	return preg_replace( '/#.*$/', '', (string) $id );
}

/**
 * Stable @id under the site address.
 *
 * @param string $frag Fragment.
 * @return string
 */
function ifo_schema_site_id( $frag ) {
	return home_url( '/#' . $frag );
}

/**
 * Person entity, with one @id per person across the site.
 *
 * @param string $name Name.
 * @param string $url  Optional address.
 * @return array
 */
function ifo_schema_person( $name, $url = '' ) {
	$name = trim( (string) $name );
	$key  = sanitize_title( remove_accents( str_replace( array( '’', "'", 'ʿ', 'ʾ' ), '', $name ) ) );
	// The many spellings of the site's subject are one person.
	if ( false !== stripos( $name, 'isma' ) && false !== stripos( $name, 'faruqi' ) ) {
		$key = 'ismail-raji-al-faruqi';
	}
	$person = array(
		'@type' => 'Person',
		'@id'   => ifo_schema_site_id( '/schema/person/' . $key ),
		'name'  => $name,
	);
	if ( '' !== $url ) {
		$person['url'] = esc_url_raw( $url );
	}
	return $person;
}

/**
 * Persons named in a list such as "A and B" or "A, B & C".
 *
 * @param string $names Names.
 * @return array[]
 */
function ifo_schema_people( $names ) {
	$out = array();
	foreach ( preg_split( '/\s*(?:,|&|\band\b)\s*/u', (string) $names ) as $name ) {
		if ( '' !== trim( $name ) ) {
			$out[] = ifo_schema_person( $name );
		}
	}
	return $out;
}

/**
 * One entity or a list, as schema.org allows either.
 *
 * @param array[] $list Entities.
 * @return array
 */
function ifo_schema_one_or_many( $list ) {
	return 1 === count( $list ) ? $list[0] : $list;
}

/**
 * ImageObject for an attachment.
 *
 * @param int    $id  Attachment ID.
 * @param string $ref @id to give it.
 * @return array|null
 */
function ifo_schema_image( $id, $ref ) {
	$src = $id ? wp_get_attachment_image_src( (int) $id, 'full' ) : false;
	if ( ! $src ) {
		return null;
	}
	$img = array(
		'@type'      => 'ImageObject',
		'@id'        => $ref,
		'url'        => $src[0],
		'contentUrl' => $src[0],
		'width'      => (int) $src[1],
		'height'     => (int) $src[2],
	);
	$alt = trim( (string) get_post_meta( (int) $id, '_wp_attachment_image_alt', true ) );
	if ( '' !== $alt ) {
		$img['caption'] = $alt;
	}
	return $img;
}

/**
 * Author of a post: its guest authors, its WordPress author (posts written
 * on this site), or none for posts restored from the old site without one.
 *
 * @param WP_Post $post Post.
 * @return array|null
 */
function ifo_schema_post_author( $post ) {
	$list = array();
	foreach ( ifo_post_people( $post->ID ) as $person ) {
		$list[] = ifo_schema_person( $person['name'], $person['url'] );
	}
	return $list ? ifo_schema_one_or_many( $list ) : null;
}

/* --------------------------------------------------------------------------
 * Entities the theme always owns (Rank Math has no equivalent)
 * ----------------------------------------------------------------------- */

/**
 * Book and Chapter entities for a book page or chapter page.
 *
 * @param string $page_id @id of the page that shows them.
 * @return array[] Entities; the main one first.
 */
function ifo_schema_book_nodes( $page_id ) {
	if ( ! is_singular( 'ifo_book' ) || ! apply_filters( 'ifo_book_schema', true ) ) {
		return array();
	}
	$post = get_queried_object();
	$book = ifo_book_root( $post );
	if ( ! $book ) {
		return array();
	}
	$lang    = get_bloginfo( 'language' );
	$authors = ifo_schema_one_or_many( ifo_schema_people( ifo_book_authors( $book->ID ) ) );
	$book_id = get_permalink( $book ) . '#book';
	$node    = array(
		'@type'      => 'Book',
		'@id'        => $book_id,
		'name'       => wp_strip_all_tags( get_the_title( $book ) ),
		'url'        => get_permalink( $book ),
		'author'     => $authors,
		'inLanguage' => $lang,
	);
	$subtitle = trim( (string) get_post_meta( $book->ID, 'ifo_book_subtitle', true ) );
	if ( '' !== $subtitle ) {
		$node['alternativeHeadline'] = $subtitle;
	}
	$year = trim( (string) get_post_meta( $book->ID, 'ifo_book_year', true ) );
	if ( preg_match( '/^\d{4}(?:-\d{2}(?:-\d{2})?)?$/', $year ) ) {
		$node['datePublished'] = $year;
	}
	$isbn = trim( (string) get_post_meta( $book->ID, 'ifo_book_isbn', true ) );
	if ( '' !== $isbn ) {
		$node['isbn'] = $isbn;
	}
	$publisher = trim( (string) get_post_meta( $book->ID, 'ifo_book_publisher', true ) );
	if ( '' !== $publisher ) {
		$node['publisher'] = array( '@type' => 'Organization', 'name' => $publisher );
	}
	$summary = ifo_text_summary( $book, 300 );
	if ( '' !== $summary ) {
		$node['description'] = $summary;
	}
	$cover = ifo_schema_image( get_post_thumbnail_id( $book ), get_permalink( $book ) . '#cover' );
	if ( $cover ) {
		$node['image'] = $cover;
	}
	$pdf = trim( (string) get_post_meta( $book->ID, 'ifo_book_pdf', true ) );
	if ( '' !== $pdf ) {
		$node['encoding'] = array(
			'@type'          => 'MediaObject',
			'encodingFormat' => 'application/pdf',
			'contentUrl'     => esc_url_raw( ifo_link( $pdf ) ),
		);
	}
	$parts = array();
	foreach ( ifo_book_chapters( $book->ID ) as $i => $ch ) {
		$parts[] = array(
			'@type'    => 'Chapter',
			'@id'      => get_permalink( $ch ) . '#chapter',
			'name'     => wp_strip_all_tags( get_the_title( $ch ) ),
			'url'      => get_permalink( $ch ),
			'position' => $i + 1,
		);
	}
	if ( $parts ) {
		$node['hasPart'] = $parts;
	}

	if ( ! $post->post_parent ) {
		$node['mainEntityOfPage'] = array( '@id' => $page_id );
		return array( $node );
	}

	$chapter = array(
		'@type'            => 'Chapter',
		'@id'              => get_permalink( $post ) . '#chapter',
		'name'             => wp_strip_all_tags( get_the_title( $post ) ),
		'url'              => get_permalink( $post ),
		'author'           => $authors,
		'inLanguage'       => $lang,
		'isPartOf'         => array( '@id' => $book_id ),
		'mainEntityOfPage' => array( '@id' => $page_id ),
	);
	$ids = wp_list_pluck( ifo_book_chapters( $book->ID ), 'ID' );
	$pos = array_search( $post->ID, $ids, true );
	if ( false !== $pos ) {
		$chapter['position'] = $pos + 1;
	}
	$summary = ifo_text_summary( $post, 300 );
	if ( '' !== $summary ) {
		$chapter['description'] = $summary;
	}
	return array( $chapter, $node );
}

/**
 * ItemList of what an archive, the blog or search results list.
 *
 * @param string $page_id @id of the listing page.
 * @return array|null
 */
function ifo_schema_item_list( $page_id ) {
	global $wp_query;
	if ( is_singular() || is_404() || ( empty( $wp_query->posts ) && ! is_post_type_archive( 'ifo_book' ) ) ) {
		return null;
	}
	$listed = $wp_query->posts;
	$total  = (int) $wp_query->found_posts;
	$per    = max( 1, (int) $wp_query->get( 'posts_per_page' ) );
	$start  = max( 0, max( 1, (int) get_query_var( 'paged', 1 ) ) - 1 ) * $per;
	// /books/ shows the shelf: every book, in shelf order, without chapters.
	if ( is_post_type_archive( 'ifo_book' ) ) {
		$listed = get_posts(
			array(
				'post_type'   => 'ifo_book',
				'post_parent' => 0,
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			)
		);
		$total  = count( $listed );
		$start  = 0;
	}
	$items = array();
	foreach ( $listed as $i => $p ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $start + $i + 1,
			'url'      => get_permalink( $p ),
			'name'     => wp_strip_all_tags( get_the_title( $p ) ),
		);
	}
	return array(
		'@type'            => 'ItemList',
		'@id'              => ifo_schema_base( $page_id ) . '#list',
		'numberOfItems'    => $total,
		'itemListElement'  => $items,
		'mainEntityOfPage' => array( '@id' => $page_id ),
	);
}

/**
 * VideoObject for the IFO Video Feature block.
 *
 * @param string $page_id @id of the page.
 * @return array|null
 */
function ifo_schema_feature_video( $page_id ) {
	$seen = ifo_schema_seen();
	if ( empty( $seen['ifo/video'] ) ) {
		return null;
	}
	$o  = ifo_options();
	$id = ifo_youtube_id( $o['video_url'] );
	if ( ! $id ) {
		return null;
	}
	$name  = '' !== trim( (string) $o['video_title'] ) ? $o['video_title'] : $o['video_heading'];
	$video = array(
		'@type'        => 'VideoObject',
		'@id'          => ifo_schema_base( $page_id ) . '#video',
		'name'         => wp_strip_all_tags( (string) $name ),
		'url'          => 'https://www.youtube.com/watch?v=' . $id,
		'embedUrl'     => 'https://www.youtube-nocookie.com/embed/' . $id,
		'thumbnailUrl' => 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg',
	);
	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $o['video_text'] ) ) );
	if ( '' !== $text ) {
		$video['description'] = $text;
	}
	return $video;
}

/**
 * VideoObject for a featured video saved by the old Newspaper theme.
 *
 * @param string $page_id @id of the page.
 * @return array|null
 */
function ifo_schema_legacy_video( $page_id ) {
	if ( ! is_singular( 'post' ) || ! ifo_flag( 'legacy_video_meta' ) || ! function_exists( 'ifo_legacy_video_url' ) ) {
		return null;
	}
	$url = ifo_legacy_video_url( get_queried_object_id() );
	if ( '' === $url ) {
		return null;
	}
	$video = array(
		'@type' => 'VideoObject',
		'@id'   => ifo_schema_base( $page_id ) . '#featured-video',
		'name'  => wp_strip_all_tags( get_the_title( get_queried_object_id() ) ),
		'url'   => $url,
	);
	$yt = ifo_youtube_id( $url );
	if ( $yt ) {
		$video['embedUrl']     = 'https://www.youtube-nocookie.com/embed/' . $yt;
		$video['thumbnailUrl'] = 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg';
	}
	return $video;
}

/**
 * The person the homepage hero presents.
 *
 * @return array|null
 */
function ifo_schema_hero_person() {
	$seen = ifo_schema_seen();
	if ( empty( $seen['ifo/hero'] ) ) {
		return null;
	}
	$o      = ifo_options();
	$person = ifo_schema_person( '' !== trim( (string) $o['hero_name'] ) ? $o['hero_name'] : 'Isma’il Raji al Faruqi' );
	if ( '' !== trim( (string) $o['hero_arabic'] ) ) {
		$person['alternateName'] = $o['hero_arabic'];
	}
	if ( '' !== trim( (string) $o['hero_text'] ) ) {
		$person['description'] = trim( preg_replace( '/\s+/', ' ', (string) $o['hero_text'] ) );
	}
	if ( ! empty( $o['portrait_id'] ) && wp_get_attachment_image_url( (int) $o['portrait_id'], 'full' ) ) {
		$person['image'] = wp_get_attachment_image_url( (int) $o['portrait_id'], 'full' );
	} else {
		$person['image'] = IFO_URI . '/assets/img/portrait.webp';
	}
	return $person;
}

/**
 * Entities the theme adds whoever owns the rest.
 *
 * @param string $page_id @id of the page entity.
 * @return array{nodes:array[],main:?array,about:?array}
 */
function ifo_schema_theme_nodes( $page_id ) {
	$nodes = array();
	$main  = null;

	$book = ifo_schema_book_nodes( $page_id );
	if ( $book ) {
		$main  = array( '@id' => $book[0]['@id'] );
		$nodes = array_merge( $nodes, $book );
	}
	$list = ifo_schema_item_list( $page_id );
	if ( $list ) {
		$main    = array( '@id' => $list['@id'] );
		$nodes[] = $list;
	}
	foreach ( array( ifo_schema_feature_video( $page_id ), ifo_schema_legacy_video( $page_id ) ) as $video ) {
		if ( $video ) {
			$nodes[] = $video;
		}
	}
	$about  = null;
	$person = ifo_schema_hero_person();
	if ( $person ) {
		$about   = array( '@id' => $person['@id'] );
		$nodes[] = $person;
	}
	return array( 'nodes' => $nodes, 'main' => $main, 'about' => $about );
}

/* --------------------------------------------------------------------------
 * Entities Rank Math (or another SEO plugin) would otherwise own
 * ----------------------------------------------------------------------- */

/**
 * Trail of the current view, as name and address pairs (home first).
 *
 * @return array<int,array{0:string,1:string}>
 */
function ifo_schema_trail() {
	$trail = array( array( get_bloginfo( 'name' ), home_url( '/' ) ) );
	if ( is_front_page() || is_404() ) {
		return $trail;
	}
	$object = get_queried_object();

	if ( is_singular() && $object instanceof WP_Post ) {
		if ( 'ifo_book' === $object->post_type ) {
			$type    = get_post_type_object( 'ifo_book' );
			$trail[] = array( $type->labels->name, get_post_type_archive_link( 'ifo_book' ) );
		} elseif ( 'post' === $object->post_type ) {
			$posts_page = (int) get_option( 'page_for_posts' );
			$cats       = get_the_category( $object->ID );
			if ( $cats ) {
				foreach ( array_reverse( get_ancestors( $cats[0]->term_id, 'category', 'taxonomy' ) ) as $anc ) {
					$trail[] = array( get_cat_name( $anc ), get_category_link( $anc ) );
				}
				$trail[] = array( $cats[0]->name, get_category_link( $cats[0] ) );
			} elseif ( $posts_page ) {
				$trail[] = array( get_the_title( $posts_page ), get_permalink( $posts_page ) );
			}
		}
		foreach ( array_reverse( get_post_ancestors( $object ) ) as $anc ) {
			$trail[] = array( get_the_title( $anc ), get_permalink( $anc ) );
		}
		$trail[] = array( get_the_title( $object ), get_permalink( $object ) );
	} elseif ( $object instanceof WP_Term ) {
		foreach ( array_reverse( get_ancestors( $object->term_id, $object->taxonomy, 'taxonomy' ) ) as $anc ) {
			$term = get_term( $anc, $object->taxonomy );
			if ( $term instanceof WP_Term ) {
				$link = get_term_link( $term );
				if ( ! is_wp_error( $link ) ) {
					$trail[] = array( $term->name, $link );
				}
			}
		}
		$link = get_term_link( $object );
		if ( ! is_wp_error( $link ) ) {
			$trail[] = array( $object->name, $link );
		}
	} elseif ( is_post_type_archive() ) {
		$trail[] = array( post_type_archive_title( '', false ), ifo_schema_url() );
	} elseif ( is_home() ) {
		$trail[] = array( get_the_title( (int) get_option( 'page_for_posts' ) ), ifo_schema_url() );
	} elseif ( is_search() ) {
		/* translators: %s: search terms */
		$trail[] = array( sprintf( __( 'Search results for “%s”', 'ifo' ), get_search_query( false ) ), ifo_schema_url() );
	} elseif ( is_archive() ) {
		$trail[] = array( wp_strip_all_tags( get_the_archive_title() ), ifo_schema_url() );
	}
	return $trail;
}

/**
 * The full graph the theme prints when no SEO plugin is active.
 *
 * @return array[]
 */
function ifo_schema_graph() {
	$o        = ifo_options();
	$home     = home_url( '/' );
	$lang     = get_bloginfo( 'language' );
	$org_id   = ifo_schema_site_id( 'organization' );
	$site_id  = ifo_schema_site_id( 'website' );
	$url      = ifo_schema_url();
	$page_id  = $url . '#webpage';
	$graph    = array();
	$logo_url = ifo_logo_url();

	$org = array(
		'@type' => 'Organization',
		'@id'   => $org_id,
		'name'  => get_bloginfo( 'name' ),
		'url'   => $home,
		'logo'  => array(
			'@type'      => 'ImageObject',
			'@id'        => ifo_schema_site_id( 'logo' ),
			'url'        => $logo_url,
			'contentUrl' => $logo_url,
			'caption'    => get_bloginfo( 'name' ),
		),
	);
	if ( ! empty( $o['footer_email'] ) ) {
		$org['email'] = $o['footer_email'];
	}
	if ( ! empty( $o['footer_phone'] ) ) {
		$org['telephone'] = $o['footer_phone'];
	}
	$org['image'] = array( '@id' => ifo_schema_site_id( 'logo' ) );
	$graph[]      = $org;

	$site = array(
		'@type'           => 'WebSite',
		'@id'             => $site_id,
		'url'             => $home,
		'name'            => get_bloginfo( 'name' ),
		'inLanguage'      => $lang,
		'publisher'       => array( '@id' => $org_id ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => apply_filters( 'ifo_search_url_template', add_query_arg( 's', '{search_term_string}', $home ) ),
			),
			'query-input' => 'required name=search_term_string',
		),
	);
	if ( '' !== get_bloginfo( 'description' ) ) {
		$site['description'] = get_bloginfo( 'description' );
	}
	$graph[] = $site;

	if ( is_404() ) {
		return $graph;
	}

	$theme = ifo_schema_theme_nodes( $page_id );
	$seen  = ifo_schema_seen();
	$post  = is_singular() ? get_queried_object() : null;

	// The page.
	$type = 'WebPage';
	if ( is_search() ) {
		$type = 'SearchResultsPage';
	} elseif ( ! $post && ( is_archive() || is_home() ) ) {
		$type = 'CollectionPage';
	} elseif ( ! empty( $seen['ifo/contact-form'] ) ) {
		$type = 'ContactPage';
	} elseif ( $post && 'ifo_book' === $post->post_type ) {
		$type = 'ItemPage';
	}
	$trail = ifo_schema_trail();
	$name  = end( $trail )[0];
	$page  = array(
		'@type'      => $type,
		'@id'        => $page_id,
		'url'        => $url,
		'name'       => wp_strip_all_tags( is_front_page() ? get_bloginfo( 'name' ) : $name ),
		'isPartOf'   => array( '@id' => $site_id ),
		'inLanguage' => $lang,
	);
	if ( $post ) {
		$page['datePublished'] = get_the_date( 'c', $post );
		$page['dateModified']  = get_the_modified_date( 'c', $post );
		$summary               = ifo_text_summary( $post );
		if ( '' !== $summary ) {
			$page['description'] = $summary;
		}
		$image = ifo_schema_image( get_post_thumbnail_id( $post ), $url . '#primaryimage' );
		if ( $image ) {
			$page['primaryImageOfPage'] = array( '@id' => $image['@id'] );
			$graph[]                    = $image;
		}
	} elseif ( is_front_page() && '' !== get_bloginfo( 'description' ) ) {
		$page['description'] = get_bloginfo( 'description' );
	}
	if ( count( $trail ) > 1 ) {
		$page['breadcrumb'] = array( '@id' => $url . '#breadcrumb' );
	}
	if ( $theme['about'] ) {
		$page['about'] = $theme['about'];
	}
	if ( $theme['main'] ) {
		$page['mainEntity'] = $theme['main'];
	}

	// An article for blog posts.
	if ( $post && 'post' === $post->post_type ) {
		$article = array(
			'@type'            => 'Article',
			'@id'              => $url . '#article',
			'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
			'url'              => $url,
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'publisher'        => array( '@id' => $org_id ),
			'isPartOf'         => array( '@id' => $page_id ),
			'mainEntityOfPage' => array( '@id' => $page_id ),
			'inLanguage'       => $lang,
			'wordCount'        => str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ),
		);
		$author = ifo_schema_post_author( $post );
		// Posts from the old site with no named author are the site's own.
		$article['author'] = $author ? $author : array( '@id' => $org_id );
		if ( isset( $page['description'] ) ) {
			$article['description'] = $page['description'];
		}
		if ( isset( $page['primaryImageOfPage'] ) ) {
			$article['image'] = $page['primaryImageOfPage'];
		}
		$cats = wp_list_pluck( get_the_category( $post->ID ), 'name' );
		if ( $cats ) {
			$article['articleSection'] = ifo_schema_one_or_many( $cats );
		}
		$tags = get_the_tags( $post->ID );
		if ( $tags && ! is_wp_error( $tags ) ) {
			$article['keywords'] = implode( ', ', wp_list_pluck( $tags, 'name' ) );
		}
		$page['mainEntity'] = array( '@id' => $article['@id'] );
		$graph[]            = $page;
		$graph[]            = $article;
	} else {
		$graph[] = $page;
	}

	if ( count( $trail ) > 1 ) {
		$items = array();
		foreach ( array_values( $trail ) as $i => $crumb ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => wp_strip_all_tags( (string) $crumb[0] ),
				'item'     => (string) $crumb[1],
			);
		}
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $url . '#breadcrumb',
			'itemListElement' => $items,
		);
	}

	return array_merge( $graph, $theme['nodes'] );
}

/**
 * Print a graph.
 *
 * @param array[] $graph Entities.
 */
function ifo_schema_print( $graph ) {
	if ( ! $graph ) {
		return;
	}
	$data = array(
		'@context' => 'https://schema.org',
		'@graph'   => array_values( apply_filters( 'ifo_schema_graph', $graph ) ),
	);
	echo '<script type="application/ld+json" class="ifo-schema">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n";
}

/* --------------------------------------------------------------------------
 * Output
 * ----------------------------------------------------------------------- */

// No SEO plugin: the whole graph. Another SEO plugin: only the theme's own entities.
add_action(
	'wp_head',
	static function () {
		if ( ! ifo_flag( 'schema_markup' ) || is_feed() || is_embed() || 'rank_math' === ifo_schema_mode() ) {
			return;
		}
		if ( 'theme' === ifo_schema_mode() ) {
			ifo_schema_print( ifo_schema_graph() );
			return;
		}
		$theme = ifo_schema_theme_nodes( ifo_schema_url() . '#webpage' );
		ifo_schema_print( $theme['nodes'] );
	},
	20
);

// Rank Math: add the theme's own entities to Rank Math's graph, linked to
// its page entity. Rank Math's entities are kept; a property is only filled
// in where Rank Math left it empty, and a Book or Chapter set up in Rank
// Math's own Schema settings wins over the theme's.
add_filter(
	'rank_math/json_ld',
	static function ( $data ) {
		if ( ! is_array( $data ) || ! ifo_flag( 'schema_markup' ) || is_admin() || is_feed() ) {
			return $data;
		}
		$page_key = null;
		foreach ( $data as $key => $node ) {
			$types = isset( $node['@type'] ) ? (array) $node['@type'] : array();
			if ( isset( $node['@id'] ) && '#webpage' === substr( (string) $node['@id'], -8 ) && array_intersect( $types, array( 'WebPage', 'CollectionPage', 'SearchResultsPage', 'ItemPage', 'ContactPage', 'AboutPage', 'ProfilePage', 'CheckoutPage', 'MedicalWebPage', 'QAPage', 'RealEstateListing' ) ) ) {
				$page_key = $key;
			}
			if ( array_intersect( $types, array( 'Book', 'Chapter' ) ) ) {
				add_filter( 'ifo_book_schema', '__return_false' );
			}
		}
		$page_id = null !== $page_key ? $data[ $page_key ]['@id'] : ifo_schema_url() . '#webpage';
		$theme   = ifo_schema_theme_nodes( $page_id );
		remove_filter( 'ifo_book_schema', '__return_false' );

		foreach ( apply_filters( 'ifo_schema_graph', $theme['nodes'] ) as $i => $node ) {
			$data[ 'ifo' . $i ] = $node;
		}
		if ( null !== $page_key ) {
			foreach ( array( 'about', 'mainEntity' ) as $prop ) {
				if ( $theme[ 'mainEntity' === $prop ? 'main' : 'about' ] && empty( $data[ $page_key ][ $prop ] ) ) {
					$data[ $page_key ][ $prop ] = $theme[ 'mainEntity' === $prop ? 'main' : 'about' ];
				}
			}
		}
		return $data;
	},
	99
);
