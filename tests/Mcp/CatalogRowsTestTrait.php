<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Mcp;

use c975L\BookBundle\Mcp\CatalogRows;
use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

// The rows the catalog tools tests build: an account holding the role entries given, rows found by class and id, slugs taken as given, what is persisted kept
trait CatalogRowsTestTrait
{
    /** @var list<object> */
    private array $persisted = [];

    /** @var list<object> */
    private array $removed = [];

    // Rows over an entity manager finding the rows given by class then id, the slugs given already taken
    /**
     * @param array<class-string, array<int, object>> $rows
     * @param list<string>                            $roles
     * @param list<string>                            $takenSlugs
     */
    private function rows(array $rows = [], array $roles = ['site-role-editor', 'site-role-admin'], array $takenSlugs = [], ?EntityManagerInterface $entityManager = null): CatalogRows
    {
        return new CatalogRows($entityManager ?? $this->entityManager($rows, $takenSlugs), $this->mcpGuard($roles), $this->security($roles), new MockClock('2026-11-30 10:00'));
    }

    // An entity manager finding the rows given, keeping what is persisted and removed
    /**
     * @param array<class-string, array<int, object>> $rows
     * @param list<string>                            $takenSlugs
     */
    private function entityManager(array $rows = [], array $takenSlugs = []): EntityManagerInterface
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturnCallback(static fn (array $criteria): ?object => isset($criteria['slug']) && \in_array($criteria['slug'], $takenSlugs, true) ? new \stdClass() : null);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('find')->willReturnCallback(static fn (string $class, mixed $id): ?object => $rows[$class][$id] ?? null);
        $entityManager->method('getRepository')->willReturn($repository);
        $entityManager->method('persist')->willReturnCallback(function (object $entity): void {
            $this->persisted[] = $entity;
        });
        $entityManager->method('remove')->willReturnCallback(function (object $entity): void {
            $this->removed[] = $entity;
        });

        return $entityManager;
    }

    // The guard of an account holding the role entries given, each entry naming a role of its own
    /** @param list<string> $roles */
    private function mcpGuard(array $roles): McpGuard
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): string => 'ROLE_' . $key);
        $validator = $this->createStub(ValidatorInterface::class);
        $validator->method('validate')->willReturn(new ConstraintViolationList());

        return new McpGuard($this->security($roles), $configService, $validator);
    }

    // An account holding the role entries given
    /** @param list<string> $roles */
    private function security(array $roles): Security
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturnCallback(static fn (string $role): bool => \in_array(substr($role, 5), $roles, true));

        return $security;
    }

    // The message of the refusal a call ends on, the test failed when it ends on none
    private function refusal(callable $call): string
    {
        try {
            $call();
        } catch (ToolCallException $exception) {
            return $exception->getMessage();
        }

        $this->fail('The call was not refused.');
    }
}
