<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Entity;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\Contributor;
use c975L\ConfigBundle\Contract\UserInterface;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\Index\IndexedColumn;
use Doctrine\DBAL\Schema\Index\IndexType;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\ResolveTargetEntityListener;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;

// The link between two versions of a book: a lazy collection on the replaced side, so a hydrated book costs no query for it, and still one book at most, held by the unique column
class BookVersionMappingTest extends TestCase
{
    // The replaced side is a collection, which Doctrine leaves unread until asked for, where an inverse one-to-one is fetched for every book
    public function testTheReplacedVersionIsReadOnlyWhenAskedFor(): void
    {
        $metadata = $this->entityManager()->getClassMetadata(Book::class);

        $this->assertSame(ClassMetadata::ONE_TO_MANY, $metadata->getAssociationMapping('previousVersions')->type());
        $this->assertSame(ClassMetadata::FETCH_LAZY, $metadata->getAssociationMapping('previousVersions')->fetch);
    }

    // The column keeps its unique index: a version still replaces one book only, and the schema is the same as before
    public function testTheVersionColumnStaysUnique(): void
    {
        $entityManager = $this->entityManager();
        $table = new SchemaTool($entityManager)->getSchemaFromMetadata([$entityManager->getClassMetadata(Book::class)])->getTable($entityManager->getClassMetadata(Book::class)->getTableName());

        $unique = array_filter($table->getIndexes(), static fn (Index $index): bool => IndexType::UNIQUE === $index->getType()
            && ['version_id'] === array_map(static fn (IndexedColumn $column): string => $column->getColumnName()->toString(), $index->getIndexedColumns()));

        $this->assertCount(1, $unique);
    }

    // Both ends are laid together, and a book taking another's place frees the one it replaced before
    public function testBothEndsFollowEachOther(): void
    {
        $first = new Book();
        $second = new Book();
        $third = new Book();

        $first->setNewerVersion($third);
        $this->assertSame($first, $third->getPreviousVersion());

        $third->setPreviousVersion($second);
        $this->assertSame($second, $third->getPreviousVersion());
        $this->assertSame($third, $second->getNewerVersion());
        $this->assertNull($first->getNewerVersion());

        $second->setNewerVersion(null);
        $this->assertNull($third->getPreviousVersion());
    }

    // The bundle's mapping read on its own, the site's user standing in through any mapped entity
    private function entityManager(): EntityManager
    {
        $config = ORMSetup::createAttributeMetadataConfig([__DIR__ . '/../../src/Entity'], true);
        $config->enableNativeLazyObjects(true);
        $config->setUseSchemaEditorApi(true);
        $eventManager = new EventManager();
        $resolver = new ResolveTargetEntityListener();
        $resolver->addResolveTargetEntity(UserInterface::class, Contributor::class, []);
        $eventManager->addEventSubscriber($resolver);

        return new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config, $eventManager);
    }
}
