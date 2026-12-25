<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Repository;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookMedia;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\CharacterMedia;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Repository\ContributorRepository;
use c975L\BookBundle\Repository\SerieRepository;
use c975L\BookBundle\Repository\StripRepository;
use c975L\BookBundle\Twig\BookSectionsExtension;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\UiBundle\Entity\Block;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Logging\Middleware;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\UnderscoreNamingStrategy;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\PersistentCollection;
use Doctrine\ORM\Tools\ResolveTargetEntityListener;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

// The listings read from a real database: their order, their whole collections and the number of queries they cost
#[RequiresPhpExtension('pdo_sqlite')]
class ListingsOnADatabaseTest extends TestCase
{
    private EntityManager $entityManager;

    private ManagerRegistry $registry;

    /** @var \ArrayObject<int, string> */
    private \ArrayObject $queries;

    // An empty database in memory, the statements it runs kept
    protected function setUp(): void
    {
        $this->queries = $queries = new \ArrayObject();
        $logger = new class ($queries) extends AbstractLogger {
            /** @param \ArrayObject<int, string> $queries */
            public function __construct(private readonly \ArrayObject $queries)
            {
            }

            // Keeps the statements run, the connection's own messages carrying none
            public function log($level, string | \Stringable $message, array $context = []): void
            {
                if (isset($context['sql'])) {
                    $this->queries->append($context['sql']);
                }
            }
        };

        $config = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__, 2) . '/src/Entity', \dirname(new \ReflectionClass(Block::class)->getFileName())], true);
        $config->enableNativeLazyObjects(true);
        $config->setNamingStrategy(new UnderscoreNamingStrategy());
        $config->setUseSchemaEditorApi(true);
        $config->setMiddlewares([new Middleware($logger)]);
        // The site's user is the application's own entity: any mapped one stands in for it
        $resolver = new ResolveTargetEntityListener();
        $resolver->addResolveTargetEntity(UserInterface::class, Contributor::class, []);
        $eventManager = new EventManager();
        $eventManager->addEventSubscriber($resolver);
        $this->entityManager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config, $eventManager);
        new SchemaTool($this->entityManager)->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());

        $this->registry = $this->createStub(ManagerRegistry::class);
        $this->registry->method('getManagerForClass')->willReturn($this->entityManager);

        $this->fill();
    }

    // A serie of five books out the same day and one undated, two pages each and a cover but for the undated one, five planches bearing one number, and a character of another serie sharing the slug of one of its own
    private function fill(): void
    {
        $now = new \DateTimeImmutable('2026-01-01');
        $author = new Contributor()->setName('Author')->setSlug('author')->setCreation($now)->setModification($now);
        $this->entityManager->persist($author);
        $serie = new Serie()->setTitle('serie-1')->setSlug('serie-1')->setCreation($now)->setModification($now);
        $empty = new Serie()->setTitle('serie-2')->setSlug('serie-2')->setCreation($now)->setModification($now);
        $characters = [];
        foreach ([['speaker', $serie], ['other', $serie], ['speaker', $empty]] as [$slug, $owner]) {
            $character = new Character()->setName($slug)->setSlug($slug)->addMedia(new CharacterMedia()->setName('face-' . \count($characters))->setUpdatedAt($now));
            $owner->addCharacter($character);
            $characters[] = $character;
        }
        $this->entityManager->persist($serie);
        $this->entityManager->persist($empty);

        foreach (range(1, 6) as $number) {
            $book = new Book()->setTitle('book-' . $number)->setSlug('book-' . $number)->setPublished(6 === $number ? null : $now)->setSerie($serie)->setAuthor($author)->setCreation($now)->setModification($now);
            foreach ([2, 1] as $position) {
                $book->addMedia(new BookMedia()->setKind('page')->setName('book-' . $number . '-page-' . $position . '.webp')->setPosition($position)->setUpdatedAt($now));
            }
            if (6 !== $number) {
                $book->addCover(new BookMedia()->setName('book-' . $number . '-cover.webp')->setPosition(3)->setUpdatedAt($now));
            }
            $this->entityManager->persist($book);
        }
        foreach (range(1, 5) as $number) {
            $strip = new Strip()->setTitle('strip-' . $number)->setSlug('strip-' . $number)->setNumber(1)->setPublished($now)->setSerie($serie)->setCreation($now)->setModification($now);
            foreach ($number > 3 ? [] : $characters as $character) {
                $strip->addCharacter($character);
            }
            $this->entityManager->persist($strip);
        }
        $this->entityManager->flush();
        $this->start();
    }

    // The pages of the catalog put end to end are the catalog, books of the same day included
    public function testThePagesOfTheCatalogFollowIt(): void
    {
        $repository = new BookRepository($this->registry);
        $catalog = $this->slugs($repository->findAllPublished());
        $pages = array_map(fn (int $offset): array => $this->slugs($repository->findPagePublished($offset, 2)), [0, 2, 4, 6]);

        $this->assertSame(['book-5', 'book-4', 'book-3', 'book-2', 'book-1'], $catalog);
        $this->assertSame($catalog, array_merge(...$pages));
        $this->assertSame(5, $repository->countPublished());
    }

    // The same for the planches of a serie, one spoken by two characters of the same slug counted and listed once
    public function testThePagesOfASerieFollowItsPlanches(): void
    {
        $repository = new StripRepository($this->registry);
        $serie = $this->serie();

        foreach (['' => 5, 'speaker' => 3, 'nobody' => 0] as $character => $count) {
            $listing = $this->slugs($repository->findAllPublishedBySerie($serie, null, $character));
            $pages = array_map(fn (int $offset): array => $this->slugs($repository->findPagePublishedBySerie($serie, $offset, 2, $character)), [0, 2, 4]);

            $this->assertCount($count, $listing);
            $this->assertSame($listing, array_merge(...$pages));
            $this->assertSame($count, $repository->countPublishedBySerie($serie, $character));
        }
    }

    // A draw reads the planches drawn and no other
    public function testADrawReadsOnlyItsPlanches(): void
    {
        $repository = new StripRepository($this->registry);
        $strips = $repository->findRandomPublishedBySerie($this->serie(), 2);

        $this->assertCount(2, array_unique($this->slugs($strips)));
        $this->assertCount(2, $this->entityManager->getUnitOfWork()->getIdentityMap()[Strip::class]);
        $this->assertCount(5, $repository->findRandomPublishedBySerie($this->serie(), 50));
        $this->assertSame([], $repository->findRandomPublishedBySerie(new SerieRepository($this->registry)->findOneBy(['slug' => 'serie-2']), 2));
    }

    // The page of a serie holds its books in order with their cover, its characters with their face, in three queries, and counts its planches without loading them
    public function testASeriePageReadsItsCoversAndCharacters(): void
    {
        $serie = new SerieRepository($this->registry)->findOneBySlugWithSortedBooks('serie-1');

        $this->assertCount(3, $this->queries);
        $this->assertSame('book-6', $serie->getBooks()->first()->getSlug());
        $this->assertCount(6, $serie->getBooks());
        $this->assertOnlyCoversAreRead($serie->getShownBooks());
        $this->assertCount(2, $serie->getCharacters());
        foreach ($serie->getCharacters() as $character) {
            $this->assertStringStartsWith('face-', (string) $character->getMedia()?->getName());
        }
        $this->assertCount(3, $this->queries);

        $strips = $serie->getStrips();
        $this->assertInstanceOf(PersistentCollection::class, $strips);
        $this->assertFalse($strips->isEmpty());
        $this->assertFalse($strips->isInitialized());
        $this->assertCount(4, $this->queries);
    }

    // A listing of cards reads the covers and no page, in the one query following its own
    public function testAListingOfCardsReadsOnlyTheCovers(): void
    {
        $repository = new BookRepository($this->registry);

        foreach ([$repository->findAllPublished(...), static fn (): array => $repository->findPagePublished(0, 6), static fn (): array => $repository->search('book')] as $listing) {
            $this->start();
            $books = $listing();

            $this->assertCount(5, $books);
            $this->assertCount(2, $this->queries);
            $this->assertOnlyCoversAreRead($books);
        }
    }

    // A book holding no cover shows its first page, and the medias of a book read for its cover are whole once asked for
    public function testTheMediasStayWholeBehindTheCover(): void
    {
        $serie = $this->serie();
        foreach ($serie->getBooks() as $book) {
            $book->setPublished(new \DateTimeImmutable('2026-01-01'));
        }
        $this->entityManager->flush();
        $this->start();

        $books = [];
        foreach (new BookRepository($this->registry)->findAllPublished() as $book) {
            $books[$book->getSlug()] = $book;
        }

        $this->assertSame('book-6-page-1.webp', BookSectionsExtension::cover($books['book-6'])?->getName());
        $this->assertSame(['book-1-page-1.webp', 'book-1-page-2.webp', 'book-1-cover.webp'], $this->mediaNames($books['book-1']));

        // The loaded medias answer from then on, a cover changed since the listing included
        $cover = BookSectionsExtension::cover($books['book-1']);
        $this->assertInstanceOf(BookMedia::class, $cover);
        $books['book-1']->removeMedia($cover);
        $this->assertSame('book-1-page-1.webp', BookSectionsExtension::cover($books['book-1'])?->getName());
    }

    // The listening pages read every file of the books listed for their covers, in one query
    public function testTheMediasOfAListAreReadWhole(): void
    {
        $repository = new BookRepository($this->registry);
        $books = $repository->findAllPublished();
        $repository->withMedias($books);

        $this->assertCount(3, $this->queries);
        foreach ($books as $book) {
            $this->assertCount(3, $this->mediaNames($book));
        }
        $this->assertCount(3, $this->queries);
    }

    // Each index lists a serie once, however many books or planches it holds, and none holding nothing
    public function testTheIndexesListOnlyTheSeriesHoldingSomething(): void
    {
        $repository = new SerieRepository($this->registry);

        $this->assertSame(['serie-1'], $this->slugs($repository->findWithBooks()));
        $this->assertSame(['serie-1'], $this->slugs($repository->findWithStrips()));
    }

    // The page of a person lists the books the catalog shows without a query for their serie, and the index says their roles without one either
    public function testAPersonPageReadsTheSerieOfTheirBooks(): void
    {
        $repository = new ContributorRepository($this->registry);
        $contributor = $repository->findOneBySlugWithWorks('author');
        $count = \count($this->queries);

        $this->assertCount(6, $contributor->getBooks());
        $this->assertCount($count, $this->queries);
        $this->assertOnlyCoversAreRead($contributor->getBooks());

        $this->start();
        $contributor = $repository->findCredited()[0];
        $count = \count($this->queries);

        $this->assertSame(['author'], $contributor->getRoles());
        $this->assertCount($count, $this->queries);
    }

    // Every book shows its cover, or its first page for want of one, without a query, and none has loaded its medias for it
    /** @param Book[] $books */
    private function assertOnlyCoversAreRead(array $books): void
    {
        $count = \count($this->queries);

        $this->assertNotEmpty($books);
        foreach ($books as $book) {
            $medias = $book->getMedias();
            $this->assertSame($book->getSlug() . ('book-6' === $book->getSlug() ? '-page-1' : '-cover') . '.webp', BookSectionsExtension::cover($book)?->getName());
            $this->assertInstanceOf(PersistentCollection::class, $medias);
            $this->assertFalse($medias->isInitialized());
        }
        $this->assertCount($count, $this->queries);
    }

    // The files of a book, in their order
    /** @return list<?string> */
    private function mediaNames(Book $book): array
    {
        return array_values($book->getMedias()->map(static fn (BookMedia $media): ?string => $media->getName())->toArray());
    }

    // Empties the entity manager and counts the queries from here
    private function start(): void
    {
        $this->entityManager->clear();
        $this->queries->exchangeArray([]);
    }

    // The serie holding everything
    private function serie(): Serie
    {
        return new SerieRepository($this->registry)->findOneBy(['slug' => 'serie-1']);
    }

    // What a listing is compared by
    /**
     * @param array<Book|Serie|Strip> $rows
     *
     * @return list<?string>
     */
    private function slugs(array $rows): array
    {
        return array_values(array_map(static fn (Book | Serie | Strip $row): ?string => $row->getSlug(), $rows));
    }
}
