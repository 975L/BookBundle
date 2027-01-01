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
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Enum\SerieKind;
use Mcp\Server\Exception\ToolCallException;

// The series of the catalog for an editor: listed, read, added hidden and written, showing one left to an administrator
class SerieTools
{
    public function __construct(
        private readonly CatalogRows $rows,
    ) {
    }

    // The series whose title holds the words, every one without them
    /**
     * @param ?string $search words looked for in the titles
     *
     * @return list<array{id: ?int, title: ?string, kind: ?string, language: ?string, hidden: bool}>
     */
    public function list(?string $search = null): array
    {
        $this->rows->editor();

        return array_map(self::summary(...), $this->rows->search(Serie::class, 'title', $search));
    }

    // A serie with its summary and the people it credits
    /**
     * @param int $serie id of the serie
     *
     * @return array{id: ?int, title: ?string, kind: ?string, language: ?string, hidden: bool, slug: ?string, position: int, summary: ?string, author: ?int, illustrator: ?int, books: int, strips: int, flyer: ?string}
     */
    public function get(int $serie): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Serie::class, $serie);

        return [...self::summary($found), 'slug' => $found->getSlug(), 'position' => $found->getPosition(), 'summary' => $found->getSummary(), 'author' => $found->getAuthor()?->getId(), 'illustrator' => $found->getIllustrator()?->getId(), 'books' => \count($found->getBooks()), 'strips' => \count($found->getStrips()), 'flyer' => $found->getFlyer()?->getName()];
    }

    // A serie added hidden, its slug made from its title and kept unique
    /**
     * @param string  $title       title of the serie
     * @param ?string $summary     its summary, html allowed
     * @param ?string $kind        what it tells: book or strip
     * @param ?string $language    the language it is written in: fr, en, es, it, no, pt, sv, nl, de, fi, da, pl, el, ro, cs, sk, hu, bg, hr, sl, et, lv, lt or is
     * @param ?int    $author      id of its author, a contributor
     * @param ?int    $illustrator id of its illustrator, a contributor
     * @param ?int    $position    its rank among the series
     *
     * @return array{id: ?int, slug: ?string}
     */
    public function create(string $title, ?string $summary = null, ?string $kind = null, ?string $language = null, ?int $author = null, ?int $illustrator = null, ?int $position = null): array
    {
        $this->rows->editor();
        $name = CatalogRows::name($title, 50, 'title');
        $serie = new Serie()->setTitle($name)->setSlug($this->rows->slug(Serie::class, $name, 50))->setHidden(true);
        $this->fill($serie, $summary, $kind, $language, $author, $illustrator, $position);
        $this->rows->create($serie);

        return ['id' => $serie->getId(), 'slug' => $serie->getSlug()];
    }

    // A serie's title, summary, kind, language, people or position changed, only those given, an empty summary clearing it
    /**
     * @param int     $serie       id of the serie
     * @param ?string $title       new title
     * @param ?string $summary     new summary, html allowed, empty to clear it
     * @param ?string $kind        what it tells: book or strip
     * @param ?string $language    the language it is written in: fr, en, es, it, no, pt, sv, nl, de, fi, da, pl, el, ro, cs, sk, hu, bg, hr, sl, et, lv, lt or is
     * @param ?int    $author      id of its author, a contributor, 0 to clear it
     * @param ?int    $illustrator id of its illustrator, a contributor, 0 to clear it
     * @param ?int    $position    its rank among the series
     *
     * @return array{id: ?int}
     */
    public function edit(int $serie, ?string $title = null, ?string $summary = null, ?string $kind = null, ?string $language = null, ?int $author = null, ?int $illustrator = null, ?int $position = null): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Serie::class, $serie);
        if (null !== CatalogRows::text($title)) {
            $found->setTitle(CatalogRows::name((string) $title, 50, 'title'));
        }
        $this->fill($found, $summary, $kind, $language, $author, $illustrator, $position);
        $this->rows->save($found);

        return ['id' => $found->getId()];
    }

    // What is given set on the serie, the rest left as it was
    private function fill(Serie $serie, ?string $summary, ?string $kind, ?string $language, ?int $author, ?int $illustrator, ?int $position): void
    {
        if (null !== $summary) {
            $serie->setSummary(CatalogRows::text($summary));
        }
        if (null !== $kind) {
            $serie->setKind((SerieKind::tryFrom($kind) ?? throw new ToolCallException('The kind is book or strip.'))->value);
        }
        if (null !== $language) {
            $serie->setLanguage(\in_array($language, Book::LANGUAGES, true) ? $language : throw new ToolCallException(sprintf('The language is one of %s.', implode(', ', Book::LANGUAGES))));
        }
        if (null !== $author) {
            $serie->setAuthor($this->contributor($author));
        }
        if (null !== $illustrator) {
            $serie->setIllustrator($this->contributor($illustrator));
        }
        if (null !== $position) {
            $serie->setPosition($position);
        }
    }

    // A contributor by its id, 0 for none
    private function contributor(int $id): ?Contributor
    {
        return 0 === $id ? null : $this->rows->find(Contributor::class, $id);
    }

    // A serie in a list
    /** @return array{id: ?int, title: ?string, kind: ?string, language: ?string, hidden: bool} */
    private static function summary(Serie $serie): array
    {
        return ['id' => $serie->getId(), 'title' => $serie->getUntranslated('title'), 'kind' => $serie->getKind(), 'language' => $serie->getLanguage(), 'hidden' => $serie->isHidden()];
    }
}
