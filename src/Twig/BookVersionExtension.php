<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Twig;

use c975L\BookBundle\Entity\Book;
use Twig\Attribute\AsTwigFunction;

// Other versions of the same text, walked from either end like translations
class BookVersionExtension
{
    // Other versions, newer ones first then older ones, so readers find the replacement or look back
    /** @return list<Book> */
    #[AsTwigFunction('book_versions')]
    public static function versions(Book $book): array
    {
        $family = [...self::chain($book, static fn (Book $step): ?Book => $step->getNewerVersion())];
        $family = [...array_reverse($family), ...self::chain($book, static fn (Book $step): ?Book => $step->getPreviousVersion())];

        // A book in the trash, set aside or in a serie set aside is off the site: offered as a version, the link would send the reader straight to its 410 or 404
        return array_values(array_filter($family, static fn (Book $other): bool => !$other->isDeleted() && !$other->isHidden() && !($other->getSerie()?->isHidden() ?? false)));
    }

    // One side of the chain, step by step. Followed rather than read in one jump: a third version chains onto the second, and the guard is there for a chain closed by hand, which would spin the loop forever
    /**
     * @param callable(Book): ?Book $step
     *
     * @return list<Book>
     */
    private static function chain(Book $book, callable $step): array
    {
        $chain = [];
        $seen = [spl_object_id($book) => true];

        while (($next = $step($book)) instanceof Book && !isset($seen[spl_object_id($next)])) {
            $seen[spl_object_id($next)] = true;
            $chain[] = $next;
            $book = $next;
        }

        return $chain;
    }
}
