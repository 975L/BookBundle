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

        return $this->withCovers($query->getQuery()->getResult());
    }

    // One page of the catalog, cut in SQL rather than out of every book
    /** @return Book[] */
    public function findPagePublished(int $offset, int $limit): array
    {
        return $this->withCovers($this->publishedQueryBuilder()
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

        return array_values($this->withCovers($query->getQuery()->getResult()));
    }

    // The catalog cut down to one category, in the very order the whole catalog reads (see findAllPublished()) - what a "books" block narrowed down to a category prints, and nothing when the slug names no category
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

        return $this->withCovers($query->getQuery()->getResult());
    }

    // Every book whose page answers, the ones a newer version replaces included: what a sitemap lists and what a link checker walks, where the catalog above lists only what a reader browses (see Book::$newerVersion)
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

    // The books behind a set of ids, whatever the order asked for, and only the ones a visitor may reach: what a wishlist and a review page both need before naming one (see BookFavoriteItemProvider). Replaced versions included, their page still answering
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

    // How many books each of the given series has out, in one query for the whole listing rather than one per card - what a rail of series prints under each title. Read through the same query builder as every other listing, so a book set aside, trashed, undated or replaced is counted by none of them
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

    // Whether a book waits for a date still ahead, which is what tells a listing moving on its own from one only ever changed by a save: the answer is what BookBlockCacheTagProvider caches or renders live on. A book left undated is not one of them - it comes out the day someone dates it, which is an event of its own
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

    // The book a number leads to, which a numbered url and a short link both ask for (see BookController::shortcut()). Two rows can carry the same number - a version and the one replacing it - so the one still listed answers, a reader following a number being meant to land on what the catalog reads today (see Book::$newerVersion)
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

    // The one book whose slug opens on what was asked, a link cut short along the way ("/livre/la-neige-et-les-canard"): null when it is too short to tell or when two books open alike, a guess between them being no answer. A version replaced is left aside, as findOneByNumber() does: its slug opens on the book's own (see BookVersionPublisher::previousSlug()), and looked for, it would make every book holding a new version ambiguous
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

    // The catalog: every book a reader can open, the most recently published first. A book is out when its date has come - the only one it carries, its editions having none (see BookEdition). A book replaced by a newer version is not listed: it keeps its page, its ISBN and its place in the sitemap, and is reached from the version that replaces it (see Book::$newerVersion)
    private function publishedQueryBuilder(?string $language = null, bool $includeReplaced = false): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('b')
            ->leftJoin('b.serie', 'serie')
            ->andWhere('b.isDeleted = false')
            // A book set aside by its editor leaves every one of these lists, the sitemap included, until the box is unticked (see Entity\Trait\HideableTrait)
            ->andWhere('b.hidden = false')
            // A book of a serie set aside is no more shown than the serie telling it: reading it here covers every way a row is written - the form, the index switch, the import and the fixtures - where a guard on each of them would not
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

        return $this->withCovers($books);
    }

    // What the "book_printables" block lists: the books a reader can print something from today, a row saved without its file not counting, each with all its documents joined so that the block reads the first one out (Book::getPublishedPrintables()) without a query per book - the filter an EXISTS rather than a join, which would cross the documents with themselves or leave the collection holding part of its rows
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

    // The books out today holding an edition with an ISBN and no link of that kind yet, the latest first - a book set aside, in the trash or replaced left out. The ISBN and the links are read by an EXISTS, a filtered join leaving the collection holding part of its rows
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

    // What the ONIX feed announces: every current book holding an edition with an ISBN, the dated ones still to come included - a store takes preorders - and those with no date left out, being announced for no day at all. A version replaced is announced only by its editions out of print, for the stores to stop selling them. Editions, categories and medias joined in one query, the feed reading them all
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

    // The images the cards of a listing read, loaded in one query for the whole list rather than one per book (see BookSectionsExtension::cover(), which asks each book for its own). Kept out of the listing queries themselves: a to-many join multiplies the rows their setMaxResults() then cuts, and a page of six books would come back short
    /**
     * @param Book[] $books
     *
     * @return Book[] The same books, in the same order, their medias already loaded
     */
    private function withCovers(array $books): array
    {
        $ids = array_values(array_filter(array_map(static fn (Book $book): ?int => $book->getId(), $books)));

        if ([] === $ids) {
            return $books;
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

        return $books;
    }

    // Who made each book and its videos, loaded for the whole list rather than one book at a time (see ListenJsonController::credits()). Two queries rather than one: joining both collections at once would multiply the rows by one another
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

    // Finds books based on search. "$serieId": the search a serie's own page carries, which looks inside that serie alone - the same field asks the whole catalog elsewhere (see book/index.html.twig). A book replaced by a newer version is answered here, where no list shows it any more: the search and the page of the book replacing it are the two ways left to reach it (see Book::$newerVersion)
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

        return $builder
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
            ->getResult()
        ;
    }
}
