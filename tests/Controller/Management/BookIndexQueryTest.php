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
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\EntityRepositoryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

// The index draws each book's serie, translation, author and illustrator, and Doctrine reads the version it replaces: all come with the books, the trash still left out
class BookIndexQueryTest extends TestCase
{
    public function testTheIndexReadsWhatItShowsWithTheBooks(): void
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->method('getRootAliases')->willReturn(['entity']);
        $joins = [];
        $queryBuilder->method('leftJoin')->willReturnCallback(static function (string $join, string $alias) use (&$joins, $queryBuilder): QueryBuilder {
            $joins[$join] = $alias;

            return $queryBuilder;
        });
        $queryBuilder->expects($this->once())->method('addSelect')->with('indexSerie', 'indexTranslation', 'indexAuthor', 'indexIllustrator')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('andWhere')->with('entity.isDeleted = :isDeleted')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('setParameter')->with('isDeleted', false)->willReturnSelf();
        $repository = $this->createStub(EntityRepositoryInterface::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);

        $controller = new \ReflectionClass(BookCrudController::class)->newInstanceWithoutConstructor();
        new \ReflectionProperty(BookCrudController::class, 'requestStack')->setValue($controller, new RequestStack([new Request()]));
        $container = new Container();
        $container->set(EntityRepositoryInterface::class, $repository);
        $controller->setContainer($container);

        $controller->createIndexQueryBuilder(
            new SearchDto(new Request(), null, null, [], [], null),
            new EntityDto(Book::class, new ClassMetadata(Book::class)),
            new FieldCollection([]),
            new FilterCollection([]),
        );

        $this->assertSame(['entity.serie' => 'indexSerie', 'entity.translationBook' => 'indexTranslation', 'entity.author' => 'indexAuthor', 'entity.illustrator' => 'indexIllustrator'], $joins);
    }

    // The choices of the version fields are the books alone: the version each replaces is a lazy collection, read only when asked for
    public function testTheVersionChoicesJoinNothing(): void
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->never())->method('addSelect');
        $queryBuilder->expects($this->never())->method('leftJoin');
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('orderBy')->willReturnSelf();
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);
        $contextProvider = $this->createStub(AdminContextProviderInterface::class);
        $contextProvider->method('getContext')->willReturn(null);

        $controller = new \ReflectionClass(BookCrudController::class)->newInstanceWithoutConstructor();
        $container = new Container();
        $container->set(AdminContextProviderInterface::class, $contextProvider);
        $controller->setContainer($container);
        $versions = new \ReflectionMethod(BookCrudController::class, 'versionQueryBuilder')->invoke($controller);

        $this->assertSame($queryBuilder, $versions($repository));
    }
}
