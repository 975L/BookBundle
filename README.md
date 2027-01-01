# BookBundle

[![GitHub](https://img.shields.io/github/license/975L/BookBundle)](https://github.com/975L/BookBundle/blob/main/LICENSE)
[![Packagist Version](https://img.shields.io/packagist/v/c975l/book-bundle)](https://packagist.org/packages/c975l/book-bundle)
[![PHP Version](https://img.shields.io/packagist/php-v/c975l/book-bundle)](https://packagist.org/packages/c975l/book-bundle)
[![Codacy Grade](https://app.codacy.com/project/badge/Grade/a9a849a68d024496875550ae58ab4c2d)](https://app.codacy.com/gh/975L/BookBundle/dashboard)
[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/975L/BookBundle/badge)](https://scorecard.dev/viewer/?uri=github.com/975L/BookBundle)

<p align="center"><img src=".github/images/BookBundle.svg" alt="BookBundle"></p>

**A publisher's catalog of books and series on your site, with a page for each book, kept up to date from the back office.**

**[Bundle page](https://bundles.975l.com/en/pages/book-bundle) · [Tutorials](https://bundles.975l.com/en/tutoriels/book-bundle) · [Block kinds](https://bundles.975l.com/en/pages/blocks/Book) · [Live demo](https://bundles.975l.com/demo/) · [Demo back-office](https://bundles.975l.com/demo/login)**

[![Watch the BookBundle film](.github/images/showcase.jpg)](https://youtu.be/nnzAj-oWJ-g)

▶ [Watch the film](https://youtu.be/nnzAj-oWJ-g) · [BookBundle's page](https://bundles.975l.com/en/pages/book-bundle)

> **TL;DR** — BookBundle adds a catalog of books and series to a c975L site: a page for each book, listings, editions in several languages and its own sitemap, all edited from the back office. It rests only on CoreBundle, so it drops into any c975L site without SiteBundle, ShopBundle or any other satellite bundle. Install it with Composer, then follow the installation steps below.

## What you get

- Books and series, each with its own page, and listings that grow as the visitor scrolls
- Pictures, videos, press and marketing material attached to each book
- Every published form of a book (paperback, ebook, audiobook) with its own ISBN
- The whole catalog translated into every language the site declares
- Authors, illustrators and narrators recorded once, each with a page listing what they signed
- Readers told by e-mail the day a forthcoming book comes out
- Books, series and strips shown on any page through blocks
- A sitemap, Atom feeds and an ONIX feed for bookshops and distributors

## Quick start

```bash
composer require c975l/book-bundle
```

The full [installation](#installation) section below walks through the remaining steps.

## For AI agents

- **Skills** — read straight from `vendor/` by the coding agent of the site installing this bundle (see [AI agent skills](#ai-agent-skills)):
  - [c975l-book-display-pages](skills/c975l-book-display-pages/SKILL.md) — the public pages, their sections and the components a site overrides
  - [c975l-book-customization](skills/c975l-book-customization/SKILL.md) — the site's own vocabulary, what its catalog lists, the platforms and the url prefixes
  - [c975l-book-lifecycle](skills/c975l-book-lifecycle/SKILL.md) — new versions, duplicating, the trash, and the export and import
- **MCP** — an AI agent works with the catalog through the site's MCP endpoint (CoreBundle's `/api/mcp`), with the rights of its token's account: books and their sheet, series, people, characters, planches, categories, the catalog page, translations, and for an administrator publishing, showing, hiding and the trash (see [MCP tools](#mcp-tools)).

## Reference

### Contents

- **Setup** — [requirements](#requirements) · [installation](#installation) · [configuration](#load-the-configuration) · [routes](#enable-routes) · [assets](#install-assets)
- **Using it** — [public routes](#routes) · [translating the catalog](#translating-the-catalog) · [display pages](#display-pages) · [categories](#categories) · [who peoples a serie](#who-peoples-a-serie) · [editions](#editions) · [publishing a strip from a manifest](#publishing-a-strip-from-a-manifest) · [publishing a book from a manifest](#publishing-a-book-from-a-manifest) · [duplicating](#duplicating-a-book-a-serie-or-a-strip) · [publishing a new version](#publishing-a-new-version-of-a-book) · [telling readers a book is out](#telling-readers-a-book-is-out) · [posting on social networks](#posting-the-catalog-on-social-networks) · [trash, redirects and 410](#trash-redirects-and-410) · [setting a row aside](#setting-a-row-aside) · [customizing the catalog](#customizing-the-catalog) · [links](#links) · [ISBN filter](#isbn-filter) · [blocks](#blocks) · [documents to print](#documents-to-print) · [drawings to colour on screen](#drawings-to-colour-on-screen) · [structured data](#structured-data) · [ONIX feed](#onix-feed) · [Google Play Books feed](#google-play-books-feed) · [Apple Books delivery](#apple-books-delivery) · [edition files and channels](#edition-files-and-channels) · [sitemap](#sitemap) · [Atom feeds](#atom-feeds) · [health check](#health-check) · [export / import](#export--import-the-catalog) · [demo catalog](#seeding-a-demo-catalog) · [backup](#backup) · [MCP tools](#mcp-tools) · [AI agent skills](#ai-agent-skills)

## Why BookBundle

Add BookBundle on top of the [c975L core](https://github.com/975L/CoreBundle) to get a publishing catalog — no dependency on SiteBundle, ShopBundle, SocialBundle or any other satellite bundle, so it drops into any c975L site that needs one. Media collections, admin CRUD and export reuse the core's shared mechanisms rather than duplicating them.

> [!TIP]
> If this project **helps you save development time**:
>
> - [**star** it on GitHub](https://github.com/975L/BookBundle) — helps others find it
> - [**open an issue**](https://github.com/975L/BookBundle/issues/new) to share how you use it — genuinely useful feedback
>
> And if you'd like to support the work directly, the **Sponsor** button at the top of the GitHub page is there for that. Thank you!

---

## Features

- Book and series catalog with detail views and listings growing as the visitor scrolls
- Each book supports media, video, press, marketing and documents-to-print sub-collections with drag-and-drop ordering
- Series group books with sorted ordering
- What a book is about said apart from what it belongs to: flat categories, as many on a book as it deserves, with a page of their own where the site wants one and read as plain keywords where it doesn't
- The catalog read in every language the site declares: a book, a serie, a category, a planche, a character and a person translated on a language screen of their own row, every public page answering at `/{_locale}/…` as well — a planche only in the languages it was written in
- Multilingual editions: a book published in another language as a book of its own references its translations
- Each published form of a book — paperback, ebook, audiobook, illustrated edition — as a row carrying its own ISBN, its size and its page count
- Where a book is read, listened to or watched, as rows rather than columns — adding a platform is an enum case, not a migration
- What a single site adds to a book — its own fields, its own media and edition vocabulary — declared rather than coded into an overridden CRUD
- The people the catalog credits recorded once, with a page of their own listing everything they signed — a book picks its author and its illustrator from that list rather than retyping a name
- The other parts someone takes in a book — narrating it, translating it — one row per part rather than one column per role, so a catalog crediting a colourist names it in its own vocabulary
- Who peoples a serie said once for the whole serie — a name, a face, a presentation — rather than retyped on every planche that character speaks in, and a planche picks who speaks from that list
- Admin CRUD via EasyAdmin for books, series and the people crediting them
- A book, a serie or a strip duplicated in one click, with its files, its editions, its platforms and its blocks
- A new version of a book published in one click: the book keeps its address and its readers, a twin carries what came out so far
- A book still to come tells its readers when it is out: an address left on its page, one e-mail sent the day it appears, and the row deleted with it
- Books and planches handed to SocialBundle's scheduled publication, where the site installs it
- Listening pages: the books holding a recording, each one played with its pages turning along the voice when it carries their timecodes (a WebVTT file), and kept for offline listening where the site is an installable app
- The same listening pages as JSON, for a reader living outside the site: every book, its credits, its videos, the absolute urls of its files and of the two routes a listen is counted through (`playStart`, `play`) in one answer
- How many times a book was heard far enough — `ui-play-ratio` of it, timed by the server on a ticket taken from `ui_play_start` — on the site and in its apps, shown on its page and its listening page once past `book-plays-minimum`
- Reader reviews on a book's page once it is out, behind UiBundle's `ui-enable-reviews` setting
- A discreet "report a problem" fold under a book's page, under the same conditions as its reviews: books are offered to UiBundle's visitor reports as `book` (`BookReportTargetProvider`), closed until an administrator opens them on *Report settings*, and each book carries its own choice on its edit screen (`ReportStateField`)
- The site's age warning stated on a book declaring an age — one sentence written once in the back office (CoreBundle's `site-age-warning`), printed on every such book and said in the book's own language where the site translated it
- The four catalog indexes describable from the back office — title and shared sentence written in *Descriptions d'urls*, over the bundle's own labels
- Deletion goes through a trash, and the urls that leave the site answer 410 rather than 404 — a renamed one 301s to its new address
- A book, a serie or a strip set aside in one click: kept whole in the back office, off every listing and out of the sitemap, back with the same click
- A demo site seeded with a made-up catalog of its own, in every language the site declares
- Live component search for books
- Books, series and strips are composable in blocks, with the kinds of UiBundle
- schema.org `Book`, `BookSeries` and `ComicStory` data published as JSON-LD
- The catalog as an ONIX 3.0 feed for bookshops and distributors, forthcoming books included: each edition's price, the recording's duration, the categories' CLIL, Thema and BISAC codes
- Sitemap generation, feeding the site's `llms.txt`
- Atom feeds of the latest books and planches, announced in every page's `<head>`
- The platform addresses a catalog sends its readers to, checked weekly on the Health check dashboard
- Public url prefixes settable from the back office, and settable to nothing — a site reading its books under its own routes serves no page of the bundle's
- Guided projects and linkable routes contributed to the management interface
- The whole catalog exported in one archive and re-imported elsewhere, files included, through ConfigBundle's sync screens
- Twig `isbn` filter for formatting ISBN numbers
- Three skills written for the coding agents of the sites installing this bundle, shipped in the package and read straight from `vendor/` (see [AI agent skills](#ai-agent-skills))

---

## Requirements

- PHP >= 8.4
- [c975L/CoreBundle](https://github.com/975L/CoreBundle) >= 1.28 — the localised routes, the language screens and the translations a copy carries (`LocalizedRouteNegotiator`, `ContentLocaleScreen`, `TranslationCopier`)
- Doctrine ORM >= 3.7 and DBAL >= 4.4
- EasyAdmin
- symfony/ux-live-component
- symfony/ux-twig-component
- VichUploader Bundle

---

## Installation

### Download

```bash
composer require c975l/book-bundle
```

### Run migrations

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

[`UPGRADE.md`](UPGRADE.md) names the breaking changes of each version and what a consuming app does about
them — the notes below are the ones asking for SQL of their own.

Upgrading from a version where a serie's covers were stored with no kind, tag them so they keep their `cover` kind:

```sql
UPDATE book_serie_media SET kind = 'cover' WHERE kind IS NULL;
```

Upgrading from a version where a file or a platform named the edition it was published in, **the
`edition_id` columns are dropped**: a book's files and its platforms belong to the book, and an edition
says only what the book comes out under. The rows themselves stay where they are, and the migration diff
carries the two drops:

```sql
ALTER TABLE book_media DROP FOREIGN KEY FK_book_media_edition, DROP COLUMN edition_id;
ALTER TABLE book_link DROP FOREIGN KEY FK_book_link_edition, DROP COLUMN edition_id;
```

A row with no kind is read as nothing at all, whatever it holds. Unlike a serie, where such a row could
only be a cover, a book's may just as well be pages, a recording or a flipbook, so tagging them is a
site-by-site decision rather than one statement run over the whole table.

### Load the configuration

The bundle ships the url prefixes of its public pages as ConfigBundle entries (group **Catalogue**):

```bash
php bin/console c975l:config:load-all
```

### Enable routes

Add the bundle routes to `config/routes.yaml`:

```yaml
c975_l_book:
    resource: "@c975LBookBundle/src/Controller/"
    type: attribute
    prefix: /
```

### Install assets

```bash
php bin/console assets:install --symlink
```

The `book_reader` kind ships a Stimulus controller, with nothing to register by hand: `Service\ScriptProvider`
has the front layout load `controllers.js` wherever `bundle_scripts()` is rendered, and its `importmap.php` entry is
written by `Management\ImportmapProvider` the first time you `composer update` after installing the bundle -
`php bin/console c975l:config:check-importmap` reports it if it is missing.

The bundle's own stylesheet (`public/css/styles.min.css`) is contributed to UiBundle's registry by
`Service\StylesheetProvider`, so nothing has to import it: `assets:install` is all it needs. It carries
shapes only — a book page is laid on the site's own ground and ink, read through UiBundle's
`--background`/`--text`/`--primary`, which the **theme** config group already feeds. What a design retunes
ships commented out in `scaffold/assets/styles/themes/book.css`, copied into the app once by
`c975l:scaffold:install` and owned by the app from then on.

The same provider contributes a second sheet to the back-office alone (`public/css/block-thumbs.min.css`,
`ui.management_stylesheet`): the silhouettes of this bundle's block kinds, so the visual picker shows each of
them at a glance rather than a bare frame. A site printing those silhouettes on a public page — a block
showcase — contributes the same file through its own stylesheet provider.

---

## Usage

### Routes

| Route | URL | Setting | Description |
| --- | --- | --- | --- |
| `book_index` | `/livres` | `book-route-books` | The book list, growing on scroll |
| `book_display` | `/livre/{slug}` | `book-route-book` | Book detail page |
| `serie_index` | `/series` | `book-route-series` | The book series, growing on scroll |
| `serie_display` | `/series/{slug}` | `book-route-series` | Book series detail page, listing what it holds |
| `book_category_index` | *unset* | `book-route-categories` | The catalog categories, growing on scroll |
| `book_category_display` | *unset* | `book-route-categories` | A category's page, listing the books filed under it |
| `contributor_index` | `/auteurs` | `book-route-contributors` | The people the catalog credits, growing on scroll |
| `contributor_display` | `/auteur/{slug}` | `book-route-contributor` | An author's or illustrator's page, listing what they signed |
| `strip_index` | `/strips` | `book-route-strips` | The strip series, growing on scroll |
| `strip_serie_display` | `/strips/{slug}` | `book-route-strips` | Strip series detail page, listing the planches it tells |
| `strip_display` | `/strip/{slug}` | `book-route-strip` | Strip detail page |
| `book_shortcut` | `/b{number}` | `book-route-book-shortcut` | Short link to a book, 301 |
| `strip_shortcut` | `/s{number}` | `book-route-strip-shortcut` | Short link to a strip, 301 |
| `book_listen_index` | *unset* | `book-route-listen` | The books holding a recording, in the language being read |
| `book_listen` | *unset* | `book-route-listen` | A book played: its pages turning along the recording when it carries a `cues` file, its cover and the player otherwise. 404 while the book is still to come (`Book::isToBePublished()`) |
| `book_listen_json` | *unset* | `book-route-listen` | The listening pages as JSON, at the prefix followed by `.json`: each book's recording, cover and fourth cover, pages and timecodes under absolute urls, its serie, credits, videos (their `videoCover`, the 16:9 picture an app shows before playing one) and listens, the address of its own page (null where the site serves none), plus the fields of its own the site lists in `book-listen-data`, and under `openings` the absolute urls of UiBundle's `app-opening` site graphics, the pictures an app shows as it opens, and under each book's `colorings` its drawings to colour out today (see [Drawings to colour on screen](#drawings-to-colour-on-screen)), answered with a weak `ETag` |
| `book_onix` | *unset* | `book-route-onix` | The catalog as an ONIX 3.0 feed (see [ONIX feed](#onix-feed)) |
| `book_onix_forthcoming_cover` | *unset* | `book-route-onix` | The cover of a new version waiting for its day, at `/{onix_prefix}/{slug}/cover.{extension}`, which the feeds point the stores to before it is out; 404 for any other slug, for a book the feed no longer sends and once the version is out |
| `book_release_alert_new` | `/book/release-alert/{id}` | — | Where an address is left to be told a book is out — `noindex` |
| `book_release_alert_strip_new` | `/book/release-alert/strip/{id}` | — | The same for a scheduled planche — `noindex` |
| `book_release_alert_unsubscribe` | `/book/release-alert/{token}/unsubscribe` | — | The link the acknowledgement e-mail carries, opening a page with a button — `noindex` |
| `book_release_alert_unsubscribe_confirm` | `/book/release-alert/{token}/unsubscribe` | — | That button, in `POST` — what actually drops the subscription |

The two indexes share no serie: each one lists the series of its own kind, `Serie::kind` saying which
(`Enum\SerieKind`), and a serie that declares none is filed by what it holds. A planche is listed by the
serie telling it and nowhere else — the serie's page lists them whole, and filters them on who speaks
through `?character=maman` — so the same set is never served at two addresses.

A serie is read *below* the index listing it, sharing its very segment: `/series/my-serie` for the ones
telling books, `/strips/my-serie` for the ones telling planches. Both are the same controller action
under two route names, `BookPublicUrlResolver::serieRoute()` saying which one a serie wears — and asked
under the other segment, a serie answers `301` towards its own. In Twig, `serie_path(serie)` and
`serie_url(serie)` generate them, so a template never has to tell the two apart. `contributor_path(person)`
and `contributor_url(person)` do the same for the page of an author or of an illustrator.

The **categories** are the one family a fresh install serves no page for: their setting ships empty, so a
site upgrading to a version holding them sees nothing appear. Filled in, the index and each category answer
below that segment — `/categories` and `/categories/romans` — and `book_category_path(category)` generates them,
answering `null` for as long as the setting is empty. Their names are printed on a book's sheet either way:
left without a page, a category *is* a keyword, which is what a site wanting tags rather than rayons leaves
them as.

A book and a strip also answer to their **number**, wherever their slug is expected: `/livre/3` and
`/livre/003-le-tracteur` both 301 to `/livre/le-tracteur`. The slug is tried first, so a book actually
named `003-something` is served rather than redirected — the number is a fallback, never a route that
preempts. That is what carries over the numbered urls a site served before it read its catalog by slug.

A slug **cut short** — by a mail client, a forum or whoever copied the link — 301s to the one book or strip
it begins: `/livre/le-tracteur-ro` leads to `/livre/le-tracteur-rouge`. Under ten characters, or when two
slugs open alike, it stays a 404, a guess being no answer.

The **short link** is the same thing said shorter, for a social network where an address is read out and
typed: one letter and the number, `/b3` for a book, `/s3` for a strip. The letter is the site's own —
`h` where the books are stories, `r` where the strips are replies — and left empty, no such url is
served. A number always leads to the row the catalog still lists, never to a version a newer one
replaced (`BookRepository::findOneByNumber()`).

The first segment of each url is a setting, group **Catalogue** in **Configuration**, so a site serves the
catalog in its own language — `books`, `libros`, `planches`. A route path is compiled into the router's
cache, so the prefix can't *be* the path: each route is declared as `/{book_prefix}/…`, carrying it as a
route parameter, and its condition asks `Routing\BookRoutePrefix` whether the segment it was handed is the
configured one. Any other value simply doesn't match and the router carries on with the rest of the site's
routes — without that check, `/{book_prefix}/{slug}` would swallow every two-segment url. Generating a url
needs nothing of this: `BookRoutePrefixListener` puts the prefixes in the router's request context, so
`path('book_display', {slug: …})` keeps taking the slug alone.

**Left empty, a setting takes its pages off the site altogether** — unlike GalleryBundle's own prefix, which
falls back to a default. That is what a site whose books are read under its own routes sets: contes-du-soir.example
reads them as `/histoire/{numéro}-{slug}`, from its own controller, and would otherwise serve every story at
two addresses competing for the same search result. The sitemap and the menu targets follow: a family whose
prefix is empty declares nothing (see `BookSitemapProvider`, `Management\LinkableRouteProvider`).

A site that turns a family off must not use that family's public components either (`Book:Book`,
`Serie:Serie`, `Strip:Card`…) nor the blocks built on them: they link to pages that are no longer served.

### Translating the catalog

A site declaring more than one language reads its catalog in each of them, and **a book stays one row in
every language**: one number, one slug, one set of editions and sales links. What an editor typed on it is
translated beside it, in UiBundle's `site_translation` table (`Service\BookTranslator`): the title and the
summary of a book, a serie, a category and a planche, a character's name and presentation, a person's
presentation, the title of a press cutting or a promotional visual, and the line the books index opens on. A slug, an ISBN, an edition's format, an
age range and a person's own name are not translated.

Every public route has a localised twin — `book_display_localized` beside `book_display`, and so on for the
thirteen pages and the release alert — answering `/{_locale}/livre/{slug}` for each language the site declares
beside the one it is written in, whether the row has been translated yet or not: "/en" is the language the
catalog is read in. The bare url stays the writing language's own, and a site declaring a single language
serves nothing else. `book_path()`, `serie_path()`, `book_category_path()` and `contributor_path()` answer in
the language being read (`BookPublicUrlResolver::resolveLocalizedPath()`), and so do the catalog links stored
in a block (`Service\BookLinkLocalizer`); `resolvePath()` stays the canonical url. The labels this bundle prints
follow the same rule through `book_ui_locale()`, the row's own language answering wherever none is being read.

PHP reading a title off a row lays the language on first, with `BookTranslator::apply()`: the texts are laid
over the row for the render being built and never persisted, which is why it runs on the front's own render
paths rather than on `postLoad` — the back office goes on showing what a row was written in.

The six screens of the back office gain a **Traduire** action and a tab strip above each edit screen
(`?contenu=xx`, ConfigBundle's `ContentLocaleScreen`), offering that language's texts alone - the **Books page**
screen gets the tab strip alone, a single row having no list to carry the action. A duplicate and a
new version carry the translations of what they copy, a row removed for good takes its own away
(`Listener\BookTranslationPurgeListener`), and the trash keeps them.

This is not the translated **edition**: a book sold in another language as a book of its own — its own ISBN,
its own page — is still bound to its original, and `book_translations()` lists that family. Translate a row
when the words change and the book does not; publish a book of its own when it is sold as one.

### Display pages

The three detail pages — a book, a serie, a planche — are laid out mobile first: one column, in source
order, and the wider steps are what a screen adds rather than what a phone has to undo. Each opens on a
hero carrying the page's only `h1`, which is why the templates leave the layout's own `title` block empty.

The catalog page lists what the site says it lists: `BookCatalogProviderInterface` (tag `book.catalog_provider`)
answers with the books and with the word the site gives them, and null hands the page back to the bundle's own
published books. It is deliberately not part of `BookCustomizationProviderInterface`, which names a catalog's
vocabulary — which rows a page lists, and in what order, is a query and not a word. A site reading a story as
out on a date of its own answers here rather than overriding the controller.

The three listings — the catalog, the series, the planches' series — **grow as the visitor scrolls** rather
than turning pages: UiBundle's `infiniteScroll` controller fetches the page the listing's own "next" link
points at and appends the cards found there. That link is an ordinary link to the next page, so a visitor
without javascript, and a crawler, follow it as they always did. A site rendering its own listing marks the
grid the cards land in by passing `infinite="true"` to `Book:Books`, `Serie:Series` or `Strip:Cards` — the
attribute the controller reads the fetched page through, which only the listing that grows may carry.
Passing `:priority="true"` as well has the listing's first cover (two for `Book:Books`) fetched first rather than lazily: set it only on
the listing opening its page, as the three index pages do.

The summary is not one of those sections: it is the sentence a book opens on, printed by `Book:Resume` under
the hero and outside the grid, with no title and no anchor — a summary is not a destination anyone jumps to.

A book's and a serie's sections are named once, by `book_sections(book, locale)` and `serie_sections(serie, locale)`
(`Twig\BookSectionsExtension`), in the language handed — the row's own without one — and the page reads that list twice: once by the hero, which offers the
sections a reader comes for, once to decide what to render. A section is therefore never offered by a
button without being on the page, nor rendered without an anchor pointing at it — `pages`,
`podcasts`, `apercu`, `crowdfunding`, `shops`, `presse`, `marketing`, `printables`, `informations` for a book,
`characters`, `books` and `strips` for a serie. Each section wears UiBundle's `toc-target`, which leaves the room a resting
summary bar would cover, so a jump doesn't land a title under it.

A serie's page closes on its flyer (`Serie:Flyer`), after its blocks wherever `book-serie-blocks` lays them: the PDF
laid in the « Flyer » field of the serie's screen, its first page (cut by UiBundle) beside a button opening it, and
nothing at all for a serie holding none. `book_serie_get` names its path.

No page of this bundle carries a summary of anchors: the hero's own row of buttons opens what a reader
looks for — `pages`, `podcasts`, `apercu`, `shops`, `presse`, `marketing` and `printables`, in the order the page
lays them out and only those it actually holds — and the bar overflowed on a phone where that row wraps.
Buy keeps the full color, every other button is stated quietly, and the labels come from the `book`
translation domain, in the language being read — the book's own where none is (`book_ui_locale()`). The page therefore keeps its
whole width; the second column is only opened for a site adding a summary of its own
(`sass/_book.scss`, `.book-page:has(> .book-page__toc)`). A planche gets the same skeleton: it has one
picture and a line or two around it. `Strip:Breadcrumb` opens the page with where the planche sits (the
listing, its serie, itself), and `Strip:Previous`/`Strip:Next` lay the way to its neighbours over the
planche itself, as GalleryBundle does over a photo: they fade out at rest where there is a pointer to bring
them back, and stay on where there is none.

What a planche's page shows is what the site reads planches for, setting **`book-strip-card`** in group
**Catalogue**: `image` for a comic strip, whose page is the drawing with a line or two under it, `text` for a
site whose planches are replies, whose page is the card and nothing else. A reply set as a drawing *and*
transcribed would otherwise be read twice on the same page, the second time in a picture no screen reader
reaches and no visitor can select — so on `text` the planche's medias are no longer printed, and its card
takes back the square shape it wears in the listing (`--book-strip-card-full-size`). The medias stay: they
are the page's `og:image` and its structured data's `image`, and they stay editable from the planche's own
back-office screen.

#### Editing a section from the page itself

Whoever the back-office lets in (`site-role-editor`, the role the three CRUD screens now sit behind —
the raw table exports and the two actions of the trash stay at `site-role-admin`) hovers a
pencil over each section of a display page: it opens that entity's EasyAdmin edit screen straight on the
field the section is written in — the summary on `summary`, the videos on the `videos` collection, the
the pages on the `pages` collection, the editions, the shops and the podcasts on the `editions` collection, and so on. It is
UiBundle's own overlay (`assets/js/block-edit-overlay.js`, the button it floats over anything carrying
`data-block-edit-url`) and its own `focusField` query param (`assets/js/field-focus.js`, which opens the
right tab, scrolls to the field and focuses it) — nothing of it is written here beyond the map of
anchor to property, `book_edit_urls(book)`, `serie_edit_urls(serie)`, `strip_edit_urls(strip)` and
`contributor_edit_urls(person)` (`Twig\BookEditUrlExtension`). A section written on another screen than the
entity's own — a serie's list of books, which each book carries itself — is deliberately left without a pencil rather than given one
leading nowhere. A site overriding a display component keeps its pencil by passing the `editUrl` it
receives down to the card it prints. The blocks composed at the foot of a page hover the same pencil,
through `Management\BookBlockEditUrlProvider` — UiBundle's own `focusBlock`, which opens that block's
row in the accordion of the entity's form.

Every template is overridable in `templates/bundles/c975LBookBundle/`. **A site overriding one of these
must check its props**: `Book:Videos`, `Book:Presses`, `Book:Marketings` and `Book:Serie` now take the
`book` itself rather than the collection, so they can print their own title in the book's language, and
`Book:Links` takes a `lang`. The language switch moved from `Book:Informations` to `Book:Hero`, beside the
title.

#### Rephrasing a summary

The `summary` of a book, a serie and a planche is typed in UiBundle's own Trix editor
(`c975L\UiBundle\Form\TrixEditorType`) rather than EasyAdmin's `TextEditorField`: its widget is where
**Donovan**'s rephrase button is wired, EasyAdmin's own rendering through a different form block, which
would leave these three the only rich-text fields of the back office without it. The button appears once
the rephrase feature is configured in UiBundle, and stays absent otherwise.

### Categories

A serie says what a book **belongs to**; a category says what it is **about**. The two answer different
questions, so a book sits in one serie and carries as many categories as it deserves — or none.

`BookCategory` is flat and many-to-many: no parent, no tree. That is on purpose. The trade's own
classifications — CLIL in France, Thema and BISAC abroad — *are* trees, because a store carrying millions
of titles has no other way to be walked; a publisher's catalog of a few dozen would get nodes holding three
books. What such a catalog actually needs is a word, and a book carrying several of them. Where the
professional code matters — a publisher distributing through a wholesaler is asked for it — the category
carries one code per classification, CLIL, Thema and BISAC (`BookCategory::getCodes()`, keyed by
`Enum\BookSubjectScheme`), handed to the stores by the [ONIX feed](#onix-feed): the norm without the tree.

A flat category with a page of its own **is** a tag, once the tag has an address. So the bundle ships one
family and not two, and which of the two words a site uses is a matter of translation, not of storage:
override `label.category`, `label.categories` and the `label.categor*` keys around them to read *Genres*,
*Thèmes*, *Rayons* or *Tags*.

**Nothing appears until the site asks for it.** Create no category and the catalog is exactly what it was.
And the `book-route-categories` setting ships *empty*, unlike every other prefix: no index, no category
page, no sitemap entry — the names still print on a book's sheet, as plain words. Fill it in and the pages
answer below that segment, `book_category_path(category)` starts returning an address, and the names become
links (see [Routes](#routes)).

The screen sits under **Catalogue** in the back office, laid out like the series' one — drag to reorder,
the *Masqué* switch, the trash, the copy, the exports, and the blocks composing the category's page. A book
is filed from its own screen, in an autocomplete field beside the serie.

```twig
{# The categories of a book, the ones the site actually serves - a hidden one answers 404 #}
{% for category in book.shownCategories %}
    <a href="{{ book_category_path(category) }}">{{ category.title }}</a>
{% endfor %}
```

On a page composed in blocks, `book_categories` prints the categories holding at least one shown book, and
`book_books` narrowed down to a category slug prints that shelf alone (see [Blocks](#blocks)).

### Who peoples a serie

A serie of planches has characters, and they used to be said in two places at once: a comma-separated list
of names typed on every planche, which could name a character without being able to draw one, and a block of
cards a site composed by hand to present them. `Character` replaces both. It is held by its serie — two
series may people themselves with a *Papa* who is not the same person, so a slug is unique inside a serie and
not across the site — and carries the name, the slug the urls are built on, the presentation and the faces.

A face uploaded once is worn by the chip of every planche that character speaks in, and the presentation read
on the serie's page is the very row the planches point at. `Character::$groupName` parts one serie's people
into more than one row — *heroes* and *villains* of the same books, told apart on the page without being two
series; left empty, they are presented as one.

The screen sits under **Catalogue**, like the series' one — drag to reorder, within each serie — and a planche
picks who speaks from it rather than typing names. `Serie:Characters` draws the section on the serie's own page, in UiBundle's `portrait` variant,
so a site that composed those cards by hand keeps the styling it already had and can then drop the block. That
section is written for the serie whose people carry a presentation or a portrait: where they are bare names,
the row of chips under the planches says them already, and no section repeats it.

Upgrading a catalog whose planches carried the names as text, `c975l:book:characters:from-strips` writes one
character per distinct name and the links to them — see [`UPGRADE.md`](UPGRADE.md), which names the two
migrations it runs between:

```bash
php bin/console c975l:book:characters:from-strips --dry-run
php bin/console c975l:book:characters:from-strips
```

A serie's archive carries its people whole, portraits included, so a restore puts back the rows an editor
wrote rather than bare names (see [Export / import the catalog](#export--import-the-catalog)).

### Editions

A book is published in more than one form, and each has its own identifier: the paperback, the ebook, the
audiobook, the illustrated edition, the translation's own audiobook. They used to be three `isbn_*` columns
on the book, which said nothing of what each one was and could not hold a fourth. Each is a `BookEdition`
row now, the same move `BookLink` made for the stores:

```twig
{# every edition: its name, its ISBN, what it is physically and how many pages it holds #}
{% for edition in book.editions %}
    {{ book_edition_label(edition, book.language) }} : {{ edition.isbn|isbn }}
    {% if edition.format %} - {{ edition.format }}{% endif %}
{% endfor %}

{# one edition by name #}
{{ book.getEdition('audio')?.isbn }}
```

**An edition says what the book comes out under and nothing more** — its ISBN, its size, its page count,
and the public price the [ONIX feed](#onix-feed) announces (`price`, in cents tax included, and `currency`).
The files and the platforms belong to the book and are edited under the gesture they serve: the recording
under "Listen" beside the podcast apps, the stores under "Buy". A paperback and an ebook of the same story
are sold at the same addresses, and neither has pages of its own to upload. A digital edition whose public price
is 0 makes the book free: its "Buy" section becomes "Get it free" (`Book::isFree()`).

**Each edition is edited in a panel of its own**, unfolded in the "technical informations" tab of the book
(`BookEditionType`, an accordion entry). Deleting an edition takes nothing else with it.

**The date is the book's, and it is the only one**: an ISBN is reserved long before the book it names, and
a book with no date, or with one still to come, says "à paraître" on its page. That single date is what a
catalog listing published books asks (`BookRepository::publishedQueryBuilder()`).

**Upgrading from the `isbn_*` columns** — the editions are minted from the columns, which are then dropped.
Adjust the kinds to the ones your site declares:

```sql
INSERT INTO book_edition (book_id, kind, isbn, position)
    SELECT id, 'paper', isbn_paper, 0 FROM book_book WHERE isbn_paper <> '';
INSERT INTO book_edition (book_id, kind, isbn, position)
    SELECT id, 'digital', isbn_digital, 1 FROM book_book WHERE isbn_digital <> '';
INSERT INTO book_edition (book_id, kind, isbn, position)
    SELECT id, 'audio', isbn_audio, 2 FROM book_book WHERE isbn_audio <> '';
```

### Publishing a strip from a manifest

A planche can be written without the back-office, by a script or a runner on another machine, through `php bin/console c975l:book:strip:publish <manifest.json> [--dry-run]`, run where the catalog lives (`--env=prod` over ssh, the files sent beside the manifest first):

```json
{"serie": "catalog", "number": 11, "title": "item-1", "published": "2026-12-03", "summary": "<p>…</p>", "characters": ["item-2"], "sourceUrl": "https://example.com/item-1", "page": "011-page1.jpg", "panels": ["011-Cases-page1.jpg", "011-Cases-page2.jpg"]}
```

The planche of that number in the serie is brought up to date, or created with the serie's slug followed by its title's, suffixed `-2`, `-3`… when another planche already carries it. It is saved **visible**, the listings showing it only from its `published` day on, which is how a planche is scheduled. Its page and panels are uploaded through Vich in the manifest's order, in place of those it had, and a manifest naming no file leaves its medias as they were. A character the serie does not hold is left out with a warning, never created under a name that may be misspelt; a file missing or out of the manifest's folder, a day not written `YYYY-MM-DD`, or a planche of that number in the trash (to restore first), refuses the whole manifest, nothing written. The last line printed is `STRIP <id> <address>`, for the caller to link the planche.

### Publishing a book from a manifest

A book can be written the same way, editions and files included, through `php bin/console c975l:book:publish <manifest.json> [--dry-run]`, run where the catalog lives (`--env=prod` over ssh, the files sent beside the manifest first):

```json
{"slug": "item-1", "serie": "catalog", "title": "item-1", "published": "2026-12-03", "language": "en", "summary": "<p>…</p>", "age": "4-8", "translates": "item-0", "categories": ["catalog"], "contributors": [{"contributor": "item-2", "role": "narrator"}], "medias": {"cover": "cover.jpg", "cover_back": "back.jpg", "page": ["page1.jpg", "page2.jpg"]}, "video": "film.mp4", "editions": [{"kind": "digital", "isbn": "9780000000001", "pages": 16, "format": "…", "price": 0, "currency": "EUR", "channels": ["shop", "onix", "google", "apple"], "files": {"pdf": "book.pdf", "booklet": "booklet.pdf", "epub": {"file": "book.epub", "readAloud": true}, "epub_sample": "sample.epub", "cover_front": "front.jpg"}}, {"kind": "audio", "isbn": "9780000000002", "files": {"audio": "book.mp3", "cover_front": "square.jpg"}}]}
```

The book of that slug is brought up to date, or created under it with its serie's author and illustrator. It is saved **visible**, shown from its `published` day on, linked both ways to the book it `translates` (`Book::translates()`). Its categories and contributors are replaced when the manifest names them, one the site does not hold left out with a warning. A media or an edition file is uploaded through Vich in place of those of its kind, the others kept; an edition is found by its kind or added, a file sold at the edition's price unless it names its own, a cover never sold. Its `video`, an MP4, is laid on the video the book already shows from a platform, whose address stays what the page plays, the file being what the listening JSON gives an app; a book holding none gets one. The picture shown before it is played goes under `medias`, as `video_cover`. A file missing, out of the manifest's folder or in an extension its kind does not take, a kind, a channel or a role the bundle does not know, a file its edition does not hold, an ISBN, a format or a currency longer than its column, a price below zero, an age over 20 characters, a slug other than lower case words joined by hyphens, a language other than `fr`, `en`, `es`, `it`, `no`, `pt`, `sv`, `nl`, `de`, `fi`, `da`, `pl`, `el`, `ro`, `cs`, `sk`, `hu`, `bg`, `hr`, `sl`, `et`, `lv`, `lt` or `is`, a book to translate that is not there or is the book itself, a day not written `YYYY-MM-DD` or a book of that slug in the trash refuses the whole manifest, nothing written. The book is then written into the shop as saving it in the back-office does (`BookShopPublisher`, its product coming out the day the book's first version does, showing only that day before it), the ONIX and Google Play Books feeds reading its editions' channels. The last line printed is `BOOK <id> <address>`.

With `"newVersion": true`, a book already out is **replaced by a new version on its day**: until then the manifest and the files it names are kept under `var/book/versions/<slug>/` and nothing is written, the book staying online as it came out; on its day `c975l:book:publish --pending` (run nightly at 00:00 by `BookMaintenanceTaskProvider`) sets aside what came out as the versions gesture does (`BookVersionPublisher::setAside()`, the twin titled with `label.previous_version_suffix`), then writes the manifest, the book keeping its address. A manifest due today sets aside at once; a book never out, or already replaced, is only brought up to date. So is a book whose manifest keeps every ISBN it came out under: it is the same book, which keeps its day and is neither set aside nor withdrawn. With `"withdrawPrevious": true` beside it, what came out is **withdrawn everywhere** on that day: the twin's editions go out of print, so the shop sets their items aside, the ONIX and the Google Play feed announce them out of print (their files no longer handed over) and Apple Books takes them off sale, less an edition whose ISBN the new version keeps, still on sale under it; Kobo and the stores fed by hand are left to the editor.

### Duplicating a book, a serie or a strip

The index and the edit screen of each of the three carry a **Dupliquer** action (`site-role-editor`, same
role as editing): it copies the row with everything hanging off it, saves it and opens the copy for editing
straight away. A book brings along its editions, its files, its platform links, its press, its videos, its
marketing, its documents to print and its blocks — each file and each link copied exactly once. It **leaves the versions behind**:
a duplicate is a new book the editor then qualifies, where chaining one book behind another is the
versions gesture's own doing. A serie brings its covers, its logos, its flyer and its blocks, and **leaves its books and its
strips with the original**: they belong to the serie they were published in, and duplicating one is its own
decision, taken book by book. A strip brings its plates and its blocks. Each row copied brings its translations
too, blocks and pictures included (UiBundle's `TranslationCopier`), written once the copy is saved.

The copy is a new row from top to bottom: its title carries a `(copie)` suffix, its slug is freed of any
collision (`UniqueSlug`), it is **saved set aside** (*Masqué* ticked) — a book, a serie or a strip copied
would otherwise enter the catalog, the listings and the feeds at once, under the original's date and ISBN —
and every uploaded file is copied on disk rather than shared with the source —
the copy runs back through Vich's normal pipeline (`ReplacingFile`), so deleting one of the two never takes
the other's image with it. Everything else is carried over as it stands, an ISBN included: the copy is made
to be reworked, and what has to change is the editor's call. `Service\BookDuplicator` builds that graph and
persists nothing, so a site can call it from a command or a listener of its own.

### Publishing a new version of a book

A book rewritten, revised or newly illustrated is not one more edition — every edition exists for both
texts. It is a book of its own, and the **Publier une nouvelle version** action of the book's screen
(`site-role-editor`, beside the copy) is what brings it out: the book **keeps its address and its
identity** — its id, its slug, its readers' ratings, its blocks, its translations — and a twin is born
carrying what came out so far, its editions among them. The book starts again with editions to fill. The twin
carries the translations of its summary, copied over as it stands, and not of its title, which is the editor's own.

The address is the point: it is the one outside links carry and the one a search engine indexes, so it has
to lead to the most recent text. The twin only leaves the catalog (`Book::$newerVersion`): it keeps its
page, its ISBN and its place in the sitemap, and a reader reaches it from the search or from the book
replacing it, whose informations name it. Both ends of the link read — the old page names the new as
readily as the reverse (`book_versions()`, `Twig\BookVersionExtension`).

A third version chains onto the second rather than beside it: a book already replaced is not replaced
again, it is the version replacing it that comes in versions in its turn. `Service\BookVersionPublisher`
builds that graph, so a site splitting an already published catalog can call it from a command of its own.

### Telling readers a book is out

A book with no date, or with a date still to come, carries a **Me prévenir de la parution** link on its
page. It leads to a page of its own — the sheet's html is handed to a shared cache per fragment, where a
form needs a session and a csrf token — asking for one thing, an e-mail address, behind the honeypot and
the hourly limiter every public form of the ecosystem is served under (`book_release_alert`).

**One address, one e-mail, and then nothing.** The subscription is acknowledged straight away by a first
message, which is the only thing sent before the parution and the only way out offered until then: it
names the book as a link to its page and carries the unsubscribe link, so somebody whose address was typed
by a third party leaves from there. A site declaring no `site-url` has no absolute address to write those
links around: `subscribe()` raises before the row is written rather than recording an address with no
acknowledgement anybody could act on. That
link **opens a page carrying a button** rather than unsubscribing on sight: the mail gateways that walk
every address of a message before it is read — Outlook's Safe Links, an antivirus — would otherwise take
the reader off the list minutes after they asked to be on it. The
day the book comes out, `c975l:book:release-alerts:send` writes the one message the whole list exists for
and **deletes the row with it** — a book is published once, so nothing is left to wait for and nothing
left to keep. The parution e-mail carries no unsubscribe link for that reason: there is no longer anything
to unsubscribe from.

```bash
# Scheduled by the bundle itself (Scheduler\BookMaintenanceTaskProvider), nightly - a book is
# dated to the day, so it comes out at 00:00 and the first run of the night tells everyone waiting.
# Nothing to add to the site's MaintenanceSchedule, and this is only how to run it by hand
php bin/console c975l:book:release-alerts:send
```

The same run drops the waiting lists of books announced and never published (24 months, see
`Service\BookReleaseAlertService::PENDING_RETENTION_MONTHS`), and prints what is left waiting: a queue
that stops going down is how a site finds out its mailer is refusing. A book deleted takes its list with
it, and `--limit` (50 by default) says how many are written to in one run.

An address the mailer keeps refusing is counted rather than retried for ever: past three failed nights the
row is dropped, and the queue is read by that count first, so a handful of dead addresses no longer fills
every run's batch from the head of the list.

Which books are written about is `BookRepository::publishedQueryBuilder()`'s own reading, asked in the
database rather than in PHP: a book set aside, one of a serie set aside, one in the trash or one replaced
by a newer version is not published, and nobody is told about it. The subscription form reads those same
conditions (`Book::isShownInCatalog()`), so an address is never taken for a book the nightly run would
skip — the acknowledgement would have promised a message that never comes.

**A planche dated ahead is waited on the same way.** Its page shows UiBundle's hero — the
breadcrumb, its title, its day, the link to be told and the way to its serie — while its reply and its
drawing stay hidden until then. The row names the planche in place of a book (`BookReleaseAlert::$strip`),
an undated planche is a draft nobody can subscribe to, and the nightly run reads
`StripRepository::publishedQueryBuilder()`'s conditions for it (`Strip::isShownInCatalog()`).

The messages are `EmailTemplate` rows an admin composes, `book_release_alert_confirmation` and
`book_released` for a book, `strip_release_alert_confirmation` and `strip_released` for a planche, seeded by `php bin/console c975l:ui:email-templates:ensure` and sent under the site-wide
`email-*` addresses — this bundle declares no address of its own.

### Posting the catalog on social networks

Where the site installs SocialBundle, its scheduled publication draws from the catalog through two
`SocialContentSourceInterface` services, autoconfigured: `BookSocialContentSource` (`book`) hands out the
published books, oldest first, and recalls each one 90 days after it last went out - its series of books
being groups too (`ScopedSocialContentSourceInterface`), so one series of posts takes some of them and
another the rest, a book of no series left out once some are picked;
`StripSocialContentSource` (`strip`) hands out the published planches, oldest first, never twice. Each
post carries the public page's address, the cover or the planche's page as its image, the summary and the
serie, in the book's language. A row with no public address — `site-url` unset, or its pages not served on this site — is never
handed out, and a row taken off the site since its post was prepared is dropped. A planche scheduled for a day to come is a content already, so the teaser prepared for its day can name it as its `source` (`c975l:social:draft`), the series still drawing only from the planches out. Which rows went out where
is SocialBundle's to record; a site without it never asks.

Both sources also implement `BrowsableSocialContentSourceInterface`, so a post's content can be changed on its screen with SocialBundle's "Changer le contenu": another book or planche still free is picked among the latest published - a book in its own series, `getContentScope()` answering the series' id (null for a book of none, and always for a planche). Where SocialBundle is installed, the books and planches admin lists gain a "Réseaux sociaux" column whose badge says whether a post holds the row — reserved by a draft or published, with the date — read through the optional `SocialContentStatusProviderInterface` for the rows of the page shown (`c975L\UiBundle\Controller\Management\Trait\SocialStatusCrudTrait`, shared with the other bundles' lists); on a site without SocialBundle the column simply isn't there.

### Trash, redirects and 410

**Deleting takes a row off the site, it does not lose it.** A serie, a book, a strip or a person deleted
from its index goes to the **trash** (`isDeleted`): the row, its files, its versions and its blocks stay exactly as
they were, and its public page answers **410 Gone** rather than the 404 an url that never existed gets —
which is what a search engine drops an indexed page on. Each index carries a **Corbeille** toggle listing
what left the site, where every row offers **Restaurer** and **Supprimer définitivement** (both
`site-role-admin`, the rest of the screen staying `site-role-editor`). Ticked rows go to the trash together, and
an admin empties the trash the same way — its batch **Supprimer définitivement** keeps the
refusals below, is refused to an editor before its first row and says once how many rows went. A trashed row leaves every public
listing, the search components, the sitemap and the serie autocomplete of the book and strip forms — the
repository queries filter on the column, so a site calling them through `BookService`, `SerieService` or
`StripService` gets that for free.

**A row in the trash still owns its slug** — `UniqueEntity` counts it like any other, so that url cannot be
taken by something else while it sits there, and a restore never collides. An admin who cannot reuse a slug
should look in the trash for what still holds it.

**A serie is refused the trash while it still holds a book or a strip**, trashed ones included: what it
holds would otherwise stay on the site naming a serie that is not on it any more. Move them to another
serie — or remove them — and the serie follows. **A person is refused the trash while a book or a serie
still credits them**, for the same reason and with the same remedy: credit somebody else, or take down what
names them.

**Removing for good leaves the url answering.** The 410 the trash serves only lasts as long as the row can
be restored, so `deletePermanently()` writes a `Redirect` row with `gone: true` on the path the row used to
answer, which ConfigBundle's `RedirectSubscriber` keeps serving for good. Redirects that pointed at that
url become `gone` rows too rather than dangling, and a destination an admin set up by hand is left alone —
it says more than a dead end. A book other books name as their original detaches them on the way out, that
column being the one thing Doctrine doesn't clear on its own.

**Renaming keeps the old url reachable**: changing a slug creates (or refreshes) a permanent `Redirect`
from the old public path to the new one, and drops the row pointing the other way, so renaming back and
forth can't build a loop. A site serving a family elsewhere — an empty url prefix, see
[public routes](#routes) — gets no redirect row at all: there is no url of ours to speak of.
`Service\BookTrashManager` holds all of it, so a command or a listener of your own can call the same thing.

The 410 itself is rendered by the app's own error template (`templates/bundles/TwigBundle/Exception/error410.html.twig`);
SiteBundle ships one, and a site without it gets Symfony's default error page.

### Setting a row aside

**A row can be taken off the site without being deleted.** Each of the four index screens carries a
**Masqué** switch (`hidden`, one boolean column shared by `Serie`, `Book`, `Strip` and `Contributor`
through `Entity\Trait\HideableTrait`), toggled straight from the row or from its edit screen. Ticked, the row is
off the site for exactly as long as it stays ticked: it leaves every public listing and every search, its
page answers **404**, and the sitemap stops declaring it at its next run (`c975l:sitemaps:create` — the
file is written when the command runs, not on the click). Nothing of it is touched — its files, its blocks,
its editions and its place in its serie are all still there — so a book set aside mid-rewrite comes back
whole by unticking the box.

**It is not the trash, and the two answer differently.** A trashed row is on its way out and says so with a
410, which is what makes a search engine drop the page; a row set aside was never taken away, so its page
answers a plain 404. Use the trash to remove something, the switch to see the site without it.

| | Means | Answer | Where |
| --- | --- | --- | --- |
| `isDeleted` | deleted, restorable | 410 Gone | the index' **Supprimer** action, the **Corbeille** toggle |
| `hidden` | not shown, nothing lost | 404 | the **Masqué** switch on the row |

The filtering lives in the repositories, so a site reading its catalog through `BookService`,
`SerieService` or `StripService` gets it for free — the listings, the search, the previous/next bar of a
planche, the character chips, the numbered urls and the short links,
the linkable routes offered to a menu, and the sitemap. A person set aside leaves the index of people, their own page and the author and illustrator
autocompletion of a book alike. A serie whose every book is set aside stops heading
a section with nothing under it, and a book or a planche of a serie set aside leaves those listings with it,
its own page answering 404 — and
wherever a site prints the trail itself, the serie is named there without a link. What still lists a hidden row on
purpose is the back office: its index shows it, its switch on, and `BookRepository::findAll()` — the link
health check — still walks it.

**A serie is refused the switch while it still holds a book or a planche that is shown**, the same guard the trash
carries: each of them would go on naming a serie whose own page has just started answering 404, which the
`urls-book` health check reports as a broken link. Set them aside first - what is already hidden, or in the trash,
holds the serie back from nothing. The switch is put back and a message says why, on the index as on the form.

`hidden` travels with the [export/import archives](#export--import-the-catalog): a catalog moved to another
environment arrives in the state it left. An archive written before the column existed reads as shown.

### Customizing the catalog

What one site adds to its books is declared through `BookCustomizationProviderInterface`, not by overriding
`BookCrudController` — the screen stays the bundle's, and an app upgrading gets its improvements:

```php
namespace App\Management;

use c975L\BookBundle\Contract\BookCustomizationProviderInterface;

class BookCustomizationProvider implements BookCustomizationProviderInterface
{
    // The kinds of files this site's books hold, offered by the media form - none declared leaves the field out of it
    public function getMediaKinds(): array
    {
        return ['page' => 'Page', 'audio_mp3' => 'Audio MP3', 'trailer' => 'Bande-annonce'];
    }

    // The editions this site publishes - none declared falls back to the bundle's paper/digital/audio
    public function getEditionKinds(): array
    {
        return ['original_digital' => 'Originelle numérique', 'illustrated_paper' => 'Illustrée papier'];
    }

    // The parts someone takes in this site's books beyond signing or drawing them - none declared falls back to the bundle's narrator/translator
    public function getContributorRoles(): array
    {
        return ['narrator' => 'label.role_narrator', 'colourist' => 'Coloriste'];
    }

    // The levels this site files its documents to print under, in this order, each captioning its documents - none declared asks for no level and captions them by their titles
    public function getPrintableKinds(): array
    {
        return ['beginner' => 'Débutants', 'advanced' => 'Confirmés'];
    }

    // How this site lays out a book's page: the order, the words, the look, and what it adds inside a card
    public function getSections(): array
    {
        return [
            'resume' => [
                'anchor' => 'id.idea', 'label' => 'label.idea', 'domain' => 'messages',
                'icon' => ['images/lightbulb.svg', 'white', 24, 24],
                'animation' => 'slide-in-right',
                'template' => 'story/_idea.html.twig',
            ],
            'shops' => ['label' => 'label.shops', 'domain' => 'messages', 'template' => 'story/_shop_button.html.twig'],
            'edition' => ['animation' => 'slide-in-left'],
            'informations' => ['icon' => ['images/key.svg', 'white', 24, 24]],
        ];
    }

    // A plain form type mapped on Book::$data, holding the fields no other site has - null for a site adding none
    public function getDataFormType(): ?string
    {
        return StoryDataType::class;
    }
}
```

#### Laying out the page

`getSections()` is what lets a site follow the bundle's page rather than draw its own. The keys are the
sections themselves — `resume`, `apercu`, `pages`, `edition` (which dresses every edition's section at
once), `shops`, `podcasts`, `presse`, `marketing`, `printables`, `serie`, `informations` — and **the order of the array is
the order of the page**, a key left out coming after the declared ones, where the bundle puts it. A site
declaring nothing gets exactly the page it always had.

Per section: `anchor` (the id the summary jumps to) and `label` (the card's title) are looked up in `domain`
— the `book` catalog unless the site names its own — in the book's own language, an untranslated one
printing as it stands. `icon` is what `c975LUi:Card:Card` takes. `animation` is the very entrance effect a
block carries (UiBundle's `animate-scroll.js`, same `data-animation`), the page mounting that controller
only when a section asks for one. `template` is a fragment of the site's, included **inside** the card with
`book` and `section` at hand — which is where a shop button, a smartlink or a field of the site's own goes,
rather than in an override of the whole component.

The sections are held in the cache the blocks are held in, one entry per book and language, emptied when
anything they print changes and at midnight. They stay live for an editor, and for every visitor as soon as one
section declares `cache: false`, or carries a `template` without `cache: true` — a fragment may print something
of one visitor, a form and its csrf token, so it is held only when the site says it can be.

#### Adding a section book by book

`getSections()` places a rubric on every book. A section that only some books hold — games drawn from a
story, a recipe with its ingredients — comes from UiBundle's `PageSectionProviderInterface` instead
(autoconfigured): for the page `book`, the provider returns a `PageSection` per book that has something to
show, and none otherwise. It is laid right after the section its `after` names (the page's end when the book
holds none of that key), printed in the card every section takes with its `template`, `book`, `section`
and the `context` it carries, and offered by a button in the hero unless `offered` is false. A key the page
already holds, or one of the bundle's own sections, is never laid. `cacheable: true` lets the page hold it in its
cache, emptied at midnight and on the `book_catalog` tag: a provider printing data of its own invalidates that tag
when the data changes, or leaves the section live:

```php
public function getPageSections(string $page, object $subject, string $locale): iterable
{
    if ('book' !== $page || !$subject instanceof Book || [] === $games = $this->games($subject)) {
        return [];
    }

    yield new PageSection('games', 'Play', 'book/_games.html.twig', ['games' => $games], after: 'printables', cacheable: true);
}
```

A label is passed to the translator, so it can be a key of the `book` domain as well as plain words: a
string the catalog holds no entry for is printed as it stands.

The fields of `getDataFormType()` are stored in `Book::$data`, one JSON payload rather than a column each —
same reasoning as UiBundle's `Block::$data`: what a single catalog needs is a form type it declares, no
schema migration for every app running this bundle. The form type is a plain one, mapped on the array:

```php
class StoryDataType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('idea', TextType::class, ['label' => "L'idée de", 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => null, 'empty_data' => []]);
    }
}
```

Read back by name, never as a raw key spelled out in a template: `book.getDataValue('idea')`.

**Anything the database itself has to filter, sort or join on stays a real column** — an ISBN is a
`BookEdition` row, a publication date is a column. `data` holds what only one site displays.

### Links

Where a book is read, listened to or watched is held by `BookLink`, one row per platform, rather than by a column per store as it used to be. The row holds the address itself and the platform as a plain string — the site's own vocabulary, the bundle's `BookLinkKind` standing in as the default catalog when a site declares none:

```twig
{# every store, every podcast platform, as its own card #}
<twig:c975LBook:Book:Shops book="{{ book }}" />
<twig:c975LBook:Book:Podcasts book="{{ book }}" />

{# or one platform, asked for by name #}
{{ book.link('epub_kobo').url }}
```

`url` holds the whole address, pasted as the platform hands it over, the way SiteBundle's `CollectionItem` holds one. What an address carries beyond the book — an affiliate identifier, a country, a format anchor, a podcast naming its show as well as its episode — belongs to the site and is kept that way, the bundle rebuilding nothing.

**Google Play affiliation** — the one identifier a site would otherwise paste into every Google Play address is held once, by the `book-gplay-affiliate` setting (sensitive, so it is stored encrypted and masked in the back-office). `book_link_url()` adds it as `PAffiliateID` to an address on `play.google.com`, and to that host only:

```twig
{# the stored address, plus the configured affiliate on a Google Play one #}
<twig:c975LUi:Image:Link url="{{ book_link_url(link) }}" … />
```

The stored address opens the right page on its own — the setting left empty changes nothing, and an address already carrying its own `PAffiliateID` is never overwritten. Printing `link.url` directly hands over the address exactly as it is stored, affiliation included or not.

**Declaring your own platforms** — a site selling in a shop the bundle never heard of names it in its provider (see [customizing the catalog](#customizing-the-catalog)), each platform saying what it is called, which card it prints in (`epub`, `audio`, `podcast`, `video`) and the icon standing for it:

```php
public function getLinkKinds(): array
{
    return [
        'epub_bookshop' => ['label' => 'Bookshop', 'group' => 'epub', 'icon' => 'images/bookshop.svg'],
    ];
}
```

Declaring one replaces the bundle's catalog whole. A template reads a link through `book_link_label()`, `book_link_icon()`, `book_link_url()` and `book_links_of(book, 'epub')` — the entity answers none of the three, the vocabulary being the site's and not the row's.

**A book credits more than its author and its illustrator.** Those two are columns of the book, being the
two it takes from its serie when it names none; every other part — the voice that read it, the pen that
carried it into another language — is a `BookContributor` row joining the book and the person, with the
part it names. The rows are written on the book's screen, under the "Participants" fieldset, and the sheet
prints one line per row under the author and the illustrator, the part said in the site's own vocabulary
(`getContributorRoles()`, falling back to `BookContributorRole`'s narrator and translator). A person's page
lists what they only narrated or translated beside what they signed, and the index of people counts them as
credited. **What someone did is said under their name** — on their page and on their card alike, read from
what credits them (`Contributor::getRoles()`) rather than from a field of their own, the two columns of a
book coming before the parts its rows name.

**A person carries their own platforms** — their author page at a store, not one book's — held by `ContributorLink` in the same shape and read from the same vocabulary. They are written under the "Buy" fieldset of their screen, and their page prints them in the card a book's page prints, under the same anchor:

```twig
{# the site's own shop at the head and accented, then the stores #}
<twig:c975LBook:Contributor:Shops contributor="{{ contributor }}" />
```

### ISBN filter

Format a raw ISBN string in Twig:

```twig
{{ book.isbn|isbn }}
{# Outputs: 979-10-92030-14-3 #}
```

### Blocks

`Book`, `Serie`, `Strip`, `Contributor` and `BookCategory` implement UiBundle's `HasBlocksInterface`, so their pages are composed in the back-office with the kinds of UiBundle (`hero`, `text_section`, `image`, `slider`, `cta_band`…) — no template to write. The detail templates render the collection:

```twig
<twig:c975LUi:Blocks:Blocks blocks="{{ book.blocks }}"/>
```

The books index has no row of its own to hang its blocks on, so it gets one: `BookSettings`, a single row edited on the dashboard's **Books page** screen (`BookSettingsCrudController`), whose blocks `book/index.html.twig` prints above the listing with `render_owned_blocks()`. The row is created the first time the screen is opened: a catalog that never opened it renders no block above its listing rather than failing on a row that was never created. That same screen carries the one line the index prints above its blocks, `BookSettings::$intro`, as plain text rather than as a block, translated like the rest of the catalog: left empty, `Book:Explanation` falls back to `text.books_explanation`, the sentence the index has always printed.

A saved block moves from one container to another by drag and drop, `BookBlockOwnerResolver` being what lets UiBundle's move screen find the book, serie, strip, person, category or books index holding it - `book_settings` naming the latter, which always resolves to the single row.

A block hovers the same editing pencil as the sections above it (see *Display pages*): `BookBlockEditUrlProvider` answers UiBundle which screen composes a given block row, and the link opens it on that very row (`focusBlock`).

The books index's blocks live in the `book_settings_block` join table, beside the `book_settings` table holding its row, so an existing installation needs a migration:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

![BookBundle blocks](.github/images/BookBlocks.png)

One tile per kind, captured on the showcase at [bundles.975l.com](https://bundles.975l.com/pages/blocks/Book) - a kind with several variants shows only its first one, and a kind with no example there has no tile. Colors are the showcase's own theme, not what a site with its own theme renders.

The bundle also ships block kinds of its own. Seven put a selection of the catalog on any page of the site — `book_series`, `book_categories`, `book_books`, `book_to_be_published`, `book_serie_strips`, `book_printables` (see [Documents to print](#documents-to-print)) and `book_contributors`, which prints the people the catalog credits, each leading to their own page. `book_books` also takes a category slug, so a page prints "our novels" without a listing of its own, and says whether a phone scrolls its covers sideways as one rail rather than stacking the grid — past the phone both are that same grid. `book_serie_strips` names one serie or several, separated by commas, the maximum then applying to each of them, so one block shows as many planches of one serie as of the other. Set to UiBundle's `compact` variant, they print a book at a thumbnail's width, with its cover, its title and its language and without its summary. The books, the books to be published, the books to print from and the series listed keep those written in the language the page is read in, a book and its translation being two rows — every row when none is written in it yet, and the series a block names whatever their language.

`book_series` also takes the series to show, named by slug and separated by commas — left empty, the whole catalog, which is what a block composed before that field existed shows. Named, they are drawn in the order they were typed and not the catalog's, every serie of a site commonly sitting at position 0. A slug naming no serie is left out rather than widening the row, so a typo shows. That block also says how each serie is drawn: the card the listing has always printed — the cover with its title under it — a tile the cover fills whole with the text laid over its foot, or a square vignette. The card writes the serie's language out under its title; the tile and the vignette carry the cover alone.

Each of the seven listing kinds carries its own head: an anchor, an eyebrow, a title, a paragraph written in the rich text editor and a colored flat, the very fields a `text_section` offers (`AbstractBookListingBlockType`, drawn by the `Listing:Section` component). Written on the listing itself rather than in a text block placed above it: the two were one section on the page and two rows in the back office, and the pair had to be moved, hidden and translated together. Left empty, the listing renders as a bare grid of covers, which is what a page composed before those fields existed shows.

Each may also close its head on a link — a label and an address, both needed — laid against the far edge of the title's own line. That is where a listing showing a cut of a catalog points at the whole of it, `displayMore` closing the grid with a card instead: a listing offers either, never both.

They also take how many rows to keep and whether to draw them at random — the whole catalog is shuffled before the maximum applies, so "four books at random" draws from the shelf and not from its first four.

Those seven resolve their content at render time, on rows no Block event ever signals a change of, and are cached all the same: their entry carries a catalog tag dropped whenever a book, a serie, a planche, a contributor or one of their medias is saved. The three listing books and the one listing planches decline their entry — rendered live, stored nothing — for as long as something is dated ahead: an entry never expires, and nothing is saved the day a publication date comes round. A listing drawing at random declines its entry too, a cached one freezing a single draw until the catalog itself changed.

The eighth, `book_reader`, reads an illustrated album page by page along its recording. Its medias are the album's pages in order, then the audio file; its `cues` say at which second of the recording each page is turned. The voice is the clock: it turns the pages, and a page turned by hand moves the playhead to that page's cue. Left without cues, the pages are turned by hand alone. It drives UiBundle's `slider` through the slider's own dots, so the two stay independent. Its pages crossfade rather than slide, and turn without animation under reduced motion. Turning `book-page-sound` on plays a short sound each time the voice moves on to the next page — never on a page turned by hand nor on a jump along the timeline; `pageSound="url"` gives another file than the bundle's own `sounds/page-turn.mp3`.

```twig
{# Outside a composed page - a story rendered from an entity, say - the component is called directly #}
<twig:c975LBook:Reader:Reader media="{{ pages }}" audio="{{ recording }}" id="reader" cues="{{ [{page: 1, start: 0}, {page: 2, start: 14.5}] }}"/>
{# Or the cues read from a WebVTT file - the book's "cues" media, uploaded on its "Page timecodes" field #}
<twig:c975LBook:Reader:Reader media="{{ book.pages }}" audio="{{ recording }}" id="reader" cuesFile="{{ book.cues }}"/>
```

The `cues` file is plain WebVTT, one cue per page, its identifier the page's number and its start time where that page begins — any tool can write it, a speech-to-text alignment included:

```
WEBVTT

3
00:00:10.500 --> 00:00:36.290
Page 3
```

It is what the listening pages (`book-route-listen`, left empty by default) turn a book's pages by: a book carrying one is played as a reader, a book without one as its cover and the player — a few pages to leaf through before buying being no book to follow along.

### Documents to print

A book can offer documents a reader prints at home — colouring pages, activity sheets, patterns. They are PDFs, added in the "To print" collection of the book's "Page" tab (`BookPrintable`), each with a title, an optional publication day and, on a site declaring `getPrintableKinds()`, a level. A document dated ahead stays off the book's page and the `book_printables` block until that day, so a series of colouring pages can come out one at a time with nobody saving anything; undated, it shows as soon as it is saved. Its file keeps its address all the same. UiBundle cuts the thumbnail from the first page, with a placeholder on a host without Ghostscript, and the file is never resized.

The `printables` section (`Book:Printables`) comes right before the informations, has its button in the hero, and stays absent from a book holding none or not out yet. Its documents stand side by side in one grid, centred when they are few, in the order the site names its levels, then those under none. Each thumbnail is captioned by its level, or by its title when the site names none or the document has none, the title staying the image's alt and the link's title, and a click opens the PDF in a new tab. A site calls it what it is through `getSections()`, its order and its anchor included:

```php
'printables' => ['anchor' => 'activites', 'label' => 'Activités', 'intro' => 'Des activités tirées de ce livre, à imprimer.', 'filename' => 'activite'],
```

`filename` is the word the file is stored under, so the one a reader downloads says what it is: read in the book's language, then followed by the document's level and the book's slug (`activite-debutants-contes-du-soir-<id>.pdf`). Without it a document goes by its book's slug alone. Documents uploaded before it was set, or whose book changed its slug, are brought to that name, thumbnail included, by `php bin/console c975l:book:printables:rename`, which lists them and renames them with `--force`.

Many documents at once go through a manifest rather than the form, `php bin/console c975l:book:printables:import <manifest.json> [--dry-run]`, its paths relative to it:

```json
{"printables": [{"book": 1, "file": "item-1/Petits-Coloriages.pdf", "title": "item-1", "kind": "small", "publishedOn": "2027-01-13"}]}
```

`book` is the number its short link carries, or its slug, and `file` a PDF, read by its bytes. `title`, `kind` (one of the site's levels) and `publishedOn` are optional. Each document is uploaded as the form does, named by `BookPrintableNamer` and given its thumbnail on the way. Run again, it uploads nothing twice: a document already on its book, known by the bytes of its stored file, only gets its title, level and day again, a key left out keeping what it carries; one at the same level under the same title whose bytes changed gets the new file in its place. Lay the documents before the drawings to colour, which come out with them.

The `book_printables` block lists the published books holding at least one document out today, each shown by its first one and leading to that section. It takes the head and the selection of the other listing kinds, is cached under the same catalog tag as `book_books` (rendered live while a book or a document waits for its day), and is what a site composes into a page of its own: the page, its address and its menu entry stay the site's.

### Drawings to colour on screen

A book can also hand an app drawings a child colours touch by touch. They are PNGs of black lines on white, added in the "To colour on screen" collection of the book's "Page" tab (`BookColoring`), each with a title, an optional publication day and level like a document to print (the site's `getPrintableKinds()`), and the coloured illustration it was drawn from. That illustration is read once, on the save it is sent with, and never stored: `BookColoringPalette` keeps its eighteen most present bright colours, apart from each other and livened up into crayons, in the order of the rainbow, then adds a black, a dark grey and a light grey. Sending it again works the crayons out anew. The PNG is stored as sent, neither resized nor turned to webp, and `BookColoringFingerprintListener` stamps it with the hash of its bytes on every upload, so a reader keeping a child's colours knows when the drawing under them was replaced.

Nothing shows on the book's page: the drawings out today travel in `book_listen_json`, under each book's `colorings` (`title`, `url`, `fingerprint`, `palette`, `kind`), read for the whole list by `BookRepository::withColorings()`. The app cuts them into zones itself. Export, import and duplication carry the day and the crayons along.

Many drawings at once go through a manifest rather than the form, `php bin/console c975l:book:colorings:import <manifest.json> [--dry-run]`, its paths relative to it:

```json
{"notBefore": "2027-01-06", "colorings": [{"book": 1, "file": "Ecran/item-1.png", "source": "Images/page-1.jpg", "title": "item-1", "kind": "small"}]}
```

`book` is the number its short link carries, or its slug. `kind`, optional, is one of the site's levels: a drawing naming another is left out, like one whose day is misspelt. Each drawing comes out on the `publishedOn` given, else with the last of its book's documents to print, and never before `notBefore`. Run again, it uploads nothing twice: a drawing already on its book, known by its fingerprint, only gets its title, day and crayons again.

Before they come out, the palette icon of a book's row, and of its edit page, opens the preview of its drawings at `/management/book/{id}/colorings/preview` (`BookColoringsPreviewController`, at the editor's role): every drawing of the book, those waiting for their day included, grouped by the site's levels in their order, each with its image, title, day and crayons.

### Structured data

A book's, a serie's and a strip's page publish their schema.org graph as JSON-LD, built by `BookSnippetBuilder` from the fields those pages already show: author, illustrator, translator, language, publication date, page count, age range, the categories it carries as its `genre`, one `workExample` per released edition, and the volume's rank in its serie (`isPartOf`/`position`, `hasPart` on the serie side), plus one `VideoObject` per video it carries on a platform such as YouTube — an uploaded file, or a platform serving no guessable still, is left out. A video is dated by the day it went online on its platform, fetched once with `php bin/console c975l:book:video-upload-dates` (or typed on the video), the book's publication standing in until then — never later than today.

An edition carries the ISBN and the page count of its own form, an audio one being an `Audiobook` rather than a `Book`, and the addresses the book is found at under the gesture that edition serves (`sameAs`) — the podcast apps for a recording, the bookshops for a printed or digital one. A translation is not an edition: it is a book of its own, paired with the one it translates through `translationOfWork` and `workTranslation`, at the url `BookPublicUrlResolver` spells for it.

A strip is a `ComicStory` — its characters, its rank in its serie and the address it first appeared at (`sameAs`) — where a book of that same serie is a `Book`, the two being read and indexed apart. One not published yet publishes nothing.

The page of a person the catalog credits publishes itself as a `ProfilePage` whose `mainEntity` is a `Person` — their name, their portrait, the sentence their page opens on, and their own site as `sameAs`, which is what tells two authors of the same name apart. What they signed is not repeated there: each book already names its author.

The trail a reader follows is published beside it as a `BreadcrumbList`, emitted by the `Breadcrumb` component itself rather than by each page — that is where the hierarchy is already resolved, levels included that a site serving no index, or holding a hidden serie, leaves out. A trail whose only level is the page itself publishes nothing, saying no more than the url does.

The four listings — the catalog, the series, the planches and the people — publish an `ItemList` of what the page holds. A listing growing on scroll is one list read in several answers, so each page numbers its cards from where the last one stopped and counts only its own.

Overriding a display template keeps the markup, which is a Twig function rather than a template of its own:

```twig
{% set shareUrl = book_cover(book) ? absolute_url(asset(book_cover(book))) : null %}
{% set jsonLd %}{{ book_json_ld(book, shareUrl, url('book_display', {'slug': book.slug}), config('book-rating')|to_bool and not book.isToBePublished) }}{% endset %}
{% if jsonLd %}
    <script type="application/ld+json">{{ jsonLd }}</script>
{% endif %}
```

The fourth argument, `withRating`, adds the readers' `aggregateRating`: pass the condition your page shows the rating widget on, a rating the visitor cannot see being what Google penalizes. `serie_json_ld(serie, imageUrl, url)` and `strip_json_ld(strip, imageUrl, url)` are called the same way.

Pass the page's own picture and not `ogImage`: left null by a page without a picture, `ogImage` is filled by the layout with the site's image, which would then be published as the cover.

The `Person` node of an author and of an illustrator carries the url of their own page here, the site they
hold off ours being read on that page rather than in the graph of every book they signed.

Price and availability are deliberately absent: they are an `offers` node, and they belong to whoever sells the book.

### ONIX feed

The stores and the distributors read a catalog as ONIX 3.0, and `book_onix` serves it at the address the
`book-route-onix` setting names — `onix.xml` for `/onix.xml`. The setting ships empty: a site turns its feed on
by naming it, and the publisher it speaks for is `book-onix-publisher`, the site's name for want of one.

Each edition holding an ISBN-13 and ticked "ONIX" in its channels is one product (`BookOnixBuilder`): its form, its title and serie, its
contributors with their summary as biography, its language, its page count — or, for an audio edition, the playing time `AudioDurationReader`
reads from the edition's MP3, the book's ones for want of it —, the categories' codes as subjects, the publication date and the price.
An ebook or an audiobook points to the book's printed edition holding an ISBN, or is said digital only (`EditionType` DGO). A book
dated ahead is announced as forthcoming, for the stores to take preorders — and so is a new version waiting for its day under
`var/book/versions` (`BookPendingVersions`): its editions whose ISBN the feed does not send yet go out as a book of their own, under the live
book's serie, categories and credits, with the manifest's title, summary and day and the cover it keeps (served by `book_onix_forthcoming_cover`,
none while the ONIX route is off), never saved nor tied to a saved row; an edition ticked "Out of print" is
announced so (`PublishingStatus` 07, `ProductAvailability` 51), the stores keeping its record without selling it — a version replaced stays in the feed for its editions out of print alone, less those whose ISBN the new version keeps; an edition with no price is
announced as one still to come, or to be asked of the publisher once it is out. An ISBN-10 is left out rather
than sent truncated. The guided project *Ouvrir le catalogue aux librairies* walks the two settings.

### Google Play Books feed

Google Play Books fetches a publisher's ebooks and audiobooks on its own schedule ("automated content fetching") from folders
the publisher hands it. `GooglePlayFeedController` serves them under the segment `book-route-google` names, as
plain directory listings the crawler reads:

```
/google-livres/onix/<collection>-rights/<Publisher>_<YYYYMMDD>.xml   the ebooks' ONIX, renamed when the catalog changes
/google-livres/ebooks/<collection>/<ISBN>.epub                       the file the edition is sold as (and <ISBN>.pdf)
/google-livres/ebooks/<collection>/<ISBN>_frontcover.jpg             the edition's front cover, else the book's one converted to JPEG
/google-livres/ebooks/<collection>/<ISBN>_backcover.jpg              the edition's back cover, when it has one
/google-livres/audio/<collection>/<ISBN>.mp3                          an audiobook's recording (or <ISBN>.m4a)
/google-livres/audio/<collection>/<ISBN>_frontcover.jpg              its own square front cover, Google taking one picture only
```

`<collection>` is the code Google gives the publisher (`book-google-collection`), and everything sits behind HTTP
Basic with `book-google-user` and `book-google-password` — alphanumeric, as Google asks. Until the four settings
are set, nothing answers. The list of files is cached until the catalog changes, and a cover kept in another
format is converted once into `var/cache/<env>/book-google/`; the ONIX is renamed only by a change to a book sent
to Google or to the files of its editions, or by a new version kept for its day, which the ONIX announces for pre-orders,
its files and cover listed as soon as it is kept, Google wanting a pre-order's content three days before it comes out. Only the digital and audio editions ticked "Google" are sent: an ebook with its EPUB and PDF — never the
booklet —, an audiobook with its recording once it has its own square front cover, the pages' portrait one being
no stand-in. An edition priced 0 is priced 0.00, Google reading no other way of saying a book is free. On an Apache server running PHP-FPM, check the
`Authorization` header reaches PHP (the Symfony `.htaccess` passes it on).

#### Asking Google for the feed

Once the four settings are set and `/<book-route-google>/` answers 401, the feed is asked for through Google's
form "Send your books to Google Play with automated content fetching", reached from the
[Partner Center help](https://support.google.com/books/partner/answer/2763162) (audiobooks:
[answer 7504302](https://support.google.com/books/partner/answer/7504302)). Its key fields:

| Field | Answer |
|---|---|
| Collection code | `book-google-collection` |
| Files to send | ePub/PDF, Audiobook/PDF when audio editions are ticked, and ONIX rights — the rights create the books and set their prices on Google Play, where ONIX bibliographic data alone would not |
| Sample ONIX URL | `https://<site>/<book-route-google>/onix/<collection>-rights/` — at least 10 records must be there |
| Action / server type | Create a feed, HTTPS |
| Server URL / port | `https://<site>/<book-route-google>/`, 443 |
| User / password | `book-google-user`, `book-google-password` |
| Delete files after fetching | No — the folders are read only |

Google answers within three working days, and setting the feed up takes two to three weeks.

### Apple Books delivery

Apple fetches nothing: the ebooks ticked "Apple" are delivered by `c975l:book:apple:deliver`, which hands each one to
Apple's Transporter (`AppleBooksDelivery`). Run nightly by the bundle's maintenance task, it sends an edition the
first time, then again whenever its EPUB, its sample or its front cover is saved anew (`appleDeliveredAt`).
A book Apple already has, found through its Apple Books link or named by Apple when the ISBN is taken (ITMS-4113),
gets its files only, under Apple's vendor id kept on the edition (`appleVendorId`). One Apple has not is created
from the record the ONIX gives: title, author and illustrator, language, publisher, date, summary (50 characters at
least), BISAC subjects and the readers' ages, which Apple requires of a children's book. A free book goes on sale
everywhere at its publication date; a priced one is created not for sale, its price tier being chosen in iTunes
Connect, Apple pricing by tiers rather than by amount.

An edition ticked "Out of print" is taken off sale on Apple Books in every country, once, under its vendor id: its
record is read back from Apple and sent again with no offer cleared for sale, nothing else of it changed. One with
no vendor id is left alone, as is one whose ISBN another edition ticked "Apple" still sells, a new version keeping it; putting a book
back on sale is done in iTunes Connect.

Each package carries the EPUB, its sample and the edition's front cover as drawn (at least 1400 pixels on its
shorter side, which a new book cannot go without). Apple sells no read-aloud EPUB without a sample of its own: such
an edition is held back, with a warning, until its "EPUB sample" is uploaded — a short EPUB of its first pages,
read aloud too.

Transporter runs on the server, where it is installed once without root (Apple's Linux installer, unpacked in the
account's home directory). It signs in with an app-specific password made at account.apple.com, so no SMS code is
asked for. The settings, in the *Book* group:

| Setting | Value |
|---|---|
| `book-apple-transporter` | Absolute path to `iTMSTransporter` on the server, e.g. `/home/<account>/itms/bin/iTMSTransporter` |
| `book-apple-provider` | Short name of the provider in iTunes Connect (`iTMSTransporter -m provider` lists it) |
| `book-apple-user` | Apple account e-mail |
| `book-apple-password` | App-specific password of that account |

A site leaving them empty sends nothing and says nothing. A refusal is printed as a warning and the run goes on with
the next edition, the command never failing. Try first with Apple's checks alone:

```bash
php bin/console c975l:book:apple:deliver --isbn=9781234567897 --verify
php bin/console c975l:book:apple:deliver --isbn=9781234567897
php bin/console c975l:book:apple:deliver --force   # every edition again, files unchanged
```

#### The Apple Books link

`c975l:book:apple:link` (`AppleBooksLinker`), run nightly on every site, adds the Apple Books link to each book out
that has none and whose ebook Apple sells, looked up by ISBN in Apple's public catalog: no account nor "Apple"
channel needed, one lookup every three seconds, Apple answering about twenty a minute. A book Apple is still checking gets it on a later night, and an existing link is never changed.
`book-apple-store` is the two-letter country of the store (`fr` by default). Setting a version aside takes the link
off the book, since it names the previous edition. A site wanting no such link leaves `epub_apple` out of its own platforms
(`getLinkKinds()`).

### Edition files and channels

An edition holds the files it is sold as, one per kind (`BookEditionFileKind`): the EPUB, the PDF and the printable
booklet of a digital edition, which share its ISBN, the MP3 of a recorded one — a printed edition has none, and
its accordion offers only the slots its kind takes. Each is uploaded there with the price the shop sells it at (a
price typed with no file is dropped on save), kept under `private/medias/book/` and
declared to the backups (`BookEditionFile`). The form links each stored file by its name, a cover shown as its
preview, through the editor-only `management_book_edition_file` route, the web server never reaching them. The edition's own price is the one the ONIX announces. An EPUB
whose pages are read aloud along their text is ticked "Lu à voix haute": the shop names its item so and tells the
buyer the voice can be turned off. Its "EPUB sample", never sold, is what Apple Books requires of such a book (see
[Apple Books delivery](#apple-books-delivery)).

Beside them, a digital edition holds its front and back covers as drawn (JPEG, a recorded one its front cover
only): never sold, they are what the stores receive under the ISBN, and the front one — a digital edition's
before a recorded one's — becomes the picture of the shop's product, which the shop resizes itself. The front cover must be at least 1024 pixels on its shorter side,
Apple Books asking 1400 of an ebook's. Per edition and not per book: a printed back cover carries its own ISBN's barcode.

Where the edition goes is ticked on it (`BookChannel`): the site's shop, the public ONIX feed, Google Play Books,
Apple Books. A book may be in the ONIX the bookshops read and not on Google, or sold in the shop alone.

When ShopBundle is installed, a book saved in the back-office is written into the shop (`BookShopPublisher`,
through UiBundle's `ProductCatalogWriterInterface`): one product per family of versions, created once and then
the shop's to edit, with one item per file of the editions ticked "Shop" — the file copied, the price the file's,
the edition's ISBN-13 as its GTIN, the product in the book's language.
An earlier version's files sit in the same product, named "version originale". An edition ticked "Shop" whose files
are not on disk yet leaves the product alone rather than hiding its items. `c975l:book:shop:publish` writes
every book at once. The guided project *Vendre une édition en fichiers* walks the gesture.

A shop that held the files before the catalog did hands them over once with `c975l:book:shop:import` — try it
with `--dry-run`, or on one product with `--product=<slug>`. A product is matched to a book by its slug, then by
its title; an item to a kind of file by its slug and extension, a "version originale" to the book's earlier
version, or to the book itself when it has none and no illustrated file takes the slot. Of two EPUBs, the one
carrying SMIL files is taken as read aloud and preferred. What cannot be matched is listed and left in the shop.

### Atom feeds

`BookFeedProvider` and `StripFeedProvider` implement ConfigBundle's `FeedProviderInterface`: the latest books are served at `/feed/book.xml`, the latest planches at `/feed/strip.xml`, each entry carrying its public url, its summary and its image - a book's cover, a planche's share image (`Strip::getShareMedia()`). The books are those of the language the feed is read in. A family whose pages are not served (`BookRoutePrefix` empty) or a site without `site-url` gets no feed. Nothing to register.

### Sitemap

The urls are declared by `BookSitemapProvider` (ConfigBundle's `SitemapProviderInterface`): index pages plus individual entries for all published books, all series, all published strips and every person the catalog credits. The strips index is declared only once a serie telling published strips is listed on it. Nothing to register — the provider is picked up automatically.

A row [set aside](#setting-a-row-aside) is declared by none of them: the provider reads the same repository methods the front does, so the switch takes the url out of the file at the command's next run.

Each one is built by `BookPublicUrlResolver`, which generates the path through the router and prefixes it with the configured `site-url`, so the sitemap declares the exact urls the routes answer to: it follows the prefixes of `BookRoutePrefix`, and leaves out a family whose prefix is empty — those pages are not served here at all. Nothing is declared before `site-url` is set, a sitemap accepting no relative url.

A book's entry also carries its videos, the very `VideoObject`s its page publishes (`BookSnippetBuilder::buildVideos()`), which ConfigBundle writes as `<video:video>`; a book with none keeps the entry it had.

On a site declaring several languages, each page is declared once per language, every entry carrying the whole
`alternates` group (`BookPublicUrlResolver::resolveAlternates()`); a site declaring one keeps the sitemap it had.

The bundle supplies urls and nothing else: `public/sitemap-book.xml` and the site's `public/sitemap-index.xml` are written by ConfigBundle, which collects every installed bundle's provider:

```bash
php bin/console c975l:sitemaps:create
```

That's the one to schedule — it is also the "Create sitemaps" shortcut of the dashboard.

Those same urls are also **health-checked** for free, with `c975l/site-bundle` installed: every declared url gets the content-quality checks (title/description length, missing `<h1>`, Open Graph share tags, images without `alt`, broken links) under its own `urls-book` kind on the Health check dashboard, schedulable apart from the rest:

```bash
php bin/console c975l:health-check:run --kind=urls-book
```

The same provider carries the `title` and `description` ConfigBundle's `SeoFilesWriter` builds `public/llms.txt` from — a `## Book` section listing the indexes, the published books, the series and the people credited. A strip's page carries no title there on purpose, an index of plates being what the sitemap already is.

### Health check

The urls above are the site's own. The ones a catalog sends its readers *away* to — a store, a podcast app, a video platform (see [links](#links)) — are checked by `BookLinkHealthCheckProvider`, under the `book-links` kind: a store that closed, a podcast feed that moved or a mistyped address surfaces on the Health check dashboard rather than on a reader's screen.

There is nothing to schedule and no command to add: ConfigBundle already runs `c975l:health-check:run --frequency=weekly` from the site's `MaintenanceSchedule`, and a provider is the whole of what a bundle contributes. One run on demand, this bundle's links alone:

```bash
php bin/console c975l:health-check:run --kind=book-links
```

Every book is checked, published or not — a book to be published shows its pre-order links, and those are the ones worth catching before its release day — and every person the catalog credits, their own page at a store rotting exactly as a book's does. Each row names what the address was declared on — a book by its title, a person by their name — and leads to the screen it is typed on, opened on the very collection holding it. A book and its author sending to the same address are one row, naming both.

An address of the site itself — the site's own shop, written as the page reads it (`/shop/...`) — is probed under the address the site declares in `site-url`, and reported as nothing to probe when the site declares none.

A store answering 429, 500, 502, 503 or 504 — throttling a burst of probes, as Google Play does, or failing on its own side — or not answering at all is asked once more after a pause, and only that second answer is reported. A store still failing on its own side (5xx) or still silent is a **warning**, an outage nobody on the site can fix; a page it says is gone (404, 410) stays an **error**, the editor's to correct.

#### A file the database declares and the server no longer has

`Management\BookFilesHealthCheckProvider` (kind `files-book`) reports, as an error, every file a row of this bundle names and the server no longer holds: the covers, videos, press, marketing and to-print files of a book, plus a serie's, a strip's and a contributor's own pictures. Everything it does is CoreBundle's `AbstractDeclaredFilesHealthCheckProvider`, this only names the rows to look at.

```bash
php bin/console c975l:health-check:run --kind=files-book
```

Four owners share the one media table, so each row links to the screen its own file is re-uploaded from — a book, a serie, a strip or a contributor — never merely the one it happens to be listed on.

A book's, a serie's, a character's and a contributor's pictures are resized and converted to webp on upload by UiBundle's `VichImageResizeListener`: a backdrop and a reader's page at 1200 pixels wide, every other picture at 800, never enlarged (`Media::getImageWidth()`). A planche goes through its own multi-size pipeline instead (`VichMultiSizeImageInterface`). An image field takes jpeg, png, webp and gif, no SVG nor AVIF (`Media::IMAGE_UPLOAD_TYPES`); a book's other files also pdf, epub, audio, video and WebVTT, judged on their name and their bytes (`Media::FILE_UPLOAD_EXTENSIONS`, `Media::FILE_UPLOAD_TYPES`).

A platform answering `401`, `403`, `405` or `429` is reported **skipped**, not broken: most stores turn down a `HEAD` request carrying no browser behind it, and there is nothing there for an editor to fix. `404`/`410`, any other error code, and a host that never answered at all are reported as errors, the http code being kept in the row's details. The provider enumerates every link each run, so an address that is deleted or corrected drops off the dashboard instead of leaving its last red row behind.

### Export / import the catalog

`SerieExportProvider`, `BookExportProvider`, `StripExportProvider` and `ContributorExportProvider` plug the
four families of this bundle into ConfigBundle's **Export sync (everything)** dashboard shortcut — one zip
carrying the whole catalog, files bundled in, re-uploaded on another site or environment through its
**Import content** screen (see `SerieImportProvider`, `BookImportProvider`, `StripImportProvider`,
`ContributorImportProvider`). Nothing to register: implementing the interfaces is what tags them.

A subset travels the same way: the **"Export selection"** batch action of each of the four index screens
zips the checked rows only, through the very same providers (`serializeIds()`), and the archive is re-uploaded
on the same screen. Both are restricted to `site-role-admin`, like the raw table dumps beside them.

Ids never need to match between the two sites. Every row is matched on what it actually answers at — a serie,
a book, a strip, a category and a person by their slug, a version by its kind within its book, a platform by the version
and the kind together, a file by the name it is served under. A book naming a serie or an author this
environment doesn't hold yet has them created on the fly — a serie created that way is set aside until its own
archive brings it, shown as that archive says —, so the four kinds import in whichever order the
archive lists them, and a book translating another is bound once the whole archive has been read. A person
created that way holds nothing but a name and a slug, and is the only row an archive naming a namesake fills
in rather than doubling — somebody the site has actually written up keeps their page.

**The trash flag travels too**: a row exported out of the trash comes back to the trash, not onto the site,
and a sync mirrors its source rather than republishing what an admin had taken down (see
[trash, redirects and 410](#trash-redirects-and-410)).

Blocks travel with their own medias and are replaced wholesale on import, the same way `PageImportProvider`
replaces a page's. Files, on the other hand, **travel with their names** and are laid straight back under
them: the upload pipeline is skipped entirely, so an imported catalog answers at the very same urls, and
re-importing an archive over the catalog it came from rewrites nothing that is already on disk. A name coming
out of an archive is only honoured under `medias/book/`, as a plain relative name — the files an edition is sold as
travel with their price and come back under `private/` — anything climbing
out of it is refused. A media whose file has left the disk is dropped from the export rather than travelling
as a broken reference; one standing for a YouTube url holds no file and travels all the same. The `-highres`/`-thumb`
siblings a book page or a planche was cut into travel beside its file, only an upload being able to make them again.

### Seeding a demo catalog

`BookDemoFixtureProvider` implements UiBundle's `DemoFixtureProviderInterface`, so a demo site loading its
fixtures gets a catalog to browse straight away: **two series of two books**, three of them out and one still
to come, and **a serie of three planches** (`planche-1` to `planche-3`), held once in `BookSampleCatalog`, each book holding a digital edition priced 4.99. Nothing to register — implementing the interface is what tags it.

Titles and summaries are translation keys of the `book` domain, so a site seeded in Spanish reads as a
Spanish catalog, and a site declaring several languages is seeded with each of them, the same keys read once
per language (UiBundle's `DemoFixtureTranslator`). The same `BookSampleCatalog` feeds `GalleryShowcaseProvider`, which renders the block
showcase off entities it never writes: one dataset, two readings.

Pictures come from CoreBundle's `PlaceholderMediaRegistry`. A site declaring `keyed_images` under
**`book/<slug>`**, **`serie/<slug>`** or **`strip/<slug>`** has them read in the order the kinds come in — a book's cover, its
fourth cover and the backdrop its page opens on; a serie's cover, the emblem printed above its title and its
own backdrop; a planche's whole page, then its panels in reading order. A planche is titled by its number and
seeded in the site's language alone, what it says being in the drawing the site declares. Failing a declared key, one of the generic pool is used, picked off the slug so a book keeps
the same picture whatever else is loaded beside it. A site declaring no image at all still gets a catalog:
a card falls back on the bundle's own `no-cover.webp`.

The block showcase reads the same declared keys, so a demo site and the showcase show the same cover. Failing
one, it deals the generic pool by rank rather than by slug: its cards stand side by side in a rail, where two
of them sharing a photograph would read as a bug.

### Backup

`BookBackupPathProvider` declares `public/medias/book` to ConfigBundle's backup, which mirrors it off-server: the covers, pages, press clippings, marketing files and documents to print are the only content of this bundle that neither a git clone nor a database dump brings back. Nothing to register.

---

## MCP tools

The catalog brings its tools to the site's MCP endpoint, `/api/mcp`, which c975l/core-bundle serves and opens (see its README, "Opening the site to AI agents"): `Mcp\BookMcpProvider`, under the `book` key of the agent tokens. Every screen of the catalog has its tools, each checking the role of its screen with `McpGuard` and running the entity's constraints before the flush: `site-role-editor` to read and write, `site-role-admin` to publish, show, hide, delete and set a price. What an editor adds is hidden or a draft; an edit of a row already visible shows on the site at once, as on the back office. Pictures and files are uploaded on the back office. A reading token is given none of the tools that write.

| Tool | Role | Does |
| --- | --- | --- |
| `book_list` | editor | The books whose title holds the `search` words, every book without them, drafts included, the latest first |
| `book_get` | editor | A `book`: title, summary, number, serie and its `serieId`, language, the book it `translates`, publication day (none for a draft) |
| `book_create` | editor | A draft book added with its `title` and optionally its `summary`, `number`, `language` (`fr`, `en`, `es`, `it`, `no`, `pt`, `sv`, `nl`, `de`, `fi`, `da`, `pl`, `el`, `ro`, `cs`, `sk`, `hu`, `bg`, `hr`, `sl`, `et`, `lv`, `lt`, `is`), `serie` and the book it `translates`, linked both ways while that one names no other translation; its slug made unique |
| `book_edit` | editor | Only the `title`, `summary`, `number`, `language`, `serie` or book it `translates` given of a `book` changed |
| `book_details` | editor | The rest of a book's sheet: age, author, illustrator, categories, credits, links, editions, videos, crowdfunding, the book it is a new version of, and the roles, link kinds, edition kinds and channels the site offers |
| `book_details_edit` | editor, admin for `previousVersion` | Only the `age`, `author`, `illustrator`, `crowdfunding`, `crowdfundingEnd` or `previousVersion` given changed (the older book then leaving the catalog), 0 or an empty text clearing it |
| `book_credits` | editor | Every credit of a book replaced by the `credits` given, in their order, each a `contributor` and a `role` the site offers; a pair already credited kept as the same row |
| `book_links` | editor | Every link of a book replaced by the `links` given, in their order, each a `kind` the site offers and its `url` |
| `book_edition_save` | editor, admin for `price`, `channels`, `outOfPrint`, `appleVendorId` | An edition added (its `kind` required) or the one named changed in what is given: ISBN, pages, format, and what the shop and the stores sell — price in cents, channels, out of print, the Apple Books vendor id of a book created on Apple's site; read back with when Apple Books last took its files |
| `book_video_save` | editor | A video added or the one named changed: the `url` of its player, its `title` and the day it went `online`; a film uploaded first (its `file` in `book_details`) takes its address by its id |
| `book_part_delete` | admin | An `edition` (its files with it) or a `video` of a book deleted |
| `book_serie_list`, `book_serie_get` | editor | The series, hidden ones included, and one with its summary, people and how many books and planches it holds |
| `book_serie_create`, `book_serie_edit` | editor | A serie added hidden, or only what is given written: title, summary, kind (`book`, `strip`), language, author, illustrator (0 clearing them), position |
| `book_contributor_list`, `book_contributor_get` | editor | The people credited, and one with what credits them |
| `book_contributor_create`, `book_contributor_edit` | editor | A person added hidden, or only what is given written: name, presentation, website, position |
| `book_character_list`, `book_character_get` | editor | The characters, of one `serie` or of all, and one with its presentation |
| `book_character_create`, `book_character_edit` | editor | A character added to its serie, or only what is given written: name, serie, presentation, group, position |
| `book_strip_list`, `book_strip_get` | editor | The planches, of one `serie` or of all, and one with its summary, source and characters |
| `book_strip_create`, `book_strip_edit` | editor | A planche added hidden and without a day, or only what is given written: title, serie, number, summary, source, characters of its serie (those given replacing the others) |
| `book_category_list`, `book_category_get` | editor | The categories, and one with its summary, subject codes and books |
| `book_category_create`, `book_category_edit` | editor | A category added hidden, or only what is given written: title, summary, `codes` by scheme (`clil`, `thema`, `bisac`), books (those given replacing the others), position |
| `book_settings_get`, `book_settings_edit` | editor | The intro of the catalog page, read and written |
| `book_translation`, `book_translate` | editor | The texts of a row (or of the catalog page, kind `settings`) in each other language of the site, and those of one language written, an empty text falling back on the source |
| `book_publish` | admin | A book or a planche given its publication `day` (`YYYY-MM-DD` or `today`), an empty day taking it back to a draft |
| `book_visibility` | admin | A book, serie, person, planche or category shown or hidden, a serie or a person still showing something staying shown |
| `book_trashed` | admin | The rows of a family waiting in the trash |
| `book_trash` | admin | A row put in the trash, its page answering 410 until restored; a character deleted outright; a serie or a person still holding books refused |
| `book_restore` | admin | A row of the trash brought back to the site |
| `book_purge` | admin | A row of the trash removed for good, its url answering 410 for good |

## AI agent skills

The package ships three skills of its own, written for the coding agent of the site installing this
bundle rather than for someone modifying it. Point your agent at them:

```text
vendor/c975l/book-bundle/skills/
```

| Skill | Covers |
| --- | --- |
| `c975l-book-display-pages` | the six public pages, their hero and their sections, the components a site overrides, the editor's pencil, the CSS tokens |
| `c975l-book-customization` | the two contracts a site declares itself with — its vocabulary and what its catalog lists — the platforms, and the url prefixes |
| `c975l-book-lifecycle` | publishing a new version, duplicating, the trash and its 410/301 answers, which repository read answers what, the zip export/import |

They hold what an agent gets wrong when left to its own habits — that an edition is a format and never a
version of the text, that a url prefix is admin-editable and may be emptied, that a setting goes in
`config/configs.json` and not in `.env`, that a section is read by its key and not by its anchor, that a
platform stores its whole address — alongside the routes, the entities, the config slugs, the blocks, the
Twig functions and the components, each named as it actually is in the sources. `tests/SkillsTest.php`
checks every one of those names against `src/` on each run, so a rename cannot leave a skill confidently
wrong.

Nothing is installed, nothing is copied into your project: the files sit in `vendor/` like any other part
of the package and follow it at each `composer update`. A user of Claude Code wanting one to load by
itself symlinks it into their own skills directory:

```bash
ln -s ../../vendor/c975l/book-bundle/skills/c975l-book-display-pages .claude/skills/c975l-book-display-pages
```
