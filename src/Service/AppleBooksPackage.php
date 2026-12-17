<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookEditionFile;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Enum\BookEditionFileKind;
use c975L\BookBundle\Enum\BookSubjectScheme;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Service\JsonLdBuilder;
use c975L\UiBundle\Storage\PrivateDirectory;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

// The package Apple's Transporter delivers (see AppleBooksDelivery): a "<vendor id>.itmsp" folder holding metadata.xml and the edition's EPUB, its sample and its front cover as drawn, named after the ISBN. A book Apple already has gets its files only, a new one its record too, drawn from what the ONIX says of it
class AppleBooksPackage
{
    public const string XML_NAMESPACE = 'http://apple.com/itunes/importer/publication';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        private readonly JsonLdBuilder $jsonLdBuilder = new JsonLdBuilder(),
    ) {
    }

    // The edition's file of a kind on disk, null when it has none or its upload is missing
    public function path(BookEdition $edition, BookEditionFileKind $kind): ?string
    {
        $file = $edition->getFileOf($kind);
        $path = $file instanceof BookEditionFile && null !== $file->getName() ? $this->projectDir . '/' . PrivateDirectory::resolve($file) . '/' . $file->getName() : null;

        return null !== $path && is_file($path) ? $path : null;
    }

    // Writes the package into $directory and returns its path - with the book's record when $create, Apple creating the book from it
    public function build(BookEdition $edition, string $vendorId, bool $create, string $directory): string
    {
        $book = $edition->getBook() ?? throw new \RuntimeException('The edition belongs to no book.');
        // The vendor id names the package's folder: a typed or read one never leads it out of $directory
        if (1 !== preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]*$/', $vendorId)) {
            throw new \RuntimeException('The vendor id "' . $vendorId . '" is not one Apple draws.');
        }
        $isbn = preg_replace('/\D/', '', (string) $edition->getIsbn()) ?? '';
        $package = $directory . '/' . $vendorId . '.itmsp';
        new Filesystem()->mkdir($package);

        $assets = [];
        foreach (['full' => [BookEditionFileKind::Epub, '.epub'], 'preview' => [BookEditionFileKind::EpubSample, '_sample.epub'], 'artwork' => [BookEditionFileKind::CoverFront, null]] as $type => [$kind, $suffix]) {
            $path = $this->path($edition, $kind);
            if (null === $path) {
                continue;
            }
            $name = $isbn . ($suffix ?? '.' . strtolower(pathinfo($path, \PATHINFO_EXTENSION)));
            copy($path, $package . '/' . $name);
            $assets[$type] = $name;
        }

        if (!isset($assets['full'])) {
            throw new \RuntimeException('The EPUB of ' . $isbn . ' is not on disk.');
        }
        if ($create && !isset($assets['artwork'])) {
            throw new \RuntimeException('The front cover of ' . $isbn . ' is missing, which Apple needs to create the book.');
        }

        file_put_contents($package . '/metadata.xml', $this->metadataXml($book, $edition, $vendorId, $isbn, $create, $assets, $package));

        return $package;
    }

    // The metadata.xml itself
    /** @param array<string, string> $assets */
    private function metadataXml(Book $book, BookEdition $edition, string $vendorId, string $isbn, bool $create, array $assets, string $package): string
    {
        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('package');
        $xml->writeAttribute('xmlns', self::XML_NAMESPACE);
        $xml->writeAttribute('version', 'publication5.2');
        $xml->writeElement('provider', trim((string) $this->configService->get('book-apple-provider')));
        $xml->startElement('book');
        $xml->writeElement('vendor_id', $vendorId);
        if ($create) {
            $this->metadata($xml, $book, $edition, $isbn);
        }

        $xml->startElement('assets');
        foreach ($assets as $type => $name) {
            $xml->startElement('asset');
            $xml->writeAttribute('type', $type);
            $xml->startElement('data_file');
            $xml->writeElement('file_name', $name);
            $xml->writeElement('size', (string) filesize($package . '/' . $name));
            $xml->startElement('checksum');
            $xml->writeAttribute('type', 'md5');
            $xml->text((string) md5_file($package . '/' . $name));
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();

        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    // The record Apple creates the book from: its title, credits, language, publisher, date, summary, BISAC subjects, readers' ages and its offer
    private function metadata(\XMLWriter $xml, Book $book, BookEdition $edition, string $isbn): void
    {
        $published = $book->getPublished()?->format('Y-m-d') ?? throw new \RuntimeException('The book ' . $isbn . ' has no publication date.');

        $xml->startElement('metadata');
        $xml->writeElement('publication_type', 'book');
        $xml->startElement('identifiers');
        $xml->startElement('identifier');
        $xml->writeAttribute('scheme', 'isbn13');
        $xml->text($isbn);
        $xml->endElement();
        $xml->endElement();
        $xml->writeElement('title', trim((string) $book->getTitle()));
        $this->contributors($xml, $book);

        $language = strtolower(substr(trim((string) $book->getLanguage()), 0, 2));
        if ('' !== $language) {
            $xml->startElement('languages');
            $xml->startElement('language');
            $xml->writeAttribute('type', 'main');
            $xml->text($language);
            $xml->endElement();
            $xml->endElement();
        }

        $xml->writeElement('publisher', BookOnixBuilder::publisher($this->configService));
        $xml->writeElement('publication_date', $published);
        $xml->startElement('description');
        $xml->writeAttribute('format', 'html');
        $xml->text(htmlspecialchars($this->jsonLdBuilder->plainText($book->getSummary()), \ENT_NOQUOTES));
        $xml->endElement();
        $this->subjects($xml, $book);
        $this->audience($xml, $book->getAge());
        $this->products($xml, $edition, $published);
        $xml->endElement();
    }

    // The author first, then the illustrator - one entry with both roles when they are the same person
    private function contributors(\XMLWriter $xml, Book $book): void
    {
        $roles = [];
        foreach ([['Author', $book->getEffectiveAuthor()], ['Illustrated by', $book->getEffectiveIllustrator()]] as [$role, $contributor]) {
            $name = $contributor instanceof Contributor ? trim((string) $contributor->getName()) : '';
            if ('' !== $name) {
                $roles[$name][] = $role;
            }
        }
        if ([] === $roles) {
            return;
        }

        $xml->startElement('contributors');
        $primary = true;
        foreach ($roles as $name => $names) {
            $xml->startElement('contributor');
            $xml->writeElement('primary', $primary ? 'true' : 'false');
            $xml->writeElement('name', $name);
            $xml->writeElement('sort_name', self::sortName($name));
            $xml->startElement('roles');
            foreach ($names as $role) {
                $xml->writeElement('role', $role);
            }
            $xml->endElement();
            $xml->endElement();
            $primary = false;
        }
        $xml->endElement();
    }

    // "Laurent Marquet" sorted as "Marquet, Laurent"
    public static function sortName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $last = array_pop($parts);

        return [] === $parts ? (string) $last : $last . ', ' . implode(' ', $parts);
    }

    // The BISAC codes of the book's categories, the first one primary - Apple reads no other scheme
    private function subjects(\XMLWriter $xml, Book $book): void
    {
        $codes = [];
        foreach ($book->getCategories() as $category) {
            if (!$category->isDeleted()) {
                $codes = [...$codes, ...$category->getCodesOf(BookSubjectScheme::Bisac)];
            }
        }
        $codes = array_values(array_unique($codes));
        if ([] === $codes) {
            return;
        }

        $xml->startElement('subjects');
        foreach ($codes as $index => $code) {
            $xml->startElement('subject');
            if (0 === $index) {
                $xml->writeAttribute('primary', 'true');
            }
            $xml->writeAttribute('scheme', 'bisac');
            $xml->text($code);
            $xml->endElement();
        }
        $xml->endElement();
    }

    // The interest age range Apple requires of a children's book, from the same ages the ONIX gives
    private function audience(\XMLWriter $xml, ?string $age): void
    {
        $ages = BookOnixBuilder::ages($age);
        if ([] === $ages) {
            return;
        }

        $xml->startElement('audience_info');
        $xml->startElement('audience');
        $xml->writeAttribute('scheme', 'interest-age-years');
        $xml->startElement('range');
        $xml->writeElement('min_value', (string) $ages[0]);
        if (isset($ages[1])) {
            $xml->writeElement('max_value', (string) $ages[1]);
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endElement();
    }

    // A free book on sale everywhere from its publication date; a priced one created not for sale, its price tier chosen in iTunes Connect, Apple pricing by tiers of its own and not by amount
    private function products(\XMLWriter $xml, BookEdition $edition, string $published): void
    {
        $xml->startElement('products');
        $xml->startElement('product');
        $xml->writeElement('territory', 'WW');
        if (0 === $edition->getPrice()) {
            $xml->writeElement('sales_start_date', $published);
            $xml->writeElement('cleared_for_sale', 'true');
            $xml->writeElement('release_type', 'other');
            $xml->writeElement('price_tier', '0');
        } else {
            $xml->writeElement('cleared_for_sale', 'false');
        }
        $xml->endElement();
        $xml->endElement();
    }
}
