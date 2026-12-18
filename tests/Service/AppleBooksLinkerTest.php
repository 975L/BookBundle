<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Service;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookLink;
use c975L\BookBundle\Enum\BookLinkKind;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Service\AppleBooksLinker;
use c975L\BookBundle\Service\BookCustomizationRegistry;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

// The Apple Books link of a book, found by the ISBN of its ebook in Apple's public catalog
class AppleBooksLinkerTest extends TestCase
{
    /** @var list<string> the addresses asked */
    private array $asked = [];

    // An ebook on sale with its ISBN is what Apple is asked for: neither a printed edition nor one out of print
    public function testOnlyTheBooksWithAnEbookOnSaleAreLookedUp(): void
    {
        $sold = new Book()->addEdition(self::edition('9780000000001'));
        $printed = new Book()->addEdition(self::edition('9780000000002', 'paper'));
        $withdrawn = new Book()->addEdition(self::edition('9780000000003')->setOutOfPrint(true));

        $this->assertSame([$sold], $this->linker([], [$printed, $sold, $withdrawn])->pending());
    }

    // A site declaring its own platforms without Apple Books gets no link to it
    public function testASiteLeavingAppleBooksOutLooksNothingUp(): void
    {
        $this->assertSame([], $this->linker([], [new Book()->addEdition(self::edition('9780000000001'))], kinds: ['shop' => []])->pending());
    }

    // The link goes last, in the store set up, saved at once
    public function testABookAppleSellsIsLinked(): void
    {
        $book = new Book()->addEdition(self::edition('978-0-00-000000-1'))->addLink(new BookLink()->setKind('shop')->setUrl('https://example.org')->setPosition(4));
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->once())->method('flush');

        $this->assertSame('https://books.apple.com/be/book/id6839808340', $this->linker([self::answer('ebook')], em: $em, store: ' BE ')->link($book));
        $this->assertSame('https://books.apple.com/be/book/id6839808340', $book->getLink(BookLinkKind::EpubApple->value)?->getUrl());
        $this->assertSame(5, $book->getLink(BookLinkKind::EpubApple->value)->getPosition());
        $this->assertSame(['https://itunes.apple.com/lookup?isbn=9780000000001&country=be'], $this->asked);
    }

    // Not sold yet, or known as something else than an ebook: the book waits, nothing written
    public function testABookAppleDoesNotSellIsLeftAlone(): void
    {
        $book = new Book()->addEdition(self::edition('9780000000001'))->addEdition(self::edition('9780000000002'));
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('flush');

        $this->assertNull($this->linker(['{"resultCount":0,"results":[]}', self::answer('audiobook')], em: $em)->link($book));
        $this->assertCount(0, $book->getLinks());
        $this->assertCount(2, $this->asked);
    }

    // Apple is asked once every three seconds at most, the first lookup not waiting
    public function testTheLookupsAreSpacedOut(): void
    {
        $linker = $this->linker(['{"resultCount":0,"results":[]}', '{"resultCount":0,"results":[]}'], pause: 200_000);

        $start = microtime(true);
        $linker->link(new Book()->addEdition(self::edition('9780000000001')));
        $this->assertLessThan(0.2, microtime(true) - $start);
        $linker->link(new Book()->addEdition(self::edition('9780000000002')));

        $this->assertGreaterThanOrEqual(0.2, microtime(true) - $start);
    }

    // A setting that is no country code falls back on the default store
    public function testAStoreThatIsNoCountryIsNotAskedFor(): void
    {
        $this->linker([self::answer('ebook')], store: 'france')->link(new Book()->addEdition(self::edition('9780000000001')));

        $this->assertStringEndsWith('country=fr', $this->asked[0]);
    }

    // Apple refusing is thrown, never read as a book it does not sell
    public function testARefusalIsThrown(): void
    {
        $this->expectException(ExceptionInterface::class);

        $this->linker([new MockResponse('', ['http_code' => 403])])->link(new Book()->addEdition(self::edition('9780000000001')));
    }

    private static function edition(string $isbn, string $kind = 'digital'): BookEdition
    {
        return new BookEdition()->setKind($kind)->setIsbn($isbn);
    }

    private static function answer(string $kind): string
    {
        return json_encode(['resultCount' => 1, 'results' => [['kind' => $kind, 'trackId' => 6839808340]]], \JSON_THROW_ON_ERROR);
    }

    /**
     * @param list<string|MockResponse> $answers
     * @param list<Book>                $books
     * @param array<string, mixed>      $kinds
     */
    private function linker(array $answers, array $books = [], ?EntityManagerInterface $em = null, string $store = 'fr', array $kinds = ['epub_apple' => []], int $pause = 0): AppleBooksLinker
    {
        $repository = $this->createStub(BookRepository::class);
        $repository->method('findAllWithoutLink')->willReturn($books);
        $customization = $this->createStub(BookCustomizationRegistry::class);
        $customization->method('getLinkKinds')->willReturn($kinds);
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn($store);
        $client = new MockHttpClient(function (string $method, string $url) use (&$answers): MockResponse {
            $this->asked[] = $url;
            $answer = array_shift($answers);

            return $answer instanceof MockResponse ? $answer : new MockResponse((string) $answer);
        });

        return new AppleBooksLinker($repository, $customization, $configService, $client, $em ?? $this->createStub(EntityManagerInterface::class), $pause);
    }
}
