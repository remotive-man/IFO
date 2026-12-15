=== Ismail Faruqi Online ===
Contributors: menj
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.16.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Child theme of Twenty Twenty-Five for ismailfaruqi.com, built from the 2024 design file (ifo-2024.psd).

== Installation ==

1. Make sure Twenty Twenty-Five is installed (it does not need to be active).
2. Upload ifo-1.5.1.zip under Appearance → Themes → Add New → Upload Theme, then activate it.
3. Activation imports the site content from content/seed.json (see below) and, if permalinks are plain, sets the 2024 structure /%category%/%postname%/.
4. Go to Appearance → IFO Options to set the front-page text, images and colours, and add the YouTube link for the video section.

== Performance ==

Appearance → IFO Options → Performance controls responsive images, production CSS and the homepage font preload. Bundled image variants are generated in uploads after an administrator visits the dashboard; existing book covers can be regenerated with WP-CLI. See docs/performance.md for deployment, cache, compression and verification instructions.

== Addresses ==

As on the 2024 site: posts at /articles/<post>/, /in-the-press/<post>/ …; categories at /articles/, /reviews/, /in-the-press/, /obituary/ (no /category/ base; skipped while Rank Math's "Strip Category Base" is on, which does the same); books at /books/<book>/<chapter>/.
Redirects (301): /category/<x>/ → /<x>/; /journal/… and /news/… → /in-the-press/…; any other missing address whose last part is a current or former slug → that item.

== Books ==

Books is its own section in wp-admin. A top-level item is a book (cover = featured image; author, year, publisher, ISBN and a source note in the "Book and chapter details" box). An item with a book chosen as Parent is a chapter; set its order under Page Attributes and its label (e.g. "Chapter VII") in the details box.
A book can also carry a PDF ("PDF of the book" field), which adds a "Read the book (PDF)" button.
Book pages show the cover, details, a "Begin reading" button and the contents; chapter pages show the book link, label, previous/next chapter and a link back to the contents. Book and Chapter structured data is added to both. /books/ lists all books.

== Structured data ==

Every page carries schema.org data as one JSON-LD graph: Organization and WebSite (with a site-search SearchAction); the page itself (WebPage, CollectionPage for archives and /books/, SearchResultsPage, ContactPage where the contact form is, ItemPage for books and chapters); a BreadcrumbList; and what the page is about: Article for posts (guest author, categories, tags), Book and Chapter for books (authors, year, publisher, ISBN, cover, PDF, chapters in order), an ItemList of what an archive lists, a VideoObject for the front-page video and for videos saved by the old theme, and a Person for the hero.

With Rank Math's Schema module on, Rank Math describes the site, the pages, articles and breadcrumbs, and the theme adds to Rank Math's own graph only what Rank Math does not produce: Book, Chapter, ItemList, VideoObject and the hero Person. It never replaces Rank Math's entities; it fills a page's mainEntity or about only when Rank Math left them empty, and a Book or Chapter set up in Rank Math wins over the theme's. Set the Schema Type of Books to "None" under Rank Math → Titles & Meta → Books, so books are not also described as articles. With Yoast, AIOSEO or SEOPress the theme prints only those same theme-only entities. Switch the markup off under IFO Options → Structured Data.

== Content seed ==

content/seed.json holds the site's pages, posts, categories and image list. content/media/ holds the images.

On activation (and from IFO Options → Content → Import seed content) the theme:
* creates missing categories (articles, in-the-press, obituary, reviews);
* copies the images into the top of the uploads folder under their own names and adds them to the Media Library;
* creates every page, post, book and chapter whose slug is not already on the site, keeping the original dates, excerpts and guest-author fields, assigning categories and recording former slugs for redirects;
* rewrites /wp-content/uploads/ links in the content to the restored images, sets featured images, and leaves links to unknown files untouched.

Items that already exist are skipped, so it is safe to run again. A draft with the same slug (such as WordPress's starter Privacy Policy page) is replaced. The untouched "Hello world!" post and "Sample Page" are moved to the trash. Turn the automatic import off under IFO Options → Content.

Seed format: { "source", "generated", "categories": [{ "slug", "name" }], "media": [{ "file", "title", "alt", "aliases": [] }], "pages": [{ "slug", "title", "content", "excerpt", "date", "date_gmt", "modified", "menu_order", "comment_status", "featured", "meta": {} }], "posts": [{ …as pages, plus "categories": [slugs], "tags": [names], "old_slugs": [] }], "books": [{ "slug", "title", "excerpt", "content", "subtitle", "authors", "year", "publisher", "isbn", "source", "featured", "chapters": [{ "slug", "title", "label", "content", …, "old_slugs": [] }] }] }

== Where things are edited ==

* Appearance → IFO Options
  - General: emblem, pennant on/off, header quote.
  - Front Page: hero (Arabic and Latin name, introduction, button, portrait), works grid (six items), video feature (YouTube link, title, text), search band.
  - Footer: about text, email, phone, contact person, copyright line ({year} is replaced with the current year).
  - Colours: four ready-made schemes plus eleven individual colours. They also replace the block-editor palette.
  - Security: application passwords, XML-RPC, generator tag, file editors, username discovery. All on by default.
  - Legacy Content: clean-up of Newspaper / WPBakery shortcodes, Newspaper featured videos, Journal and News → In The Press redirect.
  - Content: seed status, automatic import on activation, manual import.
* Site Editor: menus in the header and footer template parts, and the order of front-page sections. Each section is a block in the "Ismail Faruqi Online" category, so it can be moved or removed.

== Templates ==

front-page, single, archive, search, index, home, single-ifo_book (books and chapters) and archive-ifo_book (/books/) are provided. Pages and the 404 page use the Twenty Twenty-Five templates with this theme's header and footer.

== Book files (chapter text) ==

Chapter text can be published from files instead of being typed into the editor.

Where the files go (first match wins):
* wp-content/uploads/ifo-books/<book-slug>/ (recommended: survives theme updates)
* wp-content/themes/ifo/content/books/<book-slug>/ (shipped with the theme)

Each book folder needs a book.json listing its parts and chapters in order:
{ "book": "christian-ethics", "chapters": [
  { "slug": "introduction", "title": "Introduction", "pdf_page": 14 },
  { "part": "Part One: What is the Ethic of Jesus?" },
  { "slug": "the-jewish-background-jewish-ethic", "title": "The Jewish Background: Jewish Ethic", "label": "Chapter I", "pdf_page": 63 },
  …
] }
"part" entries start a part heading in the contents ("" ends it). "pdf_page" is the page of the book's PDF where the chapter starts. "file" is optional.

File names: NN-<slug>.md, .txt or .html, where NN is the chapter's position in book.json counting chapters only (01, 02, 03 …), e.g. 02-introduction.md, 03-the-jewish-background-jewish-ethic.md. A "file" entry in book.json overrides the name.

Formats (UTF-8):
* Markdown (.md): blank line between paragraphs (line breaks inside a paragraph are joined, except after a line ending in two spaces, which keeps its break); # or ## section heading, ### subsection, #### minor heading, ##### and ###### further levels; "> " quotations; *italic*, **bold**, [link](url); "-" or "1." lists (a numbered list starts at the number of its first item, so a list item set apart as its own paragraph keeps its number).
* Plain text (.txt): the same paragraph, heading and quotation rules, but no other formatting: asterisks, underscores and HTML are shown as typed.
* HTML (.html): kept as it is. Block markup (<!-- wp:… -->) stays editable as blocks; other HTML becomes a Classic block.
* Footnotes (.md and .txt): mark the place with [^1] (any label) and give the note on its own line as "[^1]: text". Notes are numbered in the order they are given, as in a printed book, and listed under "Notes" at the end of the chapter, with links both ways. A note the text never refers to (some printed notes have no marker) is still listed, without a link back.
The importer does not change the wording: no spelling, hyphen or punctuation correction is applied.

Importing is automatic: the book folders are checked every hour and whenever an administrator opens the dashboard (so after a theme update too), and new or changed files are imported in the background. A book whose page is missing gets it from the site content seed first. Turn this off with IFO Options → Content → Import automatically. Files are also imported on theme activation and with the Import book files button. A chapter is created when its file appears, updated when the file changes, and skipped when unchanged (a hash of the file is stored). A chapter edited on the site is not overwritten unless "Also replace chapters edited on the site" is ticked. Chapters are never deleted. The Content tab shows each chapter's state.

Until its file is present, a chapter is listed in the book's contents with a link to its page in the PDF ("PDF, p. 63"). Each imported chapter of a book with a PDF links to its page in the original scan. Books and chapters carry Book/Chapter structured data, and a meta description from the opening paragraphs when no SEO plugin is active.

== Built-in features (replace plugins) ==
Guest authors, abstract box, typography (justify, drop cap), citations, end mark, `((footnotes))`, unlisted posts, hreflang, private login address, Reorder (Posts → Reorder), Wikipedia previews, reading time, readable search addresses, a "last updated" line with a lock for the modified date, and a `[contact-form-7]` compatibility shortcode are part of the theme. Options: Appearance → IFO Options (Authors & Posts, Typography, Reading Tools, Security). Per-page settings: the "Page options" box. Settings of the old plugins are imported once; after that the plugins can be deactivated. Wikipedia previews contact wikipedia.org only when a reader opens a card.

== Contact form ==

The IFO Contact Form block (used on the Contact page) emails messages to the address set under IFO Options → Footer → Contact form, or the admin email. Nothing is stored. Spam is held back by a hidden trap field, a signed time token and a limit of 5 messages an hour per visitor. Make sure the server can send mail (an SMTP plugin is advisable).

== Redirects ==

The section is called In The Press (earlier Journal, then News). The category is renamed once (the first time an administrator opens the dashboard), and /journal/…, /news/… and their /category/… forms (posts, pages and feeds) get a 301 redirect to the same address under /in-the-press/.

== Credits ==

* Fonts, all SIL Open Font License, self-hosted: Montserrat (Julieta Ulanovsky), Marcellus (Brian J. Bonislawsky), Reem Kufi (Khaled Hosny, Santiago Orozco), Amiri (Khaled Hosny).
* Artwork from the Ismail Faruqi Online 2024 design file.
