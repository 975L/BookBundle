<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookContributor;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookLink;
use c975L\BookBundle\Enum\BookLinkKind;
use c975L\BookBundle\Repository\BookRepository;
use c975L\UiBundle\Service\TranslationCopier;
use c975L\UiBundle\Service\UniqueSlug;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

// Publishes a new version, the book keeping its address and identity while a twin takes the old version
class BookVersionPublisher
{
    // What the twin's slug carries on top of the book's. An English word because the bundle knows no site's language, and editable anyway: the slug is a field the editor corrects
    public const string SLUG_SUFFIX = 'previous';

    // The column's length, which the suffix must not overflow
    private const int SLUG_MAX_LENGTH = 100;

    private const int TITLE_MAX_LENGTH = 100;

    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly SluggerInterface $slugger,
        private readonly TranslationCopier $translationCopier,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // In one transaction, moves released editions and pages to a twin replaced by this book, optionally withdrawing them
    public function setAside(Book $book, string $suffix, bool $withdraw = false): string
    {
        return $this->entityManager->wrapInTransaction(function () use ($book, $suffix, $withdraw): string {
            // The version already set aside, read before the twin is born: the twin takes its place beside the book, and it hangs behind the twin - a third version chains onto the second (see Book::$newerVersion)
            $chained = $book->getPreviousVersion();

            // Freed first, and written: the link is unique in database, and the twin's row cannot name the book while the old one still names it
            if ($chained instanceof Book) {
                $chained->setNewerVersion(null);
                $this->entityManager->flush();
            }

            $title = $this->previousTitle($book, $suffix);
            $previous = $this->createPreviousVersion($book, $title);

            // Saved before any move: an edition can only name a book the database knows (see moveEdition())
            $this->entityManager->persist($previous);
            $this->entityManager->flush();
            $chained?->setNewerVersion($previous);

            // Read first, moved after: moveEdition() detaches each edition from the book, and the collection would change under the loop
            foreach ($book->getEditions()->toArray() as $edition) {
                $this->moveEdition($edition, $previous);
                if ($withdraw) {
                    $edition->setOutOfPrint(true);
                }
            }

            // Removes the Apple Books link, which names the moved ISBN and would deliver the new book over the old
            $appleLink = $book->getLink(BookLinkKind::EpubApple->value);
            if ($appleLink instanceof BookLink) {
                $book->removeLink($appleLink);
            }

            // And the pages of the text as it came out, which go with it, their timecodes too - they name those pages: the one staying gets its own
            $this->moveMedias($book, $previous, ['page', 'flipbook', 'cues']);
            $this->entityManager->flush();

            // Read again from the database: moved on the owning side only, the editions and pages still sit in the book's collections in memory, where the new version being written would take them for its own
            $this->entityManager->refresh($book);

            return $title;
        });
    }

    // Twin with same book data but no blocks or ratings, only the summary translation and an editor-written title
    public function createPreviousVersion(Book $book, string $title, ?string $slug = null): Book
    {
        $now = new \DateTimeImmutable();

        $previous = new Book()
            ->setTitle($title)
            ->setSlug($slug ?? $this->previousSlug($book))
            ->setSummary($book->getSummary())
            ->setAuthor($book->getAuthor())
            ->setIllustrator($book->getIllustrator())
            ->setPublished($book->getPublished())
            ->setSerie($book->getSerie())
            ->setNumber($book->getNumber())
            ->setAge($book->getAge())
            ->setLanguage($book->getLanguage())
            // The content belonging to the site follows the text, not the illustration: it is the same book
            ->setData($book->getData())
            ->setCreation($now)
            ->setModification($now)
            ->setNewerVersion($book);

        // Everyone else the book credits follows the text: the twin is the same story, read by the same voice and carried into another language by the same pen (see BookContributor)
        foreach ($book->getContributors() as $credit) {
            $previous->addContributor(new BookContributor()
                ->setContributor($credit->getContributor())
                ->setRole($credit->getRole())
                ->setPosition($credit->getPosition()));
        }

        // The summary is copied, so what it says in the site's other languages is too: the title is the editor's own, and stays theirs in every language
        $this->translationCopier->copy(BookTranslator::OWNER_BOOK, $book, $previous, ['summary']);

        return $previous;
    }

    // The twin's title, the book's own cut so the suffix naming it still fits the column
    public function previousTitle(Book $book, string $suffix): string
    {
        return mb_substr((string) $book->getTitle(), 0, self::TITLE_MAX_LENGTH - mb_strlen($suffix)) . $suffix;
    }

    // The address proposed for the twin. The book keeps its own: it is the one outside links and the search engines carry, and it must lead to the current version
    public function previousSlug(Book $book): string
    {
        $base = mb_substr((string) $book->getSlug(), 0, self::SLUG_MAX_LENGTH - mb_strlen(self::SLUG_SUFFIX) - 1);

        return UniqueSlug::build(
            $this->slugger,
            $base . '-' . self::SLUG_SUFFIX,
            fn (string $candidate): bool => null !== $this->bookRepository->findOneBy(['slug' => $candidate])
        );
    }

    // Moves an edition on the owning side only, since orphanRemoval would delete it, so the target must already exist
    public function moveEdition(BookEdition $edition, Book $target): void
    {
        $edition->setBook($target);
    }

    // Moves pages and flipbook to the twin, not the recording, on the owning side only due to orphanRemoval
    /** @param list<string> $kinds */
    public function moveMedias(Book $source, Book $target, array $kinds): int
    {
        $moved = 0;

        foreach ($source->getMedias()->toArray() as $media) {
            if (\in_array((string) $media->getKind(), $kinds, true)) {
                $media->setBook($target);
                ++$moved;
            }
        }

        return $moved;
    }

    // The version of a book bearing that name, null when it publishes none under it
    public function editionOfKind(Book $book, string $kind): ?BookEdition
    {
        foreach ($book->getEditions() as $edition) {
            if ($kind === $edition->getKind()) {
                return $edition;
            }
        }

        return null;
    }
}
