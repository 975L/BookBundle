<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Contract\BookCatalogProviderInterface;
use c975L\BookBundle\Entity\Book;
use c975L\ConfigBundle\Service\ConfigServiceInterface;

// Only one provider answers which rows the catalog lists, rather than an order-dependent merge
class BookCatalogRegistry
{
    /** @param iterable<BookCatalogProviderInterface> $providers */
    public function __construct(
        private readonly iterable $providers,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // The books the site lists, null for a site declaring none - the page then reads the bundle's own published books
    /** @return list<Book>|null */
    public function getBooks(): ?array
    {
        foreach ($this->providers as $provider) {
            $books = $provider->getBooks();

            if (null !== $books) {
                return $books;
            }
        }

        return null;
    }

    // Site's name for the catalog, null to keep the default, set from the back office without writing a class
    public function getTitle(): ?string
    {
        foreach ($this->providers as $provider) {
            $title = $provider->getTitle();

            if (null !== $title && '' !== $title) {
                return $title;
            }
        }

        $configured = $this->configService->get('book-catalog-title');

        return \is_string($configured) && '' !== $configured ? $configured : null;
    }
}
