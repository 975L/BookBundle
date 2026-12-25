<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Repository;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookMedia;
use c975L\BookBundle\Enum\BookMediaKind;

// The covers a listing of books prints, shared by the catalog, the page of a serie and the page of a person
trait BookCoversTrait
{
    // One query for the whole list, reading the cover alone of a book holding one and every file of a book holding none, its first image standing in (see BookSectionsExtension::cover()). Handed to the books apart from their medias, a filtered join leaving that collection holding part of its rows
    /**
     * @param Book[] $books
     *
     * @return Book[] The same books, in the same order, their cover ready to be read
     */
    private function withBookCovers(array $books): array
    {
        $candidates = [];
        foreach ($books as $book) {
            if (null !== $book->getId()) {
                $candidates[$book->getId()] = [];
            }
        }

        if ([] === $candidates) {
            return $books;
        }

        $medias = $this->getEntityManager()->createQueryBuilder()
            ->select('m')
            ->from(BookMedia::class, 'm')
            ->andWhere('m.book IN (:ids)')
            ->andWhere('m.kind = :kind OR NOT EXISTS (SELECT cover.id FROM ' . BookMedia::class . ' cover WHERE cover.book = m.book AND cover.kind = :kind)')
            ->setParameter('ids', array_keys($candidates))
            ->setParameter('kind', BookMediaKind::Cover->value)
            // The order of Book::$medias
            ->orderBy('m.position', \SortDirection::Ascending)
            ->addOrderBy('m.id', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;

        foreach ($medias as $media) {
            $candidates[$media->getBook()->getId()][] = $media;
        }

        foreach ($books as $book) {
            $book->setCoverCandidates($candidates[$book->getId()] ?? []);
        }

        return $books;
    }
}
