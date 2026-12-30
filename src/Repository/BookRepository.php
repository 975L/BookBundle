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
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookLink;
use c975L\BookBundle\Entity\BookPrintable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 *
 * @method Book|null find($id, $lockMode = null, $lockVersion = null)
 * @method Book|null findOneBy(array $criteria, array $orderBy = null)
 * @method Book[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BookRepository extends ServiceEntityRepository
{
    use BookCoversTrait;

    // The fewest characters a slug cut short must keep to be read as the start of one: below it, too many slugs open alike for the guess to mean anything (see findOneBySlugPrefix())
    public const int SLUG_PREFIX_MIN_LENGTH = 10;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    // The owners of the given Block rows, their blocks joined: what the front-end "Edit this block" hover button needs to reach the screen a block is composed on (see BookBlockEditUrlProvider)
    /**
     * @param int[] $blockIds
     *
     * @return Book[]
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

    // Overrides the Doctrine inheritance so that no caller ever gets the trashed books back
    /**
     * @return Book[] Returns an array of Book objects
     */
    public function findAll(): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.isDeleted = false')
            ->orderBy('b.title', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Book[] Returns an array of Book objects
     */
    public function findAllPublished(?int $number = null, ?string $language = null): array
    {
        $query = $this->publishedQueryBuilder($language);

        if (null !== $number) {
            $query->setMaxResults($number);
        }

        return $this->withBookCovers($query->getQuery()->getResult());
    }

    // One page of the catalog, cut in SQL rather than out of every book
    /** @return Book[] */
    public function findPagePublished(int $offset, int $limit): array
    {
        return $this->withBookCovers($this->publishedQueryBuilder()
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult());
    }

    // The catalog's books not posted yet, the most recently published first - what a post's content is chosen among, in the series given, every one when none is
    /**
     * @param list<string> $excludedIds
     * @param list<int>    $serieIds
     *
     * @return list<Book>
     */
    public function findPostableLatest(array $excludedIds, int $limit, array $serieIds = []): array
    {
        $query = $this->publishedQueryBuilder()->setMaxResults($limit);

        if ([] !== $excludedIds) {
            $query->andWhere('b.id NOT IN (:excluded)')->setParameter('excluded', array_map(intval(...), $excludedIds));
        }

        if ([] !== $serieIds) {
            $query->andWhere('IDENTITY(b.serie) IN (:series)')->setParameter('series', $serieIds);
        }

        return array_values($this->withBookCovers($query->getQuery()->getResult()));
    }

    // One category's books in catalog order, nothing when the slug matches no category
    /**
     * @return Book[]
     */
    public function findPublishedByCategory(string $slug, ?int $number = null): array
    {
        $query = $this->publishedQueryBuilder()
            ->innerJoin('b.categories', 'category')
            ->andWhere('category.slug = :categorySlug')
            ->andWhere('category.isDeleted = false')
            ->andWhere('category.hidden = false')
            ->setParameter('categorySlug', $slug)
        ;

        if (null !== $number) {
            $query->setMaxResults($number);
        }

        return $this->withBookCovers($query->getQuery()->getResult());
    }

    // Every book whose page answers, replaced versions included, for sitemap and link checker
    /**
     * @return Book[] Returns an array of Book objects
     */
    public function findAllOnline(): array
    {
        return $this->publishedQueryBuilder(null, true)
            ->getQuery()
            ->getResult()
        ;
    }

    // Reachable books for a set of ids, replaced versions included, for wishlist and review pages
    /**
     * @param int[] $ids
     *
     * @return Book[]
     */
    public function findPublishedByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        return $this->publishedQueryBuilder(null, true)
            ->andWhere('b.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;
    }

    // How many books are out, without building a single one of them - what a block asking for "the catalog" needs to know before it decides to print anything
    public function countPublished(?string $language = null): int
    {
        return (int) $this->publishedQueryBuilder($language)
            ->select('COUNT(b.id)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    // Published book count per serie in one query, using the same query builder as other listings
    /**
     * @param int[] $serieIds
     *
     * @return array<int, int> serie id => how many of its books are out, series holding none being absent
     */
    public function countPublishedBySerie(array $serieIds): array
    {
        if ([] === $serieIds) {
            return [];
        }

        $rows = $this->publishedQueryBuilder()
            ->select('IDENTITY(b.serie) AS serieId', 'COUNT(b.id) AS total')
            ->andWhere('b.serie IN (:serieIds)')
            ->setParameter('serieIds', $serieIds)
            ->resetDQLPart('orderBy')
            ->groupBy('b.serie')
            ->getQuery()
            ->getResult()
        ;

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['serieId']] = (int) $row['total'];
        }

        return $counts;
    }

    // Whether a document to print waits for a day still ahead, the same question for the "book_printables" block
    public function hasScheduledPrintables(): bool
    {
        return [] !== $this->getEntityManager()->createQueryBuilder()
            ->select('printable.id')
            ->from(BookPrintable::class, 'printable')
            ->andWhere('printable.publishedOn > :today')
            ->setParameter('today', new \DateTimeImmutable('today'), Types::DATE_IMMUTABLE)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult()
        ;
    }

    // Whether any book awaits a future date, deciding if BookBlockCacheTagProvider caches or renders live
    public function hasScheduled(): bool
    {
        return [] !== $this->createQueryBuilder('b')
            ->select('b.id')
            ->andWhere('b.isDeleted = false')
            // A book set aside stays out of every listing the day its date comes round, so it is no reason to keep rendering them live
            ->andWhere('b.hidden = false')
            ->andWhere('b.published > :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(1)
            ->getQuery()
            ->getResult()
        ;
    }

    // The book a number leads to, preferring the listed version when a replaced one shares the number
    public function findOneByNumber(int $number): ?Book
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.serie', 'serie')
            ->andWhere('b.number = :number')
            ->andWhere('b.newerVersion IS NULL')
            ->andWhere('b.isDeleted = false')
            ->andWhere('b.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->setParameter('number', $number)
            // Two books left sharing a number - a site numbering each language apart - answer in a fixed order rather than in the one the database happens to return
            ->orderBy('b.id', \SortDirection::Ascending)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    // The single book whose slug starts with the input, null if too short or ambiguous, replaced versions ignored
    public function findOneBySlugPrefix(string $prefix): ?Book
    {
        if (\strlen($prefix) < self::SLUG_PREFIX_MIN_LENGTH) {
            return null;
        }

        $books = $this->createQueryBuilder('b')
            ->leftJoin('b.serie', 'serie')
            ->andWhere('b.slug LIKE :prefix')
            ->andWhere('b.newerVersion IS NULL')
            ->andWhere('b.isDeleted = false')
            ->andWhere('b.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->setParameter('prefix', addcslashes($prefix, '%_\\') . '%')
            ->setMaxResults(2)
            ->getQuery()
            ->getResult()
        ;

        return 1 === \count($books) ? $books[0] : null;
    }

    // Every readable book, newest first, dated by the book itself and without replaced versions
    private function publishedQueryBuilder(?string $language = null, bool $includeReplaced = false): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('b')
            ->leftJoin('b.serie', 'serie')
            ->andWhere('b.isDeleted = false')
            // A book set aside by its editor leaves every one of these lists, the sitemap included, until the box is unticked (see Entity\Trait\HideableTrait)
            ->andWhere('b.hidden = false')
            // Excludes books of hidden series in the query, covering form, switch, import and fixtures alike
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('b.published IS NOT NULL AND b.published <= :now')
            ->orderBy('b.published', \SortDirection::Descending)
            // Two books published the same day keep one order from a page to the next, the last added first
            ->addOrderBy('b.id', \SortDirection::Descending)
            ->setParameter('now', new \DateTimeImmutable())
        ;

        // A book replaced by a newer version keeps its page and its place in the sitemap, it only stops being browsed
        if (!$includeReplaced) {
            $queryBuilder->andWhere('b.newerVersion IS NULL');
        }

        // A book and its translation are two rows: a list mixing them reads as a bug to a visitor looking for their own language
        if (null !== $language) {
            $queryBuilder
                ->andWhere('b.language = :language')
                ->setParameter('language', $language)
            ;
        }

        return $queryBuilder;
    }

    /**
     * @return Book[] Returns an array of Book objects
     */
    public function findAllToBePublished(): array
    {
        $books = $this->createQueryBuilder('b')
            ->leftJoin('b.serie', 'serie')
            ->andWhere('b.isDeleted = false')
            ->andWhere('b.newerVersion IS NULL')
            // The block announcing what is coming is a public one: a book set aside, or one of a serie set aside, is no more announced than it is listed
            ->andWhere('b.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('b.published > :now OR b.published IS NULL')
            ->orderBy('b.published', \SortDirection::Descending)
            ->addOrderBy('b.id', \SortDirection::Descending)
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->getResult()
        ;

        return $this->withBookCovers($books);
    }

    // Books with printable documents today, documents joined for one query, filtering with EXISTS to keep collections whole
    /** @return Book[] */
    public function findAllWithPrintables(): array
    {
        return $this->publishedQueryBuilder()
            ->andWhere('EXISTS (SELECT 1 FROM ' . BookPrintable::class . ' printable WHERE printable.book = b AND printable.name IS NOT NULL AND (printable.publishedOn IS NULL OR printable.publishedOn <= :today))')
            ->leftJoin('b.printables', 'printables')
            ->addSelect('printables')
            ->setParameter('today', new \DateTimeImmutable('today'), Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getResult()
        ;
    }

    // Published books with an ISBN edition missing that link kind, newest first, using EXISTS to keep collections whole
    /** @return Book[] */
    public function findAllWithoutLink(string $kind): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.serie', 'serie')
            ->addSelect('serie')
            ->innerJoin('b.editions', 'edition')
            ->addSelect('edition')
            ->andWhere('b.isDeleted = false')
            ->andWhere('b.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('b.newerVersion IS NULL')
            ->andWhere('b.published <= :now')
            ->andWhere('EXISTS (SELECT isbnEdition.id FROM ' . BookEdition::class . " isbnEdition WHERE isbnEdition.book = b AND isbnEdition.isbn IS NOT NULL AND isbnEdition.isbn <> '')")
            ->andWhere('NOT EXISTS (SELECT link.id FROM ' . BookLink::class . ' link WHERE link.book = b AND link.kind = :kind)')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('kind', $kind)
            ->orderBy('b.published', \SortDirection::Descending)
            ->addOrderBy('b.id', \SortDirection::Descending)
            ->getQuery()
            ->getResult()
        ;
    }

    // ONIX feed books with an ISBN edition, upcoming included, undated excluded, replaced versions only via out-of-print editions
    /** @return Book[] */
    public function findAllForOnix(): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.serie', 'serie')
            ->addSelect('serie')
            ->innerJoin('b.editions', 'edition')
            ->addSelect('edition')
            ->leftJoin('edition.files', 'editionFile')
            ->addSelect('editionFile')
            // Whole, the trashed ones being left out where the feed reads them (see BookOnixBuilder::subjects())
            ->leftJoin('b.categories', 'category')
            ->addSelect('category')
            ->leftJoin('b.medias', 'media')
            ->addSelect('media')
            ->andWhere('b.isDeleted = false')
            ->andWhere('b.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('b.newerVersion IS NULL OR edition.outOfPrint = true')
            ->andWhere('b.published IS NOT NULL')
            ->andWhere("edition.isbn IS NOT NULL AND edition.isbn <> ''")
            ->orderBy('b.published', \SortDirection::Descending)
            ->addOrderBy('b.id', \SortDirection::Descending)
            ->getQuery()
            ->getResult()
        ;
    }

    // Every file of the books the caller already holds, read in one query rather than one per book: what the listening pages need, where a listing of cards reads the covers alone (see BookCoversTrait)
    /** @param Book[] $books */
    public function withMedias(array $books): void
    {
        $ids = array_values(array_filter(array_map(static fn (Book $book): ?int => $book->getId(), $books)));

        if ([] === $ids) {
            return;
        }

        // The result is dropped on purpose: hydrating it fills the medias collection of the very books the caller already holds
        $this->createQueryBuilder('b')
            ->select('b', 'medias')
            ->leftJoin('b.medias', 'medias')
            ->andWhere('b.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;
    }

    // Loads credits and videos for the whole list in two queries, one join would multiply rows
    /** @param Book[] $books */
    public function withCreditsAndVideos(array $books): void
    {
        $ids = array_values(array_filter(array_map(static fn (Book $book): ?int => $book->getId(), $books)));

        if ([] === $ids) {
            return;
        }

        // The results are dropped on purpose: hydrating them fills the relations of the very books the caller already holds
        $this->createQueryBuilder('b')
            ->select('b', 'author', 'illustrator', 'serie', 'serieAuthor', 'serieIllustrator', 'credits', 'contributor')
            ->leftJoin('b.author', 'author')
            ->leftJoin('b.illustrator', 'illustrator')
            ->leftJoin('b.serie', 'serie')
            ->leftJoin('serie.author', 'serieAuthor')
            ->leftJoin('serie.illustrator', 'serieIllustrator')
            ->leftJoin('b.contributors', 'credits')
            ->leftJoin('credits.contributor', 'contributor')
            ->andWhere('b.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;

        $this->createQueryBuilder('b')
            ->select('b', 'videos')
            ->leftJoin('b.videos', 'videos')
            ->andWhere('b.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;
    }

    // The drawings to colour of the books the caller already holds, read in one query rather than one per book (see ListenJsonController)
    /** @param list<Book> $books */
    public function withColorings(array $books): void
    {
        $ids = array_values(array_filter(array_map(static fn (Book $book): ?int => $book->getId(), $books)));

        if ([] === $ids) {
            return;
        }

        // The results are dropped on purpose: hydrating them fills the relation of the very books the caller already holds
        $this->createQueryBuilder('b')
            ->select('b', 'colorings')
            ->leftJoin('b.colorings', 'colorings')
            ->andWhere('b.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;
    }

    // The languages the catalog is actually written in, so a list can be offered per language without any site having to declare which ones it publishes
    /** @return list<string> */
    public function findLanguages(): array
    {
        $rows = $this->createQueryBuilder('b')
            ->select('DISTINCT b.language')
            ->leftJoin('b.serie', 'serie')
            ->andWhere('b.isDeleted = false')
            // A language whose every book is set aside is no language the catalog is written in any more, and would offer a list with nothing in it
            ->andWhere('b.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('b.language IS NOT NULL')
            ->orderBy('b.language', \SortDirection::Ascending)
            ->getQuery()
            ->getSingleColumnResult()
        ;

        return array_values(array_filter($rows, static fn (?string $language): bool => null !== $language && '' !== $language));
    }

    // Book search, within one serie when "$serieId" is set, replaced books included since lists no longer show them
    public function search(string $query, ?int $serieId = null): array
    {
        if (empty($query)) {
            return [];
        }

        $builder = $this->createQueryBuilder('b')
            ->leftJoin('b.serie', 'serie')
        ;

        if (null !== $serieId) {
            $builder
                ->andWhere('b.serie = :serie')
                ->setParameter('serie', $serieId)
            ;
        }

        return $this->withBookCovers($builder
            ->andWhere('b.title LIKE :query')
            ->andWhere('b.isDeleted = false')
            ->andWhere('b.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('b.published IS NOT NULL')
            ->andWhere('b.published <= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('b.published', \SortDirection::Descending)
            ->getQuery()
            ->getResult());
    }
}
