<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Management;

use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\ContributorLink;
use c975L\BookBundle\Entity\ContributorMedia;
use c975L\BookBundle\Repository\ContributorRepository;
use c975L\ConfigBundle\Management\ImportProviderInterface;
use c975L\UiBundle\Management\BlockDataImporter;
use Doctrine\ORM\EntityManagerInterface;

// Imports "book_contributor" exports by slug, filling shells created by ContributorResolver rather than duplicating
class ContributorImportProvider implements ImportProviderInterface
{
    public const KIND = 'book_contributor';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ContributorRepository $contributorRepository,
        private readonly BlockDataImporter $blockDataImporter,
        private readonly MediaArchiver $mediaArchiver,
    ) {
    }

    public function supportsImport(string $kind): bool
    {
        return self::KIND === $kind;
    }

    public function import(array $items, ?string $filesDir = null): array
    {
        $created = 0;
        $updated = 0;
        $written = [];

        foreach ($items as $item) {
            // By slug first, then by the name a shell created by ContributorResolver carries: a book imported before its author gave them a row already, and a second one would split their page in two
            $contributor = $this->contributorRepository->findOneBy(['slug' => $item['slug']]) ?? $this->findShell($item['name']);
            $isNew = null === $contributor;
            $contributor ??= new Contributor();

            $this->fillContributor($contributor, $item);

            $this->replaceBlocks($contributor, $item['blocks'] ?? [], $filesDir);

            $written = [...$written, ...$this->mediaArchiver->sync(
                $contributor->getMedias(),
                $item['medias'] ?? [],
                static fn (): ContributorMedia => new ContributorMedia(),
                $contributor->addMedia(...),
                $contributor->removeMedia(...),
            )];

            $this->syncLinks($contributor, $item['links'] ?? []);

            $this->em->persist($contributor);
            $isNew ? $created++ : $updated++;
        }

        $this->em->flush();

        $this->mediaArchiver->restoreFiles($written, $filesDir);

        return ['created' => $created, 'updated' => $updated];
    }

    // Only a bare shell is filled, a written-up namesake gets a separate row instead of being overwritten
    private function findShell(string $name): ?Contributor
    {
        $found = $this->contributorRepository->findOneByName($name);

        return null !== $found && null === $found->getSummary() && $found->getBlocks()->isEmpty() && $found->getMedias()->isEmpty() ? $found : null;
    }

    // Who they are, then where they stand: a round-trip must not put back on the site someone an admin had taken off it
    private function fillContributor(Contributor $contributor, array $item): void
    {
        $contributor
            ->setSlug($item['slug'])
            ->setName($item['name'])
            ->setSummary($item['summary'] ?? null)
            ->setWebsite($item['website'] ?? null)
            ->setPosition($item['position'] ?? 0)
            // Both columns are required, so an archive predating them dates the person from the import rather than leaving it unwritten
            ->setCreation(isset($item['creation']) ? new \DateTimeImmutable($item['creation']) : new \DateTimeImmutable())
            ->setModification(isset($item['modification']) ? new \DateTimeImmutable($item['modification']) : new \DateTimeImmutable())
            // Optional like the rest, an archive predating the trash importing as someone who is not in it - which is what such an archive describes
            ->setIsDeleted($item['isDeleted'] ?? false)
            // Absent from an archive written before the flag existed, and read there as "shown"
            ->setHidden($item['hidden'] ?? false);
    }

    // Links overwritten by platform, those absent from the archive being detached and removed by orphanRemoval
    private function syncLinks(Contributor $contributor, array $linksData): void
    {
        $existing = [];
        foreach ($contributor->getLinks() as $link) {
            $existing[(string) $link->getKind()] = $link;
        }

        $kept = [];
        foreach ($linksData as $linkData) {
            $kept[$this->writeLink($contributor, $linkData, $existing)] = true;
        }

        foreach ($existing as $key => $link) {
            if (!isset($kept[$key])) {
                $contributor->removeLink($link);
            }
        }
    }

    // One platform of the archive written onto the person, answering the kind it is filed under so the ones no longer held can be detached
    /** @param array<string, ContributorLink> $existing */
    private function writeLink(Contributor $contributor, array $linkData, array $existing): string
    {
        $key = (string) ($linkData['kind'] ?? '');
        $link = $existing[$key] ?? new ContributorLink();
        $link
            ->setKind($linkData['kind'] ?? null)
            ->setUrl($linkData['url'] ?? null)
            ->setPosition($linkData['position'] ?? 0);

        $this->em->persist($link);
        $contributor->addLink($link);

        return $key;
    }

    // Blocks have no natural key, so the collection is replaced, BlockRemovalListener removing orphans on flush
    private function replaceBlocks(Contributor $contributor, array $blocksData, ?string $filesDir): void
    {
        foreach ($contributor->getBlocks()->toArray() as $existingBlock) {
            $contributor->removeBlock($existingBlock);
        }

        foreach ($this->blockDataImporter->buildBlocks($blocksData, $filesDir) as $block) {
            $contributor->addBlock($block);
        }
    }
}
