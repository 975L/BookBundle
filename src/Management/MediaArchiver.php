<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Management;

use c975L\BookBundle\Entity\BookColoring;
use c975L\BookBundle\Entity\BookPrintable;
use c975L\BookBundle\Entity\Media;
use c975L\ConfigBundle\Management\ArchivePath;
use c975L\UiBundle\Contract\VichMultiSizeImageInterface;
use c975L\UiBundle\Storage\PrivateDirectory;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

// Shared media file handling, the stored name being the unique natural key so imports restore the same URLs without re-encoding
class MediaArchiver
{
    // Highres siblings produced only by upload, carried in the archive so zoom survives the import
    private const array DERIVATIVE_SUFFIXES = ['-highres', '-thumb'];

    private readonly Filesystem $filesystem;

    public function __construct(
        private readonly EntityManagerInterface $em,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
        $this->filesystem = new Filesystem();
    }

    // Serializes a media and its file for the zip, null if the file is missing, URL-only videos still travelling
    public function export(Media $media, array &$files): ?array
    {
        $name = $media->getName();
        $holdsFile = null !== $name && str_starts_with($name, Media::MEDIA_DIRECTORY . '/');

        $file = $holdsFile ? $this->registerFile($media, $name, $files) : null;
        $fileLost = $holdsFile && null === $file;
        if ($fileLost && null === $media->getYoutubeUrl()) {
            return null;
        }

        $data = [
            'name' => $fileLost ? null : $name,
            'kind' => $media->getKind(),
            'title' => $media->getTitle(),
            'position' => $media->getPosition(),
            'size' => $fileLost ? null : $media->getSize(),
            'youtubeUrl' => $media->getYoutubeUrl(),
            'uploadDate' => $media->getUploadDate()?->format('Y-m-d'),
            // Vich never stamping an imported media, this is the only thing left to date it by
            'updatedAt' => $media->getUpdatedAt()?->format(\DateTimeInterface::ATOM),
            'file' => $file,
        ];

        // A document to print and a drawing to colour travel with their day, else an import would put out at once what was planned week by week
        if ($media instanceof BookPrintable || $media instanceof BookColoring) {
            $data['publishedOn'] = $media->getPublishedOn()?->format('Y-m-d');
        }

        // The crayons too, the illustration they were read off being kept nowhere; the fingerprint is written again as the file is imported
        if ($media instanceof BookColoring) {
            $data['palette'] = $media->getPalette();
        }

        return $data;
    }

    // Writes exported medias by file name, updating in place so existing files keep their row, and detaching absent ones
    /**
     * @template T of Media
     *
     * @param Collection<int, T> $medias  the owner's own collection, read to match and left to the callbacks to mutate
     * @param callable(): T      $factory builds a row of the owner's own subclass for a name the collection doesn't hold yet
     * @param callable(T): mixed $attach
     * @param callable(T): mixed $detach
     *
     * @return list<array{0: T, 1: array}> each written row paired with what the archive says of it, for restoreFiles()
     */
    public function sync(Collection $medias, array $mediasData, callable $factory, callable $attach, callable $detach): array
    {
        // A row with no name (a hosted video) matches nothing: they are all set aside, the archive's own nameless entries each getting a row of their own
        $existing = [];
        $nameless = [];
        foreach ($medias as $media) {
            if (null === $media->getName() || '' === $media->getName()) {
                $nameless[] = $media;

                continue;
            }
            $existing[$media->getName()] = $media;
        }

        $written = [];
        foreach ($mediasData as $mediaData) {
            $name = (string) ($mediaData['name'] ?? '');

            // A name this bundle would never write is not stored, else the next export would carry it into its zip - a row the site already holds under it is left as it is, neither written over nor detached
            if ('' !== $name && !$this->isSafeName($name)) {
                unset($existing[$name]);
                continue;
            }

            $media = '' !== $name && isset($existing[$name]) ? $existing[$name] : $factory();
            unset($existing[$name]);
            $this->fill($media, $mediaData);
            $this->em->persist($media);
            $attach($media);
            $written[] = [$media, $mediaData];
        }

        // What the archive no longer holds is detached, the former nameless rows with it
        foreach ([...array_values($existing), ...$nameless] as $media) {
            $detach($media);
        }

        return $written;
    }

