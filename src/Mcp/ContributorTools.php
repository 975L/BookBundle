<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Mcp;

use c975L\BookBundle\Entity\Contributor;

// The people the catalog credits, for an editor: listed, read, added hidden and written, showing one left to an administrator
class ContributorTools
{
    public function __construct(
        private readonly CatalogRows $rows,
    ) {
    }

    // The people whose name holds the words, every one without them
    /**
     * @param ?string $search words looked for in the names
     *
     * @return list<array{id: ?int, name: ?string, hidden: bool}>
     */
    public function list(?string $search = null): array
    {
        $this->rows->editor();

        return array_map(self::summary(...), $this->rows->search(Contributor::class, 'name', $search));
    }

    // A person with their presentation and what credits them
    /**
     * @param int $contributor id of the person
     *
     * @return array{id: ?int, name: ?string, hidden: bool, slug: ?string, position: int, summary: ?string, website: ?string, books: list<?int>, series: list<?int>}
     */
    public function get(int $contributor): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Contributor::class, $contributor);

        return [...self::summary($found), 'slug' => $found->getSlug(), 'position' => $found->getPosition(), 'summary' => $found->getUntranslated('summary'), 'website' => $found->getWebsite(), 'books' => array_map(static fn ($book): ?int => $book->getId(), $found->getBooks()), 'series' => array_map(static fn ($serie): ?int => $serie->getId(), $found->getSeries())];
    }

    // A person added hidden, their slug made from their name and kept unique
    /**
     * @param string  $name     name of the person
     * @param ?string $summary  their presentation, html allowed
     * @param ?string $website  their website, an http(s) url
     * @param ?int    $position their rank among the people
     *
     * @return array{id: ?int, slug: ?string}
     */
    public function create(string $name, ?string $summary = null, ?string $website = null, ?int $position = null): array
    {
        $this->rows->editor();
        $text = CatalogRows::name($name, 50, 'name');
        $contributor = new Contributor()->setName($text)->setSlug($this->rows->slug(Contributor::class, $text, 100))->setHidden(true);
        $this->fill($contributor, $summary, $website, $position);
        $this->rows->create($contributor);

        return ['id' => $contributor->getId(), 'slug' => $contributor->getSlug()];
    }

    // A person's name, presentation, website or position changed, only those given, an empty text clearing it
    /**
     * @param int     $contributor id of the person
     * @param ?string $name        new name
     * @param ?string $summary     new presentation, html allowed, empty to clear it
     * @param ?string $website     new website, an http(s) url, empty to clear it
     * @param ?int    $position    their rank among the people
     *
     * @return array{id: ?int}
     */
    public function edit(int $contributor, ?string $name = null, ?string $summary = null, ?string $website = null, ?int $position = null): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Contributor::class, $contributor);
        if (null !== CatalogRows::text($name)) {
            $found->setName(CatalogRows::name((string) $name, 50, 'name'));
        }
        $this->fill($found, $summary, $website, $position);
        $this->rows->save($found);

        return ['id' => $found->getId()];
    }

    // What is given set on the person, the rest left as it was
    private function fill(Contributor $contributor, ?string $summary, ?string $website, ?int $position): void
    {
        if (null !== $summary) {
            $contributor->setSummary(CatalogRows::text($summary));
        }
        if (null !== $website) {
            $contributor->setWebsite(CatalogRows::text($website, 100));
        }
        if (null !== $position) {
            $contributor->setPosition($position);
        }
    }

    // A person in a list
    /** @return array{id: ?int, name: ?string, hidden: bool} */
    private static function summary(Contributor $contributor): array
    {
        return ['id' => $contributor->getId(), 'name' => $contributor->getName(), 'hidden' => $contributor->isHidden()];
    }
}
