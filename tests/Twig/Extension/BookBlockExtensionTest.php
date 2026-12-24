<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Twig\Extension;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Service\BookCategoryServiceInterface;
use c975L\BookBundle\Service\BookServiceInterface;
use c975L\BookBundle\Service\BookTranslator;
use c975L\BookBundle\Service\ContributorServiceInterface;
use c975L\BookBundle\Service\SerieServiceInterface;
use c975L\BookBundle\Service\StripServiceInterface;
use c975L\BookBundle\Twig\Extension\BookBlockExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

// What the seven catalog block kinds put on a page, resolved live at render rather than stored in the block's data
class BookBlockExtensionTest extends TestCase
{
    /** @return list<Book> */
    private function books(int $count): array
    {
        return array_map(static fn (int $i) => new Book()->setTitle('Livre ' . $i)->setSlug('livre-' . $i), range(1, $count));
    }

    /** @return list<Serie> */
    private function series(string ...$slugs): array
    {
        return array_map(static fn (string $slug) => new Serie()->setTitle($slug)->setSlug($slug), $slugs);
    }

    private function extension(
        ?BookServiceInterface $bookService = null,
        ?SerieServiceInterface $serieService = null,
        ?BookCategoryServiceInterface $categoryService = null,
        ?ContributorServiceInterface $contributorService = null,
        ?string $locale = null,
        ?StripServiceInterface $stripService = null,
    ): BookBlockExtension {
        $requestStack = new RequestStack();
        if (null !== $locale) {
            $request = new Request();
            $request->setLocale($locale);
            $requestStack->push($request);
        }

        return new BookBlockExtension(
            $categoryService ?? $this->createStub(BookCategoryServiceInterface::class),
            $bookService ?? $this->createStub(BookServiceInterface::class),
            $this->createStub(BookTranslator::class),
            $contributorService ?? $this->createStub(ContributorServiceInterface::class),
            $serieService ?? $this->createStub(SerieServiceInterface::class),
            $stripService ?? $this->createStub(StripServiceInterface::class),
            $requestStack,
        );
    }

    // Without a draw, the maximum is the query's business: the catalog is cut in the database rather than read whole
    public function testWithoutADrawTheMaximumIsAskedOfTheQuery(): void
    {
        $bookService = $this->createMock(BookServiceInterface::class);
        $bookService->expects($this->once())->method('findAllPublished')->with(4)->willReturn($this->books(4));

        $this->assertCount(4, $this->extension(bookService: $bookService)->getBooks(4));
    }

    // A draw reads the whole catalog first: shuffling what the maximum already kept would only ever reorder the same four books
    public function testADrawReadsTheWholeCatalogBeforeCuttingItDown(): void
    {
        $bookService = $this->createMock(BookServiceInterface::class);
        $bookService->expects($this->once())->method('findAllPublished')->with(null)->willReturn($this->books(20));

        $this->assertCount(4, $this->extension(bookService: $bookService)->getBooks(4, random: true));
    }

    // The slug is what the block stores, its data being JSON and holding no entity
    public function testABlockNamingACategoryReadsThatShelfAlone(): void
    {
        $bookService = $this->createMock(BookServiceInterface::class);
        $bookService->expects($this->once())->method('findPublishedByCategory')->with('romans')->willReturn($this->books(5));
        $bookService->expects($this->never())->method('findAllPublished');

        $this->assertCount(3, $this->extension(bookService: $bookService)->getBooks(3, categorySlug: 'romans'));
    }

    // An empty slug is a block naming no category, which is the whole catalog and not an empty shelf
    public function testAnEmptySlugIsTheWholeCatalog(): void
    {
        $bookService = $this->createMock(BookServiceInterface::class);
        $bookService->expects($this->once())->method('findAllPublished')->willReturn($this->books(2));
        $bookService->expects($this->never())->method('findPublishedByCategory');

        $this->assertCount(2, $this->extension(bookService: $bookService)->getBooks(categorySlug: ''));
    }

    // Only the categories holding a book the site shows, as their own index lists them
    public function testTheCategoriesAreTheOnesHoldingABook(): void
    {
        $categoryService = $this->createMock(BookCategoryServiceInterface::class);
        $categoryService->expects($this->once())->method('findWithBooks')->willReturn([new BookCategory(), new BookCategory(), new BookCategory()]);

        $this->assertCount(2, $this->extension(categoryService: $categoryService)->getCategories(2));
    }

