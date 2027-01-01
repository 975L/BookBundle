# Changelog

## v2.57.0

Interface in twelve more languages

- Interface in Greek, Romanian, Czech, Slovak, Hungarian, Bulgarian, Croatian, Slovenian, Estonian, Latvian, Lithuanian and Icelandic, the spoken narrations staying in English, French and Spanish (01/01/2027)
- Books and series: written in these languages too, on the back office, by MCP and by `c975l:book:publish` (01/01/2027)
- English settings: quotation marks as English writes them (01/01/2027)
- Polish guided project on exports: button named as the screen shows it (01/01/2027)

## v2.56.2

CI actions up to date

- CI actions bumped: setup-php 2.41.0, codeql-action v4.39.7 (01/01/2027)

## v2.56.1

Pages without a picture share the site's image

- Contributors, series, books, listening pages and planches without a picture share the site's own image instead of a placeholder (31/12/2026)

## v2.56.0

Interface in Danish and Polish

- Interface in Danish and Polish, the spoken narrations staying in English, French and Spanish (31/12/2026)
- Books and series: written in Danish or Polish too, on the back office, by MCP and by `c975l:book:publish` (31/12/2026)
- Books: message shown on publishing a version of a book already replaced corrected in English and Spanish (31/12/2026)

## v2.55.0

Interface in seven more languages

- Interface in Italian, German, Portuguese, Dutch, Swedish, Norwegian and Finnish, the spoken narrations staying in English, French and Spanish (31/12/2026)
- Books and series: written in any of the ten languages, on the back office, by MCP and by `c975l:book:publish` (31/12/2026)
- Guided projects: reader and text section kinds quoted under their real names (31/12/2026)
- French: « Un listing » corrected (31/12/2026)

## v2.54.9

Seeded e-mails follow the languages of the site

- E-mails: seeded in the languages the site offers and the bundle ships, no longer always in French, English and Spanish (30/12/2026)
- Requires `c975l/core-bundle` ^1.129.14 (30/12/2026)

## v2.54.8

No rating on an upcoming book

- Books: rating stars hidden on the page and the card of a book not out yet (30/12/2026)
- Books: `aggregateRating` left out of the JSON-LD of a book not out yet (30/12/2026)

## v2.54.7

Strips of a hidden serie no longer reachable

- Characters, book settings: lists open to editors only (30/12/2026)
- Strips: a strip whose serie is hidden answers a 404, as the serie does (30/12/2026)
- Books: title escaped in the message shown after publishing a new version (30/12/2026)
- `MediaRepository`: dead code removed (30/12/2026)
- License header on every source file (30/12/2026)
- Comments: shortened, one line each, in English (30/12/2026)

## v2.54.6

ISBN kept by a new version still on sale, film of a book for the apps

- ONIX feeds: an edition out of print left out when its ISBN is still on sale, a new version keeping the ISBN of the one it replaces (28/12/2026)
- `c975l:book:publish`: a `newVersion` manifest keeping every ISBN of the book already out brings it up to date under its own day, no longer set aside nor withdrawn (28/12/2026)
- Apple Books: an edition out of print no longer taken off sale when another one still sells its ISBN there (28/12/2026)
- Listening JSON: a video held both on a platform and as a file given with both addresses (28/12/2026)
- Media kind `video_cover`: picture shown before the video of a book is played, uploaded beside its videos, laid by `c975l:book:publish` and given by the listening JSON as `videoCover` (28/12/2026)
- `c975l:book:publish`: `video` key laying an MP4 on the video of the book (28/12/2026)
- MCP: file of each video given by the sheet of a book (28/12/2026)
- Export of the books: a video held on a platform kept when its file has left the disk (28/12/2026)
- Help of the videos of a book: a row takes a file, an address or both (28/12/2026)

## v2.54.5

CI no longer failing on an outage of Codacy

- CI: upload of the coverage to Codacy no longer blocking (26/12/2026)

## v2.54.4

Covers of the listings read without the pages of the books

- Catalog, search, serie and contributor pages reading the covers alone, no longer every file of the books they list (25/12/2026)
- `BookRepository::withMedias()` reading every file of a list of books, for the listening pages (25/12/2026)

## v2.54.3

Contact address of the 975L Community

- Contact address of the 975L Community author given in `composer.json` (25/12/2026)

## v2.54.2

Book and planche listings read in fewer rows and queries

- Books index and planches of a serie: the page and the total read in SQL, no longer cut out of every row (24/12/2026)
- Books published the same day ordered by id, the last added first (24/12/2026)
- Page of a serie: books' images and characters' faces read in one query each, planches counted instead of loaded (24/12/2026)
- Indexes of the series: books and planches tested by an `EXISTS` instead of joined (24/12/2026)
- `book_serie_strips` at random: only the planches drawn are read (`StripServiceInterface::findRandomPublishedBySerie()`, `SerieServiceInterface::findOneBySlug()`) (24/12/2026)
- Page of a contributor: the serie of their books read with them (24/12/2026)

## v2.54.1

Serie flyer download link named after its file

- `SerieMediaType`: the flyer's download link reads its file's name instead of the untranslated `vich_uploader.link.download` (22/12/2026)

## v2.54.0

Serie flyer at the foot of its page, block display dates kept on copies

- `Serie`: a « Flyer » PDF field, its first page and a download button closing the serie's page (`Serie:Flyer`) (22/12/2026)
- `book_serie_get` names the serie's flyer, the serie creation guided project offers it (22/12/2026)
- `c975l/core-bundle` required at `^1.124` (22/12/2026)
- `BookDuplicator`: a copied block keeps its display dates (22/12/2026)

## v2.53.2

Colorings preview header on EasyAdmin 5.12 components

- `easycorp/easyadmin-bundle` required at `^5.12` (22/12/2026)
- Colorings preview: title and help rendered by `<twig:ea:PageHeader>` (22/12/2026)

## v2.53.1

Composer stability settings removed

- Removed `minimum-stability: dev` and `prefer-stable` from `composer.json` (21/12/2026)

## v2.53.0

Slugs cut short reach their row, the demo catalog tells planches

- Added a 301 from a book's or a strip's slug cut short to the one row it begins, under ten characters or when two rows share it a 404 (21/12/2026)
- Added `findOneBySlugPrefix()` to `BookServiceInterface` and `StripServiceInterface` (21/12/2026)
- Added a serie of three planches to the demo catalog, their page and panels read off `strip/<slug>` (21/12/2026)
- Fixed the block showcase's planches linking to rows no site held (21/12/2026)

## v2.52.2

Guided projects and shared code moved onto CoreBundle's bases

- Fixed a book's and a serie's sections named in the row's language instead of the one the page is read in (19/12/2026)
- Moved the guided projects onto CoreBundle's `AbstractGuidedProjectProvider` (19/12/2026)
- Moved the narration test onto CoreBundle's `NarrationCatalogueTestCase` (19/12/2026)
- Moved the block forms onto CoreBundle's `AbstractBlockType` (19/12/2026)
- Moved `BookTranslator` onto CoreBundle's `AbstractRowTranslator` (19/12/2026)
- `BookTranslator` refuses a row of another bundle rather than filing it under the people (19/12/2026)
- Moved the creation, modification and user fields of the entities onto CoreBundle's traits (19/12/2026)
- Required `c975l/core-bundle` ^1.123 (19/12/2026)

## v2.52.1

Long back-office field lists split into smaller methods

- `BookCrudController` page tab and `SerieCrudController` fields split into private methods, fields and order unchanged (18/12/2026)

## v2.52.0

Apple Books link added to the books on its own

- `c975l:book:apple:link` adds nightly the Apple Books link of the books out whose ebook Apple sells, looked up by ISBN one every three seconds, no Apple account needed (18/12/2026)
- `book-apple-store` setting, the country of the Apple Books store (18/12/2026)
- Setting a version aside takes the Apple Books link of the previous edition off the book (`BookVersionPublisher::setAside()`) (18/12/2026)
- `symfony/http-client` required (18/12/2026)

## v2.51.0

Previous version withdrawn everywhere on the new one's day, new version no longer rewriting the twin's editions

