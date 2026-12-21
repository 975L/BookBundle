<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Service;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Enum\BookEditionKind;
use c975L\BookBundle\Enum\SerieKind;
use c975L\BookBundle\Enum\StripMediaKind;
use c975L\BookBundle\Service\BookDemoFixtureProvider;
use c975L\BookBundle\Service\BookSampleCatalog;
use c975L\BookBundle\Service\BookTranslator;
use c975L\UiBundle\Entity\Translation;
use c975L\UiBundle\Registry\PlaceholderMediaRegistry;
use c975L\UiBundle\Service\DemoFixtureMediaCopier;
use c975L\UiBundle\Service\DemoFixtureTranslator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\Translation\TranslatorInterface;

class BookDemoFixtureProviderTest extends TestCase
{
    private const string IMAGE = 'showcase/photo.webp';
    private const string COVER = 'showcase/book/le-fil-rouge-1-1.webp';

    private string $projectDir;

    /** @var list<string> */
    private array $temporaryCopies = [];

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/book-demo-test-' . uniqid();
        new Filesystem()->mkdir($this->projectDir . '/public/showcase/book');
        file_put_contents($this->projectDir . '/public/' . self::IMAGE, 'image');
        file_put_contents($this->projectDir . '/public/' . self::COVER, 'cover');
    }

    // The copies handed to VichUploader live in the system's temp directory, where a real load has them moved away - nothing moves them here, so the test takes them back itself
    protected function tearDown(): void
    {
        new Filesystem()->remove([$this->projectDir, ...$this->temporaryCopies]);
    }

    /**
     * @param list<string>                $images
     * @param array<string, list<string>> $keyed
     */
    private function createProvider(array $images = [self::IMAGE], array $keyed = []): BookDemoFixtureProvider
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $registry = $this->createStub(PlaceholderMediaRegistry::class);
        $registry->method('getImages')->willReturn($images);
        $registry->method('getImagesFor')->willReturnCallback(static fn (string $key): array => $keyed[$key] ?? []);

        return new BookDemoFixtureProvider(new BookSampleCatalog(), new DemoFixtureTranslator($translator, ['fr'], 'fr'), $translator, $registry, new DemoFixtureMediaCopier($this->projectDir));
    }

    /** @return list<object> */
    private function fixtures(BookDemoFixtureProvider $provider): array
    {
        $fixtures = iterator_to_array($provider->getDemoFixtures(), false);

        foreach ($fixtures as $entity) {
            if ($entity instanceof Book || $entity instanceof Strip) {
                foreach ($entity->getMedias() as $media) {
                    $this->temporaryCopies[] = (string) $media->getFile()?->getPathname();
                }
            }
        }

        return $fixtures;
    }

    // Serie::$books is the inverse side and nothing cascades off it, so a book yielded before its serie would name one nothing has persisted yet
    public function testTheSeriesComeBeforeTheirBooks(): void
    {
        $seen = [];

        foreach ($this->fixtures($this->createProvider()) as $entity) {
            if ($entity instanceof Serie) {
                $seen[] = $entity->getSlug();

                continue;
            }

            if ($entity instanceof Book) {
                $this->assertContains($entity->getSerie()?->getSlug(), $seen, (string) $entity->getSlug());
            }
        }

        // The two series of books, then the one telling planches
        $this->assertCount(3, $seen);
    }

    // The relation is the owning side and nothing cascades off it, so a book or a serie yielded before the person it credits would name a row nothing has persisted yet
    public function testThePeopleComeBeforeAnythingCreditingThem(): void
    {
        $seen = [];

        foreach ($this->fixtures($this->createProvider()) as $entity) {
            if ($entity instanceof Contributor) {
                $seen[] = $entity->getSlug();

                continue;
            }

            if ($entity instanceof Book || $entity instanceof Serie) {
                $this->assertContains($entity->getAuthor()?->getSlug(), $seen, (string) $entity->getSlug());
            }
        }

        $this->assertSame(['camille-ferrand', 'noe-berthier'], $seen);
    }

    // The one illustrated book credits the second person, so the line a book's page prints for an illustrator has something to print
    public function testTheIllustratedBookCreditsTheOtherPerson(): void
    {
        $illustrated = array_filter(
            $this->fixtures($this->createProvider()),
            static fn (object $e): bool => $e instanceof Book && null !== $e->getIllustrator(),
        );

        $this->assertCount(1, $illustrated);
        $this->assertSame('noe-berthier', reset($illustrated)->getIllustrator()?->getSlug());
    }

    // The "to be published" rail reads a book with no date: without one, the block has nothing to list
    public function testOneBookIsStillToBePublished(): void
    {
        $books = array_filter($this->fixtures($this->createProvider()), static fn (object $e): bool => $e instanceof Book);

        $this->assertCount(4, $books);

        $toBePublished = array_filter($books, static fn (Book $book): bool => null === $book->getPublished());

        $this->assertCount(1, $toBePublished);
    }

    // Every other date is written down, so a demo reloaded between two takes of the same recorded sequence reads the same back
    public function testThePublishedBooksCarryAFrozenDateInThePast(): void
    {
        $now = new \DateTimeImmutable();

        foreach ($this->fixtures($this->createProvider()) as $entity) {
            if ($entity instanceof Book && null !== $entity->getPublished()) {
                $this->assertLessThan($now, $entity->getPublished(), (string) $entity->getSlug());
            }
        }
    }

    // A site declaring its own cover for one book gets that one, and the generic pool never stands in for it
    public function testADeclaredCoverIsPreferredToThePool(): void
    {
        $provider = $this->createProvider([self::IMAGE], ['book/le-fil-rouge-1' => [self::COVER]]);

        foreach ($this->fixtures($provider) as $entity) {
            if ($entity instanceof Book && 'le-fil-rouge-1' === $entity->getSlug()) {
                $media = $entity->getMedias()->first();

                $this->assertSame('cover', $media->getKind());
                $this->assertStringContainsString('le-fil-rouge-1-1.webp', (string) $media->getFile()?->getPathname());

                return;
            }
        }

        $this->fail('no book "le-fil-rouge-1"');
    }

    // Three pictures are three different things on a book's page - its cover, its fourth cover, the backdrop it opens on - and a fourth has nothing left to be
    public function testTheDeclaredPicturesTakeTheThreeKindsInOrder(): void
    {
        $declared = [];

        foreach (['a', 'b', 'c', 'd'] as $index => $name) {
            $path = 'showcase/book/le-fil-rouge-1-' . ($index + 1) . '-' . $name . '.webp';
            file_put_contents($this->projectDir . '/public/' . $path, 'image');
            $declared[] = $path;
        }

        $provider = $this->createProvider([self::IMAGE], ['book/le-fil-rouge-1' => $declared]);

        foreach ($this->fixtures($provider) as $entity) {
            if ($entity instanceof Book && 'le-fil-rouge-1' === $entity->getSlug()) {
                $kinds = array_map(static fn (\c975L\BookBundle\Entity\Media $media): ?string => $media->getKind(), $entity->getMedias()->toArray());

                // The pages come after, from the generic pool (see testEveryBookHoldsTwoPages())
                $this->assertSame(['cover', 'cover_back', 'background', 'page', 'page'], array_values($kinds));

                return;
            }
        }

        $this->fail('no book "le-fil-rouge-1"');
    }

    // A book's "Page" list holds rows for the guided project moving a file to another list to grab
    public function testEveryBookHoldsTwoPages(): void
    {
        $books = array_filter($this->fixtures($this->createProvider([self::IMAGE])), static fn (object $e): bool => $e instanceof Book);

        foreach ($books as $book) {
            $this->assertCount(2, $book->getPages(), $book->getSlug());
        }
    }

    // A book's editions hold one to unfold, sold as files, for the guided project putting an edition on sale
    public function testEveryBookHoldsADigitalEdition(): void
    {
        $books = array_filter($this->fixtures($this->createProvider([self::IMAGE])), static fn (object $e): bool => $e instanceof Book);

        foreach ($books as $book) {
            $this->assertCount(1, $book->getEditions(), (string) $book->getSlug());
            $this->assertSame(BookEditionKind::Digital->value, $book->getEditions()->first()->getKind(), (string) $book->getSlug());
        }
    }

    // A catalog with no picture to show is still a catalog: the card falls back on the bundle's own "no-cover.webp"
    public function testWithoutAPlaceholderTheBooksAreStillYielded(): void
    {
        $books = array_filter($this->fixtures($this->createProvider([])), static fn (object $e): bool => $e instanceof Book);

        $this->assertCount(4, $books);

        foreach ($books as $book) {
            $this->assertCount(0, $book->getMedias(), (string) $book->getSlug());
        }
    }

    // The strips index lists a serie of its own kind, and a planche naming a serie not yet persisted would name nothing - the very slugs the block showcase links its cards to
    public function testThePlanchesComeAfterASerieOfTheirOwnKind(): void
    {
        $stripSerie = null;
        $slugs = [];

        foreach ($this->fixtures($this->createProvider()) as $entity) {
            if ($entity instanceof Serie && SerieKind::Strip->value === $entity->getKind()) {
                $stripSerie = $entity;
            }

            if ($entity instanceof Strip) {
                $this->assertSame($stripSerie, $entity->getSerie(), (string) $entity->getSlug());
                $this->assertLessThan(new \DateTimeImmutable(), $entity->getPublished(), (string) $entity->getSlug());
                $slugs[] = $entity->getSlug();
            }
        }

        $this->assertSame(['planche-1', 'planche-2', 'planche-3'], $slugs);
    }

    // A site declaring the drawing of a planche gets its whole page first, then its panels in reading order
    public function testTheDeclaredPicturesOfAPlancheAreItsPageThenItsPanels(): void
    {
        $declared = [];

        foreach ([1, 2, 3] as $rank) {
            $path = 'showcase/book/planche-1-' . $rank . '.webp';
            file_put_contents($this->projectDir . '/public/' . $path, 'image');
            $declared[] = $path;
        }

        foreach ($this->fixtures($this->createProvider([self::IMAGE], ['strip/planche-1' => $declared])) as $entity) {
            if ($entity instanceof Strip && 'planche-1' === $entity->getSlug()) {
                $kinds = array_map(static fn (\c975L\BookBundle\Entity\Media $media): ?string => $media->getKind(), $entity->getMedias()->toArray());

                $this->assertSame([StripMediaKind::Page->value, StripMediaKind::Panel->value, StripMediaKind::Panel->value], array_values($kinds));

                return;
            }
        }

        $this->fail('no planche "planche-1"');
    }

    // A site declaring no picture still gets its three planches, bare, rather than none
    public function testWithoutAPlaceholderThePlanchesAreStillYielded(): void
    {
        $strips = array_filter($this->fixtures($this->createProvider([])), static fn (object $e): bool => $e instanceof Strip);

        $this->assertCount(3, $strips);

        foreach ($strips as $strip) {
            $this->assertCount(0, $strip->getMedias(), (string) $strip->getSlug());
        }
    }

    // The dataset says itself in every language the site declares, its catalogue keys read a second time - the series and the books filed under them, a planche left out, what it says being in its drawing, written in one language alone
    public function testTheSecondPassWritesEveryLanguageOfTheCatalog(): void
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string => sprintf('%s[%s]', $id, $locale ?? 'fr')
        );

        $registry = $this->createStub(PlaceholderMediaRegistry::class);
        $registry->method('getImages')->willReturn([]);
        $registry->method('getImagesFor')->willReturn([]);

        $provider = new BookDemoFixtureProvider(new BookSampleCatalog(), new DemoFixtureTranslator($translator, ['fr', 'en'], 'fr'), $translator, $registry, new DemoFixtureMediaCopier($this->projectDir));

        $identifier = 0;
        foreach ($provider->getDemoFixtures() as $entity) {
            new \ReflectionProperty($entity::class, 'id')->setValue($entity, ++$identifier);
        }

        $rows = iterator_to_array($provider->getLinkedDemoFixtures(), false);

        $this->assertNotSame([], $rows, 'The demo catalog was not staged for translation at all.');
        $this->assertSame(['en'], $this->distinct($rows, static fn (Translation $row): string => (string) $row->getLocale()));
        $this->assertSame(
            [BookTranslator::OWNER_BOOK, BookTranslator::OWNER_SERIE],
            $this->distinct($rows, static fn (Translation $row): string => (string) $row->getOwnerType())
        );
    }

    /**
     * @param list<Translation>             $rows
     * @param callable(Translation): string $read
     *
     * @return list<string>
     */
    private function distinct(array $rows, callable $read): array
    {
        $values = array_values(array_unique(array_map($read, $rows)));
        sort($values);

        return $values;
    }
}
