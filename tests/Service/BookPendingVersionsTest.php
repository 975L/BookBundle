<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Service;

use c975L\BookBundle\Command\BookPublishCommand;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookContributor;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Routing\BookRoutePrefix;
use c975L\BookBundle\Service\BookPendingVersions;
use c975L\BookBundle\Twig\BookSectionsExtension;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// A new version waiting for its day is announced by the feeds as a book of its own: its new editions only, its day, the live book's serie and credits, its kept cover - the live book left as it was, a version due or past announced no more
class BookPendingVersionsTest extends TestCase
{
    private string $projectDir;

    private Book $live;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/book-pending-' . uniqid();
        $this->live = new Book()->setSlug('item-1')->setTitle('item-1')->setLanguage('en')->setNumber(1)->setSerie(new Serie())->setPublished(new \DateTimeImmutable('2020-01-01'));
        $this->live->addEdition(new BookEdition()->setKind('audio')->setIsbn('978-0-00-000000-2')->setChannels(['onix']));
        $this->live->addContributor(new BookContributor()->setContributor(new Contributor()->setName('item-2'))->setRole('narrator'));
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->projectDir);
    }

    public function testAVersionStillToComeIsAnnouncedWithItsNewEditions(): void
    {
        $day = new \DateTimeImmutable('+10 days');
        $this->keep('item-1', $day, ['medias' => ['cover' => 'cover.jpg']]);

        $forthcoming = $this->versions()->forthcoming([$this->live]);

        $this->assertCount(1, $forthcoming);
        $book = $forthcoming[0];
        $this->assertSame('item-1 illustrated', $book->getTitle());
        $this->assertSame($day->format('Y-m-d'), $book->getPublished()?->format('Y-m-d'));
        $this->assertSame($this->live->getSerie(), $book->getSerie());
        $this->assertSame(['9780000000001'], array_map(static fn (BookEdition $edition): string => (string) $edition->getIsbn(), $book->getEditions()->toArray()), 'the audio ISBN the feed already sends left to the live edition');
        $this->assertSame([['onix', 'google']], array_map(static fn (BookEdition $edition): array => $edition->getChannels(), $book->getEditions()->toArray()));
        $this->assertSame('item-2', $book->getContributorsOf('narrator')[0]->getName());
        $this->assertSame('onix.xml/item-1/cover.jpg', BookSectionsExtension::cover($book)?->getName());
        $this->assertCount(1, $this->live->getEditions(), 'the live book keeps its editions');
        $this->assertCount(1, $this->live->getContributors(), 'and its credits');
    }

    public function testAVersionDueIsNotAnnouncedAnyMore(): void
    {
        $this->keep('item-1', new \DateTimeImmutable('today'));

        $this->assertSame([], $this->versions()->forthcoming([$this->live]));
    }

    public function testAVersionOfABookTheFeedDoesNotSendIsNotAnnounced(): void
    {
        $this->keep('item-1', new \DateTimeImmutable('+10 days'));

        $this->assertSame([], $this->versions()->forthcoming([]), 'a book hidden, in the trash or set aside');
    }

    public function testNoCoverIsLaidWhileTheFeedIsOff(): void
    {
        $this->keep('item-1', new \DateTimeImmutable('+10 days'), ['medias' => ['cover' => 'cover.jpg']]);

        $this->assertNull(BookSectionsExtension::cover($this->versions(onix: '')->forthcoming([$this->live])[0]));
    }

    public function testTheCoverOfAVersionStillToComeIsServedAlone(): void
    {
        $this->keep('item-1', new \DateTimeImmutable('+10 days'), ['medias' => ['cover' => 'cover.jpg']]);
        $this->keep('item-2', new \DateTimeImmutable('+10 days'), ['medias' => ['cover' => '../item-1/cover.jpg']]);
        $this->keep('item-3', new \DateTimeImmutable('today'), ['medias' => ['cover' => 'cover.jpg']]);
        $this->keep('item-4', new \DateTimeImmutable('+10 days'), ['medias' => ['cover' => 'manifest.json']]);
        $versions = $this->versions();

        $this->assertSame(realpath($this->folder('item-1') . '/cover.jpg'), $versions->cover('item-1'));
        $this->assertNull($versions->cover('item-2'), 'never a file out of its own folder');
        $this->assertNull($versions->cover('item-3'), 'once out, the cover goes with the book');
        $this->assertNull($versions->cover('item-4'), 'a picture only');
        $this->assertNull($versions->cover('../item-1'));
    }

    // Google wants a pre-order's content ahead: the files the manifest names for that ISBN, inside the version's folder and in an extension their kind takes
    public function testTheFilesOfAVersionStillToComeAreReadByIsbn(): void
    {
        $this->keep('item-1', new \DateTimeImmutable('+10 days'), ['editions' => [
            ['kind' => 'digital', 'isbn' => '978-0-00-000000-1', 'channels' => ['google'], 'files' => ['epub' => ['file' => 'book.epub', 'readAloud' => true], 'pdf' => 'cover.jpg', 'booklet' => '../item-2/book.pdf', 'unknown' => 'book.epub']],
        ]]);
        file_put_contents($this->folder('item-1') . '/book.epub', 'epub');
        $versions = $this->versions();

        $this->assertSame(['epub' => realpath($this->folder('item-1') . '/book.epub')], $versions->files('item-1', '9780000000001'), 'never a file of another kind nor out of its folder');
        $this->assertSame([], $versions->files('item-1', '9780000000002'));
        $this->assertSame([], $versions->files('item-2', '9780000000001'));
    }

    // A version kept or published changes what a cache of the files is keyed by
    public function testTheStampFollowsTheKeptVersions(): void
    {
        $versions = $this->versions();
        $before = $versions->stamp();
        $this->keep('item-1', new \DateTimeImmutable('+10 days'));

        $this->assertNotSame($before, $versions->stamp());
    }

    // A kept version: its manifest with two editions, one of them holding the audio ISBN the live book already sends, and a cover beside it
    /** @param array<string, mixed> $extra */
    private function keep(string $slug, \DateTimeImmutable $day, array $extra = []): void
    {
        new Filesystem()->mkdir($this->folder($slug));
        file_put_contents($this->folder($slug) . '/cover.jpg', 'jpg');
        file_put_contents($this->folder($slug) . '/manifest.json', (string) json_encode([
            'slug' => $slug,
            'title' => 'item-1 illustrated',
            'published' => $day->format('Y-m-d'),
            'editions' => [
                ['kind' => 'digital', 'isbn' => '9780000000001', 'pages' => 16, 'price' => 0, 'currency' => 'EUR', 'channels' => ['onix', 'google']],
                ['kind' => 'audio', 'isbn' => '9780000000002', 'channels' => ['onix']],
            ],
            ...$extra,
        ]));
    }

    private function folder(string $slug): string
    {
        return $this->projectDir . '/' . BookPublishCommand::VERSIONS_DIRECTORY . '/' . $slug;
    }

    private function versions(string $onix = 'onix.xml'): BookPendingVersions
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): ?string => 'book-route-onix' === $key ? $onix : null);

        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnCallback(static fn (string $name, array $parameters): string => \sprintf('/%s/%s/cover.%s', $parameters['onix_prefix'], $parameters['slug'], $parameters['extension']));

        return new BookPendingVersions(new BookRoutePrefix($configService), $urlGenerator, $this->projectDir);
    }
}
