<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Repository;

use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Repository\StripRepository;
use c975L\ConfigBundle\Contract\UserInterface;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\ResolveTargetEntityListener;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;

class StripRepositoryTest extends TestCase
{
    private string $dql = '';

    /**
     * @var list<string>
     */
    private array $dqls = [];

    /**
     * @var list<list<Strip>>
     */
    private array $results = [];

    /**
     * @var array<string, mixed>
     */
    private array $parameters = [];

    // A visitor types words, not plate numbers: a title numbering the plate ("Réplique 042") answers nothing, so the three fields carrying words are the three searched
    public function testSearchReadsTheTitleTheCharactersAndTheSummary(): void
    {
        $this->createRepository()->search('poulet');

        $this->assertStringContainsString('s.title LIKE :query', $this->dql);
        $this->assertStringContainsString('c.name LIKE :query', $this->dql);
        $this->assertStringContainsString('s.summary LIKE :query', $this->dql);
    }

    // The search's DQL handed to Doctrine's own parser on the real mapping: a collection path in a LIKE is refused there, which a captured string never shows
    public function testSearchIsAQueryDoctrineAccepts(): void
    {
        $this->createRepository()->search('poulet', 3);

        $config = ORMSetup::createAttributeMetadataConfig([__DIR__ . '/../../src/Entity'], true);
        $config->enableNativeLazyObjects(true);
        // The site's user is the application's own entity: any mapped one stands in for it, the query never reading it
        $eventManager = new EventManager();
        $resolver = new ResolveTargetEntityListener();
        $resolver->addResolveTargetEntity(UserInterface::class, Contributor::class, []);
        $eventManager->addEventSubscriber($resolver);
        $entityManager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config, $eventManager);

