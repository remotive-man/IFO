<?php
/**
 * Books: a hierarchical post type. A top-level item is a book; its children
 * are chapters, ordered by "Order" (menu_order).
 *
 * Addresses: /books/ (shelf), /books/<book>/ and /books/<book>/<chapter>/.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Book and chapter fields.
 *
 * @return array<string,array{label:string,help:string,scope:string}>
 */
function ifo_book_fields() {
	return array(
		'ifo_chapter_label'  => array( 'label' => __( 'Chapter label', 'ifo' ), 'help' => __( 'For chapters, e.g. “Chapter VII” or “Appendix”.', 'ifo' ), 'scope' => 'chapter' ),
		'ifo_book_subtitle'  => array( 'label' => __( 'Subtitle', 'ifo' ), 'help' => '', 'scope' => 'book' ),
		'ifo_book_authors'   => array( 'label' => __( 'Author(s)', 'ifo' ), 'help' => __( 'Leave empty for Isma’il Raji al Faruqi.', 'ifo' ), 'scope' => 'book' ),
		'ifo_book_kind'      => array( 'label' => __( 'Type', 'ifo' ), 'help' => __( 'Say “Thesis” for a thesis or dissertation; it is marked on the book’s card and page. Leave empty for an ordinary book.', 'ifo' ), 'scope' => 'book' ),
		'ifo_book_year'      => array( 'label' => __( 'Year first published', 'ifo' ), 'help' => '', 'scope' => 'book' ),
		'ifo_book_publisher' => array( 'label' => __( 'Publisher', 'ifo' ), 'help' => __( 'With place, e.g. “Islamic Council of Europe, London”.', 'ifo' ), 'scope' => 'book' ),
		'ifo_book_isbn'      => array( 'label' => __( 'ISBN', 'ifo' ), 'help' => '', 'scope' => 'book' ),
		'ifo_book_source'    => array( 'label' => __( 'Source note', 'ifo' ), 'help' => __( 'Edition used and permission, shown under the book details.', 'ifo' ), 'scope' => 'book' ),
		'ifo_book_pdf'       => array( 'label' => __( 'PDF of the book', 'ifo' ), 'help' => __( 'Full URL or a path on this site, e.g. /wp-content/pdf/books/title.pdf. Adds a “Read the book (PDF)” button.', 'ifo' ), 'scope' => 'book' ),
	);
}

