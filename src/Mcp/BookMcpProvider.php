<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Mcp;

use c975L\BookBundle\Command\BookPublishCommand;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Repository\SerieRepository;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Mcp\McpTool;
use c975L\ConfigBundle\Mcp\McpToolProviderInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\String\Slugger\AsciiSlugger;

// The catalog's books on the site's MCP endpoint, for an account that edits them on the back office: listed, read, a draft added and its card written, publishing left to a human
class BookMcpProvider implements McpToolProviderInterface
{
    // Books a list gives at most
    public const int LIMIT = 50;

    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly SerieRepository $serieRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ConfigServiceInterface $configService,
        private readonly Security $security,
        private readonly ClockInterface $clock,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        private readonly SerieTools $serieTools,
        private readonly ContributorTools $contributorTools,
        private readonly CharacterTools $characterTools,
        private readonly StripTools $stripTools,
        private readonly CategoryTools $categoryTools,
        private readonly TranslationTools $translationTools,
        private readonly CatalogAdminTools $adminTools,
        private readonly BookDetailTools $detailTools,
    ) {
    }

    public function getMcpKey(): string
    {
        return 'book';
    }

    public function getMcpInstructions(): string
    {
        return 'Books are the catalog of the site, grouped in series and categories, crediting people (contributors); strip series hold planches showing characters. A book, a planche, a serie, a person or a category added by an agent is hidden or a draft, without a publication day. Publishing, showing, hiding, the trash and deleting are an administrator\'s, by the book_publish, book_visibility, book_trash, book_restore and book_purge tools; a row in the trash answers 410 until restored or removed for good. An edit of a row the site already shows appears there at once. The texts of a row in the other languages of the site are read and written by book_translation and book_translate, an empty text falling back on the source. Pictures and files are uploaded from the back office.';
    }

    public function getMcpTools(): iterable
    {
        yield new McpTool('book_list', 'Books', 'The books whose title holds the search words, every book without them, drafts included, the latest first.', $this->list(...));
        yield new McpTool('book_get', 'Book', 'A book: title, summary, number, serie and its id, language, the book it translates, publication day (none for a draft) and the day a new version waits for, if any.', $this->get(...));
        yield new McpTool('book_create', 'Add a draft book', 'Adds a book as a draft, with its title and optionally its summary, number, language, serie and the book it translates, the two then linked both ways.', $this->create(...), true);
        yield new McpTool('book_edit', 'Write a book', 'Changes only the title, summary, number, language, serie or book it translates given of a book, seen at once when the site already shows it.', $this->edit(...), true);
        yield new McpTool('book_details', 'Book sheet', 'The rest of a book\'s sheet: age, author, illustrator, categories, credits, links, editions, videos, crowdfunding and the book it is a new version of, with the roles, link kinds, edition kinds and channels the site offers.', $this->detailTools->get(...));
        yield new McpTool('book_details_edit', 'Write a book sheet', 'Changes only the age, author, illustrator, crowdfunding url and last day, or the book it is a new version of given (an administrator\'s, the older one leaving the catalog), 0 or an empty text clearing it.', $this->detailTools->edit(...), true);
        yield new McpTool('book_credits', 'Credits', 'Replaces every credit of a book by those given, in their order: each a person (contributor id) and the role they took.', $this->detailTools->credits(...), true);
        yield new McpTool('book_links', 'Links', 'Replaces every link of a book by those given, in their order: each a platform kind and its url.', $this->detailTools->links(...), true);
        yield new McpTool('book_edition_save', 'Save an edition', 'Adds an edition to a book, or changes the one named in what is given only: kind, ISBN, pages, format; its price in cents, channels, out of print and the Apple Books vendor id (for a book created on Apple\'s own site, an empty text clearing it), which decide what the shop and the stores sell, an administrator\'s. Its files are uploaded on the back office; the edition read back tells when Apple Books last took them.', $this->detailTools->saveEdition(...), true);
        yield new McpTool('book_video_save', 'Save a video', 'Adds a video to a book, or changes the one named: the address of its player, its title and the day it went online. A film uploaded as a file is a video too: give its address on its id, an added one would show twice.', $this->detailTools->saveVideo(...), true);
        yield new McpTool('book_part_delete', 'Delete an edition or a video', 'For an administrator: deletes an edition of a book, its files with it, or a video.', $this->detailTools->delete(...), true, true);
        yield new McpTool('book_serie_list', 'Series', 'The series whose title holds the search words, every serie without them, hidden ones included.', $this->serieTools->list(...));
        yield new McpTool('book_serie_get', 'Serie', 'A serie: title, kind (book or strip), language, summary, author and illustrator ids, position, how many books and planches it holds, and the path of its flyer (a PDF laid on the back office), null when it has none.', $this->serieTools->get(...));
        yield new McpTool('book_serie_create', 'Add a hidden serie', 'Adds a serie, hidden until an administrator shows it, with its title and optionally its summary, kind, language, author, illustrator and position.', $this->serieTools->create(...), true);
        yield new McpTool('book_serie_edit', 'Write a serie', 'Changes only the title, summary, kind, language, author, illustrator or position given of a serie, seen at once when the site already shows it.', $this->serieTools->edit(...), true);
        yield new McpTool('book_contributor_list', 'People', 'The people the catalog credits whose name holds the search words, every one without them, hidden ones included.', $this->contributorTools->list(...));
        yield new McpTool('book_contributor_get', 'Person', 'A person: name, presentation, website, position, and the ids of the books and series crediting them.', $this->contributorTools->get(...));
        yield new McpTool('book_contributor_create', 'Add a hidden person', 'Adds a person, hidden until an administrator shows them, with their name and optionally their presentation, website and position.', $this->contributorTools->create(...), true);
        yield new McpTool('book_contributor_edit', 'Write a person', 'Changes only the name, presentation, website or position given of a person, seen at once when the site already shows them.', $this->contributorTools->edit(...), true);
        yield new McpTool('book_character_list', 'Characters', 'The characters whose name holds the search words, of one serie or of all.', $this->characterTools->list(...));
        yield new McpTool('book_character_get', 'Character', 'A character: name, serie, group, presentation, position and how many planches show it.', $this->characterTools->get(...));
        yield new McpTool('book_character_create', 'Add a character', 'Adds a character to a serie, with its name and optionally its presentation, group and position, seen at once on the serie.', $this->characterTools->create(...), true);
        yield new McpTool('book_character_edit', 'Write a character', 'Changes only the name, serie, presentation, group or position given of a character, seen at once.', $this->characterTools->edit(...), true);
        yield new McpTool('book_strip_list', 'Planches', 'The planches whose title holds the search words, of one serie or of all, hidden ones and drafts included.', $this->stripTools->list(...));
        yield new McpTool('book_strip_get', 'Planche', 'A planche: title, number, serie, summary, source url, characters, whether it is hidden and its publication day.', $this->stripTools->get(...));
        yield new McpTool('book_strip_create', 'Add a hidden planche', 'Adds a planche to a strip serie, hidden and without a day until an administrator publishes it, with its title and optionally its number, summary, source and characters.', $this->stripTools->create(...), true);
        yield new McpTool('book_strip_edit', 'Write a planche', 'Changes only the title, serie, number, summary, source or characters given of a planche, the characters given, of its serie, replacing the others.', $this->stripTools->edit(...), true);
        yield new McpTool('book_category_list', 'Categories', 'The categories whose title holds the search words, every one without them, hidden ones included.', $this->categoryTools->list(...));
        yield new McpTool('book_category_get', 'Category', 'A category: title, summary, subject codes by scheme, position and the ids of its books.', $this->categoryTools->get(...));
        yield new McpTool('book_category_create', 'Add a hidden category', 'Adds a category, hidden until an administrator shows it, with its title and optionally its summary, subject codes, books and position.', $this->categoryTools->create(...), true);
        yield new McpTool('book_category_edit', 'Write a category', 'Changes only the title, summary, subject codes, books or position given of a category, the books given replacing the others.', $this->categoryTools->edit(...), true);
        yield new McpTool('book_settings_get', 'Catalog page', 'The intro of the catalog page.', $this->categoryTools->settings(...));
        yield new McpTool('book_settings_edit', 'Write the catalog page', 'Writes the intro of the catalog page, seen at once, empty to clear it.', $this->categoryTools->editSettings(...), true);
        yield new McpTool('book_translation', 'Translations', 'The texts of a book, serie, person, character, planche, category or of the catalog page in each other language of the site, with the texts they were written in.', $this->translationTools->get(...));
        yield new McpTool('book_translate', 'Translate', 'Writes the texts of a row in one other language of the site, only the fields given, an empty one falling back on the source text, seen at once.', $this->translationTools->write(...), true);
        yield new McpTool('book_publish', 'Publish', 'For an administrator: gives a book or a planche its publication day, today or later, an empty day taking it back to a draft.', $this->adminTools->publish(...), true);
        yield new McpTool('book_visibility', 'Show or hide', 'For an administrator: shows a book, serie, person, planche or category on the site or hides it, a serie or a person still showing something staying shown.', $this->adminTools->visibility(...), true);
        yield new McpTool('book_trashed', 'Trash', 'For an administrator: the rows of a family waiting in the trash.', $this->adminTools->trashed(...));
        yield new McpTool('book_trash', 'Put in the trash', 'For an administrator: puts a book, serie, person, planche or category in the trash, its page answering 410 until restored; deletes a character outright. A serie or a person still holding books is refused.', $this->adminTools->trash(...), true, true);
        yield new McpTool('book_restore', 'Restore', 'For an administrator: brings a row of the trash back to the site as it left it.', $this->adminTools->restore(...), true);
        yield new McpTool('book_purge', 'Delete for good', 'For an administrator: removes a row of the trash for good, its page answering 410 for good.', $this->adminTools->purge(...), true, true);
    }

    // The books whose title holds the words, every one without them, the trash left aside
    /**
     * @param ?string $search words looked for in the titles
     *
     * @return list<array{id: ?int, title: ?string, number: ?int, serie: ?string, language: ?string, published: ?string}>
     */
    public function list(?string $search = null): array
    {
        $this->guard();
        $builder = $this->bookRepository->createQueryBuilder('b')
            ->andWhere('b.isDeleted = false')
            ->orderBy('b.creation', \SortDirection::Descending)
            ->setMaxResults(self::LIMIT);
        if ('' !== trim((string) $search)) {
            $builder->andWhere('b.title LIKE :words')->setParameter('words', '%' . addcslashes(trim((string) $search), '%_') . '%');
        }

        return array_map($this->summary(...), $builder->getQuery()->getResult());
    }

    // A book with its summary
    /**
     * @param int $book id of the book
     *
     * @return array{id: ?int, title: ?string, number: ?int, serie: ?string, language: ?string, published: ?string, slug: ?string, summary: ?string, serieId: ?int, translates: ?int, newVersionOn: ?string}
     */
    public function get(int $book): array
    {
        $found = $this->found($book);

        return [...$this->summary($found), 'slug' => $found->getSlug(), 'summary' => $found->getSummary(), 'serieId' => $found->getSerie()?->getId(), 'translates' => $found->getTranslationBook()?->getId(), 'newVersionOn' => $this->newVersionOn($found)];
    }

    // The day a new version of the book waits for under BookPublishCommand::VERSIONS_DIRECTORY, null when none waits
    private function newVersionOn(Book $book): ?string
    {
        $path = $this->projectDir . '/' . BookPublishCommand::VERSIONS_DIRECTORY . '/' . $book->getSlug() . '/manifest.json';
        $day = is_file($path) ? (json_decode((string) file_get_contents($path), true)['published'] ?? null) : null;

        return \is_string($day) ? $day : null;
    }

    // A draft book added, its slug made from its title and kept unique by a number, placed in the catalog by what is given
    /**
     * @param string  $title      title of the book
     * @param ?string $summary    its summary, html allowed
     * @param ?int    $number     its number, the rank in its serie
     * @param ?string $language   the language it is written in: fr, en, es, it, no, pt, sv, nl, de, fi, da, pl, el, ro, cs, sk, hu, bg, hr, sl, et, lv, lt or is
     * @param ?int    $serie      id of its serie
     * @param ?int    $translates id of the book it translates, linked both ways
     *
     * @return array{id: ?int, slug: ?string}
     */
    public function create(string $title, ?string $summary = null, ?int $number = null, ?string $language = null, ?int $serie = null, ?int $translates = null): array
    {
        $this->guard();
        $title = mb_substr(trim($title), 0, 100);
        if ('' === $title) {
            throw new ToolCallException('The title is empty.');
        }
        $this->checkLanguage($language);
        $source = null !== $translates ? $this->found($translates) : null;
        $now = $this->clock->now();
        $book = new Book()
            ->setTitle($title)
            ->setSlug($this->slug($title))
            ->setSummary('' === trim((string) $summary) ? null : trim((string) $summary))
            ->setCreation($now)
            ->setModification($now)
            ->setUser($this->currentUser());
        $this->place($book, $number, $language, null !== $serie ? $this->serie($serie) : null, $source);
        $this->entityManager->persist($book);
        $this->entityManager->flush();

        return ['id' => $book->getId(), 'slug' => $book->getSlug()];
    }

    // A book's title, summary, number, language, serie or translation changed, only those given, an empty summary clearing it, the account named as its last editor as on the back office
    /**
     * @param int     $book       id of the book
     * @param ?string $title      new title
     * @param ?string $summary    new summary, html allowed, empty to clear it
     * @param ?int    $number     new number, the rank in its serie
     * @param ?string $language   new language: fr, en, es, it, no, pt, sv, nl, de, fi, da, pl, el, ro, cs, sk, hu, bg, hr, sl, et, lv, lt or is
     * @param ?int    $serie      id of its new serie
     * @param ?int    $translates id of the book it translates, linked both ways
     *
     * @return array{id: ?int}
     */
    public function edit(int $book, ?string $title = null, ?string $summary = null, ?int $number = null, ?string $language = null, ?int $serie = null, ?int $translates = null): array
    {
        $found = $this->found($book);
        $this->checkLanguage($language);
        if ($translates === $book) {
            throw new ToolCallException('A book does not translate itself.');
        }
        $source = null !== $translates ? $this->found($translates) : null;
        if ('' !== trim((string) $title)) {
            $found->setTitle(mb_substr(trim((string) $title), 0, 100));
        }
        if (null !== $summary) {
            $found->setSummary('' === trim($summary) ? null : trim($summary));
        }
        $this->place($found, $number, $language, null !== $serie ? $this->serie($serie) : null, $source);
        $found->setModification($this->clock->now())->setUser($this->currentUser());
        $this->entityManager->flush();

        return ['id' => $found->getId()];
    }

    // The number, language, serie and translation given set on the book, those not given left as they were
    private function place(Book $book, ?int $number, ?string $language, ?Serie $serie, ?Book $source): void
    {
        $book
            ->setNumber($number ?? $book->getNumber())
            ->setLanguage($language ?? $book->getLanguage())
            ->setSerie($serie ?? $book->getSerie());
        if (null !== $source) {
            $book->translates($source);
        }
    }

    // A language the back office does not offer refused
    private function checkLanguage(?string $language): void
    {
        if (null !== $language && !\in_array($language, Book::LANGUAGES, true)) {
            throw new ToolCallException(sprintf('The language is one of %s.', implode(', ', Book::LANGUAGES)));
        }
    }

    // The catalog is the editor's business, as on the back office
    private function guard(): void
    {
        if (!$this->security->isGranted((string) $this->configService->get('site-role-editor'))) {
            throw new ToolCallException('This account may not work on the books.');
        }
    }

    // The token's account, when the application's User entity implements the c975L one
    private function currentUser(): ?UserInterface
    {
        $user = $this->security->getUser();

        return $user instanceof UserInterface ? $user : null;
    }

    // A book by its id, one in the trash answering as unknown
    private function found(int $id): Book
    {
        $this->guard();
        $book = $this->bookRepository->find($id);
        if (!$book instanceof Book || $book->isDeleted()) {
            throw new ToolCallException(sprintf('No book %d.', $id));
        }

        return $book;
    }

    // A serie by its id, one in the trash answering as unknown
    private function serie(int $id): Serie
    {
        $serie = $this->serieRepository->find($id);
        if (!$serie instanceof Serie || $serie->isDeleted()) {
            throw new ToolCallException(sprintf('No serie %d.', $id));
        }

        return $serie;
    }

    // A book in a list
    /** @return array{id: ?int, title: ?string, number: ?int, serie: ?string, language: ?string, published: ?string} */
    private function summary(Book $book): array
    {
        return [
            'id' => $book->getId(),
            'title' => $book->getTitle(),
            'number' => $book->getNumber(),
            'serie' => $book->getSerie()?->getTitle(),
            'language' => $book->getLanguage(),
            'published' => $book->getPublished()?->format('Y-m-d'),
        ];
    }

    // A slug from the title, a number added while another book holds it
    private function slug(string $title): string
    {
        $base = mb_substr(strtolower(new AsciiSlugger()->slug($title)->toString()), 0, 90);
        $root = '' === $base ? 'book' : $base;
        $slug = $root;
        $number = 2;
        while (null !== $this->bookRepository->findOneBy(['slug' => $slug])) {
            $slug = $root . '-' . $number++;
        }

        return $slug;
    }
}
