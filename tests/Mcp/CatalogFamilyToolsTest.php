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
use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Entity\BookSettings;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\SerieMedia;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Mcp\BookMcpProvider;
use c975L\BookBundle\Mcp\CategoryTools;
use c975L\BookBundle\Mcp\CharacterTools;
use c975L\BookBundle\Mcp\ContributorTools;
use c975L\BookBundle\Mcp\SerieTools;
use c975L\BookBundle\Mcp\StripTools;
use PHPUnit\Framework\TestCase;

// The series, people, characters, planches and categories an editor adds and writes: added hidden with a unique slug, only what is given changed
class CatalogFamilyToolsTest extends TestCase
{
    use CatalogRowsTestTrait;

    // A serie added hidden, its slug numbered past one taken, its people and kind set, a wrong kind or language refused
    public function testSerie(): void
    {
        $author = new Contributor();
        $tools = new SerieTools($this->rows([Contributor::class => [3 => $author]], takenSlugs: ['item-1']));

        $this->assertSame('item-1-2', $tools->create('Item 1', ' summary-1 ', 'strip', 'en', 3)['slug']);
        $serie = $this->persisted[0];
        $this->assertInstanceOf(Serie::class, $serie);
        $this->assertTrue($serie->isHidden());
        $this->assertSame('summary-1', $serie->getSummary());
        $this->assertSame('strip', $serie->getKind());
        $this->assertSame($author, $serie->getAuthor());
        $this->assertNotNull($serie->getCreation());

        $this->assertStringContainsString('book or strip', $this->refusal(static fn (): array => $tools->create('item-2', kind: 'novel')));
        $this->assertStringContainsString('fr, en, es', $this->refusal(static fn (): array => $tools->create('item-2', language: 'xx')));
        $this->assertStringContainsString('empty', $this->refusal(static fn (): array => $tools->create(' ')));
    }

    // Every language a book is written in is named in the description an agent reads
    public function testEveryLanguageIsNamedToTheAgent(): void
    {
        foreach ([BookMcpProvider::class, SerieTools::class] as $class) {
            foreach (['create', 'edit'] as $method) {
                $this->assertSame(1, preg_match('/\$language +[^:]+: (.+)$/m', (string) new \ReflectionMethod($class, $method)->getDocComment(), $matches));
                $this->assertSame(Book::LANGUAGES, preg_split('/, | or /', $matches[1]), $class . '::' . $method);
            }
        }
    }

    // A serie's people cleared by 0, its title kept when none is given, its summary cleared by an empty text
    public function testSerieEdit(): void
    {
        $serie = new Serie()->setTitle('item-1')->setSummary('summary-1')->setAuthor(new Contributor());
        $tools = new SerieTools($this->rows([Serie::class => [1 => $serie]]));

        $tools->edit(1, summary: '', author: 0, position: 4);

        $this->assertSame('item-1', $serie->getTitle());
        $this->assertNull($serie->getSummary());
        $this->assertNull($serie->getAuthor());
        $this->assertSame(4, $serie->getPosition());
        $this->assertStringContainsString('No serie 2', $this->refusal(static fn (): array => $tools->edit(2)));
    }

    // A serie names the path of its flyer, null when it holds none
    public function testSerieGetNamesItsFlyer(): void
    {
        $serie = new Serie()->setTitle('item-1');
        $tools = new SerieTools($this->rows([Serie::class => [1 => $serie]]));
        $this->assertNull($tools->get(1)['flyer']);

        $serie->addFlyer(new SerieMedia()->setName('medias/book/series/flyer-item-1.pdf'));
        $this->assertSame('medias/book/series/flyer-item-1.pdf', $tools->get(1)['flyer']);
    }

    // A serie in the trash answers as unknown
    public function testTrashedRowUnknown(): void
    {
        $serie = new Serie()->setTitle('item-1')->setIsDeleted(true);
        $tools = new SerieTools($this->rows([Serie::class => [1 => $serie]]));

        $this->assertStringContainsString('No serie 1', $this->refusal(static fn (): array => $tools->get(1)));
    }

