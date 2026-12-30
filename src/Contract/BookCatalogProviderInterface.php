<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Contract;

use c975L\BookBundle\Entity\Book;

// Lets a site decide which books its catalog page lists and in what order, being a query rather than vocabulary
interface BookCatalogProviderInterface
{
    // Books the index lists, in order, an empty list being valid while null falls back to the bundle's own query
    /** @return list<Book>|null */
    public function getBooks(): ?array;

    // The word this site gives its catalog, translated in the "book" catalog unless it holds none - "Les histoires" where the bundle says "Livres". Null keeps the bundle's own.
    public function getTitle(): ?string;
}
