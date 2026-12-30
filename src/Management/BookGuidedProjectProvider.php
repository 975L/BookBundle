<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Management;

use c975L\BookBundle\Controller\Management\BookCategoryCrudController;
use c975L\BookBundle\Controller\Management\BookCrudController;
use c975L\BookBundle\Controller\Management\BookSettingsCrudController;
use c975L\BookBundle\Controller\Management\CharacterCrudController;
use c975L\BookBundle\Controller\Management\ContributorCrudController;
use c975L\BookBundle\Controller\Management\SerieCrudController;
use c975L\BookBundle\Controller\Management\StripCrudController;
use c975L\ConfigBundle\Controller\Management\ConfigCrudController;
use c975L\ConfigBundle\Management\AbstractGuidedProjectProvider;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;

// Guided projects in block 6000, in catalog building order, fields targeted through the visible widget such as TomSelect rows
class BookGuidedProjectProvider extends AbstractGuidedProjectProvider
{
    protected const string TRANSLATION_DOMAIN = 'book';

    // The edition just added: EasyAdmin unfolds the last row of a complex collection when it adds one
    private const string EDITION_ADDED = '[data-book-editions] .field-collection-item:last-child';

    // The edition the user unfolded among those already saved, which EasyAdmin prints folded
    private const string EDITION_OPEN = '[data-book-editions] .accordion-collapse.show';

    // The tab links and the blocks pane, by the fixed ids the screens give their tabs (see BookCrudController and StripCrudController), EasyAdmin prefixing a tab link's id with "tablist-"
    private const string PAGE_TAB = '#tablist-' . BookCrudController::TAB_PAGE;
    private const string BLOCKS_TAB = '#tablist-' . BookCrudController::TAB_BLOCKS;
    private const string STRIP_MEDIA_TAB = '#tablist-' . StripCrudController::TAB_MEDIA;
    private const string BLOCKS_PANE = '#' . BookCrudController::TAB_BLOCKS;

    // The reader block just added: the last row of the blocks pane holding an "_data_autoAdvance", which is that kind's own field (see bookReaderProject())
    private const string READER_ROW = self::BLOCKS_PANE . ' .field-collection-item:has([id$="_data_autoAdvance"]):last-child';

    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    public function getGuidedProjects(): array
    {
        return [
            $this->contributorCreationProject(),
            $this->serieCreationProject(),
            $this->categoryCreationProject(),
            $this->indexProject(),
            $this->bookCreationProject(),
            $this->mediaMoveProject(),
            $this->bookPrintablesProject(),
            $this->bookColoringsProject(),
            $this->bookCompositionProject(),
            $this->bookListenProject(),
            $this->bookVideoProject(),
            $this->bookReaderProject(),
            $this->translationProject(),
            $this->sortingProject(),
            $this->characterCreationProject(),
            $this->stripCreationProject(),
            $this->duplicationProject(),
            $this->versionPublicationProject(),
            $this->hiddenProject(),
            $this->trashProject(),
            $this->exportProject(),
            $this->onixFeedProject(),
            $this->editionSaleProject(),
            $this->editionWithdrawalProject(),
            $this->appleDeliveryProject(),
        ];
    }

