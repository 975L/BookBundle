<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Entity;

use c975L\BookBundle\Contract\TrashableInterface;
use c975L\BookBundle\Entity\Trait\HideableTrait;
use c975L\BookBundle\Entity\Trait\TrashableTrait;
use c975L\BookBundle\Enum\BookEditionKind;
use c975L\BookBundle\Enum\BookLinkGroup;
use c975L\BookBundle\Enum\BookLinkKind;
use c975L\BookBundle\Repository\BookRepository;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Trait\CreationTrait;
use c975L\UiBundle\Entity\Trait\HasBlocksTrait;
use c975L\UiBundle\Entity\Trait\ModificationTrait;
use c975L\UiBundle\Entity\Trait\UserTrait;
use Doctrine\Common\Collections\AbstractLazyCollection;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BookRepository::class)]
#[ORM\Table(name: 'book_book')]
// The public page of each is found by its slug
#[ORM\Index(columns: ['slug'], name: 'idx_book_slug')]
#[UniqueEntity('slug')]
class Book implements HasBlocksInterface, TrashableInterface, \Stringable, TranslatedRowInterface
{
    use HasBlocksTrait;
    use HideableTrait;
    use TrashableTrait;
    use CreationTrait;
    use ModificationTrait;
    use UserTrait;

    // Languages a book is written in, those the back office offers
    public const array LANGUAGES = ['fr', 'en', 'es', 'it', 'no', 'pt', 'sv', 'nl', 'de', 'fi', 'da', 'pl', 'el', 'ro', 'cs', 'sk', 'hu', 'bg', 'hr', 'sl', 'et', 'lv', 'lt', 'is'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\Length(max: 100)]
    private ?string $title = null;

    // Nullable where the column was not: a book is often recorded before the person signing it has a page of their own, and the back office would refuse the save
    #[ORM\ManyToOne(targetEntity: Contributor::class, inversedBy: 'authoredBooks')]
    private ?Contributor $author = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $published = null;

    #[ORM\Column(length: 100)]
    #[Assert\Length(max: 100)]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $summary = null;

    #[ORM\ManyToOne(targetEntity: Contributor::class, inversedBy: 'illustratedBooks')]
    private ?Contributor $illustrator = null;

    #[ORM\ManyToOne(targetEntity: Serie::class, inversedBy: 'books')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Serie $serie = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Length(max: 20)]
    private ?string $age = null;

    // The id breaks ties since typed positions and shared dates are not unique and the database order would be arbitrary

    // Book categories, as many as fit or none, the owning side being here where they are picked
    #[ORM\ManyToMany(targetEntity: BookCategory::class, inversedBy: 'books')]
    #[ORM\JoinTable(name: 'book_category_link')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $categories;

    // The volume number, which is the book's rank in its serie - named as Strip::$number is, the two being the same thing
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    #[Assert\Range(min: 0, max: 32767)]
    private ?int $number = null;

    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'book_book_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $blocks;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: BookMedia::class, mappedBy: 'book', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $medias;

    // What a listing read to print the cover without loading the medias (see BookCoversTrait), unmapped on purpose
    /** @var list<BookMedia>|null */
    private ?array $coverCandidates = null;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: BookLink::class, mappedBy: 'book', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $links;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: BookEdition::class, mappedBy: 'book', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $editions;

    // Other contributors with their roles, author and illustrator staying columns as they are inherited from the serie
    #[Assert\Valid]
    // errorPath so the message lands on the person field of the offending row rather than at the head of the form, where EasyAdmin prints what bubbles up from a compound field
    #[Assert\Unique(message: 'label.contributor_role_duplicate', normalizer: [self::class, 'creditKey'], errorPath: 'contributor')]
    #[ORM\OneToMany(targetEntity: BookContributor::class, mappedBy: 'book', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $contributors;

