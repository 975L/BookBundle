<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use Symfony\Contracts\Cache\TagAwareCacheInterface;

// Single cache tag of all catalog blocks, since BlockCacheInvalidationListener only invalidates the changed Block
class BookBlockCacheInvalidator
{
    // One tag for the whole catalog, since blocks store no ids and a rename would drop finer tags anyway
    public const string CACHE_TAG_CATALOG = 'book_catalog';

    public function __construct(private readonly TagAwareCacheInterface $cache)
    {
    }

    public function invalidateCatalog(): void
    {
        $this->cache->invalidateTags([self::CACHE_TAG_CATALOG]);
    }
}
