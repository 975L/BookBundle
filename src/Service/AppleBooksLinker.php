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
use c975L\BookBundle\Entity\BookLink;
use c975L\BookBundle\Enum\BookLinkKind;
use c975L\BookBundle\Repository\BookRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

// Puts the Apple Books link on the books Apple sells (see AppleBooksLinkCommand), each looked up by the ISBN of its ebook in Apple's public catalog: no account needed, so a site delivering nothing to Apple itself gets its links too
class AppleBooksLinker
{
    private const string LOOKUP_URL = 'https://itunes.apple.com/lookup';

    // The country of the store read and linked to when the setting names none
    private const string DEFAULT_STORE = 'fr';

    // Whether Apple has been asked already in this run, the next lookup waiting its turn
    private bool $asked = false;

    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly BookCustomizationRegistry $customization,
        private readonly ConfigServiceInterface $configService,
        private readonly HttpClientInterface $httpClient,
        private readonly EntityManagerInterface $em,
        // Apple answers about twenty lookups a minute from one address: one every three seconds reaches every book of the night
        private readonly int $pauseMicroseconds = 3_000_000,
    ) {
    }

    // The books out with an ebook on sale and no Apple Books link, the latest first; none on a site whose platforms leave Apple Books out
    /** @return list<Book> */
    public function pending(): array
    {
        if (!isset($this->customization->getLinkKinds()[BookLinkKind::EpubApple->value])) {
            return [];
        }

        return array_values(array_filter($this->bookRepository->findAllWithoutLink(BookLinkKind::EpubApple->value), static fn (Book $book): bool => [] !== self::isbns($book)));
    }

    // Links the book to its page on Apple Books, saved at once, and tells its address, null while Apple does not sell it; throws when Apple refuses to answer
    public function link(Book $book): ?string
    {
        foreach (self::isbns($book) as $isbn) {
            $url = $this->lookup($isbn);
            if (null === $url) {
                continue;
            }

            $positions = array_map(static fn (BookLink $link): int => (int) $link->getPosition(), $book->getLinks()->toArray());
            $book->addLink(new BookLink()->setKind(BookLinkKind::EpubApple->value)->setUrl($url)->setPosition([] === $positions ? 0 : max($positions) + 1));
            $this->em->flush();

            return $url;
        }

        return null;
    }

    // The address of the ebook Apple sells under that ISBN, written from its Apple ID alone: Apple leads it to the book's page, whatever its title becomes
    private function lookup(string $isbn): ?string
    {
        $store = strtolower(trim((string) $this->configService->get('book-apple-store')));
        $store = 1 === preg_match('/^[a-z]{2}$/', $store) ? $store : self::DEFAULT_STORE;

        // Waits between two lookups, never before the first
        if ($this->asked) {
            usleep($this->pauseMicroseconds);
        }
        $this->asked = true;

        $answer = $this->httpClient->request('GET', self::LOOKUP_URL, [
            'query' => ['isbn' => $isbn, 'country' => $store],
            'timeout' => 30,
        ])->toArray();

        foreach (\is_array($answer['results'] ?? null) ? $answer['results'] : [] as $result) {
            if (\is_array($result) && 'ebook' === ($result['kind'] ?? null) && \is_int($result['trackId'] ?? null)) {
                return sprintf('https://books.apple.com/%s/book/id%d', $store, $result['trackId']);
            }
        }

        return null;
    }

    // The ISBNs of the ebooks a book still sells, digits only
    /** @return list<string> */
    private static function isbns(Book $book): array
    {
        $isbns = [];
        foreach ($book->getEditions() as $edition) {
            $isbn = preg_replace('/\D/', '', (string) $edition->getIsbn()) ?? '';
            if ('' !== $isbn && !$edition->isOutOfPrint() && BookOnixBuilder::isEbook($edition)) {
                $isbns[] = $isbn;
            }
        }

        return $isbns;
    }
}
