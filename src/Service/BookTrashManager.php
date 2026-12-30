<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Contract\TrashableInterface;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Repository\RedirectRepository;
use c975L\UiBundle\Repository\RatingRepository;
use c975L\UiBundle\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;

// Trashing keeps the url answering, removal leaves a permanent 410 and renaming a 301, via ConfigBundle Redirect rows
class BookTrashManager
{
    public function __construct(
        private readonly BookPublicUrlResolver $publicUrlResolver,
        private readonly EntityManagerInterface $entityManager,
        private readonly RedirectRepository $redirectRepository,
        private readonly RatingRepository $ratingRepository,
        private readonly ReviewRepository $reviewRepository,
    ) {
    }

    // Trashes the row keeping files and blocks, its page answering 410 while restorable
    public function moveToTrash(TrashableInterface $entity): void
    {
        $entity
            ->setIsDeleted(true)
            ->setModification(new \DateTimeImmutable());

        $this->entityManager->flush();
    }

    // Brings the row back to the site exactly as it left it
    public function restore(TrashableInterface $entity): void
    {
        $entity
            ->setIsDeleted(false)
            ->setModification(new \DateTimeImmutable());

        $this->entityManager->flush();
    }

    // Removes for good leaving a "gone" redirect, unless the prefix is empty or an admin redirect already covers the path
    public function deletePermanently(TrashableInterface $entity, string $route): void
    {
        $path = $this->publicPath($entity, $route);

        if (null !== $path) {
            // Redirects pointing at this row would otherwise dangle - turned into "gone" rows rather than deleted, their own urls leading to content that is now just as removed
            foreach ($this->redirectRepository->findByToUrl($path) as $redirect) {
                $redirect->setGone(true)->setToUrl(null);
            }

            if (null === $this->redirectRepository->findOneByFromPath($path)) {
                $this->entityManager->persist(new Redirect()->setFromPath($path)->setGone(true));
            }
        }

        // Removes translations referencing the book first, since their foreign key has no cascade and removal would fail
        if ($entity instanceof Book) {
            foreach ($entity->getTranslations() as $translation) {
                $translation->setTranslationBook(null);
            }

            // Detaches the replaced version in memory, since "SET NULL" leaves the loaded object stale
            $entity->getPreviousVersion()?->setNewerVersion(null);
        }

        // Removes ratings and reviews only on permanent deletion, as trashed rows must keep them
        $ownerType = match (true) {
            $entity instanceof Book => 'book',
            $entity instanceof Strip => 'strip',
            $entity instanceof Serie => 'serie',
            $entity instanceof Contributor => 'contributor',
            default => null,
        };

        if (null !== $ownerType && null !== $entity->getId()) {
            $this->ratingRepository->deleteForOwner($ownerType, $entity->getId());
            $this->reviewRepository->deleteForOwner($ownerType, $entity->getId());
        }

        $this->entityManager->remove($entity);
        $this->entityManager->flush();
    }

    // Redirects a renamed row's old url with a 301, persisted and flushed by the caller's updateEntity()
    public function redirectSlugChange(string $route, string $oldSlug, string $newSlug): void
    {
        $fromPath = $this->publicUrlResolver->resolvePath($route, ['slug' => $oldSlug]);
        $toUrl = $this->publicUrlResolver->resolvePath($route, ['slug' => $newSlug]);

        if (null === $fromPath || null === $toUrl) {
            return;
        }

        // A redirect starting from the new slug would turn the pair into a loop - renaming "tome-1" to "tome-2" and back leaves the two rows pointing at each other
        $reverseRedirect = $this->redirectRepository->findOneByFromPath($toUrl);
        if (null !== $reverseRedirect) {
            $this->entityManager->remove($reverseRedirect);
        }

        // Turns any redirect on the old path, gone ones included, into the 301 since the content still exists
        $redirect = $this->redirectRepository->findOneByFromPath($fromPath)
            ?? new Redirect()->setFromPath($fromPath);

        $redirect
            ->setToUrl($toUrl)
            ->setGone(false)
            ->setPermanent(true);

        $this->entityManager->persist($redirect);
    }

    // The path the row answers on this site, null where the family is served elsewhere or the row never got a slug (see BookPublicUrlResolver)
    private function publicPath(TrashableInterface $entity, string $route): ?string
    {
        $slug = $entity->getSlug();

        return null === $slug || '' === $slug ? null : $this->publicUrlResolver->resolvePath($route, ['slug' => $slug]);
    }
}
