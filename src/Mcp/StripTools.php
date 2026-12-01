<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Mcp;

use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use Doctrine\ORM\QueryBuilder;
use Mcp\Server\Exception\ToolCallException;

// The planches of the strip series, for an editor: listed, read, added hidden and without a day, and written; publishing one left to an administrator
class StripTools
{
    public function __construct(
        private readonly CatalogRows $rows,
    ) {
    }

    // The planches whose title holds the words, of one serie or of all
    /**
     * @param ?string $search words looked for in the titles
     * @param ?int    $serie  id of their serie
     *
     * @return list<array{id: ?int, title: ?string, number: ?int, serie: ?int, hidden: bool, published: ?string}>
     */
    public function list(?string $search = null, ?int $serie = null): array
    {
        $this->rows->editor();
        $narrow = null === $serie ? null : static fn (QueryBuilder $builder): QueryBuilder => $builder->andWhere('r.serie = :serie')->setParameter('serie', $serie);

        return array_map(self::summary(...), $this->rows->search(Strip::class, 'title', $search, $narrow));
    }

    // A planche with its summary, source and characters
    /**
     * @param int $strip id of the planche
     *
     * @return array{id: ?int, title: ?string, number: ?int, serie: ?int, hidden: bool, published: ?string, slug: ?string, summary: ?string, source: ?string, characters: list<?int>}
     */
    public function get(int $strip): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Strip::class, $strip);

        return [...self::summary($found), 'slug' => $found->getSlug(), 'summary' => $found->getUntranslated('summary'), 'source' => $found->getSourceUrl(), 'characters' => array_values(array_map(static fn (Character $character): ?int => $character->getId(), $found->getCharacters()->toArray()))];
    }

    // A planche added hidden and without a day, its slug made from its title and kept unique
    /**
     * @param string     $title      title of the planche
     * @param int        $serie      id of its serie
     * @param ?int       $number     its number in the serie
     * @param ?string    $summary    its summary, html allowed
     * @param ?string    $source     the url it was first shown at
     * @param ?list<int> $characters ids of the characters it shows
     *
     * @return array{id: ?int, slug: ?string}
     */
    public function create(string $title, int $serie, ?int $number = null, ?string $summary = null, ?string $source = null, ?array $characters = null): array
    {
        $this->rows->editor();
        $text = CatalogRows::name($title, 100, 'title');
        $strip = new Strip()->setTitle($text)->setSlug($this->rows->slug(Strip::class, $text, 100))->setSerie($this->rows->find(Serie::class, $serie))->setHidden(true);
        $this->fill($strip, $number, $summary, $source, $characters);
        $this->rows->create($strip);

        return ['id' => $strip->getId(), 'slug' => $strip->getSlug()];
    }

    // A planche's title, serie, number, summary, source or characters changed, only those given, an empty text clearing it and the characters given replacing the others
    /**
     * @param int        $strip      id of the planche
     * @param ?string    $title      new title
     * @param ?int       $serie      id of its new serie
     * @param ?int       $number     its number in the serie
     * @param ?string    $summary    new summary, html allowed, empty to clear it
     * @param ?string    $source     the url it was first shown at, empty to clear it
     * @param ?list<int> $characters ids of every character it shows, an empty list for none
     *
     * @return array{id: ?int}
     */
    public function edit(int $strip, ?string $title = null, ?int $serie = null, ?int $number = null, ?string $summary = null, ?string $source = null, ?array $characters = null): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Strip::class, $strip);
        if (null !== CatalogRows::text($title)) {
            $found->setTitle(CatalogRows::name((string) $title, 100, 'title'));
        }
        if (null !== $serie) {
            $found->setSerie($this->rows->find(Serie::class, $serie));
        }
        $this->fill($found, $number, $summary, $source, $characters);
        $this->rows->save($found);

        return ['id' => $found->getId()];
    }

    // What is given set on the planche, the rest left as it was
    /** @param ?list<int> $characters */
    private function fill(Strip $strip, ?int $number, ?string $summary, ?string $source, ?array $characters): void
    {
        if (null !== $number) {
            $strip->setNumber($number);
        }
        if (null !== $summary) {
            $strip->setSummary(CatalogRows::text($summary));
        }
        if (null !== $source) {
            $strip->setSourceUrl(CatalogRows::text($source, 255));
        }
        if (null === $characters) {
            return;
        }
        foreach ($strip->getCharacters()->toArray() as $character) {
            $strip->removeCharacter($character);
        }
        foreach (array_unique($characters) as $id) {
            $strip->addCharacter($this->character($strip, (int) $id));
        }
    }

    // A character of the planche's own serie, as its screen offers them
    private function character(Strip $strip, int $id): Character
    {
        $character = $this->rows->find(Character::class, $id);
        if ($character->getSerie() !== $strip->getSerie()) {
            throw new ToolCallException(sprintf('The character %d is not of the planche\'s serie.', $id));
        }

        return $character;
    }

    // A planche in a list
    /** @return array{id: ?int, title: ?string, number: ?int, serie: ?int, hidden: bool, published: ?string} */
    private static function summary(Strip $strip): array
    {
        return ['id' => $strip->getId(), 'title' => $strip->getUntranslated('title'), 'number' => $strip->getNumber(), 'serie' => $strip->getSerie()?->getId(), 'hidden' => $strip->isHidden(), 'published' => $strip->getPublished()?->format('Y-m-d')];
    }
}
