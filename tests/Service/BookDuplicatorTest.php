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
use c975L\BookBundle\Entity\BookColoring;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookLink;
use c975L\BookBundle\Entity\BookMedia;
use c975L\BookBundle\Entity\BookPrintable;
use c975L\BookBundle\Entity\BookVideo;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\ContributorLink;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\SerieMedia;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Entity\StripMedia;
use c975L\BookBundle\Repository\BookCategoryRepository;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Repository\ContributorRepository;
use c975L\BookBundle\Repository\SerieRepository;
use c975L\BookBundle\Repository\StripRepository;
use c975L\BookBundle\Service\BookDuplicator;
use c975L\BookBundle\Service\BookTranslator;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Translation;
use c975L\UiBundle\Service\TranslationCopier;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Contracts\Translation\TranslatorInterface;

// What a duplicated serie, book or strip carries - and what it must not carry twice, a book's files and platform links being reached both from the book and from the version they were published in
class BookDuplicatorTest extends TestCase
{
    private BookDuplicator $duplicator;

    protected function setUp(): void
    {
        $this->duplicator = $this->createDuplicator($this->createStub(TranslationCopier::class));
    }

    private function createDuplicator(TranslationCopier $translationCopier): BookDuplicator
    {
        $bookRepository = $this->createStub(BookRepository::class);
        $bookRepository->method('findOneBy')->willReturn(null);
        $serieRepository = $this->createStub(SerieRepository::class);
        $serieRepository->method('findOneBy')->willReturn(null);
        $stripRepository = $this->createStub(StripRepository::class);
        $stripRepository->method('findOneBy')->willReturn(null);

        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn(null);

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturn('copie');

        // No project directory holding the uploaded files, so no file is copied here - what the copy carries of a media is checked on its columns
        return new BookDuplicator(
            $this->createStub(BookCategoryRepository::class),
            $bookRepository,
            $this->createStub(ContributorRepository::class),
            $security,
            $serieRepository,
            new AsciiSlugger(),
            $stripRepository,
            $translator,
            $translationCopier,
            sys_get_temp_dir(),
        );
    }

    public function testTheCopyOfASerieCarriesItsMediasAndBlocksButNotItsBooks(): void
    {
        $serie = new Serie()
            ->setTitle('La Compagnie des Ombres')
            ->setSlug('la-compagnie-des-ombres')
            ->setKind('strip')
            ->setLanguage('fr')
            ->setAuthor(new Contributor()->setName('Tim Loval')->setSlug('tim-loval'));
        $serie->addCover(new SerieMedia()->setName('medias/book/series/cover-compagnie.webp'));
        $serie->addLogo(new SerieMedia()->setName('medias/book/series/logo-compagnie.webp'));
        $serie->addBlock(new Block()->setKind('article')->setData(['text' => 'Un texte'])->setShowFrom(new \DateTimeImmutable('2026-12-24 00:00'))->setShowUntil(new \DateTimeImmutable('2027-01-06 00:00')));
        $serie->addBook(new Book()->setTitle('Tome 1'));

        $copy = $this->duplicator->duplicateSerie($serie);

        $this->assertSame('La Compagnie des Ombres (copie)', $copy->getTitle());
        $this->assertSame('la-compagnie-des-ombres-copie', $copy->getSlug());
        $this->assertSame('strip', $copy->getKind());
        $this->assertSame('Tim Loval', $copy->getAuthor()?->getName());
        $this->assertCount(2, $copy->getMedias());
        $this->assertCount(1, $copy->getCovers());
        $this->assertCount(1, $copy->getLogos());
        $this->assertCount(1, $copy->getBlocks());
        $this->assertCount(0, $copy->getBooks());
        $block = $copy->getBlocks()->first();
        $this->assertInstanceOf(Block::class, $block);
        $this->assertSame(['text' => 'Un texte'], $block->getData());
        $this->assertEquals(new \DateTimeImmutable('2026-12-24 00:00'), $block->getShowFrom());
        $this->assertEquals(new \DateTimeImmutable('2027-01-06 00:00'), $block->getShowUntil());
        $this->assertTrue($copy->isHidden());
    }

