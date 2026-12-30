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
use Doctrine\ORM\EntityManagerInterface;

// Resolves named categories by slug, creating missing ones so import order does not matter
class BookCategoryResolver
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BookCategoryRepository $categoryRepository,
    ) {
    }

    // $resolved prevents duplicates of unflushed categories within one import, invalid slugs from the archive being skipped
    /**
     * @param array<mixed>                $slugs
     * @param array<string, BookCategory> $resolved
     *
     * @return list<BookCategory>
     */
    public function resolveAll(array $slugs, array &$resolved): array
    {
        $categories = [];

        foreach ($slugs as $slug) {
            if (!\is_string($slug) || '' === $slug) {
                continue;
            }

            $categories[] = $resolved[$slug] ??= $this->findOrCreate($slug);
        }

        return $categories;
    }

    private function findOrCreate(string $slug): BookCategory
    {
        $category = $this->categoryRepository->findOneBy(['slug' => $slug]);

        if (null === $category) {
            // The title falls back on the slug for an archive that doesn't carry one, the column being required - whatever the category's own kind imports later writes over it
            $category = new BookCategory()->setSlug($slug)->setTitle($slug)->setCreation(new \DateTimeImmutable())->setModification(new \DateTimeImmutable());
            $this->em->persist($category);
        }

        return $category;
    }
}
