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
use c975L\BookBundle\Entity\BookContributor;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Contributor>
 */
class ContributorRepository extends ServiceEntityRepository
{
    use BookCoversTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contributor::class);
    }

    // The owners of the given Block rows, their blocks joined: what the front-end "Edit this block" hover button needs to reach the screen a block is composed on (see BookBlockEditUrlProvider)
    /**
     * @param int[] $blockIds
     *
     * @return Contributor[]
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
     * @return Contributor[] Returns an array of Contributor objects
     */
    public function findAll(?int $number = null): array
    {
        $query = $this->createQueryBuilder('c')
            ->andWhere('c.isDeleted = false')
            // Public listing for front, sitemap and link picker, excluding hidden people
            ->andWhere('c.hidden = false')
            ->orderBy('c.position', \SortDirection::Ascending)
            ->addOrderBy('c.name', \SortDirection::Ascending)
        ;

        if (null !== $number) {
            $query->setMaxResults($number);
        }

        return $query->getQuery()->getResult();
    }

    // People credited by a shown book or serie, the others staying off the index until a book names them
    /**
     * @return Contributor[]
     */
    public function findCredited(): array
    {
        $contributors = $this->createQueryBuilder('c')
            ->leftJoin('c.medias', 'm')
            ->addSelect('m')
            ->andWhere('c.isDeleted = false')
            ->andWhere('c.hidden = false')
            // Five EXISTS rather than joins, which cost five million rows and forty-five seconds for thirteen people
            ->andWhere(
                'EXISTS (SELECT ab.id FROM ' . Book::class . ' ab WHERE ab.author = c AND ab.isDeleted = false AND ab.hidden = false AND ab.newerVersion IS NULL)'
                . ' OR EXISTS (SELECT ib.id FROM ' . Book::class . ' ib WHERE ib.illustrator = c AND ib.isDeleted = false AND ib.hidden = false AND ib.newerVersion IS NULL)'
                . ' OR EXISTS (SELECT asr.id FROM ' . Serie::class . ' asr WHERE asr.author = c AND asr.isDeleted = false AND asr.hidden = false)'
                . ' OR EXISTS (SELECT isr.id FROM ' . Serie::class . ' isr WHERE isr.illustrator = c AND isr.isDeleted = false AND isr.hidden = false)'
                . ' OR EXISTS (SELECT cr.id FROM ' . BookContributor::class . ' cr JOIN cr.book cb WHERE cr.contributor = c AND cb.isDeleted = false AND cb.hidden = false AND cb.newerVersion IS NULL)'
            )
            ->orderBy('c.position', \SortDirection::Ascending)
            ->addOrderBy('c.name', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;

        $this->preloadRoles($contributors);

        return $contributors;
    }

    // Preloads the collections getRoles() reads, one query each, unfiltered so holdsContent() still sees every row
    /**
     * @param Contributor[] $contributors
     */
    private function preloadRoles(array $contributors): void
    {
        if ([] === $contributors) {
            return;
        }

        // The books they signed or illustrated
        foreach (['authoredBooks', 'illustratedBooks'] as $association) {
            $this->preloadQueryBuilder($contributors)
                ->leftJoin('c.' . $association, 'books')
                ->addSelect('books')
                ->getQuery()
                ->getResult()
            ;
        }

        // The series they signed or illustrated
        foreach (['authoredSeries', 'illustratedSeries'] as $association) {
            $this->preloadQueryBuilder($contributors)
                ->leftJoin('c.' . $association, 'series')
                ->addSelect('series')
                ->getQuery()
                ->getResult()
            ;
        }

        // The credited parts and the book each of them names, in the same query: getRoles() reads the book of every credit, and a book left as a proxy costs one query per row
        $this->preloadQueryBuilder($contributors)
            ->leftJoin('c.credits', 'credit')
            ->addSelect('credit')
            ->leftJoin('credit.book', 'creditedBook')
            ->addSelect('creditedBook')
            ->getQuery()
            ->getResult()
        ;
    }

    // The people every preload query reads on, the collection it fills being the only thing that changes from one to the next
    /**
     * @param Contributor[] $contributors
     */
    private function preloadQueryBuilder(array $contributors): QueryBuilder
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c IN (:contributors)')
            ->setParameter('contributors', $contributors)
        ;
    }

    // A person with their credits, found even if trashed so the page answers 410, trashed or hidden works dropping off
    public function findOneBySlugWithWorks(string $slug): ?Contributor
    {
        // The person and their portrait, the one collection this query carries: what the page prints around them - blocks, books, series, credits - is filled below, one query each
        $contributor = $this->createQueryBuilder('c')
            ->leftJoin('c.medias', 'm')
            ->addSelect('m')
            ->andWhere('c.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        if (null === $contributor) {
            return null;
        }

        $this->preloadWorks($contributor);

        return $contributor;
    }

    // Loads each collection separately and whole, since one joined query crossed billions of rows and MariaDB gave up
    private function preloadWorks(Contributor $contributor): void
    {
        // Where the site says the rest in its own words, read by the template as contributor.blocks
        $this->preloadQueryBuilder([$contributor])
            ->leftJoin('c.blocks', 'blocks')
            ->addSelect('blocks')
            ->getQuery()
            ->getResult()
        ;

        // The books they signed or illustrated
        foreach (['authoredBooks', 'illustratedBooks'] as $association) {
            $this->preloadQueryBuilder([$contributor])
                ->leftJoin('c.' . $association, 'books')
                ->addSelect('books')
                // The serie, read by Book::isShownInCatalog() for each of them
                ->leftJoin('books.serie', 'booksSerie')
                ->addSelect('booksSerie')
                ->getQuery()
                ->getResult()
            ;
        }

        // The series they signed or illustrated
        foreach (['authoredSeries', 'illustratedSeries'] as $association) {
            $this->preloadQueryBuilder([$contributor])
                ->leftJoin('c.' . $association, 'series')
                ->addSelect('series')
                ->leftJoin('series.medias', 'seriesMedias')
                ->addSelect('seriesMedias')
                ->getQuery()
                ->getResult()
            ;
        }

        // What they narrated or translated - Contributor::getBooks() merges the three
        $this->preloadQueryBuilder([$contributor])
            ->leftJoin('c.credits', 'credit')
            ->addSelect('credit')
            ->leftJoin('credit.book', 'creditedBook')
            ->addSelect('creditedBook')
            ->leftJoin('creditedBook.serie', 'creditedBookSerie')
            ->addSelect('creditedBookSerie')
            ->getQuery()
            ->getResult()
        ;

        // The covers of all those books, whichever part credits them
        $this->withBookCovers($contributor->getBooks());
    }

    // Person by name for migration and old imports, never a trashed one since their page answers 410
    public function findOneByName(string $name): ?Contributor
    {
        return $this->findOneBy(['name' => $name, 'isDeleted' => false]);
    }
}
