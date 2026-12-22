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

// This bundle's guided projects, running the 6000 block GuidedProjectProviderInterface reserves them - the same docblock stating every other bundle's, so a range is read there rather than recopied here. They follow the order a catalog is actually built in - the people are credited by the series and the books, the serie holds the books, so each comes before what names it. Only the opening step of each carries an url: from there the parcours walks the screen the user has been sent to, highlighting the button or the field they are meant to use next (see ConfigBundle's assets/js/guided-project.js). A field is pointed at through the widget the user actually sees, which is not always the one carrying the id: a choice or an association stays a native select only below UiBundle's autocomplete threshold (ChoiceAutocompleteExtension, 10 options), TomSelect taking it over above and clipping the select away behind "ts-hidden-accessible" - so a field whose option count is the catalog's own is named through its row, ".form-group:has(#Entity_property)", the only form both regimes answer to. An association calling autocomplete() is always a TomSelect, its select printed by CrudAutocompleteType under an inner field named "autocomplete" - hence the "_autocomplete" suffix those steps carry, and the "+ .ts-wrapper" naming the widget drawn next to it. TrixEditorType hides its textarea behind "d-none", and a collection prints no field id at all, being marked on its own row instead (see the "data-*" markers of the CRUD controllers)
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

    // The categories come before the books too, a book being filed under them from its own screen - and the whole parcours is worth nothing to a site that files its catalog by serie alone, which is why it says so on its very first step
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

    // The page the catalog opens on, set once before the books are filled in: its sentence and the blocks under it are the first thing a visitor reads, and the only screen of this bundle editing a single row rather than a list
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

    // A file lands where it was dropped, and moving it afterwards is a drag from one collection to the other rather than a delete and a new upload - the markers carrying that gesture are laid by BookMediaMoveRowAttrBuilder, which lays nothing on a book with no id yet, so the parcours edits an existing book rather than creating one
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
            // The collection's add button in the active pane, adding a row opening the palette the step after this one points into (see UiBundle's block-collection.js). Scoped to the blocks pane the step before it opens: a book form carries three block collections, one per tab, and the first of them - the one an unscoped selector finds - sits on a tab nobody is looking at. The add button of a block's own medias, rendered inside its row and so before the collection's own, is left out
            ['key' => 'add', 'highlight' => self::BLOCKS_PANE . ' .field-collection-add-button:not(.field-collection-item .field-collection-add-button)'],
            // The silhouette of one listing kind in the palette, each tile carrying the kind it stands for (see UiBundle's block-picker.js). "book_books" stands for all of them, which read the same way
            ['key' => 'listing', 'highlight' => '.ui-block-picker [data-kind="book_books"]'],
            // The heading a listing now carries of its own (see AbstractBookListingBlockType), which is what saves laying a "text_section" above the grid. Named by the row holding a "random" checkbox rather than by the title alone: every kind prints a "_data_title", where "random" is this bundle's listing kinds and nothing else - UiBundle's own collection block only offers it as a choice value. The last such row, a new one being appended after the blocks the book already holds (see EasyAdmin's field-collection.js)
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

    // A book's drawings to colour on screen, beside its documents to print and walked the same way: what sets them apart is the illustration their crayons are read off, and that they show in an app rather than on the book's page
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

    // The one block of this bundle whose content is its own attached medias: the pages of the album and the recording turned along with them. Its fields live inside a block row, whose ids are numbered by the collection ("Book_blocks_0_data_id"), so each is named by the end of its id - scoped to the last row holding an "_data_autoAdvance", the one just added, several UiBundle kinds printing a "_data_id" of their own and a book possibly holding a reader already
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
            // Reached through its prototype rather than through an id: EasyAdmin's collection_widget replaces form_widget_compound entirely and renders no id at all, so only the placeholder it carries tells this collection from the block's medias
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

    // The order the public pages follow is laid by dragging the rows here, and nothing on the screen says so - the series, the people, the categories and the characters are sorted this way, their indexes being the four declaring the reorder markers (see serie_crud_index.html.twig, contributor_crud_index.html.twig, category_crud_index.html.twig and character_crud_index.html.twig)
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

    // A book close to another is copied rather than retyped: the copy carries everything that belongs to it, is saved at once and opens on its own edit screen, where it is waiting to be renamed (see BookDuplicator)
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

    // The gesture no other content has: what has been published so far is set aside in a twin, and the book keeps its address, its ratings and its translations to receive the new text (see BookVersionPublisher)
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

    // The switch that takes a book off the site without touching it: it stays in the catalog with its files and its blocks, and its page simply answers 404 - a different gesture from the trash, which the parcours ends by saying (see HideableTrait)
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

    // Nothing is lost in one click: a book put aside keeps its page and its files, and the same screen shows what is in the trash - the parcours stops there, restoring and deleting for good being held at the admin's role and highlighting buttons an editor never sees (see TrashableCrudTrait)
    private function trashProject(): array
    {
        return self::project('book_trash', 6060, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            ['key' => 'delete', 'highlight' => '.action-delete'],
            ['key' => 'switch', 'highlight' => '.action-trash'],
            ['key' => 'done'],
        ]);
    }

    // The catalog leaves the site as a file, which is the admin's business and not the editor's: a raw dump of the whole table is not what composing a catalog needs, and the three exports sit a role above everything else here (see TrashableCrudTrait::configureActions)
    private function exportProject(): array
    {
        return self::project('book_export', 6070, $this->adminRoleNeeded(), [
            ['key' => 'open', 'url' => $this->bookIndexUrl()],
            // The button of the group, its three formats living in the menu it unfolds
            ['key' => 'group', 'highlight' => '.action-export'],
            // The button unfolding the menu and not an entry inside it: EasyAdmin lays no class of its own on the entries of a group, and a menu closes as soon as the panel is clicked - so the three formats are named by the voice
            ['key' => 'format', 'highlight' => '.action-export'],
            // The header box, the row ones being numbered by their rank on the page and no stable target for a step
            ['key' => 'select', 'highlight' => '#form-batch-checkbox-all'],
            // The batch bar leaves its "d-none" only once a row is ticked, which the step before is what does
            ['key' => 'selection', 'highlight' => '.action-exportSelection'],
            ['key' => 'done'],
        ]);
    }

    // The feed the stores read, opened on ConfigBundle's screen where its two settings live - the prices and the codes it carries being named rather than walked to, as they sit on other screens (see BookOnixBuilder)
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

    // An edition sold as files: its files and their prices dropped in its panel, its covers beside them, its channels ticked, and the book saved - which writes the product into the shop (see BookShopPublishSubscriber). On an existing book, an edition being sold once written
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

    // Apple Books set up by an administrator: Transporter's path on the server, the provider and the account with its app-specific password, then the editions ticked "Apple Books" - delivered nightly by c975l:book:apple:deliver (see AppleBooksDelivery), then linked by c975l:book:apple:link (see AppleBooksLinker)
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
