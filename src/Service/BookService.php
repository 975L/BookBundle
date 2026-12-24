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
use c975L\BookBundle\Repository\BookRepository;
use c975L\UiBundle\Model\Pagination;
use c975L\UiBundle\Service\Paginator;
use Symfony\Component\HttpFoundation\InputBag;

class BookService implements BookServiceInterface
{
    // How many books a page of the catalog lists
    private const int PER_PAGE = 10;

    public function __construct(
        private readonly Paginator $paginator,
        private readonly BookRepository $bookRepository,
        private readonly BookCatalogRegistry $catalogRegistry,
    ) {
    }

    // Finds all
    public function findAll(): array
    {
        return $this->bookRepository->findAll();
    }

    // The site's own list when it declares one, the bundle's otherwise, its page then cut in SQL: a catalog published in editions does not say "out" the way a book with a single date does (see BookCatalogProviderInterface)
    public function findAllPaginated(InputBag $query): Pagination
    {
        $page = $this->paginator->getPage($query);
        $books = $this->catalogRegistry->getBooks();
        if (null !== $books) {
            return $this->paginator->paginate($books, $page, self::PER_PAGE);
        }

        // Never past the page after the last one, as Paginator::paginate(): a huge "?p=" would overflow the offset
        $total = $this->countPublished();
        $page = min($page, intdiv($total + self::PER_PAGE - 1, self::PER_PAGE) + 1);

        return $this->paginator->paginateSlice($this->bookRepository->findPagePublished(($page - 1) * self::PER_PAGE, self::PER_PAGE), $page, self::PER_PAGE, $total);
    }

    // Finds all published
    public function findAllPublished(?int $number = null, ?string $language = null): array
    {
        return $this->bookRepository->findAllPublished($number, $language);
    }

    // The catalog cut down to one category
    public function findPublishedByCategory(string $slug, ?int $number = null): array
    {
        return $this->bookRepository->findPublishedByCategory($slug, $number);
    }

    // Every book whose page answers, the ones a newer version replaces included
    public function findAllOnline(): array
    {
        return $this->bookRepository->findAllOnline();
    }

    // How many books are out, without building a single one of them
    public function countPublished(?string $language = null): int
    {
        return $this->bookRepository->countPublished($language);
    }

    // How many books each of the given series has out
    public function countPublishedBySerie(array $serieIds): array
    {
        return $this->bookRepository->countPublishedBySerie($serieIds);
    }

    // The languages the catalog is written in
    public function findLanguages(): array
    {
        return $this->bookRepository->findLanguages();
    }

    // The book carrying that slug, which the page of a book asks for before falling back on the number (see BookController::display())
    public function findOneBySlug(string $slug): ?Book
    {
        return $this->bookRepository->findOneBy(['slug' => $slug]);
    }

    // The book a number leads to, the one the catalog still lists
    public function findOneByNumber(int $number): ?Book
    {
        return $this->bookRepository->findOneByNumber($number);
    }

    // The one book a slug cut short leads to
    public function findOneBySlugPrefix(string $prefix): ?Book
    {
        return $this->bookRepository->findOneBySlugPrefix($prefix);
    }

    // Finds all to be published
    public function findAllToBePublished(): array
    {
        return $this->bookRepository->findAllToBePublished();
    }

    // Finds the published books holding a document to print
    public function findAllWithPrintables(): array
    {
        return $this->bookRepository->findAllWithPrintables();
    }

    // Searches for book
    public function search(string $query, ?int $serieId = null): array
    {
        return $this->bookRepository->search($query, $serieId);
    }
}
