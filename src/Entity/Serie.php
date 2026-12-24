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
use c975L\BookBundle\Enum\SerieKind;
use c975L\BookBundle\Repository\SerieRepository;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Trait\CreationTrait;
use c975L\UiBundle\Entity\Trait\HasBlocksTrait;
use c975L\UiBundle\Entity\Trait\ModificationTrait;
use c975L\UiBundle\Entity\Trait\UserTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SerieRepository::class)]
#[ORM\Table(name: 'book_serie')]
// The public page of each is found by its slug
#[ORM\Index(columns: ['slug'], name: 'idx_book_serie_slug')]
#[UniqueEntity('slug')]
class Serie implements HasBlocksInterface, TrashableInterface, \Stringable, TranslatedRowInterface
{
    use HasBlocksTrait;
    use HideableTrait;
    use TrashableTrait;
    use CreationTrait;
    use ModificationTrait;
    use UserTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // The order the series show in, which the editor lays by dragging them on their screen (see SerieCrudController::reorder()): without it a catalog read in the order its series were created
    #[ORM\Column(options: ['default' => 0])]
    private int $position = 0;

    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    private ?string $title = null;

    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $summary = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Assert\Length(max: 10)]
    private ?string $kind = null;

    #[ORM\Column(length: 5, nullable: true)]
    #[Assert\Length(max: 5)]
    private ?string $language = null;

    // The two people a serie credits, which every book it holds inherits unless it names its own (see Book::getEffectiveAuthor())
    #[ORM\ManyToOne(targetEntity: Contributor::class, inversedBy: 'authoredSeries')]
    private ?Contributor $author = null;

    #[ORM\ManyToOne(targetEntity: Contributor::class, inversedBy: 'illustratedSeries')]
    private ?Contributor $illustrator = null;

    // The id breaks the ties on every collection below: a position is typed in the back-office and a date is shared by two rows, so nothing here is unique on its own and the database was free to order the rows sharing one as it liked
    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'book_serie_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $blocks;

    #[ORM\OneToMany(targetEntity: Book::class, mappedBy: 'serie')]
    #[ORM\OrderBy(['number' => \SortDirection::Ascending, 'published' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $books;

    // Asked whether it is empty by every page of the serie: a count, where a serie can hold hundreds of planches
    #[ORM\OneToMany(targetEntity: Strip::class, mappedBy: 'serie', fetch: 'EXTRA_LAZY')]
    #[ORM\OrderBy(['number' => \SortDirection::Ascending, 'published' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $strips;

    // Who peoples the serie, presented on its page and picked from on a planche's screen (see Character)
    #[ORM\OneToMany(targetEntity: Character::class, mappedBy: 'serie', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $characters;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: SerieMedia::class, mappedBy: 'serie', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $medias;

    public function __construct()
    {
        $this->blocks = new ArrayCollection();
        $this->books = new ArrayCollection();
        $this->strips = new ArrayCollection();
        $this->characters = new ArrayCollection();
        $this->medias = new ArrayCollection();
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

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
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

    public function getKind(): ?string
    {
        return $this->kind;
    }

    public function setKind(?string $kind): static
    {
        $this->kind = $kind;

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

    public function getAuthor(): ?Contributor
    {
        return $this->author;
    }

    public function setAuthor(?Contributor $author): static
    {
        $this->author = $author;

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
     * @return Collection<int, Book>
     */
    public function getBooks(): Collection
    {
        return $this->books;
    }

    // What its page lists, in the collection's order: neither in the trash, set aside, nor replaced by a newer version - read here rather than by a join filtering the collection, which would leave it holding part of its rows for the rest of the request
    /** @return list<Book> */
    public function getShownBooks(): array
    {
        return array_values($this->books->filter(static fn (Book $book): bool => $book->isShownInCatalog())->toArray());
    }

    public function addBook(Book $book): static
    {
        if (!$this->books->contains($book)) {
            $this->books->add($book);
            $book->setSerie($this);
        }

        return $this;
    }

    public function removeBook(Book $book): static
    {
        if ($this->books->removeElement($book)) {
            // set the owning side to null (unless already changed)
            if ($book->getSerie() === $this) {
                $book->setSerie(null);
            }
        }

        return $this;
    }

    /** @return Collection<int, Character> */
    public function getCharacters(): Collection
    {
        return $this->characters;
    }

    public function addCharacter(Character $character): static
    {
        if (!$this->characters->contains($character)) {
            $this->characters->add($character);
            $character->setSerie($this);
        }

        return $this;
    }

    public function removeCharacter(Character $character): static
    {
        if ($this->characters->removeElement($character) && $character->getSerie() === $this) {
            $character->setSerie(null);
        }

        return $this;
    }

    // The one a slug names, or null where the serie people themselves with no such name - what a planche's chip is matched on where the planche names who speaks
    public function getCharacter(string $slug): ?Character
    {
        foreach ($this->characters as $character) {
            if ($character->getSlug() === $slug) {
                return $character;
            }
        }

        return null;
    }

    /**
     * Who peoples the serie, parted into the rows its page presents - one row named by nothing where a serie tells them all apart the same way, several where it says "heroes" and "villains" of the same books.
     *
     * @return array<string, list<Character>>
     */
    public function getCharacterGroups(): array
    {
        $groups = [];

        foreach ($this->characters as $character) {
            $groups[(string) $character->getGroupName()][] = $character;
        }

        return $groups;
    }

    /** @return Collection<int, SerieMedia> */
    public function getMedias(): Collection
    {
        return $this->medias;
    }

    public function addMedia(SerieMedia $media): static
    {
        if (!$this->medias->contains($media)) {
            $this->medias->add($media);
            $media->setSerie($this);
        }

        return $this;
    }

    public function removeMedia(SerieMedia $media): static
    {
        if ($this->medias->removeElement($media)) {
            if ($media->getSerie() === $this) {
                $media->setSerie(null);
            }
        }

        return $this;
    }

    public function getStrips(): Collection
    {
        return $this->strips;
    }

    // Which of the two indexes this serie answers to, they share none: what it declares, and what it holds when it declares nothing (see SerieKind). The same rule SerieRepository::findWithStrips() writes in DQL, said once here for the pages reading a serie in hand - the breadcrumb above all, which would otherwise send a visitor back to an index this serie is not on
    public function isStripSerie(): bool
    {
        if (null !== $this->kind) {
            return SerieKind::Strip->value === $this->kind;
        }

        return !$this->strips->isEmpty();
    }

    public function addStrip(Strip $strip): static
    {
        if (!$this->strips->contains($strip)) {
            $this->strips->add($strip);
            $strip->setSerie($this);
        }

        return $this;
    }

    public function removeStrip(Strip $strip): static
    {
        if ($this->strips->removeElement($strip)) {
            if ($strip->getSerie() === $this) {
                $strip->setSerie(null);
            }
        }

        return $this;
    }

    // Whether any book or strip still names this serie - what refuses it the trash, a serie being removed once it is empty and not before (see SerieCrudController::deleteEntity()). Counts the rows already in the trash too: they name it just as much, and are what the foreign key would trip on the day the serie is removed for good
    public function holdsContent(): bool
    {
        return !$this->books->isEmpty() || !$this->strips->isEmpty();
    }

    // What the site still shows of the serie, which is what setting it aside would leave pointing at a page answering 404 (see SerieCrudController::updateEntity). A book or a planche already hidden, or in the trash, is off the site too and holds nothing back - where holdsContent() above counts them all, the foreign key of the trash caring nothing for whether a row is shown
    public function holdsVisibleContent(): bool
    {
        foreach ($this->books as $book) {
            if (!$book->isHidden() && !$book->isDeleted()) {
                return true;
            }
        }

        foreach ($this->strips as $strip) {
            if (!$strip->isHidden() && !$strip->isDeleted()) {
                return true;
            }
        }

        return false;
    }

    // Also matches the legacy covers, stored with no kind before it was introduced
    public function getCovers(): Collection
    {
        return $this->medias->filter(fn (SerieMedia $m) => in_array($m->getKind(), ['cover', null], true));
    }

    public function addCover(SerieMedia $media): static
    {
        $media->setKind('cover');

        return $this->addMedia($media);
    }

    public function removeCover(SerieMedia $media): static
    {
        return $this->removeMedia($media);
    }

    public function getLogos(): Collection
    {
        return $this->medias->filter(fn (SerieMedia $m) => 'logo' === $m->getKind());
    }

    public function addLogo(SerieMedia $media): static
    {
        $media->setKind('logo');

        return $this->addMedia($media);
    }

    public function removeLogo(SerieMedia $media): static
    {
        return $this->removeMedia($media);
    }

    /**
     * The picture the page opens on, behind its title - the same "background" a book carries (see BookMediaKind), a serie being presented the same way.
     *
     * @return Collection<int, SerieMedia>
     */
    public function getBackgrounds(): Collection
    {
        return $this->medias->filter(fn (SerieMedia $m) => 'background' === $m->getKind());
    }

    public function addBackground(SerieMedia $media): static
    {
        $media->setKind('background');

        return $this->addMedia($media);
    }

    public function removeBackground(SerieMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // The PDF presenting the serie, offered for download at the foot of its page (see Serie:Flyer)
    /** @return Collection<int, SerieMedia> */
    public function getFlyers(): Collection
    {
        return $this->medias->filter(fn (SerieMedia $m) => 'flyer' === $m->getKind());
    }

    public function addFlyer(SerieMedia $media): static
    {
        $media->setKind('flyer');

        return $this->addMedia($media);
    }

    public function removeFlyer(SerieMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // The flyer the page offers: the first row actually holding a file, a row saved without one standing for nothing
    public function getFlyer(): ?SerieMedia
    {
        foreach ($this->getFlyers() as $flyer) {
            if (null !== $flyer->getName()) {
                return $flyer;
            }
        }

        return null;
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
