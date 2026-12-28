<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Controller\Management;

use c975L\BookBundle\Controller\Management\Trait\ContentLocaleCrudTrait;
use c975L\BookBundle\Controller\Management\Trait\TrashableCrudTrait;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Field\BookDataField;
use c975L\BookBundle\Form\BookColoringType;
use c975L\BookBundle\Form\BookContributorType;
use c975L\BookBundle\Form\BookCoverType;
use c975L\BookBundle\Form\BookCuesType;
use c975L\BookBundle\Form\BookEditionType;
use c975L\BookBundle\Form\BookFlipbookType;
use c975L\BookBundle\Form\BookLinkType;
use c975L\BookBundle\Form\BookMarketingType;
use c975L\BookBundle\Form\BookMediaType;
use c975L\BookBundle\Form\BookPresseType;
use c975L\BookBundle\Form\BookPrintableType;
use c975L\BookBundle\Form\BookVideoType;
use c975L\BookBundle\Management\BookBlockOwnerResolver;
use c975L\BookBundle\Management\BookExportProvider;
use c975L\BookBundle\Management\BookImportProvider;
use c975L\BookBundle\Service\BookCatalogExporter;
use c975L\BookBundle\Service\BookCustomizationRegistry;
use c975L\BookBundle\Service\BookDuplicator;
use c975L\BookBundle\Service\BookFavoriteItemProvider;
use c975L\BookBundle\Service\BookMediaMoveRowAttrBuilder;
use c975L\BookBundle\Service\BookPublicUrlResolver;
use c975L\BookBundle\Service\BookTrashManager;
use c975L\BookBundle\Service\BookVersionPublisher;
use c975L\ConfigBundle\Management\EasyAdminActionHelper;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Contract\SocialContentStatusProviderInterface;
use c975L\UiBundle\Controller\Management\Trait\SocialStatusCrudTrait;
use c975L\UiBundle\Field\ReportStateField;
use c975L\UiBundle\Form\BlockType;
use c975L\UiBundle\Form\TrixEditorType;
use c975L\UiBundle\Service\BlockMoveRowAttrBuilder;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

class BookCrudController extends AbstractCrudController
{
    use ContentLocaleCrudTrait;

    use SocialStatusCrudTrait;

    // configureActions() is widened below with an action of its own to books: only a book comes in versions
    use TrashableCrudTrait {
        configureActions as private trashableActions;
        createIndexQueryBuilder as private trashableIndexQueryBuilder;
    }

    // The two actions of the trash are posted by their row button, their token travelling in the url it posts to (see trashActionUrl()) - a confirmation modal only holds a click back, never a request forged elsewhere
    public const string RESTORE_CSRF_TOKEN = 'book_book_restore';
    public const string DELETE_PERMANENTLY_CSRF_TOKEN = 'book_book_delete_permanently';
    public const string DUPLICATE_CSRF_TOKEN = 'book_book_duplicate';
    public const string PUBLISH_VERSION_CSRF_TOKEN = 'book_book_publish_version';

    // The fixed ids of the form tabs, the same in every locale so the guided tours and links can point at them - shared by StripCrudController for the tabs both screens hold
    public const string TAB_INFORMATIONS = 'tab-informations';
    public const string TAB_PAGE = 'tab-page';
    public const string TAB_BLOCKS = 'tab-blocks';

    // What the shared screen of the trash, of the exports and of the copy needs to name this very family (see Trait\TrashableCrudTrait)
    private const string DISPLAY_ROUTE = 'book_display';
    private const string EXPORT_TABLE = 'book_book';
    private const string EXPORT_KIND = BookImportProvider::KIND;
    private const string TRASH_BACK_LABEL = 'label.books';
    private const string TRASH_BACK_ICON = 'fas fa-book';
    private const string FLASH_DUPLICATED = 'flash.book_duplicated';
    private const string FLASH_RESTORED = 'flash.book_restored';
    private const string FLASH_DELETED_PERMANENTLY = 'flash.book_deleted_permanently';