    // What the book and each of its blocks say in the site's other languages go with the copy, written once it is saved (see TranslationCopier)
    public function testTheCopyCarriesTheTranslationsOfTheBookAndOfItsBlocks(): void
    {
        $copied = [];
        $translationCopier = $this->createStub(TranslationCopier::class);
        $translationCopier->method('copy')->willReturnCallback(static function (string $ownerType, object $source, object $copy) use (&$copied): void {
            $copied[$ownerType][] = [$source, $copy];
        });

        $book = $this->book();
        $book->addBlock(new Block()->setKind('article')->setData(['text' => 'Un texte']));

        $copy = $this->createDuplicator($translationCopier)->duplicateBook($book);

        $this->assertSame([[$book, $copy]], $copied[BookTranslator::OWNER_BOOK]);
        $this->assertSame([[$book->getBlocks()->last(), $copy->getBlocks()->last()]], \array_slice($copied[Translation::OWNER_BLOCK], -1));
    }

    public function testTheCopyOfABookCarriesEachFileAndLinkOnce(): void
    {
        $book = $this->book();

        $copy = $this->duplicator->duplicateBook($book);

        $this->assertCount(2, $copy->getEditions());
        // The files and the platforms belong to the book: three rows in, three out, none copied a second time by the edition it came out under
        $this->assertCount(3, $copy->getMedias());
        $this->assertCount(2, $copy->getLinks());
        $this->assertNotSame($book->getEditions()->first(), $copy->getEditions()->first());
        // An edition says only what the book comes out under, and that is exactly what the copy takes over
        $this->assertSame('9791234567890', $copy->getEditions()->first()->getIsbn());
        $this->assertSame(48, $copy->getEditions()->first()->getPages());
        $this->assertSame('BD', $copy->getEditions()->first()->getFormat());
    }

    // A document to print is a file of the book like the others, its level and its day going with it
    public function testTheCopyOfABookCarriesItsDocumentsToPrint(): void
    {
        $book = $this->book();
        $book->addPrintable(new BookPrintable()->setKind('small')->setTitle('La page')->setPublishedOn(new \DateTimeImmutable('2027-01-13')));

        $printables = $this->duplicator->duplicateBook($book)->getPrintables();

        $this->assertCount(1, $printables);
        $this->assertSame('small', $printables->first()->getKind());
        $this->assertSame('La page', $printables->first()->getTitle());
        $this->assertSame('2027-01-13', $printables->first()->getPublishedOn()?->format('Y-m-d'));
    }

    public function testTheCopyOfABookCarriesItsDrawingsToColour(): void
    {
        $book = $this->book();
        $book->addColoring(new BookColoring()->setTitle('item-1')->setPublishedOn(new \DateTimeImmutable('2027-01-13'))->setPalette(['#ff0000']));

        $colorings = $this->duplicator->duplicateBook($book)->getColorings();

        $this->assertCount(1, $colorings);
        $this->assertSame('item-1', $colorings->first()->getTitle());
        $this->assertSame('2027-01-13', $colorings->first()->getPublishedOn()?->format('Y-m-d'));
        $this->assertSame(['#ff0000'], $colorings->first()->getPalette());
    }

    // A person is copied with where their books are bought, the row being theirs and not a book's (see ContributorLink)
    public function testTheCopyOfAPersonCarriesThePlatformsTheirBooksAreBoughtAt(): void
    {
        $contributor = new Contributor()
            ->setName('Tim Loval')
            ->setSlug('tim-loval');
        $contributor->addLink(new ContributorLink()->setKind('epub_fnac')->setUrl('https://www.fnac.com/ia1/Tim-Loval')->setPosition(10));

        $copy = $this->duplicator->duplicateContributor($contributor);

        $this->assertCount(1, $copy->getLinks());
        $this->assertNotSame($contributor->getLinks()->first(), $copy->getLinks()->first());
        $this->assertSame('https://www.fnac.com/ia1/Tim-Loval', $copy->getLinks()->first()->getUrl());
        $this->assertSame($copy, $copy->getLinks()->first()->getContributor());
    }

