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
use Doctrine\ORM\QueryBuilder;

// The characters of the series, for an editor: listed, read, added and written, deleting one left to an administrator
class CharacterTools
{
    public function __construct(
        private readonly CatalogRows $rows,
    ) {
    }

    // The characters whose name holds the words, of one serie or of all
    /**
     * @param ?string $search words looked for in the names
     * @param ?int    $serie  id of their serie
     *
     * @return list<array{id: ?int, name: ?string, serie: ?int, group: ?string}>
     */
    public function list(?string $search = null, ?int $serie = null): array
    {
        $this->rows->editor();
        $narrow = null === $serie ? null : static fn (QueryBuilder $builder): QueryBuilder => $builder->andWhere('r.serie = :serie')->setParameter('serie', $serie);

        return array_map(self::summary(...), $this->rows->search(Character::class, 'name', $search, $narrow));
    }

    // A character with its presentation
    /**
     * @param int $character id of the character
     *
     * @return array{id: ?int, name: ?string, serie: ?int, group: ?string, slug: ?string, position: int, presentation: ?string, strips: int}
     */
    public function get(int $character): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Character::class, $character);

        return [...self::summary($found), 'slug' => $found->getSlug(), 'position' => $found->getPosition(), 'presentation' => $found->getUntranslated('presentation'), 'strips' => \count($found->getStrips())];
    }

    // A character added to its serie, its slug made from its name and kept unique
    /**
     * @param string  $name         name of the character
     * @param int     $serie        id of its serie
     * @param ?string $presentation its presentation, html allowed
     * @param ?string $group        the group it is listed under
     * @param ?int    $position     its rank in its serie
     *
     * @return array{id: ?int, slug: ?string}
     */
    public function create(string $name, int $serie, ?string $presentation = null, ?string $group = null, ?int $position = null): array
    {
        $this->rows->editor();
        $text = CatalogRows::name($name, 50, 'name');
        $character = new Character()->setName($text)->setSlug($this->rows->slug(Character::class, $text, 100))->setSerie($this->rows->find(Serie::class, $serie));
        $this->fill($character, $presentation, $group, $position);
        $this->rows->create($character);

        return ['id' => $character->getId(), 'slug' => $character->getSlug()];
    }

    // A character's name, serie, presentation, group or position changed, only those given, an empty text clearing it
    /**
     * @param int     $character    id of the character
     * @param ?string $name         new name
     * @param ?int    $serie        id of its new serie
     * @param ?string $presentation new presentation, html allowed, empty to clear it
     * @param ?string $group        the group it is listed under, empty to clear it
     * @param ?int    $position     its rank in its serie
     *
     * @return array{id: ?int}
     */
    public function edit(int $character, ?string $name = null, ?int $serie = null, ?string $presentation = null, ?string $group = null, ?int $position = null): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Character::class, $character);
        if (null !== CatalogRows::text($name)) {
            $found->setName(CatalogRows::name((string) $name, 50, 'name'));
        }
        if (null !== $serie) {
            $found->setSerie($this->rows->find(Serie::class, $serie));
        }
        $this->fill($found, $presentation, $group, $position);
        $this->rows->save($found);

        return ['id' => $found->getId()];
    }

    // What is given set on the character, the rest left as it was
    private function fill(Character $character, ?string $presentation, ?string $group, ?int $position): void
    {
        if (null !== $presentation) {
            $character->setPresentation(CatalogRows::text($presentation));
        }
        if (null !== $group) {
            $character->setGroupName(CatalogRows::text($group, 50));
        }
        if (null !== $position) {
            $character->setPosition($position);
        }
    }

    // A character in a list
    /** @return array{id: ?int, name: ?string, serie: ?int, group: ?string} */
    private static function summary(Character $character): array
    {
        return ['id' => $character->getId(), 'name' => $character->getUntranslated('name'), 'serie' => $character->getSerie()?->getId(), 'group' => $character->getGroupName()];
    }
}