    public function __construct(
        private readonly AdminContextProviderInterface $adminContextProvider,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly BlockMoveRowAttrBuilder $blockMoveRowAttrBuilder,
        private readonly BookCatalogExporter $catalogExporter,
        private readonly BookCustomizationRegistry $customizationRegistry,
        private readonly BookDuplicator $duplicator,
        private readonly BookExportProvider $bookExportProvider,
        private readonly BookMediaMoveRowAttrBuilder $mediaMoveRowAttrBuilder,
        private readonly BookPublicUrlResolver $publicUrlResolver,
        private readonly BookTrashManager $trashManager,
        private readonly BookVersionPublisher $versionPublisher,
        private readonly ConfigServiceInterface $configService,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly RequestStack $requestStack,
        private readonly TranslatorInterface $translator,
        private readonly ?SocialContentStatusProviderInterface $socialStatuses = null,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Book::class;
    }

    // The type SocialBundle files the books under (see UiBundle's SocialStatusCrudTrait)
    private function socialSourceType(): string
    {
        return 'book';
    }

    // No social column on the trash, whose rows no post can hold any more
    private function socialStatusColumnShown(): bool
    {
        return !$this->isTrashView();
    }

    public function configureFields(string $pageName): iterable
    {
        // The very same edit screen, opened on another language: what that language says of this row, and nothing else. A number, a slug, an ISBN, a date and a sales link are the same in every language and are written on the screen the row was written on (see ContentLocaleScreen)
        $contentLocale = Crud::PAGE_EDIT === $pageName ? $this->contentLocale() : null;
        if (null !== $contentLocale) {
            return [...$this->translationFields($contentLocale), ...$this->mediaTranslationFields($contentLocale)];
        }

        $entity = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();
        // The book being edited, null on the "new" screen: its id is carried by the file collections so their rows can be swapped by drag-and-drop (see BookMediaMoveRowAttrBuilder), and its images say which slots are already filled
        $book = $entity instanceof Book ? $entity : null;
        $bookId = $book?->getId();

        return [
            ...$this->informationFields(),
            ...$this->pageFields($book, $bookId),
            ...$this->blockFields($entity),
        ];
    }