    // The people come before everything else: a serie as much as a book credits one by picking them from this list, and creating them the other way round means going back to edit what already names them
    private function contributorCreationProject(): array
    {
        return self::project('book_contributor_creation', 6005, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->contributorIndexUrl()],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'name', 'highlight' => '#Contributor_name'],
            // The Trix editor, the textarea carrying the id being hidden behind it
            ['key' => 'summary', 'highlight' => 'trix-editor[input="Contributor_summary"]'],
            ['key' => 'website', 'highlight' => '#Contributor_website'],
            // The marker laid on the row by ContributorCrudController, a collection printing no field id
            ['key' => 'portrait', 'highlight' => '[data-contributor-portraits]'],
            // The same marker on the "Buy" collection, the person's own page at each store rather than one book's
            ['key' => 'links', 'highlight' => '[data-contributor-links]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // The serie comes first: a book names the one it belongs to, and creating it the other way round means going back to edit the book
    private function serieCreationProject(): array
    {
        return self::project('book_serie_creation', 6010, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->serieIndexUrl()],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'title', 'highlight' => '#Serie_title'],
            // A two-value choice, rendered as a native select: it will never reach the autocomplete threshold
            ['key' => 'kind', 'highlight' => '#Serie_kind'],
            // The Trix editor, the textarea carrying the id being hidden behind it
            ['key' => 'summary', 'highlight' => 'trix-editor[input="Serie_summary"]'],
            // The TomSelect widget of the autocompleted association, whose select CrudAutocompleteType names after its own inner field (see the "_autocomplete" suffix)
            ['key' => 'author', 'highlight' => '#Serie_author_autocomplete + .ts-wrapper'],
            ['key' => 'covers', 'highlight' => '[data-serie-covers]'],
            // Optional, the PDF offered at the foot of the serie's page (see Serie:Flyer)
            ['key' => 'flyer', 'highlight' => '[data-serie-flyers]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Categories come before books, filed from the book screen, which the first step flags as optional
    private function categoryCreationProject(): array
    {
        return self::project('book_category_creation', 6015, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->categoryIndexUrl()],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'title', 'highlight' => '#BookCategory_title'],
            // The Trix editor, the textarea carrying the id being hidden behind it
            ['key' => 'summary', 'highlight' => 'trix-editor[input="BookCategory_summary"]'],
            // The group of the three classifications, a compound field printing no id of its own
            ['key' => 'code', 'highlight' => '[data-book-category-codes]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // The catalog index page, set before books since it is what visitors read first, a single row screen
    private function indexProject(): array
    {
        // Between the categories and the book: the catalog's own page is what one settles before filling the listing it prints
        return self::project('book_index', 6017, $this->roleNeeded(), [
            // The index action redirects straight to the single row, so the screen this opens on is already the form - no edit step to walk through
            ['key' => 'open', 'url' => $this->indexUrl(BookSettingsCrudController::class)],
            ['key' => 'intro', 'highlight' => '#BookSettings_intro'],
            // The collection's own row, a collection printing no field id at all
            ['key' => 'blocks', 'highlight' => '[data-book-settings-blocks]'],
            ['key' => 'save', 'highlight' => '.action-saveAndReturn'],
        ]);
    }

    // The book itself, up to the cover that makes its page look like something - the fields spread over tabs, which the parcours opens as it goes
    private function bookCreationProject(): array
    {
        return self::project('book_creation', 6020, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'title', 'highlight' => '#Book_title'],
            ['key' => 'serie', 'highlight' => '#Book_serie_autocomplete + .ts-wrapper'],
            // The same autocompleted association as the serie above, this one taking several at once (see BookCrudController)
            ['key' => 'categories', 'highlight' => '#Book_categories_autocomplete + .ts-wrapper'],
            ['key' => 'published', 'highlight' => '#Book_published'],
            // Whether visitors may report a problem under this book, or as the general setting says (see BookReportTargetProvider)
            ['key' => 'report', 'highlight' => '#Book_reportState'],
            // Same autocompleted association as the serie's, left empty for a book crediting whoever its serie does (see Book::getEffectiveAuthor())
            ['key' => 'author', 'highlight' => '#Book_author_autocomplete + .ts-wrapper'],
            // Everyone else the book credits, one row per person and per part - the collection printing no field id, the row's own marker is what the tour points at (see BookCrudController)
            ['key' => 'contributors', 'highlight' => '[data-book-contributors]'],
            ...$this->bookCreationEditionSteps(),
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // The book's editions, on the form's second tab: where an ISBN, a price and the channels selling it are written
    private function bookCreationEditionSteps(): array
    {
        return [
            [
                // The second tab of the form, an ISBN belonging to an edition and no longer to the book itself (see BookCrudController)
                'key' => 'creation_page_tab',
                'label' => 'label.guided_step_book_creation_page_tab',
                'description' => 'description.guided_step_book_creation_page_tab',
                'narration' => 'narration.guided_step_book_creation_page_tab',
                'highlight' => self::PAGE_TAB,
            ],
            [
                // The editions are edited right here: a collection prints no field id, so the row's own marker is what the tour points at (see BookCrudController)
                'key' => 'creation_editions',
                'label' => 'label.guided_step_book_creation_editions',
                'description' => 'description.guided_step_book_creation_editions',
                'narration' => 'narration.guided_step_book_creation_editions',
                'highlight' => '[data-book-editions]',
            ],
            [
                // The button unfolding one more edition, its price, the files it is sold as and its channels set inside the panel it opens
                'key' => 'creation_editions_add',
                'label' => 'label.guided_step_book_creation_editions_add',
                'description' => 'description.guided_step_book_creation_editions_add',
                'narration' => 'narration.guided_step_book_creation_editions_add',
                'highlight' => '[data-book-editions] .field-collection-add-button',
            ],
            [
                // Where the edition just added goes, EasyAdmin unfolding a new row of a complex collection (see BookChannel)
                'key' => 'creation_edition_channels',
                'label' => 'label.guided_step_book_creation_edition_channels',
                'description' => 'description.guided_step_book_creation_edition_channels',
                'narration' => 'narration.guided_step_book_creation_edition_channels',
                'highlight' => self::EDITION_ADDED . ' [id$="_channels"]',
            ],
        ];
    }

    // Moving a file by drag between collections needs a book with an id, so the tour edits an existing book
    private function mediaMoveProject(): array
    {
        return self::project('book_media_move', 6025, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            // An existing book, the markers of the gesture being laid on its files only once it has an id (see BookMediaMoveRowAttrBuilder::build())
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'tab', 'highlight' => self::PAGE_TAB],
            ['key' => 'pages', 'highlight' => '[data-ui-move-target="page"]'],
            // The grip UiBundle's ea-sortable.js lays on the header bar of each row
            ['key' => 'handle', 'highlight' => '[data-ui-move-target="page"] .ui-sort-handle'],
            ['key' => 'done'],
        ]);
    }

    // What a book's page holds beyond its own fields: the blocks, composed in the back-office with the kinds of UiBundle
    private function bookCompositionProject(): array
    {
        return self::project('book_composition', 6030, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            // The blocks tab of the form
            ['key' => 'tab', 'highlight' => self::BLOCKS_TAB],
            // Targets the add button of the active blocks pane, since unscoped selectors hit a hidden tab or a block's medias button
            ['key' => 'add', 'highlight' => self::BLOCKS_PANE . ' .field-collection-add-button:not(.field-collection-item .field-collection-add-button)'],
            // The silhouette of one listing kind in the palette, each tile carrying the kind it stands for (see UiBundle's block-picker.js). "book_books" stands for all of them, which read the same way
            ['key' => 'listing', 'highlight' => '.ui-block-picker [data-kind="book_books"]'],
            // Listing heading step, targeted through the "random" checkbox row unique to these kinds, using the last such row
            ['key' => 'heading', 'highlight' => self::BLOCKS_PANE . ' .field-collection-item:has([id$="_data_random"]):last-child [id$="_data_title"]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // A book's documents to print, a gesture of its own and not one more file: they open a section of the page and feed the catalog block
    private function bookPrintablesProject(): array
    {
        return self::project('book_printables', 6026, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'tab', 'highlight' => self::PAGE_TAB],
            ['key' => 'list', 'highlight' => '[data-book-printables]'],
            ['key' => 'done'],
        ]);
    }

    // Book colouring drawings, walked like printables, differing by their crayon source illustration and app display
    private function bookColoringsProject(): array
    {
        return self::project('book_colorings', 6027, $this->roleNeeded(), [
            [
                'key' => 'open',
                'label' => 'label.guided_step_book_printables_open',
                'url' => $this->bookIndexUrl(),
            ],
            [
                'key' => 'edit',
                'label' => 'label.guided_step_book_printables_edit',
                'highlight' => '.action-edit',
            ],
            [
                'key' => 'tab',
                'label' => 'label.guided_step_book_printables_tab',
                'description' => 'description.guided_step_book_printables_tab',
                'narration' => 'narration.guided_step_book_printables_tab',
                'highlight' => self::PAGE_TAB,
            ],
            ['key' => 'list', 'highlight' => '[data-book-colorings]'],
            ['key' => 'preview', 'highlight' => '.action-previewColorings'],
            ['key' => 'done', 'label' => 'label.guided_step_book_printables_done'],
        ]);
    }

    // The listening page plays the book's own files, no block involved: its pages, its recording and the timecodes turning the first along the second, all three on the "Page" tab (see ListenController)
    private function bookListenProject(): array
    {
        return self::project('book_listen', 6031, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            // An existing book, the pages' marker being laid only once it has an id (see BookMediaMoveRowAttrBuilder::build())
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'tab', 'highlight' => self::PAGE_TAB],
            ['key' => 'pages', 'highlight' => '[data-ui-move-target="page"]'],
            ['key' => 'audios', 'highlight' => '[data-book-audios]'],
            ['key' => 'cues', 'highlight' => '[data-book-cues]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            // The page answers only once a site names its first segment, "book-route-listen" being empty on a fresh install (see config/configs.json)
            ['key' => 'done'],
        ]);
    }

    // A video of a book, hosted or uploaded, laid in the "Watch" fieldset of the "Page" tab: often added after the book is out, its upload date then asked from its platform (see BookVideoUploadDatesCommand)
    private function bookVideoProject(): array
    {
        return self::project('book_video', 6032, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'tab', 'highlight' => self::PAGE_TAB],
            ['key' => 'add', 'highlight' => '[data-book-videos] .field-collection-add-button'],
            // The address of the row just added, EasyAdmin appending it after the videos already laid
            ['key' => 'url', 'highlight' => '[data-book-videos] .field-collection-item:last-child [id$="_youtubeUrl"]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Targets the flipbook block fields by id suffix in the last row with "_data_autoAdvance", as other kinds print similar ids
    private function bookReaderProject(): array
    {
        return self::project('book_reader', 6033, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            // The blocks tab of the form
            ['key' => 'tab', 'highlight' => self::BLOCKS_TAB],
            // The collection's add button in the active pane, adding a row opening the palette the step after this one points into (see UiBundle's block-collection.js)
            ['key' => 'add', 'highlight' => self::BLOCKS_PANE . ' .field-collection-add-button:not(.field-collection-item .field-collection-add-button)'],
            // The silhouette of the kind in the palette, each tile carrying the kind it stands for (see UiBundle's block-picker.js)
            ['key' => 'kind', 'highlight' => '.ui-block-picker [data-kind="book_reader"]'],
            // The multi-file input the kind declares (media_multi_upload in services.yaml), the pages and the recording going up in one go
            ['key' => 'medias', 'highlight' => self::READER_ROW . ' input[type="file"][multiple]'],
            ['key' => 'id', 'highlight' => self::READER_ROW . ' [id$="_data_id"]'],
            // Targeted by its prototype since EasyAdmin's collection widget renders no id
            ['key' => 'cues', 'highlight' => self::READER_ROW . ' [data-ea-collection-field][data-prototype*="_data_cues_"]'],
            ['key' => 'auto_advance', 'highlight' => self::READER_ROW . ' [id$="_data_autoAdvance"]'],
            ['key' => 'save', 'highlight' => '.action-saveAndReturn'],
            // The listening page does not read the block: it turns the pages on the timecodes file laid on the book itself (see bookListenProject())
            ['key' => 'listen'],
            ['key' => 'done'],
        ]);
    }

    // A book is translated once it is written and composed: the parcours opens its first language screen from the list, the tabs moving between the others (see ContentLocaleCrudTrait)
    private function translationProject(): array
    {
        return self::project('book_translation', 6034, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            // Shown only where the site declares more than one language, like the tabs it leads to (see ContentLocaleCrudTrait::translateAction())
            ['key' => 'action', 'highlight' => '.action-translate'],
            // Posted by ConfigBundle's own tab strip, which is what carries the "?contenu=xx" the language screens are read at
            ['key' => 'locale', 'highlight' => '[data-content-locales]'],
            ['key' => 'title', 'highlight' => '#Book_title'],
            // A plain textarea on a language screen, Donovan under it, where the writing screen hides its own behind Trix (see ContentLocaleCrudTrait::translationFields())
            ['key' => 'summary', 'highlight' => '#Book_summary'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Public order is set by dragging here, on the four indexes declaring reorder markers
    private function sortingProject(): array
    {
        return self::project('book_sorting', 6035, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->serieIndexUrl()],
            // EasyAdmin keys every index cell by the property it prints (see its crud/index.html.twig)
            ['key' => 'column', 'highlight' => 'td[data-column="position"]'],
            // The grip UiBundle's ea-index-sort.js lays in that cell at mount time
            ['key' => 'handle', 'highlight' => 'td[data-column="position"] .ui-sort-handle'],
            ['key' => 'done'],
        ]);
    }

    // Before the planches and not after them: a planche says who speaks by picking among the serie's own people, so a catalog with no character yet sends the editor back here mid-form
    private function characterCreationProject(): array
    {
        return self::project('book_character_creation', 6037, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->characterIndexUrl()],
            ['key' => 'new', 'highlight' => '.action-new'],
            // A plain association with no autocomplete(), so it stays a native select below the threshold and becomes a TomSelect above it: its row is what both regimes answer to
            ['key' => 'serie', 'highlight' => '.form-group:has(#Character_serie)'],
            ['key' => 'name', 'highlight' => '#Character_name'],
            ['key' => 'slug', 'highlight' => '#Character_slug'],
            ['key' => 'group', 'highlight' => '#Character_groupName'],
            // TrixEditorType hides its textarea behind "d-none", so the row is what carries the outline
            ['key' => 'presentation', 'highlight' => '.form-group:has(#Character_presentation)'],
            ['key' => 'portrait', 'highlight' => '[data-character-portraits]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // A strip is read inside the serie that tells it, and numbered within it: the parcours walks what places it there, then the drawing itself
    private function stripCreationProject(): array
    {
        return self::project('book_strip_creation', 6040, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->stripIndexUrl()],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'title', 'highlight' => '#Strip_title'],
            ['key' => 'serie', 'highlight' => '#Strip_serie_autocomplete + .ts-wrapper'],
            ['key' => 'number', 'highlight' => '#Strip_number'],
            // A day to come keeps the planche off the lists, its page announcing it and offering the release alert until then
            ['key' => 'published', 'highlight' => '#Strip_published'],
            ['key' => 'characters', 'highlight' => '.form-group:has(#Strip_characters)'],
            // The second tab of the form, where the drawing itself is attached (see StripCrudController)
            ['key' => 'media_tab', 'highlight' => self::STRIP_MEDIA_TAB],
            ['key' => 'medias', 'highlight' => '[data-strip-medias]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Copying a similar book, saved at once and opened for renaming
    private function duplicationProject(): array
    {
        return self::project('book_duplication', 6045, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            // The button asks for a confirmation, and lands the user on the edit screen of the copy
            ['key' => 'duplicate', 'highlight' => '.action-duplicate'],
            ['key' => 'title', 'highlight' => '#Book_title'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Publishing a new version archives a twin while the book keeps its address, ratings and translations
    private function versionPublicationProject(): array
    {
        return self::project('book_version_publication', 6050, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            // The button asks for a confirmation, and lands the user on the edit screen of the book that stays
            ['key' => 'publish', 'highlight' => '.action-publishVersion'],
            // The whole row of the field rather than its select: an association is a native select only under UiBundle's autocomplete threshold, and this one lists every living book
            ['key' => 'previous', 'highlight' => '.form-group:has(#Book_previousVersion)'],
            ['key' => 'page_tab', 'highlight' => self::PAGE_TAB],
            // The editions left with the twin, so the book that stays is waiting for the new one
            ['key' => 'editions', 'highlight' => '[data-book-editions] .field-collection-add-button'],
            // The pages, the flipbook and the timecodes left with the twin too, showing the text as it came out (see BookVersionPublisher::moveMedias())
            ['key' => 'pages', 'highlight' => '[data-ui-move-target="page"]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Hiding takes a book off the site with a 404 without deleting anything, unlike the trash
    private function hiddenProject(): array
    {
        return self::project('book_hidden', 6055, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            // The cell of the "hidden" column on the first row, EasyAdmin keying every index cell by the property it prints (see its crud/index.html.twig) - a boolean printed on the index carries no field id
            ['key' => 'switch', 'highlight' => 'td[data-column="hidden"]'],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            // The checkbox itself, which the form prints with its id, unlike the index cell above
            ['key' => 'field', 'highlight' => '#Book_hidden'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Trashed books keep page and files, the tour stopping there since restore and permanent delete are admin only
    private function trashProject(): array
    {
        return self::project('book_trash', 6060, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            ['key' => 'delete', 'highlight' => '.action-delete'],
            ['key' => 'switch', 'highlight' => '.action-trash'],
            ['key' => 'done'],
        ]);
    }

    // Exporting the whole table is admin business, the three exports requiring a higher role
    private function exportProject(): array
    {
        return self::project('book_export', 6070, $this->adminRoleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            // The button of the group, its three formats living in the menu it unfolds
            ['key' => 'group', 'highlight' => '.action-export'],
            // Targets the dropdown button since group entries have no class and close on panel click
            ['key' => 'format', 'highlight' => '.action-export'],
            // The header box, the row ones being numbered by their rank on the page and no stable target for a step
            ['key' => 'select', 'highlight' => '#form-batch-checkbox-all'],
            // The batch bar leaves its "d-none" only once a row is ticked, which the step before is what does
            ['key' => 'selection', 'highlight' => '.action-exportSelection'],
            ['key' => 'done'],
        ]);
    }

    // The store feed, opened on ConfigBundle's screen holding its two settings
    private function onixFeedProject(): array
    {
        // The bar ConfigCrudController states on its own actions
        return self::project('book_onix_feed', 6075, $this->adminRoleNeeded(), [
            // Scoped to the book group and searched on "ONIX", both settings carrying it in their translated label (see ConfigCrudController::createIndexQueryBuilder)
            ['key' => 'open', 'url' => $this->indexUrl(ConfigCrudController::class, ['group' => 'book', EA::QUERY => 'ONIX'])],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'route', 'highlight' => '[data-guided-config-value]'],
            ['key' => 'publisher'],
            ['key' => 'price'],
            ['key' => 'codes'],
            ['key' => 'done'],
        ]);
    }

    // Selling an edition as files, files, covers and channels then saving writes the shop product, on an existing book
    private function editionSaleProject(): array
    {
        return self::project('book_edition_sale', 6080, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'tab', 'highlight' => self::PAGE_TAB],
            // The editions are printed folded: the user unfolds the one to sell by its title
            ['key' => 'unfold', 'highlight' => '[data-book-editions]'],
            // The first slot of the open edition, its file and its price together - the slots being those its kind takes (see BookEditionFileKind::forEdition())
            ['key' => 'files', 'highlight' => self::EDITION_OPEN . ' [id*="_file_"]:has(input[type="file"])'],
            // The front cover's slot, which every kind of edition sold as files takes
            ['key' => 'covers', 'highlight' => self::EDITION_OPEN . ' [id$="_file_cover_front"]:has(input[type="file"])'],
            ['key' => 'channels', 'highlight' => self::EDITION_OPEN . ' [id$="_channels"]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Admin setup of Apple Books, Transporter path and account, then ticking editions, delivered and linked nightly
    private function appleDeliveryProject(): array
    {
        return self::project('book_apple_delivery', 6095, $this->adminRoleNeeded(), [
            // Scoped to the book group and searched on "Apple", the settings carrying it in their translated label
            ['key' => 'open', 'url' => $this->indexUrl(ConfigCrudController::class, ['group' => 'book', EA::QUERY => 'Apple'])],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'transporter', 'highlight' => '[data-guided-config-value]'],
            ['key' => 'account'],
            ['key' => 'editions'],
            ['key' => 'done'],
        ]);
    }

    // An edition no longer sold, months after it went on sale: ticked out of print in its panel, which the ONIX feed announces to the bookshops (see BookOnixBuilder)
    private function editionWithdrawalProject(): array
    {
        return self::project('book_edition_withdrawal', 6090, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'tab', 'highlight' => self::PAGE_TAB],
            ['key' => 'unfold', 'highlight' => '[data-book-editions]'],
            ['key' => 'out_of_print', 'highlight' => self::EDITION_OPEN . ' [id$="_outOfPrint"]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // The role every catalog screen sits behind, the same ConfigBundle entry its controllers read (see BookCrudController) - a parcours walking screens the user can't open reads as a broken one
    private function roleNeeded(): string
    {
        return (string) $this->configService->get('site-role-editor');
    }

    private function contributorIndexUrl(): string
    {
        return $this->indexUrl(ContributorCrudController::class);
    }

    // The bar the exports sit behind, a role above everything else on these screens (see TrashableCrudTrait::configureActions)
    private function adminRoleNeeded(): string
    {
        return (string) $this->configService->get('site-role-admin');
    }

    private function categoryIndexUrl(): string
    {
        return $this->indexUrl(BookCategoryCrudController::class);
    }

    private function serieIndexUrl(): string
    {
        return $this->indexUrl(SerieCrudController::class);
    }

    private function bookIndexUrl(): string
    {
        return $this->indexUrl(BookCrudController::class);
    }

    private function characterIndexUrl(): string
    {
        return $this->indexUrl(CharacterCrudController::class);
    }

    private function stripIndexUrl(): string
    {
        return $this->indexUrl(StripCrudController::class);
    }

    // The list of a screen, its parameters narrowing it down
    /** @param array<string, mixed> $parameters */
    private function indexUrl(string $controller, array $parameters = []): string
    {
        $generator = $this->adminUrlGenerator
            ->unsetAll()
            ->setController($controller)
            ->setAction(Action::INDEX);

        foreach ($parameters as $name => $value) {
            $generator->set($name, $value);
        }

        return $generator->generateUrl();
    }
}