add_action(
	'init',
	static function () {
		register_post_type(
			'ifo_book',
			array(
				'labels'          => array(
					'name'               => __( 'Books', 'ifo' ),
					'singular_name'      => __( 'Book or chapter', 'ifo' ),
					'add_new'            => __( 'Add book or chapter', 'ifo' ),
					'add_new_item'       => __( 'Add book or chapter', 'ifo' ),
					'edit_item'          => __( 'Edit book or chapter', 'ifo' ),
					'view_item'          => __( 'View', 'ifo' ),
					'all_items'          => __( 'All books and chapters', 'ifo' ),
					'search_items'       => __( 'Search books', 'ifo' ),
					'parent_item_colon'  => __( 'Book:', 'ifo' ),
					'not_found'          => __( 'No books found.', 'ifo' ),
					'menu_name'          => __( 'Books', 'ifo' ),
				),
				'description'     => __( 'Books by Isma’il Raji al Faruqi. A top-level item is a book; set a book as Parent to make an item one of its chapters.', 'ifo' ),
				'public'          => true,
				'hierarchical'    => true,
				'show_in_rest'    => true,
				'menu_icon'       => 'dashicons-book-alt',
				'menu_position'   => 5,
				'has_archive'     => 'books',
				'rewrite'         => array( 'slug' => 'books', 'with_front' => false ),
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'custom-fields' ),
				'taxonomies'      => array( 'post_tag' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
			)
		);

		foreach ( array_keys( ifo_book_fields() ) as $key ) {
			register_post_meta(
				'ifo_book',
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}
);

/* --------------------------------------------------------------------------
 * Admin: details box and list columns
 * ----------------------------------------------------------------------- */

add_action(
	'add_meta_boxes_ifo_book',
	static function () {
		add_meta_box( 'ifo-book-details', __( 'Book and chapter details', 'ifo' ), 'ifo_book_metabox', 'ifo_book', 'side', 'default' );
	}
);

/**
 * Details box.
 *
 * @param WP_Post $post Post.
 */
function ifo_book_metabox( $post ) {
	wp_nonce_field( 'ifo_book_meta', 'ifo_book_meta_nonce' );
	$is_chapter = (bool) $post->post_parent;
	echo '<p class="description">' . esc_html__( 'A chapter is an item with a book chosen as Parent (under Page Attributes). Book fields apply to top-level items only.', 'ifo' ) . '</p>';
	foreach ( ifo_book_fields() as $key => $field ) {
		$muted = ( 'chapter' === $field['scope'] ) !== $is_chapter ? ' style="opacity:.6"' : '';
		printf(
			'<p%5$s><label for="%1$s"><strong>%2$s</strong></label><br /><input type="text" class="widefat" id="%1$s" name="%1$s" value="%3$s" />%4$s</p>',
			esc_attr( $key ),
			esc_html( $field['label'] ),
			esc_attr( get_post_meta( $post->ID, $key, true ) ),
			$field['help'] ? '<span class="description">' . esc_html( $field['help'] ) . '</span>' : '',
			$muted // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}
}

add_action(
	'save_post_ifo_book',
	static function ( $post_id ) {
		if ( ! isset( $_POST['ifo_book_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ifo_book_meta_nonce'] ) ), 'ifo_book_meta' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( array_keys( ifo_book_fields() ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
				if ( '' === $value ) {
					delete_post_meta( $post_id, $key );
				} else {
					update_post_meta( $post_id, $key, $value );
				}
			}
		}
	}
);

add_filter(
	'manage_ifo_book_posts_columns',
	static function ( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['ifo_label'] = __( 'Label', 'ifo' );
				$new['ifo_order'] = __( 'Order', 'ifo' );
			}
		}
		return $new;
	}
);

add_action(
	'manage_ifo_book_posts_custom_column',
	static function ( $col, $post_id ) {
		if ( 'ifo_label' === $col ) {
			$post = get_post( $post_id );
			echo esc_html( $post->post_parent ? get_post_meta( $post_id, 'ifo_chapter_label', true ) : __( 'Book', 'ifo' ) );
		} elseif ( 'ifo_order' === $col ) {
			echo (int) get_post_field( 'menu_order', $post_id );
		}
	},
	10,
	2
);

// Order the admin list as books, each followed by its chapters.
add_action(
	'pre_get_posts',
	static function ( $q ) {
		if ( is_admin() && $q->is_main_query() && 'ifo_book' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
		}
	}
);

/* --------------------------------------------------------------------------
 * Helpers
 * ----------------------------------------------------------------------- */

/**
 * The book a book-or-chapter belongs to.
 *
 * @param int|WP_Post $post Post.
 * @return WP_Post|null
 */
function ifo_book_root( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'ifo_book' !== $post->post_type ) {
		return null;
	}
	$ancestors = get_post_ancestors( $post );
	return $ancestors ? get_post( end( $ancestors ) ) : $post;
}

/**
 * Published chapters of a book, in order.
 *
 * @param int $book_id Book ID.
 * @return WP_Post[]
 */
function ifo_book_chapters( $book_id ) {
	return get_posts(
		array(
			'post_type'   => 'ifo_book',
			'post_parent' => (int) $book_id,
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
		)
	);
}

/**
 * Author line for a book.
 *
 * @param int $book_id Book ID.
 * @return string
 */
function ifo_book_authors( $book_id ) {
	$a = trim( (string) get_post_meta( $book_id, 'ifo_book_authors', true ) );
	return '' !== $a ? $a : __( 'Isma’il Raji al Faruqi', 'ifo' );
}

/**
 * Post ID for a book block: block context first, then the loop.
 *
 * @param WP_Block|null $block Block.
 * @return int
 */
function ifo_book_context_id( $block ) {
	if ( $block instanceof WP_Block && ! empty( $block->context['postId'] ) ) {
		return (int) $block->context['postId'];
	}
	return (int) get_the_ID();
}

/* --------------------------------------------------------------------------
 * Blocks
 * ----------------------------------------------------------------------- */

add_action(
	'init',
	static function () {
		$blocks = array(
			'book-header' => array( __( 'IFO Book Header', 'ifo' ), 'ifo_render_book_header' ),
			'book-toc'    => array( __( 'IFO Book Contents', 'ifo' ), 'ifo_render_book_toc' ),
			'book-nav'    => array( __( 'IFO Chapter Navigation', 'ifo' ), 'ifo_render_book_nav' ),
			'book-shelf'  => array( __( 'IFO Book Shelf', 'ifo' ), 'ifo_render_book_shelf' ),
		);
		foreach ( $blocks as $slug => $def ) {
			register_block_type(
				'ifo/' . $slug,
				array(
					'api_version'           => 3,
					'title'                 => $def[0],
					'category'              => 'ifo',
					'icon'                  => 'book-alt',
					'uses_context'          => array( 'postId', 'postType' ),
					'supports'              => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
					'attributes'            => array( 'align' => array( 'type' => 'string' ), 'className' => array( 'type' => 'string' ) ),
					'editor_script_handles' => array( 'ifo-editor-blocks' ),
					'render_callback'       => $def[1],
				)
			);
		}
	},
	11
);

add_filter(
	'ifo_editor_blocks',
	static function ( $list ) {
		foreach ( array( 'book-header' => __( 'IFO Book Header', 'ifo' ), 'book-toc' => __( 'IFO Book Contents', 'ifo' ), 'book-nav' => __( 'IFO Chapter Navigation', 'ifo' ), 'book-shelf' => __( 'IFO Book Shelf', 'ifo' ) ) as $slug => $title ) {
			$list[] = array( 'name' => 'ifo/' . $slug, 'title' => $title, 'icon' => 'book-alt' );
		}
		return $list;
	}
);

/**
 * Book page: cover and details. Chapter page: book link, label and title.
 *
 * @param array    $attributes Attributes.
 * @param string   $content    Content.
 * @param WP_Block $block      Block.
 * @return string
 */
function ifo_render_book_header( $attributes, $content, $block ) {
	$post = get_post( ifo_book_context_id( $block ) );
	if ( ! $post || 'ifo_book' !== $post->post_type ) {
		return '';
	}
	$book = ifo_book_root( $post );
	$crumb = '<nav class="ifo-book__crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'ifo' ) . '"><a href="' . esc_url( get_post_type_archive_link( 'ifo_book' ) ) . '">' . esc_html__( 'Books', 'ifo' ) . '</a>';

	if ( $post->post_parent ) {
		$label  = (string) get_post_meta( $post->ID, 'ifo_chapter_label', true );
		$crumb .= ' <span aria-hidden="true">›</span> <a href="' . esc_url( get_permalink( $book ) ) . '">' . esc_html( get_the_title( $book ) ) . '</a></nav>';
		return '<header ' . ifo_wrap( 'ifo-book-head is-chapter' ) . '>' . $crumb
			. ( $label ? '<p class="ifo-book-head__label">' . esc_html( $label ) . '</p>' : '' )
			. '<h1 class="ifo-book-head__title">' . esc_html( get_the_title( $post ) ) . '</h1>'
			. ( has_post_thumbnail( $post ) ? '<figure class="ifo-book-head__image">' . get_the_post_thumbnail( $post, 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ) . '</figure>' : '' )
			. '</header>';
	}

	$crumb   .= '</nav>';
	$chapters = ifo_book_chapters( $post->ID );
	$rows     = array( array( __( 'Author', 'ifo' ), ifo_book_authors( $post->ID ) ) );
	$kind = ifo_book_kind( $post->ID );
	if ( '' !== $kind ) {
		$rows[] = array( __( 'Type', 'ifo' ), $kind );
	}
	foreach ( array( 'ifo_book_year' => __( 'First published', 'ifo' ), 'ifo_book_publisher' => __( 'Publisher', 'ifo' ), 'ifo_book_isbn' => __( 'ISBN', 'ifo' ) ) as $key => $label ) {
		$v = trim( (string) get_post_meta( $post->ID, $key, true ) );
		if ( '' !== $v ) {
			$rows[] = array( $label, $v );
		}
	}
	if ( $chapters ) {
		/* translators: %d: number of chapters */
		$rows[] = array( __( 'Online', 'ifo' ), sprintf( _n( '%d chapter', '%d chapters', count( $chapters ), 'ifo' ), count( $chapters ) ) );
	}
	$dl = '';
	foreach ( $rows as $r ) {
		$dl .= '<div><dt>' . esc_html( $r[0] ) . '</dt><dd>' . esc_html( $r[1] ) . '</dd></div>';
	}
	$subtitle = (string) get_post_meta( $post->ID, 'ifo_book_subtitle', true );
	$source   = (string) get_post_meta( $post->ID, 'ifo_book_source', true );
	$cover    = get_the_post_thumbnail( $post, 'medium_large', array( 'class' => 'ifo-book-head__cover-img', 'loading' => 'eager' ) );

	return '<header ' . ifo_wrap( 'ifo-book-head is-book' . ( $cover ? ' has-cover' : '' ) ) . '>' . $crumb
		. '<div class="ifo-book-head__grid">'
		. ( $cover ? '<div class="ifo-book-head__cover">' . $cover . '</div>' : '' )
		. '<div class="ifo-book-head__info"><p class="ifo-book-head__label">' . esc_html__( 'Book', 'ifo' ) . '</p>'
		. '<h1 class="ifo-book-head__title">' . esc_html( get_the_title( $post ) ) . '</h1>'
		. ( $subtitle ? '<p class="ifo-book-head__subtitle">' . esc_html( $subtitle ) . '</p>' : '' )
		. '<dl class="ifo-book-head__meta">' . $dl . '</dl>'
		. ( $source ? '<p class="ifo-book-head__source">' . esc_html( $source ) . '</p>' : '' )
		. ifo_book_actions( $post->ID, $chapters )
		. '</div></div></header>';
}

/**
 * "Begin reading" (first chapter) and "Read the book (PDF)" buttons.
 *
 * @param int       $book_id  Book ID.
 * @param WP_Post[] $chapters Chapters.
 * @return string
 */
function ifo_book_actions( $book_id, $chapters ) {
	$pdf     = trim( (string) get_post_meta( $book_id, 'ifo_book_pdf', true ) );
	$buttons = '';
	if ( $chapters ) {
		$buttons .= '<a class="ifo-button" href="' . esc_url( get_permalink( $chapters[0] ) ) . '">' . esc_html__( 'Begin reading', 'ifo' ) . '</a>';
	}
	if ( '' !== $pdf ) {
		$buttons .= '<a class="ifo-button' . ( $chapters ? ' is-secondary' : '' ) . '" href="' . esc_url( ifo_link( $pdf ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Read the book (PDF)', 'ifo' ) . '</a>';
	}
	return $buttons ? '<p class="ifo-book-head__cta">' . $buttons . '</p>' : '';
}

/**
 * Contents list on a book page.
 *
 * @param array    $attributes Attributes.
 * @param string   $content    Content.
 * @param WP_Block $block      Block.
 * @return string
 */
function ifo_render_book_toc( $attributes, $content, $block ) {
	$post = get_post( ifo_book_context_id( $block ) );
	if ( ! $post || 'ifo_book' !== $post->post_type || $post->post_parent ) {
		return '';
	}
	// Books with a book.json follow its order, parts and PDF fallbacks.
	$manifest = function_exists( 'ifo_book_manifest_toc' ) ? ifo_book_manifest_toc( $post ) : null;
	if ( $manifest ) {
		$items = '';
		$part  = '';
		foreach ( $manifest as $e ) {
			if ( $e['part'] && $e['part'] !== $part ) {
				$part   = $e['part'];
				$items .= '<li class="ifo-toc__part">' . esc_html( $part ) . '</li>';
			}
			$inner = ( $e['label'] ? '<span class="ifo-toc__label">' . esc_html( $e['label'] ) . '</span>' : '<span class="ifo-toc__label"></span>' )
				. '<span class="ifo-toc__title">' . esc_html( $e['title'] )
				/* translators: %d: PDF page */
				. ( $e['pdf'] ? ' <span class="ifo-toc__pdf">' . esc_html( sprintf( __( 'PDF, p. %d', 'ifo' ), $e['pdf'] ) ) . '</span>' : '' ) . '</span>';
			$items .= '<li' . ( $e['pdf'] ? ' class="is-pdf"' : '' ) . '>' . ( $e['url'] ? '<a href="' . esc_url( $e['url'] ) . '"' . ( $e['pdf'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . $inner . '</a>' : '<span class="ifo-toc__nolink">' . $inner . '</span>' ) . '</li>';
		}
		return '<nav ' . ifo_wrap( 'ifo-toc' ) . ' aria-labelledby="ifo-toc-title"><h2 id="ifo-toc-title" class="ifo-toc__heading">' . esc_html__( 'Contents', 'ifo' ) . '</h2><ol class="ifo-toc__list">' . $items . '</ol></nav>';
	}

	$chapters = ifo_book_chapters( $post->ID );
	if ( ! $chapters ) {
		return '';
	}
	$items = '';
	foreach ( $chapters as $ch ) {
		$label  = (string) get_post_meta( $ch->ID, 'ifo_chapter_label', true );
		$items .= '<li><a href="' . esc_url( get_permalink( $ch ) ) . '">'
			. ( $label ? '<span class="ifo-toc__label">' . esc_html( $label ) . '</span>' : '' )
			. '<span class="ifo-toc__title">' . esc_html( get_the_title( $ch ) ) . '</span></a></li>';
	}
	return '<nav ' . ifo_wrap( 'ifo-toc' ) . ' aria-labelledby="ifo-toc-title"><h2 id="ifo-toc-title" class="ifo-toc__heading">' . esc_html__( 'Contents', 'ifo' ) . '</h2><ol class="ifo-toc__list">' . $items . '</ol></nav>';
}

/**
 * Previous / contents / next links on a chapter page.
 *
 * @param array    $attributes Attributes.
 * @param string   $content    Content.
 * @param WP_Block $block      Block.
 * @return string
 */
function ifo_render_book_nav( $attributes, $content, $block ) {
	$post = get_post( ifo_book_context_id( $block ) );
	if ( ! $post || 'ifo_book' !== $post->post_type || ! $post->post_parent ) {
		return '';
	}
	$book     = ifo_book_root( $post );
	$siblings = ifo_book_chapters( $post->post_parent );
	$ids      = wp_list_pluck( $siblings, 'ID' );
	$i        = array_search( $post->ID, $ids, true );
	$prev     = false !== $i && $i > 0 ? $siblings[ $i - 1 ] : null;
	$next     = false !== $i && $i < count( $siblings ) - 1 ? $siblings[ $i + 1 ] : null;

	$link = static function ( $p, $dir, $text ) {
		if ( ! $p ) {
			return '<span class="ifo-chapnav__' . $dir . ' is-empty"></span>';
		}
		$label = (string) get_post_meta( $p->ID, 'ifo_chapter_label', true );
		return '<a class="ifo-chapnav__' . $dir . '" href="' . esc_url( get_permalink( $p ) ) . '" rel="' . ( 'prev' === $dir ? 'prev' : 'next' ) . '"><span class="ifo-chapnav__dir">' . esc_html( $text ) . '</span><span class="ifo-chapnav__title">' . esc_html( ( $label ? $label . ': ' : '' ) . get_the_title( $p ) ) . '</span></a>';
	};

	return '<nav ' . ifo_wrap( 'ifo-chapnav' ) . ' aria-label="' . esc_attr__( 'Chapters', 'ifo' ) . '">'
		. $link( $prev, 'prev', __( '← Previous', 'ifo' ) )
		. '<a class="ifo-chapnav__toc" href="' . esc_url( get_permalink( $book ) ) . '">' . esc_html__( 'Contents', 'ifo' ) . '</a>'
		. $link( $next, 'next', __( 'Next →', 'ifo' ) )
		. '</nav>';
}

/**
 * What kind of work a book is, if it is not an ordinary book. Two early works
 * are theses; a Type set on the book takes precedence.
 *
 * @param int $book_id Book ID.
 * @return string
 */
function ifo_book_kind( $book_id ) {
	$kind = trim( (string) get_post_meta( $book_id, 'ifo_book_kind', true ) );
	if ( '' === $kind && in_array( get_post_field( 'post_name', $book_id ), array( 'on-justifying-the-good', 'on-arabism' ), true ) ) {
		$kind = __( 'Thesis', 'ifo' );
	}
	return $kind;
}

/**
 * Shelf of books (top-level items) for /books/.
 *
 * @return string
 */
function ifo_render_book_shelf() {
	$books = get_posts(
		array(
			'post_type'   => 'ifo_book',
			'post_parent' => 0,
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);
	if ( ! $books ) {
		return '<p ' . ifo_wrap( 'ifo-shelf is-empty' ) . '>' . esc_html__( 'No books yet.', 'ifo' ) . '</p>';
	}
	$out = '';
	foreach ( $books as $b ) {
		$cover = get_the_post_thumbnail( $b, 'medium', array( 'loading' => 'lazy' ) );
		$year  = (string) get_post_meta( $b->ID, 'ifo_book_year', true );
		$kind  = ifo_book_kind( $b->ID );
		$year  = '' !== $kind ? $kind . ( '' !== $year ? ' · ' . $year : '' ) : $year;
		$count = count( ifo_book_chapters( $b->ID ) );
		$pdf   = trim( (string) get_post_meta( $b->ID, 'ifo_book_pdf', true ) );
		$out  .= '<li class="ifo-shelf__item"><a href="' . esc_url( get_permalink( $b ) ) . '">'
			. '<span class="ifo-shelf__cover">' . ( $cover ? $cover : '<span class="ifo-shelf__blank" aria-hidden="true">' . esc_html( get_the_title( $b ) ) . '</span>' ) . '</span>'
			. '<span class="ifo-shelf__title">' . esc_html( get_the_title( $b ) ) . '</span>'
			/* translators: %d: number of chapters */
			. '<span class="ifo-shelf__meta">' . esc_html( trim( $year . ( $count ? ( $year ? ' · ' : '' ) . sprintf( _n( '%d chapter', '%d chapters', $count, 'ifo' ), $count ) : '' ) . ( '' !== $pdf ? ( $year || $count ? ' · ' : '' ) . __( 'PDF', 'ifo' ) : '' ) ) ) . '</span>'
			. '</a></li>';
	}
	return '<ul ' . ifo_wrap( 'ifo-shelf' ) . '>' . $out . '</ul>';
}
