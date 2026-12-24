<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Service;

use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Repository\StripRepository;
use c975L\BookBundle\Service\StripService;
use c975L\UiBundle\Service\Paginator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\RequestStack;

// The planches of a serie page by page, the page and the total being left to the queries
class StripServiceTest extends TestCase
{
    // The page asked for is the one read, the character with it; one far past the end stops at the page after the last
    #[DataProvider('pages')]
    public function testOnlyThePageAskedForIsRead(string $asked, int $page, int $offset): void
    {
        $serie = new Serie();
        $strips = [new Strip()->setTitle('item-1')];
        $repository = $this->createMock(StripRepository::class);
        $repository->expects($this->never())->method('findAllPublishedBySerie');
        $repository->expects($this->once())->method('countPublishedBySerie')->with($serie, 'speaker')->willReturn(30);
        $repository->expects($this->once())->method('findPagePublishedBySerie')->with($serie, $offset, 24, 'speaker')->willReturn($strips);

        $pagination = new StripService(new Paginator(new RequestStack()), $repository)
            ->findAllBySeriePaginated($serie, new InputBag([Paginator::PAGE_PARAMETER => $asked]), 'speaker')
        ;

        $this->assertSame($strips, iterator_to_array($pagination));
        $this->assertSame(30, $pagination->getTotalItemCount());
        $this->assertSame($page, $pagination->getCurrentPageNumber());
    }

    // The page asked for, the one listed and the offset it is read from
    /** @return iterable<string, array{string, int, int}> */
    public static function pages(): iterable
    {
        yield 'first' => ['1', 1, 0];
        yield 'second' => ['2', 2, 24];
        yield 'far past the end' => [(string) \PHP_INT_MAX, 3, 48];
    }
}
