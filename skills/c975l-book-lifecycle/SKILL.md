---
name: c975l-book-lifecycle
description: "Use this skill when a row of a c975L BookBundle catalog is created, copied, replaced, hidden or moved between environments — publishing a new version of a book without losing its address, duplicating a book, a serie or a planche, the trash and the 410/301 answers that keep urls in order, what each repository read is allowed to answer, and the zip export/import that carries a whole catalog with its files. Triggers on: BookVersionPublisher, outOfPrint, publishVersion, newerVersion, previousVersion, createPreviousVersion, moveEdition, moveMedias, BookDuplicator, duplicateBook, duplicateSerie, duplicateStrip, duplicateContributor, BookContributor, BookContributorType, BookTrashManager, moveToTrash, restore, deletePermanently, redirectSlugChange, TrashableInterface, TrashableTrait, TrashableCrudTrait, isDeleted, HideableTrait, isHidden, setHidden, hidden, GoneHttpException, 410, BookExportProvider, BookImportProvider, SerieExportProvider, SerieImportProvider, StripExportProvider, StripImportProvider, ContributorExportProvider, ContributorImportProvider, MediaArchiver, SerieResolver, ContributorResolver, BookCategory, BookCategoryResolver, BookCategoryExportProvider, BookCategoryImportProvider, duplicateCategory, findPublishedByCategory, findWithBooks, BookBackupPathProvider, BookSitemapProvider, BookLinkHealthCheckProvider, BookMediaMoveController, BookEditionFileController, management_book_edition_file, findAllPublished, findAllOnline, findPublishedByIds, findOneByNumber, publishedQueryBuilder, strip:import, c975l:book:strip:publish, StripPublishCommand, c975l:book:publish, BookPublishCommand, BookPendingVersions, book_onix_forthcoming_cover, translates, c975l:book:characters:from-strips, CharactersFromStripsCommand, Character, CharacterMedia, CharacterRepository, CharacterCrudController, getCharacter, getCharacterGroups, groupName, BookDemoFixtureProvider, BookSampleCatalog, DemoFixtureProviderInterface, getDemoFixtures, PlaceholderMediaRegistry, getImagesFor,  GalleryShowcaseProvider, BookReleaseAlert, BookReleaseAlertService, subscribeToStrip, book_release_alert_strip_new, strip_released, strip_release_alert_confirmation, BookReleaseAlertRepository, BookReleaseAlertSend, BookMaintenanceTaskProvider, isToBePublished, findAllToBePublished, findReleased, purgeStale, isShownInCatalog, book_release_alert_unsubscribe, book_release_alert_unsubscribe_confirm, MAX_ATTEMPTS, attempts, BookEmailTemplateProvider, BookFilesHealthCheckProvider, files-book, findWithFilename, AbstractDeclaredFilesHealthCheckProvider, BookTranslator, TranslationCopier, BookTranslationPurgeListener, ContentLocaleCrudTrait, translate, contenu, getLinkedDemoFixtures, DemoFixtureTranslator, book_book, book_media, BookSocialContentSource, StripSocialContentSource, SocialContentSourceInterface, ScopedSocialContentSourceInterface, getScopes, getNextScopedContent, getContentScope, findPostableLatest, SocialBundle, SocialStatusCrudTrait, SocialContentStatusProviderInterface, BookFeedProvider, StripFeedProvider, FeedProviderInterface, getShareMedia, BookEditionFile, BookEditionFileKind, forEdition, BookChannel, BookShopPublisher, gtin, BookShopPublishSubscriber, c975l:book:shop:publish, c975l:book:shop:import, PrivateDirectory, VichImageResizableInterface, getImageWidth, webp, AppleBooksDelivery, AppleBooksPackage, AppleBooksTransporter, AppleBooksDeliverCommand, c975l:book:apple:deliver, appleVendorId, appleDeliveredAt, EpubSample, epub_sample, iTMSTransporter, Transporter, ITMS-4113, Apple Books."
---

# c975L BookBundle — a row's life

> A url is the thing worth protecting. A book keeps its address when its text is replaced, keeps answering 410 while it is in the trash, and answers 301 from the number and the slug it used to be reached by. Everything in this skill follows from that.

