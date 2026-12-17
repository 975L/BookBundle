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
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Enum\BookChannel;
use c975L\BookBundle\Enum\BookEditionFileKind;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Twig\BookSectionsExtension;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Storage\PrivateDirectory;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

// What Google Play Books' crawler finds in the folders it is handed (see GooglePlayFeedController): the ONIX under "onix/<collection>-rights/", the ebooks' files and covers under "ebooks/<collection>/", the audiobooks' recording and cover under "audio/<collection>/", each named the way Google matches them - alphanumeric, the ISBN standing for the book
class GooglePlayFeed
{
    private const string CACHE_KEY = 'book_google_';

    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly BookOnixBuilder $onixBuilder,
        private readonly ConfigServiceInterface $configService,
        private readonly TagAwareCacheInterface $cache,
        private readonly BookPendingVersions $pendingVersions,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        #[Autowire(param: 'kernel.cache_dir')]
        private readonly string $cacheDir,
    ) {
    }

    // The collection code Google gave the publisher, empty while the feed is not set up
    public function collection(): string
    {
        return preg_replace('/[^A-Za-z0-9]/', '', (string) $this->configService->get('book-google-collection')) ?? '';
    }

    // The single ONIX file, named after the publisher and the day the catalog last changed: a new name is what tells the crawler there is something to fetch again. A new version waiting for its day is announced in it, for Google to take pre-orders
    /** @return array{name: string, content: string, modified: \DateTimeImmutable} */
    public function onix(string $baseUrl): array
    {
        $books = $this->bookRepository->findAllForOnix();
        $books = [...$books, ...$this->pendingVersions->forthcoming($books)];
        $publisher = BookOnixBuilder::publisher($this->configService);
        $content = $this->onixBuilder->build($books, $publisher, $baseUrl, self::sent(...), freeAsZeroPrice: true);
        $modified = $this->lastModified($books);

        return [
            'name' => preg_replace('/[^A-Za-z0-9]/', '', new AsciiSlugger()->slug($publisher)->toString()) . '_' . $modified->format('Ymd') . '.xml',
            'content' => $content,
            'modified' => $modified,
        ];
    }

    // Each ebook's own files and its front cover, keyed by the name the crawler asks for - "<ISBN>.epub", "<ISBN>.pdf", "<ISBN>_frontcover.jpg", "<ISBN>_backcover.jpg" - only those on disk, the front cover made from the pages' one for want of the edition's own. The booklet stays home: it is printed by a buyer, not read in a store. A new version waiting for its day hands its files over as soon as it is kept, Google wanting a pre-order's content three days before it comes out. Kept until the catalog or the waiting versions change, the crawler asking for every file in turn
    /** @return array<string, array{path: string, modified: \DateTimeImmutable}> */
    public function ebooks(): array
    {
        return $this->files(false);
    }

    // Each audiobook's recording and its front cover, Google taking one picture only - "<ISBN>.mp3" (or .m4a), "<ISBN>_frontcover.jpg" - an audiobook without its own square cover left home, the pages' portrait one being no stand-in
    /** @return array<string, array{path: string, modified: \DateTimeImmutable}> */
    public function audiobooks(): array
    {
        return $this->files(true);
    }

    /** @return array<string, array{path: string, modified: \DateTimeImmutable}> */
    private function files(bool $audio): array
    {
        return $this->cache->get(self::CACHE_KEY . ($audio ? 'audiobooks' : 'ebooks') . '_' . $this->pendingVersions->stamp(), function (ItemInterface $item) use ($audio): array {
            $item->tag([BookBlockCacheInvalidator::CACHE_TAG_CATALOG]);

            return $this->collect($audio);
        });
    }

    /** @return array<string, array{path: string, modified: \DateTimeImmutable}> */
    private function collect(bool $audio): array
    {
        $files = [];
        $books = $this->bookRepository->findAllForOnix();
        foreach ($books as $book) {
            $this->collectBook($files, $book, $audio, false);
        }

        // An ISBN already sent stays with its live edition, the versions to come holding only new ones (see BookPendingVersions)
        foreach ($this->pendingVersions->forthcoming($books) as $book) {
            $this->collectBook($files, $book, $audio, true);
        }

        return $files;
    }

    // The files of a book's editions sent, a version still to come reading them beside its manifest
    /** @param array<string, array{path: string, modified: \DateTimeImmutable}> $files */
    private function collectBook(array &$files, Book $book, bool $audio, bool $pending): void
    {
        foreach ($book->getEditions() as $edition) {
            $isbn = preg_replace('/\D/', '', (string) $edition->getIsbn()) ?? '';
            // An edition out of print hands over no file, the ONIX alone telling Google to stop selling it
            if (13 !== \strlen($isbn) || !self::sent($edition) || $edition->isOutOfPrint() || $audio !== BookOnixBuilder::isAudio($edition)) {
                continue;
            }

            $sent = $this->editionFiles($pending ? $this->pendingFiles($book, $isbn) : $this->savedFiles($edition), $isbn, $audio);
            if ([] !== $sent) {
                $files += $sent;
                if (!isset($files[$isbn . '_frontcover.jpg'])) {
                    $this->addCover($files, $isbn, $pending ? $this->pendingVersions->cover((string) $book->getSlug()) : $this->pagesCover($book));
                }
            }
        }
    }

    // A saved edition's files on disk, by kind
    /** @return array<string, array{path: string, modified: \DateTimeImmutable}> */
    private function savedFiles(BookEdition $edition): array
    {
        $files = [];
        foreach ($edition->getFiles() as $file) {
            $kind = $file->getKind();
            $path = null === $file->getName() ? null : $this->projectDir . '/' . PrivateDirectory::resolve($file) . '/' . $file->getName();
            if (null !== $kind && !isset($files[$kind]) && null !== $path && is_file($path)) {
                $files[$kind] = ['path' => $path, 'modified' => $file->getUpdatedAt() ?? new \DateTimeImmutable('@' . filemtime($path))];
            }
        }

        return $files;
    }

    // A version still to come's files, by kind, dated the day they were kept
    /** @return array<string, array{path: string, modified: \DateTimeImmutable}> */
    private function pendingFiles(Book $book, string $isbn): array
    {
        return array_map(static fn (string $path): array => ['path' => $path, 'modified' => new \DateTimeImmutable('@' . filemtime($path))], $this->pendingVersions->files((string) $book->getSlug(), $isbn));
    }

    // The edition's book files and covers as drawn, under the names Google matches them by
    /**
     * @param array<string, array{path: string, modified: \DateTimeImmutable}> $onDisk
     *
     * @return array<string, array{path: string, modified: \DateTimeImmutable}>
     */
    private function editionFiles(array $onDisk, string $isbn, bool $audio): array
    {
        $kinds = $audio
            ? [BookEditionFileKind::Audio->value => $isbn, BookEditionFileKind::CoverFront->value => $isbn . '_frontcover.jpg']
            : [BookEditionFileKind::Epub->value => $isbn . '.epub', BookEditionFileKind::Pdf->value => $isbn . '.pdf', BookEditionFileKind::CoverFront->value => $isbn . '_frontcover.jpg', BookEditionFileKind::CoverBack->value => $isbn . '_backcover.jpg'];

        $files = [];
        foreach ($kinds as $kind => $name) {
            if (isset($onDisk[$kind])) {
                // The recording keeps its own extension, mp3 or m4a
                $name = $isbn === $name ? $isbn . '.' . strtolower(pathinfo($onDisk[$kind]['path'], \PATHINFO_EXTENSION)) : $name;
                $files[$name] = $onDisk[$kind];
            }
        }

        // An audiobook goes with its square cover only
        if ($audio && !isset($files[$isbn . '_frontcover.jpg'])) {
            return [];
        }

        // The covers go along a book's file, never alone
        return [] === array_diff_key($files, array_flip([$isbn . '_frontcover.jpg', $isbn . '_backcover.jpg'])) ? [] : $files;
    }

    // What Google is sent: the ebooks and audiobooks ticked "Google", never a printed book
    private static function sent(BookEdition $edition): bool
    {
        return $edition->hasChannel(BookChannel::Google) && (BookOnixBuilder::isEbook($edition) || BookOnixBuilder::isAudio($edition));
    }

    // The cover the pages show, null when it is not on disk
    private function pagesCover(Book $book): ?string
    {
        $cover = BookSectionsExtension::cover($book);
        $path = $this->projectDir . '/public/' . ltrim((string) $cover?->getName(), '/');

        return null !== $cover?->getName() && is_file($path) ? $path : null;
    }

    // The book's cover, for an edition with no cover of its own, handed over as a JPEG since Google takes no WebP - converted once into the cache directory, again only when the cover changes
    /** @param array<string, array{path: string, modified: \DateTimeImmutable}> $files */
    private function addCover(array &$files, string $isbn, ?string $path): void
    {
        if (null === $path) {
            return;
        }

        $modified = (int) filemtime($path);
        if (!\in_array(strtolower(pathinfo($path, \PATHINFO_EXTENSION)), ['jpg', 'jpeg'], true)) {
            $path = $this->jpeg($path, $isbn, $modified);
        }

        if (null !== $path) {
            $files[$isbn . '_frontcover.jpg'] = ['path' => $path, 'modified' => new \DateTimeImmutable('@' . $modified)];
        }
    }

    // The cover re-encoded as a JPEG at the quality the stores' guides ask for, null when GD cannot read it
    private function jpeg(string $source, string $isbn, int $modified): ?string
    {
        $path = $this->cacheDir . '/book-google/' . $isbn . '_frontcover.jpg';
        if (is_file($path) && filemtime($path) >= $modified) {
            return $path;
        }

        $image = imagecreatefromstring((string) file_get_contents($source));
        if (false === $image) {
            return null;
        }

        new Filesystem()->mkdir(\dirname($path));

        return imagejpeg($image, $path, 90) ? $path : null;
    }

    // The latest change among the books sent to Google - the book itself, or one of the files of its editions sent - their release date standing in for a book never edited since
    /** @param Book[] $books */
    private function lastModified(array $books): \DateTimeImmutable
    {
        $latest = new \DateTimeImmutable('@0');
        foreach ($books as $book) {
            $sent = array_filter($book->getEditions()->toArray(), self::sent(...));
            if ([] === $sent) {
                continue;
            }

            $dates = [$book->getModification() ?? $book->getPublished()];
            foreach ($sent as $edition) {
                foreach ($edition->getFiles() as $file) {
                    $dates[] = $file->getUpdatedAt();
                }
            }

            foreach ($dates as $date) {
                if (null !== $date && $date > $latest) {
                    $latest = \DateTimeImmutable::createFromInterface($date);
                }
            }
        }

        return $latest;
    }
}
