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
            // The public listing, read by the front, by the sitemap and by the link picker alike - a serie set aside belongs to none of the three (see Entity\Trait\HideableTrait). The back-office lists them all, EasyAdmin building its own query
            ->andWhere('s.hidden = false')
            ->orderBy('s.position', \SortDirection::Ascending)
            ->addOrderBy('s.title', \SortDirection::Ascending)
        ;

        if (null !== $number) {
            $query->setMaxResults($number);
        }

        return $this->withCovers($query->getQuery()->getResult());
    }

    // The covers the cards of this listing read, loaded in one query for the whole list rather than one per serie. Kept out of the query above for the same reason as BookRepository::withCovers(): a to-many join multiplies the rows its setMaxResults() cuts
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

    // The two lists below share no serie: a serie is filed under the kind it declares, and under what it holds when it declares none (see SerieKind). That is what keeps the books' index and the planches' one from listing the same serie twice
    /**
     * @return Serie[] Series of books holding at least one book
     */
    public function findWithBooks(): array
    {
        return $this->createQueryBuilder('s')
            // An EXISTS and not a join, which would read the serie and its medias once per book: a serie whose every book is set aside, or whose every book is still to come out, holds none the index could list, and would head a section with nothing under it - the same conditions the catalog reads a book by (see BookRepository::publishedQueryBuilder())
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

    // A serie with all its books sorted, the unpublished ones first. The serie itself is looked up whatever its state - a serie in the trash has to be found for its page to answer 410 rather than a plain 404 (see SerieController::display()). Its books are joined whole and the page lists Serie::getShownBooks(): a join filtering them would leave the collection holding part of its rows for the rest of the request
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

    // The images of a serie's books and the faces of its characters, one query each: joined to the books, every image would repeat the whole book and serie. The results are dropped, hydrating them fills the collections of the rows already held
    private function preloadMedias(Serie $serie): void
    {
        $this->getEntityManager()->createQueryBuilder()
            ->select('b', 'bm')
            ->from(Book::class, 'b')
            ->leftJoin('b.medias', 'bm')
            ->where('b.serie = :serie')
            ->setParameter('serie', $serie)
            ->getQuery()
            ->getResult()
        ;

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