**Package:** `c975l/book-bundle` · **Bundle:** `c975L\BookBundle\` · **Translation domain:** `book`

**Key source paths** (relative to the package root):
`src/Service/BookVersionPublisher.php`, `src/Service/BookDuplicator.php`, `src/Service/BookTrashManager.php`, `src/Service/BookTranslator.php`, `src/Service/BookSocialContentSource.php`, `src/Service/StripSocialContentSource.php`, `src/Management/BookFeedProvider.php`, `src/Management/StripFeedProvider.php`, `src/Listener/BookTranslationPurgeListener.php`, `src/Controller/Management/Trait/ContentLocaleCrudTrait.php`, `src/Contract/TrashableInterface.php`, `src/Entity/Trait/TrashableTrait.php`, `src/Entity/Trait/HideableTrait.php`, `src/Controller/Management/Trait/TrashableCrudTrait.php`, `src/Controller/Management/BookCrudController.php`, `src/Controller/Management/BookMediaMoveController.php`, `src/Controller/Management/BookEditionFileController.php`, `src/Repository/BookRepository.php`, `src/Repository/SerieRepository.php`, `src/Repository/StripRepository.php`, `src/Repository/ContributorRepository.php`, `src/Repository/BookCategoryRepository.php`, `src/Management/BookExportProvider.php`, `src/Management/BookImportProvider.php`, `src/Management/ContributorExportProvider.php`, `src/Management/ContributorImportProvider.php`, `src/Management/ContributorResolver.php`, `src/Management/BookCategoryResolver.php`, `src/Management/BookCategoryExportProvider.php`, `src/Management/BookCategoryImportProvider.php`, `src/Management/MediaArchiver.php`, `src/Management/BookSitemapProvider.php`, `src/Management/BookLinkHealthCheckProvider.php`, `src/Management/BookFilesHealthCheckProvider.php`, `src/Repository/MediaRepository.php`, `src/Command/StripImportCommand.php`, `src/Service/BookReleaseAlertService.php`, `src/Repository/BookReleaseAlertRepository.php`, `src/Command/BookReleaseAlertSend.php`, `src/Email/BookEmailTemplateProvider.php`, `src/Service/BookSampleCatalog.php`, `src/Service/BookDemoFixtureProvider.php`, `src/Service/GalleryShowcaseProvider.php`, `src/Entity/BookEditionFile.php`, `src/Enum/BookEditionFileKind.php`, `src/Enum/BookChannel.php`, `src/Service/BookShopPublisher.php`, `src/Command/BookShopImportCommand.php`, `src/Command/BookShopPublishCommand.php`, `src/Service/AppleBooksDelivery.php`, `src/Service/AppleBooksPackage.php`, `src/Service/AppleBooksTransporter.php`, `src/Command/AppleBooksDeliverCommand.php`

**Related skills:** `c975l-book-display-pages` and `c975l-book-customization` in this same bundle, and `c975l-config`, `c975l-media`, `c975l-operations` in the core beside it.

## An edition is not a version

| | Is | Carries |
| --- | --- | --- |
| an **edition** (`BookEdition`) | a format — paper, digital, audio | its ISBN, its size, its pagination, its price, the files it is sold as, its channels, whether it is out of print (`outOfPrint`) |
| a **version** (`Book::$newerVersion`) | another text — rewritten, revised, newly illustrated | its own book row, its own page, its own ISBNs |

Every format exists for both texts, which is why a new version is a book of its own and never one more
edition. **An edition holds no platform and no date**: the platforms belong to the book, under the gesture
they serve, and the date is the book's — the only one there is. The files it holds are what it is **sold as**, plus its covers
as drawn, never sold (`BookEditionFile`, one per `BookEditionFileKind`, kept under `private/` with its price, an
EPUB flagged `readAloud`, opened in the back-office through `BookEditionFileController` for `site-role-editor`): the slots its kind
takes (`BookEditionFileKind::forEdition()`), ticked "Shop" for `BookShopPublisher` to write into the shop (the edition's ISBN-13 as each item's `gtin`, the book's language as the product's `language`, its first version's `published` day as the product's `availableAt`), "Google"
for `GooglePlayFeed`, "Apple" for `AppleBooksDelivery`, "ONIX" for `OnixController` (`BookChannel`). The book's own files — the covers its pages
show, pages, recording — still belong to the book.

## Delivered to Apple Books

Apple fetches nothing: `c975l:book:apple:deliver` (nightly, `BookMaintenanceTaskProvider`) pushes the ebooks
ticked "Apple" through Apple's Transporter, installed on the server and signed in with an app-specific password
(`AppleBooksTransporter`, the `book-apple-*` settings — empty, the command sends nothing and says nothing).
`AppleBooksDelivery::pending()` lists an edition never sent or one whose EPUB, `EpubSample` or `CoverFront` was
saved after `appleDeliveredAt`. `AppleBooksPackage` builds the `<vendor id>.itmsp` folder: a book Apple has —
its `appleVendorId` kept, else read from its Apple Books link, else named by Apple's ITMS-4113 refusal — gets
its files only; one it has not is created under its ISBN from the ONIX's record, free on sale at its date, priced
not for sale (Apple prices by tiers, chosen in iTunes Connect). A read-aloud EPUB without its sample is held
back. An edition out of print with an `appleVendorId` is listed once (`appleDeliveredAt` null) and taken off sale:
`AppleBooksTransporter::withdrawalPackage()` reads its record back (`lookupMetadata -vendor_id`) and sends it with
every `cleared_for_sale` false, action `withdrawn`. A refusal is a warning, never a failing command, a console error raising an alert in prod; try one ISBN
with `--isbn=… --verify` first.

`c975l:book:apple:link` (nightly too, on every site, no Apple account needed) adds the missing `epub_apple` link of
each book out: `AppleBooksLinker` looks the ISBN of its ebook up in Apple's public catalog, in the store of the
`book-apple-store` country (`BookRepository::findAllWithoutLink()`), never changing a link already there.
`BookVersionPublisher::setAside()` takes that link off the book, as it names the edition gone to the twin. Never write the link by hand.

## Publishing a new version

The **Publier une nouvelle version** action of a book's screen (`site-role-editor`) calls
`BookVersionPublisher::createPreviousVersion()`. The book **keeps its address and its identity** — its id,
its slug, its readers' ratings, its blocks, its translations — and a twin is born taking what came out so
far, its editions among them with `moveEdition()`, and the pages of that text with `moveMedias()`. The twin
carries the translations of its summary, copied over as it stands, and not of its title — the editor's own in
every language.

```text
book (kept, same url)  ← newerVersion —  twin (what came out so far)  ← newerVersion —  the one before
```

The twin only leaves the catalog: it keeps its page, its ISBN and its place in the sitemap, and is reached
from the search or from the book replacing it. **A book already replaced is not replaced again** — the
version replacing it comes in versions in its turn, so a third version chains onto the second rather than
beside it, the link holding one book at each end: a unique `version_id` column on the replaced book, its
inverse side the lazy `Book::$previousVersions` collection read through `getPreviousVersion()`, never joined
under a `setMaxResults()`.

Three rules `BookVersionPublisher` exists to enforce, to be honoured by anything else moving a row:

- the old link is **freed and flushed first** — `newerVersion` is unique in database, and the twin cannot
  name the book while the old row still does;
- the target book is **saved before any move** — an edition can only name a book the database knows;
- editions and medias are **read into an array before the loop moves them** — moving detaches each from
  the book, and the collection would change under the iteration. `moveEdition()` and `moveMedias()` write
  on the owning side only, never through `removeEdition()`: the collections are `orphanRemoval: true`, and
  taking a row out schedules it for deletion whatever it is reattached to afterwards.

## Duplicating

`BookDuplicator::duplicateBook()`, `duplicateSerie()`, `duplicateStrip()`, `duplicateContributor()` and
`duplicateCategory()` sit
behind the **Dupliquer** action of each index and edit screen. A book brings its editions, its files, its
platform links, its press, its videos, its marketing, its documents to print and its blocks; a serie brings its covers, its logos, its flyer
and its blocks and **leaves its books and its planches with the original**; a planche brings its plates and
its blocks; a person brings their portrait, their backdrop and their blocks and **leaves what they signed
credited to the original** — a copy is a new person the editor then names, never a second author of the
same books.

A book **leaves its versions behind**: a duplicate is a new book the editor then qualifies, where chaining
one book behind another is the versions gesture's own doing. The title gets a `(copie)` suffix, the slug is
freed of collisions, the copy of a book, a serie or a planche is **saved set aside** (`hidden`) until the editor reworks it, `Book::$data` travels whole, and **every uploaded file is copied on disk** rather than
shared — deleting one of the two must never take the other's image with it. Each row copied brings its
translations too, blocks and pictures included, through UiBundle's `TranslationCopier`, written on the flush that
saves the copy. The service persists nothing, so a command or a listener of the app can call it.

## Trash, 410 and 301

`Serie`, `Book`, `Strip`, `Contributor` and `BookCategory` all implement `TrashableInterface` through `TrashableTrait` —
one boolean column. Deleting from an index calls `BookTrashManager::moveToTrash()`: the row, its files and its blocks
stay exactly as they were, and its public page answers **410 Gone** rather than the 404 an url that never
existed gets, which is what a search engine drops an indexed page on. `restore()` and `deletePermanently()`
are `site-role-admin`, the rest of the screens `site-role-editor`; `TrashableCrudTrait` lays the toggle and
the two actions out. Its `deleteEntity()` trashes a live row and removes a trashed one for good only from the
trash view (`?trash=1`, carried by the batch url) and for the admin, so the batch "Delete" of the trash empties it —
ConfigBundle's `TrashBatchDeleteTrait` refusing an editor before the first row and saying once how many rows went.

| Event | Answer left behind |
| --- | --- |
| moved to the trash | 410, for as long as it can be restored |
| removed for good | a `gone` Redirect answering 410 there permanently |
| renamed | a 301 from the old path (`redirectSlugChange()`) |
| linked cut short | a 301 from any start of its slug, 10 characters or more, that no other row shares, a version replaced left aside (`findOneBySlugPrefix()`) |

`deletePermanently()` also drops what hangs off `owner type + id` and is cascaded by nothing: a row's
ratings, and a book's reviews. Its translations go with any removal, through
`Listener\BookTranslationPurgeListener` — a character dropped by `orphanRemoval` included — and the trash, being
no removal, keeps them for the day the row comes back.

## A row in another language

`BookTranslator` names the rows `book_book`, `book_serie`, `book_category`, `book_strip`, `book_character`,
`book_contributor` and `book_media` in UiBundle's translation table, and `BookTranslator::fields()` says which
texts each carries — never a slug, a number, an ISBN, a date, a sales link or a person's own name. They name
their owner rather than pointing at it, so no foreign key cascades: whatever copies or removes a row carries its
translations with it, as the duplicator, the version publisher and the purge listener do.

The back office writes them on a language screen, the row's own edit screen opened with `?contenu=xx`
(`ContentLocaleCrudTrait`, on the six screens holding prose): that language's texts alone, unmapped, handed to
`BookTranslator::stage()` and stored on the flush that saves the row — a refused submission writes nothing.

**Every public read honours the flag.** A new lookup picks from this table rather than writing its own
`where`:

| Read | Answers |
| --- | --- |
| `BookRepository::findAllPublished()`, `findPagePublished()`, `countPublished()`, `findPublishedByIds()` | published, not trashed, not replaced by a newer version |
| `BookRepository::findOneByNumber()`, `StripRepository::findOneByNumber()` | what the catalog reads today — never a draft, never the trash |
| `BookRepository::findAllOnline()` | every page that still answers, replaced versions included — the sitemap, each book entry carrying its platform videos as `videos` |
| `BookRepository::findAll()` | trash excluded, rows set aside included — the health check, which walks the links of a row nobody is shown |
| `BookRepository::search()` | replaced versions included: a reader looking for an old text finds it |
| `ContributorRepository::findCredited()` | the people a shown book or serie credits — the index and the sitemap; someone whose only credits are replaced versions is off both |
| `BookCategoryRepository::findAll()` | the public listing of categories — trash and rows set aside both dropped |
| `BookCategoryRepository::findWithBooks()`, `SerieRepository::findWithBooks()` | the ones holding at least one book the catalog actually lists, the publication date included — an empty one, or one holding only titles still to come, would head a page with nothing under it |
| `BookRepository::findPublishedByCategory()` | the catalog cut down to one category, every rule of `findAllPublished()` kept, and nothing at all for a category set aside |
| `SerieRepository::findWithStrips()` | the series holding at least one planche out today — the strips index and the sitemap, which leaves that index out while it lists none; one whose planches are all to come leads to an empty list |
| `SerieRepository::findOneBySlugWithSortedBooks()`, `ContributorRepository::findOneBySlugWithWorks()` | the row whatever its state, its collections read **whole**, one query each so that none multiplies another: the page reads `Serie::getShownBooks()`, `Contributor::getBooks()` and `getSeries()`, which leave out the trash, what is set aside and what a newer version replaced — a join filtering a collection would leave it holding part of its rows for the rest of the request |
| `ContributorRepository::findOneByName()` | never someone in the trash: an import would credit them on a book, their page would answer 410, and the foreign key would refuse to remove them for good |

Every read above also drops what is set aside, `findAll()` excepted; `SerieRepository::findAll()` is the
public listing of series and does drop it, the back-office index building its own query.

A trashed row also leaves the search components, the sitemap and the serie autocomplete of the forms.

## Set aside, which is not the trash

`Serie`, `Book`, `Strip`, `Contributor` and `BookCategory` carry a second boolean, through `HideableTrait` — **`hidden`**,
the switch each of the five CRUD screens offers on its index as well as on its form. A row set aside is off
the site for exactly as long as the box is ticked: no listing shows it, its page answers **404**, and the sitemap stops
declaring it at its next run (`c975l:sitemaps:create`). Nothing of it is touched, so it comes back whole
with one click.

| | Means | Answers | Set from |
| --- | --- | --- | --- |
| `isDeleted` | on its way out, restorable | **410**, a crawler drops the page | the index' delete action |
| `hidden` | simply not shown, nothing taken away | **404** | the switch on the row |

**A serie is refused the switch while it still holds a book or a planche that is shown** (`holdsVisibleContent()`),
the same guard `deleteEntity()` carries for the trash — what it holds would name a serie answering 404. The page of a
book or a planche whose serie is hidden answers 404 too (`Strip::isShownInCatalog()`). **A
person is refused both while a book or a serie still credits them** — as its author, its illustrator, or under
a `BookContributor` row naming any other part — for the same reason and by the same
method; the index switch is refused in `ajaxEdit()`, which answers an error so the switch goes back rather
than staying on a row nothing was stored for. A person set aside also leaves the author and illustrator
autocompletion of a book — crediting them would point at a page answering 404.

The archive carries it: `hidden` travels through the four export/import providers, and an archive written
before the flag existed reads as shown.

## Telling readers a book is out

A book with no date, or with a date still to come, is **à paraître** (`Book::isToBePublished()`, the same
reading `findAllToBePublished()` gives the listing) and carries a link to a page where a visitor leaves an
address — a page of its own, the sheet's html being cached per fragment where a form needs a session. Its page
shows its cover, summary and details only until then: no pages, flipbook, videos, recording, printables nor
reviews section, nor does the page of a book of a hidden serie, the form that section
folds onto answering 404 for a book `BookFavoriteItemProvider` does not name.
The "report a problem" fold (`ui_report('book', book.id)`) follows the reviews section under the same
guard, and `BookReportTargetProvider` resolves a report through `BookFavoriteItemProvider` too, so a book
nobody may reach is reported on by nobody either; books are closed to reports until an administrator opens
the `book` kind on *Report settings*, each book carrying its own choice on its edit screen (`ReportStateField`).

`BookReleaseAlert` holds one row per waiting visitor: the book, the address, the locale it was taken in, a
token and the failed sends counted on it (`attempts`), and **nothing else**. Subscribing is acknowledged at
once by `book_release_alert_confirmation`, which names the book as a link to its page and carries the
unsubscribe link — the only way out offered before the parution, and what somebody whose address was typed
by a third party leaves from. Both are absolute addresses, so `subscribe()` resolves them **before** the row
is written: raising after the flush would leave an address subscribed with no acknowledgement and no way
out, the next submission finding it already there and sending nothing. `BookReleaseAlertSend`,
scheduled nightly by `BookMaintenanceTaskProvider`, sends `book_released`
to everyone whose book has come out and **deletes the row with it**: a book is published once, so the
parution e-mail carries no unsubscribe link and the address is not kept past the purpose it was given for.
The same run drops the lists of books announced and never published (`purgeStale()`, 24 months).

**The unsubscribe link opens a page, it does not unsubscribe.** `book_release_alert_unsubscribe` answers a
`GET` with a confirmation page carrying a button, and `book_release_alert_unsubscribe_confirm` — the same
url in `POST`, behind a csrf token bound to the row's own token — is what drops the row. Deleting on the
`GET` had the mail gateways that walk every address of a message before it is read (Outlook's Safe Links,
an antivirus) unsubscribe the reader minutes after the acknowledgement reached them.

Which books count is `findReleased()`, whose conditions are `publishedQueryBuilder()`'s own, asked in the
database: a book set aside, one of a serie set aside, one in the trash or one replaced by a newer version
is not published, and nobody is told about it. `subscribe()` reads those same conditions through
`Book::isShownInCatalog()` and refuses the address rather than acknowledging a message that would never be
sent. An address the mailer keeps refusing is counted and let go after `MAX_ATTEMPTS` (3) nights, the queue
being ordered by that count first — a handful of dead addresses used to fill every batch from the head of
the list. A book deleted takes its list with it (`onDelete: CASCADE`).

**A scheduled planche is waited on through the same row.** `subscribeToStrip()` writes a row naming the
`strip` in place of the `book` (unique on `(strip, email)`), refused for an undated planche — a draft, not
one still to come (`Strip::isToBePublished()`) — and for one `Strip::isShownInCatalog()` drops.
`findReleased()` reads either side with its own repository's conditions, and the service picks the
templates by kind: `strip_release_alert_confirmation` and `strip_released`, filled with `strip_title` and
`strip_url`. The planche's page links `book_release_alert_strip_new` from the section it shows before its
day, never its reply nor its drawing.

## Posted on social networks

`Service\BookSocialContentSource` (`book`, recalled after 90 days) and `Service\StripSocialContentSource`
(`strip`, never repeated) implement UiBundle's `SocialContentSourceInterface`, which SocialBundle's
scheduled publication reads where the site installs it. Both read the public catalog oldest first
(`findAllPublished()`, reversed), skip a row with no public url (`BookPublicUrlResolver::resolve()` null)
and answer `null` from `getContent()` for a row taken off the site since its post was prepared; a planche scheduled for a day to come (`published` ahead) still answers, so the teaser prepared for its day holds it. A book's post carries `Book::getLanguage()` as its `locale`. What went
out where is SocialBundle's to record: the books and planches lists only read it back, as a badge column
(`c975L\UiBundle\Controller\Management\Trait\SocialStatusCrudTrait`, through UiBundle's optional
`SocialContentStatusProviderInterface`), asked about the rows of the page shown in one call from `index()`.
`BookSocialContentSource` also implements `ScopedSocialContentSourceInterface`: its scopes are the series `SerieRepository::findWithBooks()` lists, `getNextScopedContent()` and `findContents()` keep the books of the series given (a book of no series left out once some are picked), and `getContentScope()` answers a book's serie id, null for a book of none.
A planche's image, in a post as in the Atom feed (`Management\StripFeedProvider`), is `Strip::getShareMedia()`.

## Moving files and moving catalogs

`BookMediaMoveController` moves a file from one collection of a book to another — what is leafed through
before buying, what runs through the slider — without uploading it again. **An edition is no target**: it
carries only what the book comes out under.

The ten export/import providers carry a serie, a book, a planche, a person or a category whole — files
included — as a zip, through ConfigBundle's **Export sync (everything)** shortcut, each index's **Export
selection** batch action and the **Import content** screen. `MediaArchiver` puts the files in and takes them
back out; `SerieResolver` matches a serie and `BookCategoryResolver` the categories a book names, both
creating on the fly what this environment doesn't hold yet - a serie created so is set aside until its own archive brings it.
**A manifest is untrusted**: every file it names is read through ConfigBundle's `ArchivePath::resolve()` (a path out of the archive copies nothing),
and an entry whose stored name is not under `medias/book/` with an upload's extension (`Media::FILE_UPLOAD_EXTENSIONS`) is not stored at all. **Everything is matched by slug, never by id**,
and an import never deletes what the archive does not name — a book's `categories` are the one list replaced
whole, an archive saying which categories the book carries and a category taken off it there coming off it
here too. A book archive exported before 2.15 still lands its `extract` files as `page`. An edition carries its `files`
with their price and `readAloud` flag, `MediaArchiver` reading and laying them back under `private/` (`PrivateDirectory::resolve()`).
A multi-size image's `-highres`/`-thumb` siblings travel beside its file, named after its archive entry, and come back beside it.

**A person is the one exception, matched by name** (`ContributorResolver`): a book's archive still carries
`author`, `authorWebsite`, `illustrator` and `illustratorWebsite` as the plain strings the four columns held
before v2.5, and its `contributors` rows name theirs the same way, so the name is the only key an older
archive has to offer. The resolver creates the row when
this environment holds none, and `ContributorImportProvider` fills in later whatever such a row is missing
— the two meet on the same slug rather than doubling the person. The name is only ever fallen back on where
the row found is that **shell** — nothing but a name and a slug: somebody the site has actually written up is
a namesake, and gets a row of their own rather than having their page overwritten. Platforms are overwritten on their kind, a book having one address
per platform.

**A serie's archive carries its people whole** — slug, name, `groupName`, presentation, position and the
portraits — and `SerieImportProvider` matches them on the slug, the one key a character keeps between two
environments. A planche's own archive names them by slug alone, so without the serie's the round-trip would
rebuild the characters bare. An archive written before they were rows of their own carries the
comma-separated names instead, and `StripImportProvider` reads that string as names, slugifying each.

Three console commands stand beside them. `strip:import` reads an older site's table and directory into
`book_strip`/`book_media`; it writes its files through **Vich**, which names each with a fresh `uniqid`, so
the same run against two databases yields two different names — run it where the catalog is the source of
truth, and bring the result back. `c975l:book:characters:from-strips` is the upgrade step to `Character`: one
row per distinct name the planches carried as text, and the links to them. It reads the former column in SQL,
so it runs **between the two migrations** of `UPGRADE.md`, and says there is nothing to do once the column is
gone. Both take `--dry-run`. `c975l:book:strip:publish <manifest.json>` (`StripPublishCommand`) writes one
planche from a JSON manifest, the way the back-office would: found in its serie by `number` or created
(slug = the serie's then the title's, made unique by `UniqueSlug`), visible with its `published` day as its schedule, its page and panels
uploaded through Vich (`ReplacingFile`) in place of those it had, an unknown character left out (never created),
refused whole on a missing file, a malformed day or a planche in the trash, printing `STRIP <id> <address>` last; it also takes `--dry-run`.
`c975l:book:publish <manifest.json>` (`BookPublishCommand`) does the same for a book: found by its `slug` or created with its
serie's author and illustrator, visible from its `published` day, linked to the book it `translates` (`Book::translates()`), its categories
and contributors replaced when named, its medias and its editions' files uploaded in place of those of their kind, its `video` (an MP4) laid on the
`BookVideo` already holding a `youtubeUrl`, else on the first one, else on a new one, the picture shown before it is played being a media of the kind `video_cover`, an edition found by its
kind; refused whole on a missing file or one in an extension its kind does not take, an unknown kind, channel or role, a file its edition
does not hold, a value longer than its column, a negative price or a slug no address takes, a language outside `Book::LANGUAGES`, an absent book to translate or the
book itself, a malformed day or a book in the trash;
then written into the shop (`BookShopPublisher`), printing `BOOK <id> <address>` last. Its `"newVersion": true` replaces a book already out on its day, unless the manifest keeps every ISBN that book came out under (`BookPublishCommand::keepsIsbns()`), then only brought up to date under its own day: kept until then under `BookPublishCommand::VERSIONS_DIRECTORY` (`var/book/versions/<slug>/`), then `--pending` (nightly, `BookMaintenanceTaskProvider`) sets aside what came out through `BookVersionPublisher::setAside()` (the gesture the back office's `publishVersion` calls too) and writes the manifest; `"withdrawPrevious": true` passes `setAside(..., withdraw: true)`, the twin's editions going out of print — the shop sets their items aside (`BookShopPublisher` skips an edition out of print), `findAllForOnix()` keeps a replaced version for its editions out of print alone, `GooglePlayFeed` hands over none of their files and `AppleBooksDelivery` takes them off sale (`AppleBooksTransporter::withdrawalPackage()`, `setOutOfPrint(true)` clearing `appleDeliveredAt`), except one whose ISBN another edition ticked "Apple" still sells. `setAside()` reads the book again (`refresh()`) once its editions moved, and `Book::getEdition()` skips one belonging to another book, so the new version never rewrites the twin's. Until then `BookPendingVersions::forthcoming()` hands the ONIX and Google Play feeds the version as an unsaved book of its own, its new ISBNs only, for the stores to take pre-orders, its kept cover served by `book_onix_forthcoming_cover`; `BookPendingVersions::files()` hands `GooglePlayFeed` the files the manifest names at once (Google wanting a pre-order's content three days before its day), the file list being keyed by `BookPendingVersions::stamp()`.

## Who peoples a serie

`Character` is held by its serie (`Serie::$characters`, `orphanRemoval`, cascade), and its slug is unique
**inside that serie** and not across the site: two series may people themselves with a *Papa* who is not the
same person (`uniq_character_serie_slug`, doubled by `#[UniqueEntity(fields: ['serie', 'slug'])]` so a
duplicate reads as a message under the field rather than a 500). `Serie::getCharacter($slug)` answers the one
a slug names, `getCharacterGroups()` parts them by `groupName` for the serie's page.