- `"withdrawPrevious": true` in a book manifest sets the previous version aside out of print (`BookVersionPublisher::setAside()` `$withdraw`) (17/12/2026)
- An edition out of print is no longer sold in the shop, stays in the ONIX feed as out of print once replaced, hands no file to Google Play and is taken off sale on Apple Books (`AppleBooksTransporter::withdrawalPackage()`) (17/12/2026)
- Going out of print clears `appleDeliveredAt`, Apple Books being told once (17/12/2026)
- A new version published from a manifest no longer rewrites the editions just moved to the twin (`setAside()` reads the book again, `Book::getEdition()` skips another book's edition) (17/12/2026)
- Guided project *Take an edition off sale* telling the shop and Apple Books withdraw it too (17/12/2026)

## v2.50.1

Book index test comment no longer naming the replaced version

- `BookIndexQueryTest` comment no longer says Doctrine reads the replaced version with the books (17/12/2026)

## v2.50.0

Slug indexes, lazy replaced version, Apple Books delivery by Transporter

- `slug` indexed on `book_book`, `book_serie` and `book_contributor`, for their public pages (17/12/2026)
- Book index reading the serie, translation, author and illustrator with each book (17/12/2026)
- [BC-Break] `Book::$previousVersion` replaced by a lazy `previousVersions` collection, `getPreviousVersion()` and `setPreviousVersion()` unchanged (17/12/2026)
- Replaced version no longer joined in the catalog, contributor and version choice queries (17/12/2026)
- `c975l:book:apple:deliver` delivers the ebooks ticked "Apple" to Apple Books through Transporter, nightly, again when a file changes (17/12/2026)
- A book Apple lacks is created from the ONIX record, free on sale at its date, priced not for sale (17/12/2026)
- `book-apple-transporter`, `book-apple-provider`, `book-apple-user` and `book-apple-password` settings (17/12/2026)
- `BookEdition::$appleVendorId` and `$appleDeliveredAt`, shown on the edition form, exported, imported and in the MCP edition tool (17/12/2026)
- `epub_sample` edition file kind, the sample of a read-aloud EPUB Apple Books requires, never sold (17/12/2026)
- `symfony/process` required (17/12/2026)

## v2.49.2

Strips index left out of the sitemap while it lists no serie

- `BookSitemapProvider` declares the strips index only once a serie telling published strips is listed on it (14/12/2026)

## v2.49.1

Documents to print imported with their file

- `c975l:book:printables:import` sets a new document's file before persisting it, Vich uploading on prePersist (12/12/2026)
- `Book::getPublishedPrintables()` and the `book_printables` block skip a document saved without its file, which broke the book's page (12/12/2026)
- The book and strip form tabs carry fixed ids (`BookCrudController::TAB_*`, `StripCrudController::TAB_MEDIA`), the guided tours pointing at them by id rather than by position (12/12/2026)
- `easycorp/easyadmin-bundle` ^5.11 required (12/12/2026)

## v2.49.0

Files of a version still to come sent to Google Play ahead of its day

- `BookPendingVersions::files()`, the files a kept version names for an ISBN, and `stamp()`, what their cache is keyed by (07/12/2026)
- `GooglePlayFeed`: a version still to come lists its files and cover as soon as it is kept, Google wanting a pre-order's content three days before its day (07/12/2026)

## v2.48.0

New versions waiting for their day announced ahead in the feeds

- `BookPendingVersions`, a new version kept under `var/book/versions` announced as forthcoming in the ONIX and Google Play feeds, its ISBNs not sent yet only (05/12/2026)
- `book_onix_forthcoming_cover`, the cover of a version still to come served under the ONIX route until it is out (05/12/2026)

## v2.47.0

Visitors report a problem on a book

- `BookReportTargetProvider`, books offered to UiBundle's visitor reports as `book`, closed until an administrator opens them (05/12/2026)
- Book page: a "report a problem" fold under the reviews section, under the same conditions (05/12/2026)
- Book edit screen: the book's own report setting (05/12/2026)
- Guided project `book-creation`: a step on the book's report setting (05/12/2026)
- `c975l/core-bundle` ^1.112.1 required (05/12/2026)

## v2.46.1

Rector and PHPStan no longer pinned

- Rector and PHPStan no longer pinned, the CI installing Rector in its latest release again (05/12/2026)

## v2.46.0

Sections added book by book by UiBundle's page section providers

- Book page: sections UiBundle's `PageSectionProviderInterface` adds to one book laid after the section they name, with their fragment and its variables (04/12/2026)
- Hero: a section added by a provider offered by a button, the buttons following the page's order (04/12/2026)
- Link and video address fields completing an address typed without its scheme with `http://` (05/12/2026)
- c975l/core-bundle required at ^1.111 (04/12/2026)
- Quality tools updated to PHPStan 2.4.0 and Rector 2.9.3, Rector's new rules applied (04/12/2026)

## v2.45.1

Rector and PHPStan pinned

- Rector and PHPStan pinned in require-dev to the versions checked on every c975L bundle, Rector no longer installed by the CI (04/12/2026)
- `bin/ci.sh` replays the CI with other versions of the pinned tools through `QUALITY_TOOLS` (04/12/2026)

## v2.45.0

Book and serie blocks keep the language being read

- Book, to-be-published, printable and serie blocks list the rows written in the request's language, every row when none is (04/12/2026)

## v2.44.3

OpenSSF Scorecard

- OpenSSF Scorecard run weekly, its badge in the README (04/12/2026)

## v2.44.2

CI actions bumped, Dependabot grouped in one pull request

- CI actions bumped: checkout v7.0.1, setup-php 2.40.0, setup-python v7.1.0 (04/12/2026)
- Dependabot groups the action updates in one monthly pull request (04/12/2026)

## v2.44.1

Security policy, CI actions pinned by SHA

- Added `SECURITY.md`, vulnerabilities reported privately through GitHub (03/12/2026)
- CI actions pinned by SHA, kept up to date by Dependabot (03/12/2026)

## v2.44.0

MCP tools for every screen of the catalog, publishing kept to admins

- Added `Mcp\CatalogRows`, the role, row lookup, unique slug and constraint checks every catalog tool shares (30/11/2026)
- Added MCP tools for series, people, characters, planches, categories and the catalog page (`Mcp\SerieTools`, `ContributorTools`, `CharacterTools`, `StripTools`, `CategoryTools`), what an editor adds staying hidden and a planche showing only characters of its serie (30/11/2026)
- Added `book_details`, `book_details_edit`, `book_credits`, `book_links`, `book_edition_save`, `book_video_save` and `book_part_delete` for the rest of a book's sheet (`Mcp\BookDetailTools`), an edition's price an admin's (30/11/2026)
- Added `book_translation` and `book_translate` for the texts of every row in the site's other languages (`Mcp\TranslationTools`) (30/11/2026)
- Added `book_publish`, `book_visibility`, `book_trashed`, `book_trash`, `book_restore` and `book_purge` for administrators (`Mcp\CatalogAdminTools`) (30/11/2026)
- `BookBlockOwnerResolver` tells the MCP block tools the role and the block picker context of its screens (`BlockOwnerScreenInterface`) (30/11/2026)
- An edition is validated with its book, its pages never below zero (01/12/2026)
- Requires `c975l/core-bundle` ^1.108 for `McpGuard` and `BlockOwnerScreenInterface` (30/11/2026)

## v2.43.0

Symfony 8.2 required for the routing condition service

- Requires `symfony/routing` ^8.2 (30/11/2026)
- `BookRoutePrefix` takes `AsRoutingConditionService` from the Routing component (30/11/2026)

## v2.42.0

Printables laid from a manifest, colorings previewed before their day

- `c975l:book:printables:import <manifest.json> [--dry-run]` lays documents to print on their books, known again by the bytes of their stored file (26/11/2026)
- Added `AbstractBookManifestImportCommand`, the manifest reading shared by the colorings and printables imports (26/11/2026)
- A book's drawings to colour are previewed by level at `/management/book/{id}/colorings/preview`, linked from its row and edit page (26/11/2026)
- The `book-colorings` guided project shows the preview (26/11/2026)

## v2.41.0

A book's product comes out with the book

- The shop product of a book comes out the day its first version does, showing only that day before it (26/11/2026)

## v2.40.2

Book published again keeps its credits

- `c975l:book:publish` run again keeps the credits the book already holds instead of inserting them twice, a person named twice in a role credited once (26/11/2026)

## v2.40.1

No read nor watch button before a book is out

- The hero offers no « Read » nor « Watch » button on a book not out yet, its pages and videos waiting for its day (26/11/2026)

## v2.40.0

New version of a book published on its day

- `c975l:book:publish` takes `"newVersion": true`: a book already out is replaced on its day, the manifest kept under `var/book/versions/` until then (26/11/2026)
- `c975l:book:publish --pending`, run nightly by `BookMaintenanceTaskProvider`, publishes the new versions whose day has come (26/11/2026)
- Added `BookVersionPublisher::setAside()`, the versions gesture shared by the back office and the command (26/11/2026)
- `book_get` gives the day a new version waits for (26/11/2026)
- A book not out yet shows no pages, flipbook nor videos, as it shows no recording nor printables (26/11/2026)

## v2.39.0

Book published from a manifest, draft placed by its translation

- `c975l:book:publish <manifest.json>` creates or updates a book with its medias and editions, visible from its day, then writes it into the shop (26/11/2026)
- `Book::LANGUAGES` names the languages a book is written in (26/11/2026)
- `Book::translates()` links a book to the one it translates, and that one back while it names none (26/11/2026)
- `book_create` takes a book's number, language, serie and the book it translates, the two linked both ways (26/11/2026)
- `book_edit` changes a book's number, language, serie and the book it translates too (26/11/2026)
- `book_list` and `book_get` give a book's language, `book_get` the id of its serie and the book it translates (26/11/2026)

## v2.38.5

README banner centred, showcase film shown

- The contents of the README shown as a plain list again under its reference (23/11/2026)
- README banner centred, the showcase film's poster under the links, opening its YouTube video (23/11/2026)
- README support tip moved under its "Why" section (23/11/2026)
- `.markdownlint.json` allows the `p` and `img` elements the README centres its banner with, in place of `details` and `summary` (23/11/2026)

## v2.38.4

README's details and summary elements allowed by markdownlint

- `.markdownlint.json` allows the `details` and `summary` elements the README folds its reference in, as CoreBundle's does (23/11/2026)

## v2.38.3

README opened on a short overview for humans

- README opened on a short overview for humans, the reference folded below it (23/11/2026)

## v2.38.2

Book edited by an agent named after its account

- `book_edit` names the token's account as the book's last editor, as the back office does (23/11/2026)
- The MCP instructions and the edit tool say an edit of a book already shown appears on the site at once (23/11/2026)

## v2.38.1

php-http/discovery plugin allowed

- `php-http/discovery` plugin allowed in `allow-plugins`, so `composer qa` no longer stops on its prompt (21/11/2026)

## v2.38.0

[BC-Break] MCP catalog tools, release alert on scheduled strips

- `BookMcpProvider`: an agent lists and reads the books, adds a draft and writes its title and summary, with the rights of its token's account (21/11/2026)
- [BC-Break] A scheduled strip's page shows its title and date in a hero offering the release alert, `BookReleaseAlertServiceInterface::subscribeToStrip()` added (21/11/2026)

## v2.37.1

A scheduled strip can be held by its teaser

- A strip scheduled for a day to come can be named as the source of a social post (20/11/2026)

## v2.37.0

Strip published from a JSON manifest

- `c975l:book:strip:publish <manifest.json>` creates or updates a planche, visible from its day, its page and panels uploaded, and prints its address (20/11/2026)

## v2.36.0

[BC-Break] Book, series, strips, categories and contributors dates stored as immutable dates

- [BC-Break] Every date column is `datetime_immutable` or `date_immutable`, its getter returning `\DateTimeImmutable` (17/11/2026)
- Date setters still accept any `\DateTimeInterface`, stored immutable (17/11/2026)
- Date query parameters and date form fields immutable too (17/11/2026)

## v2.35.2

CI replay leaves the CPU to composer qa

- `bin/ci.sh`: the tests on the other PHP versions run at a lower priority, so that Rector's workers no longer fail under load (13/11/2026)

## v2.35.1

CI replay runs the other PHP versions in parallel

- `bin/ci.sh`: tests on the other PHP versions run in parallel with `composer qa`, each in its own copy, its log shown only on failure (12/11/2026)
- `bin/ci.sh`: identical in every bundle, the versions printed are those of the binaries `composer qa` runs (12/11/2026)

## v2.35.0

Drafts kept off the site, archives read safely, posted admin actions

- `BookColoringPalette`: pure black and pure white no longer divide by zero (12/11/2026)
- [BC-Break] A serie's books and a person's works are joined whole and filtered when read: `Serie::getShownBooks()` replaces `serie.books` in `serie/display.html.twig`, `Contributor::getBooks()` and `getSeries()` leave out what the catalog no longer shows (12/11/2026)
- `BookReleaseAlertController`: a submission with no timed display is shown back filled (`text.form_resend`), `isSuspicious()` read before `handleRequest()`, the timer armed right before rendering (12/11/2026)
- Duplicate, restore, delete for good and publish a new version are posted by their button, their routes refusing a GET (12/11/2026)
- A strip still to come keeps its announcement page without its drawing nor its reply in the metas, and out of search engines (12/11/2026)
- A copy of a book, a serie or a strip is saved hidden (12/11/2026)
- `StripRepository::search()`: characters matched through a join, the DQL no longer refused (12/11/2026)
- `StripRepository::findAllPublishedBySerie()`: medias read in one query (12/11/2026)
- `SerieRepository::findWithStrips()`: only series holding a strip out today (12/11/2026)
- A book of a hidden serie answers 404 on its page, its listening page and its release alert page, and is neither offered as a translation or a version nor listed on a person's page (12/11/2026)
- `Assert\Length` on every string column, `Assert\Range` on `Book::$number`, `Assert\PositiveOrZero` on the prices, `Assert\Url` on `Book::$crowdfunding` (12/11/2026)
- `BookEdition::setIsbn()` and the `isbn` filter keep digits and the X of an ISBN-10 only (12/11/2026)
- `Book::setSummary()` accepts null (12/11/2026)
- Publishing a new version cuts the twin's title to its column and runs in one transaction (12/11/2026)
- `book_categories` block no longer cached while a book is scheduled (12/11/2026)
- JSON-LD: translations and volumes hidden, trashed or replaced no longer named; offers `PreOrder` while undated, `Discontinued` out of print (12/11/2026)
- "Translations" and "Other versions" links leave out hidden books (12/11/2026)
- Book sections cache keyed on the labels' language too (12/11/2026)
- `newerVersion` help: link it only when the new version is published (12/11/2026)
- `MediaArchiver`: manifest paths read through `ArchivePath::resolve()`, stored names with an upload's extension only, nameless videos one row each, a drawing's fingerprint written again (12/11/2026)
- `c975l:book:colorings:import`: paths read through `ArchivePath::resolve()`, PNG only (12/11/2026)
- `BookLinkHealthCheckProvider`: a store down or silent is a warning (12/11/2026)
- `strip:import` skips the strips already imported, and a slug the table carries twice (12/11/2026)
- Files health check: a character's portrait named and linked to its screen (12/11/2026)
- A serie created by a book's or a strip's import is hidden until its own import, the import screen listing what waits for it (12/11/2026)
- AVIF refused on upload and on import alike, a stored one still served as `image/avif` (12/11/2026)
- Book import: an edition file of an unknown kind is left out (12/11/2026)
- `BookOnixBuilder`: trashed categories left out of the subjects, categories joined whole (12/11/2026)
- `BookRepository::findAllWithPrintables()`: documents to print joined whole, filtered through an `EXISTS` (12/11/2026)
- JSON-LD printed through a capture instead of `|raw` (12/11/2026)
- [BC-Break] `book/_section.html.twig` prints `body` without `|raw`: a site's section hands it a `{% set %}…{% endset %}` capture (12/11/2026)
- `CodeRulesTest` on `CodeRulesTestCase` (12/11/2026)
- `c975l/core-bundle` required in ^1.90 (12/11/2026)

## v2.34.2

Drawings to colour grouped under the documents to print's levels

- Drawings to colour grouped under the documents to print's levels: `kind` on the form, in the manifest and in `book_listen_json` (11/11/2026)
- Guided project `book-colorings`: the level (11/11/2026)
- `c975l:book:colorings:import`: a level the site doesn't name leaves its drawing out (11/11/2026)

## v2.34.1

Trash, delete and duplicate confirmations name the row

- Trash, permanent delete and duplicate confirmations name the row they act on (11/11/2026)
- `easycorp/easyadmin-bundle` required in ^5.10 (11/11/2026)

## v2.34.0

Drawings to colour imported in a batch from a manifest

- `c975l:book:colorings:import`: drawings laid on their books from a manifest, out with their documents to print (11/11/2026)
- `README.md`, `c975l-book-display-pages` skill: the import command (11/11/2026)

## v2.33.0

Drawings to colour on screen, their crayons read off their illustration

- `BookColoring`: a book's PNG drawing to colour, with its day, its crayons and its fingerprint, stored as sent (11/11/2026)
- `PublishedOnTrait`: the publication day `BookPrintable` and `BookColoring` share (11/11/2026)
- `BookColoringPalette`: eighteen crayons read off the coloured illustration, then black and two greys (11/11/2026)
- `BookColoringType`: the publication day and the illustration, read once on save and never stored (11/11/2026)
- `BookColoringFingerprintListener`: the hash of the drawing's bytes written on every upload (11/11/2026)
- `BookCrudController`: the "To colour on screen" collection in the "Page" tab and on the language screens (11/11/2026)
- `ListenJsonController`: `colorings`, each book's drawings out today, titled in the asked language, read by `BookRepository::withColorings()` (11/11/2026)
- Export, import and duplication carry a drawing's day and crayons (11/11/2026)
- `book-colorings` guided project (11/11/2026)
- `README.md`, `UPGRADE.md`, `c975l-book-display-pages` skill: the drawings to colour (11/11/2026)

## v2.32.0

The listening JSON hands out the app's opening pictures

- `ListenJsonController`: `openings`, the absolute urls of UiBundle's `app-opening` site graphics (10/11/2026)
- Requires `c975l/core-bundle` ^1.88.0 (10/11/2026)
- `README.md`, `c975l-book-display-pages` skill: the `openings` field (10/11/2026)

## v2.31.0

Documents to print coming out on a day of their own

- `BookPrintable::$publishedOn`: the day a document to print shows, none showing it at once (06/11/2026)
- `Book::getPublishedPrintables()`: the documents out today, read by the section and the `book_printables` block (06/11/2026)
- `BookRepository::hasScheduledPrintables()`: the `book_printables` block rendered live while a document waits for its day (06/11/2026)
- `BookPrintableType`: the publication day, beside the level (06/11/2026)
- Export, import and duplication carry the publication day (06/11/2026)

## v2.30.0

Documents to print stored under the word the site names them by

- `getSections()`: a `filename` key on `printables`, the word a document to print is stored under (05/11/2026)
- `BookPrintableNamer`: that word, then the level, in the book's language, before the book's slug (05/11/2026)
- `BookPrintableNameListener`: the prefix given on every upload, form, import and duplication alike (05/11/2026)
- `c975l:book:printables:rename`: the stored documents and their thumbnails brought to that name (05/11/2026)

## v2.29.1

Documents to print in one centred grid, captioned by their level

- `Book:Printables`: the documents in one grid, in the order of the levels, without a heading per level (05/11/2026)
- `Book:Printable`: captioned by its level, else its title, the title staying its alt and its link's title (05/11/2026)
- `Book:Printable`: the PDF opens in a new tab instead of being downloaded (05/11/2026)
- `.book-printables`: a few documents sit centred, on the book's page as on the `book_printables` block (05/11/2026)
- `.book-printables__level` removed (05/11/2026)
- `BookCustomizationProviderInterface::getSections()`: the `intro` key declared in its return shape (05/11/2026)

## v2.29.0

Documents to print on a book's page, and the block listing their books

- [BC-Break] `BookCustomizationProviderInterface::getPrintableKinds()`: the levels a site files its documents to print under (05/11/2026)
- [BC-Break] `BookServiceInterface::findAllWithPrintables()`: the published books holding a document to print (05/11/2026)
- `BookPrintable`: a PDF to print, with a title and a level, its thumbnail cut from its first page (05/11/2026)
- `Book:Printables`, `Book:Printable`: the `printables` section of a book's page, right before the informations (05/11/2026)
- `Book:Hero`: a button to the `printables` section (05/11/2026)
- No `printables` section while `isToBePublished()` (05/11/2026)
- `BookCrudController`: the book's "To print" collection, and its titles on the language screen (05/11/2026)
- `book_printables` block: the published books holding a document to print, each leading to its section (05/11/2026)
- `book_printables_by_kind()`, `book_section_anchor()`: the documents by level, a section's anchor as the site named it (05/11/2026)
- Duplication, export and import carry a book's documents to print (05/11/2026)
- Guided project `book-printables` (05/11/2026)

## v2.28.7

Silent hosts asked once more by the link health check

- `BookLinkHealthCheckProvider`: a host not answering is asked once more before being reported (05/11/2026)
- README lists every status code the link health check retries (05/11/2026)

## v2.28.6

bin/ci.sh takes lizard's latest release, as the CI does

- `bin/ci.sh`: lizard takes its latest release, as the CI does (03/11/2026)

## v2.28.5

CI tests PHP 8.5 and 8.6, bin/ci.sh replays them locally

- CI runs the tests on PHP 8.5 and 8.6 besides the quality job on 8.4 (03/11/2026)
- `bin/ci.sh` runs the tests on each other PHP version installed locally (03/11/2026)

## v2.28.4

Corrected stale ci.sh comment

- Corrected `bin/ci.sh` comment and message: vendor holds what composer.lock pins, not symlinks (02/11/2026)

## v2.28.3

No review asked for a book not out yet

- `book/display.html.twig`: no reviews section until the book is published (01/11/2026)
- `book/display.html.twig`: no reviews section for a book of a hidden serie (01/11/2026)

## v2.28.2

Uploads limited to what each field takes, rich text sanitized, the listening page of an unreleased book closed

- `BookCoverType`, `SerieMediaType`, `StripMediaType`, `ContributorMediaType`, `CharacterMediaType`: an image only (jpeg, png, webp, gif), an SVG or an AVIF refused (01/11/2026)
- `MediaFileFieldTrait`: an image, a PDF, an EPUB, a recording, a video or a WebVTT file only, read off the file's name and bytes (01/11/2026)
- `BookFlipbookType`: an mp4 by its name as well as by its bytes (01/11/2026)
- Summaries, presentations and listing intros printed through `sanitize_html('c975l.rich')` rather than `|raw` (01/11/2026)
- `Book.html.twig`: a title escaped, its " - " alone turned into a line break (01/11/2026)
- `ListenController::display()`: 404 on a book to be published; one a newer version replaces keeps answering, as its own page does (01/11/2026)
- `Podcasts.html.twig` and `BookSectionsExtension::book()`: no player, no audio download and no button to that page while `isToBePublished()`, the podcast app links staying, and no section when none is left (01/11/2026)
- `Assert\Url` limited to http and https on `BookLink::$url`, `ContributorLink::$url`, `Contributor::$website`, `Strip::$sourceUrl` and `Media::$youtubeUrl` (01/11/2026)
- UiBundle's `SafeUrl` on the `linkUrl` of `AbstractBookListingBlockType` (01/11/2026)
- Requires `c975l/core-bundle` ^1.85.0 (01/11/2026)

## v2.28.1

Recycle bin emptied through ConfigBundle's TrashBatchDeleteTrait

- `TrashableCrudTrait`: batch "Delete" of the trash checks the admin role before the first row (31/10/2026)
- `TrashableCrudTrait`: batch "Delete" of the trash flashes once how many rows went for good (31/10/2026)
- `TrashableCrudTrait::deleteEntity()`: a row of the trash is removed for good at the admin role only, refused otherwise (31/10/2026)
- Requires `c975l/core-bundle` ^1.84.0 (31/10/2026)

## v2.28.0

Trash emptied in a batch, and titled as such

- `TrashableCrudTrait`: batch "Delete" worded "Move to the trash" / "Delete permanently" (31/10/2026)
- `TrashableCrudTrait`: batch "Delete" of the trash removes for good, admin only (31/10/2026)
- `TrashableCrudTrait`: batch "Delete" of the trash posts back with its `trash` flag (31/10/2026)
- `TrashableCrudTrait`: batch "Delete" of the trash offered to the admin role only (31/10/2026)
- `TrashableCrudTrait`: row and batch removal share `removeForGood()` and its flash (31/10/2026)
- `TrashableCrudTrait`: trash index titled "Trash" rather than the family's plural (31/10/2026)
- `SerieCrudController`, `ContributorCrudController`: content guard chains to the trait's `deleteEntity()` (31/10/2026)
- Trash guided project mentions the batch gestures (31/10/2026)
- `action.move_to_trash` and `action.delete_permanently` read from ConfigBundle's `config` catalog (31/10/2026)
- Requires `c975l/core-bundle` ^1.83.0 (31/10/2026)

## v2.27.4

Demo pictures copied through UiBundle's DemoFixtureMediaCopier

- `BookDemoFixtureProvider`: pictures copied through UiBundle's `DemoFixtureMediaCopier`, its own copy removed (30/10/2026)
- Requires `c975l/core-bundle` ^1.81.3 (30/10/2026)

## v2.27.3

Book route prefixes read once per request

- Book route prefixes read once per request (29/10/2026)
- Required `c975l/core-bundle` ^1.79.8 (29/10/2026)

## v2.27.2

Book route prefixes on error pages, two guided projects

- `BookRoutePrefixListener` runs at `RedirectSubscriber::PRIORITY + 1`, so a gone page no longer ends in a 500 (29/10/2026)
- `BookRoutePrefixListener` fills a sub-request whose context holds no prefix (29/10/2026)
- Requires `c975l/core-bundle` ^1.80 for `RedirectSubscriber::PRIORITY` (29/10/2026)
- Guided project `book-video`, adding a video to a book (29/10/2026)
- Guided project `book-edition-withdrawal`, ticking an edition out of print (29/10/2026)

## v2.27.1

Shop publish listener declared by attributes

- `BookShopPublishSubscriber` listens through `#[AsEventListener]` instead of `EventSubscriberInterface` (28/10/2026)

## v2.27.0

Book posts drawn by series

- `BookSocialContentSource` implements `ScopedSocialContentSourceInterface`, its series as scopes (27/10/2026)
- `BookSocialContentSource::getContentScope()` answers the book's serie (27/10/2026)
- `BookRepository::findPostableLatest()` narrows to the series given (27/10/2026)

## v2.26.0

An edition said out of print

- `BookEdition::$outOfPrint`, ticked on the edition's form, exported and imported with it **Needs db update** (26/10/2026)
- `BookOnixBuilder` announces an edition out of print as such, `PublishingStatus` 07 and `ProductAvailability` 51 (26/10/2026)

## v2.25.3

ONIX completed for Google Play Books

- `AudioDurationReader` reads a file kept out of public/ too (26/10/2026)
- `BookOnixBuilder` measures the edition's own recording first (26/10/2026)
- `BookOnixBuilder` points a file to the book's printed edition, or marks it digital only (26/10/2026)
- `BookOnixBuilder` writes each contributor's summary as `BiographicalNote` (26/10/2026)
- `GooglePlayFeed` prices a free edition at 0.00, Google refusing `UnpricedItemType` (26/10/2026)

## v2.25.2

CI installs the latest lizard

- CI no longer pins lizard to 1.17.31 (25/10/2026)

## v2.25.1

Book posts carry the book's language

- Requires `c975l/core-bundle` ^1.79 for `SocialContent::$locale` (25/10/2026)
- `BookSocialContentSource` hands out the book's language as the post's locale (25/10/2026)

## v2.25.0

Book pictures at high resolution, the pages zoomed on click

- `BookMedia` implements `VichMultiSizeImageInterface`, a 1600px `-highres.webp` made beside each upload (23/10/2026)
- Book pages slider opens the clicked page over the site instead of turning to the next (23/10/2026)
- `coverHighres`, `coverBackHighres` and `pagesHighres` in the listening JSON, null where none wider exists (23/10/2026)
- `BookMedia` cuts no thumbnail, requires the CoreBundle release skipping a size of 0 (23/10/2026)
- `Media::getHighresFilename()` and `Media::derivedFilename()` name the derivatives for every subclass (23/10/2026)
- `BookHighresExtension::highres()` shared by `strip_highres` and the listening JSON, null for a highres no wider than the stored file (23/10/2026)
- Export/import archives carry the `-highres`/`-thumb` derivatives (23/10/2026)
- Covers grid on UiBundle's `--card-grid-min` and `--card-grid-gap`: a phone's size on a tablet, the 215px track from 1024px instead of 621px (23/10/2026)

## v2.24.0

Listens counted on a ticket the server times

- Requires `c975l/core-bundle` ^1.76 for UiBundle's `PlayTicket` (23/10/2026)
- Added `BookPlayDurationProvider`, a book's listen timed on its mp3 (23/10/2026)
- The listening page takes its ticket from `ui_play_start`: a story jumped to its end no longer counts a listen (23/10/2026)
- Added `playStart` and `play` urls to the listening JSON (23/10/2026)
- Apps must count listens through a `ui_play_start` ticket (23/10/2026) [BC-Break]
- Added `AudioDurationReader::ofMedia()`, reading a media under `public/` (23/10/2026)

## v2.23.0

Book videos dated by their platform, social column from UiBundle

- Requires `c975l/core-bundle` ^1.73 for UiBundle's `SocialStatusCrudTrait` (23/10/2026)
- Removed `Controller\Management\Trait\SocialStatusCrudTrait`, moved up to UiBundle (23/10/2026)
- The social column's date is read in the site's time zone (23/10/2026)
- No social column on the books and planches trash (23/10/2026)
- Added `Media::$uploadDate`, typed on a book's video **Needs db update** (23/10/2026)
- Added `c975l:book:video-upload-dates` to fetch it from the platform (23/10/2026)
- A VideoObject's `uploadDate` reads it first and is never later than today (23/10/2026)
- Archives export and import a video's upload date (23/10/2026)

## v2.22.6

Book videos published as VideoObject in JSON-LD and sitemap

- `BookSnippetBuilder::buildVideos()`: one `VideoObject` per platform video (23/10/2026)
- Book JSON-LD carries its videos as `video` (23/10/2026)
- `BookSitemapProvider`: book entries declare their videos as `videos` (23/10/2026)

## v2.22.5

Fourth cover borrowed from another version, like the cover

- `book_back_cover()`: the fourth cover, another version's for want of one (21/10/2026)
- Book page and `book_listen_json` read the fourth cover through `book_back_cover()` (21/10/2026)
- `book_listen_json`: a book whose url cannot be built answers `page: null` (21/10/2026)
- `book_listen_json`: `page` follows the negotiated language through CoreBundle (21/10/2026)
- `BookPublicUrlResolver::resolveLocalizedPath()` drops its `$locale` argument (21/10/2026)
- Requires `c975l/core-bundle` ^1.72.6 (21/10/2026)

## v2.22.4

Listening JSON gives the fourth cover and the book's page

- `book_listen_json`: `coverBack`, the fourth cover, null without one (21/10/2026)
- `book_listen_json`: `page`, the book's own page in the asked language, null where the site serves none (21/10/2026)
- `BookPublicUrlResolver::resolveLocalizedPath()` takes the language asked (21/10/2026)
- Requires `c975l/core-bundle` ^1.72.4 (21/10/2026)
- Character row actions through `EasyAdminActionHelper::iconOnlyDefaults()` (21/10/2026)

## v2.22.3

Character row actions icon-only

- Character row actions icon-only, ordered as on the other screens (21/10/2026)
- Character screen drops its detail action (21/10/2026)
- `translateAction()` created icon-only (21/10/2026)

## v2.22.2

Shop products carry the book's language

- Requires `c975l/core-bundle` ^1.70.2 (21/10/2026)
- Shop products take the book's language (21/10/2026)

## v2.22.1

Shop items carry the edition's ISBN as their GTIN

- Requires `c975l/core-bundle` ^1.70.1 (21/10/2026)
- Shop items take the edition's ISBN-13 as their GTIN (21/10/2026)

## v2.22.0

Book sections cached, listens counted, free books

- Requires `easycorp/easyadmin-bundle` ^5.7 (14/10/2026)
- Custom actions no longer add the `btn` classes EasyAdmin already sets (14/10/2026)
- Requires `c975l/core-bundle` ^1.67 (14/10/2026)
- `book_listen` counts a story heard to its end (14/10/2026)
- New `book_plays()` and `book-plays-minimum`: listens printed on the book and listening pages (14/10/2026)
- A book's sections cached until a book changes or midnight (14/10/2026)
- New `cache` key in `getSections()`: a site's `template` is cached only when `true` (14/10/2026)
- Catalog cache also dropped on links, credits, characters and any `book-*` setting (14/10/2026)
- Catalog cache also dropped on catalog translations and collection-only changes (14/10/2026)
- Catalog cache dropped once per flush (14/10/2026)
- Added `Book::isFree()`: a digital edition priced 0 titles the shops section "Get it free" (14/10/2026)
- Listening JSON gains `published`, `age`, `serie`, `credits`, `videos`, `plays` and `data` (14/10/2026)
- Listening JSON `plays` withheld below `book-plays-minimum` (14/10/2026)
- New `book-listen-data`: the site's fields the listening JSON hands out (14/10/2026)
- Guided project *book-edition-sale* explains a free digital edition (14/10/2026)
- Guided project *book-listen* explains the listen counter (14/10/2026)

## v2.21.0

Listening pages served as JSON

- New `ListenJsonController`: `book_listen_json`, the listening books and their files under absolute urls (13/10/2026)
- JSON answered with a weak `ETag`, 304 to a reader already holding it (13/10/2026)
- Added `BookRoutePrefix::LISTEN_CONDITION`, shared by every listening route (13/10/2026)
- Added `BookSectionsExtension::withAudio()` (13/10/2026)
- `book_listen` no longer follows a timecodes row holding no file (13/10/2026)

## v2.20.0

Books index composed in the back office, catalog Atom feeds

- New `BookSettings`: the books index's intro line and blocks, edited on the *Books page* screen **Needs db update** (09/10/2026)
- Added the *Books page* guided project and its translations (09/10/2026)
- New `BookFeedProvider` and `StripFeedProvider`: `/feed/book.xml` and `/feed/strip.xml` (09/10/2026)
- Book feed limited to the language it is read in (09/10/2026)
- Added `Strip::getShareMedia()`, read by the share image, the feed and the posts (09/10/2026)
- Planche medias loaded in one query by `findAllPublished()` and `findPostableLatest()` (09/10/2026)
- Book and strip sources implement `BrowsableSocialContentSourceInterface` (09/10/2026)
- Social post badge column on the books and planches lists, for the rows of the page shown (09/10/2026)
- Removed `BookRepository::findAllIds()` and `StripRepository::findAllIds()` (09/10/2026)
- Book JSON-LD carries the publisher and each edition's offer (09/10/2026)
- Creator relations set to null when the user is deleted **Needs db update** (09/10/2026)
- Link health check retries 500, 502 and 504 answers too (09/10/2026)
- Requires `c975l/core-bundle` ^1.61 (09/10/2026)

## v2.19

Listening pages downloadable for offline use

- `book_listen` mounts UiBundle's `Pwa:Download` button with the recording, pages, timecodes and cover (08/10/2026)
- `book_listen_index` links to the downloads page when the PWA is enabled (08/10/2026)
- Added the `label.listen_download` translation (08/10/2026)
- Added `ListenDownloadTest` (08/10/2026)

## v2.18.10

Throttled stores asked once more by the link health check

- `BookLinkHealthCheckProvider` re-probes a link answering 429 or 503 after a pause (08/10/2026)

## v2.18.9

First row of a book listing fetched eagerly

- `Book:Books` with `priority` fetches its first two covers eagerly (07/10/2026)

## v2.18.8

Contributors described in a full sentence

- A contributor without a biography is described by a sentence naming them and the site (07/10/2026)
- Added the `text.meta_contributor` translation (07/10/2026)
- Added `ContributorDescriptionTest` (07/10/2026)

## v2.18.7

Planches described in a full sentence

- A planche whose summary is shorter than 50 characters is described by a sentence naming it and the site (07/10/2026)
- Added the `text.meta_strip` translation (07/10/2026)
- Added `StripDescriptionTest` (07/10/2026)

## v2.18.6

Catalog pictures resized to webp on upload

- Book, serie, character and contributor pictures resized and converted to webp on upload (07/10/2026)
- Added `Media::getImageWidth()`: 1200px for a background or a page, 800px otherwise (07/10/2026)
- Added the `priority` prop to `Book:Books`, `Book:Book`, `Serie:Series` and `Serie:Serie` (07/10/2026)
- The index pages fetch their first cover eagerly (07/10/2026)

## v2.18.5

Listing pages described in a full sentence

- Listing pages fall back on a sentence naming the site as meta description (07/10/2026)
- Added the `text.meta_*` translations (07/10/2026)
- Removed the `label.*_summary` and `label.strips_series_list` translations (07/10/2026)

## v2.18.4

Edition files saved again without a duplicate row

- An edition's file slots edited by reference, a stored file no longer inserted again on save (07/10/2026)
- A file emptied with its checkbox leaves the edition on submit (07/10/2026)

## v2.18.3

Edition files linked and previewed in the back-office

- New `BookEditionFileController`: an edition's private file opened by the editor (07/10/2026)
- An edition's form links each stored file by its name, a cover shown as its preview (07/10/2026)

## v2.18.2

Demo books hold a digital edition

- Demo fixtures: every book holds a digital edition, for the `book-edition-sale` guided project (06/10/2026)

## v2.18.1

Document how to ask Google Play Books for the feed

- README: how to ask Google Play Books for the feed, field by field (06/10/2026)

## v2.18.0

EPUBs read aloud, edition covers and audiobooks sent to Google

- `BookEditionFile::$readAloud`: an EPUB read aloud along its text, a checkbox on the edition's EPUB **Needs db update** (06/10/2026)
- The shop's item of an EPUB read aloud is named so and tells the buyer the voice can be turned off, in every language the site offers (06/10/2026)
- `c975l:book:shop:import` prefers an EPUB read aloud to a plain one, read from its SMIL files, and ticks it (06/10/2026)
- `c975l:book:shop:import` copies a "version originale" into a book having no earlier version (06/10/2026)
- `c975l:book:shop:import` places the illustrated files before the "version originale" ones (06/10/2026)
- An edition's front and back covers kept as drawn (`BookEditionFileKind::CoverFront|CoverBack`), never sold: Google Play Books receives them as `<ISBN>_frontcover.jpg` and `<ISBN>_backcover.jpg`, the shop's product its front one (06/10/2026)
- Google Play Books receives the PDF as `<ISBN>.pdf` instead of `<ISBN>_interior.pdf` (06/10/2026)
- Google Play Books receives the audiobooks ticked "Google" too: in the ONIX, and under `audio/<collection>/` their recording and front cover (06/10/2026)
- The catalog's export and import carry an EPUB's read-aloud flag (06/10/2026)
- An audiobook without its own front cover is not sent to Google Play Books (06/10/2026)
- The ONIX announces an M4A recording as AAC (`A107`) (06/10/2026)
- The shop's product takes a digital edition's front cover before an audiobook's (06/10/2026)
- `BookShopPublisher` leaves out a file of an unknown kind (06/10/2026)
- Guided project `book-edition-sale` tells the covers and the read-aloud EPUB, in a new covers step (06/10/2026)
- Requires `c975l/core-bundle` ^1.56 (06/10/2026)

## v2.17.0

The catalog holds the files the editions are sold as, and Google Play Books fetches the ebooks on its own

- New `BookEditionFile`: the private files an edition is sold as (`BookEditionFileKind`), one per kind, each with its shop price **Needs db update** (06/10/2026)
- `BookEdition::$channels`: where the edition is handed out (`BookChannel`) **Needs db update** (06/10/2026)
- The public ONIX feed sends only the editions ticked "ONIX" [BC-Break] (06/10/2026)
- New `GooglePlayFeedController` and `GooglePlayFeed`: the folders Google Play Books fetches, behind HTTP Basic (06/10/2026)
- `book-route-google`, `book-google-collection`, `book-google-user` and `book-google-password` settings (06/10/2026)
- `BookOnixBuilder` writes `SalesRights` and `EpubTechnicalProtection`, and `build()` takes the editions a feed keeps (06/10/2026)
- A price of 0 is announced as free (`UnpricedItemType` 01) (06/10/2026)
- The catalog's export and import carry each edition's price, currency, channels and files (06/10/2026)
- New `BookShopPublisher`: a saved book is written into the shop through `ProductCatalogWriterInterface` (06/10/2026)
- `c975l:book:shop:publish` writes every book into the shop at once (06/10/2026)
- `c975l:book:shop:import` (`--dry-run`, `--product`): the one-shot copy of the shop's files into the editions (06/10/2026)
- An edition offers only the file slots its kind takes (`BookEditionFileKind::forEdition()`) (06/10/2026)
- New `BookEditionKind::of()`: an edition kind naming no file reads as printed in the ONIX and the JSON-LD [BC-Break] (06/10/2026)
- The shop is left alone while an edition ticked "Shop" has no file on disk (06/10/2026)
- The Google feed caches its file list and converts a cover once into the cache directory (06/10/2026)
- The Google ONIX is renamed only by a change to a book sent to Google or to its files (06/10/2026)
- The PDF thumbnail check skips the private files (06/10/2026)
- New `Book::getLatestVersion()` (06/10/2026)
- Guided project `book-edition-sale`, and a channels step in `book-creation` (06/10/2026)

## v2.16.0

A public ONIX 3.0 feed of the catalog

- New `OnixController`: the catalog as an ONIX 3.0 feed, one product per edition holding an ISBN-13, forthcoming books included (05/10/2026)
- `book-route-onix` setting naming the feed's address ("onix.xml"), empty by default (05/10/2026)
- `book-onix-publisher` setting naming the feed's publisher, the site's name for want of one (05/10/2026)
- `BookEdition` gets `price` (cents, tax included) and `currency`, edited with the edition **Needs db update** (05/10/2026)
- `BookCategory::$code` becomes `$codes`, one code per `BookSubjectScheme` (CLIL, Thema, BISAC) [BC-Break] see [UPGRADE.md](UPGRADE.md) **Needs db update** (05/10/2026)
- New `AudioDurationReader`: an MP3's playing time read from the file, announced as the audio edition's extent (05/10/2026)
- Guided project `book-onix-feed` walking the feed's settings (05/10/2026)

## v2.15.3

An optional page-turn sound on the listening page

- `book-page-sound` setting: a sound rings when the voice turns to the next page, off by default (05/10/2026)
- `Reader:Reader` takes `pageSound`, the bundle shipping `sounds/page-turn.mp3` (05/10/2026)
- `Book:Podcasts` listening link becomes a secondary button, set before the files (05/10/2026)

## v2.15.2

Podcasts card links to the listening page

- `Book:Podcasts` links to the listening page when the book carries timecodes (05/10/2026)
- `reader.js` follows UiBundle's `slider:changed` event instead of the dots' clicks (05/10/2026)
- The page the voice turns no longer seeks the recording back to its cue (05/10/2026)
- Listening page centred, its album no wider than 32rem (05/10/2026)
- Listening page's reader and player no longer print the book's title (05/10/2026)

## v2.15.1

Reader pages fade into each other

- `Reader:Reader` crossfades its pages instead of sliding them, none under reduced motion (05/10/2026)

## v2.15.0

Listening pages turning a book's pages along its recording

- Media kind `extract` renamed `page`: `Book::getPages()`, `Book:Pages`, anchor `#pages` [BC-Break] see [UPGRADE.md](UPGRADE.md) (05/10/2026) **Needs db update**
- Back-office "Extracts" field renamed "Pages", its help rewritten (05/10/2026)
- New media kind `cues`: a WebVTT file telling when each page starts in the recording (05/10/2026)
- New "Page timecodes" field in the book's "Listen" fieldset, `.vtt` only (05/10/2026)
- `Book::getCues()` and the `cueFiles` collection (05/10/2026)
- `Reader:Reader` takes `cuesFile`, read by `reader.js` in place of inline cues (05/10/2026)
- A book's timecodes follow its pages to the previous version on a new version (05/10/2026)
- New `ListenController`: `book_listen_index` and `book_listen`, behind `book-route-listen` (05/10/2026)
- `book-route-listen` setting, empty by default (05/10/2026)
- The listening index lists the books holding a recording in the language being read (05/10/2026)
- A book is played as a reader when it carries timecodes, as its cover and the player otherwise (05/10/2026)
- Listening index offered as a menu target when its prefix is set (05/10/2026)
- Unused `label.extract`, `label.media_extract` and `label.extracts` keys removed (05/10/2026)
- Listening pages keep to books holding an `audio/*` recording (05/10/2026)
- `m4a` and `wav` files typed as audio (05/10/2026)
- `BookLinkLocalizer` localizes the listening pages' links (05/10/2026)
- A pre-2.15 archive imports its `extract` files as `page` (05/10/2026)
- New `book-listen` guided project (order 6031) (05/10/2026)
- `book-reader` guided project points the listening page to the timecodes file (05/10/2026)
- `book-version-publication` guided project asks for the new pages (05/10/2026)
- `data-book-audios` and `data-book-cues` markers on the recording and timecodes fields (05/10/2026)

## v2.14

Language labels named in the page's language through Intl

- `book_language_label()` names a language in the request's locale, no longer by its endonym (29/09/2026)
- `BookTranslationExtension::languageLabel()` is no longer static, use `languageName()` [BC-Break] (29/09/2026)
- `Book:Book` and `Serie:Serie` print their language through `book_language_label()` (29/09/2026)
- Collection sources name their language in French (29/09/2026)
- Requires `symfony/intl` `^8.0` (29/09/2026)

## v2.13.1

A planche answers only in the languages it was written in

- `BookTranslatedLocales::forStrip()` gates a planche on its translated languages (29/09/2026)
- A planche's url in an untranslated language 301s to its bare url (29/09/2026)
- A planche's sitemap alternates name its translated languages alone (29/09/2026)
- Strip characters and search headings follow `book_ui_locale()` (29/09/2026)

## v2.13

Stars published only where shown, contributors as ProfilePage

- A contributor's page is published as a `ProfilePage` around its `Person` (28/09/2026)
- `book_json_ld()` takes `withRating`, no `aggregateRating` while `book-rating` is off (28/09/2026)
- Breadcrumb, item list, encoding and plain text delegated to UiBundle's `JsonLdBuilder` (28/09/2026)
- JSON-LD encoding survives an invalid byte (28/09/2026)
- Requires `c975l/core-bundle` ^1.47 (28/09/2026)

## v2.12.4

Card titles take their rank from the listing, characters sortable

- Requires `doctrine/dbal` `^4.5` (27/09/2026)
- Listing cards take a `level` prop, `h2` when the block draws no head (27/09/2026)
- Added `--book-card-title-size`, one card title size whatever its rank (27/09/2026)
- Characters are reordered by dragging, within their serie (27/09/2026)
- `ReaderBlockType` and `ReaderCueType` labels translated (27/09/2026)
- Guided tour highlights target the block just added (27/09/2026)
- Guided tour texts name the categories and characters among sortable lists and listing kinds (27/09/2026)
- Guided tour tells a platform link needs its kind and url (27/09/2026)
- `CharactersFromStripsCommandTest` names its column type (27/09/2026)

## v2.12.3

A platform link needs its kind and url, README links the demo

- The README opens on its bundle page, tutorials, block kinds and live demo with its back-office (25/09/2026)
- The license badge links to `main`, the branch `master` became (25/09/2026)
- `BookLink` and `ContributorLink` require their kind and url, validated through their owner's `links` (25/09/2026)
- Rector's Doctrine annotation set replaced by `withAttributesSets()` for Symfony, Doctrine and Sensio (25/09/2026)

## v2.12.2

Flag the Google Play affiliate setting as a feature

- `book-gplay-affiliate` setting marked `feature` (25/09/2026)

## v2.12.1

Bump actions/setup-python to v6 in CI

- CI uses `actions/setup-python@v6` (25/09/2026)

## v2.12.0

Books and planches feed SocialBundle, catalog cards cached

- Requires `c975l/core-bundle` `^1.33.0` (23/09/2026)
- Added `BookSocialContentSource` and `StripSocialContentSource` for SocialBundle's scheduled publication (23/09/2026)
- The route provider declares the `book_catalog` cache tag (`LinkableRouteCacheTagsInterface`) (23/09/2026)
- The `book.collection.books` sources declare the `book_catalog` tag, none while a book is scheduled (23/09/2026)
- A `book-route-*` setting saved invalidates the `book_catalog` tag (23/09/2026)

## v2.11.3

Declare symfony/validator, drop the unprefixed line-clamp

- Requires `symfony/validator` `^8.0`, used by entities and forms but never declared (21/09/2026)
- Serie tiles drop the unprefixed `line-clamp`, left to `-webkit-line-clamp` (21/09/2026)

## v2.11.2

phpmd leaves the quality chain for phpcs sniffs

- `controllers.js` joins one Stimulus application per page instead of starting its own: every call to `startStimulusApp()` also registers whatever `controllers.json` enables, so a page loading five of these barrels instantiated the `live` controller five times and a Live Component answered five times over (12/09/2026)
- PHP Mess Detector is gone from `composer qa` (12/09/2026)
- `phpmd.xml.dist` removed, along with its `.gitattributes`, `.gitignore` and PHPStan entries (12/09/2026)
- phpmd leaves the CI's tool install loop and its version line, in `bin/ci.sh` and `ci.yml` (12/09/2026)
- Debug calls and `exit()` are caught by `Generic.PHP.ForbiddenFunctions` (12/09/2026)
- `eval()` is caught by `Squiz.PHP.Eval.Discouraged`, raised to an error (12/09/2026)
- An empty catch, a `count()` in a loop test, a `goto` and a non-camelCase variable are caught by their own sniffs, all raised to errors (12/09/2026)
- The empty-catch sniff spares `tests/`, and the camelCase one the PEAR underscore (12/09/2026)
- The six `@SuppressWarnings` annotations phpmd needed are gone from the controllers (12/09/2026)
- Two guided-step keys say `page_tab` where the tab they open is named Page (12/09/2026)

## v2.11.1

Replace Doctrine deprecated calls

- Sort directions use `\SortDirection` instead of `'ASC'`/`'DESC'` (11/09/2026)
- `CharactersFromStripsCommand` introspects columns by unquoted name (11/09/2026)
- PHPStan reports deprecated calls, through `phpstan-deprecation-rules` (11/09/2026)
- PHPUnit sees Doctrine deprecations, `DOCTRINE_DEPRECATIONS` set to `trigger` (11/09/2026)
- PHPStan moves to require-dev, out of the CI's installed tools (11/09/2026)
- Requires `doctrine/orm` `^3.7` and `doctrine/dbal` `^4.4` (11/09/2026)

## v2.11.0

The catalog is read in every language the site declares

- **A book, a serie, a category, a planche, a character and a person are translatable**, through `BookTranslator` (10/09/2026)
- One row in every language, its translations stored beside it as a page's are (10/09/2026)
- A person's own name is not translated, a character's is (10/09/2026)
- Slugs, numbers, ISBNs, edition formats, age ranges and a book's language are left out (10/09/2026)
- **The title of a press cutting and of a promotional visual is translatable**, on the book's language screen (11/09/2026)
- **The eleven public screens answer at `/{_locale}/…`** in every language the site declares, translated or not (10/09/2026)
- `BookTranslatedLocales` holds which languages each screen answers in (10/09/2026)
- A numbered url keeps the language it was read in (10/09/2026)
- A serie asked under the other index' segment is redirected in the language it was read in (10/09/2026)
- `book_path()`, `serie_path()`, `book_category_path()` and `contributor_path()` answer in the language being read (10/09/2026)
- `BookLinkLocalizer` rewrites the catalog links stored in blocks the same way (10/09/2026)
- **The sitemap declares each page once per language**, with its `alternates` group (10/09/2026)
- The block extension, the collection source and the favorites lay the language on before copying a title (10/09/2026)
- **A serie's characters and a planche's neighbours follow the language being read** (11/09/2026)
- `StripServiceInterface::findCharactersBySerie()` returns `Character` entities [BC-Break] see [UPGRADE.md](UPGRADE.md) (11/09/2026)
- **The release alert page answers in the language the book is read in**, at `/{_locale}/book/release-alert/{id}` (11/09/2026)
- **This bundle's own labels follow the language being read**, through `book_ui_locale()` (10/09/2026)
- The language menu shows on these screens (10/09/2026)
- **The back office gains a language screen per row**, opened by a "Translate" action and the `?contenu=xx` tabs (10/09/2026)
- `ContentLocaleCrudTrait` holds it once for the six screens, its collaborators subscribed rather than injected (11/09/2026)
- A language screen stores what it writes on the flush saving the row (10/09/2026)
- A guided project walks through translating a book (11/09/2026)
- Translations are laid over a row for the render only, never persisted (10/09/2026)
- **A duplicated book, serie, category, planche or person carries its translations**, blocks and pictures included (11/09/2026)
- A new version carries the translations of its summary alone (11/09/2026)
- **A row removed for good takes its translations with it**, through `BookTranslationPurgeListener` (10/09/2026)
- The trash keeps a row's translations (10/09/2026)
- `CatalogueCompletenessTest` checks every language file of a domain against the source one (10/09/2026)
- The narration catalogue ships in Spanish too (11/09/2026)
- The reader block declares its title translatable (10/09/2026)
- **A demo site is seeded with its catalog in every language it declares** (10/09/2026)
- Requires `c975l/core-bundle` `^1.28.0` (10/09/2026)

## v2.10.1

A serie presents its characters only where there is something to present

- The characters section of a serie's page is drawn only where a character carries a face or a presentation (10/09/2026)

## v2.10.0

Where a catalog is sold is said by each book alone

- **A serie tile and a serie vignette drop their meta line**: how many books the serie had out and its language code, two marks nobody reads on a cover they are already looking at (09/09/2026)
- The card variant keeps the language it writes out under its title (09/09/2026)
- `book_serie_book_counts()` and the query behind it are gone with that line - one query per row, and the only reason `book_series` had a cache resolver of its own (09/09/2026)
- `BookService::countPublishedBySerie()` and its repository method stay, both public contracts a site may call (09/09/2026)
- `book_series` is a dateless kind now, cached under the catalog tag whatever its variant and whatever is scheduled: the count was the one thing a serie read a publication date for (09/09/2026)
- `--book-serie-meta-size`, `--book-serie-meta-spacing` and `--book-serie-tile-meta-color` are dropped from the tokens and from the scaffolded theme, nothing reading them any more (09/09/2026)
- The `book_stores` block kind is removed: no platform indexes a publisher's name, so its addresses could only ever be searches leading anywhere, where each book's own links already say where it is sold (09/09/2026)
- `--book-link-plate-height`, `--book-link-plate-min-width` and `--book-link-plate-mark-height` leave the tokens and the scaffolded theme with the plate that read them (09/09/2026)
- **A person's page no longer times out**: `ContributorRepository::findOneBySlugWithWorks()` fills each collection with its own query, where five joined collections crossed one another row by row (09/09/2026)
- **A grid of blocks fills the column it sits in**: the run of composed blocks is put back in a block flow, where a flex item's auto margin ate the free space and left every block centered on its own content (09/09/2026)
- The listings this bundle writes itself are laid in the same gutters as the blocks below them, a shelf of covers starting on the same left edge as a grid of pictures (09/09/2026)
- `.book-cards` is a grid rather than a flex row, and a cover fills the column it is given instead of being pinned at 150px (09/09/2026)
- A serie tile's summary is cut on an ellipsis by a line clamp, where a bare height ceiling stopped it mid-word (09/09/2026)
- The catalog section of the back-office menu carries its own icon (09/09/2026)

## v2.9.0

Who peoples a serie is a row of its own

- A contributor's site is offered as a button in their hero, where a line of text under the summary went unseen (09/09/2026)
- **BookBundle now requires CoreBundle 1.26**: a planche's whole page opens over the page through its `Image:Zoom` component, which 1.25 does not ship (09/09/2026)
- A guided project walks the characters screen, `book-character-creation`, before the one creating a planche - a planche cannot say who speaks until the character exists (09/09/2026)
- `CharacterCrudController` states the editor's role on its own rows, and opens its three screens on `label.info_character` like the five CRUD beside it (09/09/2026)
- A second character bearing one slug inside a serie reads as a message under the field rather than as a 500 (`#[UniqueEntity]`) (09/09/2026)
- **A serie's archive carries its people whole** - slug, name, group, presentation, position and portraits - so a restore puts back the rows an editor wrote rather than bare names (09/09/2026)
- An archive written before a character was a row of its own is read as the comma-separated names it carries, each slugified, instead of raising on the string (09/09/2026)
- `strip:import --dry-run` no longer persists the characters it would create (09/09/2026)
- New `Strip::getThumbnailMedia()`, read by `Strip:Card`: a wall of thumbnails shows the planche and no longer whichever media comes first (09/09/2026)
- The characters section of a planche's page is drawn only where the planche names somebody (09/09/2026)
- The guided step naming who speaks outlines the field's row, the widget being a TomSelect since the field became multiple, and its three descriptions no longer speak of a comma-separated list (09/09/2026)
- The three sections of a planche's page are parted by `--book-strip-section-gap`, and the dead `--book-strip-capture-padding` leaves the scaffold theme (09/09/2026)
- `header_comment` is enabled in `.php-cs-fixer.dist.php`, the MIT notice now laid and kept by the tool on every file of the bundle (09/09/2026)
- **The contributors index answers in a quarter of a second rather than in forty-five**: `ContributorRepository::findCredited()` asks what credits a person as five `EXISTS` tests instead of five joins that crossed one another row by row (09/09/2026)
- **Who peoples a serie is a row of its own** [BC-Break]: `Character`, held by its serie, carrying the name, the slug, the presentation and the face - one entity in place of the names a planche typed and the cards a site composed by hand (08/09/2026) **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- `Strip::$characters` becomes a `ManyToMany<Character>` and `$charactersSlug` is dropped, the listing's filter becoming a join rather than a `LIKE` over a comma-separated field (08/09/2026)
- `Strip::getCharactersList()` still answers the `[{name, slug}]` the chips and the structured data read (08/09/2026)
- **A serie of drawn pages can be browsed as a wall of thumbnails**: `book-strip-card` takes a fourth value, `thumbnail` - the planche as a linked picture with its title under it and no card around it (08/09/2026)
- A serie presents its people as a section of its own, above what it holds - `Serie:Characters`, drawing the very portraits UiBundle's "collection" block draws in its `portrait` variant, so a site that composed those cards by hand keeps the styling it already had. Parted into rows by `Character::$groupName` where a serie names "heroes" and "villains" of the same books, and the composed block can then be dropped (08/09/2026)
- New `c975l:book:characters:from-strips`, the upgrade step: one character per distinct name the planches carried as text, and the links to them. Reads the former column in SQL, so it runs between the two migrations, and says there is nothing to do once the column is gone (08/09/2026)
- Characters carry a screen of their own (`CharacterCrudController`, its own menu entry), which is what gives each of them an address the portrait's pencil leads to - a row nested in the serie's form had none. The name a chip wears reads right under the face rather than a line away (`--book-strip-character-label-line-height`), the archive carries their slugs, and an import writes a bare character for a slug the serie does not hold - so an archive from a site that never presented its characters comes in whole (08/09/2026)
- **`StripMedia` implements `VichMultiSizeImageInterface`**: an upload now leaves a thumbnail and a high resolution beside the stored file, UiBundle's `VichImageResizeListener` doing the resizing (08/09/2026)
- Medium 600, highres capped at 1600 and at what the source carries, thumbnail 300 - one set of measures for a planche and for the panels cut from it, a panel being squarer than the page rather than smaller (08/09/2026)
- `getHighresFilename()`/`getThumbnailFilename()` read the derivatives off the stored name, as GalleryBundle's own media does - no column, no migration (08/09/2026)
- **The whole page a planche shows opens over the page** through the new `<twig:c975LUi:Image:Zoom>`, in place of the slider a lone picture was run through (08/09/2026)
- New `strip_highres()` guards it: the derivative's name can be spelled for every media, but the file only exists for what was uploaded since - a planche predating this is shown without a zoom rather than with one leading to a 404. Re-upload its page to give it one (08/09/2026)
- **A planche shows its panels, then the whole page they were cut from**: `Strip:Medias` now places each media by the role it carries - the panels in a slider under "Panel by panel", the page under "Whole page", the printable file as a button. A planche whose medias carry no role keeps the single gallery of before, so nothing moves on a site whose planches are one picture, a reply or a gag (08/09/2026)
- New `StripMediaKind` enum (`case`, `page`, `thumbnail`, `card`) and `Strip::getMediasByKind()`, read by the template rather than filtering the collection by hand (08/09/2026)
- `Strip` offers a collection per role - `getPageMedias()`, `getCaseMedias()` and `getOtherMedias()` for whatever neither of the two claims, the card and the thumbnail included - each adder writing the role its own field stands for, the way a book's links are split by group. What the back-office binds a field to, `getMediasByKind()` taking an argument no form can bind (08/09/2026)
- **A planche's medias are ordered on their position and then on their id**: the position is typed in the back-office, so nothing makes it unique, and the database was free to order the rows sharing one as it liked - a planche whose panels shared a position read in one order on a page load and in another on the next (08/09/2026)
- The collection holding what neither role claims is named *Medias* and no longer after the absence of a role: on a site whose planches are a single picture - a reply, a gag - it is the only one that ever holds anything, and it is the very field that screen carried before the roles existed. Nothing to migrate there, a media already carrying `card` or no kind at all falling into it on its own (08/09/2026)
- **A planche media's form carries its role at last**: `StripMediaType` offered only the position and the file, so the back-office could not say what an upload showed - an optional `kind` choice is added under a `kind_editable` option, empty standing for the single gallery (08/09/2026)
- **The card capture is gone**: `strip:card`, the `strip_card` route (`/strip-card/{slug}`), its template and its tests are removed - every reply already carries its share image, no new one is planned, and a media uploaded from the back-office serves as `og:image` all the same **Breaking change** (08/09/2026)
- The command took the planche's first media and overwrote it, which since the roles could destroy the whole page a planche was cut from (08/09/2026)
- **A planche's medias are filed under three headings on the edit screen**: one collection for the panels, one for the whole page, and one for what neither claims - the heading a file is added under is what writes its role (08/09/2026)
- The role is offered as a choice on that last view only: the three named after a role write their own, and a choice there would let a file filed under one heading claim another (08/09/2026)
- Each pencil of a planche's page opens the collection its own section is drawn from: `STRIP_FIELDS` gains `cases` and `page`, which `Strip:Medias` lays on its two sections, `medias` still opening the collection the single gallery is read from (08/09/2026)
- **Every collection of the bundle breaks its ties on the id**: twenty-two `OrderBy` ordered on a position, a date or a number, none of them unique, so the database was free to order the rows sharing one as it liked (08/09/2026)
- New `StripMediaTypeTest`, and `EditPencilMarkupTest` now checks that every field the maps name is one its entity answers to (08/09/2026)
- **The neighbouring planches are reached from a row under the one being read**, and no longer from two arrows laid over it: an arrow flanking a drawing had no room to name where it led, and over a planche that is only words it sat across them. Each side now names its neighbour, the row centred under the planche as the planche is centred in the page. `--book-strip-nav-offset` becomes `--book-strip-nav-gap`, and the hover-reveal rules are gone (08/09/2026)
- A planche's transcript leaves the listing's card: `Strip:Summary`, written but called nowhere until now, becomes the page's "Transcript" section and takes a `heading`. A card summarizes a planche the visitor has yet to open, where this section is the text of the one being read (08/09/2026)
- New `book-serie-blocks` setting: where the blocks composed in the back-office read on a serie's page, under the listing of what it holds (`after`, the behaviour of before, and the default) or above it (`before`). A serie of planches often opens on who peoples it, and that presentation reads before the sixty planches it explains (08/09/2026)
- **A planche's share image is read by role and no longer by rank**: `og:image` took `medias|first`, and the back-office numbers each collection apart, so the first media of the whole set was no longer the one meant to stand for the planche - the whole page now, the card where the planche is words, and only failing both whatever it carries first (08/09/2026)

## v2.8.0

A book's hero offers every section it holds

- **A book's press documents are no longer deleted every time the book is saved**: `Book::setPresses()` replaced the collection where it now merges into it, and `orphanRemoval` read that replacement as every row removed - deleting the whole press file of the book on each save from the back-office (08/09/2026)
- The setter is what the form falls back to for this one collection: Symfony's inflector singularizes "presses" into "press", so `addPresse()`/`removePresse()` are never found where every other collection of the entity is written through its own adder and remover (08/09/2026)
- **An archive saying nothing of a media family no longer empties it**: `BookImportProvider::syncMedias()` read an absent family and an empty one alike, so importing an archive written before a family existed deleted every row of it - which is how the press documents were lost the first time (08/09/2026)
- New `OrphanRemovalCollectionSetterTest`: every collection mapped with `orphanRemoval` is writable by a form, on the four entities holding one, and the setter the presses fall back to merges rather than replaces (08/09/2026)

- **`Media::$name` moves from 100 to 255 characters**: a book whose slug ran past fifty characters overflowed the path Vich builds (08/09/2026) **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- A book's hero offers the press and the marketing beside the four gestures, each section the page holds writing its own button (08/09/2026)
- The summary under the hero reads flush left rather than centered (`.book-page__lead`) (08/09/2026)
- The acknowledgement of a release alert links the book's title to its page and turns the unsubscribe url into an anchor (08/09/2026)
- Both blocks move from `text` to `html`, the anchor coming from the declaration and not from the catalogue (08/09/2026)
- **A site whose `book_release_alert_confirmation` rows are already seeded keeps its old blocks**: delete them and run `php bin/console c975l:ui:email-templates:ensure` again (08/09/2026)
- **`subscribe()` now raises where it used to send**: a site with no `site-url` gets the `LogicException` the parution send already threw (08/09/2026)
- It raises before the row is written, where it used to flush first: a failed acknowledgement left an address subscribed with no way out (08/09/2026)
- `BookReleaseAlertService::bookUrl()` gathers what both sends were spelling apart (08/09/2026)
- New `BookEmailTemplateProviderTest`, and three cases on `BookReleaseAlertServiceTest` (08/09/2026)
- A collection's items keep the measure their variant asks for on a book's, a serie's or a category's page (08/09/2026)
- The exclusion is written `:not(:where(...))`, so the rule keeps the specificity a site theme overrides it at (08/09/2026)
- New `--book-hero-logo-max-width` token: a serie's logo wider than tall ran the whole width of the hero, its height alone bounding it (08/09/2026)

### The package

- **`vich/uploader-bundle` moves from `^2.9` to `^3.0`**, and `c975l/core-bundle` to `^1.25`: CoreBundle overrides Vich's storage and namer, whose 3.0 signatures 2.x has no type for (08/09/2026)
- The upgrade itself changes nothing here: none of the Vich API this bundle uses moved in 3.0 (08/09/2026)
- **New `BookFilesHealthCheckProvider` (kind `files-book`)**: the covers, videos, press and marketing files of a book, plus a serie's, a strip's and a contributor's own pictures, are checked against the disk (08/09/2026)
- Each row links to the screen its file is re-uploaded from, the four owners behind the one table each having their own (08/09/2026)
- New `MediaRepository::findWithFilename()` and `BookFilesHealthCheckProviderTest` (08/09/2026)

## v2.7.0

A catalog says where it is sold, and how its series are drawn

- New `BookPdfDocumentSource`: every `book_media` document is declared to UiBundle's thumbnail check (07/09/2026)
- New `MediaRepository::findPdfs()`, matched on the stored name (07/09/2026)
- Needs `c975l/core-bundle` ^1.24.1, which ships the contract (07/09/2026)
- `BookPdfDocumentSourceTest` covers the declared path, the fallback label and the tab each collection's pencil opens (07/09/2026)

- `composer qa` runs `mess` and `lizard`, `phpmd.xml.dist` drops `NPathComplexity` and `phpunit.xml.dist` fails on a notice (07/09/2026)
- `book_serie_strips` draws from several series, named by slug, the maximum applying to each (07/09/2026)
- Every listing kind may close its head on a link (`linkLabel`/`linkUrl`), where `displayMore` closes the grid instead (07/09/2026)
- `book_books` offers a rail a phone scrolls sideways, the grid taking over from the two-column step (07/09/2026)
- `book_stores` offers a wall of marks standing alone, beside the labelled tile a book's page prints (07/09/2026)
- A serie vignette sits beside its title in a card from the two-column step, and the full-frame tiles bleed to the edges on a phone (07/09/2026)

- New `book_stores` block kind: where the catalog is sold, one address per platform of the site's own vocabulary (07/09/2026)
- `book_series` takes the series to show, named by slug and drawn in the order they were typed (07/09/2026)
- `book_series` draws its series as cards, as full-frame tiles or as square vignettes (07/09/2026)
- The tile and vignette variants print how many books a serie has out and the language it reads in (07/09/2026)
- New `BookServiceInterface::countPublishedBySerie()` and `book_serie_book_counts()`, one query per row rather than one per serie (07/09/2026)
- New `--book-serie-*` tokens, offered by the scaffolded `themes/book.css` (07/09/2026)
- The block gallery shows the three ways `book_series` draws a serie, and its sample series carry the summary a tile prints (07/09/2026)
- `book_series` in its tile and vignette variants declines its cache entry while a book is dated ahead, the count they print reading that date (07/09/2026)
- `linkLabel` is declared `translatable` on the seven listing kinds (07/09/2026)
- The block gallery names the series variants by their translated labels rather than by their stored value (07/09/2026)
- New guided project `book-stores`, from the blocks tab to a first address (07/09/2026)

## v2.6.1

A press file is recognised by its extension, not by a regular expression

- `Book:Presse` and `Book:Marketing` read the file's extension with `ends with` rather than a regular expression whose escaped dot Twig 4 stops ignoring: the audio and video players are picked the same way, and the deprecation the templates logged on every render is gone (07/09/2026)
- `ContributorRepository::findCredited()` fills the collections `Contributor::getRoles()` reads, one query each: the joins it already carried served the filter only, so a listing printing the parts under every name asked Doctrine for the same four collections person by person, plus one for each credited book and one for the version each of those books replaces (07/09/2026)
- The home page of a catalog went from 45 queries to 18, the n+1 the dev profiler flagged included (07/09/2026)

## v2.6.0

A catalog says what a book is about, who else made it, and when it comes out

- **New `BookCategory` (table `book_category`, join table `book_category_link`)**: what a book is about, where its serie says what it belongs to - flat and many-to-many, a book carrying as many as it deserves and none being just as valid. Flat with a page of its own is what a tag is once it has an address, so the bundle ships one family and not two: a site naming them "Genres", "Thèmes" or "Rayons" overrides the `label.categor*` keys rather than storing a second graph (03/09/2026)
- **Nothing appears until a site asks for it**: the new `book-route-categories` entry ships empty, so a site upgrading to this version serves no category page at all - the names still read on a book's sheet, as plain words, which is what using them as tags amounts to. Filled in, the index and each category answer below that segment, like the series (03/09/2026)
- New back-office screen under "Catalogue", laid out like the series' one - drag to reorder, hide, trash, copy, exports, and the blocks composing the category's page. A book receives its categories from its own screen, in an autocomplete field (03/09/2026)
- New `book_categories` block kind, and the `book_books` kind now takes a category slug: a page can print "our novels" without a listing of its own (03/09/2026)
- A category, and a serie, holding only books still to come stops heading a page with an empty grid under it: the join reads the publication date too, which its page already did (`BookCategoryRepository::findWithBooks()`, `SerieRepository::findWithBooks()`) (04/09/2026)
- New optional `code` column, for the trade's own classifications - CLIL in France, Thema or BISAC abroad - asked of a publisher distributing through a wholesaler. Stored and never interpreted: a site publishing on its own leaves it empty (03/09/2026)
- The categories travel: their own export/import kind (`book_category`), the book's archive naming them by slug and creating the ones this environment doesn't hold yet (new `BookCategoryResolver`), the sitemap declaring the index and each category, the menu picker offering them as targets, and the structured data of a book naming them under `genre` (03/09/2026)
- New `label.categor*`, `label.block_categor*`, `label.gallery_showcase_book_categories*` and `flash.category_*`, in the three locales, `narration.categories` in the two the narration is written in, and `label.book_route_categories` with its description in the site config catalog (03/09/2026)
- **New `BookReleaseAlert` (table `book_release_alert`)**: an address left on the page of a book with no date, or with a date still to come, and told once when it appears. The link sits under the "à paraître" line of `Book:Hero` and leads to a page of its own - the sheet's html is handed to a shared cache per fragment, where a form needs a session and a csrf token - behind the honeypot and the hourly limiter (`book_release_alert`) every public form of the ecosystem is served under (03/09/2026)
- **One e-mail, and the row goes with it**: `c975l:book:release-alerts:send`, scheduled nightly by the bundle itself (new `BookMaintenanceTaskProvider`, so a site installing the catalog has nothing to add to its `MaintenanceSchedule`), writes to everyone whose book has come out and deletes the subscription as it does - a book is published once, so nothing is left to wait for and nothing left to keep. Which books count is `BookRepository::publishedQueryBuilder()`'s own reading, asked in the database: a book set aside, one of a serie set aside, one in the trash or one replaced by a newer version is not published (03/09/2026)
- The subscription is acknowledged at once by a first message, the only one sent before the parution and the only way out offered until then: it carries the unsubscribe link, so somebody whose address was typed by a third party leaves from there. The parution e-mail carries none, the row being gone by then (03/09/2026)
- The unsubscribe link opens a page carrying a button and takes nobody off the list on sight: the mail gateways walking every address of a message before it is read - Outlook's Safe Links, an antivirus - would otherwise unsubscribe the reader minutes after the acknowledgement reached them. New `label.release_alert_unsubscribe_*` and `text.release_alert_unsubscribe_confirm`, in the three locales (04/09/2026)
- The same run drops the lists of books announced and never published (24 months, `BookReleaseAlertService::PENDING_RETENTION_MONTHS`), and prints what is left waiting: a queue that stops going down is how a site finds out its mailer is refusing (03/09/2026)
- An address the mailer keeps refusing is counted (new `attempts` column) and let go after three nights, the queue being read by that count first: a handful of dead addresses filled every run's batch from the head of the queue and nobody behind them was ever served (04/09/2026)
- New `book_release_alert_confirmation` and `book_released` e-mail templates, declared in the three locales and seeded by `c975l:ui:email-templates:ensure`, sent under the site-wide `email-*` addresses - this bundle declares no address of its own (03/09/2026)
- New `Book::isToBePublished()`, the one reading behind the "à paraître" wording and behind what the alert is offered on, and new `Book::isShownInCatalog()`: an alert taken on a book the catalog has dropped - set aside, replaced, or held by a serie set aside - was acknowledged and then never sent, the nightly run reading the same conditions. New `text.release_alert_unavailable`, in the three locales (04/09/2026)
- New `label.release_alert_*`, `label.book_released_*` and `text.release_alert_*`, in the three locales (03/09/2026)
- **The other parts someone takes in a book are rows and no longer missing**: `BookContributor` (table `book_book_contributor`) joins a book, a person and the part they hold - narrating it, translating it - so the same person is a narrator on one title and a translator on the next without a column being added to every catalog. Author and illustrator stay columns of the book, being the two it takes from its serie when it names none (03/09/2026)
- The rows are written on the book's screen, under a "Participants" fieldset holding one line per person and per part, where the author and the illustrator are already picked - and `Book:Informations` prints them under those two, each name leading to their page. Written there and not on the person's screen, where they are only read: a voice reading twenty stories would have carried twenty lines on a screen that says who somebody is (03/09/2026)
- New `getContributorRoles()` on `BookCustomizationProviderInterface`: the parts a site credits, its own vocabulary as its files, its editions and its platforms already are. An empty array falls back to `BookContributorRole` - narrator and translator. New `book_role_label()`, which reads that vocabulary the way `book_edition_label()` reads the editions (03/09/2026) **Breaking: an app implementing the interface declares the method, returning `[]` to keep the bundle's own**
- A person's page lists what they only narrated or translated beside what they signed, and the index of people counts them as credited: someone recorded as a narrator alone had a page with nothing under it and was left out of the listing (`Contributor::getBooks()`, `ContributorRepository::findCredited()`) (03/09/2026)
- The trash asks them too: setting aside or deleting someone a book credits as its narrator is refused the way an author is (`Contributor::holdsContent()`) (03/09/2026)
- The credits travel with the book: the catalog export and import carry them, each row naming its person by name as the author is named, and a copied book is copied with them (03/09/2026)
- The structured data names the translator, which is the one part schema.org holds on a `CreativeWork` - the voice reading a book is `readBy`, which belongs to an `Audiobook` and not to the `Book` node the page publishes (03/09/2026)
- **A person says what they did**, under their name on their page and on their card in the listing: `Contributor::getRoles()` reads it from what credits them - the two columns of a book first, then the parts its rows name - rather than from a field of their own, so nobody types "author" on a row. New `.book-hero__roles`, `.book-card__roles`, `--book-roles-size`, `--book-roles-opacity` and `--book-roles-space` (03/09/2026)
- `BookCustomizationRegistry::getRoleLabel()` names a part wherever it is printed - a page, a screen - the author and the illustrator included, the two a book holds in columns of its own and no vocabulary declares. `book_role_label()` reads it (03/09/2026)
- A book set aside as a previous version keeps its credits: `BookVersionPublisher` copied the author and the illustrator onto the twin and left the rest behind (03/09/2026)
- The guided tour of a book's creation walks the new fieldset, between the author and the technical tab (03/09/2026)
- New `BookContributorType`, and new `label.book_contributor`, `label.book_contributors`, `label.book_contributors-help`, `label.role`, `label.role_narrator`, `label.role_translator`, `label.guided_step_book_creation_contributors` and `description.guided_step_book_creation_contributors`, in the three locales, plus `narration.guided_step_book_creation_contributors` in the two the narration is written in (03/09/2026)
- New `book-isbn-prefixes`: the ISBN roots the publisher was granted, one per line and hyphenated as they are printed. `|isbn` cut every number 3-2-5-2-1, which is only right under one prefix - where an ISBN is cut comes from the ranges the International ISBN Agency publishes and from nothing in the number itself, and a publisher holding "978-2-9598005" beside "978-2-488750" is cut at a different digit on each. A number matching no declared root now keeps its digits and no hyphen at all, hyphens laid wrong reading as another publisher's ISBN (03/09/2026)
- `Book:Informations` only writes an edition holding an ISBN, a format or a pagination: an edition opened for a recording not out yet printed its own name followed by a bare dash (03/09/2026)
- `Book:Extracts` hands the slider its heading translated in the book's language, and `Book:Resume` / `Serie:Resume` hand `Text:Readmore` the language the summary is written in: an English book read from a French site printed "Galerie de pages" over its own pages and "Lire la suite" under its own summary (03/09/2026)
- `Book:Hero`, `Book:Book`, `Serie:Hero`, `Strip:Hero` and `Strip:Card` hand `Rating:Rating` the language their work is written in: an English book read from a French site said "Aucun vote" under its own title, and the words its controller writes after a vote came in French too (03/09/2026)
- `Serie:Hero` joins what it credits instead of separating it with a fixed dash: a serie naming neither author nor illustrator opened its line on a stray dash before the number of books, where `Book:Hero` already guarded against it (03/09/2026)
- New `label.book_isbn_prefixes` and `description.book_isbn_prefixes`, in the three locales (03/09/2026)
- `Contributor:Hero` reads the sentences a person is introduced with, right under their name, and `Contributor:Resume` is gone with the block that printed them under the hero: the hero said "6 livres" over the very list printing those books, and a site naming its catalog "Toutes nos histoires" read "6 toutes nos histoires". The pencil over the hero opens their screen as it did, the summary being written on it. New `--book-hero-summary-space`, what separates two of its paragraphs (03/09/2026)
- A page opening straight on its hero holds it off the bar above: a person's page carries no trail, and the body of a site whose navbar is fixed only makes room for the bar's own height, so the portrait was printed against it. New `--book-hero-margin-block-start`, the gap the page already keeps between its blocks (03/09/2026)
- A person carries the platforms their books are bought at, written where a book's own are and printed the way a book prints them: a new "Buy" fieldset on their screen holds one row per platform (`ContributorLink`, table `book_contributor_link`), and `Contributor:Shops` lays them under `#shops` as tiles, the site's own shop at the head and accented. A page that said the same in hand-composed blocks - a button plus one card per store - is replaced by those rows (03/09/2026)
- The platforms travel with the person: the catalog export and import carry them, and a copied person is copied with them (03/09/2026)
- The people a catalog credits are listed centred rather than flushed left: three portraits against the left edge of a wide page read as a listing that failed to fill, where a shelf of books keeps its columns. New `.book-cards--centered` (03/09/2026)
- `Contributor:Contributor` prints the name once: the portrait was handed it as a visible label and the heading below wrote it a second time, in another font (03/09/2026)
- New `label.contributor_buy`, `label.contributor_links-help` and `label.contributor_link_url-help`, in the three locales (03/09/2026)
- `book-contributor-creation` walks that "Buy" fieldset, which it stopped at the portrait and saved past. New `label.guided_step_book_contributor_creation_links` and its description in the three locales, its narration in the two (04/09/2026)
- The pencil over a book's "Buy" and "Listen" cards opens the collection each is written in - `buyLinks` and `listenLinks` - where it still opened the editions: the platforms left the editions when each gesture took a collection of its own, and the two entries of the map stayed behind (03/09/2026)
- `Serie:Hero` says who signed the serie and no longer how many books it holds: the figure stood right over the list printing them, and it was said with `label.books`, the word a site also names its whole catalog with - one calling it "Toutes nos histoires" read "3 toutes nos histoires". A serie crediting nobody writes no line at all rather than an empty one (03/09/2026)
- The links health check walks the people as well as the books: someone's own page at a store rots exactly as a book's does, and nothing said so until a reader clicked. Each row leads to the collection the address is typed in - `buyLinks`, `listenLinks`, `watchLinks` on a book, `links` on a person - where every one of them opened the editions (03/09/2026)
- An address of the site itself, stored as the page writes it ("/shop/..."), is probed under the address the site declares in `site-url` instead of being reported as malformed - and reported as nothing to probe when the site declares none. New `label.health_check_link_internal`, in the three locales (03/09/2026)
- Every listing kind carries its own head - anchor, eyebrow, title, paragraph and colored flat, the very fields a `text_section` offers: a page had to place a text block above each listing, and the pair had to be moved, hidden and translated together. `book_series`, `book_books`, `book_contributors`, `book_to_be_published` and `book_serie_strips` share those fields through the new `AbstractBookListingBlockType` and draw them through the new `Listing:Section` component. New `.book-listing`, `.book-listing__intro` (03/09/2026)
- `book_to_be_published` prints no heading of its own any more: its words are typed on the block like every other listing's, so a page updating from an earlier version types them once. `Book:ToBePublished` itself is untouched - the pages calling the component directly keep their translated heading (03/09/2026)
- The listings draw at random: new `random` on the five kinds, shuffling the whole catalog before the maximum applies rather than shuffling what the maximum already kept. A block asking for it declines its own cache entry, so the draw is renewed at every render (03/09/2026)
- `book_to_be_published` takes a maximum, which it had no field for (03/09/2026)
- The five kinds declare `eyebrow, title, content` translatable, so a site reading in more than one language translates the heads its editor types (03/09/2026)
- `book-composition` says a listing carries its own head, which it was written before: an editor following the tour kept laying a `text_section` above the grid. Two steps, and new `label.guided_step_book_composition_listing`, `label.guided_step_book_composition_heading` with their descriptions in the three locales, their narrations in the two (04/09/2026)
- Its "add" step points at the button opening the palette rather than at the rows already there, the same correction `book-reader` took (04/09/2026)
- The suite covers every class the lot ships: the nightly command, the six listing kinds and their shared head, the three new form types, the categories' service and page, the block owners, and the edition, structured-data and catalog-block Twig functions (04/09/2026)
- The block forms are read in the `book` domain: their labels were written in French inside the FormTypes, where every other bundle's are translated (03/09/2026)
- New `label.anchor`, `label.anchor_help`, `label.block_eyebrow`, `label.block_title`, `label.block_content`, `label.block_max_books`, `label.block_max_series`, `label.block_max_contributors`, `label.block_max_strips`, `label.block_random`, `label.block_random_help`, `label.block_display_more_books`, `label.block_display_more_series`, `label.block_display_more_contributors`, `label.block_serie_slug` and the six `label.section_background*`, in the three locales (03/09/2026)
- `Book:ToBePublished`, `Book:BooksSection` and `Serie:SeriesSection` are gone, and with them `label.books_to_be_published`, `text.books_to_be_published`, `text.books_to_be_published_social`, `label.books_latest` and `label.series_ours`: each wrote a heading of its own over a grid the block kinds now draw under the one an editor types, and the one page still calling them composes that section in the back office (03/09/2026)
- The book sheet now states the site's age warning above its sections, for a book carrying an age: what `Book:Informations` only prints as a figure is said in words too, and in the book's own language on a site that translated the setting (see CoreBundle's `site-age-warning` config and `Alert:AgeWarning`) (03/09/2026) **Needs `c975l/core-bundle` ^1.22.1**
- **The four catalog indexes are describable from the back office**: `Management\UrlMetadataProvider` lists `/books`, `/series`, `/contributors` and `/strips` in *Descriptions d'urls* under the very prefixes the site serves them at, and each index now reads the title and the sentence written there over its own translated label (03/09/2026) **Needs `c975l/core-bundle` ^1.21.7**
- `Book:ToBePublished`, `Book:BooksSection`, `Book:Explanation`, `Serie:SeriesSection` and the series' index read their heading and their paragraph from the `book` domain, where the French was written into the template - a section rendered on every site posting the block, in whatever language it reads (03/09/2026)
- `Book:ToBePublished` takes an `anchor`, and only writes the link to the social networks when the page hands it one: it pointed at `#reseaux` on every site, an id no block carries - `social_links_display` holds no data of its own - so it led nowhere on a page composed in the back office (03/09/2026)
- New `label.books_to_be_published`, `label.books_latest`, `label.series_ours`, `label.series_all`, `label.series_summary`, `text.books_explanation`, `text.books_to_be_published` and `text.books_to_be_published_social`, in the three locales (03/09/2026)
- The `book-reader` step naming the cues points at `[data-ea-collection-field][data-prototype*="_data_cues_"]`: EasyAdmin's collection widget renders no id at all, so `[id$="_data_cues"]` highlighted nothing on screen and only the prototype's placeholder tells this collection from the block's medias (03/09/2026)

## v2.5.2

The reader step points at the button opening the palette

- The `book-reader` step adding a block points at the collection's add button rather than at the collection, the palette the step after it names being opened by that click (03/09/2026)

## v2.5.1

The bundle's own javascript is run rather than read

- **This bundle's own javascript is now run rather than read**: 9 scenarios over `assets/js/reader.js`, where it had none (02/09/2026)
- New `tests/Assets/JsCase`, declaring where the assets are to UiBundle's `Testing\JsCase` harness (02/09/2026)
- `c975l/core-bundle` floor raised to `^1.21`, `chrome-php/chrome` added to `require-dev` (02/09/2026)
- The loop the reader must not close is put under load: the guard sends nobody back to the page they have just left, and is released on the next frame (02/09/2026)
- Cues read in time rather than in entry order, an untimed page never turned to, an album with no recording still turned by hand, and neither listener outliving the page Turbo caches (02/09/2026)
- **`#Serie_kind` is pointed at directly**, a two-value choice being a native select (02/09/2026)
- `#Book_previousVersion` is named through its row (`.form-group:has(...)`), its options crossing UiBundle's autocomplete threshold past ten living books (02/09/2026)
- The `book-composition` step scoping the blocks tab names the active pane, an id slugged from the translated label matching nothing outside French (02/09/2026)
- **New `book-reader` guided project** (order 6033): picking the kind in the palette, attaching the pages and the recording in one upload, then timing the pages cue by cue (02/09/2026)
- **A media row with no file, no name and no address is refused by the form** rather than written and handed to a template as a cover (02/09/2026)
- New `tests/Translation/NarrationCatalogueTest`, holding every declared narration to being shipped in both locales and every shipped one to still being declared (02/09/2026)
- The `c975l-book-display-pages` skill states the media rule next to the cover fallback (02/09/2026)
- **A media saved before a file is picked no longer answers 500**: `Media::$updatedAt` is stamped at construction, an upload moving the date forward (01/09/2026)
- **The export steps point at the button unfolding the menu**, the group carrying `action-export` through `addCssClass()` and the three formats being named by the step (01/09/2026)

## v2.5.0

An author is a row of the catalog, not a name retyped on each book

- **BC break** — `Book::$author`, `$illustrator`, `$authorWebsite`, `$illustratorWebsite` and the same four on `Serie` are replaced by two relations to the new `Contributor` (table `book_contributor`), one entity for both roles, the role being carried by the relation (31/08/2026) **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- `Book::getAuthor()`/`getIllustrator()` and their `Effective` siblings return a `Contributor` where they returned a string (31/08/2026)
- `getEffectiveAuthorWebsite()`/`getEffectiveIllustratorWebsite()` stay, reading the address off the person (31/08/2026)
- `Contributor::__toString()` returns the name, so a template printing `{{ book.author }}` prints what it printed before (31/08/2026)
- New `ContributorMedia` (discriminator `contributor`), its portrait and its backdrop written under `medias/book/contributors/` (31/08/2026)
- New public pages `contributor_index` and `contributor_display`, behind the `book-route-contributors`/`book-route-contributor` entries — a site leaving them empty serves neither (31/08/2026)
- New `ContributorCrudController`, with the trash, the copy, the exports, the drag-and-drop ordering and the "Masqué" switch the three other screens carry (31/08/2026)
- A person is refused the trash while a book or a serie still credits them (31/08/2026)
- New `book_contributors` block kind, its silhouette added to `sass/block-thumbs.scss` (31/08/2026)
- `BookSitemapProvider` declares the index and each credited person (31/08/2026)
- `LinkableRouteProvider` offers the index and each person as menu targets (31/08/2026)
- New `ContributorExportProvider`/`ContributorImportProvider` (kind `book_contributor`) and `ContributorResolver` (31/08/2026)
- The book and serie archives keep the `author`/`authorWebsite`/`illustrator`/`illustratorWebsite` keys they always wrote, each name resolved back into its row (31/08/2026)
- `Book:Informations` links each name to their own page rather than to their site off ours, which their page carries instead (31/08/2026)
- `BookSnippetBuilder::person()` takes the entity, the `url` of the `Person` node now following whoever is credited rather than the row crediting them (31/08/2026)
- `BookDemoFixtureProvider` seeds the two people it credits before anything naming them (31/08/2026)
- The `book` and `site_config` catalogs gain their keys in the three locales (31/08/2026)
- New `contributor_path()`, `contributor_url()`, `contributor_edit_urls()` and `contributor_edit_url()` Twig functions (31/08/2026)
- `BookBlockEditUrlProvider` and `BookBlockOwnerResolver` take the person as a fourth block owner (31/08/2026)
- New `book-contributor-creation` guided project, opening the parcours the catalog is built in (31/08/2026)
- New `book-media-move`, `book-sorting`, `book-duplication` and `book-export` guided projects (31/08/2026)
- The `book-sorting` project names the two indexes the drag-and-drop order is laid on (31/08/2026)
- The README follows: the routes, the blocks, the trash, the switch, the sitemap, the graph and the archives (31/08/2026)
- The three shipped skills follow: the pages, the prefixes, the components and the eight export/import providers (31/08/2026)
- New `ContributorExportProviderTest` (31/08/2026)
- `MediaUploadMappingTest`, `MenuProviderTest` and `BookDemoFixtureProviderTest` take in the seventh media subclass, the fourth screen and the two people (31/08/2026)
- The showcase has no `book_contributors` tile until it is recaptured, the README's strip showing one per kind photographed there (31/08/2026)
- A renamed person or serie leaves a 301 behind again, `updateEntity()` chaining to the trait rather than taking its place (31/08/2026)
- A person's page leaves out the series trashed or set aside, their covers joined along the way (31/08/2026)
- The index of people leaves out someone whose only credits are books a newer version replaced (31/08/2026)
- The author and illustrator autocompletion of a book no longer offers someone set aside (31/08/2026)
- The "see them all" tile of the books and series listings reads its two labels from `book.*.xlf` rather than from the French written into the templates (31/08/2026)
- Its title is the new `label.books_more`/`label.series_more`, its button the existing short `label.books`/`label.series` (31/08/2026)
- **The button therefore reads "Livres"/"Séries" where it read "Tous nos livres"/"Toutes nos séries"** - a site keeping the sentence overrides those keys in its own `book.*.xlf` (31/08/2026)
- `Contributor::$slug` carries a unique index, the migration checking for two names slugified alike before it is laid (31/08/2026) **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- An import falls back on a name only where the row found is a shell, a namesake keeping their own page (31/08/2026)
- `ContributorRepository::findOneByName()` leaves out someone in the trash, whom an import would otherwise credit on a book (31/08/2026)
- The "see them all" tile of the books, series and people listings answers its checkbox again, the value being brought down to a boolean (31/08/2026)
- A book crediting nobody no longer opens its hero line on a stray dash (31/08/2026)
- New `DisplayMoreCoercionTest` (31/08/2026)
- New `ContributorImportProviderTest`, taking in the namesake left alone (31/08/2026)
- New `ContributorTest`, `ContributorResolverTest` and `ContributorRepositoryTest` (31/08/2026)
- `BookPublicUrlGeneratorTestTrait` declares the two contributor routes and their prefixes, which left the tests reading them as a family served elsewhere (31/08/2026)
- `BookSitemapProviderTest`, `BookUrlExtensionTest`, `BookEditUrlExtensionTest` and `BookTrashManagerTest` take in the person (31/08/2026)
- The fixtures no longer carry the maintainer's own books: `La Compagnie des Ombres`, `Contes du Soir` and neutral character names stand where real titles, slugs and a real domain did - a public bundle names nobody's work but the reader's (01/09/2026)

## v2.4.3

The offers node is explained without naming another bundle

- `BookSnippetBuilder`'s note on the absent offers node drops its cross-repository reference (31/08/2026)

## v2.4.2

The README shows the block kinds as a strip of tiles

- New `.github/images/BookBlocks.png`, one tile per showcased block kind (31/08/2026)
- The README prints it under the blocks section, saying what the tiles do not show (31/08/2026)

## v2.4.1

A block kind is recognised by its silhouette in the picker

- New `sass/block-thumbs.scss`, one silhouette per block kind of this bundle, built into `public/css/block-thumbs.min.css` (31/08/2026)
- `StylesheetProvider` implements `BundleStylesheetManagementProviderInterface`, contributing that sheet to the back-office alone (31/08/2026)
- A site printing the silhouettes on a public page contributes the same file through its own provider (31/08/2026)
- The showcase cards carry a cover, read off the site's `book/<slug>` and `serie/<slug>` keys like the demo fixtures (31/08/2026)
- Failing a declared key, the generic pool is dealt by rank, so a rail never repeats a photograph (31/08/2026)
- New guided project `book-hidden`, which takes a book off the site without deleting it (31/08/2026)
- The trash parcours is renamed after the trash, the wording it shared with the switch that only sets a row aside (31/08/2026)
- The Vich upload is declared once on `Media::$file`, the six subclasses keeping only their `#[Vich\Uploadable]` (31/08/2026)
- New `phpmd.xml.dist`, kept to what the code chooses rather than what the framework imposes (31/08/2026)
- PHPStan ignores PHPMD's `@SuppressWarnings` marker, which it reads as a typed tag (31/08/2026)
- `.codacy.yaml` excludes the repository root's own `public/` and `tests/`, which the `**/` forms never covered (31/08/2026)
- `StripImportCommand` splits its import loop, its strip building, its source url and its media recognition (31/08/2026)
- The three import providers split their filling into what a row is, who made it and where it stands (31/08/2026)
- `StripImportCommand::execute()` reads its options through an `importContext()` that reports what it refuses (31/08/2026)
- New `BookCatalogExporter`, the connection and the two exporters the three catalog screens no longer each carry (31/08/2026)
- `BookCrudController::configureFields()` splits into one method per tab (31/08/2026)
- New `MediaUploadMappingTest`: the six subclasses upload through the field declared on `Media` (31/08/2026)
- `StylesheetProviderTest` checks every pickable kind has its silhouette, the kinds read off `services.yaml` (31/08/2026)
- `GalleryShowcaseProviderTest` covers the cards' covers, the declared key winning over the pool (31/08/2026)
- `BookBlockEditUrlProviderTest` checks the three families still name a CRUD controller (31/08/2026)
- The README documents the silhouettes sheet and the showcase covers (31/08/2026)
- The `c975l-book-display-pages` and `c975l-book-lifecycle` skills follow (31/08/2026)

## v2.4.0

A book, a serie or a planche is set aside without being deleted

- New `Entity\Trait\HideableTrait`: `Serie`, `Book` and `Strip` carry a `hidden` column, the switch that takes a row off the site without deleting it (30/08/2026)
- A row set aside leaves every public read at once - listings, search, numbered urls and short links, the previous/next bar of a planche, the character chips, the linkable routes and the sitemap at its next run (30/08/2026)
- A serie whose every book or planche is set aside stops heading a section with nothing under it: the join filters too (30/08/2026)
- The public page of a row set aside answers 404, not the 410 of the trash: nothing was taken away (30/08/2026)
- The `Masqué` switch is offered on the three index screens as well as on their forms (30/08/2026)
- Masking a serie is refused while it still holds a book or a planche that is shown, the same guard the trash carries (30/08/2026)
- Masking a serie from its index switch answers an error, which is what puts the switch back (30/08/2026)
- A book or a planche of a serie set aside leaves the public reads with it (30/08/2026)
- Its trail names the serie without linking to a page answering 404 (30/08/2026)
- The block announcing the books to come filters `hidden` like every other public read (30/08/2026)
- New `Serie::holdsVisibleContent()`, which counts neither what is already set aside nor what is in the trash (30/08/2026)
- `hidden` travels through the three export/import providers; an archive written before the column existed reads as shown (30/08/2026)
- `label.hidden` and `label.hidden-help` are added to the three locales (30/08/2026)
- The README documents setting a row aside, and the `c975l-book-lifecycle` skill tells it apart from the trash (30/08/2026)
- `BookRepositoryTest`, `SerieRepositoryTest` and `StripRepositoryTest` cover the filtering, the joins included (30/08/2026)
- A serie takes the pictures the site declares for it, keyed `serie/<slug>` (30/08/2026)
- The three are read in order as its cover, the emblem printed above its title and the picture its page opens on (30/08/2026)
- **Fixed** - the serie's logo was drawn distorted, the hero's flex column stretching the `<img>` to its full width: `align-self: start` and `object-fit: contain` (30/08/2026)
- The logo takes a `--book-hero-logo-height`, 96px by default - a `height`, which the tag's `height` attribute obeys where a `max-height` did not (30/08/2026)
- The breadcrumb takes a `--book-breadcrumb-margin-block-start`, 1.5rem by default (30/08/2026)
- The scaffolded `book.css` offers both, which only the compiled stylesheet named (30/08/2026)
- The Books, Series and Strips screens carry their own labels, EasyAdmin falling back on the class name without them (30/08/2026)
- New `BookSampleCatalog`, the made-up catalog held once: two series of two books, three out and one still to come (28/08/2026)
- New `BookDemoFixtureProvider` (`c975L\UiBundle\Contract\DemoFixtureProviderInterface`): the series first, then the books that name them (28/08/2026)
- A book takes the covers the site declares for it, keyed `book/<slug>` (see CoreBundle's `keyed_images`) (28/08/2026)
- Failing that, one of the generic pool, read off the slug so a book keeps the same picture whatever is loaded beside it (28/08/2026)
- A catalog with no picture to show is still a catalog: the card falls back on the bundle's own `no-cover.webp` (28/08/2026)
- The book still to come carries no date at all, a written-down future one turning into a released book the year it came round (28/08/2026)
- `GalleryShowcaseProvider` reads the same catalog rather than its own "Livre exemple 1": one dataset, two readings (28/08/2026)
- The `label.book_sample_*` keys are added to the three locales, so a demo seeded in Spanish reads as a Spanish catalog (28/08/2026)
- Requires `c975l/core-bundle` `^1.19` for `DemoFixtureProviderInterface` and `PlaceholderMediaRegistry::getImagesFor()` (28/08/2026)
- Added `tests/Service/BookDemoFixtureProviderTest.php` (28/08/2026)
- The README documents seeding a demo catalog and the `book/<slug>` / `serie/<slug>` keys it reads (30/08/2026)
- The `c975l-book-lifecycle` skill covers the demo seed, the two consumers of `BookSampleCatalog` included (30/08/2026)

## v2.3.1

Logo modified

## v2.3.0

A reply is shared as the very card the page shows

- A planche read for its words (`book-strip-card` on `text`) shows its card alone, its medias no longer printed under the words they repeat (`strip/display.html.twig`) (25/08/2026)
- Those medias stay the page's `og:image` and its structured data's `image` (25/08/2026)
- Such a card takes back the square shape it has in a listing, `--book-strip-card-full-size` (25/08/2026)
- Added the `strip_card` route and `strip/card.html.twig`, the card alone in a square frame for a headless browser to photograph - `noindex`, gated as `strip_display` is (25/08/2026)
- Added `.strip-capture` and `--book-strip-capture-padding`, the frame's own ground and edge (25/08/2026)
- Added `strip:card`, which hands each capture to the media its planche already carries, Vich naming the new file and deleting the one it replaces (25/08/2026)
- Added `StripCardCommandTest` and `StripDisplayCompositionTest` (25/08/2026)
- `c975l/core-bundle` is required from `^1.17.4` and no longer from `^1.18`, a version that was never released: composer fell back to v2.1.2, whose `BookService` still autowires KnpPaginator, on a site that had already dropped that bundle (25/08/2026)

## v2.2.2

A book, a serie and a strip serve structured data a parser reads

- The `book`, `serie` and `strip` display templates print their JSON-LD with `raw`, a `{% set %}` dropping the function's `is_safe` marking (25/08/2026)
- Added `StructuredDataMarkupTest`, reading that every JSON-LD block of the templates is printed unescaped (25/08/2026)

## v2.2.1

A planche listing passes its boolean props in their expression form

- `serie/display.html.twig` calls `Strip:Cards` with `:infinite="true"` and `:rating="true"`, the string form reaching Twig as a true string (25/08/2026)

## v2.2.0

The catalog, the series and the planches grow as they are read

- The three index pages grow on scroll instead of turning pages, UiBundle's `infiniteScroll` controller fetching the page their own "next" link points to (25/08/2026)
- `Book:Books` and `Serie:Series` take an `infinite` prop marking their list for that controller (25/08/2026)
- A listing's counter reads what is on screen, the controller writing that figure back after each append (25/08/2026)
- **BC break** — `BookService`, `SerieService` and `StripService` return UiBundle's `Pagination` instead of Knp's `PaginationInterface` (25/08/2026)
- **BC break** — `knplabs/knp-paginator-bundle` leaves the bundle's dependencies (25/08/2026)
- Requires `c975l/core-bundle` ^1.18, which is where `Paginator` lives (25/08/2026)

## v2.1.2

The bundle's tooling is CoreBundle's

- Added `eslint.config.mjs`, `.stylelintrc.json` and `.markdownlint.json`, the lint configurations CoreBundle carries (25/08/2026)
- Aligned `.codacy.yaml` on CoreBundle's, `**/tests/**` and `**/*.tpl.php` now excluded (25/08/2026)
- `UPGRADE.md` opens its version section on `##` (25/08/2026)
- `skills/c975l-book-lifecycle/SKILL.md` labels its diagram fence `text` (25/08/2026)
- `.gitattributes` is CoreBundle's, the lint and tool configurations, `/bin`, `/tests` and `/.github` leaving the dist archive (25/08/2026)
- Rector caches in `.rector.cache`, inside the repository (25/08/2026)
- `composer rector` drops `--clear-cache` (25/08/2026)
- `bin/ci.sh` is CoreBundle's, leaving that cache out of the copy (25/08/2026)
- `rector.php` lists `scaffold/` among its paths (25/08/2026)

## v2.1.1

A planche of the block showcase shows its drawing

- `GalleryShowcaseProvider` attaches a placeholder image to each sample planche, the three cards being empty until now (25/08/2026)
- The photos come from `PlaceholderMediaRegistry`, an app declaring none getting the bare cards it got before (25/08/2026)

## v2.1.0

A book no longer holds a trailer or a filmed episode

- The video address field no longer carries a `placeholder` (`BookOwnedMediaType`) (24/08/2026)
- The books search reads its label, its placeholder and its empty answer off the `book` catalog (`BookSearch`) (24/08/2026)
- **BC break** — The `trailer` and `podcast` kinds leave `BookMediaKind`, their collections leave the back office, and the cards no longer print them (24/08/2026)
- **BC break** — Removed `BookSectionsExtension::CARD_KINDS`, the `book_card_kinds()` Twig function, and `Book::getTrailers()` and `getPodcasts()` with their accessors (24/08/2026)
- **BC break** — `label.media_trailer`, `label.media_podcast`, `label.trailer_media-help` and `label.podcast_media-help` leave the `book` domain (24/08/2026)
- A book's reviews are held in the very cache its blocks are held in (`ui_reviews_section()`) (24/08/2026)
- Added `UPGRADE.md`, naming the breaking changes and the steps a consuming app takes (24/08/2026)
- A book's card and a planche's are drawn as `<article>`, a book's section as the `<section>` it is (24/08/2026)
- A book's card takes the `compact` variant of the collection block drawing it (`Book:Card`, `BookItem`) (24/08/2026)
- A book's summary is printed as the html the editor wrote (`Book:Card`) (24/08/2026)
- A component's boolean prop documented in its string form fails the suite (`BooleanPropDocblockTest`) (24/08/2026)
- A platform player no longer collapses to a 300x150 thumbnail when it replaces its consent screen (24/08/2026)
- A platform player is no longer bound by the media height ceiling, taking that width at 16/9 (24/08/2026)

## v2.0.0

A book owns its files and publishes its own versions

- Publishing a new version of a book already replaced once chains the previous version behind the twin instead of sending it back to the catalog (23/08/2026)
- Duplicating a book no longer copies its versions, the copy leaving the source out of the catalog (`BookDuplicator`) (23/08/2026)
- `StripRepository::findOneByNumber()` skips the trash and the unpublished, `BookRepository::findOneByNumber()` the trash (23/08/2026)
- A book's version fields offer neither the trash nor the book being edited (`BookCrudController`) (23/08/2026)
- `BookCustomizationProviderInterface::getSections()` no longer announces the `edition` and `serie` keys, which the bundle does not print (23/08/2026)
- A book's three file collections share one form (`BookOwnedMediaType`), each declaring only its entity, the word naming its file and whether an address may stand in for an upload (23/08/2026)
- The guided step showing where to add a block points at the collection again (`[data-ui-sort-group="block"]`), the marker it highlighted having left UiBundle (23/08/2026)
- `BookSectionsExtension` no longer receives `BookEditionExtension`, which it did not read (23/08/2026)
- A book's page shows the reviews readers left on it, and the link to leave one (23/08/2026)
- Added `BookFavoriteItemProvider`, which is what names a book on the review page and on a wishlist (23/08/2026)
- Added `BookRepository::findPublishedByIds()` (23/08/2026)
- `BookTrashManager` drops a book's reviews along with its ratings when it is removed for good (23/08/2026)
- The six public pages no longer set an hour of browser cache of their own (`max-age=3600, private`, Symfony marking it private for want of a `public` or an `s-maxage`): what a page holds is cached per fragment and emptied when it changes, where the header froze it in the visitor's own browser whatever happened server-side (23/08/2026)
- Requires `c975l/core-bundle` ^1.16, which is where the reviews live (23/08/2026)
- **BC break** — `BookMedia` and `BookLink` no longer name an edition, the `edition_id` columns being dropped — a consuming app has to migrate its own schema (23/08/2026)
- **BC break** — Removed `BookEdition::$published`, `$medias` and `$links` with their accessors and `isReleased()` (23/08/2026)
- Added the "Publish a new version" action and `Service\BookVersionPublisher` (23/08/2026)
- Added `Controller\Management\BookMediaMoveController`, moving a file from one collection of a book to another (23/08/2026)
- Added `Listener\BookVideoNoCookieListener`, rewriting a pasted video address to its platform's canonical form on save (23/08/2026)
- Added `Service\BookCollectionSourceProvider` and `Book:Card`, the book a UiBundle collection prints (23/08/2026)
- Added `skills/c975l-book-display-pages`, `skills/c975l-book-customization` and `skills/c975l-book-lifecycle`, shipped in the package and guarded by `tests/SkillsTest.php` (23/08/2026)
- A book and a strip answer to their **number** wherever their slug is expected, `/livre/3` and `/livre/003-le-tracteur` both leading 301 to `/livre/le-tracteur`, the slug being tried first (22/08/2026)
- Added the **short link**, one letter and the number (`/b3`, `/s3`), the letter being the site's own (`book-route-book-shortcut`, `book-route-strip-shortcut`) and no such address served once it is emptied (22/08/2026)
- A number always leads to the row the catalog still lists, `BookRepository::findOneByNumber()` setting aside the replaced versions and fixing the order (22/08/2026)
- `BookServiceInterface` and `StripServiceInterface` take `findOneBySlug()` and `findOneByNumber()`, the book and strip pages resolving their slug themselves rather than through the router's converter (22/08/2026)
- **BC break** — A serie is read under the index listing it, `/series/{slug}` for the ones telling books and `/strips/{slug}` for the ones telling strips: `book-route-serie` is gone, `strip_serie_display` joins `serie_display` (`BookPublicUrlResolver::serieRoute()`, `serie_path()`, `serie_url()`), and a serie asked under the other segment answers 301 (22/08/2026)
- The strips index (`book-route-strips`) lists the strip **series** rather than the strips themselves, the two indexes sharing the series on `Serie::kind` (`SerieKind`, `Serie::isStripSerie()` for an undeclared one) (22/08/2026)
- **BC break** — The `strip_character` route is gone, along with `StripServiceInterface::findAllPaginated()` and `findAllByCharacterPaginated()`; `label.strips_list` gives way to `label.strips_series` and `label.strips_series_list` (22/08/2026)
- The breadcrumb climbs to the index of the read serie's own family, and a strip's exit buttons (`Strip:Random`, the strip to come) lead to its serie first (22/08/2026)
- A book replaced by a newer version leaves its serie's page and the count it shows (`SerieRepository`, joins on `b.newerVersion IS NULL`), the search answering the replaced versions again (22/08/2026)
- A text card starts from a floor height (`--book-strip-card-min-height`) rather than an aspect ratio, growing with what it carries (21/08/2026)
- A translated book's page declares its language group (`book_alternates()`, `<link rel="alternate" hreflang>`), in absolute urls built on `site-url` like the canonical one (21/08/2026)
- Every page of the bundle holds to the measure the site declares for its sections (`.book-page`, `--section-wrap-max-width`) (21/08/2026)
- A strip card is three per row in the box holding it (`.cards .strip-card`, `calc((100% - 2 * var(--cards-gap)) / 3)`), falling to two then one under `--book-strip-card-min-width` (21/08/2026)
- On a strip page the card is set to the drawing's measure (`--book-strip-media-max-width`) (21/08/2026)
- A serie filters its strips on who speaks through a query rather than a page apart (`/strips/x?character=maman`), `Strip:Characters` reading the names without a link where neither list is served (21/08/2026)
- A card's dialogue is read whole, the square being a floor and no longer a frame, and the fade goes with `--book-strip-card-text-fade` (21/08/2026)
- The three paths leading to the list of every strip are conditioned on the site serving it (`Strip:Random`, the strip to come, the breadcrumb) (21/08/2026)
- A card's dialogue takes the height the square leaves it and fades where it overflows (`--book-strip-card-text-fade`, written in `currentColor`) rather than being cut at a fixed line count (21/08/2026)
- `--book-strip-card-text-space` goes from 1.5em to 0.75em (21/08/2026)
- The list filtered on a character carries the breadcrumb, which leads back to the whole list (21/08/2026)
- Under a serie's search field, the badges of who speaks in it (`StripRepository::findCharactersBySerie()`), `Strip:Characters` taking a heading level (21/08/2026)
- The "who speaks" field is split by `Strip::splitCharacters()`, static, so a list names a whole serie's characters without loading its strips (21/08/2026)
- A serie's strips are read from the most recent to the oldest, as the list of every strip is (21/08/2026)
- A serie's page no longer wraps what it lists in a card: a title, the field searching it, then the cards themselves (21/08/2026)
- The two live searches hold to a serie when the page is one (`serieId`, `search($query, ?int $serieId)` on strips as on books, covered by `StripRepositoryTest`) (21/08/2026)
- `Book:Search` takes a `serie` and a translation key (`label.book_search`), its title and label having been written in French in the template (21/08/2026)
- A serie's hero opens on its background image like a book's (`Serie::getBackgrounds()`, one "Background image" field), printed as an `<img>` and its veil rather than a `background-image` a nonced `style-src` refuses (21/08/2026)
- A serie's page lists every one of its strips, the list growing on scroll (`StripService::findAllBySeriePaginated()`, 24 a page) (21/08/2026)
- A serie's summary reads as a book's, under the hero, large and without the word "Résumé" (21/08/2026)
- No more anchor summary on a serie's page, the hero's buttons opening the two rubrics it may hold (21/08/2026)
- The breadcrumb is one component for both pages (`c975LBook:Breadcrumb`), stopping on a serie and linking it on a strip (21/08/2026)
- Every book card carries its pencil (`book_edit_url()`, `editable` prop of `Book:Book` and `Book:Books`) (21/08/2026)
- `Strip:Cards` takes an `id`, a page already naming the block carrying the list handing it an empty one (21/08/2026)
- A serie removed for good takes its ratings with it, as a book and a strip do (21/08/2026)
- Removed `phpstan-baseline.neon`, its 3 entries all naming the `$blocks` false positive, now a motivated exception in `phpstan.dist.neon` (21/08/2026)
- Removed the always-true `instanceof BookMedia` of `detachFromEditions()`, `Book::getMedias()` returning `BookMedia` alone (21/08/2026)
- A strip's rating reads centered in its hero, the flex row being untouched by text centering, and stays left-aligned beside a cover (21/08/2026)
- A strip's navigation is read on the strip itself: `Strip:Breadcrumb` opens it and its neighbours are two arrows laid on `.strip-viewer` (`Strip:Previous`, `Strip:Next`), fading at rest where a pointer can call them back (21/08/2026)
- Removed `Strip:Navigation` and the `--book-bar-*` tokens, the bar stuck to the bottom of the screen being replaced by the above (21/08/2026) [BC-Break]
- Every card of the strips list carries its pencil (`strip_edit_url()`, `editable`), a card rendered in a block carrying none, its HTML being cached and shared (21/08/2026)
- The rating sits at the foot of the card whatever the length of the dialogue above it (21/08/2026)
- A strip search says it is searching, `<twig:c975LUi:Search:Busy/>` replacing the empty line held under the field (21/08/2026)
- The button leading to a strip's source has its own key, `label.source_url_link`, `label.source_url` staying with the CRUD alone (21/08/2026)
- A list filtered on a character carries the way back, the selected badge leading to the current page (21/08/2026)
- A card's dialogue is spaced whatever writes it (`.strip-card__text > * + *`), the rule naming `p` where the Trix editor separates its lines with a `<div>` (21/08/2026)
- A strip is rated with the icon the site picks for it (new `book-strip-rating-icon` setting), falling back to the site's own `ui-rating-icon` when empty (21/08/2026)
- A strip's title reads centered, the two-column layout opening only on a hero carrying a cover (`.book-hero:has(.book-hero__cover, .book-hero__cover-flip)`) (21/08/2026)
- A strip's and a serie's page read on the whole width, the two columns opening only on a page carrying an anchor summary (`.book-page:has(> .book-page__toc)`) (21/08/2026)
- On its own page a strip's card is exactly the one of the list, save that it summarizes nothing: the dialogue is read whole and the card grows under the square (21/08/2026)
- The navigation bar names the strip it leads to, cut at `--book-bar-label-max-width`, and the serie loops, a serie of one strip keeping its two empty places (21/08/2026)
- A strip's page shows the very card of the list, whole and leading nowhere (`strip-card--full`), its order following the `book-strip-card` setting; `Strip:Summary` is no longer called (21/08/2026)
- Readers' ratings sit on a strip and on a serie too, under the line saying what the page tells, on the same `book-rating` setting, and a row removed for good takes its votes with it (`BookTrashManager`) (21/08/2026)
- A strip card is clicked whole, the title's anchor being stretched over its surface rather than a second link added, and lifts by `--book-strip-card-lift` on hover as on focus (21/08/2026)
- A card showing words rather than a drawing takes a square shape (`--book-strip-card-ratio`), opened by the mark the site names (`book-strip-card-icon`) and holding its summary at the center (`--book-strip-card-text-size`, `--book-strip-card-text-gap`, `--book-strip-card-text-lines`) (21/08/2026)
- The date reads at the end of the title bar, on its line, handed to UiBundle's card as its `titleAside` rather than laid over it (21/08/2026)
- On a card the mark opens the strip at the top and the dialogue starts under it at a fixed measure (`--book-strip-card-text-space`), a step larger and left-aligned, whoever speaks reading in the title font (21/08/2026)
- Two strips published the same day are listed from the most recent, the three descending lists breaking the tie on the id (21/08/2026)
- A card's mark is rendered as an image rather than an icon, a theme repainting an icon (`--icon-filter`) and `img.icon` capping it at 24px (21/08/2026)
- A strip's card is UiBundle's card (`c975LUi:Card:Card`) rather than an `<article>` of its own, and what it carries is the site's choice (new `book-strip-card` setting: `image`, `text` or `both`) (21/08/2026)
- The strips list grows on scroll instead of turning pages (UiBundle's `infiniteScroll` controller), "Voir plus" staying the plain link to the next page without JavaScript (21/08/2026)
- A strip search reads its summary too (`StripRepository::search()`, covered by `StripRepositoryTest`) (21/08/2026)
- The search's three hard-coded texts move to keys of the `book` domain (`label.strip_search`, `label.search_placeholder`, `label.no_result`, `label.load_more`) (21/08/2026)
- A strip stops growing with the screen (`--book-strip-media-max-width`, 88vw then 640px, `--book-strip-card-image-width` on the card) (21/08/2026)
- On a book's page the serie is named and no longer painted nor clickable, its logo and its link leaving the hero, the serie's own page keeping them (`Serie:Hero`) (20/08/2026)
- The hero's two buttons read on the section's key and write its real anchor, their label being the one the site gave the section (20/08/2026)
- The Google Play affiliate identifier is configured once in the sensitive `book-gplay-affiliate` setting and added to the `play.google.com` addresses on display (`book_link_url()`) (21/08/2026)
- A book's hero prints under its title the fragment the site declares for the `hero` key (`book_section_template()`), the slot it opened being out of reach (20/08/2026)
- A site declares a rubric the bundle has not: a key of none of its own carrying the `template` printing it opens a section in its own right, at the rank it is declared and edited by the pencil of the field it names (`getSections()`, new `form` and `field` keys) (20/08/2026)
- The checked rows of an index export to a re-importable zip through the "Export the selection" batch action (20/08/2026)
- The whole catalog leaves through the "Export the sync (all)" tile and comes back through the import button (`SerieExportProvider`, `BookExportProvider`, `StripExportProvider` and their `*ImportProvider`) (20/08/2026)
- Duplicating a serie, a book or a strip checks a CSRF token, as restoring and removing for good do (20/08/2026)
- The links health check skips the trashed books, `BookRepository::findAll()` setting the deleted rows aside (20/08/2026)
- A hosted video no longer writes a name on its media row, the column being unique and the same video being laid on two books (20/08/2026)
- A book's video is asked in 720×405 rather than as a 320 thumbnail, which also bounds the consent cache preceding it (20/08/2026)
- The "Listen" card holds everything the book is listened by: the recording, the files taken away, then the audio stores and the podcast apps (`Book:Player` removed) (20/08/2026)
- A version carrying its recording alone no longer opens a section, which stayed titled and empty (20/08/2026)
- An `.ogg` file has a type at last, the recording falling back to `application/octet-stream` until now (`Entity\Media`) (20/08/2026)
- The "Informations" rubric reads in a shadowed frame like the summary, the new `framed` form of `book/_section.html.twig` (20/08/2026)
- A rubric's name reads a step larger, framed or not, on the new `--book-section-title-size` (20/08/2026)
- The confetti open on a book's page behind the new `book-confetti` setting, unchecked by default and never fired for a visitor asking for fewer animations (20/08/2026)
- The "Videos" part of a book's form moves under the versions (20/08/2026)
- A card holding two link groups prints its buttons in the book's order rather than group after group (`book_links_of()`) (20/08/2026)
- The hero of a book page carries the ratings its readers give it, under the author and the date, behind the new `book-rating` setting — on by default, the site that would rather its pages did not ask for a vote turning it off (`<twig:c975LUi:Rating:Rating ownerType="book">`, see UiBundle) (20/08/2026)
- `BookTrashManager::deletePermanently()` removes the ratings of the row it deletes, which hang off "book" + id and are cascaded by nothing — never on the way to the trash, a restored book having to find its notes where it left them (20/08/2026)
- Ausha joins the listening platforms (`podcast_ausha`), filed in the "Listen" card like the others (20/08/2026)
- Deleting a serie, a book or a strip moves it to the trash, where it is restored or removed for good — its page answering 410 while it sits there (`Service\BookTrashManager`, `Contract\TrashableInterface`) (20/08/2026)
- A row removed for good leaves a `gone` Redirect on its url, and a renamed one a 301 from its old path — a serie is refused the trash while it still holds a book or a strip (20/08/2026)
- A book carries its own extracts and its own flipbook, each on its own field of the "Media" tab after the hero's backdrop (`Book::getExtracts()`, `getFlipbooks()`, `BookFlipbookType` for the mp4) — `Book:Extracts` reads that collection rather than "every file no edition claims", and the flipbook is printed under the hero outside any card (20/08/2026)
- The vertical step of a book page is the site's own (`--section-space`), and the summary is set larger and closer to the hero (20/08/2026)
- Every platform of a links card is a tile of the same size on a translucent white plate with rounded corners, label included (`--book-link-tile-*`) (20/08/2026)
- A site says which rows its catalog page lists and under what name (`BookCatalogProviderInterface`, `BookCatalogRegistry`, tag `book.catalog_provider`) — "the books whose own date has passed" is not what a catalog published in editions means by out, and the page's title was written in French in the template (`book_catalog_title()`) (20/08/2026)
- A book, a serie or a strip is duplicated from its index or from its own screen, with its files, its versions, its platforms and its blocks — a serie's books and strips stay with the original (`Service\BookDuplicator`) (20/08/2026)
- The extracts come first, and no longer hold the three images a book carries as a whole — its cover, its fourth of cover and the backdrop its page opens on, each uploaded on a field of its own and shown by the hero, never as a page of the book (20/08/2026)
- A slider in a media section keeps its images' own proportions (`object-fit: contain`), the height it gives itself having cropped a page drawn in portrait to a box that is not (20/08/2026)
- The summary is centered under the hero and set a step above the body copy, on the page's whole width rather than in the column of the sections (`--book-lead-size`, `--book-lead-pull`) (20/08/2026)
- The summary is no longer a section: `Book:Resume` prints it under the hero and outside the grid, with no title and no anchor — a summary is not a destination anyone jumps to, and the word "Résumé" was said twice, on the page and in its summary of anchors (20/08/2026)
- A book's two covers and the backdrop of its page are uploaded on three fields of their own (`Book::getCovers()/getBackCovers()/getBackgrounds()`, `Form\BookCoverType`, "Média" tab): the field a file is dropped on is what says which of the three it is, so a site never has to name any of them in its own vocabulary — and a site already storing a still of its own under one of its editions is left alone, a version's file carrying the edition it was published in where a cover carries none (20/08/2026)
- Added `book_media(book, kind)`, and `book_cover()` now reads the cover uploaded on that field before falling back to the first image of the catalog — which was the first image *stored*, so uploading a recording's thumbnail changed what stood for the book (20/08/2026)
- `Book:Hero` takes `coverBack` and turns the cover over on a click, front and back, reusing UiBundle's flip card — its classes and its `flipCard` controller, not its component, which reads `Media` entities where a hero is handed paths (20/08/2026)
- `book/display.html.twig` hands the hero the book's own backdrop, which had no way of reaching it since the page became the bundle's (20/08/2026)
- What a section carries decides its form, the card no longer being the wrapper of everything: text reads at the measure of a paragraph, a media is capped in height rather than taking its natural size, and a row of platforms holds one line (`book-section--text/--media/--links`, `--book-media-max-height`, `--book-text-measure`) — a trailer filmed on a phone printed at 1080x1920, two full screens for one file (20/08/2026)
- From 1200px the short sections pair up in a second column (`.book-page__grid`), the media ones keeping the whole width — the grid holds the sections alone, the sticky player staying a child of the flowing column (20/08/2026)
- The videos a book holds and the platforms it is watched on share one card, the "video" link group having had a name in the vocabulary and been printed by nothing (20/08/2026)
- `Book:Hero` reads `effectiveAuthor`/`effectiveIllustrator`, and names the illustrator only when they are not the author — the same name was printed twice (20/08/2026)
- The book, serie and strip summaries are edited with `TrixEditorType`, Donovan's rephrase button coming with it (20/08/2026)
- A book raising its money says so: `crowdfunding` is a section of its own (`Book:Crowdfunding`), the end date carried with it and the button gone once the campaign is over — the two columns were never rendered anywhere (20/08/2026)
- `Book:Video` reads the media it is given: `asset()` on the path, the media's own mimeType, a YouTube identifier played behind the consent gate, and the video's own title naming it — a file was handed to the player as a raw name, forced to "video/mp4", and a `youtubeUrl` came out as a broken `<video>` (20/08/2026)
- Added `book_translations()` and `book_language_label()` (`BookTranslationExtension`), `Book:Hero` offering every other language the book is written in, read from whichever end of the family the visitor arrived at — `Book::getTranslation()` walks the children alone, so a translation offered no way back to its original (20/08/2026)
- A numbered book outside any serie prints its number, which used to go with the serie's own line (20/08/2026)
- Added `Service\ScriptProvider` and `Management\ImportmapProvider`, the reader's controller being loaded on its own (20/08/2026)
- **BC break** — `BookCustomizationProviderInterface::getSections()`: a site declares the order, the anchor, the name, the icon, the entrance effect and the fragment it adds inside each section of a book's page, and follows the bundle's page instead of drawing one of its own (20/08/2026)
- `book/display.html.twig` loops over `book_sections()`, whose entries now carry `key`, `anchor`, `label` and, where they apply, `icon`, `animation`, `template` and the edition itself (20/08/2026)
- Every section is printed by `templates/book/_section.html.twig`, the one card writing the anchor, the name, the icon, the entrance effect and the editor's pencil - its contents handed over as an already-rendered string, a block declared around a component's slot never reaching the inside of it (20/08/2026)
- A section's entrance effect is a block's own (`.block-animation.scroll` + `data-animation`, read by `animate-scroll.js`), the controller being mounted only when a section asks for one (20/08/2026)
- On a book, serie or planche page, each section hovers a pencil leading to the very field it is written in, for whoever the screen lets in (`book_edit_urls()`, `serie_edit_urls()`, `strip_edit_urls()` - `BookEditUrlExtension`) (20/08/2026)
- The display components take an `editUrl`, the pencil sitting on the card each of them prints (20/08/2026)
- Added `BookBlockEditUrlProvider` and `findByBlockIds()` on the three repositories, so the blocks composed at the foot of a page hover that same pencil (20/08/2026)
- The book, serie and strip screens sit behind `site-role-editor` rather than `site-role-admin`, composing a catalog being an editor's job — only the raw table exports stay stricter; the guided project follows (20/08/2026)
- Each `BookEdition` holding files opens a section of its own on the book page — `Book:Editions`/`Book:Edition`, anchored `edition-<kind>` and titled by the site's own vocabulary (20/08/2026)
- **BC break** — `Book:Extracts` only shows the files no edition claims, an edition's own pages being shown under that edition's name (20/08/2026)
- Added `Book:Player`, the recording resting against the bottom of the screen as the last child of the sections column (20/08/2026)
- Added `book_path()` (`BookUrlExtension`), `Book:Hero` and `Book:Serie` naming a serie without linking it where the series are not served — `path()` throws on a route whose configured prefix is empty, which took a book page down with it (20/08/2026)
- `Book:Hero` takes a `cover`, a site handing over the file standing for the book when "the first image" is not it (20/08/2026)
- Added `book_loose_medias()`, `book_audio_medias()` and `book_cover()` (`BookSectionsExtension`), the hero printing the first image the book holds rather than its first file (20/08/2026)
- `Book:Player` reads `<twig:c975LUi:Audio:Audio sticky="true">`, which `c975l/core-bundle` ships from its next tag — the constraint in `composer.json` has to follow it (20/08/2026)
- An image uploaded in an edition, video, marketing or press row shows its thumbnail, and the file just picked previews before saving (`MediaFileFieldTrait`) (20/08/2026)
- **BC break** — `BookLink::$kind` is a plain string, the platforms being the vocabulary a site declares (`BookCustomizationProviderInterface::getLinkKinds()`); `BookLinkKind` stands in as the default catalog, the way `BookEditionKind` does for the editions (20/08/2026)
- **BC break** — Removed `BookLink::getLabel()`/`getIcon()`, `Book::getLinksOf()` and `BookLinkKind::choices()`; a template reads `book_link_label()`, `book_link_icon()` and `book_links_of()` (`BookLinkExtension`), and `Book::getLink()` takes a string (20/08/2026)
- `BookCustomizationRegistry` answers a platform's label, icon and group, and the links of a group — a kind the vocabulary does not hold prints as it is stored rather than failing (20/08/2026)
- The addresses a book's structured data gives per edition are read off the edition's own links, no longer guessed from the group they fall in (20/08/2026)
- **BC break** — A `BookEdition` holds its files and its platforms, and is edited in the accordion of the book's form (`BookEditionType`) (20/08/2026)
- **BC break** — `BookMediaType`/`BookLinkType` no longer take a `book` option nor offer an `edition` choice — the panel editing them already names the edition (20/08/2026)
- `BookEdition` owns its `medias` and its `links`, and hands them over to the book when it is attached to one (the path a file is stored under is built on the book's slug) (20/08/2026)
- Deleting an edition deletes its files and its links, the `edition` foreign keys moving from `ON DELETE SET NULL` to `ON DELETE CASCADE` — a consuming app has to migrate its own schema (20/08/2026)
- Added `management/book_crud_form_theme.html.twig`, naming each edition in the header of the accordion entry editing it (20/08/2026)
- The book creation tour points at the editions and at the button adding one, its two media steps dropped along with `label.guided_step_book_creation_media_tab` and `label.guided_step_book_creation_medias` (20/08/2026)
- Removed `label.media_edition`, `label.link_edition`, `label.edition_whole_book` and `label.links-help`; added `label.edition`, `label.position`, `label.edition_medias-help` and `label.edition_links-help` (20/08/2026)
- `c975l/core-bundle` is required from `^1.12.7`, the version shipping `<twig:c975LUi:Text:Toc>` and the `toc-target` class the display pages read (20/08/2026)
- The words the strip page prints - the publication line, the characters heading, the source button - are translated, and so is an illustrative video's caption (20/08/2026)
- A serie and a book's information line name their language with the same endonyms `Book:Book` uses, a Spanish one reading "Français" until now (20/08/2026)
- The book, serie and strip display pages are laid out mobile first, one column then two from 1200px (20/08/2026)
- Added `Book:Hero`, `Serie:Hero` and `Strip:Hero`, carrying each page's only `h1` — the layout's title block is left empty (20/08/2026)
- Added `book_sections()` and `serie_sections()` (`BookSectionsExtension`), read once to summarize a page and once to render it (20/08/2026)
- A book's versions are printed as badges read off its editions, an announced one shown rather than hidden (20/08/2026)
- `Strip:Navigation` rests against the bottom of the viewport (20/08/2026)
- Added the bundle's first stylesheet — `sass/`, `public/css/styles.min.css` and `Service\StylesheetProvider` tagged `ui.stylesheet` (20/08/2026)
- Added `scaffold/assets/styles/themes/book.css`, offering the `--book-*` shape tokens to a site (20/08/2026)
- The section titles of a book page are translated instead of being written in French in the templates (20/08/2026)
- Added `label.previous` and `label.next`, and `label.summary` is translated in English (20/08/2026)
- **BC break** — `Book:Videos`, `Book:Presses`, `Book:Marketings` and `Book:Serie` take the `book` rather than the collection, and `Book:Links` takes a `lang`; the language switch moved from `Book:Informations` to `Book:Hero` (20/08/2026)
- `Book:Couvertures` and `Strip:Published` are no longer rendered by the display pages, the hero and the extracts slider covering both (20/08/2026)
- Added `BookSectionsExtensionTest`, `SectionAnchorsTest`, `BookPageStyleTest`, `ScaffoldThemeTest` and `StylesheetProviderTest` (20/08/2026)
- A book's extracts and a strip's pages are handed to UiBundle's slider through its `media` parameter, `Media` answering the nine accessors the slider reads — a page holding at least one media used to go down (20/08/2026)
- Added `tests/Entity/MediaTest.php` (20/08/2026)
- The 12 Strip component tags carry the bundle prefix, `<twig:c975LBook:Strip:…>` (20/08/2026)
- `BookEdition::getPages()` returns its own column alone, the book's count moving to `getDisplayedPages()` (20/08/2026)
- `StripImportCommand` renumbers the imported medias' positions sequentially, keeping thumbnail, page then panels in that order once reloaded (20/08/2026)
- A book's language prints `Español` as well, and `translations/messages.es.xlf` is shipped (20/08/2026)
- The book, serie and strip CRUDs offer a "view on site" action, hidden when the family isn't served here (20/08/2026)
- A `BookMedia` and a `BookLink` name the edition they belong to, left empty by a file or a store standing for the book as a whole — the pages of the illustrated edition are no longer a kind of their own, and `BookEdition::getMedias()`/`getLinks()` read what each one holds (20/08/2026)
- `BookCustomizationRegistryTest`'s anonymous class is `readonly` and `BookEditionExtension`'s union type is spaced (20/08/2026)
- Added `strip_json_ld()`, a strip publishing its `ComicStory` graph — characters, rank in its serie and original source included (20/08/2026)
- A book's graph pairs it with its translations, through `translationOfWork` and `workTranslation` (20/08/2026)
- An audio edition is typed as an `Audiobook`, each edition also carrying its name, its language and the platforms publishing it (20/08/2026)
- **BC break** — the three `isbn_*` columns of `Book` are replaced by `BookEdition` (table `book_edition`), one row per published form of the book, each with its own ISBN, release date and page count: an edition announced ahead of its release is a row whose `published` is empty, which no column could say (20/08/2026)
- Added `BookCustomizationProviderInterface`, where a site declares what it adds to the catalog — the kinds its medias and its editions use, and the form of the fields its own books carry — rather than overriding `BookCrudController` (20/08/2026)
- Added `Book::$data`, holding the fields a single site adds to a book as one JSON payload, same reasoning as UiBundle's `Block::$data` — rendered from the form type the site declares (20/08/2026)
- `BookMediaType` uploads any file and no longer images alone, a book's medias being its pages but also its recording, its trailer and its flipbook, and offers the kinds the site names (20/08/2026)
- `book_edition_label()` prints an edition's name, which only the vocabulary knows — a template guessing a translation key off the kind would print the key itself (20/08/2026)
- `BookSnippetBuilder` builds one schema.org `workExample` per edition out, carrying its date and its page count, where it used to emit one per ISBN column (20/08/2026)
- The books are listed by volume number, the latest first (20/08/2026)
- Added `tests/Entity/BookEditionTest.php` and `tests/Service/BookCustomizationRegistryTest.php` (20/08/2026)
- The two `strip/` templates state their `title`, `summarySocialNetwork` and `ogImage`, as the book and serie pages do (20/08/2026)
- Added `tests/ConfigsJsonTest.php`, checking the six `book-route-*` entries and the translation of their labels in the three locales (20/08/2026)
- `BookSitemapProvider` builds its urls through the new `BookPublicUrlResolver`, generated from the routes instead of hand-written (20/08/2026)
- Added `tests/Management/BookSitemapProviderTest.php` and `tests/Service/BookPublicUrlResolverTest.php` (20/08/2026)
- The url prefix of each public route is a ConfigBundle entry (group **Catalogue**), read at each request through `Routing\BookRoutePrefix` — a site serves the catalog in its own language, and an entry left empty takes that family's pages off the site, which `BookSitemapProvider` and `Management\LinkableRouteProvider` follow (19/08/2026)
- The bundle declares its `assets/` folder to the AssetMapper, without which `importmap.php` could not resolve the `controllers.js` entrypoint it names (19/08/2026)
- Added the `book_reader` block kind, an illustrated album read page by page along its recording (19/08/2026)
- The bundle ships its first front-end assets, `assets/controllers.js` and the `book-reader` Stimulus controller (19/08/2026)
- `/strips/character/{character}` is paginated as `/strips` is, and takes the character's slug, `Strip::$charactersSlug` carrying the slugged characters it matches (19/08/2026)
- An unpublished strip returns a 404 instead of an empty page (19/08/2026)
- `Serie::getCovers()` also matches the legacy covers stored with no kind, see the README for the query normalizing them (19/08/2026)
- `Serie:SerieLogo` handles a null serie, a book having none (19/08/2026)
- `BookVideoType`, `BookPresseType` and `BookMarketingType` declare the `book` translation domain, their labels showing as raw keys (19/08/2026)
- `Book:ToBePublished` drops its link to ContactFormBundle's route, which the bundle does not require (19/08/2026)
- Added the `label.spanish` translation, missing from the three catalogs (19/08/2026)
- `StripMedia`, `BookMedia` and `SerieMedia` build their upload path on a not-yet-associated owner (19/08/2026)
- Added `tests/Entity/BookLinkTest.php`, `tests/Entity/BookLinksTest.php`, `tests/Enum/BookLinkKindTest.php` and `tests/Form/BookLinkTypeTest.php` (20/08/2026)
- Added `tests/TranslationCatalogTest.php`, checking that the three catalogs hold the same keys and that the ones the forms name are translated (20/08/2026)
- `BookLink` holds the whole address in `url`, replacing the `value` identifier the bundle used to rebuild an address from: an affiliate identifier, a country or a format anchor belongs to the site (20/08/2026)
- **BC break** — the four `epub_*` columns of `Book` are replaced by `BookLink` (table `book_link`), one row per platform, its kind a case of `BookLinkKind` carrying label, icon and address; Google Play audio, Spotify, Deezer, Apple Podcasts and YouTube come with it (19/08/2026)
- Added the `Book:Links` and `Book:Podcasts` components, `Book:Shops` now rendering whatever platforms the book carries rather than the four it knew (19/08/2026)
- Added `Book::$number`, the volume number a serie orders its books by and `BookSnippetBuilder` publishes instead of deducing it from the publication order (19/08/2026)
- Added `Book::$isbnAudio`, the audiobook having its own ISBN as the paper and digital editions do (19/08/2026)
- Added `BookSnippetBuilder` and the `book_json_ld()`/`serie_json_ld()` Twig functions, publishing the schema.org `Book` and `BookSeries` data of a book's and a serie's page (19/08/2026)
- `BookSitemapProvider` carries the `title` and `description` of the three indexes, of the books and of the series, which is what feeds the site's `llms.txt` (19/08/2026)
- Added `BookGuidedProjectProvider` and its three projects: create a serie, publish a book, compose its page (19/08/2026)
- Added `LinkableRouteProvider`, offering the three public indexes and each serie as a target for a SiteBundle menu item (19/08/2026)
- Added `BookBackupPathProvider`, declaring `public/medias/book` to ConfigBundle's backup, which held nothing of this bundle until now (19/08/2026)
- Added `BookBlockOwnerResolver`, and the three CRUD screens carry the block-move attributes on their `blocks` collection (19/08/2026)
- A published `Strip` renders the blocks composed on it, which its template never did (19/08/2026)
- Added `Media::MEDIA_DIRECTORY`, the upload root the six subclasses spelled out one by one (19/08/2026)
- Added `tests/Management/ManagementTargetsTest.php`, checking every target the management providers name (19/08/2026)
- Added `tests/Service/BookSnippetBuilderTest.php` (19/08/2026)
- The bundle requires `c975l/core-bundle` in `^1.0` instead of `c975l/ui-bundle` (19/08/2026) [BC-Break]
- The `book_books` and `book_serie_strips` blocks find their template again, the two files having been named `Books.twig` and `SeriesStrips.twig` (19/08/2026)
- `Book/Shops` no longer calls ShopBundle: it keeps the digital stores and drops the shop button, to be restored by overriding the template (19/08/2026) [BC-Break]
- `Book/Extracts` always uses UiBundle's slider instead of ShopBundle's on a published book (19/08/2026) [BC-Break]
- Removed `Book/Financement`, which pointed at CrowdfundingBundle's route (19/08/2026) [BC-Break]
- The `Shops` and `Extracts` cards take their title from the `book` translation domain and their anchors are `shops` and `extracts` (19/08/2026) [BC-Break]
- The digital store icons are served from `bundles/c975lbook/icons/` instead of the site's `images/` (19/08/2026)
- Added the `audit-deps` Composer script, run first by `qa` and by the CI workflow (19/08/2026)
- Composer's archive cache is carried from one run to the next, so a run whose resolved versions have not moved reaches the network for metadata alone - the archives are indexed on their own content, which owes nothing to a `composer.lock` this bundle still does not version (17/08/2026)
- The workflow runs on a push to main and on pull requests only, under a `concurrency` group that cancels a run the next push has superseded: dev carried the same commit, and the two twin runs resolved and downloaded the same packages at the same second (17/08/2026)
- `COMPOSER_TOKEN` is gone from the setup-php step: it never reached the archive downloads, which codeload.github.com serves through a cross-host redirect that drops the Authorization header, and no bundle of the Symfony ecosystem passes one either (17/08/2026)
- The workflow's `GITHUB_TOKEN` is pinned to `contents: read` rather than inheriting the repository's default write permissions: the checkout is the only step that reads it (17/08/2026)
- The templates state their page summary as `summarySocialNetwork`, the name both layouts read since UiBundle's was aligned on SiteBundle's (13/08/2026)
- Added the `qa` Composer script and its steps, which the CI workflow now calls (03/08/2026)
- Added `bin/ci.sh`, replaying the CI checks on dependencies freshly resolved from Packagist (03/08/2026)
- The two `strip/` templates extend the app's `layout.html.twig` instead of a `@c975LBook/layout.html.twig` that never existed (02/08/2026)
- `php` is now required in `>=8.4` instead of `>=8.0` (30/07/2026) [BC-Break]
- The `symfony/*` requirements are now constrained to `^8.0` instead of `*` (30/07/2026) [BC-Break]
- The `symfony/ux-*` requirements are now constrained to `^3.3` instead of `*` (30/07/2026)
- The third-party requirements left in `*` are now bounded on their installed version (30/07/2026)
- The `c975l/*` requirements are now bounded on their major (30/07/2026)
- `Book::$user`, `Media::$user`, `Serie::$user` and `Strip::$user` are now typed `c975L\ConfigBundle\Contract\UserInterface` instead of `App\Entity\User` (30/07/2026) [BC-Break]
- Added `phpunit.xml.dist` and the `test` script, the bundle's test having no harness to run it (30/07/2026)
- Added `.codacy.yaml` and `phpcs.xml.dist` (30/07/2026)
- Applied PSR-12 to the codebase (30/07/2026)
- Added `.php-cs-fixer.dist.php`, applying the Symfony coding standards (30/07/2026)
- Added `phpstan.dist.neon`, running the static analysis at level 5 (30/07/2026)
- Added `phpstan-baseline.neon`, freezing the errors that predate the analysis (30/07/2026)
- Added the `CI` GitHub Actions workflow, running PSR-12, the static analysis, the tests and the coverage upload (30/07/2026)
- The local Codacy CLI now runs `eslint@9.39.5` (30/07/2026)
- Added `BookSitemapProvider` (ConfigBundle's `SitemapProviderInterface`), so books/series/strips are declared in the site's `sitemap-index.xml` (26/07/2026)
- Expanded the explanatory text on the Book/Serie/Strip index and edit screens (22/07/2026)
- Removed the detail/view page on Book, Serie and Strip (22/07/2026)
- Added a Cancel action on every create/edit screen (22/07/2026)
- Index-page inline row actions (Edit/Delete/Detail) now show icon-only with the label as hover title, via ConfigBundle's `EasyAdminActionHelper::toIconOnly()` (16/07/2026)
- Added the Codacy grade badge to the README (30/07/2026)

## v1.2

- Added a "Regenerate sitemap" dashboard shortcut via ConfigBundle's new `ShortcutProviderInterface`, reusing `SitemapCreateCommand` (05/07/2026)
- Added help text to the Book, Serie and Strip CRUD indexes (13/07/2026)

## v1.1

- Added Export dropdown (SQL/CSV/JSON) to Book, Serie, and Strip CRUD controllers, using ConfigBundle's `TableExporter` (04/07/2026)
- Added SerieLogo component (28/06/2026)
- Corrected display of crud translations (28/06/2026)
- Added Strip entity + management (28/06/2026)
- Changed crud icons (28/06/2026)

## v1.0.1

- Corrected Book Informations component (27/06/2026)

## v1.0

- Added MenuProvider (27/06/2026)
- Added Readme (27/06/2026)
- Removed unused Listener (27/06/2026)
- Added translations (27/06/2026)
- Corrected templates (27/06/2026)

## v0.4

- Corrected wrong components calls and templates (25/06/2026)

## v0.3

- Suppressed specific data related to former use (25/06/2026)

## v0.2

- Renamed Tables and Folders (25/06/2026)

## v0.1

- Creation of bundle (25/06/2026)
