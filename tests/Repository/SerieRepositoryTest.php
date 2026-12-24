<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Repository;

use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Repository\SerieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;

class SerieRepositoryTest extends TestCase
{
    private string $dql = '';

    /** Every DQL the repository handed over, in order: what a listing costing a second query is read on @var list<string> */
    private array $dqls = [];

    /** What the next query answers, the ones after it answering nothing @var list<list<Serie>> */
    private array $results = [];

    // The books are joined whole and filtered when read (see Serie::getShownBooks()): a join filtering them would leave the collection holding part of its rows for the rest of the request
    public function testASeriePageJoinsItsBooksWhole(): void
    {
        $this->createRepository()->findOneBySlugWithSortedBooks('histoires-de-contes-du-soir');

        $this->assertStringContainsString('LEFT JOIN s.books b WHERE s.slug = :slug', $this->dql);
    }

    // The list of series holds those a reader can open a book from: one whose books are all replaced offers nothing to browse
    public function testTheSeriesListingCountsOnlyBooksStillBrowsed(): void
    {
        $this->createRepository()->findWithBooks();

        $this->assertStringContainsString('b.isDeleted = false AND b.hidden = false AND b.newerVersion IS NULL', $this->dql);
    }

    // The two indexes split the series rather than each listing them all: what a serie declares decides which one holds it
    public function testTheBooksListingLeavesOutTheSeriesTellingPlanches(): void
    {
        $this->createRepository()->findWithBooks();

        $this->assertStringContainsString('(s.kind IS NULL OR s.kind = :kind)', $this->dql);
    }

    public function testThePlanchesListingLeavesOutTheSeriesTellingBooks(): void
    {
        $this->createRepository()->findWithStrips();

        $this->assertStringContainsString('(s.kind IS NULL OR s.kind = :kind)', $this->dql);
    }

    // The listing of planches holds series, not planches: what it tests is only there to leave out a serie holding none
    public function testThePlanchesListingHoldsSeriesTellingAtLeastOne(): void
    {
        $this->createRepository()->findWithStrips();

        $this->assertStringContainsString('EXISTS (SELECT st.id FROM ' . Strip::class . ' st WHERE st.serie = s AND st.isDeleted = false', $this->dql);
    }

    // A serie whose planches are all to come leads to an empty list: it waits for its first one to be out
    public function testASerieHoldingOnlyPlanchesToComeIsNotListed(): void
    {
        $this->createRepository()->findWithStrips();

        $this->assertStringContainsString('st.published IS NOT NULL AND st.published <= :now', $this->dql);
    }

    // A serie set aside leaves every public list at once - the front's, the sitemap's and the link picker's, all three reading this very method (see Entity\Trait\HideableTrait)
    public function testTheListingLeavesOutTheSeriesSetAside(): void
    {
        $this->createRepository()->findAll();

        $this->assertStringContainsString('s.hidden = false', $this->dql);
    }

    // On the books as well as on the serie: one whose every book is set aside heads a section with nothing under it
    public function testASerieHoldingOnlyBooksSetAsideIsNotListed(): void
    {
        $this->createRepository()->findWithBooks();

        $this->assertStringContainsString('s.hidden = false', $this->dql);
        $this->assertStringContainsString('b.hidden = false', $this->dql);
    }

    public function testASerieHoldingOnlyPlanchesSetAsideIsNotListed(): void
    {
        $this->createRepository()->findWithStrips();

        $this->assertStringContainsString('s.hidden = false', $this->dql);
        $this->assertStringContainsString('st.hidden = false', $this->dql);
    }

    // The serie itself is looked up whatever its state - its page answers 410 out of the trash and 404 set aside, which both need the row
    public function testASeriePageFindsTheSerieWhateverItsState(): void
    {
        $this->createRepository()->findOneBySlugWithSortedBooks('histoires-de-contes-du-soir');

        $this->assertStringNotContainsString('s.hidden', $this->dql);
        $this->assertStringNotContainsString('s.isDeleted', $this->dql);
    }

    // The covers the cards of the listing read, in one query for the whole list: the collection cannot be joined into the listing itself, whose setMaxResults() would then cut rows and not series
    public function testTheCoversOfTheListingAreReadInOneQueryForTheWholeList(): void
    {
        $repository = $this->createRepository();
        $this->results = [[$this->serie(1), $this->serie(2)]];

        $repository->findAll(6);

        $this->assertCount(2, $this->dqls);
        $this->assertStringContainsString('LEFT JOIN s.medias medias', $this->dql);
        $this->assertStringContainsString('s.id IN (:ids)', $this->dql);
    }

    // Nothing listed, nothing to read
    public function testAnEmptyListingAsksForNoCoverAtAll(): void
    {
        $this->createRepository()->findAll(6);

        $this->assertCount(1, $this->dqls);
    }

    // A serie as the listing hands it over: only its id is read, the covers query being built on that alone
    private function serie(int $id): Serie
    {
        $serie = new Serie();
        new \ReflectionProperty(Serie::class, 'id')->setValue($serie, $id);

        return $serie;
    }

    // The query the repository builds is read back through the DQL the entity manager is handed, the rest of it being Doctrine's own
    private function createRepository(): SerieRepository
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getClassMetadata')->willReturnMap([
            [Serie::class, new ClassMetadata(Serie::class)],
        ]);
        $entityManager->method('createQueryBuilder')->willReturnCallback(fn (): QueryBuilder => new QueryBuilder($entityManager));
        $entityManager->method('createQuery')->willReturnCallback(function (string $dql): Query {
            $this->dql = $dql;
            $this->dqls[] = $dql;

            $query = $this->createStub(Query::class);
            $query->method('setParameters')->willReturnSelf();
            $query->method('setFirstResult')->willReturnSelf();
            $query->method('setMaxResults')->willReturnSelf();
            $query->method('getResult')->willReturn(array_shift($this->results) ?? []);
            $query->method('getOneOrNullResult')->willReturn(null);

            return $query;
        });

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturnMap([
            [Serie::class, $entityManager],
        ]);

        return new SerieRepository($registry);
    }
}
