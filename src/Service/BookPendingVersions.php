<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Command\BookPublishCommand;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookContributor;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookMedia;
use c975L\BookBundle\Enum\BookEditionFileKind;
use c975L\BookBundle\Routing\BookRoutePrefix;
use c975L\ConfigBundle\Management\ArchivePath;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// The new versions of books waiting for their day under BookPublishCommand::VERSIONS_DIRECTORY, announced by the feeds before it: a store takes a forthcoming edition as a pre-order, which only comes if the edition is announced ahead, Google wanting its files too (see OnixController and GooglePlayFeed)
class BookPendingVersions
{
    // The pictures a cover is kept as
    private const array COVER_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function __construct(
        private readonly BookRoutePrefix $routePrefix,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // Each version still to come of a book the feed sends, as a book of its own read like any other but never saved nor attached to a saved row: the live book's serie, categories and credits, the manifest's texts, day and editions - an ISBN the feed already sends left to the edition holding it - and the cover the manifest keeps
    /**
     * @param Book[] $books the books the feed already sends
     *
     * @return list<Book>
     */
    public function forthcoming(array $books): array
    {
        $sent = [];
        $lives = [];
        foreach ($books as $book) {
            $lives[(string) $book->getSlug()] = $book;
            foreach ($book->getEditions() as $edition) {
                $sent[self::digits($edition->getIsbn())] = true;
            }
        }

        $forthcoming = [];
        foreach (glob($this->projectDir . '/' . BookPublishCommand::VERSIONS_DIRECTORY . '/*/manifest.json') ?: [] as $path) {
            $manifest = $this->manifest($path);
            if (null === $manifest) {
                continue;
            }

            // Only a book the feed sends: one hidden, in the trash or set aside stays unannounced
            $live = $lives[$manifest['slug']] ?? null;
            $book = null === $live ? null : $this->book($live, $manifest, $sent);
            if (null !== $book && !$book->getEditions()->isEmpty()) {
                $book->setModification(new \DateTimeImmutable('@' . filemtime($path)));
                $forthcoming[] = $book;
            }
        }

        return $forthcoming;
    }

    // The cover of a version still to come, by its book's slug, null for any other: a picture of the version's folder only, never a file above it
    public function cover(string $slug): ?string
    {
        $version = $this->version($slug);

        return null === $version ? null : self::inside($version['folder'], $version['manifest']['medias']['cover'] ?? null, self::COVER_EXTENSIONS);
    }

    // The files a version still to come names for its edition of that ISBN, by kind, handed to a store ahead of the day for its pre-order (Google wants them three days before): each a file of the version's own folder in an extension its kind takes, none for a slug or an ISBN it does not hold
    /** @return array<string, string> */
    public function files(string $slug, string $isbn): array
    {
        $version = $this->version($slug);
        $files = [];
        foreach (\is_array($version['manifest']['editions'] ?? null) ? $version['manifest']['editions'] : [] as $edition) {
            if (!\is_array($edition) || '' === self::digits($isbn) || self::digits(\is_string($edition['isbn'] ?? null) ? $edition['isbn'] : '') !== self::digits($isbn)) {
                continue;
            }

            foreach (\is_array($edition['files'] ?? null) ? $edition['files'] : [] as $kind => $named) {
                $kind = BookEditionFileKind::tryFrom((string) $kind);
                $path = null === $kind ? null : self::inside($version['folder'], \is_array($named) ? ($named['file'] ?? null) : $named, $kind->extensions());
                if (null !== $path) {
                    $files[$kind->value] = $path;
                }
            }
        }

        return $files;
    }

    // Where the kept versions stand, their manifests and when each was kept: what a cache of their files is keyed by, a version kept or published changing it
    public function stamp(): string
    {
        $stamp = '';
        foreach (glob($this->projectDir . '/' . BookPublishCommand::VERSIONS_DIRECTORY . '/*/manifest.json') ?: [] as $path) {
            $stamp .= $path . ':' . filemtime($path) . ';';
        }

        return md5($stamp);
    }

    // The folder and the manifest of a version still to come, by its book's slug, null for any other
    /** @return array{folder: string, manifest: array<mixed>}|null */
    private function version(string $slug): ?array
    {
        $folder = $this->projectDir . '/' . BookPublishCommand::VERSIONS_DIRECTORY . '/' . $slug;
        $manifest = 1 === preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) && is_file($folder . '/manifest.json') ? $this->manifest($folder . '/manifest.json') : null;

        return null === $manifest ? null : ['folder' => $folder, 'manifest' => $manifest];
    }

