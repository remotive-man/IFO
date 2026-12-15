# Changelog

## 1.16.0 — 2026-12-15

### Changed
- Serve responsive theme portraits, logos and book covers with explicit slot sizes; keep the original images and custom attachment support.
- Add a Performance tab, a minified production stylesheet and a selective homepage font preload.
- Use lowercase `al Faruqi` in site-generated labels and default copy; replace the legacy generic biography link when it retains the default destination.
- Document Apache/cPanel caching, compression, HTTP/2, tag checks and safe deployment verification.

### Tests
- Add regression checks for default options, responsive markup and legacy button migration.

## 1.15.1 — 2026-12-09

### Fixed
- Load feature options before citations so plugin-detection helpers and feature defaults are available when the options cache is first populated. This prevents a fatal error during WordPress bootstrap and preserves citation-plugin compatibility.
- Fall back to the default three-line drop cap when the saved typography size is missing or invalid, avoiding an undefined array key warning.

## 1.15.0 — 2026-12-09

Brings in the books published on a separate line of work (versions 1.11.0 to 1.12.1 there): *The Ethics of Reason and the Ethics of Life*, *Islam and the Problem of Israel*, *The Hijrah*, the restored transliteration marks in *Al Tawhid*, and the Frost and Kraemer pieces on *Christian Ethics*. Its chapters of *Toward Islamic English* are dropped in favour of the complete book in 1.14.0.

#### Formerly 1.12.1 — 2026-12-08


##### Fixed
- *The Ethics of Reason and the Ethics of Life* checked against a scan of Al Faruqi's original typescript (Indiana University Libraries); the text had come from a retyped PDF. Where the two differ, the typescript now decides:
  - Quotations had been brought into line with the works quoted, chiefly the King James Bible ("pray to thy Father", "give to the poor", "do mortify", "ye mete"); they are back to what Al Faruqi typed. A clause supplied from the Bible that the typescript does not have ("to confound the wise; and God hath chosen the weak things of the world") is removed.
  - Other repairs the typescript contradicts are undone (e.g. "maintained", not "asserted"; "North or East"; "relaxation of the limits"; "I will repay thus saith the lord"; "whom it can be thankful").
  - Words the retyped PDF dropped or changed are restored ("Oh, no!", "until", "real", "had joined"), with the handwritten corrections in the typescript ("as it does seem", "all these things").
  - "immates" and "SABACHTANI" are listed as misspellings in the typescript itself. The new readings are in `tools/ethics_of_reason/fixes11.py` and `tools/sources/fixes.json`.

#### Formerly 1.12.0 — 2026-12-08


##### Added
- Stanley Brice Frost’s Foreword to *Christian Ethics* (1967) as an article of its own, credited to him as guest author, from the scan of the book (pp. v–vi). It is not part of Al Faruqi’s text, so the book itself leaves it out. The repairs and the one printed misspelling (“befel”) are listed in `tools/sources/fixes.json`, and the unrepaired reading is in `tools/sources/`.
- Hendrik Kraemer’s Preface to *Christian Ethics* likewise becomes an article of its own, credited to him, and leaves the book. The book’s chapter files are renumbered from `01-acknowledgements.md`; their entries in `tools/sources/fixes.json` and `tools/christian_ethics/manual_text.json` follow, and the Preface’s repairs are listed under the article.
- `tools/make_seed.py`: an article added through `posts_add` can carry author meta (a guest author).

##### Changed
- The *Christian Ethics* book page says the book is now given in full and links to the Foreword and the Preface.
- A site that already has the book keeps its Preface chapter page; delete it by hand, or start from a fresh install.

##### Fixed
- *Christian Ethics*: French and German accents the OCR had lost or misread are restored from the scan (*d’être* for *d’étre* in eleven places, *Brontë’s*, *grossièreté*, *Händel*, *Rivière*, *Willkür*, *d’Étude*), and the printed *Vergegewärtigung* is corrected. The book prints its Arabic terms without marks, so it has none to restore.

