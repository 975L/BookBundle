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
use c975L\BookBundle\Entity\BookMedia;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Service\BookTranslator;
use c975L\BookBundle\Service\BookVersionPublisher;
use c975L\UiBundle\Service\TranslationCopier;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\String\Slugger\AsciiSlugger;

// Publishing a new version: the book keeps its identity, the twin takes the version set aside
class BookVersionPublisherTest extends TestCase
{
    // The twin is the same book under another title: same number, same language, same author, and it names the one replacing it
    public function testThePreviousVersionIsTheSameBookUnderAnotherTitle(): void
    {
        $book = new Book()
            ->setTitle('Chat et Chocolat')
            ->setSlug('chat-et-chocolat')
            ->setNumber(12)
            ->setLanguage('fr')
            ->setAuthor(new Contributor()->setName('Contes du Soir')->setSlug('contes-du-soir'))
            ->setData(['idea' => 'Melvin, 5 ans']);

        $previous = $this->publisher()->createPreviousVersion($book, 'Chat et Chocolat — Édition originale');

        $this->assertSame('Chat et Chocolat — Édition originale', $previous->getTitle());
        $this->assertSame('chat-et-chocolat-previous', $previous->getSlug());
        $this->assertSame(12, $previous->getNumber());
        $this->assertSame('fr', $previous->getLanguage());
        $this->assertSame('Contes du Soir', $previous->getAuthor()?->getName());
        $this->assertSame(['idea' => 'Melvin, 5 ans'], $previous->getData());
        $this->assertSame($book, $previous->getNewerVersion());
        // The book itself did not move address: it is the one outside links carry
        $this->assertSame('chat-et-chocolat', $book->getSlug());
    }

    // A third version chains onto the second: the sequence the screen plays - free the previous version, bring the twin to life, hang the old one behind it (see BookCrudController::publishVersion())
    public function testAThirdVersionChainsOnTheSecond(): void
    {
        $book = new Book()->setTitle('Chat et Chocolat')->setSlug('chat-et-chocolat');
        $first = new Book()->setTitle('Chat et Chocolat — Édition originale')->setNewerVersion($book);

        $first->setNewerVersion(null);
        $second = $this->publisher()->createPreviousVersion($book, 'Chat et Chocolat — Édition revue');
        $first->setNewerVersion($second);

        // The book is replaced by the twin, the twin by nothing, and the previous version is reached behind it
        $this->assertSame($book, $second->getNewerVersion());
        $this->assertSame($second, $book->getPreviousVersion());
        $this->assertSame($second, $first->getNewerVersion());
        $this->assertSame($first, $second->getPreviousVersion());
    }

    // A moved edition takes the ISBN and the date the text came out under, and nothing else: the files and the platforms belong to the book (see BookEditionType)
    public function testMovingAFormatTakesItsCivilStatusAlone(): void
    {
        $book = new Book()->setTitle('Chat et Chocolat')->setSlug('chat-et-chocolat');
        $edition = new BookEdition()->setKind('digital')->setIsbn('9791092030143');
        $link = new BookLink()->setKind('epub_kobo');

        $book->addEdition($edition);
        $book->addLink($link);

        $previous = new Book()->setTitle('Chat et Chocolat — Édition originale');
        $this->publisher()->moveEdition($edition, $previous);

        $this->assertSame($previous, $edition->getBook());
        $this->assertSame('9791092030143', $edition->getIsbn());
        // The platform stays with the book keeping the page: it is the one the reader reaches
        $this->assertSame($book, $link->getBook());
    }

    // The version bearing that name, null for a book publishing none under it
    public function testTheEditionIsFoundByTheNameItIsPublishedUnder(): void
    {
        $book = new Book();
        $audio = new BookEdition()->setKind('audio');
        $book->addEdition($audio);

        $this->assertSame($audio, $this->publisher()->editionOfKind($book, 'audio'));
        $this->assertNull($this->publisher()->editionOfKind($book, 'paper'));
    }

    // The summary is copied over as it stands, so what it says in the site's other languages follows it - the title is the editor's own, in every language (see TranslationCopier)
    public function testThePreviousVersionCarriesTheTranslationsOfItsSummaryAlone(): void
    {
        $copied = [];
        $translationCopier = $this->createStub(TranslationCopier::class);
        $translationCopier->method('copy')->willReturnCallback(static function (string $ownerType, object $source, object $copy, ?array $fields = null) use (&$copied): void {
            $copied[] = [$ownerType, $source, $copy, $fields];
        });

        $book = new Book()->setTitle('Chat et Chocolat')->setSlug('chat-et-chocolat');
        $previous = $this->publisher(translationCopier: $translationCopier)->createPreviousVersion($book, 'Chat et Chocolat — Édition originale');

        $this->assertSame([[BookTranslator::OWNER_BOOK, $book, $previous, ['summary']]], $copied);
    }

