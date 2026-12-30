<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Entity\BookCategory;
use c975L\UiBundle\Model\Pagination;
use Symfony\Component\HttpFoundation\InputBag;

interface BookCategoryServiceInterface
{
    /**
     * @param int|null $number caps the result, null returning them all
     *
     * @return BookCategory[]
     */
    public function findAll(?int $number = null): array;

    /**
     * @return BookCategory[] the categories holding at least one book the site shows
     */
    public function findWithBooks(): array;

    // What the categories' index lists, paginated.
    /** @return Pagination<BookCategory> */
    public function findWithBooksPaginated(InputBag $query): Pagination;

    // Category by slug in any state, so trashed ones answer 410, its books read via the catalog query
    public function findOneBySlug(string $slug): ?BookCategory;
}
