# UPGRADE Guide

This document describes breaking changes and how to upgrade between major versions.

## v2.50.0

**Slug indexes** (**needs db update**, `doctrine:migrations:diff` on each site): `idx_book_slug`, `idx_book_serie_slug` and `idx_book_contributor_slug` on the `slug` column of `book_book`, `book_serie` and `book_contributor`. Nothing else to do.

**Apple Books delivery** (**needs db update**, same migration): `book_edition` gets the nullable `apple_vendor_id` and `apple_delivered_at` columns. Nothing is sent until the `book-apple-*` settings are filled in and an edition is ticked "Apple" (see the README).

**Replaced version** (same SQL columns, no migration): the inverse side of the version link is now the lazy collection `Book::$previousVersions`, read only when asked for. `getPreviousVersion()` and `setPreviousVersion()` keep their signature. A DQL query joining `b.previousVersion` joins `b.previousVersions` instead, and never under a `setMaxResults()`.

## v2.38.0

**A release alert can wait on a strip.** `book_release_alert` gets a nullable `strip_id` column and its unique
index, and `book_id` becomes nullable: `doctrine:schema:update` (or a migration) does both. Run
`php bin/console c975l:ui:email-templates:ensure` to seed `strip_release_alert_confirmation` and `strip_released`.
**A class implementing `BookReleaseAlertServiceInterface`** adds `subscribeToStrip()`. **A site overriding
`release_alert/new.html.twig`** reads `book ?? strip`, the page being opened for one or the other.

## v2.36.0

**Entity dates are immutable** (same SQL columns, no migration): their getters return `\DateTimeImmutable`.
Code calling `modify()`, `setTime()`, `add()`... on them must use the returned date
(`$date = $date->modify('+1 day')`), the call no longer changing the entity's own. The setters still accept a
`\DateTime`; a form field mapped to one of these dates needs `'input' => 'datetime_immutable'`.

## v2.33.0

**A book can hold drawings to colour on screen.** `book_media` gets two nullable columns, `palette` and `fingerprint`, which `doctrine:schema:update` (or a migration) adds; the drawings share the `published_on` column of the documents to print. Nothing changes until a drawing is added: `book_listen_json` answers `colorings: []` for every book.

## v2.31.0

**A document to print can be given a publication day.** `book_media` gets a nullable `published_on` column, which `doctrine:schema:update` (or a migration) adds. Nothing changes until a document is dated: an undated one shows as before. **A site overriding `Book/Printables.html.twig` or `blocks/Printables.html.twig`** reads `book.publishedPrintables` instead of `book.printables`, or a document dated ahead shows before its day.

## v2.29.0

**`BookCustomizationProviderInterface` gets `getPrintableKinds()`**: a site with a class implementing it adds the method before updating, or the container fails with a fatal error. Returning `[]` files its documents to print under no level, and the method can be added while the site is still on an older version, as long as it carries no `#[\Override]` until the update:

```php
public function getPrintableKinds(): array
{
    return [];
}
```

A site without such a class has nothing to do. **`BookServiceInterface` gets `findAllWithPrintables()`**, for a site replacing that service. **A site overriding `book/display.html.twig`** adds `'printables': 'Printables'` to its `components` map, or the section stays unprinted while the hero offers its button. Nothing changes on the page until a book is given a document: the `printables` section stays absent, as it does until a book is out, and no column is added (`BookPrintable` lives in `book_media`).

## v2.28.2

**An address outside http and https is refused when it is typed**: `BookLink::$url`, `ContributorLink::$url`, `Contributor::$website`, `Strip::$sourceUrl`, `Media::$youtubeUrl` (`Assert\Url`), and any scheme but http, https, mailto, tel on a listing block's `linkUrl` (UiBundle's `SafeUrl`). Nothing is rewritten: a stored value that fails stays until its row is next saved, when the editor is told. **A book still to come no longer shows its player nor its audio downloads** on its own page; the podcast app links stay. A site overriding `Book/Podcasts.html.twig` carries the same `isToBePublished` test over. **An upload outside what its field takes is refused**, a stored file staying as it is: an image field takes jpeg, png, webp and gif, no SVG nor AVIF, and a row holding anything (`MediaFileFieldTrait`) also takes pdf, epub, mp3, m4a, ogg, wav, mp4, webm and vtt (`Media::FILE_UPLOAD_EXTENSIONS`), under a site's own media kinds as well.

