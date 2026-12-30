<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Repository;

use c975L\BookBundle\Entity\BookCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BookCategory>
 */
class BookCategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BookCategory::class);
    }

    // The owners of the given Block rows, their blocks joined: what the front-end "Edit this block" hover button needs to reach the screen a block is composed on (see BookBlockEditUrlProvider)
    /**
     * @param int[] $blockIds
     *
     * @return BookCategory[]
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

    // Public listing for front, sitemap and link picker, excluding trashed and hidden categories
    /**
     * @return BookCategory[]
     */
    public function findAll(?int $number = null): array
    {
        $query = $this->createQueryBuilder('c')
            ->andWhere('c.isDeleted = false')
            ->andWhere('c.hidden = false')
            ->orderBy('c.position', \SortDirection::Ascending)
            ->addOrderBy('c.title', \SortDirection::Ascending)
        ;

        if (null !== $number) {
            $query->setMaxResults($number);
        }

        return $query->getQuery()->getResult();
    }

    // Categories with shown content only, applying the catalog's own book conditions including serie and publication date
    /**
     * @return BookCategory[]
     */
    public function findWithBooks(): array
    {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.books', 'b', 'WITH', 'b.isDeleted = false AND b.hidden = false AND b.newerVersion IS NULL AND b.published IS NOT NULL AND b.published <= :now')
            ->leftJoin('b.serie', 'serie')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('c.isDeleted = false')
            ->andWhere('c.hidden = false')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('c.position', \SortDirection::Ascending)
            ->addOrderBy('c.title', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }
}
