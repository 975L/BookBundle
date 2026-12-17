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
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookEditionFile;
use c975L\BookBundle\Entity\BookMedia;
use c975L\BookBundle\Enum\BookEditionFileKind;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Service\BookOnixBuilder;
use c975L\BookBundle\Service\BookPendingVersions;
use c975L\BookBundle\Service\GooglePlayFeed;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\Filesystem\Filesystem;

// What the crawler finds: the ONIX named after the publisher and the catalog's last change, the ebooks' files named after their ISBN - and nothing for a printed edition or a file missing on disk
class GooglePlayFeedTest extends TestCase
{
    private string $projectDir;

    /** @var list<?string> the titles of the books the builder was handed */
    private array $handed = [];

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/google-play-feed-' . uniqid();
        mkdir($this->projectDir . '/private/medias/book/editions', 0o777, true);
        file_put_contents($this->projectDir . '/private/medias/book/editions/loup-digital.epub', 'epub');
        file_put_contents($this->projectDir . '/private/medias/book/editions/loup-digital.pdf', 'pdf');
        file_put_contents($this->projectDir . '/private/medias/book/editions/loup-front.jpg', 'jpg');
        file_put_contents($this->projectDir . '/private/medias/book/editions/loup-back.jpg', 'jpg');
        file_put_contents($this->projectDir . '/private/medias/book/editions/loup-audio.mp3', 'mp3');
        mkdir($this->projectDir . '/public/medias/book', 0o777, true);
        $image = imagecreatetruecolor(4, 6);
        imagepng($image, $this->projectDir . '/public/medias/book/loup.png');
        mkdir($this->projectDir . '/cache');
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->projectDir . '/private/medias/book/editions/*') ?: []);
        rmdir($this->projectDir . '/private/medias/book/editions');
        rmdir($this->projectDir . '/private/medias/book');
        rmdir($this->projectDir . '/private/medias');
        rmdir($this->projectDir . '/private');
        new Filesystem()->remove([$this->projectDir . '/public', $this->projectDir . '/cache']);
        rmdir($this->projectDir);
    }

    public function testTheOnixIsNamedAfterThePublisherAndTheLastChange(): void
    {
        $onix = $this->feed()->onix('https://example.org');

        $this->assertSame('EditionsTest_20260301.xml', $onix['name']);
        $this->assertSame('2026-03-01', $onix['modified']->format('Y-m-d'));
    }

    // Google reads a free book as a price of 0 only, which the feed asks the builder for
    public function testTheOnixPricesAFreeBookAtZero(): void
    {
        $this->assertSame('<ONIXMessage free="0.00"/>', $this->feed()->onix('https://example.org')['content']);
    }

    public function testTheCollectionKeepsLettersAndDigitsOnly(): void
    {
        $this->assertSame('337R84F', $this->feed()->collection());
    }

    // A book sent nowhere near Google does not rename the file, a new EPUB on an ebook sent does
    public function testOnlyTheBooksSentAndTheirFilesDateTheOnix(): void
    {
        $paper = new Book()->setTitle('Papier')->setModification(new \DateTimeImmutable('2026-06-01'));
        $paper->addEdition(new BookEdition()->setKind('paper')->setIsbn('9782488750059')->setChannels(['google']));
        $book = $this->book();
        $book->getEditions()->first()->getFileOf(BookEditionFileKind::Epub)->setUpdatedAt(new \DateTimeImmutable('2026-04-01'));

        $this->assertSame('2026-04-01', $this->feed([$book, $paper])->onix('https://example.org')['modified']->format('Y-m-d'));
    }

    // Neither a booklet, nor a file missing on disk, nor an edition not ticked "Google", nor a printed one
    public function testOnlyTheEbooksFilesOnDiskAreListed(): void
    {
        $this->assertSame(['9782488750011.epub'], array_keys($this->feed()->ebooks()));
    }

    // An edition out of print hands over no file, the ONIX alone telling Google to stop selling it
    public function testAnEditionOutOfPrintHandsOverNoFile(): void
    {
        $book = $this->book();
        $book->getEditions()->first()->setOutOfPrint(true);

        $this->assertSame([], $this->feed([$book])->ebooks());
    }

    // Google takes no PNG nor WebP: the cover is handed over as a JPEG made once in the cache directory
    public function testACoverInAnotherFormatIsServedAsAJpeg(): void
    {
        $book = $this->book()->addMedia(new BookMedia()->setKind('cover')->setName('medias/book/loup.png'));

        $cover = $this->feed([$book])->ebooks()['9782488750011_frontcover.jpg'];

        $this->assertSame($this->projectDir . '/cache/book-google/9782488750011_frontcover.jpg', $cover['path']);
        $this->assertSame('image/jpeg', mime_content_type($cover['path']));
    }

    // The edition's own covers, as drawn, rather than the pages' one
    public function testTheEditionsCoversAreServedAsTheyAre(): void
    {
        $book = $this->book()->addMedia(new BookMedia()->setKind('cover')->setName('medias/book/loup.png'));
        $book->getEditions()->first()
            ->setFileOf(BookEditionFileKind::CoverFront, self::file('loup-front.jpg'))
            ->setFileOf(BookEditionFileKind::CoverBack, self::file('loup-back.jpg'));

        $ebooks = $this->feed([$book])->ebooks();

        $this->assertSame($this->projectDir . '/private/medias/book/editions/loup-front.jpg', $ebooks['9782488750011_frontcover.jpg']['path']);
        $this->assertSame($this->projectDir . '/private/medias/book/editions/loup-back.jpg', $ebooks['9782488750011_backcover.jpg']['path']);
    }

    // Covers with no book's file to go along send nothing
    public function testCoversAloneAreNotListed(): void
    {
        $book = new Book()->setTitle('Couvertures');
        $book->addEdition(new BookEdition()->setKind('digital')->setIsbn('9782488750066')->setChannels(['google'])
            ->setFileOf(BookEditionFileKind::CoverFront, self::file('loup-front.jpg')));

        $this->assertSame([], $this->feed([$book])->ebooks());
    }

    // A recording ticked "Google" goes to the audio folder under its ISBN and its own extension, never among the ebooks
    public function testAnAudiobookIsListedApart(): void
    {
        $book = $this->book();
        $book->addEdition(new BookEdition()->setKind('audio')->setIsbn('9782488750073')->setChannels(['google'])
            ->setFileOf(BookEditionFileKind::Audio, self::file('loup-audio.mp3'))
            ->setFileOf(BookEditionFileKind::CoverFront, self::file('loup-front.jpg')));

        $feed = $this->feed([$book]);

        $this->assertSame(['9782488750073.mp3', '9782488750073_frontcover.jpg'], array_keys($feed->audiobooks()));
        $this->assertArrayNotHasKey('9782488750073.mp3', $feed->ebooks());
    }

    // A recording without its own square cover stays home rather than going with the pages' portrait one
    public function testAnAudiobookWithoutItsCoverIsNotListed(): void
    {
        $book = $this->book();
        $book->addEdition(new BookEdition()->setKind('audio')->setIsbn('9782488750073')->setChannels(['google'])
            ->setFileOf(BookEditionFileKind::Audio, self::file('loup-audio.mp3')));

        $this->assertSame([], $this->feed([$book])->audiobooks());
    }

    // A new version waiting for its day goes into the ONIX for Google to take pre-orders, and its being kept renames the file
    public function testAVersionStillToComeIsAnnouncedAndRenamesTheOnix(): void
    {
        $version = new Book()->setTitle('item-1')->setPublished(new \DateTimeImmutable('+10 days'))->setModification(new \DateTimeImmutable('2026-04-02'));
        $version->addEdition(new BookEdition()->setKind('digital')->setFormat('EPUB')->setIsbn('9780000000001')->setChannels(['google']));

        $onix = $this->feed(null, [$version])->onix('https://example.org');

        $this->assertSame('EditionsTest_20260402.xml', $onix['name']);
        $this->assertSame(['Le Loup', 'item-1'], $this->handed);
    }

    // A version still to come hands its files over before its day, its own cover converted like any other, an ISBN already sent staying with its live edition
    public function testTheFilesOfAVersionStillToComeAreListedAhead(): void
    {
        $version = new Book()->setSlug('item-1')->setTitle('item-1');
        $version->addEdition(new BookEdition()->setKind('digital')->setIsbn('9780000000001')->setChannels(['google']));
        $version->addEdition(new BookEdition()->setKind('digital')->setIsbn('9782488750011')->setChannels(['google']));
        $pending = [
            '9780000000001' => ['epub' => $this->projectDir . '/private/medias/book/editions/loup-digital.epub'],
            '9782488750011' => ['epub' => $this->projectDir . '/private/medias/book/editions/loup-audio.mp3'],
        ];

        $ebooks = $this->feed(null, [$version], $pending, $this->projectDir . '/public/medias/book/loup.png')->ebooks();

        $this->assertSame($this->projectDir . '/private/medias/book/editions/loup-digital.epub', $ebooks['9780000000001.epub']['path']);
        $this->assertSame($this->projectDir . '/cache/book-google/9780000000001_frontcover.jpg', $ebooks['9780000000001_frontcover.jpg']['path']);
        $this->assertSame($this->projectDir . '/private/medias/book/editions/loup-digital.epub', $ebooks['9782488750011.epub']['path'], 'the live edition keeps its ISBN');
    }

    /**
     * @param list<Book>|null              $books
     * @param list<Book>                   $forthcoming
     * @param array<array<string, string>> $pending     the files of the versions to come, by ISBN
     */
    private function feed(?array $books = null, array $forthcoming = [], array $pending = [], ?string $pendingCover = null): GooglePlayFeed
    {
        $repository = $this->createStub(BookRepository::class);
        $repository->method('findAllForOnix')->willReturn($books ?? [$this->book()]);

        $builder = $this->createStub(BookOnixBuilder::class);
        $builder->method('build')->willReturnCallback(function (array $books, string $sender, string $baseUrl, ?\Closure $keep = null, bool $freeAsZeroPrice = false): string {
            $this->handed = array_map(static fn (Book $book): ?string => $book->getTitle(), $books);

            return $freeAsZeroPrice ? '<ONIXMessage free="0.00"/>' : '<ONIXMessage/>';
        });

        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): ?string => ['book-onix-publisher' => 'Éditions Test', 'book-google-collection' => ' 337R84F '][$key] ?? null);

        $pendingVersions = $this->createStub(BookPendingVersions::class);
        $pendingVersions->method('forthcoming')->willReturn($forthcoming);
        $pendingVersions->method('files')->willReturnCallback(static fn (string $slug, string $isbn): array => $pending[$isbn] ?? []);
        $pendingVersions->method('cover')->willReturn($pendingCover);
        $pendingVersions->method('stamp')->willReturn('stamp');

        return new GooglePlayFeed($repository, $builder, $configService, new TagAwareAdapter(new ArrayAdapter()), $pendingVersions, $this->projectDir, $this->projectDir . '/cache');
    }

    private function book(): Book
    {
        $book = new Book()->setTitle('Le Loup')->setPublished(new \DateTimeImmutable('2026-01-01'))->setModification(new \DateTimeImmutable('2026-03-01'));
        $book->addEdition(new BookEdition()->setKind('digital')->setIsbn('9782488750011')->setChannels(['google'])
            ->setFileOf(BookEditionFileKind::Epub, self::file('loup-digital.epub'))
            ->setFileOf(BookEditionFileKind::Booklet, self::file('loup-digital.pdf')));
        $book->addEdition(new BookEdition()->setKind('digital')->setIsbn('9782488750035')->setChannels(['google'])->setFileOf(BookEditionFileKind::Epub, self::file('missing.epub')));
        $book->addEdition(new BookEdition()->setKind('digital')->setIsbn('9782488750042')->setFileOf(BookEditionFileKind::Epub, self::file('loup-digital.epub')));
        $book->addEdition(new BookEdition()->setKind('paper')->setIsbn('9782488750028')->setChannels(['google']));

        return $book;
    }

    // A file uploaded before the book's last change
    private static function file(string $name): BookEditionFile
    {
        return new BookEditionFile()->setName('medias/book/editions/' . $name)->setUpdatedAt(new \DateTimeImmutable('2026-02-01'));
    }
}
