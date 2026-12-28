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
use c975L\BookBundle\Entity\BookLink;
use c975L\BookBundle\Enum\BookEditionFileKind;
use c975L\BookBundle\Enum\BookLinkKind;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Service\AppleBooksDelivery;
use c975L\BookBundle\Service\AppleBooksPackage;
use c975L\BookBundle\Service\AppleBooksTransporter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

// Which editions go to Apple Books and how: ticked "Apple", digital, changed since Apple took them; created under the ISBN when Apple has them not, their files only under Apple's vendor id otherwise
class AppleBooksDeliveryTest extends TestCase
{
    /** @var list<array{string, bool}> the vendor id and the creation flag of each package built */
    private array $built = [];

    public function testOnlyTheDigitalEditionsTickedAppleWithTheirEpubAreSent(): void
    {
        $book = new Book();
        $book->addEdition($sent = self::edition('9780000000001'));
        $book->addEdition(self::edition('9780000000002', ['google']));
        $book->addEdition(self::edition('9780000000003', ['apple'], 'paper'));
        $book->addEdition(self::edition('9780000000004')->setFileOf(BookEditionFileKind::Epub, null));

        $this->assertSame([$sent], $this->delivery([$book])->pending());
    }

    // An edition Apple took is sent again once one of its files is saved after, all of them with force, one ISBN alone when named
    public function testAnEditionIsSentAgainOnlyOnceAFileChanged(): void
    {
        $book = new Book();
        $book->addEdition($unchanged = self::edition('9780000000001')->setAppleDeliveredAt(new \DateTimeImmutable('2026-03-01')));
        $book->addEdition($changed = self::edition('9780000000002')->setAppleDeliveredAt(new \DateTimeImmutable('2026-01-01')));

        $delivery = $this->delivery([$book]);

        $this->assertSame([$changed], $delivery->pending());
        $this->assertSame([$unchanged, $changed], $delivery->pending(force: true));
        $this->assertSame([$unchanged], $delivery->pending('978-0-00-000000-1', true));
    }

    public function testABookAppleHasNotIsCreatedUnderItsIsbn(): void
    {
        $edition = self::edition('9780000000001');
        new Book()->addEdition($edition);

        $this->assertSame(['action' => 'created', 'vendorId' => '9780000000001'], $this->delivery()->deliver($edition));
        $this->assertSame([['9780000000001', true]], $this->built);
        $this->assertSame('9780000000001', $edition->getAppleVendorId());
        $this->assertNotNull($edition->getAppleDeliveredAt());
    }

    // The vendor id of a book created on Apple's own site is read through its Apple Books link, and kept
    public function testABookFoundThroughItsLinkGetsItsFilesOnly(): void
    {
        $edition = self::edition('9780000000001');
        new Book()->addEdition($edition)->addLink(new BookLink()->setKind(BookLinkKind::EpubApple->value)->setUrl('https://books.apple.com/fr/book/item-1/id6844236252'));

        $transporter = $this->createMock(AppleBooksTransporter::class);
        $transporter->expects($this->once())->method('vendorIdOf')->with('6844236252')->willReturn('680bcb662eea4');

        $this->assertSame(['action' => 'updated', 'vendorId' => '680bcb662eea4'], $this->delivery([], $transporter)->deliver($edition));
        $this->assertSame([['680bcb662eea4', false]], $this->built);
        $this->assertSame('680bcb662eea4', $edition->getAppleVendorId());
    }

    // The book a link points to is on Apple already: a lookup refused is thrown, never taken for a book to create
    public function testALookupRefusedCreatesNothing(): void
    {
        $edition = self::edition('9780000000001');
        new Book()->addEdition($edition)->addLink(new BookLink()->setKind(BookLinkKind::EpubApple->value)->setUrl('https://books.apple.com/fr/book/item-1/id6844236252'));
        $transporter = $this->createMock(AppleBooksTransporter::class);
        $transporter->method('vendorIdOf')->willThrowException(new \RuntimeException('Lookup failed'));
        $transporter->expects($this->never())->method('send');

        $this->expectExceptionMessageIsOrContains('Lookup failed');
        $this->delivery([], $transporter)->deliver($edition);
    }

    // The ISBN Apple already holds under a vendor id of its own drawing: the files go again under it, the record left as it is
    public function testAnIsbnAlreadyTakenIsSentAgainUnderTheVendorIdAppleNames(): void
    {
        $edition = self::edition('9780000000001');
        new Book()->addEdition($edition);
        $transporter = $this->createStub(AppleBooksTransporter::class);
        $transporter->method('send')->willReturnCallback(static function (string $package): string {
            if (str_ends_with($package, '/9780000000001.itmsp')) {
                throw new \RuntimeException('ITMS-4113: "The ISBN \'9780000000001\' already exists with vendor identifier 660e4f4deec24" at package/book/metadata');
            }

            return 'ok';
        });

        $this->assertSame(['action' => 'updated', 'vendorId' => '660e4f4deec24'], $this->delivery([], $transporter)->deliver($edition));
        $this->assertSame([['9780000000001', true], ['660e4f4deec24', false]], $this->built);
        $this->assertSame('660e4f4deec24', $edition->getAppleVendorId());
    }

    public function testAnotherRefusalLeavesTheEditionUnsent(): void
    {
        $edition = self::edition('9780000000001');
        new Book()->addEdition($edition);
        $transporter = $this->createStub(AppleBooksTransporter::class);
        $transporter->method('send')->willThrowException(new \RuntimeException('ITMS-5000: "Invalid"'));

        try {
            $this->delivery([], $transporter)->deliver($edition);
            $this->fail('No refusal thrown');
        } catch (\RuntimeException $e) {
            $this->assertStringStartsWith('ITMS-5000', $e->getMessage());
        }
        $this->assertNull($edition->getAppleVendorId());
        $this->assertNull($edition->getAppleDeliveredAt());
    }

