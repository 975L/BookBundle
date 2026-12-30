<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\EventSubscriber;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Service\BookShopPublisher;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityPersistedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityUpdatedEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

// Writes a saved book into the shop after saving so files are on disk, shop failures logged rather than thrown
class BookShopPublishSubscriber
{
    public function __construct(
        private readonly BookShopPublisher $publisher,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[AsEventListener(event: AfterEntityPersistedEvent::class)]
    #[AsEventListener(event: AfterEntityUpdatedEvent::class)]
    public function publish(AfterEntityPersistedEvent | AfterEntityUpdatedEvent $event): void
    {
        $book = $event->getEntityInstance();
        if (!$book instanceof Book || !$this->publisher->isAvailable()) {
            return;
        }

        try {
            $this->publisher->publish($book);
        } catch (\Throwable $exception) {
            $this->logger->error('The book "{title}" could not be written into the shop: {message}', ['title' => $book->getTitle(), 'message' => $exception->getMessage()]);
        }
    }
}
