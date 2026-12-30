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
use c975L\BookBundle\Repository\ContributorRepository;
use c975L\ConfigBundle\Management\ExportProviderInterface;
use c975L\UiBundle\Management\BlockDataExporter;

// Serializes people with portrait, background and blocks for export, their works travelling separately
class ContributorExportProvider implements ExportProviderInterface
{
    public function __construct(
        private readonly ContributorRepository $contributorRepository,
        private readonly BlockDataExporter $blockDataExporter,
        private readonly MediaArchiver $mediaArchiver,
    ) {
    }

    public function getKind(): string
    {
        return ContributorImportProvider::KIND;
    }

    public function exportAll(): array
    {
        // findBy([]) includes trashed people that findAll() hides, so the archive restores them to the trash
        return $this->serialize($this->contributorRepository->findBy([]));
    }

    // Serializes the checked rows like the full list, for the "export selection" action
    /** @param list<int> $ids */
    public function serializeIds(array $ids): array
    {
        return $this->serialize($this->contributorRepository->findBy(['id' => $ids]));
    }

    /** @param iterable<Contributor> $contributors */
    public function serialize(iterable $contributors): array
    {
        $files = [];
        $items = [];
        foreach ($contributors as $contributor) {
            $items[] = $this->exportContributorData($contributor, $files);
        }

        return ['items' => $items, 'files' => $files];
    }

    private function exportContributorData(Contributor $contributor, array &$files): array
    {
        $medias = [];
        foreach ($contributor->getMedias() as $media) {
            $mediaData = $this->mediaArchiver->export($media, $files);
            if (null !== $mediaData) {
                $medias[] = $mediaData;
            }
        }

        return [
            'slug' => $contributor->getSlug(),
            'name' => $contributor->getName(),
            'summary' => $contributor->getSummary(),
            'website' => $contributor->getWebsite(),
            'position' => $contributor->getPosition(),
            'creation' => $contributor->getCreation()?->format(\DateTimeInterface::ATOM),
            'modification' => $contributor->getModification()?->format(\DateTimeInterface::ATOM),
            'isDeleted' => $contributor->isDeleted(),
            'hidden' => $contributor->isHidden(),
            // Their editorial page, carried the same way SerieExportProvider carries a serie's, its own medias joining the archive
            'blocks' => $this->blockDataExporter->exportBlocks($contributor->getBlocks(), $files),
            'medias' => $medias,
            // Where their books are bought, each address as it is stored (see BookExportProvider, which carries a book's the same way)
            'links' => array_map(
                static fn (ContributorLink $link): array => [
                    'kind' => $link->getKind(),
                    'url' => $link->getUrl(),
                    'position' => $link->getPosition(),
                ],
                $contributor->getLinks()->toArray()
            ),
        ];
    }
}
