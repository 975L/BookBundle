<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Mcp;

use c975L\BookBundle\Mcp\BookDetailTools;
use c975L\BookBundle\Mcp\BookMcpProvider;
use c975L\BookBundle\Mcp\CatalogAdminTools;
use c975L\BookBundle\Mcp\CategoryTools;
use c975L\BookBundle\Mcp\CharacterTools;
use c975L\BookBundle\Mcp\ContributorTools;
use c975L\BookBundle\Mcp\SerieTools;
use c975L\BookBundle\Mcp\StripTools;
use c975L\BookBundle\Mcp\TranslationTools;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Repository\SerieRepository;
use c975L\BookBundle\Service\BookCustomizationRegistry;
use c975L\BookBundle\Service\BookTranslator;
use c975L\BookBundle\Service\BookTrashManager;
use c975L\ConfigBundle\Mcp\McpTool;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

// Every tool of the "book" key refused to an account without the role of its screen, before it reads or writes anything
class CatalogAccessTest extends TestCase
{
    use CatalogRowsTestTrait;

    // The tools only an administrator calls
    private const array ADMIN_TOOLS = ['book_part_delete', 'book_publish', 'book_visibility', 'book_trashed', 'book_trash', 'book_restore', 'book_purge'];

    // An account editing nothing is refused every tool
    public function testEveryToolRefusedWithoutARole(): void
    {
        foreach ($this->tools([]) as $tool) {
            $this->assertNotSame('', $this->refusal(fn (): mixed => $this->call($tool)), $tool->name);
        }
    }

    // An editor is refused what only an administrator does
    public function testAdminToolsRefusedToAnEditor(): void
    {
        foreach ($this->tools(['site-role-editor']) as $tool) {
            if (\in_array($tool->name, self::ADMIN_TOOLS, true)) {
                $this->assertStringContainsString('administrator', $this->refusal(fn (): mixed => $this->call($tool)), $tool->name);
            }
        }
    }

    // The tools of an account holding the role entries given, over rows finding nothing
    /**
     * @param list<string> $roles
     *
     * @return list<McpTool>
     */
    private function tools(array $roles): array
    {
        $rows = $this->rows([], $roles);
        $entityManager = $this->entityManager();
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): string => 'ROLE_' . $key);
        $provider = new BookMcpProvider(
            $this->createStub(BookRepository::class),
            $this->createStub(SerieRepository::class),
            $entityManager,
            $configService,
            $this->security($roles),
            new MockClock('2026-11-30 10:00'),
            '/nowhere',
            new SerieTools($rows),
            new ContributorTools($rows),
            new CharacterTools($rows),
            new StripTools($rows),
            new CategoryTools($rows, $entityManager),
            new TranslationTools($rows, $this->createStub(BookTranslator::class), $entityManager),
            new CatalogAdminTools($rows, $this->createStub(BookTrashManager::class), $entityManager),
            new BookDetailTools($rows, $this->createStub(BookCustomizationRegistry::class), $entityManager),
        );

        return iterator_to_array($provider->getMcpTools(), false);
    }

    // A tool called with a plain value for each parameter it requires
    private function call(McpTool $tool): mixed
    {
        $arguments = [];
        foreach (new \ReflectionFunction($tool->handler)->getParameters() as $parameter) {
            if ($parameter->isOptional()) {
                break;
            }
            $type = $parameter->getType();
            $arguments[] = match ($type instanceof \ReflectionNamedType ? $type->getName() : 'string') {
                'int' => 1,
                'bool' => true,
                'array' => [],
                default => 'book',
            };
        }

        return ($tool->handler)(...$arguments);
    }
}