`CharacterCrudController` gives each of them a screen — and so an address the portrait's pencil can lead to,
which a row nested in the serie's form had none of. It deliberately does **not** use `TrashableCrudTrait`: a
character is deleted outright, its planches simply losing the link, so there is nothing to restore and
`Character` carries no `isDeleted`.

## A catalog to browse before there is one

`BookDemoFixtureProvider` (UiBundle's `DemoFixtureProviderInterface`) seeds a demo site with the made-up
catalog `BookSampleCatalog` holds — two series of two books, three out and one still to come, plus a serie of
three planches (`planche-1` to `planche-3`, the slugs the showcase links to), each book holding
one digital `BookEdition` to unfold in its form. Every title
and summary is a key of the `book` domain, so a site seeded in Spanish reads as a Spanish catalog; the two
credited names are literal, and so is the age each book is read at, digits carrying no language. A site
declaring several languages is seeded with each of them: `BookDemoFixtureProvider::getLinkedDemoFixtures()`
hands over the translations of the series and the books, the same keys read once per language (UiBundle's
`DemoFixtureTranslator`).

The series are yielded first and the books after: `Serie::$books` is the inverse side and nothing cascades
off it, so each book is recorded on its own. Pictures come from `PlaceholderMediaRegistry`, keyed
**`book/<slug>`**, **`serie/<slug>`** and **`strip/<slug>`** — a book reads its cover, its fourth cover and its backdrop off
them, a serie its cover, its emblem and its backdrop, a planche its page then its panels, in that order. The
planches get no translation: what they say is in the drawing, so they answer in the site's language alone. Failing a declared key, one of the
generic pool is read off the slug. A site declaring none still gets a catalog: the card falls back on the
bundle's `no-cover.webp`.

`GalleryShowcaseProvider` reads the very same `BookSampleCatalog` for the block showcase, where it builds
entities it never writes. **One dataset, two readings** — enrich it in the catalog, not in either consumer.
Its cards carry a cover too, read off the same declared keys, so a demo site and the showcase show the same
book. Failing one, it deals the generic pool **by rank** where the fixtures read it off the slug: a rail is
seen side by side, and two cards sharing a photograph read as a bug. A cover is posed with `addCover()`, not
`setName()` alone — `book_cover()` reads the kind before falling back on the first image.

## The files the rows declare

`BookFilesHealthCheckProvider` (kind `files-book`) reports every file a row of this bundle names and the
server no longer holds — a book's covers, videos, press, marketing and to-print files, plus a serie's, a strip's and a
contributor's own pictures. Everything it does is CoreBundle's `AbstractDeclaredFilesHealthCheckProvider`;
this only names the rows, `MediaRepository::findWithFilename()` walking the media table whatever the owner.

Four owners share that one table (`Media`'s single-table inheritance), so each row links to the screen its
own file is re-uploaded from — a book, a serie, a strip or a contributor — never merely the one it happens to
be listed on. A row implementing `VichPrivateFileInterface` is looked for under its own private directory,
every other under `PUBLIC_DIRECTORY`.

An image field takes `Media::IMAGE_UPLOAD_TYPES` (no SVG, no AVIF); a row holding anything takes `Media::FILE_UPLOAD_EXTENSIONS`
and `Media::FILE_UPLOAD_TYPES`, the name and the bytes both checked: the bytes alone let an SVG through under a video's signature.

The image subclasses — `SerieMedia`, `CharacterMedia`, `ContributorMedia` — implement UiBundle's
`VichImageResizableInterface`, so an upload is resized and converted to webp: `Media::getImageWidth()` answers
1200 for a `background` or a `page`, 800 for every other kind, the listener never enlarging. `BookMedia` and
`StripMedia` take `VichMultiSizeImageInterface` instead: `BookMedia` adds a 1600px `-highres.webp` beside each
upload (capped at the upload's own width) and no thumbnail (`getThumbnailSize()` is `0`), opened by the pages slider's zoom and handed to the apps as
`pagesHighres`/`coverHighres`; a file uploaded before has none, and the zoom then opens the stored one. Their names come from
`Media::getHighresFilename()`/`Media::derivedFilename()` only, and UiBundle's `MediaFileRemoveListener` removes them with the file.

```bash
php bin/console c975l:health-check:run --kind=files-book
```

## Do not

- **Do not add an edition to mean a new version of the text** — an edition is a format.
- **Do not put a platform, a date or a book's own file on `BookEdition`** — they belong to the book; only the files it is sold as are the edition's.
- **Do not reattach a row taken out of a collection** — `orphanRemoval` has already scheduled its deletion; write the owning side.
- **Do not move an edition or a media onto a book that is not flushed yet.**
- **Do not iterate a collection while moving its rows out of it** — read it into an array first.
- **Do not chain a version onto a book that already carries a `newerVersion`** — chain onto that one.
- **Do not change a book's slug when its text is replaced** — the address must lead to the current version.
- **Do not answer 404 for a trashed row** — 410 is what tells a crawler to drop it.
- **Do not answer 410 for a row set aside** — nothing was taken away, 404 is what it is worth.
- **Do not hide a serie that still holds something shown** — set what it holds aside first.
- **Do not give a category a parent** — it is flat on purpose; the trade's codes go in `BookCategory::getCodes()`, one entry per `BookSubjectScheme`, the tree does not follow them.
- **Do not trash or hide a person a book or a serie still credits** — credit somebody else first.
- **Do not credit the same person twice under the same part of one book** — the `book_contributor_role` constraint refuses it, and `Book::$contributors` raises `label.contributor_role_duplicate` before the flush rather than letting the database answer with a 500.
- **Do not write a public query without the trash and draft filters** — pick a repository read.
- **Do not pose a showcase cover with `setName()` alone** — `addCover()` is what files it as a cover.
- **Do not share an uploaded file between an original and its copy.**
- **Do not copy or remove a translatable row without its translations** — they are named by owner type and id, and nothing cascades.
- **Do not lay a translation over a row on `postLoad`** — the back office has to read what the row was written in.
- **Do not match an import by id** — slugs are what survive an environment change.
- **Do not name a character on a planche as text** — `Strip::$characters` points at the serie's own rows; a name typed twice used to be two characters.
- **Do not give a character a slug already worn in the same serie** — it is unique inside the serie, not across the site.
- **Do not write a made-up book into a consumer** — `BookSampleCatalog` holds the dataset both of them read.
- **Do not move a catalog with the SQL/CSV/JSON dumps** — they carry one table at a time; the zip carries a row whole with its files.

## An agent working on the catalog

`Mcp\BookMcpProvider` (key `book`, `McpToolProviderInterface` of c975l/core-bundle) gives the site's `/api/mcp` a tool set per screen, the logic in `Mcp\*Tools` classes sharing `Mcp\CatalogRows`: the role of the screen through `McpGuard::role()` (`editor()` for `site-role-editor`, `admin()` for `site-role-admin`), a row found by kind and id (`CatalogRows::KINDS`, a row in the trash answering as unknown unless asked for), a slug from `AsciiSlugger` kept unique by a number, the token's account stamped as last editor and `McpGuard::valid()` before the flush. An editor reads and writes books and their sheet (`BookDetailTools`: credits and links replaced as a whole, editions and videos saved one by one), series, people, characters, planches, categories, the catalog page and translations (`BookTranslator::store()`); what it adds is hidden or a draft. `CatalogAdminTools` is the administrator's: `book_publish` sets the day, `book_visibility` shows or hides (refusing a serie or a person still showing something, as `SerieCrudController::updateEntity()` does), `book_trash`, `book_restore` and `book_purge` go through `BookTrashManager` as the trash screen does (a character, which has no trash, removed outright). An edition's price and deleting an edition or a video are the administrator's too. `CatalogAccessTest` calls every tool for an account without a role, and the admin ones for an editor, and expects each refused.
