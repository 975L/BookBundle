<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Management;

use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Repository\BookCategoryRepository;
use c975L\ConfigBundle\Management\ExportProviderInterface;
use c975L\UiBundle\Management\BlockDataExporter;

// Serializes categories and blocks for export, books travelling separately and naming categories by slug
class BookCategoryExportProvider implements ExportProviderInterface
{
    public function __construct(
        private readonly BookCategoryRepository $categoryRepository,
        private readonly BlockDataExporter $blockDataExporter,
    ) {
    }

    public function getKind(): string
    {
        return BookCategoryImportProvider::KIND;
    }

    public function exportAll(): array
    {
        // findBy([]) includes trashed rows that findAll() hides, so the archive restores them to the trash
        return $this->serialize($this->categoryRepository->findBy([]));
    }

    // Serializes the checked rows like the full list, for the "export selection" action
    /** @param list<int> $ids */
    public function serializeIds(array $ids): array
    {
        return $this->serialize($this->categoryRepository->findBy(['id' => $ids]));
    }

    /** @param iterable<BookCategory> $categories */
    public function serialize(iterable $categories): array
    {
        $files = [];
        $items = [];
        foreach ($categories as $category) {
            $items[] = $this->exportCategoryData($category, $files);
        }

        return ['items' => $items, 'files' => $files];
    }

    private function exportCategoryData(BookCategory $category, array &$files): array
    {
        return [
            'slug' => $category->getSlug(),
            'title' => $category->getTitle(),
            'summary' => $category->getSummary(),
            'codes' => $category->getCodes(),
            'position' => $category->getPosition(),
            'creation' => $category->getCreation()?->format(\DateTimeInterface::ATOM),
            'modification' => $category->getModification()?->format(\DateTimeInterface::ATOM),
            'isDeleted' => $category->isDeleted(),
            'hidden' => $category->isHidden(),
            // The category's editorial page, carried the same way PageExportProvider carries a Page's, its own medias joining the archive
            'blocks' => $this->blockDataExporter->exportBlocks($category->getBlocks(), $files),
        ];
    }
}
