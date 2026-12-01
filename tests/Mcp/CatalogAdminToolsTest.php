<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Mcp;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookSettings;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Mcp\CatalogAdminTools;
use c975L\BookBundle\Mcp\TranslationTools;
use c975L\BookBundle\Service\BookTranslator;
use c975L\BookBundle\Service\BookTrashManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

// What only an administrator does to the catalog, and the texts an editor writes in the other languages
class CatalogAdminToolsTest extends TestCase
{
    use CatalogRowsTestTrait;

    // A book published today or on a day, taken back to a draft by an empty day, a malformed day refused
    public function testPublish(): void
    {
        $book = new Book();
        $tools = $this->tools([Book::class => [1 => $book]]);

        $this->assertSame('2026-11-30', $tools->publish('book', 1, 'today')['published']);
        $this->assertSame('2026-12-24', $tools->publish('book', 1, '2026-12-24')['published']);
        $this->assertNull($tools->publish('book', 1, '')['published']);
        $this->assertStringContainsString('YYYY-MM-DD', $this->refusal(static fn (): array => $tools->publish('book', 1, '24/12/2026')));
        $this->assertStringContainsString('book, strip', $this->refusal(static fn (): array => $tools->publish('serie', 1, 'today')));
    }

    // A row shown or hidden, a serie still showing a book refused its hiding
    public function testVisibility(): void
    {
        $serie = new Serie();
        $serie->addBook(new Book());
        $strip = new Strip();
        $tools = $this->tools([Serie::class => [1 => $serie], Strip::class => [1 => $strip]]);

        $this->assertTrue($tools->visibility('strip', 1, true)['hidden']);
        $this->assertFalse($tools->visibility('serie', 1, false)['hidden']);
        $this->assertStringContainsString('hide them first', $this->refusal(static fn (): array => $tools->visibility('serie', 1, true)));
    }

    // A row put in the trash, a character deleted outright, a person still credited refused
    public function testTrash(): void
    {
        $book = new Book();
        $character = new Character();
        $person = $this->createStub(Contributor::class);
        $person->method('holdsContent')->willReturn(true);
        $trashManager = $this->createMock(BookTrashManager::class);
        $trashManager->expects($this->once())->method('moveToTrash')->with($book);
        $tools = $this->tools([Book::class => [1 => $book], Character::class => [1 => $character], Contributor::class => [1 => $person]], $trashManager);

        $this->assertTrue($tools->trash('book', 1)['trashed']);
        $this->assertFalse($tools->trash('character', 1)['trashed']);
        $this->assertSame([$character], $this->removed);
        $this->assertStringContainsString('move them first', $this->refusal(static fn (): array => $tools->trash('contributor', 1)));
    }

    // Only a row of the trash is restored or removed for good, the purge leaving its page answering 410
    public function testRestoreAndPurge(): void
    {
        $book = new Book()->setIsDeleted(true);
        $shown = new Book();
        $trashManager = $this->createMock(BookTrashManager::class);
        $trashManager->expects($this->once())->method('restore')->with($book);
        $trashManager->expects($this->once())->method('deletePermanently')->with($book, 'book_display');
        $tools = $this->tools([Book::class => [1 => $book, 2 => $shown]], $trashManager);

        $tools->restore('book', 1);
        $tools->purge('book', 1);
        $this->assertStringContainsString('No book 2 in the trash', $this->refusal(static fn (): array => $tools->purge('book', 2)));
    }

    // A translation written in a language the site offers, only the fields the row translates
    public function testTranslate(): void
    {
        $book = new Book()->setTitle('item-1');
        $translator = $this->createMock(BookTranslator::class);
        $translator->method('getTranslatableLocales')->willReturn(['en']);
        $translator->method('fields')->willReturn(['title', 'summary']);
        $translator->method('all')->willReturn(['en' => ['title' => 'item-2']]);
        $translator->expects($this->once())->method('store')->with($book, 'en', ['title' => 'item-2']);
        $tools = new TranslationTools($this->rows([Book::class => [1 => $book]]), $translator, $this->entityManager());

        $this->assertSame(['en' => ['title' => 'item-2']], $tools->write('book', 'en', ['title' => 'item-2'], 1)['translations']);
        $this->assertStringContainsString('one of en', $this->refusal(static fn (): array => $tools->write('book', 'de', ['title' => 'item-2'], 1)));
        $this->assertStringContainsString('translates title, summary', $this->refusal(static fn (): array => $tools->write('book', 'en', ['slug' => 'item-2'], 1)));
        $this->assertSame(['title' => 'item-1', 'summary' => null], $tools->get('book', 1)['source']);
    }

    // The catalog page translated once its settings are saved
    public function testTranslateSettings(): void
    {
        $settings = new BookSettings()->setIntro('intro-1');
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn($settings);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $translator = $this->createStub(BookTranslator::class);
        $translator->method('fields')->willReturn(['intro']);

        $this->assertSame(['intro' => 'intro-1'], new TranslationTools($this->rows(), $translator, $entityManager)->get('settings')['source']);
    }

    // The administrator's tools over the rows given
    /** @param array<class-string, array<int, object>> $rows */
    private function tools(array $rows, ?BookTrashManager $trashManager = null): CatalogAdminTools
    {
        $entityManager = $this->entityManager($rows);

        return new CatalogAdminTools($this->rows(entityManager: $entityManager), $trashManager ?? $this->createStub(BookTrashManager::class), $entityManager);
    }
}