## v2.26

**An edition can be said out of print.** `book_edition` gets an `out_of_print` column (`false` by default), which
`doctrine:schema:update` (or a migration) adds. Nothing changes until an edition is ticked.

## v2.23

**A book's video carries the day it went online on its platform**, which dates its VideoObject in the JSON-LD and
the sitemap. `book_media` gets a nullable `upload_date` column, which `doctrine:schema:update` (or a migration)
adds; then fill it once, and after each new video:

```bash
php bin/console c975l:book:video-upload-dates
```

A video left without one is still dated by the book's publication, as before.

## v2.20

**The books index is composed in the back office, which needs a migration.** The new single-row `BookSettings`
entity brings `book_settings` and `book_settings_block` - the line and the blocks the books index prints above its
listing, written on the *Books page* screen. Nothing changes for an existing catalog, which keeps printing
`text.books_explanation` and renders no block until one is placed, but the tables have to be created:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

**A template of yours overriding `book/index.html.twig`** receives `bookIntro` and `bookSettings` beside `books`:
hand the first to `<twig:c975LBook:Book:Explanation :intro="bookIntro"/>` and render the second's blocks with
`render_owned_blocks(bookSettings)` when it is not null, as the bundle's own template does - left as it is, the
template goes on rendering, without the line nor the blocks written in the back office.

## v2.16

**A category's code becomes one code per classification.** `BookCategory::getCode()`/`setCode()` become
`getCodes()`/`setCodes()`, an array keyed by `BookSubjectScheme` (`clil`, `thema`, `bisac`). Run once on each
site, before `doctrine:schema:update` drops the old column, to keep the codes already typed as CLIL ones:

```sql
ALTER TABLE book_category ADD codes JSON DEFAULT NULL;
UPDATE book_category SET codes = JSON_OBJECT('clil', code) WHERE code IS NOT NULL AND code <> '';
```

An archive exported before this version is read the same way on import, its `code` landing under `clil`.

`BookEdition` gets two columns, `price` (nullable) and `currency` (`EUR` by default): `doctrine:schema:update`
adds them.

## v2.15

**The media kind `extract` is renamed `page`.** A book's pages are one kind whatever a site shows of them: a few
to leaf through before buying, or the whole book when a recording reads it. Run once on each site, at the very
moment it updates, or the "Read" section of every book stays empty until then:

```sql
UPDATE book_media SET kind = 'page' WHERE kind = 'extract' AND owner_type = 'book';
```

`Book::getExtracts()`, `addExtract()` and `removeExtract()` become `getPages()`, `addPage()` and `removePage()`;
the `Book:Extracts` component becomes `Book:Pages`, an override in `templates/bundles/c975LBookBundle/` moves
with it; the section key and the anchor `extracts` become `pages`, in a `getSections()` layout too;
`BookMediaMoveRowAttrBuilder::TARGET_EXTRACT` becomes `TARGET_PAGE`. A planche's `page` kind is untouched.
A book archive exported before this version is translated on import, its `extract` files landing as `page`.

## v2.11

**CoreBundle 1.28 is required.** The localised routes, the language screens and the translations a copy carries
are CoreBundle's (`LocalizedRouteNegotiator`, `ContentLocaleScreen`, `TranslationCopier`, `DemoFixtureTranslator`):
`composer update c975l/core-bundle` before this version. The catalog's translations are stored in UiBundle's own
table, and no entity of this bundle changes its mapping.

**`StripServiceInterface::findCharactersBySerie()` returns `Character` entities** rather than `name`/`slug`
pairs, so the language being read can be laid over them. A template reading `character.name` and
`character.slug` is untouched, Twig reading a getter as it read an array key; PHP reading `$character['name']`
reads `$character->getName()` now, and a site implementing the interface returns the entities.

**A template overridden with `path('book_display', …)` keeps working**, but sends a visitor reading "/en" back
into the writing language: link with `book_path()` and its siblings, and translate a label in
`book_ui_locale(book.language)` rather than in `book.language`.

## v2.10

