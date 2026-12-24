<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Twig\Extension;

use c975L\BookBundle\Service\BookCategoryServiceInterface;
use c975L\BookBundle\Service\BookServiceInterface;
use c975L\BookBundle\Service\BookTranslator;
use c975L\BookBundle\Service\ContributorServiceInterface;
use c975L\BookBundle\Service\SerieServiceInterface;
use c975L\BookBundle\Service\StripServiceInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

class BookBlockExtension
{
    public function __construct(
        private readonly BookCategoryServiceInterface $categoryService,
        private readonly BookServiceInterface $bookService,
        private readonly BookTranslator $bookTranslator,
        private readonly ContributorServiceInterface $contributorService,
        private readonly SerieServiceInterface $serieService,
        private readonly StripServiceInterface $stripService,
        private readonly RequestStack $requestStack,
    ) {
    }

    // Shuffling happens before the maximum applies, so "4 series at random" draws from the whole catalog and not from its first four - the maximum is then applied here rather than by the query, which would have cut the catalog down before the draw. A block asking for it declines its own cache entry (see BookBlockCacheTagProvider), so a new draw is made at every render, and named series are read in the very order they were typed rather than the catalog's own (see SeriesBlockType) and whatever their language, the others keeping the one being read (see inLanguage())
    #[AsTwigFunction('book_block_series')]
    public function getSeries(?int $max = null, bool $random = false, ?string $serieSlugs = null): array
    {
        $slugs = $this->slugs($serieSlugs);

        if ([] !== $slugs) {
            return $this->translated($this->draw($this->pick($this->serieService->findAll(), $slugs), $max, $random));
        }

        return $this->translated($this->draw($this->inLanguage($this->serieService->findAll()), $max, $random));
    }

    // Only the categories holding a book the site shows, as their own index lists them: an empty one would head a card saying "0"
    #[AsTwigFunction('book_block_categories')]
    public function getCategories(?int $max = null, bool $random = false): array
    {
        return $this->translated($this->draw($this->categoryService->findWithBooks(), $max, $random));
    }

    // Narrowed down to one category when the block names one, the whole catalog otherwise - the slug is what the block stores, its data being JSON and holding no entity (see BooksBlockType). Either way the books are those of the language being read (see catalog())
    #[AsTwigFunction('book_block_books')]
    public function getBooks(?int $max = null, bool $random = false, ?string $categorySlug = null): array
    {
        // A draw reads the whole catalog before cutting it down, for the reason getSeries() states above: the maximum is then applied by draw() and not by the query
        $number = $random ? null : $max;

        // A shelf is read whole before keeping its language, a maximum asked of the query cutting it down before that
        $books = null === $categorySlug || '' === $categorySlug
            ? $this->catalog($number)
            : $this->draw($this->inLanguage($this->bookService->findPublishedByCategory($categorySlug)), $number, false);

        return $this->translated($random ? $this->draw($books, $max) : $books);
    }

    // The whole list is read whatever the maximum: findCredited() takes none, the people a catalog credits being a handful and not a shelf
    #[AsTwigFunction('book_block_contributors')]
    public function getContributors(?int $max = null, bool $random = false): array
    {
        return $this->translated($this->draw($this->contributorService->findCredited(), $max, $random));
    }

    // Same as the contributors: findAllToBePublished() reads the books waiting for their date, which are counted in units, and the maximum cuts that list here
    #[AsTwigFunction('book_block_to_be_published')]
    public function getToBePublished(?int $max = null, bool $random = false): array
    {
        return $this->translated($this->draw($this->inLanguage($this->bookService->findAllToBePublished()), $max, $random));
    }

    // Same as the contributors: the books holding a document to print are counted in units, and the maximum cuts that list here
    #[AsTwigFunction('book_block_printables')]
    public function getPrintables(?int $max = null, bool $random = false): array
    {
        return $this->translated($this->draw($this->inLanguage($this->bookService->findAllWithPrintables()), $max, $random));
    }

    // One serie, or several separated by commas - the maximum then applies to each of them rather than to the row, so a block naming two series shows as many planches of one as of the other (see SerieStripsBlockType)
    #[AsTwigFunction('book_block_serie_strips')]
    public function getSerieStrips(string $serieSlug, ?int $max = null, bool $random = false): array
    {
        $strips = [];

        foreach ($this->slugs($serieSlug) as $slug) {
            $serie = $this->serieService->findOneBySlug($slug);

            if (!$serie) {
                continue;
            }

            $strips = [...$strips, ...match (true) {
                !$random => $this->stripService->findAllPublishedBySerie($serie, $max),
                null === $max => $this->draw($this->stripService->findAllPublishedBySerie($serie), null),
                default => $this->stripService->findRandomPublishedBySerie($serie, $max),
            }];
        }

        return $this->translated($strips);
    }

    // The language being read laid over whatever a block is about to show: these are the very rows a page of the site draws its rails from, and without this a book rail on "/en/" stayed in the writing language while everything around it turned (see BookTranslator::apply)
    /**
     * @param list<object> $rows
     *
     * @return list<object>
     */
    private function translated(array $rows): array
    {
        $this->bookTranslator->apply($rows);

        return $rows;
    }

    // The catalog in the language being read, a book and its translation being two rows a listing would otherwise show side by side - the whole catalog when nothing is written in it yet, rather than an empty section
    private function catalog(?int $number): array
    {
        $language = $this->language();
        $books = null !== $language ? $this->bookService->findAllPublished($number, $language) : [];

        return [] !== $books ? $books : $this->bookService->findAllPublished($number);
    }

    // The rows written in the language being read, for the lists read whole - all of them when none is, a site written in one language having no row in the other
    /**
     * @param list<object> $rows
     *
     * @return list<object>
     */
    private function inLanguage(array $rows): array
    {
        $language = $this->language();
        if (null === $language) {
            return $rows;
        }

        $kept = array_values(array_filter($rows, static fn (object $row): bool => $row->getLanguage() === $language));

        return [] !== $kept ? $kept : $rows;
    }

    // The language a visitor reads the page in, the one ContentTranslator lays over the rows (see BookTranslator::apply)
    private function language(): ?string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale();
    }

    // The slugs a block names, read off the one text field holding them - the same shape as the single slug the other kinds store, block data being JSON and holding no entity (see SerieStripsBlockType, BooksBlockType)
    /** @return string[] */
    private function slugs(?string $value): array
    {
        if (null === $value || '' === trim($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(trim(...), explode(',', $value)), static fn (string $slug): bool => '' !== $slug)));
    }

    // The named rows, in the order they were named and not the one the catalog hands them back in - every serie of this site sits at position 0, so that order is arbitrary. A slug naming nothing is simply absent, which is what makes a typo visible rather than silently showing the whole catalog
    /**
     * @param string[] $slugs
     *
     * @return object[]
     */
    private function pick(array $rows, array $slugs): array
    {
        $bySlug = [];
        foreach ($rows as $row) {
            $bySlug[(string) $row->getSlug()] = $row;
        }

        $picked = [];
        foreach ($slugs as $slug) {
            if (isset($bySlug[$slug])) {
                $picked[] = $bySlug[$slug];
            }
        }

        return $picked;
    }

    // The rows a listing keeps out of the list it was handed: drawn at random when the block asks for it, taken in the catalog's own order otherwise
    private function draw(array $rows, ?int $max, bool $random = true): array
    {
        if ($random) {
            shuffle($rows);
        }

        return null !== $max ? \array_slice($rows, 0, $max) : $rows;
    }
}
