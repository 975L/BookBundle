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
    public const array LANGUAGES = ['fr', 'en', 'es'];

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

    // The id breaks the ties on every collection below: a position is typed in the back-office and a date is shared by two rows, so nothing here is unique on its own and the database was free to order the rows sharing one as it liked

    // What the book is about, where its serie is what it belongs to: as many as it deserves, none being just as valid (see BookCategory). The owning side sits here, this being the screen a category is picked on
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

    // Who else had a hand in it - the voice that read it, the pen that carried it into another language - each row naming the person and the part they took (see BookContributor). Author and illustrator stay columns of their own: they are the two a book inherits from its serie
    #[Assert\Valid]
    // errorPath so the message lands on the person field of the offending row rather than at the head of the form, where EasyAdmin prints what bubbles up from a compound field
    #[Assert\Unique(message: 'label.contributor_role_duplicate', normalizer: [self::class, 'creditKey'], errorPath: 'contributor')]
    #[ORM\OneToMany(targetEntity: BookContributor::class, mappedBy: 'book', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $contributors;

    // The fields this site adds to a book and no other site has, held as one JSON payload rather than a column each - same reasoning as UiBundle's Block::$data: what a single catalog needs is then a form type it declares (see BookCustomizationProviderInterface::getDataFormType()), no schema migration for every app running this bundle. Anything the database itself has to filter, sort or join on stays a real column, an ISBN being a BookEdition row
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

    // The book that replaces this one - a text newly illustrated, revised or reset comes out as a book of its own, with its own ISBN, its own release date and its own page, rather than as one more edition: an edition is a format (paper, digital, audio), and every format exists for both versions. A book pointing at a newer one is still sold and still read, it only stops being what the catalog lists (see BookRepository::publishedQueryBuilder()). A one-to-one link in effect, its column unique: a version replaces one only and is replaced by one only, and both ends read - the old one's page names the one replacing it as much as the reverse (see BookVersionExtension). A third version chains onto the second, it is not added beside it
    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'previousVersions')]
    #[ORM\JoinColumn(name: 'version_id', referencedColumnName: 'id', unique: true, nullable: true, onDelete: 'SET NULL')]
    private ?self $newerVersion = null;

    // The book this one replaces, read from the row that names it: a collection holding one book at most, the unique column above seeing to it, because an inverse one-to-one cannot be lazy and would cost a query for every book hydrated - read through getPreviousVersion()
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

    // What this row says in the language being rendered, laid over the texts below and stored nowhere on the row: unmapped on purpose, Doctrine computing its changeset from the mapped properties and never from these getters, so a screen rendered in English cannot write English over the text the row was written in (see BookTranslator, the only thing that sets it)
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

    // A book still to come, which is what the catalog's "à paraître" listing shows and what the release alert is offered on. Compared day by day and not to the current instant: a book dated today is out, whatever the hour
    public function isToBePublished(): bool
    {
        return null === $this->published || $this->published->format('Ymd') > new \DateTimeImmutable()->format('Ymd');
    }

    // Whether the catalog still shows it at all, the parution left out: the conditions BookRepository::publishedQueryBuilder() reads a book by, minus the date, gathered here for what has to answer them in PHP - a release alert taken on a book the catalog has dropped is an e-mail that will never be sent (see BookReleaseAlertRepository::findReleased())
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

    // One platform's link, for a template asking for it by name rather than walking the collection. Which card a link prints in is not asked here: the group belongs to the vocabulary the site declares, which only a service reads (see BookCustomizationRegistry::getLinksOf())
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

    // The book's recordings, whatever edition they come out under: it is a file of the book, and it is under "Listen" that it is dropped as it is listened to (see BookSectionsExtension::audioMedias(), which reads them the same way for the page). Recognized by their kind as much as by their extension: a row just added has no file yet, and the kind is what the editor picks first (see BookMediaType)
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

    // The platforms sorted by the gesture they serve, as the page sorts them: the bookshops under "Buy", the podcast apps under "Listen", the channels under "Watch" (see BookSectionsExtension::book()). Three views of one collection, and not three relations: a link belongs to the book only, and its kind is what says which gesture it reads under. Additions and removals therefore go through the collection itself, which stays the only one carrying the rows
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

    // What none of the three claims: a kind a site declared itself and this bundle knows nothing about (see BookCustomizationProviderInterface::getLinkKinds()). Without this view such a row would be editable nowhere - the screen only opens it when there is one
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

    // Free when its digital edition sells for nothing: the stores' links then give the book rather than sell it, the convention the ONIX feed already follows (see BookOnixBuilder). An empty price is no price, not a free book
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

    // The people credited under one part - what a page prints on its own line, and what the structured data names as translator. A book crediting the same person twice under the same role is refused by the unique constraint, so the order alone decides who reads first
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

    // What makes two credits the same one - the person and the part, the pair the book_contributor_role constraint is built on. Assert\Unique compares the elements it is handed as they come and its fields option only reads arrays, so the pair is built here; a person picked from the catalog is compared on their id, one not yet saved on the object itself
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

    // The three images a book carries as a whole rather than as one of its versions: its first cover, its fourth, and the backdrop its page opens on. The cover is also what a shared link is drawn with - a book has one image to introduce itself, not two. Each is uploaded on a field of its own (see BookCrudController), which is what sets the kind - a site never has to name any of them in its own vocabulary (see BookCustomizationProviderInterface::getMediaKinds()). The kind, set by the field each is uploaded on, is what tells them from the pages, the recordings and the flipbooks the book also carries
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

    // The one collection the form writes through its setter, Symfony's inflector singularizing "presses" into "press" and never finding addPresse()/removePresse(): hence the merge rather than the assignment, an assignment being what Doctrine reads as every row removed, and orphanRemoval then deleting a book's whole press file on each save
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

    // Lays what a language says over the texts this row was written with, for the render being built and no longer than that - only BookTranslator calls it, and only on the front, a form screen having to go on reading the row
    /** @param array<string, string|null> $values field => value */
    public function setTranslated(array $values): void
    {
        $this->translated = $values;
    }

    // The text the row itself carries, whatever language is being rendered - what a language screen offers as the thing to translate, and what tells an untouched field from a written one (see BookTranslator)
    public function getUntranslated(string $field): ?string
    {
        return match ($field) {
            'title' => $this->title,
            'summary' => $this->summary,
            default => null,
        };
    }
}