**The `book_stores` block kind is removed.** It named a platform and one address per platform, meant to be
the publisher's page on that platform — but none of the four platforms indexes a publisher's name, so the
address could only ever be a search leading anywhere. What a book is sold through is already said where it
holds: each book's own links (`BookLink`), drawn on its page by `Book:Shops`, which are untouched.

A page still holding a `book_stores` block goes on rendering without it — a block whose kind is no longer
registered is skipped, not fatal (see UiBundle's `BlockExtension`) — so nothing breaks; delete the row from
the back office at your convenience. Gone with the kind: `StoresBlockType`, `StoreItemType`, the
`Store:Stores` component, the `.book-stores` rules, the three `--book-link-plate-*` tokens, the gallery
fixture and the "book-stores" guided project.

## v2.9

**CoreBundle 1.26 is required.** A planche's whole page opens over the page through `<twig:c975LUi:Image:Zoom>`,
which CoreBundle only ships from 1.26: `composer update c975l/core-bundle` before this version.

**Who peoples a serie is a row of its own.** `Character` replaces the two things that said the same apart:
the comma-separated names a planche carried (`Strip::$characters`, `$charactersSlug`) and the cards a site
composed by hand to present its characters. A planche now points at the serie's own people.

Three steps, in this order - the middle one reads the column the last one drops.

1. **The tables.** The bundle ships no migration: generate one in your own application
   (`doctrine:migrations:diff`) holding everything but the `DROP` of the two columns, and run it.

2. **The rows.** One character per distinct name the planches carried, and the links to them:

   ```bash
   php bin/console c975l:book:characters:from-strips --dry-run
   php bin/console c975l:book:characters:from-strips
   ```

   The name is the one that was typed and the slug is derived from it, so the addresses a character's own
   listing answers at (`?character=...`) are the ones the site already served. A site that also presented
   its characters as composed cards writes those rows first, so the command finds them and only writes the
   links - a character it does not find is created bare, with no picture and no presentation.

3. **The columns.** A second migration dropping `characters` and `characters_slug` from `book_strip`, once
   step 2 has run and been checked.

A site presenting its characters with a composed block of cards can then delete that block and its
collection: the serie's page renders the section on its own.

## v2.8

**`Media::$name` moves from 100 to 255 characters.** The column holds the path Vich builds from the media's
kind and its owner's slug, plus a uniqid and an extension: a book whose slug ran past fifty characters
overflowed it, the upload being turned away mid-flush once the file had already been written to disk. Run
the migration:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

**`vich/uploader-bundle` moves to `^3.0` and `c975l/core-bundle` to `^1.25`.** CoreBundle overrides Vich's
storage and namer, whose 3.0 signatures 2.x has no type for, so the whole ecosystem moves in one lot:

```bash
composer update c975l/core-bundle vich/uploader-bundle -W
```

**A site whose `book_release_alert_confirmation` rows are already seeded keeps its old blocks.** The
acknowledgement now links the book's title and the unsubscribe url, both blocks moving from `text` to
`html`. `FormSeeder` only backfills data blocks, and a restricted template's block type isn't the admin's
to change, so delete those rows and seed them again:

```bash
php bin/console c975l:ui:email-templates:ensure
```

A site that never seeded them renders the declaration and has nothing to do.

**A site declaring no `site-url` can no longer take a release alert.** `subscribe()` resolves the book's
absolute address before writing the row and raises where it used to flush first — a failed acknowledgement
left an address subscribed with no way out. Set `site-url` in the configuration.

## v2.6.0

**The catalog can be cut by what its books are about**, in two tables of its own — `book_category` and the
join table `book_category_link`. Run the migration:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

Nothing else to do, and nothing changes on the site until you ask for it: with no category created the
catalog reads exactly as before, and the new **`book-route-categories`** setting ships *empty*, so no
category page is served at all. Load the configuration to get the entry:

```bash
php bin/console c975l:config:load-all
```

Fill it in — `categories`, `genres`, `rayons` — the day you want the index and the category pages served.
Left empty, the categories are still written and still printed on each book's sheet, as plain words: that
is the site using them as tags rather than as rayons.

The name is a matter of translation, not of storage. To read *Genres* or *Thèmes* rather than *Catégories*,
override the `label.category`, `label.categories` and `label.categor*` keys of the `book` domain in the
app's own catalog.

**`BookCustomizationProviderInterface` gained `getContributorRoles()`.** An app implementing the interface
declares it, returning an empty array to keep the narrator and the translator the bundle names itself:

```php
// The parts someone takes in this site's books beyond signing or drawing them
public function getContributorRoles(): array
{
    return [];
}
```

**A book credits more than its author and its illustrator**, in a table of its own -
`book_book_contributor`, one row per person and per part. Run the migration:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

Nothing to write for a catalog crediting nobody else: the fieldset is empty and the sheet prints no extra
line. Author and illustrator are unchanged - they stay columns of the book, being the two it takes from its
serie when it names none, and must not be declared as roles: an editor offered "Auteur" in the list beside
the field holding it credits the same person twice.

## v2.5.5

**`|isbn` no longer hyphenates a number the site declares no root for.** It used to cut every ISBN
3-2-5-2-1, which is only right under one prefix: where an ISBN is cut comes from the ranges the
International ISBN Agency publishes, and a publisher holding `978-2-9598005` beside `978-2-488750` is cut
at the eleventh digit on one and at the tenth on the other. Fill **`book-isbn-prefixes`** with the roots
the publisher was granted, one per line and hyphenated as they are printed on the books:

```
978-2-9598005
978-2-488750
979-10-976661
```

Left empty, an ISBN prints as its bare digits - hyphens laid in the wrong place read as another
publisher's number, which is worse than none.

**A person now carries the platforms their books are bought at**, in a table of their own -
`book_contributor_link`, one row per platform, the same shape a book's `book_link` has. Run the
migration:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

The rows are written in the back office, under the "Buy" fieldset of a person's screen, and the page
prints them in the very card a book's page prints, under `#shops` (see `Contributor:Shops`). A site that
had composed that card by hand - a button block plus one card per store - replaces it with those rows and
deletes the blocks.

**The five listing kinds carry their own head**, and `book_to_be_published` no longer writes one of its
own. `book_series`, `book_books`, `book_contributors`, `book_to_be_published` and `book_serie_strips` each
take an anchor, an eyebrow, a title, a paragraph and a colored flat - the very fields a `text_section`
offers - so the text block a page used to place above each listing is now typed on the listing itself.
On every page composed before this version:

- open each listing block, type its eyebrow, title and paragraph, then delete the `text_section` above it;
- type the heading of the "to be published" section on its own block: it printed
  `label.books_to_be_published` and `text.books_to_be_published` by itself, and prints nothing until it is
  typed;
- re-point any menu entry aiming at one of those sections: the anchor is now the block's own
  (`#the-anchor-<block id>`), where the text block above it wrote `#the-anchor`.

**`Book:ToBePublished`, `Book:BooksSection` and `Serie:SeriesSection` are gone**, and with them
`label.books_to_be_published`, `text.books_to_be_published`, `text.books_to_be_published_social`,
`label.books_latest` and `label.series_ours`: the three wrote a heading of their own over a grid the block
kinds now draw under the one an editor types. A page still calling one of them composes that section in the
back office instead.

**`Contributor:Resume` is gone**, the sentences a person is introduced with being read inside
`Contributor:Hero` since this version: a page or a stylesheet calling that component drops the call.

## v2.5

**An author is now a row, not a string.** `Book` and `Serie` each lose `author`, `author_website`,
`illustrator` and `illustrator_website`, and gain `author_id` and `illustrator_id` pointing at the new
`Contributor` (table `book_contributor`). One entity holds both roles — writing and illustrating are two
roles, not two natures, and the same person often holds both — so a person exists once, with one page and
one slug, however many hats they wear.

**The migration `doctrine:migrations:diff` writes is not usable as it comes out.** It puts the `ADD` of the
two id columns and the `DROP` of the four string columns in the same `ALTER TABLE`, which throws the names
away before anything can read them. Split it: the `ADD`s first, then the steps below, then the
`DROP`s. Check as well that the diff has not turned an `author` dropped and an `author_id` added into a
`CHANGE author author_id` — it pairs a dropped and an added column of a compatible type and calls it a
rename, which would fill the foreign key with names.

```sql
-- 1. One row per distinct name, across the four columns of the two tables
INSERT INTO book_contributor (name, slug, website, position, creation, modification, hidden, is_deleted)
SELECT
    name,
    LOWER(REPLACE(REPLACE(REPLACE(name, ' ', '-'), '.', ''), '''', '-')),
    MAX(website),
    0, NOW(), NOW(), 0, 0
FROM (
    SELECT author AS name, author_website AS website FROM book_book WHERE NULLIF(author, '') IS NOT NULL
    UNION ALL SELECT illustrator, illustrator_website FROM book_book WHERE NULLIF(illustrator, '') IS NOT NULL
    UNION ALL SELECT author, author_website FROM book_serie WHERE NULLIF(author, '') IS NOT NULL
    UNION ALL SELECT illustrator, illustrator_website FROM book_serie WHERE NULLIF(illustrator, '') IS NOT NULL
) AS people
GROUP BY name;

-- 2. Each book and each serie points at the row its name stands for
UPDATE book_book b JOIN book_contributor c ON c.name = b.author SET b.author_id = c.id;
UPDATE book_book b JOIN book_contributor c ON c.name = b.illustrator SET b.illustrator_id = c.id;
UPDATE book_serie s JOIN book_contributor c ON c.name = s.author SET s.author_id = c.id;
UPDATE book_serie s JOIN book_contributor c ON c.name = s.illustrator SET s.illustrator_id = c.id;

-- 3. Nothing left unmatched, which would be a name lost on the way - the four together must answer 0
SELECT
    (SELECT COUNT(*) FROM book_book WHERE NULLIF(author, '') IS NOT NULL AND author_id IS NULL) AS book_author,
    (SELECT COUNT(*) FROM book_book WHERE NULLIF(illustrator, '') IS NOT NULL AND illustrator_id IS NULL) AS book_illustrator,
    (SELECT COUNT(*) FROM book_serie WHERE NULLIF(author, '') IS NOT NULL AND author_id IS NULL) AS serie_author,
    (SELECT COUNT(*) FROM book_serie WHERE NULLIF(illustrator, '') IS NOT NULL AND illustrator_id IS NULL) AS serie_illustrator;

-- 4. Two distinct names can have given the same slug ("Jean-Luc Picard" and "Jean Luc Picard"): rename before the unique index is laid
SELECT slug, COUNT(*) AS nb, GROUP_CONCAT(name) FROM book_contributor GROUP BY slug HAVING nb > 1;
```

**`slug` carries a unique index**, and that is the third thing to take out of the diff: `book_contributor`
being a new table, the index is written inside its `CREATE TABLE`, where it would make step 1 fail as a
whole rather than let query 4 be read — SQL cannot tell two spellings of one name from two people, so it
groups by name and lets both rows in. Drop the `UNIQUE` off the column in the `CREATE TABLE`, run steps 1
to 4, rename in the back office every slug query 4 lists — a renamed slug leaves a 301 behind, so nothing
breaks — then lay the index for good:

```sql
CREATE UNIQUE INDEX UNIQ_book_contributor_slug ON book_contributor (slug);
```

**The slugs that query builds are provisional**: SQL cannot strip accents, so "Ludmila Brazović" comes out
as `ludmila-brazović`. Look the list over in the back office after the migration and rewrite the ones that
need it — a renamed slug leaves a 301 behind, so nothing breaks.

**Two new ConfigBundle entries**, `book-route-contributors` and `book-route-contributor`, seeded at
"auteurs" and "auteur". Left empty, neither page is served — which is what a site whose catalog credits
nobody wants. Run `c975l:config:import` (or whatever your app calls it) so they land in the dashboard.

**What changes in your own code**, if you wrote any against these:

| Was | Is now |
| --- | --- |
| `$book->getAuthor()` → `?string` | → `?Contributor` |
| `$book->getEffectiveAuthor()` → `?string` | → `?Contributor` |
| `$book->getAuthorWebsite()` | gone — `$book->getAuthor()?->getWebsite()` |
| `$book->getEffectiveAuthorWebsite()` | kept, reads the address off the person |
| `$serie->setAuthor('Tim Loval')` | `$serie->setAuthor($contributor)` |

**A template printing `{{ book.author }}` keeps working**: `Contributor::__toString()` returns the name.
One printing `{{ book.authorWebsite }}` does not — use `{{ book.effectiveAuthorWebsite }}`, which stayed.

**Your content archives read on either version.** The book and serie exports still carry `author`,
`authorWebsite`, `illustrator` and `illustratorWebsite` as plain strings; on the way in, `ContributorResolver`
matches each name against the people already recorded and creates the row when this environment holds none.
So an archive taken before this version imports unchanged, and one taken after imports into a site still on
v2.4.

## v2.4.0

**A new column on three tables: `hidden`** (boolean, default `false`), on `book_serie`, `book_book` and
`book_strip`. It carries a row set aside: kept whole in the back office, off every public listing and every search, its page answering 404,
and out of `sitemap-book.xml` at the next `c975l:sitemaps:create`. **Generate and run the migration**;
nothing else to do, every existing row landing shown.

It is not the trash and does not replace it: `isDeleted` still means "deleted, restorable" and still
answers 410. See the README's [Setting a row aside](README.md#setting-a-row-aside).

## v2.2.0

**KnpPaginatorBundle leaves the bundle's dependencies.** The catalog, the series and the planches grow as the
visitor scrolls rather than turning pages, and `BookService`, `SerieService` and `StripService` return CoreBundle's
`c975L\UiBundle\Model\Pagination` where they returned Knp's `PaginationInterface`. The two answer the same
figures - `getCurrentPageNumber()`, `getPageCount()`, `getTotalItemCount()`, `getItemNumberPerPage()`, `route`,
`query()` - and are countable and iterable alike, so a template reading one of those reads the other unchanged.
**An app implementing `BookServiceInterface`, `SerieServiceInterface` or `StripServiceInterface` itself, or
type-hinting `PaginationInterface` on what they return, has that type to change.** See CoreBundle's UPGRADE.md for
removing the package from the app.

**A template overriding `book/index.html.twig`, `serie/index.html.twig` or `strip/index.html.twig` keeps its page
links** and goes on working, `<twig:c975LUi:Pagination:Pagination>` aside, which is removed: those overrides render
the links themselves or take the bundle's own templates back.

## v2.1.0

**A book no longer holds a trailer or a filmed episode.** The `trailer` and `podcast` file kinds leave
`BookMediaKind`, their two collections leave the back office (`BookCrudController`), and the "Watch" and "Listen"
cards no longer print them. Nothing in the schema changes — a kind is a plain string on `book_media` — so
`doctrine:migrations:diff` has nothing to say here. What changes is that the rows carrying those two kinds become
unreachable: no field edits them any more, and no page renders them.

**If your catalog has uploaded any**, decide what becomes of them before upgrading. They are inert either way, but
they go on taking their room on the disk. To see what you hold:

```sql
SELECT kind, COUNT(*) FROM book_media WHERE kind IN ('trailer', 'podcast') GROUP BY kind;
```

To be rid of them, move the files out of `public/medias/book/books/` first — the rows are what names them, and a
deleted row leaves no trace of which file belonged to it — then:

```sql
DELETE FROM book_media WHERE kind IN ('trailer', 'podcast');
```

**If you have overridden `Book/Podcasts.html.twig` or `Book/Videos.html.twig`**, both lost the block printing that
video. The rest of each card is untouched: the recording, the download buttons and the podcast apps under "Listen",
the book's own videos and the platforms under "Watch".

**If you read `BookSectionsExtension::CARD_KINDS` or the `book_card_kinds()` Twig function**, both are gone. They
named the two kinds a card fetched from whichever version carried them, and there is no longer anything to fetch.
`book_medias_of_kind()` stays, for whatever kind your own site names.

**If you declare your own file kinds** through `BookCustomizationProviderInterface::getMediaKinds()`, nothing
changes — and `trailer` is now a word the bundle leaves free, so a site still wanting one declares it and prints it
in a fragment of its own (see `getSections()`).

**Four translation keys leave the `book` domain**: `label.media_trailer`, `label.media_podcast`,
`label.trailer_media-help` and `label.podcast_media-help`. `label.videos-help` and `label.watch-intro` no longer
mention the trailer either. Override them in your app only if you had overridden them before.
