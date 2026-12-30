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
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Enum\SerieKind;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Serie>
 */
class SerieRepository extends ServiceEntityRepository
{
    use BookCoversTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Serie::class);
    }

    // The owners of the given Block rows, their blocks joined: what the front-end "Edit this block" hover button needs to reach the screen a block is composed on (see BookBlockEditUrlProvider)
    /**
     * @param int[] $blockIds
     *
     * @return Serie[]
     */
    public function findByBlockIds(array $blockIds): array
    {
        if ([] === $blockIds) {
            return [];
        }

        return $this->createQueryBuilder('e')
            ->select('e, b')
            ->innerJoin('e.blocks', 'b')
            ->andWhere('b.id IN (:blockIds)')
            ->setParameter('blockIds', $blockIds)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Serie[] Returns an array of Serie objects
     */
    public function findAll(?int $number = null): array
    {
        $query = $this->createQueryBuilder('s')
            ->andWhere('s.isDeleted = false')
            // Public listing for front, sitemap and link picker, excluding hidden series
            ->andWhere('s.hidden = false')
            ->orderBy('s.position', \SortDirection::Ascending)
            ->addOrderBy('s.title', \SortDirection::Ascending)
        ;

        if (null !== $number) {
            $query->setMaxResults($number);
        }

        return $this->withCovers($query->getQuery()->getResult());
    }

    // Loads covers for the whole list in one query, kept separate since a to-many join breaks setMaxResults()
    /**
     * @param Serie[] $series
     *
     * @return Serie[] The same series, in the same order, their medias already loaded
     */
    private function withCovers(array $series): array
    {
        $ids = array_values(array_filter(array_map(static fn (Serie $serie): ?int => $serie->getId(), $series)));

        if ([] === $ids) {
            return $series;
        }

        // The result is dropped on purpose: hydrating it fills the medias collection of the very series the caller already holds
        $this->createQueryBuilder('s')
            ->select('s', 'medias')
            ->leftJoin('s.medias', 'medias')
            ->andWhere('s.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;

        return $series;
    }

    // The two lists share no serie, filed by declared kind or else by content
    /**
     * @return Serie[] Series of books holding at least one book
     */
    public function findWithBooks(): array
    {
        return $this->createQueryBuilder('s')
            // EXISTS rather than join, listing only series with a published book under the catalog's conditions
            ->andWhere('EXISTS (SELECT b.id FROM ' . Book::class . ' b WHERE b.serie = s AND b.isDeleted = false AND b.hidden = false AND b.newerVersion IS NULL AND b.published IS NOT NULL AND b.published <= :now)')
            ->leftJoin('s.medias', 'm')
            ->addSelect('m')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('s.kind IS NULL OR s.kind = :kind')
            ->setParameter('kind', SerieKind::Book->value)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('s.position', \SortDirection::Ascending)
            ->addOrderBy('s.title', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Serie[] Series of planches holding at least one planche out today, as findWithBooks() reads its books - a serie whose planches are all to come would lead to an empty list
     */
    public function findWithStrips(): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('EXISTS (SELECT st.id FROM ' . Strip::class . ' st WHERE st.serie = s AND st.isDeleted = false AND st.hidden = false AND st.published IS NOT NULL AND st.published <= :now)')
            ->leftJoin('s.medias', 'm')
            ->addSelect('m')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('s.kind IS NULL OR s.kind = :kind')
            ->setParameter('kind', SerieKind::Strip->value)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('s.position', \SortDirection::Ascending)
            ->addOrderBy('s.title', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }

    // A serie with all books, unpublished first, found even if trashed for its 410, books joined unfiltered to stay whole
    public function findOneBySlugWithSortedBooks(string $slug): ?Serie
    {
        $serie = $this->createQueryBuilder('s')
            ->select('s', 'b')
            ->leftJoin('s.books', 'b')
            ->where('s.slug = :slug')
            ->setParameter('slug', $slug)
            ->addSelect('CASE WHEN b.published IS NULL THEN 1 ELSE 0 END AS HIDDEN sortNull')
            ->orderBy('sortNull', \SortDirection::Descending) // NULLs first
            ->addOrderBy('b.published', \SortDirection::Descending) // Newest next
            ->getQuery()
            ->getOneOrNullResult()
        ;

        if (null !== $serie) {
            $this->preloadMedias($serie);
        }

        return $serie;
    }

    // The covers of the books the page lists and the faces of its characters, one query each: joined to the books, every image would repeat the whole book and serie
    private function preloadMedias(Serie $serie): void
    {
        $this->withBookCovers($serie->getShownBooks());

        // The result is dropped, hydrating it fills the collections of the rows already held
        $this->createQueryBuilder('s')
            ->select('s', 'c', 'cm')
            ->leftJoin('s.characters', 'c')
            ->leftJoin('c.medias', 'cm')
            ->where('s = :serie')
            ->setParameter('serie', $serie)
            ->getQuery()
            ->getResult()
        ;
    }
}
