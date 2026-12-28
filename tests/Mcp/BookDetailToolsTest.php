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
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookVideo;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Media;
use c975L\BookBundle\Mcp\BookDetailTools;
use c975L\BookBundle\Service\BookCustomizationRegistry;
use PHPUnit\Framework\TestCase;

// The rest of a book's sheet: credits and links replaced, editions and videos saved, the price and the deletions an administrator's
class BookDetailToolsTest extends TestCase
{
    use CatalogRowsTestTrait;

    private Book $book;

    private Contributor $person;

    protected function setUp(): void
    {
        $this->book = new Book()->setTitle('item-1');
        $this->person = new Contributor();
    }

    // The credits replaced by those given in their order, a role the site does not offer refused
    public function testCredits(): void
    {
        $tools = $this->tools();
        $tools->credits(1, [['contributor' => 2, 'role' => 'narrator'], ['contributor' => 2, 'role' => 'translator']]);
        $this->assertSame(['narrator', 'translator'], array_values(array_map(static fn ($credit): ?string => $credit->getRole(), $this->book->getContributors()->toArray())));
        $this->assertSame($this->person, $this->book->getContributors()->first()->getContributor());

        // A credit kept is the same row, only moved, the pair being unique in the database
        $kept = $this->book->getContributors()->last();
        $tools->credits(1, [['contributor' => 2, 'role' => 'translator']]);
        $this->assertSame([$kept], array_values($this->book->getContributors()->toArray()));
        $this->assertSame(0, $kept->getPosition());

        $tools->credits(1, []);
        $this->assertCount(0, $this->book->getContributors());
        $this->assertStringContainsString('narrator, translator', $this->refusal(static fn (): array => $tools->credits(1, [['contributor' => 2, 'role' => 'cook']])));
    }

    // The links replaced by those given, a platform the site does not offer refused
    public function testLinks(): void
    {
        $tools = $this->tools();
        $tools->links(1, [['kind' => 'shop', 'url' => ' https://example.com ']]);
        $this->assertSame('https://example.com', $this->book->getLinks()->first()->getUrl());
        $this->assertStringContainsString('shop', $this->refusal(static fn (): array => $tools->links(1, [['kind' => 'unknown', 'url' => 'https://example.com']])));
    }

    // An edition added with its kind, changed in what is given, its price refused to an editor
    public function testEdition(): void
    {
        $tools = $this->tools();
        $tools->saveEdition(1, kind: 'paper', isbn: '9780000000001', channels: ['shop']);
        $edition = $this->book->getEditions()->first();
        $this->assertInstanceOf(BookEdition::class, $edition);
        $this->assertSame('9780000000001', $edition->getIsbn());
        $this->assertSame(['shop'], $edition->getChannels());

        $this->assertStringContainsString('takes its kind', $this->refusal(static fn (): array => $tools->saveEdition(1)));
        $this->assertStringContainsString('shop, onix', $this->refusal(static fn (): array => $tools->saveEdition(1, kind: 'paper', channels: ['market'])));
        $this->assertStringContainsString('administrator', $this->refusal(fn (): array => $this->tools(['site-role-editor'])->saveEdition(1, kind: 'paper', price: 1500)));
        $this->assertStringContainsString('administrator', $this->refusal(fn (): array => $this->tools(['site-role-editor'])->saveEdition(1, kind: 'paper', channels: ['shop'])));
        $this->assertStringContainsString('administrator', $this->refusal(fn (): array => $this->tools(['site-role-editor'])->saveEdition(1, kind: 'paper', outOfPrint: true)));
        $this->assertStringContainsString('administrator', $this->refusal(fn (): array => $this->tools(['site-role-editor'])->saveEdition(1, kind: 'paper', appleVendorId: '680bcb662eea4')));
        $this->tools()->saveEdition(1, kind: 'paper', price: 1500, appleVendorId: '680bcb662eea4');
        $this->assertSame(1500, $this->book->getEditions()->last()->getPrice());
        $this->assertSame('680bcb662eea4', $this->book->getEditions()->last()->getAppleVendorId());
    }

    // A video read with its file, given its address on the row holding that file, then deleted by an administrator only
    public function testVideo(): void
    {
        $video = new BookVideo()->setName('medias/film.mp4');
        new \ReflectionProperty(Media::class, 'id')->setValue($video, 7);
        $this->book->addVideo($video);
        $tools = $this->tools();
        $tools->saveVideo(1, 7, url: 'https://example.com/embed/abc', title: 'title-1');
        $this->assertSame([['id' => 7, 'url' => 'https://example.com/embed/abc', 'file' => 'medias/film.mp4', 'title' => 'title-1', 'online' => null]], $tools->get(1)['videos']);

        $this->assertStringContainsString('administrator', $this->refusal(fn (): array => $this->tools(['site-role-editor'])->delete(1, 'video', 7)));
        $tools->delete(1, 'video', 7);
        $this->assertCount(0, $this->book->getVideos());
        $this->assertStringContainsString('no video 7', $this->refusal(static fn (): array => $tools->delete(1, 'video', 7)));
    }

    // The author cleared by 0, a campaign day read, a book refused as its own earlier version
    public function testEdit(): void
    {
        $this->book->setAuthor($this->person);
        new \ReflectionProperty($this->book, 'id')->setValue($this->book, 1);
        $tools = $this->tools();
        $tools->edit(1, age: '8+', author: 0, crowdfundingEnd: '2026-12-24');

        $this->assertSame('8+', $this->book->getAge());
        $this->assertNull($this->book->getAuthor());
        $this->assertSame('2026-12-24', $this->book->getCrowdfundingEndDate()?->format('Y-m-d'));
        $this->assertStringContainsString('itself', $this->refusal(static fn (): array => $tools->edit(1, previousVersion: 1)));
        $this->assertStringContainsString('administrator', $this->refusal(fn (): array => $this->tools(['site-role-editor'])->edit(1, previousVersion: 0)));
        $this->assertStringContainsString('YYYY-MM-DD', $this->refusal(static fn (): array => $tools->edit(1, crowdfundingEnd: 'soon')));
    }

    // The tools of an account holding the role entries given, over the book and the person
    /** @param list<string> $roles */
    private function tools(array $roles = ['site-role-editor', 'site-role-admin']): BookDetailTools
    {
        $customization = $this->createStub(BookCustomizationRegistry::class);
        $customization->method('getContributorRoles')->willReturn(['narrator' => 'label.narrator', 'translator' => 'label.translator']);
        $customization->method('getLinkKinds')->willReturn(['shop' => ['label' => 'label.shop', 'group' => 'buy', 'icon' => 'shop']]);
        $customization->method('getEditionKinds')->willReturn(['paper' => 'label.paper']);
        $entityManager = $this->entityManager([Book::class => [1 => $this->book], Contributor::class => [2 => $this->person]]);

        return new BookDetailTools($this->rows(roles: $roles, entityManager: $entityManager), $customization, $entityManager);
    }
}
