<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Controller;

use c975L\BookBundle\Controller\StripController;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Service\BookTranslatedLocales;
use c975L\BookBundle\Service\BookTranslator;
use c975L\BookBundle\Service\SerieServiceInterface;
use c975L\BookBundle\Service\StripServiceInterface;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class StripControllerTest extends TestCase
{
    // A link cut short answers 301 to the one planche its slug begins, and 404 when none does
    public function testASlugCutShortRedirectsToThePlancheItBegins(): void
    {
        $stripService = $this->createStub(StripServiceInterface::class);
        $stripService->method('findOneBySlugPrefix')->willReturnMap([
            ['replique-15-le-cha', new Strip()->setSlug('replique-15-le-chat')],
            ['rien-de-tel-ici', null],
        ]);
        $controller = $this->createController($stripService);

        $response = $controller->display('replique-15-le-cha', new Request());

        $this->assertSame(Response::HTTP_MOVED_PERMANENTLY, $response->getStatusCode());
        $this->assertSame('/strip/replique-15-le-chat', $response->headers->get('Location'));

        $this->expectException(NotFoundHttpException::class);
        $controller->display('rien-de-tel-ici', new Request());
    }

    // A numbered url still leads to the planche carrying the number, the slug it begins not being looked for
    public function testANumberedUrlRedirectsToThePlancheCarryingIt(): void
    {
        $stripService = $this->createStub(StripServiceInterface::class);
        $stripService->method('findOneByNumber')->willReturnMap([[3, new Strip()->setSlug('replique-3')]]);
        $stripService->method('findOneBySlugPrefix')->willReturn(new Strip()->setSlug('003-autre-chose'));

        $response = $this->createController($stripService)->display('003', new Request());

        $this->assertSame('/strip/replique-3', $response->headers->get('Location'));
    }

    // A planche told in a serie set aside is off the site with it
    public function testAPlancheOfAHiddenSerieIsNotFound(): void
    {
        $strip = new Strip()->setSlug('item-1')->setSerie(new Serie()->setHidden(true));
        $stripService = $this->createStub(StripServiceInterface::class);
        $stripService->method('findOneBySlug')->willReturn($strip);

        $this->expectException(NotFoundHttpException::class);
        $this->createController($stripService)->display('item-1', new Request());
    }

    // The controller around a strip service, the generator printing the slug it is handed
    private function createController(StripServiceInterface $stripService): StripController
    {
        $urlGenerator = $this->createStub(LocalizedUrlGenerator::class);
        $urlGenerator->method('path')->willReturnCallback(static fn (string $route, array $parameters): string => '/strip/' . $parameters['slug']);

        $controller = new StripController(
            $this->createStub(BookTranslatedLocales::class),
            $this->createStub(BookTranslator::class),
            $this->createStub(LocalizedRouteNegotiator::class),
            $urlGenerator,
            $this->createStub(SerieServiceInterface::class),
            $stripService,
        );
        $controller->setContainer(new Container());

        return $controller;
    }
}
