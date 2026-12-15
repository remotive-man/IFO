# Ismail Faruqi Online

Child theme of Twenty Twenty-Five for [ismailfaruqi.com](https://ismailfaruqi.com/), rebuilt from the 2024 design file after the earlier Newspaper 7 site was lost.

- Front page sections (hero, works grid, video, search band) are server-rendered blocks; their text, images and colours are edited under **Appearance → IFO Options**.
- Books are their own section: books with chapters at `/books/<book>/<chapter>/`, with contents, chapter navigation and structured data.
- Book text can be published from Markdown, plain-text or HTML files (`wp-content/uploads/ifo-books/<book>/`), ordered by each book's `book.json`; see "Book files" in `readme.txt` for the format.
- Activating the theme imports the site content from `content/seed.json` and the images in `content/media/`. Existing items are skipped, so it is safe to run again.
- Security hardening switches (application passwords, XML-RPC, file editors, username discovery) are on by default.

See `readme.txt` for installation and options, and `CHANGELOG.md` for versions.

## Packaging

The repository root is the theme folder. Build the installable zip with:

```sh
git archive --format=zip --prefix=ifo/ -o ifo-$(grep -m1 '^Version:' style.css | awk '{print $2}').zip HEAD
```

## Rebuilding the content seed

`tools/make_seed.py` turns a WordPress SQL dump into `content/seed.json`:

```sh
python3 tools/make_seed.py dump.sql content/seed.json tools/media.json [table_prefix]
```

`tools/seed_overrides.json` holds the category assignments, slug renames and books (with chapter order and labels) applied on top of the dump. `tools/media.json` lists the bundled images, their alt text, old file names and which post each one features.

## Restoring texts from the 2024 site

Plain text copied from archived pages goes in `tools/sources/` unchanged. `tools/sources/fixes.json` lists the repairs for each file (characters lost in copying, scrambled lines), and `tools/text_to_blocks.py` turns the repaired text into block markup in `tools/content/`: headings, lists, footnotes, and links for Qur'an and Bible references.

```sh
python3 tools/text_to_blocks.py tools/sources/FILE.txt tools/content/BOOK/NN-chapter.html --skip N
```

Then point an entry in `tools/seed_overrides.json` at the file (`books[].chapters[].file`, `posts_add[]` or `pages_replace`) and rebuild the seed.

## Book text from scanned PDFs

`tools/christian_ethics/` converts the scanned *Christian Ethics* into the chapter files in `content/books/christian-ethics/`. `build.py` reads the Tesseract hOCR, finds the superscript note numbers on the page images and writes the unrepaired chapters to `tools/sources/christian-ethics/`; `post.py` applies the repairs and records each one in `tools/sources/fixes.json`. See `tools/christian_ethics/README.md` for the steps.

`tools/al_tawhid/` does the same for *Al Tawhid* (`content/books/al-tawhid/`, raw output in `tools/sources/al-tawhid/`); it first whites out the Arabic lines of the scan so that only the English is read. See `tools/al_tawhid/README.md`.

`tools/on_arabism/` does it for *On Arabism: ‘Urubah and Religion* (`content/books/on-arabism/`, raw output in `tools/sources/on-arabism/`); the scan shows two book pages to a PDF page and the notes are printed at the end of each chapter. Three printed notes have no marker in the text, and Chapter Four prints notes 53–57 twice, so its later notes are numbered five higher on the site than in print. See `tools/on_arabism/README.md`.

`tools/justifying_good/` does it for *On Justifying the Good* (`content/books/on-justifying-the-good/`, raw output in `tools/sources/on-justifying-the-good/`), al Faruqi's 1952 dissertation: a typescript with footnotes numbered page by page, read with Tesseract and checked word by word against the PDF's own text layer. The two-column bibliography is transcribed by hand in `tools/justifying_good/hand/`. See `tools/justifying_good/README.md`.

`tools/ethics_of_reason/` does it for *The Ethics of Reason and the Ethics of Life* (`content/books/the-ethics-of-reason-and-the-ethics-of-life/`, raw output in `tools/sources/the-ethics-of-reason-and-the-ethics-of-life/`), al Faruqi's 1949 M.A. thesis. The PDF is a retyping of the typescript with its own text, read with `pdfplumber`; the many misreadings in that retyping are repaired in `fixes1.py` to `fixes10.py`. See `tools/ethics_of_reason/README.md`.

`tools/problem_of_israel/` does it for *Islam and the Problem of Israel* (`content/books/islam-and-the-problem-of-israel/`, raw output in `tools/sources/islam-and-the-problem-of-israel/`): the Internet Archive's own OCR of a printed book, checked against a second reading with Tesseract and against the text of Chapters I–VIII from the old site. See `tools/problem_of_israel/README.md`.

`tools/hijrah/` does it for *The Hijrah: The Necessity of Its Iqāmat or Vergegenwärtigung* (`content/books/the-hijrah/`, raw output in `tools/sources/the-hijrah/`): the scan's own text layer merged word by word with a Tesseract reading that keeps the marks, the doubtful words checked against the page images. See `tools/hijrah/README.md`.

`tools/diacritics/` puts back the transliteration marks (macrons, dots below) that the OCR drops, taking each from the scan and logging it in `tools/sources/fixes.json`. See `tools/diacritics/README.md`.
