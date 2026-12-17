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
use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookEditionFile;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Enum\BookEditionFileKind;
use c975L\BookBundle\Service\AppleBooksPackage;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

// The package Transporter delivers: the files named after the ISBN with their size and checksum, the book's record only when Apple is to create it, drawn from what the ONIX says
class AppleBooksPackageTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/apple-books-package-' . uniqid();
        mkdir($this->projectDir . '/private/medias/book/editions', 0o777, true);
        foreach (['book.epub' => 'epub', 'sample.epub' => 'sample', 'front.jpg' => 'jpg'] as $name => $content) {
            file_put_contents($this->projectDir . '/private/medias/book/editions/' . $name, $content);
        }
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->projectDir);
    }

    public function testABookAppleHasGetsItsFilesOnly(): void
    {
        $package = $this->package()->build($this->edition(), 'apple-42', false, $this->projectDir . '/out');
        $xml = $this->read($package);

        $this->assertSame($this->projectDir . '/out/apple-42.itmsp', $package);
        $this->assertSame('editions-test', $this->at($xml, 'provider'));
        $this->assertSame('apple-42', $this->at($xml, 'book/vendor_id'));
        $this->assertSame([], $xml->xpath('book/metadata'));
        $this->assertSame(['full' => '9780000000001.epub', 'preview' => '9780000000001_sample.epub', 'artwork' => '9780000000001.jpg'], $this->assets($xml));
        $this->assertSame(md5('epub'), $this->at($xml, 'book/assets/asset[1]/data_file/checksum'));
        $this->assertSame('4', $this->at($xml, 'book/assets/asset[1]/data_file/size'));
        $this->assertFileExists($package . '/9780000000001_sample.epub');
    }

    // A free book goes on sale everywhere at its date, credited, filed under its BISAC codes and its readers' ages
    public function testANewFreeBookCarriesTheRecordAppleCreatesItFrom(): void
    {
        $xml = $this->read($this->package()->build($this->edition(0), '9780000000001', true, $this->projectDir . '/out'));

        $this->assertSame('9780000000001', $this->at($xml, 'book/metadata/identifiers/identifier'));
        $this->assertSame('item-1', $this->at($xml, 'book/metadata/title'));
        $this->assertSame('fr', $this->at($xml, 'book/metadata/languages/language'));
        $this->assertSame('Éditions Test', $this->at($xml, 'book/metadata/publisher'));
        $this->assertSame('2026-03-01', $this->at($xml, 'book/metadata/publication_date'));
        $this->assertSame('A story &amp; more', $this->at($xml, 'book/metadata/description'));
        $this->assertSame(['Author', 'Illustrated by'], array_map(strval(...), $xml->xpath('book/metadata/contributors/contributor/roles/role') ?: []));
        $this->assertSame('Doe, Jane', $this->at($xml, 'book/metadata/contributors/contributor/sort_name'));
        $this->assertSame('JUV000000', $this->at($xml, 'book/metadata/subjects/subject[1]'));
        $this->assertSame('true', $this->at($xml, 'book/metadata/subjects/subject[1]/@primary'));
        $this->assertSame('3', $this->at($xml, 'book/metadata/audience_info/audience/range/min_value'));
        $this->assertSame('5', $this->at($xml, 'book/metadata/audience_info/audience/range/max_value'));
        $this->assertSame('WW', $this->at($xml, 'book/metadata/products/product/territory'));
        $this->assertSame('true', $this->at($xml, 'book/metadata/products/product/cleared_for_sale'));
        $this->assertSame('2026-03-01', $this->at($xml, 'book/metadata/products/product/sales_start_date'));
        $this->assertSame('0', $this->at($xml, 'book/metadata/products/product/price_tier'));
    }

    // Apple prices by tiers, chosen in iTunes Connect: a priced book is created not for sale
    public function testANewPricedBookIsCreatedNotForSale(): void
    {
        $xml = $this->read($this->package()->build($this->edition(499), '9780000000001', true, $this->projectDir . '/out'));

        $this->assertSame('false', $this->at($xml, 'book/metadata/products/product/cleared_for_sale'));
        $this->assertSame([], $xml->xpath('book/metadata/products/product/price_tier'));
    }

    public function testANewBookCannotGoWithoutItsFrontCover(): void
    {
        $edition = $this->edition()->setFileOf(BookEditionFileKind::CoverFront, null);

        $this->expectExceptionMessageIsOrContains('front cover');
        $this->package()->build($edition, '9780000000001', true, $this->projectDir . '/out');
    }

    public function testNoPackageGoesWithoutTheEpubOnDisk(): void
    {
        $edition = $this->edition()->setFileOf(BookEditionFileKind::Epub, new BookEditionFile()->setName('medias/book/editions/missing.epub'));

        $this->expectExceptionMessageIsOrContains('EPUB');
        $this->package()->build($edition, 'apple-42', false, $this->projectDir . '/out');
    }

    public function testNoVendorIdLeadsThePackageOutOfItsFolder(): void
    {
        $this->expectExceptionMessageIsOrContains('not one Apple draws');
        $this->package()->build($this->edition(), '../item-1', false, $this->projectDir . '/out');
    }

    public function testANameIsSortedByItsLastWord(): void
    {
        $this->assertSame('Doe, Jane Mary', AppleBooksPackage::sortName(' Jane Mary  Doe '));
        $this->assertSame('Plato', AppleBooksPackage::sortName('Plato'));
    }

    private function package(): AppleBooksPackage
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): ?string => ['book-apple-provider' => ' editions-test ', 'book-onix-publisher' => 'Éditions Test'][$key] ?? null);

        return new AppleBooksPackage($configService, $this->projectDir);
    }

    private function edition(?int $price = 0): BookEdition
    {
        $author = new Contributor()->setName('Jane Doe');
        $book = new Book()->setTitle('item-1')->setLanguage('fr')->setAge('3-5')->setSummary('<p>A story &amp; more</p>')
            ->setPublished(new \DateTimeImmutable('2026-03-01'))->setAuthor($author)->setIllustrator($author)
            ->addCategory(new BookCategory()->setCodes(['bisac' => 'JUV000000', 'clil' => '3722']));
        $edition = new BookEdition()->setKind('digital')->setIsbn('978-0-00-000000-1')->setPrice($price)
            ->setFileOf(BookEditionFileKind::Epub, self::file('book.epub'))
            ->setFileOf(BookEditionFileKind::EpubSample, self::file('sample.epub'))
            ->setFileOf(BookEditionFileKind::CoverFront, self::file('front.jpg'));
        $book->addEdition($edition);

        return $edition;
    }

    private static function file(string $name): BookEditionFile
    {
        return new BookEditionFile()->setName('medias/book/editions/' . $name);
    }

    private function read(string $package): \SimpleXMLElement
    {
        // Read without its namespace, for the paths to name the elements plainly
        return new \SimpleXMLElement(str_replace(' xmlns="' . AppleBooksPackage::XML_NAMESPACE . '"', '', (string) file_get_contents($package . '/metadata.xml')));
    }

    // The text of the first element at a path
    private function at(\SimpleXMLElement $xml, string $path): string
    {
        return (string) ($xml->xpath($path)[0] ?? '');
    }

    /** @return array<string, string> */
    private function assets(\SimpleXMLElement $xml): array
    {
        $assets = [];
        foreach ($xml->xpath('book/assets/asset') ?: [] as $asset) {
            $assets[(string) $asset['type']] = $this->at($asset, 'data_file/file_name');
        }

        return $assets;
    }
}
