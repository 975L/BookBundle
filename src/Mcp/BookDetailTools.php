<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Mcp;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookContributor;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookLink;
use c975L\BookBundle\Entity\BookVideo;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Enum\BookChannel;
use c975L\BookBundle\Service\BookCustomizationRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The rest of a book's sheet, as its screen writes it: age, people, credits, links, editions, videos, crowdfunding and the version it replaces; an edition's price and deleting an edition or a video left to an administrator
class BookDetailTools
{
    public function __construct(
        private readonly CatalogRows $rows,
        private readonly BookCustomizationRegistry $customization,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // Everything of a book's sheet the book tool does not give, with the vocabularies its fields take
    /**
     * @param int $book id of the book
     *
     * @return array<string, mixed>
     */
    public function get(int $book): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Book::class, $book);

        return [
            'age' => $found->getAge(),
            'author' => $found->getAuthor()?->getId(),
            'illustrator' => $found->getIllustrator()?->getId(),
            'crowdfunding' => $found->getCrowdfunding(),
            'crowdfundingEnd' => $found->getCrowdfundingEndDate()?->format('Y-m-d'),
            'previousVersion' => $found->getPreviousVersion()?->getId(),
            'categories' => array_values(array_map(static fn ($category): ?int => $category->getId(), $found->getCategories()->toArray())),
            'credits' => array_values(array_map(static fn (BookContributor $credit): array => ['contributor' => $credit->getContributor()?->getId(), 'role' => $credit->getRole()], $found->getContributors()->toArray())),
            'links' => array_values(array_map(static fn (BookLink $link): array => ['kind' => $link->getKind(), 'url' => $link->getUrl()], $found->getLinks()->toArray())),
            'editions' => array_values(array_map(self::edition(...), $found->getEditions()->toArray())),
            'videos' => array_values(array_map(static fn (BookVideo $video): array => ['id' => $video->getId(), 'url' => $video->getYoutubeUrl(), 'file' => $video->getName(), 'title' => $video->getTitle(), 'online' => $video->getUploadDate()?->format('Y-m-d')], $found->getVideos()->toArray())),
            'roles' => array_keys($this->customization->getContributorRoles()),
            'linkKinds' => array_keys($this->customization->getLinkKinds()),
            'editionKinds' => array_keys($this->customization->getEditionKinds()),
            'channels' => array_map(static fn (BookChannel $channel): string => $channel->value, BookChannel::cases()),
        ];
    }

    // A book's age, people, crowdfunding or the version it replaces changed, only those given, 0 or an empty text clearing it
    /**
     * @param int     $book            id of the book
     * @param ?string $age             the readers it is for, as "8+"
     * @param ?int    $author          id of its author, a contributor, 0 for none
     * @param ?int    $illustrator     id of its illustrator, a contributor, 0 for none
     * @param ?string $crowdfunding    the url of its crowdfunding campaign
     * @param ?string $crowdfundingEnd the last day of the campaign, YYYY-MM-DD
     * @param ?int    $previousVersion id of the book this one is a new version of, 0 for none
     *
     * @return array{id: ?int}
     */
    public function edit(int $book, ?string $age = null, ?int $author = null, ?int $illustrator = null, ?string $crowdfunding = null, ?string $crowdfundingEnd = null, ?int $previousVersion = null): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Book::class, $book);
        if (null !== $age) {
            $found->setAge(CatalogRows::text($age, 20));
        }
        if (null !== $author) {
            $found->setAuthor($this->contributor($author));
        }
        if (null !== $illustrator) {
            $found->setIllustrator($this->contributor($illustrator));
        }
        $this->campaign($found, $crowdfunding, $crowdfundingEnd);

        // Naming the book a new version of another sets that one aside from the catalog: an administrator's
        if (null !== $previousVersion) {
            $this->rows->admin();
        }
        $this->previous($found, $previousVersion);
        $this->rows->save($found);

        return ['id' => $found->getId()];
    }

    // Every credit of a book replaced by those given, in their order
    /**
     * @param int                        $book    id of the book
     * @param list<array<string, mixed>> $credits the people and the part each took, an empty list for none
     *
     * @return array{id: ?int}
     */
    public function credits(int $book, array $credits): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Book::class, $book);
        $wanted = $this->wantedCredits($credits);

        // The credits kept are updated in place and only the others removed: the person and role pair is unique, and Doctrine inserts before it deletes
        foreach ($found->getContributors()->toArray() as $credit) {
            $key = $credit->getContributor()?->getId() . '|' . $credit->getRole();
            if (isset($wanted[$key])) {
                $credit->setPosition($wanted[$key]['position']);
                unset($wanted[$key]);
                continue;
            }
            $found->removeContributor($credit);
        }
        foreach ($wanted as $credit) {
            $found->addContributor(new BookContributor()->setContributor($credit['contributor'])->setRole($credit['role'])->setPosition($credit['position']));
        }
        $this->rows->save($found);

        return ['id' => $found->getId()];
    }

    // The credits asked, by person and role, each checked against the roles the site offers
    /**
     * @param list<array<string, mixed>> $credits
     *
     * @return array<string, array{contributor: Contributor, role: string, position: int}>
     */
    private function wantedCredits(array $credits): array
    {
        $roles = array_keys($this->customization->getContributorRoles());
        $wanted = [];
        foreach ($credits as $position => $credit) {
            $role = self::field($credit, 'role');
            if (!\in_array($role, $roles, true)) {
                throw new ToolCallException(sprintf('The role is one of %s.', implode(', ', $roles)));
            }
            $contributor = $this->rows->find(Contributor::class, (int) self::field($credit, 'contributor'));
            $wanted[$contributor->getId() . '|' . $role] = ['contributor' => $contributor, 'role' => $role, 'position' => $position];
        }

        return $wanted;
    }

    // Every link of a book replaced by those given, in their order
    /**
     * @param int                        $book  id of the book
     * @param list<array<string, mixed>> $links the platform and the url of each link, an empty list for none
     *
     * @return array{id: ?int}
     */
    public function links(int $book, array $links): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Book::class, $book);
        $kinds = array_keys($this->customization->getLinkKinds());
        foreach ($found->getLinks()->toArray() as $link) {
            $found->removeLink($link);
        }
        foreach ($links as $position => $link) {
            $kind = self::field($link, 'kind');
            if (!\in_array($kind, $kinds, true)) {
                throw new ToolCallException(sprintf('The kind is one of %s.', implode(', ', $kinds)));
            }
            $found->addLink(new BookLink()->setKind($kind)->setUrl(trim(self::field($link, 'url')))->setPosition($position));
        }
        $this->rows->save($found);

        return ['id' => $found->getId()];
    }

    // An edition of a book added, or the one named changed in what is given only; its price is an administrator's, its files uploaded on the back office
    /**
     * @param int           $book          id of the book
     * @param ?int          $edition       id of the edition changed, none to add one
     * @param ?string       $kind          its kind, one of the editionKinds of book_details
     * @param ?string       $isbn          its ISBN, 13 digits
     * @param ?int          $pages         its number of pages
     * @param ?string       $format        its format, as "14 x 21 cm"
     * @param ?int          $price         its price in cents, an administrator's
     * @param ?list<string> $channels      where it is distributed, among the channels of book_details
     * @param ?bool         $outOfPrint    whether it is out of print
     * @param ?string       $appleVendorId the identifier Apple Books files it under, for a book created on Apple's own site
     *
     * @return array{id: ?int}
     */
    public function saveEdition(int $book, ?int $edition = null, ?string $kind = null, ?string $isbn = null, ?int $pages = null, ?string $format = null, ?int $price = null, ?array $channels = null, ?bool $outOfPrint = null, ?string $appleVendorId = null): array
    {
        $this->editionRights([$price, $channels, $outOfPrint, $appleVendorId]);
        $found = $this->rows->find(Book::class, $book);
        $row = null === $edition ? $this->newEdition($found, $kind) : $this->editionOf($found, $edition);
        $this->fillEdition($row, $kind, $isbn, $format, $channels);
        $row->setPages($pages ?? $row->getPages())
            ->setPrice($price ?? $row->getPrice())
            ->setOutOfPrint($outOfPrint ?? $row->isOutOfPrint())
            ->setAppleVendorId($appleVendorId ?? $row->getAppleVendorId());
        $this->rows->save($found);

        return ['id' => $row->getId()];
    }

    // An editor's to change, the price, the channels, being out of print and Apple's identifier deciding what the shop and the stores sell: an administrator's
    /** @param list<mixed> $selling */
    private function editionRights(array $selling): void
    {
        $this->rows->editor();
        if ([] !== array_filter($selling, static fn (mixed $value): bool => null !== $value)) {
            $this->rows->admin();
        }
    }

    // A video of a book added, or the one named changed in what is given only
    /**
     * @param int     $book   id of the book
     * @param ?int    $video  id of the video changed, none to add one
     * @param ?string $url    the address of its player, as pasted from the platform
     * @param ?string $title  its title, also its alternative text
     * @param ?string $online the day it went online, YYYY-MM-DD, empty for none
     *
     * @return array{id: ?int}
     */
    public function saveVideo(int $book, ?int $video = null, ?string $url = null, ?string $title = null, ?string $online = null): array
    {
        $this->rows->editor();
        $found = $this->rows->find(Book::class, $book);
        $row = null === $video ? null : $this->videoOf($found, $video);
        if (null === $row) {
            $row = new BookVideo();
            $found->addVideo($row);
            $this->entityManager->persist($row);
        }
        if (null !== $url) {
            $row->setYoutubeUrl(CatalogRows::text($url, 255));
        }
        if (null !== $title) {
            $row->setTitle(CatalogRows::text($title, 100));
        }
        if (null !== $online) {
            $row->setUploadDate(CatalogRows::day($online));
        }
        $this->rows->save($found);

        return ['id' => $row->getId()];
    }

    // An edition or a video of a book deleted, an edition's files with it
    /**
     * @param int    $book id of the book
     * @param string $kind edition or video
     * @param int    $id   id of the edition or video
     *
     * @return array{id: int}
     */
    public function delete(int $book, string $kind, int $id): array
    {
        $this->rows->admin();
        $found = $this->rows->find(Book::class, $book);
        match ($kind) {
            'edition' => $found->removeEdition($this->editionOf($found, $id)),
            'video' => $found->removeVideo($this->videoOf($found, $id)),
            default => throw new ToolCallException('The kind is edition or video.'),
        };
        $this->rows->save($found);

        return ['id' => $id];
    }

    // The texts and lists of an edition given, the rest left as it was
    /** @param ?list<string> $channels */
    private function fillEdition(BookEdition $edition, ?string $kind, ?string $isbn, ?string $format, ?array $channels): void
    {
        if (null !== $kind) {
            $edition->setKind($this->editionKind($kind));
        }
        if (null !== $isbn) {
            $edition->setIsbn(CatalogRows::text($isbn, 13));
        }
        if (null !== $format) {
            $edition->setFormat(CatalogRows::text($format, 50));
        }
        if (null !== $channels) {
            $edition->setChannels($this->channels($channels));
        }
    }

    // The crowdfunding url and its last day, only those given
    private function campaign(Book $book, ?string $url, ?string $end): void
    {
        if (null !== $url) {
            $book->setCrowdfunding(CatalogRows::text($url, 100));
        }
        if (null !== $end) {
            $book->setCrowdfundingEndDate(CatalogRows::day($end));
        }
    }

    // The book this one is a new version of, never itself
    private function previous(Book $book, ?int $previous): void
    {
        if (null === $previous) {
            return;
        }
        if ($previous === $book->getId()) {
            throw new ToolCallException('A book is not a new version of itself.');
        }
        $book->setPreviousVersion(0 === $previous ? null : $this->rows->find(Book::class, $previous));
    }

    // A contributor by its id, 0 for none
    private function contributor(int $id): ?Contributor
    {
        return 0 === $id ? null : $this->rows->find(Contributor::class, $id);
    }

    // A new edition of the book, which needs its kind
    private function newEdition(Book $book, ?string $kind): BookEdition
    {
        if (null === $kind) {
            throw new ToolCallException('A new edition takes its kind.');
        }
        $edition = new BookEdition()->setPosition(\count($book->getEditions()));
        $book->addEdition($edition);
        $this->entityManager->persist($edition);

        return $edition;
    }

    // An edition of this very book
    private function editionOf(Book $book, int $id): BookEdition
    {
        foreach ($book->getEditions() as $edition) {
            if ($edition->getId() === $id) {
                return $edition;
            }
        }

        throw new ToolCallException(sprintf('The book has no edition %d.', $id));
    }

    // A video of this very book
    private function videoOf(Book $book, int $id): BookVideo
    {
        foreach ($book->getVideos() as $video) {
            if ($video->getId() === $id) {
                return $video;
            }
        }

        throw new ToolCallException(sprintf('The book has no video %d.', $id));
    }

    // A kind of edition the site declares
    private function editionKind(string $kind): string
    {
        $kinds = array_keys($this->customization->getEditionKinds());

        return \in_array($kind, $kinds, true) ? $kind : throw new ToolCallException(sprintf('The kind is one of %s.', implode(', ', $kinds)));
    }

    // Channels among those the bundle knows
    /**
     * @param list<string> $channels
     *
     * @return list<string>
     */
    private function channels(array $channels): array
    {
        $known = array_map(static fn (BookChannel $channel): string => $channel->value, BookChannel::cases());
        if ([] !== array_diff($channels, $known)) {
            throw new ToolCallException(sprintf('The channels are among %s.', implode(', ', $known)));
        }

        return $channels;
    }

    // A value an agent typed in a list entry, empty when missing or not a plain value
    /** @param array<string, mixed> $entry */
    private static function field(array $entry, string $key): string
    {
        $value = $entry[$key] ?? null;

        return \is_scalar($value) ? (string) $value : '';
    }

    // An edition as the sheet gives it
    /** @return array{id: ?int, kind: ?string, isbn: ?string, pages: ?int, format: ?string, price: ?int, currency: string, channels: list<string>, outOfPrint: bool, appleVendorId: ?string, appleDeliveredAt: ?string} */
    private static function edition(BookEdition $edition): array
    {
        return ['id' => $edition->getId(), 'kind' => $edition->getKind(), 'isbn' => $edition->getIsbn(), 'pages' => $edition->getPages(), 'format' => $edition->getFormat(), 'price' => $edition->getPrice(), 'currency' => $edition->getCurrency(), 'channels' => $edition->getChannels(), 'outOfPrint' => $edition->isOutOfPrint(), 'appleVendorId' => $edition->getAppleVendorId(), 'appleDeliveredAt' => $edition->getAppleDeliveredAt()?->format(\DateTimeInterface::ATOM)];
    }
}