    // Site-specific book fields in one JSON payload to avoid migrations, anything filtered or joined on staying a real column
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $data = null;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: BookVideo::class, mappedBy: 'book', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $videos;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: BookPresse::class, mappedBy: 'book', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $presses;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: BookMarketing::class, mappedBy: 'book', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $marketings;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: BookPrintable::class, mappedBy: 'book', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $printables;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: BookColoring::class, mappedBy: 'book', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $colorings;

    #[ORM\Column(length: 5, nullable: true)]
    #[Assert\Length(max: 5)]
    private ?string $language = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(name: 'translation_id', referencedColumnName: 'id', nullable: true)]
    private ?self $translationBook = null;

    #[ORM\OneToMany(mappedBy: 'translationBook', targetEntity: self::class)]
    private Collection $translations;

    // The newer version replacing this book, one-to-one, chained for later versions, the old one still sold but no longer listed
    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'previousVersions')]
    #[ORM\JoinColumn(name: 'version_id', referencedColumnName: 'id', unique: true, nullable: true, onDelete: 'SET NULL')]
    private ?self $newerVersion = null;

    // The replaced book, held as a collection of at most one because an inverse one-to-one cannot be lazy
    /** @var Collection<int, self> */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'newerVersion')]
    private Collection $previousVersions;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    #[Assert\Url(protocols: ['http', 'https'])]
    private ?string $crowdfunding = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $crowdfundingEndDate = null;

    public function __construct()
    {
        $this->blocks = new ArrayCollection();
        $this->previousVersions = new ArrayCollection();
        $this->categories = new ArrayCollection();
        $this->medias = new ArrayCollection();
        $this->links = new ArrayCollection();
        $this->editions = new ArrayCollection();
        $this->contributors = new ArrayCollection();
        $this->videos = new ArrayCollection();
        $this->presses = new ArrayCollection();
        $this->marketings = new ArrayCollection();
        $this->printables = new ArrayCollection();
        $this->colorings = new ArrayCollection();
        $this->translations = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->title;
    }

    // Translation laid over the texts below, unmapped so rendering another language never writes over the original
    /** @var array<string, string|null>|null */
    private ?array $translated = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->translated['title'] ?? $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getAuthor(): ?Contributor
    {
        return $this->author;
    }

    public function setAuthor(?Contributor $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getPublished(): ?\DateTimeImmutable
    {
        return $this->published;
    }

    public function setPublished(?\DateTimeInterface $published): static
    {
        $this->published = null === $published ? null : \DateTimeImmutable::createFromInterface($published);

        return $this;
    }

    // Upcoming book, listed as "à paraître" and offered release alerts, compared by day so a book dated today is out
    public function isToBePublished(): bool
    {
        return null === $this->published || $this->published->format('Ymd') > new \DateTimeImmutable()->format('Ymd');
    }

    // Whether the catalog still shows the book regardless of release date, mirroring publishedQueryBuilder() for release alerts
    public function isShownInCatalog(): bool
    {
        return !$this->isDeleted()
            && !$this->isHidden()
            && null === $this->newerVersion
            && (null === $this->serie || !$this->serie->isHidden());
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getSummary(): ?string
    {
        return $this->translated['summary'] ?? $this->summary;
    }

    public function setSummary(?string $summary): static
    {
        $this->summary = $summary;

        return $this;
    }

    public function getIllustrator(): ?Contributor
    {
        return $this->illustrator;
    }

    public function setIllustrator(?Contributor $illustrator): static
    {
        $this->illustrator = $illustrator;

        return $this;
    }

    /**
     * @return Collection<int, BookCategory>
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    // The ones a visitor can open, which is what a book page links to: a category set aside or in the trash is off the site, and a link to it would answer 404
    /**
     * @return Collection<int, BookCategory>
     */
    public function getShownCategories(): Collection
    {
        return $this->categories->filter(static fn (BookCategory $category): bool => !$category->isHidden() && !$category->isDeleted());
    }

    public function addCategory(BookCategory $category): static
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
        }

        return $this;
    }

    public function removeCategory(BookCategory $category): static
    {
        $this->categories->removeElement($category);

        return $this;
    }

    public function getSerie(): ?Serie
    {
        return $this->serie;
    }

    public function setSerie(?Serie $serie): static
    {
        $this->serie = $serie;

        return $this;
    }

    public function getAge(): ?string
    {
        return $this->age;
    }

    public function setAge(?string $age): static
    {
        $this->age = $age;

        return $this;
    }

    public function getNumber(): ?int
    {
        return $this->number;
    }

    public function setNumber(?int $number): static
    {
        $this->number = $number;

        return $this;
    }

    /** @return Collection<int, BookLink> */
    /** @return Collection<int, BookLink> */
    public function getLinks(): Collection
    {
        return $this->links;
    }

    // One platform link by name, its card group being resolved only by BookCustomizationRegistry
    public function getLink(string $kind): ?BookLink
    {
        foreach ($this->links as $link) {
            if ($link->getKind() === $kind) {
                return $link;
            }
        }

        return null;
    }

    public function addLink(BookLink $link): static
    {
        if (!$this->links->contains($link)) {
            $this->links->add($link);
            $link->setBook($this);
        }

        return $this;
    }

    public function removeLink(BookLink $link): static
    {
        if ($this->links->removeElement($link) && $link->getBook() === $this) {
            $link->setBook(null);
        }

        return $this;
    }

    // The book's recordings from any edition, recognized by kind or extension since a new row has no file yet
    /** @return Collection<int, BookMedia> */
    public function getAudios(): Collection
    {
        return $this->medias->filter(static fn (BookMedia $media): bool => str_starts_with((string) $media->getKind(), 'audio') || str_starts_with($media->getMimeType(), 'audio/'));
    }

    public function addAudio(BookMedia $media): static
    {
        return $this->addMedia($media);
    }

    public function removeAudio(BookMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // Platforms grouped by gesture, three views of one collection, so additions and removals go through the collection
    /** @return Collection<int, BookLink> */
    public function getBuyLinks(): Collection
    {
        return $this->linksOfGroups(BookLinkGroup::Epub);
    }

    public function addBuyLink(BookLink $link): static
    {
        return $this->addLink($link);
    }

    public function removeBuyLink(BookLink $link): static
    {
        return $this->removeLink($link);
    }

    /** @return Collection<int, BookLink> */
    public function getListenLinks(): Collection
    {
        return $this->linksOfGroups(BookLinkGroup::Audio, BookLinkGroup::Podcast);
    }

    public function addListenLink(BookLink $link): static
    {
        return $this->addLink($link);
    }

    public function removeListenLink(BookLink $link): static
    {
        return $this->removeLink($link);
    }

    /** @return Collection<int, BookLink> */
    public function getWatchLinks(): Collection
    {
        return $this->linksOfGroups(BookLinkGroup::Video);
    }

    public function addWatchLink(BookLink $link): static
    {
        return $this->addLink($link);
    }

    public function removeWatchLink(BookLink $link): static
    {
        return $this->removeLink($link);
    }

    // Links of a site-declared kind fitting no gesture, which would otherwise be editable nowhere
    /** @return Collection<int, BookLink> */
    public function getOtherLinks(): Collection
    {
        return $this->links->filter(static fn (BookLink $link): bool => !BookLinkKind::tryFrom((string) $link->getKind()) instanceof BookLinkKind);
    }

    public function addOtherLink(BookLink $link): static
    {
        return $this->addLink($link);
    }

    public function removeOtherLink(BookLink $link): static
    {
        return $this->removeLink($link);
    }

    /** @return Collection<int, BookLink> */
    private function linksOfGroups(BookLinkGroup ...$groups): Collection
    {
        return $this->links->filter(
            static fn (BookLink $link): bool => \in_array(BookLinkKind::tryFrom((string) $link->getKind())?->group(), $groups, true)
        );
    }

    /** @return Collection<int, BookEdition> */
    public function getEditions(): Collection
    {
        return $this->editions;
    }

    // One edition by name, for a template asking for it rather than walking the collection
    public function getEdition(string $kind): ?BookEdition
    {
        foreach ($this->editions as $edition) {
            // One gone to another book still in the collection in memory, as a version set aside leaves it (see BookVersionPublisher::moveEdition()), is no longer this one's
            if ($edition->getKind() === $kind && $this === $edition->getBook()) {
                return $edition;
            }
        }

        return null;
    }

    // Free when the digital edition costs zero, as the ONIX feed does, an empty price not meaning free
    public function isFree(): bool
    {
        return 0 === $this->getEdition(BookEditionKind::Digital->value)?->getPrice();
    }

    public function addEdition(BookEdition $edition): static
    {
        if (!$this->editions->contains($edition)) {
            $this->editions->add($edition);
            $edition->setBook($this);
        }

        return $this;
    }

    public function removeEdition(BookEdition $edition): static
    {
        if ($this->editions->removeElement($edition) && $edition->getBook() === $this) {
            $edition->setBook(null);
        }

        return $this;
    }

    /** @return Collection<int, BookContributor> */
    public function getContributors(): Collection
    {
        return $this->contributors;
    }

    // People credited under one role, the unique constraint preventing duplicates so order alone decides
    /** @return list<Contributor> */
    public function getContributorsOf(string $role): array
    {
        $contributors = [];
        foreach ($this->contributors as $credit) {
            if ($credit->getRole() === $role && null !== $credit->getContributor()) {
                $contributors[] = $credit->getContributor();
            }
        }

        return $contributors;
    }

    // Identifies a credit by person and role, built here since Assert\Unique fields only read arrays
    public static function creditKey(mixed $credit): mixed
    {
        if (!$credit instanceof BookContributor) {
            return $credit;
        }

        $contributor = $credit->getContributor();

        return [$contributor?->getId() ?? $contributor, $credit->getRole()];
    }

    public function addContributor(BookContributor $contributor): static
    {
        if (!$this->contributors->contains($contributor)) {
            $this->contributors->add($contributor);
            $contributor->setBook($this);
        }

        return $this;
    }

    public function removeContributor(BookContributor $contributor): static
    {
        if ($this->contributors->removeElement($contributor) && $contributor->getBook() === $this) {
            $contributor->setBook(null);
        }

        return $this;
    }

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return $this->data ?? [];
    }

    /** @param array<string, mixed> $data */
    public function setData(?array $data): static
    {
        $this->data = $data;

        return $this;
    }

    // One field of what this site adds to a book, read by name so a template never spells out the payload's shape
    public function getDataValue(string $key, mixed $default = null): mixed
    {
        return $this->getData()[$key] ?? $default;
    }

    /** @return Collection<int, BookMedia> */
    public function getMedias(): Collection
    {
        return $this->medias;
    }

    // The files the cover is picked among: those a listing read for it, until the medias themselves are loaded and answer in their place
    /** @return list<BookMedia> */
    public function getCoverCandidates(): array
    {
        if (null !== $this->coverCandidates && $this->medias instanceof AbstractLazyCollection && !$this->medias->isInitialized()) {
            return $this->coverCandidates;
        }

        return array_values($this->medias->toArray());
    }

    // Handed by the listing, never written to the database
    /** @param list<BookMedia> $medias */
    public function setCoverCandidates(array $medias): static
    {
        $this->coverCandidates = $medias;

        return $this;
    }

    public function addMedia(BookMedia $media): static
    {
        if (!$this->medias->contains($media)) {
            $this->medias->add($media);
            $media->setBook($this);
        }

        return $this;
    }

    public function removeMedia(BookMedia $media): static
    {
        if ($this->medias->removeElement($media)) {
            // set the owning side to null (unless already changed)
            if ($media->getBook() === $this) {
                $media->setBook(null);
            }
        }

        return $this;
    }

    // Front cover, back cover and backdrop, each uploaded on its own field which sets the kind, the cover used for shared links
    public function getCovers(): Collection
    {
        return $this->mediasOfKind('cover');
    }

    public function addCover(BookMedia $media): static
    {
        $media->setKind('cover');

        return $this->addMedia($media);
    }

    public function removeCover(BookMedia $media): static
    {
        return $this->removeMedia($media);
    }

    public function getBackCovers(): Collection
    {
        return $this->mediasOfKind('cover_back');
    }

    public function addBackCover(BookMedia $media): static
    {
        $media->setKind('cover_back');

        return $this->addMedia($media);
    }

    public function removeBackCover(BookMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // The flipbook: the video turning the pages of the book, one for the whole book
    public function getFlipbooks(): Collection
    {
        return $this->mediasOfKind('flipbook');
    }

    public function addFlipbook(BookMedia $media): static
    {
        $media->setKind('flipbook');

        return $this->addMedia($media);
    }

    public function removeFlipbook(BookMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // The picture standing for the video before it is played (BookMediaKind::VideoCover), one for the whole book
    public function getVideoCovers(): Collection
    {
        return $this->mediasOfKind('video_cover');
    }

    public function addVideoCover(BookMedia $media): static
    {
        $media->setKind('video_cover');

        return $this->addMedia($media);
    }

    public function removeVideoCover(BookMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // When each page starts in the recording (BookMediaKind::Cues): one file per book, the recording being one per language and a translation a book of its own
    public function getCues(): ?BookMedia
    {
        return $this->mediasOfKind('cues')->first() ?: null;
    }

    // The same file as a collection, the shape the back office uploads it through (see BookCrudController)
    public function getCueFiles(): Collection
    {
        return $this->mediasOfKind('cues');
    }

    public function addCueFile(BookMedia $media): static
    {
        $media->setKind('cues');

        return $this->addMedia($media);
    }

    public function removeCueFile(BookMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // The pages the book shows: a few to leaf through before buying, or all of them - those a recording reads, when the book has its timecodes (see getCues())
    public function getPages(): Collection
    {
        return $this->mediasOfKind('page');
    }

    public function addPage(BookMedia $media): static
    {
        $media->setKind('page');

        return $this->addMedia($media);
    }

    public function removePage(BookMedia $media): static
    {
        return $this->removeMedia($media);
    }

    public function getBackgrounds(): Collection
    {
        return $this->mediasOfKind('background');
    }

    public function addBackground(BookMedia $media): static
    {
        $media->setKind('background');

        return $this->addMedia($media);
    }

    public function removeBackground(BookMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // The book's own files of one kind, in the order they were sorted in
    public function mediasOfKind(string $kind): Collection
    {
        return $this->medias->filter(static fn (BookMedia $media): bool => $kind === $media->getKind());
    }

    /** @return Collection<int, BookVideo> */
    public function getVideos(): Collection
    {
        return $this->videos;
    }

    public function addVideo(BookVideo $video): static
    {
        if (!$this->videos->contains($video)) {
            $this->videos->add($video);
            $video->setBook($this);
        }

        return $this;
    }

    public function removeVideo(BookVideo $video): static
    {
        if ($this->videos->removeElement($video)) {
            // set the owning side to null (unless already changed)
            if ($video->getBook() === $this) {
                $video->setBook(null);
            }
        }

        return $this;
    }

    /** @return Collection<int, BookPresse> */
    public function getPresses(): Collection
    {
        return $this->presses;
    }

    // Merged through the setter since the inflector breaks "presses", as assignment would let orphanRemoval delete every file
    public function setPresses(Collection $presses): static
    {
        foreach ($this->presses->toArray() as $presse) {
            if (!$presses->contains($presse)) {
                $this->removePresse($presse);
            }
        }

        foreach ($presses as $presse) {
            $this->addPresse($presse);
        }

        return $this;
    }

    public function addPresse(BookPresse $presse): static
    {
        if (!$this->presses->contains($presse)) {
            $this->presses->add($presse);
            $presse->setBook($this);
        }

        return $this;
    }

    public function removePresse(BookPresse $presse): static
    {
        if ($this->presses->removeElement($presse)) {
            // set the owning side to null (unless already changed)
            if ($presse->getBook() === $this) {
                $presse->setBook(null);
            }
        }

        return $this;
    }

    /** @return Collection<int, BookMarketing> */
    public function getMarketings(): Collection
    {
        return $this->marketings;
    }

    public function addMarketing(BookMarketing $marketing): static
    {
        if (!$this->marketings->contains($marketing)) {
            $this->marketings->add($marketing);
            $marketing->setBook($this);
        }

        return $this;
    }

    public function removeMarketing(BookMarketing $marketing): static
    {
        if ($this->marketings->removeElement($marketing)) {
            // set the owning side to null (unless already changed)
            if ($marketing->getBook() === $this) {
                $marketing->setBook(null);
            }
        }

        return $this;
    }

    /** @return Collection<int, BookPrintable> */
    public function getPrintables(): Collection
    {
        return $this->printables;
    }

    // The documents a reader may print today, those dated ahead left out until their day and a row saved without its file never offered, having nothing to link to
    /** @return list<BookPrintable> */
    public function getPublishedPrintables(): array
    {
        return array_values($this->printables->filter(static fn (BookPrintable $printable): bool => null !== $printable->getName() && $printable->isPublished())->toArray());
    }

    public function addPrintable(BookPrintable $printable): static
    {
        if (!$this->printables->contains($printable)) {
            $this->printables->add($printable);
            $printable->setBook($this);
        }

        return $this;
    }

    public function removePrintable(BookPrintable $printable): static
    {
        if ($this->printables->removeElement($printable) && $printable->getBook() === $this) {
            $printable->setBook(null);
        }

        return $this;
    }

    /** @return Collection<int, BookColoring> */
    public function getColorings(): Collection
    {
        return $this->colorings;
    }

    // The drawings a child may colour today, those dated ahead left out until their day
    /** @return list<BookColoring> */
    public function getPublishedColorings(): array
    {
        return array_values($this->colorings->filter(static fn (BookColoring $coloring): bool => $coloring->isPublished())->toArray());
    }

    public function addColoring(BookColoring $coloring): static
    {
        if (!$this->colorings->contains($coloring)) {
            $this->colorings->add($coloring);
            $coloring->setBook($this);
        }

        return $this;
    }

    public function removeColoring(BookColoring $coloring): static
    {
        if ($this->colorings->removeElement($coloring) && $coloring->getBook() === $this) {
            $coloring->setBook(null);
        }

        return $this;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(?string $language): static
    {
        $this->language = $language;

        return $this;
    }

    public function getTranslationBook(): ?self
    {
        return $this->translationBook;
    }

    public function setTranslationBook(?self $translationBook): self
    {
        $this->translationBook = $translationBook;

        return $this;
    }

    // Linked to the book it translates, and that one back to it while it names no other
    public function translates(self $source): self
    {
        $this->translationBook = $source;
        if (null === $source->getTranslationBook()) {
            $source->setTranslationBook($this);
        }

        return $this;
    }

    public function getTranslations(): Collection
    {
        return $this->translations;
    }

    public function addTranslation(self $book): self
    {
        if (!$this->translations->contains($book)) {
            $this->translations[] = $book;
            $book->setTranslationBook($this);
        }

        return $this;
    }

    public function getTranslation(string $language): ?self
    {
        foreach ($this->translations as $translation) {
            if ($translation->getLanguage() === $language) {
                return $translation;
            }
        }

        return null;
    }

    public function getNewerVersion(): ?self
    {
        return $this->newerVersion;
    }

    // The last of the versions this one leads to, itself when none replaces it
    public function getLatestVersion(): self
    {
        $latest = $this;
        while (null !== $latest->newerVersion) {
            $latest = $latest->newerVersion;
        }

        return $latest;
    }

    // Both ends are laid together: the link reads from either side, and leaving the reverse empty until the next load would deprive the old version's page of the button leading to the new one
    public function setNewerVersion(?self $newerVersion): self
    {
        if ($newerVersion === $this->newerVersion) {
            return $this;
        }

        // The book replaced until now is no longer replaced by this one
        if ($this->newerVersion instanceof self) {
            $this->newerVersion->previousVersions->clear();
        }

        $this->newerVersion = $newerVersion;

        if ($newerVersion instanceof self) {
            // A book replaces one version only: the one it replaced before is freed
            $replaced = $newerVersion->getPreviousVersion();
            if ($replaced instanceof self) {
                $replaced->newerVersion = null;
            }

            $newerVersion->holdPreviousVersion($this);
        }

        return $this;
    }

    // The one book the collection holds, the replaced version being read only when asked for
    public function getPreviousVersion(): ?self
    {
        $previousVersion = $this->previousVersions->first();

        return $previousVersion instanceof self ? $previousVersion : null;
    }

    public function setPreviousVersion(?self $previousVersion): self
    {
        $current = $this->getPreviousVersion();
        if ($previousVersion === $current) {
            return $this;
        }

        if ($current instanceof self) {
            $current->newerVersion = null;
        }

        $this->holdPreviousVersion($previousVersion);

        if ($previousVersion instanceof self) {
            $previousVersion->newerVersion?->previousVersions->clear();
            $previousVersion->newerVersion = $this;
        }

        return $this;
    }

    // The inverse side holds the given book alone, or nothing
    private function holdPreviousVersion(?self $previousVersion): void
    {
        $this->previousVersions->clear();
        if ($previousVersion instanceof self) {
            $this->previousVersions->add($previousVersion);
        }
    }

    public function getCrowdfunding(): ?string
    {
        return $this->crowdfunding;
    }

    public function setCrowdfunding(?string $crowdfunding): static
    {
        $this->crowdfunding = $crowdfunding;

        return $this;
    }

    public function getCrowdfundingEndDate(): ?\DateTimeImmutable
    {
        return $this->crowdfundingEndDate;
    }

    public function setCrowdfundingEndDate(?\DateTimeInterface $crowdfundingEndDate): static
    {
        $this->crowdfundingEndDate = null === $crowdfundingEndDate ? null : \DateTimeImmutable::createFromInterface($crowdfundingEndDate);

        return $this;
    }

    public function getEffectiveAuthor(): ?Contributor
    {
        return $this->author ?? $this->serie?->getAuthor();
    }

    public function getEffectiveIllustrator(): ?Contributor
    {
        return $this->illustrator ?? $this->serie?->getIllustrator();
    }

    // Kept though the column is gone: the address now belongs to the person, and a template printing it stays the one it was
    public function getEffectiveAuthorWebsite(): ?string
    {
        return $this->getEffectiveAuthor()?->getWebsite();
    }

    public function getEffectiveIllustratorWebsite(): ?string
    {
        return $this->getEffectiveIllustrator()?->getWebsite();
    }

    // Lays a translation over the original texts for one front render only, form screens having to keep the row's text
    /** @param array<string, string|null> $values field => value */
    public function setTranslated(array $values): void
    {
        $this->translated = $values;
    }

    // The row's own text whatever the rendered language, offered for translation and used to detect untouched fields
    public function getUntranslated(string $field): ?string
    {
        return match ($field) {
            'title' => $this->title,
            'summary' => $this->summary,
            default => null,
        };
    }
}