    // The people a catalog credits are a handful, so the whole list is read and the maximum cuts it here
    public function testThePeopleAreReadWholeAndCutAfterwards(): void
    {
        $contributorService = $this->createMock(ContributorServiceInterface::class);
        $contributorService->expects($this->once())->method('findCredited')->willReturn([new Contributor(), new Contributor(), new Contributor()]);

        $this->assertCount(2, $this->extension(contributorService: $contributorService)->getContributors(2));
    }

    // The books holding a document to print are read whole and cut afterwards, as the people are
    public function testTheBooksToPrintFromAreReadWholeAndCutAfterwards(): void
    {
        $bookService = $this->createMock(BookServiceInterface::class);
        $bookService->expects($this->once())->method('findAllWithPrintables')->willReturn($this->books(3));

        $this->assertCount(2, $this->extension($bookService)->getPrintables(2));
    }

    // No maximum means the whole list, a block left blank printing everything the catalog holds
    public function testNoMaximumKeepsEverything(): void
    {
        $serieService = $this->createMock(SerieServiceInterface::class);
        $serieService->expects($this->once())->method('findAll')->with(null)->willReturn([new Serie(), new Serie()]);

        $this->assertCount(2, $this->extension(serieService: $serieService)->getSeries());
    }

    // Named series are read in the order they were typed and not the catalog's: every serie of a site commonly sits at position 0, where that order is arbitrary
    public function testNamedSeriesAreReadInTheOrderTheyWereNamed(): void
    {
        $serieService = $this->createStub(SerieServiceInterface::class);
        $serieService->method('findAll')->willReturn($this->series('mamie-vitevite', 'papa-calin', 'les-triados'));

        $picked = $this->extension(serieService: $serieService)->getSeries(serieSlugs: 'papa-calin, les-triados');

        $this->assertSame(['papa-calin', 'les-triados'], array_map(static fn (Serie $serie): ?string => $serie->getSlug(), $picked));
    }

    // A slug naming nothing is simply absent, which is what makes a typo visible - falling back on the whole catalog would print a row nobody asked for
    public function testASlugNamingNoSerieIsLeftOutRatherThanWideningTheRow(): void
    {
        $serieService = $this->createStub(SerieServiceInterface::class);
        $serieService->method('findAll')->willReturn($this->series('papa-calin', 'les-triados'));

        $this->assertSame([], $this->extension(serieService: $serieService)->getSeries(serieSlugs: 'inconnue'));
        $this->assertCount(1, $this->extension(serieService: $serieService)->getSeries(serieSlugs: 'inconnue, papa-calin'));
    }

    // An empty field is no selection at all: the block then shows the whole catalog, which is what every one stored before the field existed does
    public function testAnEmptySelectionStillReadsTheWholeCatalog(): void
    {
        $serieService = $this->createMock(SerieServiceInterface::class);
        $serieService->expects($this->once())->method('findAll')->with(null)->willReturn($this->series('papa-calin', 'les-triados'));

        $this->assertCount(2, $this->extension(serieService: $serieService)->getSeries(serieSlugs: '  '));
    }

    // A serie no slug leads to draws nothing rather than falling back on the whole catalog of planches
    public function testABlockNamingNoExistingSerieDrawsNothing(): void
    {
        $serieService = $this->createStub(SerieServiceInterface::class);
        $serieService->method('findOneBySlug')->willReturn(null);

        $this->assertSame([], $this->extension(serieService: $serieService)->getSerieStrips('inconnue'));
    }

    // A draw with a maximum is left to the query, for each serie named; without one, the serie is read whole and shuffled
    public function testADrawOfPlanchesReadsOnlyTheOnesDrawn(): void
    {
        $serieService = $this->createStub(SerieServiceInterface::class);
        $serieService->method('findOneBySlug')->willReturn(new Serie());
        $strips = [new Strip()->setTitle('item-1'), new Strip()->setTitle('item-2')];
        $stripService = $this->createMock(StripServiceInterface::class);
        $stripService->expects($this->exactly(2))->method('findRandomPublishedBySerie')->with($this->isInstanceOf(Serie::class), 1)->willReturn([$strips[0]]);
        $stripService->expects($this->once())->method('findAllPublishedBySerie')->willReturn($strips);
        $extension = $this->extension(serieService: $serieService, stripService: $stripService);

        $this->assertCount(2, $extension->getSerieStrips('serie-1, serie-2', 1, true));
        $this->assertCount(2, $extension->getSerieStrips('serie-1', null, true));
    }