    // A file the manifest names inside the version's folder (see ArchivePath), in one of the extensions given, null for one above it or of another kind
    /** @param list<string> $extensions */
    private static function inside(string $folder, mixed $name, array $extensions): ?string
    {
        $file = ArchivePath::resolve($folder, $name);

        return null !== $file && \in_array(strtolower(pathinfo($file, \PATHINFO_EXTENSION)), $extensions, true) ? $file : null;
    }

    // A manifest whose day is still ahead, with that day, null for one due or unreadable - a version due is the nightly --pending's to publish
    /** @return array<mixed>|null */
    private function manifest(string $path): ?array
    {
        $manifest = json_decode((string) file_get_contents($path), true);
        $published = \is_array($manifest) ? ($manifest['published'] ?? null) : null;
        $day = \is_string($published) && 1 === preg_match('/^\d{4}-\d{2}-\d{2}$/', $published) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $published) : false;
        if (!\is_array($manifest) || false === $day || $day <= new \DateTimeImmutable('today') || !\is_string($manifest['slug'] ?? null)) {
            return null;
        }

        return [...$manifest, 'day' => $day];
    }

    // The version as a book: the live one's serie, people and categories, its own texts and day, its new editions and its cover
    /**
     * @param array<mixed>        $manifest
     * @param array<string, true> $sent
     */
    private function book(Book $live, array $manifest, array $sent): Book
    {
        $book = new Book()
            ->setSlug((string) $live->getSlug())
            ->setTitle(\is_string($manifest['title'] ?? null) ? trim($manifest['title']) : (string) $live->getTitle())
            ->setSummary(\is_string($manifest['summary'] ?? null) ? $manifest['summary'] : $live->getSummary())
            ->setLanguage(\is_string($manifest['language'] ?? null) ? $manifest['language'] : $live->getLanguage())
            ->setAge(\is_string($manifest['age'] ?? null) ? $manifest['age'] : $live->getAge())
            ->setNumber($live->getNumber())
            ->setSerie($live->getSerie())
            ->setAuthor($live->getAuthor())
            ->setIllustrator($live->getIllustrator())
            ->setPublished($manifest['day']);
        foreach ($live->getCategories() as $category) {
            $book->addCategory($category);
        }
        foreach ($live->getContributors() as $credit) {
            $book->addContributor(new BookContributor()->setContributor($credit->getContributor())->setRole($credit->getRole()));
        }
        $this->editions($book, \is_array($manifest['editions'] ?? null) ? array_values($manifest['editions']) : [], $sent);
        $this->layCover($book);

        return $book;
    }

    // The manifest's editions holding an ISBN the feed does not send yet, in their order
    /**
     * @param list<mixed>         $editions
     * @param array<string, true> $sent
     */
    private function editions(Book $book, array $editions, array $sent): void
    {
        foreach ($editions as $position => $data) {
            $isbn = \is_array($data) && \is_string($data['isbn'] ?? null) ? $data['isbn'] : '';
            if ('' === self::digits($isbn) || isset($sent[self::digits($isbn)])) {
                continue;
            }

            $book->addEdition(new BookEdition()
                ->setKind(\is_string($data['kind'] ?? null) ? $data['kind'] : null)
                ->setIsbn($isbn)
                ->setPages(\is_int($data['pages'] ?? null) ? $data['pages'] : null)
                ->setFormat(\is_string($data['format'] ?? null) ? $data['format'] : null)
                ->setPrice(\is_int($data['price'] ?? null) ? $data['price'] : null)
                ->setCurrency(\is_string($data['currency'] ?? null) ? $data['currency'] : null)
                ->setPosition($position)
                ->setChannels(array_values(array_filter(\is_array($data['channels'] ?? null) ? $data['channels'] : [], is_string(...)))));
        }
    }

    // The cover the version keeps, at the address the ONIX feed serves it under - none while the feed is off, a store then reading the cover on the day
    private function layCover(Book $book): void
    {
        $file = $this->cover((string) $book->getSlug());
        if (null === $file || !$this->routePrefix->isEnabled('book-route-onix')) {
            return;
        }

        $path = $this->urlGenerator->generate('book_onix_forthcoming_cover', ['onix_prefix' => $this->routePrefix->get('book-route-onix'), 'slug' => $book->getSlug(), 'extension' => strtolower(pathinfo($file, \PATHINFO_EXTENSION))]);
        $book->addMedia(new BookMedia()->setKind('cover')->setName(ltrim($path, '/')));
    }

    // The ISBN's digits, the way two spellings of one ISBN compare
    private static function digits(?string $isbn): string
    {
        return preg_replace('/[^0-9X]/', '', strtoupper((string) $isbn)) ?? '';
    }
}