    // A title near the column's length is cut so the suffix still fits, rather than failing the flush after the chain was already undone
    public function testThePreviousTitleFitsTheColumn(): void
    {
        $title = $this->publisher()->previousTitle(new Book()->setTitle(str_repeat('é', 100)), ' — previous version');

        $this->assertSame(100, mb_strlen($title));
        $this->assertStringEndsWith(' — previous version', $title);
        $this->assertSame('Tome 1 — previous version', $this->publisher()->previousTitle(new Book()->setTitle('Tome 1'), ' — previous version'));
    }

    // Setting aside in one transaction: the twin under the suffixed title replaced by the book, taking its editions, the book keeping its slug
    public function testSetAsideHandsWhatCameOutToTheTwin(): void
    {
        $persisted = [];
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('wrapInTransaction')->willReturnCallback(static fn (callable $work): mixed => $work());
        $em->method('persist')->willReturnCallback(static function (object $row) use (&$persisted): void {
            $persisted[] = $row;
        });
        $book = new Book()->setTitle('item-1')->setSlug('item-1');
        $edition = new BookEdition()->setKind('digital')->setBook($book);
        $book->addEdition($edition);

        $title = $this->publisher(entityManager: $em)->setAside($book, ' — previous version');

        $this->assertSame('item-1 — previous version', $title);
        $this->assertCount(1, $persisted);
        $this->assertSame($book, $persisted[0]->getNewerVersion());
        $this->assertSame($persisted[0], $edition->getBook());
        $this->assertSame('item-1', $book->getSlug());
    }

    // Set aside with withdrawal, the twin's editions go out of print; without, they stay on sale
    public function testSetAsideWithdrawsTheTwinsEditionsWhenAsked(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('wrapInTransaction')->willReturnCallback(static fn (callable $work): mixed => $work());
        $book = new Book()->setTitle('item-1')->setSlug('item-1');
        $book->addEdition($withdrawn = new BookEdition()->setKind('digital'));
        $other = new Book()->setTitle('item-2')->setSlug('item-2');
        $other->addEdition($kept = new BookEdition()->setKind('digital'));

        $publisher = $this->publisher(entityManager: $em);
        $publisher->setAside($book, ' — previous version', true);
        $publisher->setAside($other, ' — previous version');

        $this->assertTrue($withdrawn->isOutOfPrint());
        $this->assertFalse($kept->isOutOfPrint());
    }

    // The Apple Books link names the edition gone to the twin: it leaves the book, the other platforms staying
    public function testSetAsideTakesTheAppleBooksLinkOffTheBook(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('wrapInTransaction')->willReturnCallback(static fn (callable $work): mixed => $work());
        $book = new Book()->setTitle('item-1')->setSlug('item-1')
            ->addLink(new BookLink()->setKind('epub_apple')->setUrl('https://books.apple.com/fr/book/id1'))
            ->addLink($kept = new BookLink()->setKind('shop')->setUrl('https://example.org'));

        $this->publisher(entityManager: $em)->setAside($book, ' — previous version');

        $this->assertSame([$kept], array_values($book->getLinks()->toArray()));
    }

    // The book is read again once set aside, so that the new version written next does not find the editions and pages gone to the twin in its collections
    public function testSetAsideReadsTheBookAgain(): void
    {
        $book = new Book()->setTitle('item-1')->setSlug('item-1');
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('wrapInTransaction')->willReturnCallback(static fn (callable $work): mixed => $work());
        $em->expects($this->once())->method('refresh')->with($book);

        $this->publisher(entityManager: $em)->setAside($book, ' — previous version');
    }

    private function publisher(?Book $collides = null, ?TranslationCopier $translationCopier = null, ?EntityManagerInterface $entityManager = null): BookVersionPublisher
    {
        $repository = $this->createStub(BookRepository::class);
        $repository->method('findOneBy')->willReturn($collides);

        return new BookVersionPublisher($repository, new AsciiSlugger(), $translationCopier ?? $this->createStub(TranslationCopier::class), $entityManager ?? $this->createStub(EntityManagerInterface::class));
    }

    // The pages of the text as it came out follow the version set aside; what holds for the text itself - the recording, the trailer - stays with the book keeping the page
    public function testThePagesFollowTheRelegatedVersionAndTheRecordingStays(): void
    {
        $book = new Book()->setTitle('Chat et Chocolat');
        $previous = new Book()->setTitle('Chat et Chocolat - Édition originale');

        $page = new BookMedia()->setKind('page');
        $trailer = new BookMedia()->setKind('trailer');
        $audio = new BookMedia()->setKind('audio_mp3');
        foreach ([$page, $trailer, $audio] as $media) {
            $book->addMedia($media);
        }

        $moved = $this->publisher()->moveMedias($book, $previous, ['page', 'flipbook']);

        $this->assertSame(1, $moved);
        $this->assertSame($previous, $page->getBook());
        $this->assertSame($book, $trailer->getBook());
        $this->assertSame($book, $audio->getBook());
    }
}