    /** @return list<Book> */
    private function booksIn(string ...$languages): array
    {
        return array_map(static fn (string $language) => new Book()->setTitle($language)->setLanguage($language), $languages);
    }

    // A book and its translation are two rows: the catalog is asked for the language being read alone
    public function testTheCatalogKeepsTheLanguageBeingRead(): void
    {
        $bookService = $this->createMock(BookServiceInterface::class);
        $bookService->expects($this->once())->method('findAllPublished')->with(4, 'en')->willReturn($this->booksIn('en', 'en'));

        $this->assertCount(2, $this->extension(bookService: $bookService, locale: 'en')->getBooks(4));
    }

    // Nothing written in the language being read yet: the whole catalog rather than an empty section
    public function testACatalogWithNothingInThatLanguageFallsBackOnEveryBook(): void
    {
        $bookService = $this->createMock(BookServiceInterface::class);
        $bookService->expects($this->exactly(2))->method('findAllPublished')->willReturnCallback(
            fn (?int $number, ?string $language = null): array => null === $language ? $this->booksIn('fr', 'fr') : []
        );

        $this->assertCount(2, $this->extension(bookService: $bookService, locale: 'es')->getBooks(4));
    }

    // A shelf is read whole, then kept to the language being read before the maximum cuts it
    public function testAShelfKeepsTheLanguageBeingReadBeforeTheMaximum(): void
    {
        $bookService = $this->createStub(BookServiceInterface::class);
        $bookService->method('findPublishedByCategory')->willReturn($this->booksIn('fr', 'en', 'fr', 'en', 'fr'));

        $books = $this->extension(bookService: $bookService, locale: 'en')->getBooks(3, categorySlug: 'romans');

        $this->assertSame(['en', 'en'], array_map(static fn (Book $book): ?string => $book->getLanguage(), $books));
    }

    // The books coming out are those of the language being read too
    public function testTheBooksToBePublishedKeepTheLanguageBeingRead(): void
    {
        $bookService = $this->createStub(BookServiceInterface::class);
        $bookService->method('findAllToBePublished')->willReturn($this->booksIn('fr', 'en', 'fr'));

        $this->assertCount(2, $this->extension(bookService: $bookService, locale: 'fr')->getToBePublished());
    }

    // The books holding a document to print are those of the language being read as well
    public function testThePrintablesKeepTheLanguageBeingRead(): void
    {
        $bookService = $this->createStub(BookServiceInterface::class);
        $bookService->method('findAllWithPrintables')->willReturn($this->booksIn('fr', 'en', 'fr'));

        $this->assertCount(1, $this->extension(bookService: $bookService, locale: 'en')->getPrintables());
    }

    // No request being rendered, no language is read: every row, a row written in no language not being singled out
    public function testWithoutARequestEveryRowIsKept(): void
    {
        $books = $this->booksIn('fr', 'en');
        $books[] = new Book()->setTitle('none');
        $bookService = $this->createStub(BookServiceInterface::class);
        $bookService->method('findAllToBePublished')->willReturn($books);

        $this->assertCount(3, $this->extension(bookService: $bookService)->getToBePublished());
    }

    // The series a block lists keep the language being read, the ones it names being shown whatever theirs
    public function testTheSeriesKeepTheLanguageBeingReadUnlessNamed(): void
    {
        $series = $this->series('serie-1', 'serie-2');
        $series[0]->setLanguage('fr');
        $series[1]->setLanguage('en');
        $serieService = $this->createStub(SerieServiceInterface::class);
        $serieService->method('findAll')->willReturn($series);

        $extension = $this->extension(serieService: $serieService, locale: 'en');

        $this->assertSame(['serie-2'], array_map(static fn (Serie $serie): ?string => $serie->getSlug(), $extension->getSeries()));
        $this->assertCount(2, $extension->getSeries(serieSlugs: 'serie-1, serie-2'));
    }
}