    // An edition out of print is listed once, whether its EPUB is on disk or not, only when Apple files it under a known vendor id
    public function testAnEditionOutOfPrintIsListedOnceWhenAppleHoldsIt(): void
    {
        $book = new Book();
        $book->addEdition($withdrawn = self::edition('9780000000001')->setFileOf(BookEditionFileKind::Epub, null)->setAppleVendorId('660e4f4deec24')->setOutOfPrint(true));
        $book->addEdition(self::edition('9780000000002')->setOutOfPrint(true));
        $book->addEdition(self::edition('9780000000003')->setAppleVendorId('680bcb662eea4')->setOutOfPrint(true)->setAppleDeliveredAt(new \DateTimeImmutable()));

        $this->assertSame([$withdrawn], $this->delivery([$book])->pending());
    }

    // An ISBN a new version keeps is still on sale: the edition it replaces is never withdrawn, even with force, unless the new version no longer goes to Apple
    public function testAnEditionOutOfPrintIsNotWithdrawnWhileItsIsbnIsOnSale(): void
    {
        $previous = new Book();
        $previous->addEdition($withdrawn = self::edition('9780000000001')->setAppleVendorId('660e4f4deec24')->setOutOfPrint(true));
        $book = new Book();
        $book->addEdition($sold = self::edition('9780000000001'));

        $this->assertSame([$sold], $this->delivery([$previous, $book])->pending(force: true));

        $sold->setChannels(['onix']);
        $this->assertSame([$withdrawn], $this->delivery([$previous, $book])->pending(force: true));
    }

    // An edition out of print is taken off sale under its vendor id, from the record Apple holds, no package built
    public function testAnEditionOutOfPrintIsTakenOffSale(): void
    {
        $edition = self::edition('9780000000001')->setAppleVendorId('660e4f4deec24')->setOutOfPrint(true);
        new Book()->addEdition($edition);
        $transporter = $this->createMock(AppleBooksTransporter::class);
        $transporter->expects($this->once())->method('withdrawalPackage')->with('660e4f4deec24')->willReturn('/packages/660e4f4deec24.itmsp');
        $transporter->expects($this->once())->method('send')->with('/packages/660e4f4deec24.itmsp', false);

        $this->assertSame(['action' => 'withdrawn', 'vendorId' => '660e4f4deec24'], $this->delivery([], $transporter)->deliver($edition));
        $this->assertSame([], $this->built);
        $this->assertNotNull($edition->getAppleDeliveredAt());
    }

    // Apple sells no read-aloud EPUB without a sample: such an edition waits for it, Transporter never run
    public function testAReadAloudEpubWithoutItsSampleIsHeldBack(): void
    {
        $edition = self::edition('9780000000001')->setFileOf(BookEditionFileKind::EpubSample, null);
        $edition->getFileOf(BookEditionFileKind::Epub)?->setReadAloud(true);
        $transporter = $this->createMock(AppleBooksTransporter::class);
        $transporter->expects($this->never())->method('send');

        $this->expectExceptionMessageIsOrContains('no sample');
        $this->delivery([], $transporter)->deliver($edition);
    }

    public function testAVerificationKeepsNothing(): void
    {
        $edition = self::edition('9780000000001');
        new Book()->addEdition($edition);

        $this->delivery()->deliver($edition, true);

        $this->assertNull($edition->getAppleVendorId());
        $this->assertNull($edition->getAppleDeliveredAt());
    }

    /** @param list<Book> $books */
    private function delivery(array $books = [], ?AppleBooksTransporter $transporter = null): AppleBooksDelivery
    {
        $repository = $this->createStub(BookRepository::class);
        $repository->method('findAllForOnix')->willReturn($books);

        // Every file is on disk but those whose name says missing; a package is named after its vendor id
        $package = $this->createStub(AppleBooksPackage::class);
        $package->method('path')->willReturnCallback(static fn (BookEdition $edition, BookEditionFileKind $kind): ?string => null === $edition->getFileOf($kind) ? null : '/files/' . $kind->value);
        $package->method('build')->willReturnCallback(function (BookEdition $edition, string $vendorId, bool $create, string $directory): string {
            $this->built[] = [$vendorId, $create];

            return $directory . '/' . $vendorId . '.itmsp';
        });

        return new AppleBooksDelivery($repository, $package, $transporter ?? $this->createStub(AppleBooksTransporter::class), $this->createStub(EntityManagerInterface::class), sys_get_temp_dir() . '/apple-books-delivery-' . uniqid());
    }

    // A digital edition ticked "Apple" with its EPUB, its sample and its front cover, saved on 1 February
    /** @param list<string> $channels */
    private static function edition(string $isbn, array $channels = ['apple'], string $kind = 'digital'): BookEdition
    {
        $edition = new BookEdition()->setKind($kind)->setIsbn($isbn)->setChannels($channels);
        foreach ([BookEditionFileKind::Epub, BookEditionFileKind::EpubSample, BookEditionFileKind::CoverFront] as $fileKind) {
            $edition->setFileOf($fileKind, new BookEditionFile()->setName('medias/book/editions/' . $fileKind->value)->setUpdatedAt(new \DateTimeImmutable('2026-02-01')));
        }

        return $edition;
    }
}