    public function testTheCopyOfABookStaysInItsSerieAndKeepsItsOwnFields(): void
    {
        $serie = new Serie()->setTitle('La Compagnie des Ombres')->setSlug('la-compagnie-des-ombres');
        $book = $this->book()->setSerie($serie);

        $copy = $this->duplicator->duplicateBook($book);

        $this->assertSame('Tome 1 (copie)', $copy->getTitle());
        $this->assertSame('tome-1-copie', $copy->getSlug());
        $this->assertSame($serie, $copy->getSerie());
        $this->assertSame(1, $copy->getNumber());
        $this->assertSame(['showcase' => true], $copy->getData());
        $this->assertNull($copy->getId());
        // Set aside until reworked, rather than published at once under the original's date and ISBN
        $this->assertTrue($copy->isHidden());
    }

    public function testAHostedVideoIsCopiedWithoutTheNameBuiltOffItsUrl(): void
    {
        $book = new Book()->setTitle('Tome 1')->setSlug('tome-1');
        $book->addVideo(new BookVideo()->setTitle('La bande-annonce')->setYoutubeUrl('aBcDeFgHiJk'));

        $copy = $this->duplicator->duplicateBook($book);

        $video = $copy->getVideos()->first();
        $this->assertSame('aBcDeFgHiJk', $video->getYoutubeUrl());
        $this->assertSame('La bande-annonce', $video->getTitle());
        // The column is unique, and the name a hosted video gets is built off that very url - the copy holds none rather than the one the source already took
        $this->assertNull($video->getName());
    }

    public function testTheCopyOfAStripCarriesItsPlatesAndBlocks(): void
    {
        $strip = new Strip()
            ->setTitle('Le tournoi')
            ->setSlug('le-tournoi')
            ->setNumber(3)
            ->addCharacter(new Character()->setName('Hardy')->setSlug('hardy'));
        $strip->addMedia(new StripMedia()->setName('medias/book/strips/planche-1.webp'));
        $strip->addBlock(new Block()->setKind('article'));

        $copy = $this->duplicator->duplicateStrip($strip);

        $this->assertSame('Le tournoi (copie)', $copy->getTitle());
        $this->assertSame('le-tournoi-copie', $copy->getSlug());
        $this->assertSame(3, $copy->getNumber());
        // Pointed at and not cloned: a character belongs to the serie the copy stays in
        $this->assertSame([['name' => 'Hardy', 'slug' => 'hardy']], $copy->getCharactersList());
        $this->assertCount(1, $copy->getMedias());
        $this->assertCount(1, $copy->getBlocks());
        $this->assertNull($copy->getMedias()->first()->getName());
        $this->assertTrue($copy->isHidden());
    }

    public function testALongTitleIsCutToWhatTheColumnTakes(): void
    {
        $serie = new Serie()
            ->setTitle(str_repeat('a', 50))
            ->setSlug(str_repeat('a', 50));

        $copy = $this->duplicator->duplicateSerie($serie);

        $this->assertLessThanOrEqual(50, mb_strlen((string) $copy->getTitle()));
        $this->assertLessThanOrEqual(50, mb_strlen((string) $copy->getSlug()));
        $this->assertStringEndsWith('(copie)', (string) $copy->getTitle());
    }

    // A book of two versions, its cover belonging to the book itself and its pages to the printed one - the shape the routing of files and links is checked against
    private function book(): Book
    {
        $book = new Book()
            ->setTitle('Tome 1')
            ->setSlug('tome-1')
            ->setAuthor(new Contributor()->setName('Tim Loval')->setSlug('tim-loval'))
            ->setNumber(1)
            ->setData(['showcase' => true]);

        $printed = new BookEdition()->setKind('printed')->setIsbn('9791234567890')->setPages(48)->setFormat('BD');
        $audio = new BookEdition()->setKind('audio');
        $book->addEdition($printed);
        $book->addEdition($audio);

        $book->addCover(new BookMedia()->setName('medias/book/books/cover-tome-1.webp'));
        $book->addMedia(new BookMedia()->setKind('page')->setName('medias/book/books/page-1.webp'));
        $book->addMedia(new BookMedia()->setKind('page')->setName('medias/book/books/page-2.webp'));
        $book->addLink(new BookLink()->setKind('epub_kobo')->setUrl('https://example.org/kobo'));
        $book->addLink(new BookLink()->setKind('website')->setUrl('https://example.org'));

        return $book;
    }
}
