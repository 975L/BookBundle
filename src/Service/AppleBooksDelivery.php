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
use c975L\BookBundle\Enum\BookLinkKind;
use c975L\BookBundle\Repository\BookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

// What Apple Books is sent (see AppleBooksDeliverCommand): the ebooks ticked "Apple", each again once one of its files changes. A book Apple has - found by its Apple Books link, or named by Apple when the ISBN is already taken - gets its files; one it has not is created from the ONIX's record, under its ISBN. One gone out of print is taken off sale there, once
class AppleBooksDelivery
{
    // The files Apple takes, a change to another one sending nothing
    private const array KINDS = [BookEditionFileKind::Epub, BookEditionFileKind::EpubSample, BookEditionFileKind::CoverFront];

    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly AppleBooksPackage $package,
        private readonly AppleBooksTransporter $transporter,
        private readonly EntityManagerInterface $em,
        #[Autowire(param: 'kernel.cache_dir')]
        private readonly string $cacheDir,
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->transporter->isConfigured();
    }

    // The editions to send: ebooks ticked "Apple" whose EPUB is on disk, changed since Apple took them - all of them with $force - one ISBN only with $isbn
    /** @return list<BookEdition> */
    public function pending(?string $isbn = null, bool $force = false): array
    {
        $isbn = null === $isbn ? null : preg_replace('/\D/', '', $isbn);
        $editions = array_merge(...array_map(static fn (Book $book): array => array_values($book->getEditions()->toArray()), $this->bookRepository->findAllForOnix()));
        $onSale = array_map(static fn (BookEdition $edition): ?string => $edition->isOutOfPrint() || !self::sent($edition) ? null : $edition->getIsbn(), $editions);

        // One out of print whose ISBN another ticked "Apple" still sells is no withdrawal: Apple files one book per ISBN, and would take the one on sale off
        return array_values(array_filter($editions, fn (BookEdition $edition): bool => $this->isPending($edition, $isbn, $force) && !($edition->isOutOfPrint() && \in_array($edition->getIsbn(), $onSale, true))));
    }

    // One of the editions pending() lists - one out of print only when Apple holds it, under a known vendor id, and has not been told yet
    private function isPending(BookEdition $edition, ?string $isbn, bool $force): bool
    {
        if (!self::sent($edition) || (null !== $isbn && $isbn !== preg_replace('/\D/', '', (string) $edition->getIsbn()))) {
            return false;
        }

        if ($edition->isOutOfPrint()) {
            return null !== $edition->getAppleVendorId() && ($force || null === $edition->getAppleDeliveredAt());
        }

        return null !== $this->package->path($edition, BookEditionFileKind::Epub) && ($force || self::changed($edition));
    }

    // Ticked "Apple" and a digital book, Apple taking no other here
    public static function sent(BookEdition $edition): bool
    {
        return $edition->hasChannel(BookChannel::Apple) && BookOnixBuilder::isEbook($edition);
    }

    // Never sent, or one of its files saved since
    public static function changed(BookEdition $edition): bool
    {
        $delivered = $edition->getAppleDeliveredAt();
        if (null === $delivered) {
            return true;
        }

        foreach (self::KINDS as $kind) {
            $updated = $edition->getFileOf($kind)?->getUpdatedAt();
            if (null !== $updated && $updated > $delivered) {
                return true;
            }
        }

        return false;
    }

    // Sends the edition - only has Apple check it with $verify - and tells what was done, "created", "updated" or "withdrawn", and under which vendor id; throws what Apple refused. A read-aloud EPUB waits for its sample, Apple selling none without it
    /** @return array{action: string, vendorId: string} */
    public function deliver(BookEdition $edition, bool $verify = false): array
    {
        $isbn = preg_replace('/\D/', '', (string) $edition->getIsbn()) ?? '';
        if ($edition->isOutOfPrint()) {
            return $this->withdraw($edition, $isbn, $verify);
        }
        if (true === $edition->getFileOf(BookEditionFileKind::Epub)?->isReadAloud() && null === $this->package->path($edition, BookEditionFileKind::EpubSample)) {
            throw new \RuntimeException('The read-aloud EPUB of ' . $isbn . ' has no sample, which Apple requires.');
        }

        $directory = $this->cacheDir . '/book-apple/' . $isbn;
        $filesystem = new Filesystem();
        $filesystem->remove($directory);
        try {
            $vendorId = $this->vendorId($edition, $directory . '/lookup');
            $created = null === $vendorId;
            try {
                $this->transporter->send($this->package->build($edition, $vendorId ?? $isbn, $created, $directory), $verify);
            } catch (\RuntimeException $e) {
                // The ISBN Apple already holds under a vendor id of its own drawing: the book is there, it gets its files
                $vendorId = $created ? AppleBooksTransporter::existingVendorId($e->getMessage()) : null;
                if (null === $vendorId) {
                    throw $e;
                }
                $this->remember($edition, $vendorId);
                $created = false;
                $this->transporter->send($this->package->build($edition, $vendorId, false, $directory), $verify);
            }

            if (!$verify) {
                $edition->setAppleVendorId($vendorId ?? $isbn)->setAppleDeliveredAt(new \DateTimeImmutable());
                $this->em->flush();
            }

            return ['action' => $created ? 'created' : 'updated', 'vendorId' => $vendorId ?? $isbn];
        } finally {
            $filesystem->remove($directory);
        }
    }

    // Takes an edition out of print off sale on Apple Books, in every country, under the vendor id it is filed under
    /** @return array{action: string, vendorId: string} */
    private function withdraw(BookEdition $edition, string $isbn, bool $verify): array
    {
        $vendorId = $edition->getAppleVendorId() ?? throw new \RuntimeException('The edition ' . $isbn . ' out of print has no Apple vendor id to take off sale.');
        $directory = $this->cacheDir . '/book-apple/' . $isbn;
        $filesystem = new Filesystem();
        $filesystem->remove($directory);
        try {
            $this->transporter->send($this->transporter->withdrawalPackage($vendorId, $directory), $verify);
            if (!$verify) {
                $edition->setAppleDeliveredAt(new \DateTimeImmutable());
                $this->em->flush();
            }

            return ['action' => 'withdrawn', 'vendorId' => $vendorId];
        } finally {
            $filesystem->remove($directory);
        }
    }

    // The vendor id Apple files the edition under: the one kept, else the one of the book its Apple Books link points to, kept as soon as found - null for a book Apple has not
    private function vendorId(BookEdition $edition, string $directory): ?string
    {
        if (null !== $edition->getAppleVendorId()) {
            return $edition->getAppleVendorId();
        }

        $link = (string) $edition->getBook()?->getLink(BookLinkKind::EpubApple->value)?->getUrl();
        // A lookup refused is thrown, never taken for a book to create: the book a link points to is on Apple already
        $vendorId = 1 === preg_match('/\/id(\d+)/', $link, $match) ? $this->transporter->vendorIdOf($match[1], $directory) : null;
        if (null !== $vendorId) {
            $this->remember($edition, $vendorId);
        }

        return $vendorId;
    }

    // Keeps a vendor id found, even if the upload then fails, the next run not asking for it again
    private function remember(BookEdition $edition, string $vendorId): void
    {
        $edition->setAppleVendorId($vendorId);
        $this->em->flush();
    }
}
