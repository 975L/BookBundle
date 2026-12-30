<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Repository\StripRepository;
use c975L\UiBundle\Contract\BlockCacheTagProviderInterface;
use c975L\UiBundle\Entity\Block;
use Symfony\Contracts\Service\ResetInterface;

// Entries carry the catalog tag so live-resolved blocks can be cached and invalidated on catalog changes
class BookBlockCacheTagProvider implements BlockCacheTagProviderInterface, ResetInterface
{
    // Kinds listing what is out today depend on time, since books move between listings without any save
    private const array BOOK_KINDS = [
        'book_books',
        'book_to_be_published',
        'book_categories',
    ];

    // Kinds reading no date only go stale on a save, which the tag covers
    private const array DATELESS_KINDS = [
        'book_series',
        'book_contributors',
    ];

    // Read at most once per request: a page carrying three book blocks asks the same question three times on a cold cache, and the answer cannot change inside one render
    private ?bool $scheduledBook = null;

    private ?bool $scheduledStrip = null;

    private ?bool $scheduledPrintable = null;

    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly StripRepository $stripRepository,
    ) {
    }

    public function getCacheTagResolvers(): array
    {
        $resolvers = [];

        foreach (self::DATELESS_KINDS as $kind) {
            $resolvers[$kind] = $this->resolveCatalog(...);
        }

        foreach (self::BOOK_KINDS as $kind) {
            $resolvers[$kind] = $this->resolveBooks(...);
        }

        $resolvers['book_printables'] = $this->resolvePrintables(...);
        $resolvers['book_serie_strips'] = $this->resolveStrips(...);

        return $resolvers;
    }

    // Reset between requests so long-running workers do not keep a released book as scheduled
    public function reset(): void
    {
        $this->scheduledBook = null;
        $this->scheduledStrip = null;
        $this->scheduledPrintable = null;
    }

    // The kinds reading no date: nothing but the draw can make their entry go stale
    /**
     * @return string[]|null
     */
    private function resolveCatalog(Block $block): ?array
    {
        return $this->random($block) ? null : [BookBlockCacheInvalidator::CACHE_TAG_CATALOG];
    }

    // Renders live while a book awaits a future date, since cache entries never expire and no event fires that day
    /**
     * @return string[]|null
     */
    private function resolveBooks(Block $block): ?array
    {
        if ($this->random($block)) {
            return null;
        }

        return ($this->scheduledBook ??= $this->bookRepository->hasScheduled())
            ? null
            : [BookBlockCacheInvalidator::CACHE_TAG_CATALOG];
    }

    // Printable document blocks move on both book and document dates
    /**
     * @return string[]|null
     */
    private function resolvePrintables(Block $block): ?array
    {
        if (null === $this->resolveBooks($block)) {
            return null;
        }

        return ($this->scheduledPrintable ??= $this->bookRepository->hasScheduledPrintables())
            ? null
            : [BookBlockCacheInvalidator::CACHE_TAG_CATALOG];
    }

    // The same, for the planches: a serie publishing one a week always has the next one dated ahead, which is exactly the case a frozen entry would hide until something else was saved
    /**
     * @return string[]|null
     */
    private function resolveStrips(Block $block): ?array
    {
        if ($this->random($block)) {
            return null;
        }

        return ($this->scheduledStrip ??= $this->stripRepository->hasScheduled())
            ? null
            : [BookBlockCacheInvalidator::CACHE_TAG_CATALOG];
    }

    // Random listings render live so the draw is not frozen in cache
    private function random(Block $block): bool
    {
        return true === ($block->getData()['random'] ?? false);
    }
}
