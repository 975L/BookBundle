<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Entity\Serie;
use c975L\UiBundle\Model\Pagination;
use Symfony\Component\HttpFoundation\InputBag;

interface SerieServiceInterface
{
    /**
     * @param int|null $number caps the result, null returning them all
     *
     * @return Serie[]
     */
    public function findAll(?int $number = null): array;

    /**
     * Every serie, 10 per page.
     *
     * @return Pagination<Serie>
     */
    public function findAllPaginated(InputBag $query): Pagination;

    /**
     * @return Serie[] at most $number, shuffled in PHP rather than by the query
     */
    public function findAllRandom(int $number): array;

    /**
     * @return Serie[] the series holding at least one book
     */
    public function findWithBooks(): array;

    /**
     * @return Serie[] the series holding at least one strip
     */
    public function findWithStrips(): array;

    // What the books' index lists, paginated.
    public function findWithBooksPaginated(InputBag $query): Pagination;

    // What the planches' index lists: the series telling them, paginated.
    public function findWithStripsPaginated(InputBag $query): Pagination;

    // The serie carrying that slug, on its own, null when none does.
    public function findOneBySlug(string $slug): ?Serie;

    // The serie and its books, ordered by publication date with the undated ones first.
    public function findOneBySlugWithSortedBooks(string $slug): ?Serie;
}
