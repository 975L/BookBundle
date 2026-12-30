<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Controller;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Repository\BookSettingsRepository;
use c975L\BookBundle\Routing\BookRoutePrefix;
use c975L\BookBundle\Service\BookServiceInterface;
use c975L\BookBundle\Service\BookTranslatedLocales;
use c975L\BookBundle\Service\BookTranslator;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\Routing\Attribute\Route;

// Each route's first segment is a ConfigBundle entry read per request, an empty one taking these pages off the site
class BookController extends AbstractController
{
    private const string INDEX_CONDITION = "service('" . BookRoutePrefix::ALIAS . "').matches('book-route-books', params['books_prefix'])";

    private const string DISPLAY_CONDITION = "service('" . BookRoutePrefix::ALIAS . "').matches('book-route-book', params['book_prefix'])";

    private const string SHORTCUT_CONDITION = "service('" . BookRoutePrefix::ALIAS . "').matches('book-route-book-shortcut', params['book_shortcut'])";

    public function __construct(
        private readonly BookServiceInterface $bookService,
        private readonly BookSettingsRepository $bookSettingsRepository,
        private readonly BookTranslatedLocales $translatedLocales,
        private readonly BookTranslator $bookTranslator,
        private readonly LocalizedRouteNegotiator $negotiator,
        private readonly LocalizedUrlGenerator $localizedUrlGenerator,
    ) {
    }

    // Index, the writing language keeping "/livres" and others using "/{_locale}/livres", unmatched on single-language sites
    #[Route(
        '/{_locale}/{books_prefix}',
        name: 'book_index_localized',
        requirements: ['_locale' => '%c975l_config.locales_pattern%'],
        methods: ['GET'],
        condition: self::INDEX_CONDITION
    )]
    #[Route(
        '/{books_prefix}',
        name: 'book_index',
        methods: ['GET'],
        condition: self::INDEX_CONDITION
    )]
    public function index(Request $request): Response
    {
        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $this->translatedLocales->forIndex(), 'book_index');
        if (null !== $askedLanguage) {
            return $this->negotiator->vary($request, $askedLanguage);
        }

        $books = $this->bookService->findAllPaginated($request->query);

        // Read once for the two things the index takes from it, the row being absent on a catalog that never opened the back-office screen
        $settings = $this->bookSettingsRepository->findSingle();

        // Applies translations for this render only, not on postLoad, so the back office keeps showing the original text
        $this->bookTranslator->apply($books);
        $this->bookTranslator->apply(null === $settings ? [] : [$settings]);

        return $this->negotiator->vary($request, $this->render(
            '@c975LBook/book/index.html.twig',
            [
                'books' => $books,
                // The catalog's own line - null until the editor writes one, the template then falling back to the sentence the index has always printed
                'bookIntro' => $settings?->getIntro(),
                // What the editor composed above the listing - null on a catalog that never opened the screen, which renders nothing rather than failing on a row that was never created
                'bookSettings' => $settings,
            ]
        ));
    }

    // Display, resolving the slug here so an unknown url can fall back on its number or slug start instead of a 404
    #[Route(
        '/{_locale}/{book_prefix}/{slug}',
        name: 'book_display_localized',
        requirements: [
            '_locale' => '%c975l_config.locales_pattern%',
            'slug' => '^([a-z0-9\-]+)',
        ],
        methods: ['GET'],
        condition: self::DISPLAY_CONDITION
    )]
    #[Route(
        '/{book_prefix}/{slug}',
        name: 'book_display',
        requirements: [
            'slug' => '^([a-z0-9\-]+)',
        ],
        methods: ['GET'],
        condition: self::DISPLAY_CONDITION
    )]
    public function display(string $slug, Request $request): Response
    {
        $book = $this->bookService->findOneBySlug($slug);

        // No book has this slug, tried before numbered legacy or truncated urls so a slug like "003-something" is still served
        if (null === $book) {
            return $this->fallbackRedirect($slug);
        }

        // A trashed book answers 410 so search engines drop it, only while restorable, a "gone" Redirect taking over after removal
        if ($book->isDeleted()) {
            throw new GoneHttpException();
        }

        // A hidden book or one in a hidden serie answers 404, not 410, since nothing was removed
        if ($book->isHidden() || ($book->getSerie()?->isHidden() ?? false)) {
            throw $this->createNotFoundException();
        }

        $locales = $this->translatedLocales->forEntry();

        // Guard where a localised url could be refused, currently refusing none as these screens are read in every language
        if (!$this->negotiator->isTranslated($request, $locales)) {
            throw $this->createNotFoundException();
        }

        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $locales, 'book_display', ['slug' => $slug]);
        if (null !== $askedLanguage) {
            return $this->negotiator->vary($request, $askedLanguage);
        }

        // Loads the book, its serie, categories and document titles at once, all read here and all translatable
        $this->bookTranslator->apply([$book, ...(null === $book->getSerie() ? [] : [$book->getSerie()]), ...$book->getShownCategories(), ...$book->getPresses(), ...$book->getMarketings(), ...$book->getPrintables()]);

        return $this->negotiator->vary($request, $this->render(
            '@c975LBook/book/display.html.twig',
            [
                'book' => $book,
            ]
        ));
    }

    // Short link of one letter and the book number (/b3), no url served when the letter setting is empty
    #[Route(
        '/{book_shortcut}{number}',
        name: 'book_shortcut',
        requirements: [
            'book_shortcut' => '[a-z]{1,3}',
            'number' => '[0-9]{1,4}',
        ],
        methods: ['GET'],
        condition: self::SHORTCUT_CONDITION
    )]
    public function shortcut(int $number): Response
    {
        return $this->toBook($this->bookService->findOneByNumber($number));
    }

    // Unknown book url: try its leading number, then the single book whose slug it begins, else 404
    private function fallbackRedirect(string $slug): Response
    {
        $number = preg_match('/^([0-9]{1,4})(-|$)/', $slug, $matches) ? (int) $matches[1] : null;

        $numbered = null === $number ? null : $this->bookService->findOneByNumber($number);

        // A slug opening on digits ("2026-la-rentree") no number leads to may still be one cut short
        return $this->toBook($numbered ?? $this->bookService->findOneBySlugPrefix($slug));
    }

    // 301 and not 302: the numbered or shortened url is the one indexed and shared, and a permanent answer is what hands its standing over to the slug it leads to
    private function toBook(?Book $book): Response
    {
        if (null === $book) {
            throw $this->createNotFoundException();
        }

        // Uses the generator so a numbered url in another language leads to that language's page, not the writing one
        return $this->redirect(
            $this->localizedUrlGenerator->path('book_display', ['slug' => $book->getSlug()]),
            Response::HTTP_MOVED_PERMANENTLY
        );
    }
}
