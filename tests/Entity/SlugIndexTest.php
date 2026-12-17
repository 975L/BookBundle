<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Entity;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use Doctrine\ORM\Mapping\Index;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// The public pages of books, series and contributors are found by their slug: an index on it spares a full scan of the table
class SlugIndexTest extends TestCase
{
    /** @return iterable<string, array{class-string}> */
    public static function slugged(): iterable
    {
        yield 'book' => [Book::class];
        yield 'serie' => [Serie::class];
        yield 'contributor' => [Contributor::class];
    }

    /** @param class-string $class */
    #[DataProvider('slugged')]
    public function testTheSlugIsIndexed(string $class): void
    {
        $indexes = array_map(static fn (\ReflectionAttribute $attribute): ?array => $attribute->newInstance()->columns, new \ReflectionClass($class)->getAttributes(Index::class));

        $this->assertContains(['slug'], $indexes);
    }
}