    // The "informations" tab: what the book is, who made it, and the series it belongs to
    private function informationFields(): array
    {
        return [
            // Informations
            FormField::addTab(t('label.informations', [], 'book'))
                ->setTabId(self::TAB_INFORMATIONS)
                ->hideOnIndex(),
            IntegerField::new('number')
                ->setLabel(t('label.number', [], 'book'))
                ->setHelp(t('label.number-help', [], 'book')),
            TextField::new('title')
                ->setLabel(t('label.title', [], 'book')),
            SlugField::new('slug')
                ->setLabel(t('label.slug', [], 'book'))
                ->hideOnIndex()
                ->setTargetFieldName('title'),
            // TrixEditorType rather than EasyAdmin's own TextEditorField: its widget is where the rephrase button is wired, EasyAdmin's own rendering through a different form block
            TextareaField::new('summary')
                ->hideOnIndex()
                ->setLabel(t('label.summary', [], 'book'))
                ->setFormType(TrixEditorType::class),
            DateField::new('published')
                ->setLabel(t('label.published', [], 'book')),
            ...$this->socialStatusFields(),
            // The switch is offered on the index too: setting a row aside and putting it back is one click there, where opening the edit screen for it is four
            BooleanField::new('hidden')
                ->setLabel(t('label.hidden', [], 'book'))
                ->setHelp(t('label.hidden-help', [], 'book')),
            // Beside the switch hiding it: whether visitors may report a problem under this book, or as the general setting says
            ReportStateField::new(BookFavoriteItemProvider::OWNER_TYPE),
            AssociationField::new('serie')
                ->setLabel(t('label.serie', [], 'book'))
                ->setFormTypeOptions([
                    'by_reference' => true,
                ])
                ->setCrudController(SerieCrudController::class)
                ->autocomplete(),
            // What the book is about, where the serie above says what it belongs to: as many as it deserves, none being just as valid (see Entity\BookCategory). Hidden from the index, where a row of tags would take the width the title needs
            AssociationField::new('categories')
                ->setLabel(t('label.categories', [], 'book'))
                ->setHelp(t('label.categories-help', [], 'book'))
                ->hideOnIndex()
                ->setFormTypeOptions([
                    'by_reference' => false,
                ])
                ->setCrudController(BookCategoryCrudController::class)
                ->autocomplete(),
            ChoiceField::new('language')
                ->setLabel(t('label.language', [], 'book'))
                ->setTranslatableChoices([
                    'fr' => t('label.french', [], 'book'),
                    'en' => t('label.english', [], 'book'),
                    'es' => t('label.spanish', [], 'book'),
                ]),
            // The age the book is read at, in the form schema.org reads it: the value fills the page's typicalAgeRange as much as the line the informations show (see BookSnippetBuilder)
            TextField::new('age')
                ->setLabel(t('label.age', [], 'book'))
                ->setHelp(t('label.age-help', [], 'book'))
                ->hideOnIndex(),
            AssociationField::new('translationBook')
                ->setLabel(t('label.translations', [], 'book'))
                ->setFormTypeOption('query_builder', fn ($repository) => $repository->createQueryBuilder('s')
                    ->orderBy('s.title', \SortDirection::Ascending))
                ->formatValue(function ($value, $entity) {
                    if (!$value) {
                        return null;
                    }

                    return sprintf('%s (%s)', $value->getTitle(), $value->getLanguage());
                }),
            // The book replacing this one: a newly illustrated, revised or recomposed version comes out as a book of its own, with its ISBN and its page (see Book::$newerVersion) - filled in, this book leaves the catalog and is reached from the one replacing it
            AssociationField::new('newerVersion')
                ->setLabel(t('label.newer_version', [], 'book'))
                ->setHelp(t('label.newer_version-help', [], 'book'))
                ->hideOnIndex()
                ->setFormTypeOption('query_builder', $this->versionQueryBuilder())
                ->formatValue(fn ($value) => $value instanceof Book ? $value->getTitle() : null),
            // The two ends of the same link: it is unique and reads from either side, and filling it here saves opening the other book to say what this one replaces - a single choice over the collection holding it, through the entity's getter and setter (see Book::$previousVersions)
            Field::new('previousVersion')
                ->setLabel(t('label.previous_version', [], 'book'))
                ->setHelp(t('label.previous_version-help', [], 'book'))
                ->hideOnIndex()
                ->setFormType(EntityType::class)
                ->setFormTypeOptions(['class' => Book::class, 'required' => false, 'query_builder' => $this->versionQueryBuilder()])
                ->formatValue(fn ($value) => $value instanceof Book ? $value->getTitle() : null),
            ...$this->dataFields(),
            ...$this->creditFields(),
            // Dates
            DateTimeField::new('creation')
                ->setLabel(t('label.creation', [], 'book'))
                ->hideOnIndex()
                ->setFormTypeOption('disabled', 'disabled'),
            DateTimeField::new('modification')
                ->setLabel(t('label.modification', [], 'book'))
                ->hideOnIndex()
                ->setFormTypeOption('disabled', 'disabled'),
        ];
    }

