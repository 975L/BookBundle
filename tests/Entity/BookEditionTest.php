<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Entity;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookEditionFile;
use c975L\BookBundle\Enum\BookChannel;
use c975L\BookBundle\Enum\BookEditionFileKind;
use PHPUnit\Framework\TestCase;

class BookEditionTest extends TestCase
{
    // What a version is made of belongs to that version and to no other - the book itself counts no pages and names no format, a paperback never being the ebook of the same story
    public function testAnEditionCarriesItsOwnFormatAndPageCount(): void
    {
        $edition = new BookEdition();

        $this->assertNull($edition->getPages());
        $this->assertNull($edition->getFormat());

        $edition->setPages(32)->setFormat('15 x 21 cm');
        $this->assertSame(32, $edition->getPages());
        $this->assertSame('15 x 21 cm', $edition->getFormat());
    }

    public function testABookReadsAnEditionByItsKind(): void
    {
        $book = new Book();
        $book->addEdition(new BookEdition()->setKind('audio')->setIsbn('9791092030143'));

        $this->assertSame('9791092030143', $book->getEdition('audio')?->getIsbn());
        $this->assertNull($book->getEdition('paper'));
    }

    // An edition moved to the twin on its owning side only, still in the book's collection in memory, is no longer read as the book's
    public function testAnEditionGoneToAnotherBookIsNotReadAsTheBooks(): void
    {
        $book = new Book();
        $edition = new BookEdition()->setKind('digital');
        $book->addEdition($edition);
        $edition->setBook(new Book());

        $this->assertNull($book->getEdition('digital'));
    }

    public function testAnEditionRemovedLosesItsBook(): void
    {
        $book = new Book();
        $edition = new BookEdition()->setKind('paper');
        $book->addEdition($edition);

        $book->removeEdition($edition);

        $this->assertCount(0, $book->getEditions());
        $this->assertNull($edition->getBook());
    }

    // The site's own fields, read by name so a template never spells out the payload's shape
    public function testABookReadsOneOfItsOwnFieldsByName(): void
    {
        $book = new Book()->setData(['idea' => 'Melvin, 5 ans']);

        $this->assertSame('Melvin, 5 ans', $book->getDataValue('idea'));
        $this->assertNull($book->getDataValue('absent'));
        $this->assertSame('-', $book->getDataValue('absent', '-'));
        $this->assertSame([], new Book()->getData());
    }

    // Typed with its hyphens or spaces, an ISBN is stored bare so it fits its 13 characters, the X of an ISBN-10 kept
    public function testAnIsbnIsStoredBare(): void
    {
        $this->assertSame('9782123456789', new BookEdition()->setIsbn('978-2-12345-678-9')->getIsbn());
        $this->assertSame('284875024X', new BookEdition()->setIsbn('2 84875 024 x')->getIsbn());
        $this->assertNull(new BookEdition()->setIsbn(null)->getIsbn());
    }

    // A price is optional, the currency is not: ONIX writes it upper case, ShopBundle stores it lower case
    public function testAnEditionHoldsItsPriceInAnUpperCaseCurrency(): void
    {
        $edition = new BookEdition();

        $this->assertNull($edition->getPrice());
        $this->assertSame('EUR', $edition->getCurrency());

        $edition->setPrice(499)->setCurrency('usd');
        $this->assertSame(499, $edition->getPrice());
        $this->assertSame('USD', $edition->getCurrency());

        $this->assertSame('EUR', $edition->setCurrency(null)->getCurrency());
    }

    // One file per kind: a second EPUB takes the place of the first, a file emptied with its checkbox or null takes the kind's file away
    public function testAnEditionHoldsOneFileOfEachKind(): void
    {
        $edition = new BookEdition()->setKind('digital');
        $first = new BookEditionFile()->setName('medias/book/editions/loup-epub-1.epub');
        $second = new BookEditionFile()->setName('medias/book/editions/loup-epub-2.epub');
        $booklet = new BookEditionFile()->setName('medias/book/editions/loup-booklet.pdf');

        $edition->setFileOf(BookEditionFileKind::Epub, $first)->setFileOf(BookEditionFileKind::Booklet, $booklet)->setFileOf(BookEditionFileKind::Epub, $second);
        $this->assertSame($second, $edition->getFileOf(BookEditionFileKind::Epub));
        $this->assertSame('epub', $second->getKind());
        $this->assertSame($edition, $second->getEdition());
        $this->assertCount(2, $edition->getFiles());

        $edition->setFileOf(BookEditionFileKind::Booklet, $booklet->setName(null));
        $edition->setFileOf(BookEditionFileKind::Epub, null);
        $this->assertCount(0, $edition->getFiles());
    }

    public function testAnEditionTellsTheChannelsItIsSentTo(): void
    {
        $edition = new BookEdition()->setChannels(['shop', 'google', 'shop']);

        $this->assertSame(['shop', 'google'], $edition->getChannels());
        $this->assertTrue($edition->hasChannel(BookChannel::Google));
        $this->assertFalse($edition->hasChannel(BookChannel::Onix));
    }

    // An edition is on sale until said out of print
    public function testAnEditionIsOnSaleUntilOutOfPrint(): void
    {
        $edition = new BookEdition();

        $this->assertFalse($edition->isOutOfPrint());
        $this->assertTrue($edition->setOutOfPrint(true)->isOutOfPrint());
    }

    // Going out of print is to be told to Apple again, coming back to print leaving the delivery as it was
    public function testGoingOutOfPrintAsksAppleAgain(): void
    {
        $edition = new BookEdition()->setAppleDeliveredAt(new \DateTimeImmutable());
        $edition->setOutOfPrint(false);
        $this->assertNotNull($edition->getAppleDeliveredAt());

        $edition->setOutOfPrint(true);
        $this->assertNull($edition->getAppleDeliveredAt());
    }

    // Apple's vendor id is kept trimmed, an empty one clearing it
    public function testAnEmptyAppleVendorIdClearsIt(): void
    {
        $edition = new BookEdition()->setAppleVendorId(' item-1 ');

        $this->assertSame('item-1', $edition->getAppleVendorId());
        $this->assertNull($edition->setAppleVendorId('')->getAppleVendorId());
    }

    // Free is a price of nothing on the digital edition: an empty price is no price, and a paperback at nothing says nothing of the ebook
    public function testABookIsFreeOnlyWhenItsDigitalEditionSellsForNothing(): void
    {
        $book = new Book();
        $this->assertFalse($book->isFree());

        $digital = new BookEdition()->setKind('digital');
        $book->addEdition($digital);
        $book->addEdition(new BookEdition()->setKind('paper')->setPrice(0));
        $this->assertFalse($book->isFree());

        $digital->setPrice(0);
        $this->assertTrue($book->isFree());

        $digital->setPrice(299);
        $this->assertFalse($book->isFree());
    }
}