        $this->assertStringContainsString('DISTINCT', $entityManager->createQuery($this->dql)->getSQL());
    }

    // A serie's listing reads its thumbnails in one query for the whole list
    public function testTheMediasOfASeriesListingAreReadInOneQuery(): void
    {
        $repository = $this->createRepository();
        $this->results = [[$this->strip(1), $this->strip(2)]];

        $repository->findAllPublishedBySerie(new Serie());

        $this->assertCount(2, $this->dqls);
        $this->assertStringContainsString('LEFT JOIN s.medias medias', $this->dql);
    }

    // Surrounded by wildcards: what is looked for is a word inside a line of dialogue, never the whole of it
    public function testSearchLooksForTheTermAnywhereInTheField(): void
    {
        $this->createRepository()->search('poulet');

        $this->assertSame('%poulet%', $this->parameters['query'] ?? null);
    }

    // A planche in the trash, one never published and one published later today are all off the site: the search answers exactly what the listing shows
    public function testSearchLeavesOutWhatTheSiteDoesNotServe(): void
    {
        $this->createRepository()->search('poulet');

        $this->assertStringContainsString('s.isDeleted = false', $this->dql);
        $this->assertStringContainsString('s.published IS NOT NULL', $this->dql);
        $this->assertStringContainsString('s.published <= :now', $this->dql);
    }

    // A planche set aside leaves every listing at once - the index, the serie's own page, the character chips, the previous/next bar and the sitemap (see Entity\Trait\HideableTrait)
    public function testTheListingLeavesOutThePlanchesSetAside(): void
    {
        $this->createRepository()->findAllPublished();

        $this->assertStringContainsString('s.hidden = false', $this->dql);
    }

    // A planche of a serie set aside is no more shown than the serie telling it, and the filtering is read here rather than guarded on each of the ways a row is written
    public function testTheListingLeavesOutAPlancheOfASerieSetAside(): void
    {
        $this->createRepository()->findAllPublished();

        $this->assertStringContainsString('serie IS NULL OR serie.hidden = false', $this->dql);
    }

    public function testTheSearchLeavesOutThePlanchesSetAside(): void
    {
        $this->createRepository()->search('tracteur');

        $this->assertStringContainsString('s.hidden = false', $this->dql);
    }

    public function testANumberNeverLeadsToAPlancheSetAside(): void
    {
        $this->createRepository()->findOneByNumber(42);

        $this->assertStringContainsString('s.hidden = false', $this->dql);
    }

    // A link cut short leads to the one planche its slug begins, with the filters a number has
    public function testASlugCutShortLeadsToTheOnePlancheItBegins(): void
    {
        $repository = $this->createRepository();
        $strip = $this->strip(1);
        $this->results = [[$strip]];

        $this->assertSame($strip, $repository->findOneBySlugPrefix('replique-15'));
        $this->assertStringContainsString('s.slug LIKE :prefix', $this->dql);
        $this->assertStringContainsString('s.hidden = false', $this->dql);
        $this->assertStringContainsString('s.published <= :now', $this->dql);
    }

    // Two planches opening alike leave no answer rather than a guess
    public function testASlugCutShortSharedByTwoPlanchesLeadsNowhere(): void
    {
        $repository = $this->createRepository();
        $this->results = [[$this->strip(1), $this->strip(2)]];

        $this->assertNull($repository->findOneBySlugPrefix('replique-09'));
    }

    // The newest first, as everywhere else the planches are listed - and two of the same day on their id, the very tie the navigation from one planche to the next is settled on
    public function testSearchOrdersByPublicationDateDescendingThenById(): void
    {
        $this->createRepository()->search('poulet');

        $this->assertStringContainsString('ORDER BY s.published DESC, s.id DESC', $this->dql);
    }

    // An empty term matches every row through "%%": the query is not run at all rather than answering the whole catalogue
    public function testSearchRunsNoQueryOnAnEmptyTerm(): void
    {
        $this->assertSame([], $this->createRepository()->search(''));
        $this->assertSame('', $this->dql);
    }

    // The number a short link and a numbered url both hand over leads to the planche carrying it
    public function testANumberLeadsToThePlancheCarryingIt(): void
    {
        $this->createRepository()->findOneByNumber(158);

        $this->assertStringContainsString('s.number = :number', $this->dql);
        $this->assertStringContainsString('ORDER BY s.id ASC', $this->dql);
        // What the catalog reads today, never a draft nor a planche in the trash
        $this->assertStringContainsString('s.isDeleted = false', $this->dql);
        $this->assertStringContainsString('s.published IS NOT NULL', $this->dql);
        $this->assertStringContainsString('s.published <= :now', $this->dql);
    }

    // The exact complement of what the listings answer: the veto letting a block be cached at all hangs on it (see BookBlockCacheTagProvider), and a planche dated ahead is the one case an entry would outlive
    public function testAScheduledPublicationIsReadAsTheListingsReadTheirDate(): void
    {
        $this->createRepository()->hasScheduled();

        $this->assertStringContainsString('s.published > :now', $this->dql);
    }

    // One row is enough to answer, where reading the whole catalog would cost a query per block
    public function testAScheduledPublicationIsLookedForOnASingleRow(): void
    {
        $repository = $this->createRepository();

        $this->assertFalse($repository->hasScheduled());
        $this->assertStringContainsString('s.hidden = false', $this->dql);
        $this->assertStringContainsString('s.isDeleted = false', $this->dql);
    }

    // The images a feed reads, in one query for the whole list: the collection cannot be joined into the listing itself, whose setMaxResults() would then cut rows and not planches
    public function testTheMediasOfAListingAreReadInOneQueryForTheWholeList(): void
    {
        $repository = $this->createRepository();
        $this->results = [[$this->strip(1), $this->strip(2)]];

        $repository->findAllPublished(20);

        $this->assertCount(2, $this->dqls);
        $this->assertStringContainsString('LEFT JOIN s.medias medias', $this->dql);
        $this->assertStringContainsString('s.id IN (:ids)', $this->dql);
    }

    // Nothing listed, nothing to read
    public function testAnEmptyListingAsksForNoMediaAtAll(): void
    {
        $this->createRepository()->findPostableLatest([], 48);

        $this->assertCount(1, $this->dqls);
    }

    // A planche as the listing hands it over: only its id is read
    private function strip(int $id): Strip
    {
        $strip = new Strip();
        new \ReflectionProperty(Strip::class, 'id')->setValue($strip, $id);

        return $strip;
    }

    // The query the repository builds is read back through the DQL the entity manager is handed, the rest of it being Doctrine's own
    private function createRepository(): StripRepository
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getClassMetadata')->willReturnMap([
            [Strip::class, new ClassMetadata(Strip::class)],
        ]);
        $entityManager->method('createQueryBuilder')->willReturnCallback(fn (): QueryBuilder => new QueryBuilder($entityManager));
        $entityManager->method('createQuery')->willReturnCallback(function (string $dql): Query {
            $this->dql = $dql;
            $this->dqls[] = $dql;

            $query = $this->createStub(Query::class);
            $query->method('setParameters')->willReturnCallback(function (mixed $parameters) use ($query): Query {
                foreach ($parameters as $parameter) {
                    $this->parameters[$parameter->getName()] = $parameter->getValue();
                }

                return $query;
            });
            $query->method('setFirstResult')->willReturnSelf();
            $query->method('setMaxResults')->willReturnSelf();
            $query->method('getResult')->willReturnCallback(fn (): array => array_shift($this->results) ?? []);
            $query->method('getOneOrNullResult')->willReturn(null);

            return $query;
        });

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturnMap([
            [Strip::class, $entityManager],
        ]);

        return new StripRepository($registry);
    }

    // The search a serie's own page carries asks that serie alone, where the listing of every planche asks the whole site
    public function testSearchHeldInsideASerieOnlyLooksThere(): void
    {
        $this->createRepository()->search('poulet', 3);

        $this->assertStringContainsString('s.serie = :serie', $this->dql);
    }

    // The join reading the serie's own switch is there either way: what a search without a serie drops is the narrowing to one of them
    public function testSearchWithoutASerieLooksEverywhere(): void
    {
        $this->createRepository()->search('poulet');

        $this->assertStringNotContainsString('s.serie = :serie', $this->dql);
        $this->assertStringContainsString('serie IS NULL OR serie.hidden = false', $this->dql);
    }

    // What a post's planche is chosen among: the published ones, those already posted left out, the latest first
    public function testThePostableLatestLeaveOutTheExcludedAndReadLatestFirst(): void
    {
        $this->createRepository()->findPostableLatest(['7'], 48);

        $this->assertStringContainsString('s.id NOT IN (:excluded)', $this->dql);
        $this->assertStringContainsString('s.hidden = false', $this->dql);
        $this->assertStringContainsString('ORDER BY s.published DESC, s.id DESC', $this->dql);
    }

    // Nothing posted yet: no empty NOT IN, which no database accepts
    public function testThePostableLatestWithNothingExcludedHasNoExclusion(): void
    {
        $this->createRepository()->findPostableLatest([], 48);

        $this->assertStringNotContainsString('NOT IN', $this->dql);
    }
}
