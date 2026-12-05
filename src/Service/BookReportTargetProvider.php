<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\UiBundle\Contract\ReportTargetProviderInterface;
use c975L\UiBundle\Model\ReportTarget;

use function Symfony\Component\Translation\t;

// Offers the books to visitors' reports under the word their reviews are filed under, a book being named and found exactly as the review form finds it (see BookFavoriteItemProvider): a book nobody may reach is reported on by nobody either
class BookReportTargetProvider implements ReportTargetProviderInterface
{
    public function __construct(
        private readonly BookFavoriteItemProvider $favoriteItemProvider,
    ) {
    }

    public function getReportTypes(): array
    {
        return [BookFavoriteItemProvider::OWNER_TYPE => t('label.book', [], 'book')];
    }

    // Closed until the administrator opens it: not every site publishing books wants a report link under each of them
    public function isReportedByDefault(string $type): bool
    {
        return false;
    }

    // A book as a whole, a book having no steps of its own, and null for anything its page would not show
    public function resolveReportTarget(string $type, string $key, int $step = 0): ?ReportTarget
    {
        if (BookFavoriteItemProvider::OWNER_TYPE !== $type || 0 !== $step || 1 !== preg_match('/^[1-9]\d{0,9}$/', $key)) {
            return null;
        }

        $item = $this->favoriteItemProvider->getItems($type, [(int) $key])[(int) $key] ?? null;

        return null === $item?->url ? null : new ReportTarget($item->title, $item->url);
    }
}
