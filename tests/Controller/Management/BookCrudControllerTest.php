<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Controller\Management;

use c975L\BookBundle\Controller\Management\BookCrudController;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Service\BookVersionPublisher;
use c975L\BookBundle\Tests\ServicesContainerTestTrait;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\CrudContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Registry\AdminControllerRegistryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Router\AdminRouteGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class BookCrudControllerTest extends TestCase
{
    use ServicesContainerTestTrait;

    // EasyAdmin prints a flash raw, so a title holding markup is escaped before it reaches one
    public function testTheTitleOfTheVersionSetAsideIsEscapedInItsMessage(): void
    {
        $versionPublisher = $this->createStub(BookVersionPublisher::class);
        $versionPublisher->method('setAside')->willReturn('<b>Item 1</b>');

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id, array $parameters = []): string => $parameters['%title%'] ?? $id);

        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnArgument(0);

        $class = new \ReflectionClass(BookCrudController::class);
        $controller = $class->newInstanceWithoutConstructor();
        $collaborators = [
            'adminUrlGenerator' => $this->adminUrlGenerator(),
            'configService' => $configService,
            'translator' => $translator,
            'versionPublisher' => $versionPublisher,
        ];
        foreach ($collaborators as $property => $service) {
            $class->getProperty($property)->setValue($controller, $service);
        }

        $request = new Request();
        $session = new Session(new MockArraySessionStorage());
        $request->setSession($session);
        $requestStack = new RequestStack([$request]);
        $controller->setContainer($this->securityContainer(true, true, ['request_stack' => $requestStack]));

        $entity = new EntityDto(Book::class, new ClassMetadata(Book::class), null, new Book());
        $controller->publishVersion(AdminContext::forTesting(crudContext: CrudContext::forTesting(entityDto: $entity)), $request);

        $this->assertSame(['&lt;b&gt;Item 1&lt;/b&gt;'], $session->getFlashBag()->get('success'));
    }

    // EasyAdmin's generator is final: a real one, every address it builds being the same
    private function adminUrlGenerator(): AdminUrlGenerator
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/management');

        $adminControllers = $this->createStub(AdminControllerRegistryInterface::class);
        $adminControllers->method('getDashboardCount')->willReturn(1);
        $adminControllers->method('getFirstDashboard')->willReturn('Dashboard');
        $adminControllers->method('getFirstDashboardRoute')->willReturn('management');

        return new AdminUrlGenerator(
            $this->createStub(AdminContextProviderInterface::class),
            $urlGenerator,
            $adminControllers,
            $this->createStub(AdminRouteGeneratorInterface::class),
            $this->createStub(CacheItemPoolInterface::class),
        );
    }
}