    // A person added hidden, their website cleared by an empty text
    public function testContributor(): void
    {
        $tools = new ContributorTools($this->rows());
        $tools->create('Item 1', website: 'https://example.com');
        $person = $this->persisted[0];
        $this->assertInstanceOf(Contributor::class, $person);
        $this->assertTrue($person->isHidden());
        $this->assertSame('item-1', $person->getSlug());

        $tools = new ContributorTools($this->rows([Contributor::class => [1 => $person]]));
        $tools->edit(1, website: ' ');
        $this->assertNull($person->getWebsite());
    }

    // A character added to the serie named, moved to another one
    public function testCharacter(): void
    {
        $serie = new Serie();
        $other = new Serie();
        $tools = new CharacterTools($this->rows([Serie::class => [1 => $serie, 2 => $other]]));
        $tools->create('Item 1', 1, group: 'group-1');
        $character = $this->persisted[0];
        $this->assertInstanceOf(Character::class, $character);
        $this->assertSame($serie, $character->getSerie());
        $this->assertSame('group-1', $character->getGroupName());

        $tools = new CharacterTools($this->rows([Serie::class => [2 => $other], Character::class => [1 => $character]]));
        $tools->edit(1, serie: 2, group: '');
        $this->assertSame($other, $character->getSerie());
        $this->assertNull($character->getGroupName());
        $this->assertStringContainsString('No serie 9', $this->refusal(static fn (): array => $tools->create('item-2', 9)));
    }

    // A planche added hidden and without a day, its characters replaced by those given, one of another serie refused
    public function testStrip(): void
    {
        $serie = new Serie();
        $first = new Character()->setSerie($serie);
        $second = new Character()->setSerie($serie);
        $tools = new StripTools($this->rows([Serie::class => [1 => $serie], Character::class => [1 => $first, 2 => $second]]));
        $tools->create('Item 1', 1, 3, characters: [1]);
        $strip = $this->persisted[0];
        $this->assertInstanceOf(Strip::class, $strip);
        $this->assertTrue($strip->isHidden());
        $this->assertNull($strip->getPublished());
        $this->assertSame([$first], array_values($strip->getCharacters()->toArray()));

        $tools = new StripTools($this->rows([Strip::class => [1 => $strip], Character::class => [1 => $first, 2 => $second]]));
        $tools->edit(1, characters: [2, 2]);
        $this->assertSame([$second], array_values($strip->getCharacters()->toArray()));
        $tools->edit(1, characters: []);
        $this->assertCount(0, $strip->getCharacters());

        $tools = new StripTools($this->rows([Strip::class => [1 => $strip], Character::class => [3 => new Character()->setSerie(new Serie())]]));
        $this->assertStringContainsString('serie', $this->refusal(static fn (): array => $tools->edit(1, characters: [3])));
    }

    // A category added hidden, its books replaced, its codes kept to the known schemes
    public function testCategory(): void
    {
        $book = new Book();
        $tools = new CategoryTools($this->rows([Book::class => [1 => $book]]), $this->entityManager());
        $tools->create('Item 1', codes: ['thema' => 'FB'], books: [1]);
        $category = $this->persisted[0];
        $this->assertInstanceOf(BookCategory::class, $category);
        $this->assertTrue($category->isHidden());
        $this->assertSame(['thema' => 'FB'], $category->getCodes());
        $this->assertSame([$book], array_values($category->getBooks()->toArray()));
        $this->assertContains($category, $book->getCategories()->toArray());

        $this->assertStringContainsString('clil, thema, bisac', $this->refusal(static fn (): array => $tools->create('item-2', codes: ['dewey' => '800'])));
    }

    // The catalog page's intro written on a new settings row when none is saved
    public function testSettings(): void
    {
        $entityManager = $this->entityManager();
        $tools = new CategoryTools($this->rows(entityManager: $entityManager), $entityManager);

        $this->assertSame(['intro' => 'intro-1'], $tools->editSettings(' intro-1 '));
        $this->assertInstanceOf(BookSettings::class, $this->persisted[0]);
    }
}