    // Who made the book, under the "informations" tab: the two the catalog holds in columns of its own, then one row per other part
    private function creditFields(): array
    {
        return [
            // Author and illustrator, picked among the people the site records rather than retyped on each book: the site each is read on travels with them, and a spelling apart no longer makes a second author (see Entity\Contributor). Left empty, a book in a serie credits whoever the serie does (see Book::getEffectiveAuthor())
            FormField::addFieldset(t('label.author', [], 'book'))
                ->hideOnIndex(),
            AssociationField::new('author')
                ->setLabel(t('label.author', [], 'book'))
                ->setHelp(t('label.author-help', [], 'book'))
                ->autocomplete(),

            FormField::addFieldset(t('label.illustrator', [], 'book'))
                ->hideOnIndex(),
            AssociationField::new('illustrator')
                ->setLabel(t('label.illustrator', [], 'book'))
                ->setHelp(t('label.illustrator-help', [], 'book'))
                ->autocomplete(),

            // Everyone else the book credits - the voice that read it, the pen that carried it into another language - one row per part rather than one field per role: a catalog crediting a colourist names it in its own vocabulary and no column is added to it (see BookContributorType)
            FormField::addFieldset(t('label.book_contributors', [], 'book'))
                ->hideOnIndex(),
            CollectionField::new('contributors')
                ->setLabel(false)
                ->setHelp(t('label.book_contributors-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookContributorType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                // The marker laid on the row is what BookGuidedProjectProvider's tour points at, a collection printing no field id of its own
                ->setFormTypeOption('row_attr', ['data-book-contributors' => '1']),
        ];
    }

    // The "page" tab: the very sections a book's page lays out, in the order it prints them (see BookSectionsExtension) - the header it opens on, its videos, its versions, then what comes under them. The images and files the public page is built from, each collection carrying the book's id so its rows can be swapped by drag-and-drop: where a file or a platform is written is where it is read
    private function pageFields(?Book $book, ?int $bookId): array
    {
        return [
            FormField::addTab(t('label.page', [], 'book'))
                ->setTabId(self::TAB_PAGE)
                ->hideOnIndex(),
            ...$this->heroFields($book, $bookId),
            ...$this->gestureFields($book),
            ...$this->editionFields(),
        ];
    }

    // The top of the "page" tab: the header's three images, the flipbook and the pages the slider runs through
    private function heroFields(?Book $book, ?int $bookId): array
    {
        return [
            // Header - three fields rather than one collection asking which of the three a file is: the field it is dropped on is what says so (see Book::addCover() and its two siblings). Each holds one image only, hence allowAdd() closed as soon as it is there (see isEmpty()): a book has one cover, and "Add an item" under the one already laid invited a second nothing would have shown
            FormField::addFieldset(t('label.hero', [], 'book'))
                ->hideOnIndex(),
            CollectionField::new('covers')
                ->setLabel(t('label.cover', [], 'book'))
                ->setHelp(t('label.book_cover-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookCoverType::class)
                ->allowAdd(self::isEmpty($book?->getCovers()))
                ->allowDelete()
                ->setFormTypeOption('by_reference', false),
            CollectionField::new('backCovers')
                ->setLabel(t('label.back_cover', [], 'book'))
                ->setHelp(t('label.back_cover-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookCoverType::class)
                ->allowAdd(self::isEmpty($book?->getBackCovers()))
                ->allowDelete()
                ->setFormTypeOption('by_reference', false),
            CollectionField::new('backgrounds')
                ->setLabel(t('label.background', [], 'book'))
                ->setHelp(t('label.background-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookCoverType::class)
                ->allowAdd(self::isEmpty($book?->getBackgrounds()))
                ->allowDelete()
                ->setFormTypeOption('by_reference', false),
            // The flipbook, between the hero's backdrop and the pages: a video, hence its own row type
            FormField::addFieldset(t('label.flipbook', [], 'book'))
                ->hideOnIndex(),
            CollectionField::new('flipbooks')
                ->setLabel(t('label.flipbook', [], 'book'))
                ->setHelp(t('label.flipbook-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookFlipbookType::class)
                ->allowAdd(self::isEmpty($book?->getFlipbooks()))
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('row_attr', $this->mediaMoveRowAttrBuilder->build($bookId, BookMediaMoveRowAttrBuilder::TARGET_FLIPBOOK)),
            // The pages: what the page runs through a slider, after the hero's backdrop. Named by the verb of its section, like the others: the edit screen reads in the page's order and under the same words (see BookSectionsExtension::book()) - the field itself keeps the name of what is dropped in it, pages
            FormField::addFieldset(t('label.read', [], 'book'))
                ->hideOnIndex(),
            CollectionField::new('pages')
                ->setLabel(t('label.pages', [], 'book'))
                ->setHelp(t('label.pages-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookCoverType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('row_attr', $this->mediaMoveRowAttrBuilder->build($bookId, BookMediaMoveRowAttrBuilder::TARGET_PAGE)),
        ];
    }

    // The gestures of the "page" tab, in the page's order: listen, watch, buy, then the platforms none of them claims
    private function gestureFields(?Book $book): array
    {
        return [
            // "Listen" - the book's recording and the apps it is followed on, in the page's order. The files themselves are the book's audio medias: they belong to the book and not to its audio edition, which only says the ISBN it comes out under
            FormField::addFieldset(t('label.podcasts', [], 'book'))
                ->hideOnIndex(),
            CollectionField::new('audios')
                ->setLabel(t('label.media', [], 'book'))
                ->setHelp(t('label.audios-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookMediaType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('row_attr', ['data-book-audios' => '1']),
            // The pages' timecodes, beside the recording they are set on: one file, which turns the pages along the voice on the listening page (see ListenController)
            CollectionField::new('cueFiles')
                ->setLabel(t('label.media_cues', [], 'book'))
                ->setHelp(t('label.cues-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookCuesType::class)
                ->allowAdd(self::isEmpty($book?->getCueFiles()))
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('row_attr', ['data-book-cues' => '1']),
            CollectionField::new('listenLinks')
                ->setLabel(t('label.links', [], 'book'))
                ->setHelp(t('label.listen_links-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookLinkType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false),
            // "Watch" - the same section of the page. Like the collections following it, each is alone of its kind in its fieldset
            FormField::addFieldset(t('label.watch', [], 'book'))
                ->hideOnIndex(),
            // Marked on its row for BookGuidedProjectProvider's tour, a collection printing no field id of its own
            CollectionField::new('videos')
                ->setLabel(t('label.videos', [], 'book'))
                ->setHelp(t('label.videos-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookVideoType::class)
                ->setFormTypeOption('row_attr', ['data-book-videos' => '1']),
            // The picture an app shows before the video is played: one, like the header's three
            CollectionField::new('videoCovers')
                ->setLabel(t('label.media_video_cover', [], 'book'))
                ->setHelp(t('label.video_cover-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookCoverType::class)
                ->allowAdd(self::isEmpty($book?->getVideoCovers()))
                ->allowDelete()
                ->setFormTypeOption('by_reference', false),
            CollectionField::new('watchLinks')
                ->setLabel(t('label.links', [], 'book'))
                ->setHelp(t('label.watch_links-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookLinkType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false),
            // "Buy" - the bookshops and the site's own shop, after the crowdfunding as on the page: a book is helped out before the one already out is bought
            FormField::addFieldset(t('label.buy', [], 'book'))
                ->hideOnIndex(),
            CollectionField::new('buyLinks')
                ->setLabel(false)
                ->setHelp(t('label.buy_links-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookLinkType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false),
            // The safety net: a platform kind a site declared itself belongs to none of the three gestures above, and its row would open nowhere (see Book::getOtherLinks()). The fieldset is only written when such a row exists
            ...($book?->getOtherLinks()->isEmpty() ?? true ? [] : [
                FormField::addFieldset(t('label.links', [], 'book'))
                    ->hideOnIndex(),
                CollectionField::new('otherLinks')
                    ->setLabel(false)
                    ->setHelp(t('label.other_links-help', [], 'book'))
                    ->hideOnIndex()
                    ->setEntryType(BookLinkType::class)
                    ->allowAdd()
                    ->allowDelete()
                    ->setFormTypeOption('by_reference', false),
            ]),
        ];
    }

    // The bottom of the "page" tab: the editions, then what the page adds under them, down to the crowdfunding block
    private function editionFields(): array
    {
        return [
            // Editions - what the book comes out under and nothing more: the ISBN, the size, the pagination, the date. Its files and its platforms belong to the book, under the gesture they serve (see BookEditionType). Another version of the text is no edition: it is a book apart, named above by "Replaced by"
            FormField::addFieldset(t('label.editions', [], 'book'))
                ->hideOnIndex(),
            // The marker laid on the row is what BookGuidedProjectProvider's tour points at, a collection printing no field id of its own. Labelled by the fieldset it is alone in, which would otherwise print the same word twice
            CollectionField::new('editions')
                ->setLabel(false)
                ->setHelp(t('label.editions-help', [], 'book'))
                ->hideOnIndex()
                ->setEntryType(BookEditionType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('row_attr', ['data-book-editions' => '1']),
            // Presse management
            FormField::addFieldset(t('label.presse', [], 'book'))
                ->hideOnIndex(),
            CollectionField::new('presses')
                ->setLabel(false)
                ->hideOnIndex()
                ->setEntryType(BookPresseType::class),
            // Marketing management
            FormField::addFieldset(t('label.marketing', [], 'book'))
                ->hideOnIndex(),
            CollectionField::new('marketings')
                ->setLabel(false)
                ->hideOnIndex()
                ->setEntryType(BookMarketingType::class),
            // Documents a reader prints from the book's page
            FormField::addFieldset(t('label.printables', [], 'book'))
                ->hideOnIndex(),
            CollectionField::new('printables')
                ->setLabel(false)
                ->hideOnIndex()
                ->setEntryType(BookPrintableType::class)
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('row_attr', ['data-book-printables' => '1']),
            // Drawings a child colours on screen, in an app or a page cutting them into zones
            FormField::addFieldset(t('label.colorings', [], 'book'))
                ->setHelp(t('label.colorings-help', [], 'book'))
                ->hideOnIndex(),
            CollectionField::new('colorings')
                ->setLabel(false)
                ->hideOnIndex()
                ->setEntryType(BookColoringType::class)
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('row_attr', ['data-book-colorings' => '1']),

            // Blocks. Crowdfunding
            FormField::addFieldset(t('label.crowdfunding', [], 'book'))
                ->hideOnIndex(),
            // The address the campaign is pledged on, which is what Book:Crowdfunding turns into its "support" button - a plain text field here would let a button be built on something that is not a link
            UrlField::new('crowdfunding')
                ->setLabel(t('label.crowdfunding', [], 'book'))
                ->hideOnIndex(),
            DateField::new('crowdfundingEndDate')
                ->setLabel(t('label.crowdfunding_end_date', [], 'book'))
                ->hideOnIndex(),
        ];
    }

    // The "blocks" tab: what an admin composes the rest of the page with
    private function blockFields(mixed $entity): array
    {
        return [
            FormField::addTab(t('label.blocks', [], 'book'))
                ->setTabId(self::TAB_BLOCKS)
                ->hideOnIndex(),
            CollectionField::new('blocks')
                ->setLabel(false)
                ->hideOnIndex()
                // Same reasoning as StripCrudController: CollectionField's "col-md-8 col-xxl-7" default leaves a nested block editor working in 7/12 of the row
                ->setColumns('col-12')
                ->setEntryType(BlockType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('row_attr', $this->blockMoveRowAttrBuilder->build(BookBlockOwnerResolver::TYPE_BOOK, $entity instanceof Book ? $entity->getId() : null)),
        ];
    }

    // Is an image slot still free? Read on the row as it stands in database: the "Add" link comes back on saving a removal, not on the click of the trash - laying another file on the existing row stays the gesture replacing an image
    /** @param Collection<int, mixed>|null $medias */
    private static function isEmpty(?Collection $medias): bool
    {
        return null === $medias || $medias->isEmpty();
    }

    // What this site adds to a book and no other site has, rendered from the form type it declares - a site declaring none gets no field at all (see c975L\BookBundle\Contract\BookCustomizationProviderInterface)
    /** @return list<BookDataField> */
    private function dataFields(): array
    {
        $formType = $this->customizationRegistry->getDataFormType();

        if (null === $formType) {
            return [];
        }

        return [
            BookDataField::new('data', t('label.data', [], 'book'))
                ->setFormType($formType),
        ];
    }

    // The books a version field offers: neither those of the trash nor the one being edited - choosing oneself closes the loop and drops the book out of the catalog with no version link shown at all
    private function versionQueryBuilder(): callable
    {
        $book = $this->getContext()?->getEntity()?->getInstance();
        $id = $book instanceof Book ? $book->getId() : null;

        return function ($repository) use ($id) {
            $queryBuilder = $repository->createQueryBuilder('v')
                ->andWhere('v.isDeleted = false')
                ->orderBy('v.title', \SortDirection::Ascending);

            // Nothing to exclude on the creation screen: the book has no identity yet
            if (null !== $id) {
                $queryBuilder
                    ->andWhere('v.id != :self')
                    ->setParameter('self', $id);
            }

            return $queryBuilder;
        };
    }

    // What the index shows of each book read with it, rather than one query per row as each is drawn
    #[\Override]
    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $queryBuilder = $this->trashableIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);
        $alias = $queryBuilder->getRootAliases()[0];

        return $queryBuilder
            ->leftJoin(sprintf('%s.serie', $alias), 'indexSerie')
            ->leftJoin(sprintf('%s.translationBook', $alias), 'indexTranslation')
            ->leftJoin(sprintf('%s.author', $alias), 'indexAuthor')
            ->leftJoin(sprintf('%s.illustrator', $alias), 'indexIllustrator')
            ->addSelect('indexSerie', 'indexTranslation', 'indexAuthor', 'indexIllustrator');
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            // Named in the editor's own language: with no label, EasyAdmin falls back on the class name and prints "Product", "Créer Product"
            ->setEntityLabelInSingular(t('label.book', [], 'book'))
            ->setEntityLabelInPlural(t('label.books', [], 'book'))
            // Titled "Trash" over the trash rather than "Books" (see Trait\TrashableCrudTrait::indexPageTitle())
            ->setPageTitle(Crud::PAGE_INDEX, $this->indexPageTitle())
            // The volume number is what a catalog is read by, the latest published first - a book carrying none (a standalone title) sorts last
            ->setDefaultSort(['number' => 'DESC'])
            ->addFormTheme('@c975LBook/management/book_crud_form_theme.html.twig')
            ->overrideTemplate('crud/index', '@c975LBook/management/book_crud_index.html.twig')
            ->overrideTemplate('crud/edit', '@c975LBook/management/book_crud_edit.html.twig')
            ->overrideTemplate('crud/new', '@c975LBook/management/book_crud_new.html.twig')
            ->setEntityPermission($this->configService->get('site-role-editor'))
        ;
    }

    // The versions gesture beside the copy one, and they are not the same: duplicating makes two identical, independent books, publishing a new version sets aside what came out so far and leaves the book - its address, its ratings, its translations - free to take the new text
    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        $publishVersion = Action::new('publishVersion', t('action.publish_new_version', [], 'book'), 'fa fa-code-branch')
            ->linkToUrl(fn (Book $book): string => $this->publishVersionUrl($book))
            ->renderAsForm()
            // A book already replaced is not replaced a second time: the version replacing it is what comes in versions in its turn, so a third version chains onto the second
            ->displayIf(static fn (Book $book): bool => !$book->isDeleted() && !$book->getNewerVersion() instanceof Book)
            ->askConfirmation(t('confirm.publish_new_version', [], 'book'));

        // The same button, greyed, for the books that cannot come in versions any more: removing it would shift the row of icons from one line to the next, and a moving column reads worse than a grey button
        $publishVersionDone = Action::new('publishVersionDone', t('action.publish_new_version', [], 'book'), 'fa fa-code-branch')
            ->linkToUrl(static fn (Book $book): string => '#')
            ->displayIf(static fn (Book $book): bool => !$book->isDeleted() && $book->getNewerVersion() instanceof Book)
            ->setHtmlAttributes(['aria-disabled' => 'true', 'tabindex' => '-1'])
            ->addCssClass('disabled');

        $disabledTitle = $this->translator->trans('action.publish_new_version_disabled', [], 'book');

        // Every drawing of the book, those not out yet included, for whoever edits them to check before their day: shown on every row, telling a book holding none apart would cost a query per row
        $previewColorings = Action::new('previewColorings', t('action.preview_colorings', [], 'book'), 'fa fa-palette')
            ->linkToUrl(fn (Book $book): string => $this->generateUrl(BookColoringsPreviewController::ROUTE, ['id' => $book->getId()]))
            ->displayIf(static fn (Book $book): bool => !$book->isDeleted());
        $previewTitle = $this->translator->trans('action.preview_colorings', [], 'book');

        // Added before the trait configures: it is what lays out the index row, and reorder() refuses an action it does not know yet (see extraIndexActions())
        $actions = $actions
            ->add(Crud::PAGE_INDEX, $publishVersion)
            ->add(Crud::PAGE_EDIT, $publishVersion)
            ->add(Crud::PAGE_INDEX, $publishVersionDone)
            ->add(Crud::PAGE_EDIT, $publishVersionDone)
            ->add(Crud::PAGE_INDEX, $previewColorings)
            ->add(Crud::PAGE_EDIT, $previewColorings)
        ;

        return $this->trashableActions($actions)
            ->update(Crud::PAGE_INDEX, 'publishVersion', fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action,
                $this->translator->trans('action.publish_new_version', [], 'book'),
            ))
            ->update(Crud::PAGE_INDEX, 'publishVersionDone', fn (Action $action) => EasyAdminActionHelper::toIconOnly($action, $disabledTitle))
            ->update(Crud::PAGE_EDIT, 'publishVersionDone', fn (Action $action) => $action->setHtmlAttributes([
                'aria-disabled' => 'true',
                'tabindex' => '-1',
                'title' => $disabledTitle,
            ]))
            ->update(Crud::PAGE_INDEX, 'previewColorings', static fn (Action $action) => EasyAdminActionHelper::toIconOnly($action, $previewTitle))
            ->update(Crud::PAGE_EDIT, 'previewColorings', static fn (Action $action) => EasyAdminActionHelper::toIconOnly($action, $previewTitle))
            ->setPermission('previewColorings', $this->configService->get('site-role-editor'))
            ->setPermission('publishVersion', $this->configService->get('site-role-editor'))
            ->setPermission('publishVersionDone', $this->configService->get('site-role-editor'))
        ;
    }

    // The two faces of the versions gesture keep their column between the copy and the trash - only one of the two shows per row - and the preview of the drawings follows them. No #[\Override]: the redefined method comes from a trait, which PHP considers declared in this very class
    protected function extraIndexActions(): array
    {
        return ['publishVersion', 'publishVersionDone', 'previewColorings'];
    }

    // Sets aside what the book published so far: a twin book is born, takes the released editions with their files and their platforms, and names this one as the version replacing it. The book itself does not move address - it is the one outside links carry and it must lead to the most recent text - and starts again with editions to fill (see BookVersionPublisher)
    #[AdminRoute('/{entityId}/publish-version', options: ['methods' => ['POST']])]
    public function publishVersion(AdminContext $context, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-editor'));

        if (!$this->isCsrfTokenValid(self::PUBLISH_VERSION_CSRF_TOKEN, $request->query->getString('token'))) {
            return $this->redirect($this->bookIndexUrl());
        }

        $book = $context->getEntity()->getInstance();

        if (!$book instanceof Book || $book->getNewerVersion() instanceof Book) {
            $this->addFlash('warning', $this->translator->trans('flash.version_already_published', [], 'book'));

            return $this->redirect($this->bookIndexUrl());
        }

        $title = $this->versionPublisher->setAside($book, $this->translator->trans('label.previous_version_suffix', [], 'book'));

        $this->addFlash('success', $this->translator->trans('flash.version_published', ['%title%' => $title], 'book'));

        return $this->redirect(
            $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::EDIT)
                ->setEntityId($book->getId())
                ->generateUrl()
        );
    }

    // The button's address, its csrf token in the request: the button posts it, a GET writing nothing
    private function publishVersionUrl(Book $book): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction('publishVersion')
            ->setEntityId($book->getId())
            ->set('token', $this->csrfTokenManager->getToken(self::PUBLISH_VERSION_CSRF_TOKEN)->getValue())
            ->generateUrl();
    }

    // The catalog, where a refused action comes back
    private function bookIndexUrl(): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl();
    }

    // The titles printed under a book's press cuttings, promotional visuals, documents to print and drawings to colour, through the types they are always edited with - neither "+" nor bin, a file taken away there leaving every language at once
    /** @return list<FieldInterface> */
    private function mediaTranslationFields(string $locale): array
    {
        $fields = [];
        foreach (['presses' => [BookPresseType::class, 'label.presse'], 'marketings' => [BookMarketingType::class, 'label.marketing'], 'printables' => [BookPrintableType::class, 'label.printables'], 'colorings' => [BookColoringType::class, 'label.colorings']] as $property => [$entryType, $label]) {
            $fields[] = FormField::addFieldset(t($label, [], 'book'));
            $fields[] = CollectionField::new($property)
                ->setLabel(false)
                ->setEntryType($entryType)
                ->allowAdd(false)
                ->allowDelete(false)
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('entry_options.translation_locale', $locale);
        }

        return $fields;
    }

    protected function duplicateEntity(mixed $entity): object
    {
        return $this->duplicator->duplicateBook($entity);
    }

    protected function serializeSelection(array $ids): array
    {
        return $this->bookExportProvider->serializeIds($ids);
    }
}
