<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Controller;

use c975L\BookBundle\Controller\BookController;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookSettings;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Repository\BookSettingsRepository;
use c975L\BookBundle\Service\BookServiceInterface;
use c975L\BookBundle\Service\BookTranslatedLocales;
use c975L\BookBundle\Service\BookTranslator;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\UiBundle\Model\Pagination;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;

// The catalog's index reads the single settings row for its own line and the blocks above its listing, whose absence is the ordinary state of a catalog that never opened the back-office screen
class BookControllerTest extends TestCase
{
    // The parameters the index hands its template, the row being whatever the test passes
    private function renderIndexWith(?BookSettings $settings): array
    {
        $parameters = [];

        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(function (string $name, array $context) use (&$parameters): string {
            $parameters = $context;

            return '<index>';
        });

        $bookService = $this->createStub(BookServiceInterface::class);
        $bookService->method('findAllPaginated')->willReturn(new Pagination([], 1, 10, 0));

        $settingsRepository = $this->createStub(BookSettingsRepository::class);
        $settingsRepository->method('findSingle')->willReturn($settings);

        $container = new Container();
        $container->set('twig', $twig);

        $controller = new BookController(
            $bookService,
            $settingsRepository,
            $this->createStub(BookTranslatedLocales::class),
            $this->createStub(BookTranslator::class),
            $this->createNegotiator(),
            $this->createStub(LocalizedUrlGenerator::class),
        );
        $controller->setContainer($container);
        $controller->index(new Request());

        return $parameters;
    }

    public function testIndexPassesTheIntroWrittenInTheBackOffice(): void
    {
        $settings = new BookSettings()->setIntro('Nos livres, à lire dès 3 ans.');

        $this->assertSame('Nos livres, à lire dès 3 ans.', $this->renderIndexWith($settings)['bookIntro']);
    }

    // Null rather than a string: Book:Explanation then puts the shipped sentence back
    public function testIndexPassesNoIntroWhenTheCatalogHasNoSettingsRow(): void
    {
        $this->assertNull($this->renderIndexWith(null)['bookIntro']);
    }

    // The row itself, whose blocks the template renders above the listing, beside the books it lists
    public function testIndexPassesTheSettingsRowBesideTheBooks(): void
    {
        $settings = new BookSettings();
        $parameters = $this->renderIndexWith($settings);

        $this->assertSame($settings, $parameters['bookSettings']);
        $this->assertArrayHasKey('books', $parameters);
    }

    // The negotiator as a screen answering in one language alone meets it: nobody to move, and the response handed straight back
    private function createNegotiator(): LocalizedRouteNegotiator
    {
        $negotiator = $this->createStub(LocalizedRouteNegotiator::class);
        $negotiator->method('redirectToAskedLanguage')->willReturn(null);
        $negotiator->method('vary')->willReturnCallback(static fn (Request $request, Response $response): Response => $response);

        return $negotiator;
    }

    // A link cut short answers 301 to the one book its slug begins, and 404 when none does
    public function testASlugCutShortRedirectsToTheBookItBegins(): void
    {
        $bookService = $this->createStub(BookServiceInterface::class);
        $bookService->method('findOneBySlugPrefix')->willReturnMap([
            ['la-neige-le-taureau-et-les-canard', new Book()->setSlug('la-neige-le-taureau-et-les-canards')],
            ['rien-de-tel-ici', null],
        ]);
        $urlGenerator = $this->createStub(LocalizedUrlGenerator::class);
        $urlGenerator->method('path')->willReturnCallback(static fn (string $route, array $parameters): string => '/histoire/' . $parameters['slug']);

        $controller = new BookController(
            $bookService,
            $this->createStub(BookSettingsRepository::class),
            $this->createStub(BookTranslatedLocales::class),
            $this->createStub(BookTranslator::class),
            $this->createNegotiator(),
            $urlGenerator,
        );
        $controller->setContainer(new Container());

        $response = $controller->display('la-neige-le-taureau-et-les-canard', new Request());

        $this->assertSame(Response::HTTP_MOVED_PERMANENTLY, $response->getStatusCode());
        $this->assertSame('/histoire/la-neige-le-taureau-et-les-canards', $response->headers->get('Location'));

        $this->expectException(NotFoundHttpException::class);
        $controller->display('rien-de-tel-ici', new Request());
    }

    // A slug opening on digits no number leads to is still read as one cut short
    public function testASlugOpeningOnDigitsFallsBackOnTheBookItBegins(): void
    {
        $bookService = $this->createStub(BookServiceInterface::class);
        $bookService->method('findOneByNumber')->willReturn(null);
        $bookService->method('findOneBySlugPrefix')->willReturn(new Book()->setSlug('2026-la-rentree-des-classes'));
        $urlGenerator = $this->createStub(LocalizedUrlGenerator::class);
        $urlGenerator->method('path')->willReturnCallback(static fn (string $route, array $parameters): string => '/histoire/' . $parameters['slug']);

        $controller = new BookController(
            $bookService,
            $this->createStub(BookSettingsRepository::class),
            $this->createStub(BookTranslatedLocales::class),
            $this->createStub(BookTranslator::class),
            $this->createNegotiator(),
            $urlGenerator,
        );
        $controller->setContainer(new Container());

        $response = $controller->display('2026-la-rentree-des', new Request());

        $this->assertSame(Response::HTTP_MOVED_PERMANENTLY, $response->getStatusCode());
        $this->assertSame('/histoire/2026-la-rentree-des-classes', $response->headers->get('Location'));
    }

    // A book told in a serie set aside is off the site as its serie is, by slug as by number
    public function testABookOfASerieSetAsideIsNotFound(): void
    {
        $bookService = $this->createStub(BookServiceInterface::class);
        $bookService->method('findOneBySlug')->willReturn(new Book()->setSlug('tome-1')->setSerie(new Serie()->setHidden(true)));

        $controller = new BookController(
            $bookService,
            $this->createStub(BookSettingsRepository::class),
            $this->createStub(BookTranslatedLocales::class),
            $this->createStub(BookTranslator::class),
            $this->createNegotiator(),
            $this->createStub(LocalizedUrlGenerator::class),
        );
        $controller->setContainer(new Container());

        $this->expectException(NotFoundHttpException::class);

        $controller->display('tome-1', new Request());
    }
}
