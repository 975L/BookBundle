<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\UiBundle\Model\Pagination;
use Symfony\Component\HttpFoundation\InputBag;

interface StripServiceInterface
{
    /**
     * @param int|null $number caps the result, null returning them all
     *
     * @return Strip[]
     */
    public function findAllPublished(?int $number = null): array;

    /**
     * @param int|null $number caps the result, null returning them all
     *
     * @return Strip[]
     */
    public function findAllPublishedBySerie(Serie $serie, ?int $number = null, ?string $character = null): array;

    // At most $number published strips of the serie, drawn at random
    /** @return list<Strip> */
    public function findRandomPublishedBySerie(Serie $serie, int $number): array;

    // The characters speaking in one serie, each named once and sorted by name - the chips a serie's own listing offers to filter on, handed over as entities so the language being read can be laid over them
    /** @return list<Character> */
    public function findCharactersBySerie(Serie $serie): array;

    /**
     * @return Strip[] the strips whose characters list mentions $character
     */
    public function findAllByCharacter(string $character): array;

    /**
     * The planches of one serie, 24 per page: a serie's own page lists them whole, in the order it tells them, rather than showing a handful (see serie/display.html.twig, which grows the list as the visitor scrolls).
     *
     * @return Pagination<Strip>
     */
    public function findAllBySeriePaginated(Serie $serie, InputBag $query, ?string $character = null): Pagination;

    /**
     * The strips surrounding $strip within its own serie, for the reader's prev/next links.
     *
     * @return array{previous: ?Strip, next: ?Strip} null on either side at the ends of the serie
     */
    /**
     * Returns the planche carrying that slug, null when none does.
     */
    public function findOneBySlug(string $slug): ?Strip;

    /**
     * Returns the planche a number leads to, null when none does.
     */
    public function findOneByNumber(int $number): ?Strip;

    /**
     * Returns the one planche whose slug opens on that prefix, null when too short to tell or shared by two.
     */
    public function findOneBySlugPrefix(string $prefix): ?Strip;

    public function findPreviousNext(Strip $strip): array;

    /**
     * Matches published strips on their title, their characters and their summary - within one serie when $serieId is given, which is what a serie's own page searches.
     *
     * @return Strip[] empty for an empty search
     */
    public function search(string $query, ?int $serieId = null): array;
}