#### Formerly 1.11.0 — 2026-12-08


##### Added
- *The Hijrah: The Necessity of Its Iqāmat or Vergegenwärtigung* (Islamabad: National Hijra Council, 1985) in full, from a scan of the first edition: its three chapters, with the run-in headings of the second set apart as sections, and the 31 endnotes at the end of the chapter that refers to them. The book page gets an introduction and the cover.
  - The scan's own text layer was merged word by word with a second reading by Tesseract, and every doubtful word checked against the page images. Each repair is listed in `tools/sources/fixes.json`, with the misspellings of the printed book listed apart.
  - `tools/hijrah/` holds the scripts, and `tools/sources/the-hijrah/` the unrepaired text.

##### Changed
- The transliteration marks printed in *Al Tawhid*, *Islam and the Problem of Israel* and *The Hijrah* (macrons and dots below, as in *Qur’ān*, *Muḥammad*, *ṣalāt*) are restored. The OCR had dropped them. Each is taken from the scan, not supplied from elsewhere, and each change is listed in `tools/sources/fixes.json` under keys ending in “(transliteration)”. `tools/diacritics/` holds the scripts.

## 1.14.0 — 2026-12-09

### Added
- *Toward Islamic English* is published in full from the 1995 fourth edition: the essay (parts A–B, already on the site), C, the general rules of D, and the three word lists with their Arabic, transliteration and meanings. Misprints in the source are corrected and listed in `tools/sources/fixes.json`. The Arabic script and the diacritics were transcribed from the scan page by page and should be proofread.
- Glossary tables (`ifo-glossary`) for book chapters, which stack on phones.
- The *Every Muslim is a Scientist* video shows by default (see 1.13.1 notes).

## 1.13.1 — 2026-12-09

