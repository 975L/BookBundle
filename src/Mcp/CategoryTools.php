<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Mcp;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Entity\BookSettings;
use c975L\BookBundle\Enum\BookSubjectScheme;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The categories grouping the books and the catalog page's own intro, for an editor: listed, read, added hidden and written, showing one left to an administrator
class CategoryTools
{
    public function __construct(
        private readonly CatalogRows $rows,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // The categories whose title holds the words, every one without them
    /**
     * @param ?string $search words looked for in the titles
     *
     * @return list<array{id: ?int, title: ?string, hidden: bool, books: int}>
     */
    public function list(?string $search = null): array
    {
        $this->rows->editor();

        return array_map(self::summary(...), $this->rows->search(BookCategory::class, 'title', $search));
    }

    // A category with its summary, subject codes and books
    /**
     * @param int $category id of the category
     *
     * @return array{id: ?int, title: ?string, hidden: bool, books: list<?int>, slug: ?string, position: int, summary: ?string, codes: array<string, string>}
     */
    public function get(int $category): array
    {
        $this->rows->editor();
        $found = $this->rows->find(BookCategory::class, $category);

        return [...self::summary($found), 'books' => array_values(array_map(static fn (Book $book): ?int => $book->getId(), $found->getBooks()->toArray())), 'slug' => $found->getSlug(), 'position' => $found->getPosition(), 'summary' => $found->getUntranslated('summary'), 'codes' => $found->getCodes()];
    }

    // A category added hidden, its slug made from its title and kept unique
    /**
     * @param string                 $title    title of the category
     * @param ?string                $summary  its summary, html allowed
     * @param ?array<string, string> $codes    its subject codes by scheme: clil, thema, bisac
     * @param ?list<int>             $books    ids of the books it groups
     * @param ?int                   $position its rank among the categories
     *
     * @return array{id: ?int, slug: ?string}
     */
    public function create(string $title, ?string $summary = null, ?array $codes = null, ?array $books = null, ?int $position = null): array
    {
        $this->rows->editor();
        $text = CatalogRows::name($title, 100, 'title');
        $category = new BookCategory()->setTitle($text)->setSlug($this->rows->slug(BookCategory::class, $text, 100))->setHidden(true);
        $this->fill($category, $summary, $codes, $books, $position);
        $this->rows->create($category);

        return ['id' => $category->getId(), 'slug' => $category->getSlug()];
    }

    // A category's title, summary, codes, books or position changed, only those given, the books given replacing the others
    /**
     * @param int                    $category id of the category
     * @param ?string                $title    new title
     * @param ?string                $summary  new summary, html allowed, empty to clear it
     * @param ?array<string, string> $codes    every subject code by scheme: clil, thema, bisac
     * @param ?list<int>             $books    ids of every book it groups, an empty list for none
     * @param ?int                   $position its rank among the categories
     *
     * @return array{id: ?int}
     */
    public function edit(int $category, ?string $title = null, ?string $summary = null, ?array $codes = null, ?array $books = null, ?int $position = null): array
    {
        $this->rows->editor();
        $found = $this->rows->find(BookCategory::class, $category);
        if (null !== CatalogRows::text($title)) {
            $found->setTitle(CatalogRows::name((string) $title, 100, 'title'));
        }
        $this->fill($found, $summary, $codes, $books, $position);
        $this->rows->save($found);

        return ['id' => $found->getId()];
    }

    // The intro of the catalog page
    /** @return array{intro: ?string} */
    public function settings(): array
    {
        $this->rows->editor();

        return ['intro' => $this->bookSettings()->getUntranslated('intro')];
    }

    // The intro of the catalog page written, empty to clear it
    /**
     * @param string $intro the intro, html allowed
     *
     * @return array{intro: ?string}
     */
    public function editSettings(string $intro): array
    {
        $this->rows->editor();
        $settings = $this->bookSettings()->setIntro(CatalogRows::text($intro));
        if (null === $settings->getId()) {
            $this->entityManager->persist($settings);
        }
        $this->rows->save($settings);

        return ['intro' => $settings->getIntro()];
    }

    // The single row of the catalog page's settings, a new one when none is saved yet
    private function bookSettings(): BookSettings
    {
        return $this->entityManager->getRepository(BookSettings::class)->findOneBy([]) ?? new BookSettings();
    }

    // What is given set on the category, the rest left as it was
    /**
     * @param ?array<string, string> $codes
     * @param ?list<int>             $books
     */
    private function fill(BookCategory $category, ?string $summary, ?array $codes, ?array $books, ?int $position): void
    {
        if (null !== $summary) {
            $category->setSummary(CatalogRows::text($summary));
        }
        if (null !== $codes) {
            $schemes = array_map(static fn (BookSubjectScheme $scheme): string => $scheme->value, BookSubjectScheme::cases());
            if ([] !== array_diff(array_keys($codes), $schemes)) {
                throw new ToolCallException(sprintf('The codes are given by scheme: %s.', implode(', ', $schemes)));
            }
            $category->setCodes(array_map(strval(...), $codes));
        }
        if (null !== $position) {
            $category->setPosition($position);
        }
        if (null === $books) {
            return;
        }
        foreach ($category->getBooks()->toArray() as $book) {
            $category->removeBook($book);
        }
        foreach (array_unique($books) as $id) {
            $category->addBook($this->rows->find(Book::class, (int) $id));
        }
    }

    // A category in a list
    /** @return array{id: ?int, title: ?string, hidden: bool, books: int} */
    private static function summary(BookCategory $category): array
    {
        return ['id' => $category->getId(), 'title' => $category->getUntranslated('title'), 'hidden' => $category->isHidden(), 'books' => \count($category->getBooks())];
    }
}
