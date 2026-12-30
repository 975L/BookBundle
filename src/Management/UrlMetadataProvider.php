<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Management;

use c975L\BookBundle\Routing\BookRoutePrefix;
use c975L\ConfigBundle\Management\UrlMetadataProviderInterface;

// Lists the four catalog indexes in c975l:url-metadata:sync, the only pages no entity describes
class UrlMetadataProvider implements UrlMetadataProviderInterface
{
    // One listing per family named by its prefix entry, single entry pages left to their entities
    private const array LISTINGS = [
        'book-route-books',
        'book-route-series',
        'book-route-categories',
        'book-route-contributors',
        'book-route-strips',
    ];

    public function __construct(
        // The same service the routes match on, so a site serving its catalog under its own words - "histoires", "books", "libros" - gets those urls declared and not the default ones
        private readonly BookRoutePrefix $routePrefix,
    ) {
    }

    // Families with an emptied prefix declare nothing, renamed ones adding a url and reporting the old as orphaned
    public function getUrlMetadataPaths(): array
    {
        $paths = [];

        foreach (self::LISTINGS as $slug) {
            if ($this->routePrefix->isEnabled($slug)) {
                $paths[] = '/' . $this->routePrefix->get($slug);
            }
        }

        return $paths;
    }
}