### Added
- *Toward Islamic English* has its cover (from the 1995 fourth edition) and its first-publication year is corrected to 1982 (the book's own edition page: 1982, 1986, 1988, 1995).
- Books have a **Type** field. *On Justifying the Good* (1952) and *On Arabism* (1962) are marked **Thesis** on the homepage grid, the Books shelf and the book's details (and sites that already have them show this without any edit).

### Fixed
- The *Every Muslim is a Scientist* video was missing: the YouTube link was empty, so only the text showed. The default is now https://www.youtube.com/watch?v=cdRPVHUhdJM, and an empty saved link falls back to it.
- The hero introduction, the video text and the footer About text are justified (with hyphenation), like the rest of the running text.
- The footer's About text was squeezed into a narrow column and the footer was inset differently from the rest of the page. It now uses the same margins and gives the About text more room.
- On tablets the logo sat further in than the text and cards below it; it now lines up with them.
- On phones and tablets (up to 1100px wide, portrait or landscape) the portrait now comes first, then the name and text (it used to sit below them, or beside them on larger tablets).
- On wide screens the header and the hero stretched to the window edges while the rest of the page stayed in its 1280px column, so the logo and the hero text sat far to the left of everything below. The header and hero now use the same column, centred, and the hero portrait is capped in width and fades into the background at both sides. Screens up to about 1400px look as before.

## 1.13.0 — 2026-12-09

### Changed
- The homepage "Al Faruqi's Works & Tribute" grid is built from the site: the six books with their covers, oldest first (year and chapter count under each), then a card for each section (Articles, Reviews, In The Press, Obituary) with the number of items in it. Nothing is typed by hand, and it takes effect on sites that saved their own six cards. Turn off "Build the grid from the site" in IFO Options → Homepage to use the hand-typed items again.
- The name is spelled Al Faruqi, without a hyphen, in the site's own text.

## 1.12.0 — 2026-12-09

### Changed
- The section called News (earlier Journal) is now **In The Press** (`/in-the-press/`), for press coverage over the years and for current events and honours, newest first. Items can be backdated to their original date and carry "Published in" and an author like the other sections. The category is renamed once when an administrator opens the dashboard; `/journal/…` and `/news/…` redirect to `/in-the-press/…`. Menu, footer, 404 page, seed and homepage default follow.

## 1.11.0 — 2026-12-09

### Changed
- Homepage "Works & Tribute" cards now say what they are, read from the content they link to (Book, Chapter · <book>, Article, Review, News, Obituary). The default six cover the site's sections: two books, an article, a review, a news item and a tribute. Sites that saved their own six keep them; the labels still appear.
- The section called Journal is now **News** (`/news/`), placed next to Obituary in the header and footer menus (Home, Articles, Books, Reviews, News, Obituary). The category is renamed once when an administrator opens the dashboard; `/journal/…` addresses redirect to `/news/…`. The seed and the homepage default link follow.
- Articles are listed in two groups, "Articles by Isma’il al-Faruqi" and "Articles about al-Faruqi" (field "Article is" in Page options; empty means by him). Seeded as "about": *Islam on Its Own Terms* and *Dr. Isma’il al-Faruqi's approach to “Islamization of Knowledge”*; check the rest.
- Articles list: a scholarly index with the featured image, title, author, and where and when it appeared ("Published in" and "Year first published" in Page options; shown with the new IFO Where Published block). Seeded for the two articles whose text states it: *Islam and the Tehran Hostages* (The Wall Street Journal, 1979) and *On the Nature of Islamic Da'wah* (International Review of Mission, 1976). Obituary page opens with an "In memoriam" band: the photograph of the grave, with the names and years as carved on the stone (`patterns/obituary-header.php`, `assets/img/memorial.webp`). Obituary list: a timeline with the date on the rail, an optional photograph, title, author and excerpt.
- Reviews and News lists (`templates/category-*.html`, `patterns/list-*.php`) instead of the shared blog list: no repeated category label, author and date for Articles and Reviews, date first for News, tribute styling for Obituary.

## 1.10.2 — 2026-12-09

### Fixed
- Switches that are on by default (justified text, hyphenation, guest authors, abstract box, citations, footnotes, unlisted posts, hreflang, Wikipedia previews, search addresses) were saved as off by the one-time import of the old plugins' settings, so they did nothing. Only the options form can now turn a feature off. A one-time repair puts those switches back on; check IFO Options → Typography and the other new tabs afterwards.

## 1.10.1 — 2026-12-08

### Added
- Hero: the Arabic name can be shown as calligraphy artwork (transparent; used only while the Arabic name option is unchanged; switch under IFO Options → Front Page). A cut-out portrait is available as "Portrait style: Cut-out"; the smoke portrait stays the default. A portrait chosen in the media field replaces both. The cut-out source is 443 × 538 px, so it looks soft on large screens.

## 1.10.0 — 2026-12-08

The features of twelve plugins now live in the theme, so the plugins can be deactivated and deleted. Settings saved by the old plugins are imported once, and the theme stays out of the way while a plugin is still active, so nothing runs twice. Nothing was run inside a live WordPress during development: test on staging first.

### Added
- **Guest authors** (Custom Guest Authors): "Author names" field, shown in the byline, author link and structured data. Reads the existing `guest-author` field.
- **Abstract box** (Abstract Box): `Abstract` block and `[abstract]`, seven styles; old `abstract-box/abstract` blocks keep working. Adds the abstract to the JSON-LD.
- **Typography** (Auto Justify Content): justified text, hyphenation, drop caps, single-word-line prevention, small caps, old-style figures, hanging quotes, measure. Per-page overrides.
- **Citations** (CitePress): `[cite]` box with 20 citation styles, copy, six export formats, inline `[cite]`, Google Scholar tags.
- **Login address** (WPS Hide Login): Security → Login address; the old address and wp-admin answer 404 to visitors. Recovery: `define( 'IFO_LOGIN_SLUG_OFF', true );`.
- **Contact Form 7**: the theme's own form already existed; `[contact-form-7]` shortcodes now show it. The old forms' fields are not carried over.
- **End mark** (Endmark), **footnotes** with `((…))` (Footnotes Made Easy; not applied to books), **unlisted posts and pages** (Unlist Posts & Pages), **hreflang** and page language (HrefMaster), **Reorder** under Posts (Reorder Post Within Categories), **Wikipedia previews** (Wikipedia Preview; the Wikimedia script is vendored under the MIT licence).
- **Last updated** (WP Last Modified Info): a "last updated" line on posts, `[modified]` and `[site-modified]`, a lock that stops saves from changing the date, a date that can be set by hand, an optional `Last-Modified` header. Settings and post fields of the old plugin are carried over once; its shortcode names keep working.
- **Reading time** (Reading Time WP): line on posts and excerpts, `[reading_time]`, words per minute, picture allowance. **Search addresses** (Pretty Search Permalinks): `/search/word/` instead of `/?s=word`, with a 301 from the old address.
- A "Page options" box on posts and pages (unlisted, end mark, typography overrides, language, translations).
- IFO Options tabs: Authors & Posts, Typography, Reading Tools.

### Not carried over
CitePress analytics, bibliography and its block; HrefMaster bulk editing, CSV, validator, multisite, WooCommerce and Rank Math extras; Abstract Box customizer and colour presets; Auto Justify Google Fonts and Elementor support; Contact Form 7 form builder, mail templates and submissions; Wikipedia Preview editor button; WP Last Modified Info's blocks, e-mail notifications, dashboard widget, bulk edit, admin bar and WooCommerce extras.

## 1.9.0 — 2026-12-08

### Added
- Branded login screen: the emblem (linked to the site), the theme's colours and fonts, rounded gold-and-cream form card, a short welcome line and `noindex`. A wrong username and a wrong password now give the same message. Switch off under IFO Options → Security → "Branded login page".
- A WordPress 404 page (`templates/404.html`) with search and links to the main sections.
- `errors/`: static 403, 404, 500, 502, 503, 504 and maintenance pages with the emblem, an `.htaccess` snippet (error documents, flag-file maintenance mode returning 503 with `Retry-After`) and notes from the December 2026 server logs. Upload to `public_html/errors/`; not part of the theme proper.
- CI (GitHub Actions): PHP lint on 7.4, 8.1 and 8.3, and PHPCS with WordPress Coding Standards (`composer.json`, `phpcs.xml.dist`).

## 1.8.0 — 2026-12-07

### Added
- Structured data (schema.org JSON-LD) on every page, in one connected `@graph`:
  - Organization (name, logo, public email and phone from the footer) and WebSite (with a site-search SearchAction).
  - The page itself:
    - WebPage on the front page, posts and pages.
    - CollectionPage on archives and /books/.
    - SearchResultsPage on search results.
    - ContactPage wherever the contact form appears.
    - ItemPage on books and chapters.
  - A BreadcrumbList for every page except the front page.
  - Article for posts. It carries the guest author; posts from the old site without one are credited to the site. It also carries categories, tags, image and word count.
  - Book and Chapter for books:
    - Authors as separate Person entities. Isma'il and Lois Lamya' al-Faruqi each keep one identity across the site.
    - Subtitle, year, publisher, ISBN, cover, summary.
    - The PDF as a MediaObject.
    - The chapters in order.
  - An ItemList of what an archive, the blog or search results list.
  - A VideoObject for the front-page video and for featured videos saved by the old Newspaper theme.
  - A Person for the hero (name, Arabic name, portrait, introduction).
- Rank Math: while its Schema module is on, Rank Math owns the site, page, article and breadcrumb entities. The theme only adds Book, Chapter, ItemList, VideoObject and the hero Person to Rank Math's own graph, through `rank_math/json_ld`. It links them to Rank Math's page entity, fills that page's `mainEntity` or `about` only where Rank Math left them empty, and never replaces anything Rank Math outputs. A Book or Chapter set up in Rank Math takes precedence over the theme's. With Yoast, AIOSEO or SEOPress the theme prints only those same theme-only entities.
- IFO Options → Structured Data: an on/off switch, and a note saying which mode is in use.

### Changed
- Book and Chapter data moves from `inc/books.php` to `inc/schema.php`. It is now part of the page graph and has more fields. The `ifo_book_schema` filter still switches it off.
- The opening-paragraph summary used for book meta descriptions is now `ifo_text_summary()`, shared with the structured data. The old theme's video lookup is now `ifo_legacy_video_url()`.

## 1.7.1 — 2026-12-07

### Security
- Book structured data (JSON-LD): `<`, `>` and `&` in titles and book fields are now escaped, so a title cannot close the `<script>` element it is printed in.
- Featured video from the old theme (`td_post_video`): stored data is decoded without creating PHP objects (no object injection through post meta).
- Book files: the automatic import check on admin pages now runs only for users who can manage theme options. Before, logged-out requests to `admin-post.php` could also start it.
- IFO Options: the tab named in the page address is checked before it is used as a selector.

## 1.7.0 — 2026-12-07

### Added
- *On Justifying the Good* (Ph.D. dissertation, Indiana University, 1952): the full text of all ten sections (Abstract, Preface, Chapters I–VII and the Bibliography), with their 330 footnotes, taken from the microfilmed typescript. The microfilm vendor's line at the foot of every page is left out. The author's handwritten corrections on the typescript are followed. OCR repairs are listed in `tools/sources/fixes.json`; the unrepaired OCR output is in `tools/sources/on-justifying-the-good/`. Misspellings typed in the dissertation itself are corrected too (spelling only), and listed apart. The footnotes are numbered page by page in the typescript and through each chapter on the site. The two-column bibliography is transcribed from the page images.
- The book's entry in the content seed (`on-justifying-the-good`, with its title page as the cover), so the importer creates its page.
- `tools/justifying_good/`: the OCR conversion and repair scripts for the typescript (footnote rule, raised note numbers, underlining read as italics, the PDF's own text layer as a second reading), with the section headings and the corrections checked against the page images.

### Changed
- Book files: a numbered list starts at the number of its first item, so a list item set apart as its own paragraph ("2. …") keeps its printed number instead of restarting at 1. This also corrects the numbered sections in *Al Tawhid* (chapters X, XIII and XV) and *Christian Ethics*.
- Book files: in Markdown, a line ending in two spaces keeps its line break (used for the bibliography and the formula legends).
- The book converter version is raised, so existing chapters are rendered again with these rules.

## 1.6.0 — 2026-12-07

### Added
- *On Arabism: ‘Urubah and Religion* (Djambatan, 1962): the full text of all eight sections (Acknowledgement, Preface, Chapters One to Six), with their 656 notes, taken from the scanned PDF. The Arabic script is left out. OCR repairs are listed in `tools/sources/fixes.json`; the unrepaired OCR output is in `tools/sources/on-arabism/`. Misspellings printed in the book itself are corrected too (spelling only), and listed apart. Chapter Four prints notes 53–57 twice; the site numbers its notes in sequence, so its notes from the second run on are five higher than in print (said on the book's page). Three printed notes with no marker in the text (Chapter Three, note 117; Chapter Five, notes 10 and 11) are listed without a link back.
- The book's entry in the content seed (`on-arabism`, with its title page as the cover), so the importer creates its page.
- `tools/on_arabism/`: the page splitting, OCR conversion and repair scripts, with the section headings and the corrections checked against the page images.

### Changed
- Book files: `#####` and `######` headings give h5 and h6 (they were capped at h4), for the deeply divided chapters of *On Arabism*.

## 1.5.1 — 2026-12-06

### Changed
- *Christian Ethics*: the misspellings printed in the book ("Chirstianity", "Isreal", "Rienhold" and about ninety more) are corrected, spelling only, and a further seventeen OCR slips are repaired ("te freedom", "brute foree", "New Y ork", and the Introduction's note 2, "Wid: 21.", which the page prints as "Ibid., 2:1."). Both are listed in `tools/sources/fixes.json`, the misspellings apart.
- *Al Tawhid*, chapter XI: the misnumbered heading "IV. Ethics of Consumption" is corrected to V, as in the book's contents.
- `AGENTS.md`: printed misspellings and misnumbered headings are corrected from now on; wording and grammar stay as published.

### Added
- *Al Tawhid: Its Implications for Thought and Life*: the full text of the second edition (1992), all seventeen sections (Introduction to the Second Edition, Preface, Chapters I–XIII, References, Glossary of Terms of Foreign Origin), with their 393 notes, taken from the scanned PDF. The Arabic of the Quranic verses in the notes is left out; their English renderings and references are kept. OCR repairs are listed in `tools/sources/fixes.json`; the unrepaired OCR output is in `tools/sources/al-tawhid/`. Misspellings printed in the book itself are corrected too (spelling only), and listed apart.
- The book's entry in the content seed (`al-tawhid`, with its cover), so the importer creates its page.
- `tools/al_tawhid/`: the OCR conversion and repair scripts, including the removal of the Arabic lines from the page images, with the manual corrections checked against the page images.

## 1.5.0 — 2026-12-06

### Added
- Book files import automatically: the book folders are checked every hour (WP-Cron) and on admin visits, so new or changed chapter files, including those shipped in a theme update, are imported in the background. A book whose page is missing is first created from the content seed, with its cover. Chapters edited on the site are never replaced. Switch: IFO Options → Content → Import automatically (on by default).
- The Content tab says whether the last book import was manual or automatic.

## 1.4.1 — 2026-12-06

### Added
- *Christian Ethics* (1967): the full text of all eleven sections (Preface, Acknowledgements, Introduction, Chapters I–VII, Epilogue), with their notes, taken from the scanned PDF. OCR repairs are listed in `tools/sources/fixes.json`; the unrepaired OCR output is in `tools/sources/christian-ethics/`.
- `tools/christian_ethics/`: the OCR conversion and repair scripts, with the manual corrections checked against the page images.

### Changed
- Book files: footnotes are numbered in the order they are given, as printed, and a note that the text never refers to is listed without a link back (it was dropped before). Existing chapters re-render on the next import.

## 1.4.0 — 2026-12-05

### Added
- Book files importer: chapters from Markdown, plain-text or HTML files in `wp-content/uploads/ifo-books/<book>/` or the theme's `content/books/<book>/`, ordered by a `book.json` with parts, labels and PDF start pages. Footnotes with `[^n]`; headings, quotations, emphasis, links and lists; wording left untouched.
- Duplicate prevention: chapters matched by book and slug; file hash stored; unchanged files skipped; chapters edited on the site kept unless forced; converter version re-renders when the converter changes.
- Runs on theme activation and from IFO Options → Content, which shows each chapter's state.
- Contents of books with a `book.json` follow its parts and order; chapters without text yet link to their page in the PDF.
- Chapter pages link to their page in the original scan.
- Meta description for books and chapters when no SEO plugin is active.
- *Christian Ethics*: `book.json` with all eleven sections of the 1967 table of contents and their PDF pages, ready for the text files.

## 1.3.0 — 2026-12-05

### Added
- Restored 2024 texts: *Toward Islamic English*, Chapter I "What Is Islamic English?"; *Islam and the Problem of Israel*, Chapter VIII "Zionism as Politics" and the 2024 Chapter VII (with footnotes and tags); article "A Comparison of the Islamic and Christian Approaches to Hebrew Scripture"; the 2024 Contact page with FAQ.
- *Christian Ethics* (1967) as a book with cover, details, and contents linked to the pages of the scanned PDF at `/wp-content/pdf/books/`.
- Book field "PDF of the book" with a "Read the book (PDF)" button; the shelf marks books available as PDF.
- IFO Contact Form block: name, email, subject, optional message; emailed (Reply-To the sender), never stored; trap field, signed time token (cache-safe) and 5-per-hour limit. Recipient and thank-you text under IFO Options → Footer.
- Tags on books and chapters.
- Styles for footnotes, source notes, FAQ (details) and PDF contents.

### Notes
- Characters lost when the 2024 texts were copied (Arabic honorifics, transliteration marks) are restored; every repair is listed in `tools/sources/fixes.json`. Qur'an references link to corpus.quran.com; Bible references link to thebible.exposed.

## 1.2.0 — 2026-12-05

### Added
- Books section (`ifo_book`, hierarchical): books with cover, author, year, publisher, ISBN and source note; chapters as children with a label and order. Book page with details, "Begin reading" and contents; chapter page with breadcrumb, label, featured image and previous/contents/next links; `/books/` shelf. Book and Chapter structured data.
- 2024 addresses: `/%category%/%postname%/` on activation (when permalinks are plain); categories without the `/category/` base (skipped while Rank Math strips it); `/category/x/` → `/x/` redirects; 404 fallback to a post, page or chapter with that current or former slug.
- Seed: categories assigned (Articles 15, Journal 6, Obituary 4, Reviews 4); *Islam and the Problem of Israel* (1980) as a book with chapters I–VII; "The Essence of Islamic Civilization" at its 2024 slug; former slugs kept for redirects. `tools/seed_overrides.json` holds these choices.
- Works grid links only items that exist; the rest show as text until restored.

### Changed
- Front-page, header and footer defaults now carry the 2024 site's wording: header quote, hero introduction, "Al-Faruqi's Works & Tribute" with the six 2024 items, "Every Muslim is a Scientist", search band and footer About text.
- Menus follow the 2024 order: Home, Journal, Articles, Books, Reviews, Obituary; footer "Site Menu" and "Explore".
- News → Journal redirect now covers `/news/…` as well as `/category/news/…`, including posts.
- The Books category is gone; books live in the Books section.
- Footer email no longer has a default.
- Video text is shown full width when no video link is set.

## 1.1.0 — 2026-12-05

### Added
- Content seed: `content/seed.json` (7 pages, 36 posts, 5 categories) and `content/media/` (16 web-sized images from the uploads backup).
- Automatic import on theme activation, plus IFO Options → Content tab with status, switch and manual import (optional overwrite).
- Image links in imported content are pointed at the restored files; resized-copy links keep their display size; featured images are set.
- IFO Post Author block: shows the guest author (Custom Guest Authors fields) or the WordPress author; nothing for restored posts without one. Used in the post byline.
- Pretty permalinks (`/%postname%/`) on activation when permalinks are plain.

### Changed
- WordPress's untouched "Hello world!" post and "Sample Page" are trashed on activation; a draft page with a seed slug is replaced.

## 1.0.0 — 2026-12-05

First release, rebuilt from the 2024 design file as a Twenty Twenty-Five child theme (the earlier Newspaper 7 build was lost).

### Added
- Header with gold-edged pennant emblem, header quote and pill menu over colour-adaptive light streaks.
- Front page sections as server-rendered blocks: Hero, Works Grid, Video Feature, Search Band.
- Footer with two menus, About column (email obfuscated) and round emblem.
- Archive, search and blog templates with an excerpt list; single post template with a date and category byline.
- Appearance → IFO Options with tabs: General, Front Page, Footer, Colours, Security, Legacy Content.
- Four colour schemes (Classic navy and gold, Emerald, Maroon, Graphite) plus custom colours, driven by CSS custom properties that also override the editor palette.
- Girih pattern panels, gold chain borders and header lights drawn as masks, so they follow the colour scheme.
- Click-to-load YouTube player (youtube-nocookie.com, nothing loads before play).
- Security switches, all on by default: application passwords off, XML-RPC off, generator tag hidden, file editors off, username discovery blocked.
- Clean-up of leftover Newspaper / WPBakery shortcodes and Newspaper featured-video meta.
- 301 redirect from /category/news/ to /category/journal/ (News renamed Journal).
- Self-hosted fonts: Montserrat, Marcellus, Reem Kufi, Amiri.
