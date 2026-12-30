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

    // Shuffles before applying the maximum so the draw covers the whole catalog, such blocks skipping the cache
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

    // One category's books by slug, else the whole catalog, in the language being read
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

    // One or several comma-separated series slugs, the maximum applying to each serie, not to the row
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

    // Applies translations to the block's rows, otherwise book rails on "/en/" stay in the writing language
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

    // Catalog in the read language to avoid showing a book twice, whole catalog when nothing is written in it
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

    // Slugs named by a block, read from its single text field since block data is JSON with no entity
    /** @return string[] */
    private function slugs(?string $value): array
    {
        if (null === $value || '' === trim($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(trim(...), explode(',', $value)), static fn (string $slug): bool => '' !== $slug)));
    }

    // Rows in the order named, unknown slugs left out so typos are visible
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
