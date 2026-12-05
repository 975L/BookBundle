<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Service;

use c975L\BookBundle\Service\BookFavoriteItemProvider;
use c975L\BookBundle\Service\BookReportTargetProvider;
use c975L\UiBundle\Model\CollectionItem;
use PHPUnit\Framework\TestCase;

// A book reported on as its review form finds it: by id, whole, and only while a visitor may reach it
class BookReportTargetProviderTest extends TestCase
{
    // One kind, under the word the reviews use, closed until an administrator opens it
    public function testItOffersBooksClosedByDefault(): void
    {
        $provider = $this->provider();

        $this->assertSame(['book'], array_keys($provider->getReportTypes()));
        $this->assertFalse($provider->isReportedByDefault('book'));
    }

    // The book's title and its page, with no step
    public function testItResolvesAReachableBook(): void
    {
        $target = $this->provider(new CollectionItem(title: 'Catalog', url: '/books/item-1'))->resolveReportTarget('book', '12');

        $this->assertNotNull($target);
        $this->assertSame('Catalog', $target->label);
        $this->assertSame('/books/item-1', $target->url);
        $this->assertNull($target->where);
    }

    // Another kind, a step, a key that is no id, a book the repository leaves out or one served at no url: nothing to report on
    public function testItResolvesNothingAVisitorMayNotReach(): void
    {
        $reachable = new CollectionItem(title: 'Catalog', url: '/books/item-1');

        $this->assertNull($this->provider($reachable)->resolveReportTarget('page', '12'));
        $this->assertNull($this->provider($reachable)->resolveReportTarget('book', '12', 1));
        $this->assertNull($this->provider($reachable)->resolveReportTarget('book', 'item-1'));
        $this->assertNull($this->provider($reachable)->resolveReportTarget('book', '012'));
        $this->assertNull($this->provider()->resolveReportTarget('book', '12'));
        $this->assertNull($this->provider(new CollectionItem(title: 'Catalog'))->resolveReportTarget('book', '12'));
    }

    private function provider(?CollectionItem $item = null): BookReportTargetProvider
    {
        $items = $this->createStub(BookFavoriteItemProvider::class);
        $items->method('getItems')->willReturn(null === $item ? [] : [12 => $item]);

        return new BookReportTargetProvider($items);
    }
}