    // Restores archived files under their served names after flush, skipping entries the archive lacks
    /** @param list<array{0: Media, 1: array}> $written */
    public function restoreFiles(array $written, ?string $filesDir): void
    {
        if (null === $filesDir) {
            return;
        }

        foreach ($written as [$media, $mediaData]) {
            $entry = $mediaData['file'] ?? null;
            $name = $media->getName();
            // Read inside the archive's own folder only: a manifest naming "../.env" or a symlink out of it copies nothing (see ArchivePath)
            $archivedPath = \is_string($entry) ? ArchivePath::resolve($filesDir, $entry) : null;
            if (null === $archivedPath || null === $name || !$this->isSafeName($name)) {
                continue;
            }
            $this->filesystem->copy($archivedPath, $this->path($media, $name), true);

            // Written again off the bytes laid back, the copy going round Vich and its listener (see BookColoringFingerprintListener)
            if ($media instanceof BookColoring) {
                $media->setFingerprint(hash_file('xxh128', $archivedPath) ?: null);
            }

            // Laid back beside it under the names the stored file gives them, for an archive holding them (see registerFile())
            foreach ($this->derivativeSuffixes($media) as $suffix) {
                $archivedDerivative = ArchivePath::resolve($filesDir, Media::derivedFilename($entry, $suffix));
                if (null !== $archivedDerivative) {
                    $this->filesystem->copy($archivedDerivative, $this->path($media, Media::derivedFilename($name, $suffix)), true);
                }
            }
        }

        // The fingerprints written above
        $this->em->flush();
    }

    // One row filled with what the archive says of it, its name kept as it is so the file it points at is the one restoreFiles() lays back
    private function fill(Media $media, array $mediaData): void
    {
        // First of the four: it names the media after the url it plays and stamps it, which the lines below then write over with what was actually exported
        if (!empty($mediaData['youtubeUrl'])) {
            $media->setYoutubeUrl($mediaData['youtubeUrl']);
        }

        $media
            ->setName($mediaData['name'] ?? null)
            ->setKind($mediaData['kind'] ?? null)
            ->setTitle($mediaData['title'] ?? null)
            ->setPosition($mediaData['position'] ?? 0)
            ->setSize($mediaData['size'] ?? null)
            ->setUploadDate(isset($mediaData['uploadDate']) ? new \DateTimeImmutable($mediaData['uploadDate']) : null)
            // The column is not nullable, so an archive predating it dates the row from the import rather than leaving it unwritten
            ->setUpdatedAt(isset($mediaData['updatedAt']) ? new \DateTimeImmutable($mediaData['updatedAt']) : new \DateTimeImmutable());

        if ($media instanceof BookPrintable || $media instanceof BookColoring) {
            $media->setPublishedOn(isset($mediaData['publishedOn']) ? new \DateTimeImmutable($mediaData['publishedOn']) : null);
        }

        if ($media instanceof BookColoring) {
            $media->setPalette(\is_array($mediaData['palette'] ?? null) ? array_values(array_filter($mediaData['palette'], \is_string(...))) : null);
        }
    }

    // Registers a file for the zip and returns its archive name, prefixed against homonyms, or null when it has left the disk
    private function registerFile(Media $media, string $name, array &$files): ?string
    {
        $path = $this->path($media, $name);
        if (!is_file($path)) {
            return null;
        }

        $archivePath = 'files/' . bin2hex(random_bytes(8)) . '_' . basename($name);
        $files[$archivePath] = $path;

        // The derivatives travel beside it, named after its archive entry as they are after its stored name, so the metadata needs no reference of their own
        foreach ($this->derivativeSuffixes($media) as $suffix) {
            $derivative = $this->path($media, Media::derivedFilename($name, $suffix));
            if (is_file($derivative)) {
                $files[Media::derivedFilename($archivePath, $suffix)] = $derivative;
            }
        }

        return $archivePath;
    }

    /** @return list<string> */
    private function derivativeSuffixes(Media $media): array
    {
        return $media instanceof VichMultiSizeImageInterface ? self::DERIVATIVE_SUFFIXES : [];
    }

    // Where the file is on disk: under public/, or under the private directory of a file the web server must not hand out (see BookEditionFile)
    private function path(Media $media, string $name): string
    {
        return $this->projectDir . '/' . (PrivateDirectory::resolve($media) ?? 'public') . '/' . $name;
    }

    // Accepts only a plain relative name under this bundle's media directory with an uploadable extension, so an archive can write nothing else
    private function isSafeName(string $name): bool
    {
        return str_starts_with($name, Media::MEDIA_DIRECTORY . '/')
            && !str_contains($name, "\0")
            && !\in_array('..', explode('/', $name), true)
            && \in_array(strtolower(pathinfo($name, \PATHINFO_EXTENSION)), Media::FILE_UPLOAD_EXTENSIONS, true);
    }
}
