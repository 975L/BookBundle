<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Mcp;

use c975L\BookBundle\Contract\TrashableInterface;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Service\BookPublicUrlResolver;
use c975L\BookBundle\Service\BookTrashManager;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// What only an administrator does to the catalog, as on its screens: a book or a planche published on a day, a row shown or hidden, put in the trash, restored or removed for good
class CatalogAdminTools
{
    // The families that are shown or hidden, and go through the trash
    private const array SHOWN = ['book', 'serie', 'contributor', 'strip', 'category'];

    // The route of each family's public page, which a row removed for good leaves answering 410 (see the DISPLAY_ROUTE of each screen)
    private const array ROUTES = ['book' => 'book_display', 'contributor' => 'contributor_display', 'strip' => 'strip_display', 'category' => 'book_category_display'];

    public function __construct(
        private readonly CatalogRows $rows,
        private readonly BookTrashManager $trashManager,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // A book or a planche given its publication day, an empty day taking it back to a draft
    /**
     * @param string $kind book or strip
     * @param int    $id   id of the book or planche
     * @param string $day  the day it is published, YYYY-MM-DD, "today", or empty for none
     *
     * @return array{id: ?int, published: ?string}
     */
    public function publish(string $kind, int $id, string $day): array
    {
        $this->rows->admin();
        $row = $this->rows->find($this->rows->classOf($kind, ['book', 'strip']), $id);
        \assert($row instanceof Book || $row instanceof Strip);
        $row->setPublished($this->day($day));
        $this->rows->save($row);

        return ['id' => $row->getId(), 'published' => $row->getPublished()?->format('Y-m-d')];
    }

    // A row shown on the site or hidden from it; a serie or a person the site still shows something of stays shown, as on their screens
    /**
     * @param string $kind   book, serie, contributor, strip or category
     * @param int    $id     id of the row
     * @param bool   $hidden true to hide it, false to show it
     *
     * @return array{id: ?int, hidden: bool}
     */
    public function visibility(string $kind, int $id, bool $hidden): array
    {
        $this->rows->admin();
        $row = $this->rows->find($this->rows->classOf($kind, self::SHOWN), $id);
        if ($hidden && ($row instanceof Serie || $row instanceof Contributor) && $row->holdsVisibleContent()) {
            throw new ToolCallException(sprintf('This %s still has books or planches on the site: hide them first.', $kind));
        }
        $row->setHidden($hidden);
        $this->rows->save($row);

        return ['id' => $row->getId(), 'hidden' => $row->isHidden()];
    }

    // A row put in the trash, its page answering 410 until it is restored; a character, which has no trash, deleted outright; a serie or a person still crediting something refused
    /**
     * @param string $kind book, serie, contributor, character, strip or category
     * @param int    $id   id of the row
     *
     * @return array{id: int, trashed: bool}
     */
    public function trash(string $kind, int $id): array
    {
        $this->rows->admin();
        $row = $this->rows->find($this->rows->classOf($kind, [...self::SHOWN, 'character']), $id);
        if ($row instanceof Character) {
            $this->entityManager->remove($row);
            $this->entityManager->flush();

            return ['id' => $id, 'trashed' => false];
        }
        if (($row instanceof Serie || $row instanceof Contributor) && $row->holdsContent()) {
            throw new ToolCallException(sprintf('This %s still has books or planches: move them first.', $kind));
        }
        \assert($row instanceof TrashableInterface);
        $this->trashManager->moveToTrash($row);

        return ['id' => $id, 'trashed' => true];
    }

    // A row of the trash brought back to the site exactly as it left it
    /**
     * @param string $kind book, serie, contributor, strip or category
     * @param int    $id   id of the row in the trash
     *
     * @return array{id: int}
     */
    public function restore(string $kind, int $id): array
    {
        $this->rows->admin();
        $row = $this->rows->find($this->rows->classOf($kind, self::SHOWN), $id, true);
        \assert($row instanceof TrashableInterface);
        $this->trashManager->restore($row);

        return ['id' => $id];
    }

    // A row of the trash removed for good, its page answering 410 for good
    /**
     * @param string $kind book, serie, contributor, strip or category
     * @param int    $id   id of the row in the trash
     *
     * @return array{id: int}
     */
    public function purge(string $kind, int $id): array
    {
        $this->rows->admin();
        $row = $this->rows->find($this->rows->classOf($kind, self::SHOWN), $id, true);
        \assert($row instanceof TrashableInterface);
        $this->trashManager->deletePermanently($row, $row instanceof Serie ? BookPublicUrlResolver::serieRoute($row) : self::ROUTES[$kind]);

        return ['id' => $id];
    }

    // The rows of a family waiting in the trash
    /**
     * @param string $kind book, serie, contributor, strip or category
     *
     * @return list<array{id: ?int, slug: ?string}>
     */
    public function trashed(string $kind): array
    {
        $this->rows->admin();
        $rows = $this->entityManager->getRepository($this->rows->classOf($kind, self::SHOWN))->findBy(['isDeleted' => true], ['modification' => 'DESC'], CatalogRows::LIMIT);

        return array_map(static fn (TrashableInterface $row): array => ['id' => $row->getId(), 'slug' => $row->getSlug()], $rows);
    }

    // A day typed by the agent, "today" for the clock's, empty for none
    private function day(string $day): ?\DateTimeImmutable
    {
        return 'today' === trim($day) ? $this->rows->today() : CatalogRows::day($day);
    }
}
