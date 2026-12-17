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
use c975L\BookBundle\Repository\ContributorRepository;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Trait\HasBlocksTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

// The person a book or a serie credits, who used to be a name retyped on each of them along with the address of their site - a spelling apart made a fourth author out of the same one, and the site had nowhere to say who they are. One entity and not two: writing and illustrating are two roles, not two natures, and the same person often holds both. Which role is held is said by the relation - Book::$author and Book::$illustrator both point here, and every other part is a BookContributor row naming it - so a person exists once, with one page and one slug, however many hats they wear
#[ORM\Entity(repositoryClass: ContributorRepository::class)]
#[ORM\Table(name: 'book_contributor')]
// The public page of each is found by its slug
#[ORM\Index(columns: ['slug'], name: 'idx_book_contributor_slug')]
#[UniqueEntity('slug')]
class Contributor implements HasBlocksInterface, TrashableInterface, \Stringable
{
    use HasBlocksTrait;
    use HideableTrait;
    use TrashableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // The order they show in, laid by dragging them on their screen (see ContributorCrudController::reorder()) - a publisher opens its list on the author it is known for, not on whoever was recorded first
    #[ORM\Column(options: ['default' => 0])]
    private int $position = 0;

    // The length the author column carried on Book and Serie, so no existing name is cut on the way in
    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    private ?string $name = null;

    // Unique in database and not only through #[UniqueEntity]: the migration off the four string columns inserts in SQL, where no validator runs, and two names slugifying alike would both come in and make their page answer with an error
    #[ORM\Column(length: 100, unique: true)]
    #[Assert\Length(max: 100)]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $summary = null;

    // The address of their own site, held once by the person rather than once per book: the four author_website/illustrator_website columns said the same thing as many times as they were retyped
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    #[Assert\Url(protocols: ['http', 'https'])]
    private ?string $website = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $creation = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $modification = null;

    // The id breaks the ties on every collection below: a position is typed in the back-office and a date is shared by two rows, so nothing here is unique on its own and the database was free to order the rows sharing one as it liked
    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'book_contributor_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $blocks;

    #[ORM\OneToMany(targetEntity: Book::class, mappedBy: 'author')]
    #[ORM\OrderBy(['published' => \SortDirection::Descending, 'id' => \SortDirection::Descending])]
    private Collection $authoredBooks;

    #[ORM\OneToMany(targetEntity: Book::class, mappedBy: 'illustrator')]
    #[ORM\OrderBy(['published' => \SortDirection::Descending, 'id' => \SortDirection::Descending])]
    private Collection $illustratedBooks;

    #[ORM\OneToMany(targetEntity: Serie::class, mappedBy: 'author')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $authoredSeries;

    #[ORM\OneToMany(targetEntity: Serie::class, mappedBy: 'illustrator')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $illustratedSeries;

    // The books crediting them under a part the two columns above do not hold - narrating it, translating it (see BookContributor). Read only from here: a credit is written on the book's own screen, where the rest of what it says is written
    #[ORM\OneToMany(targetEntity: BookContributor::class, mappedBy: 'contributor')]
    private Collection $credits;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: ContributorMedia::class, mappedBy: 'contributor', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $medias;

    // Where their books are bought, the same mapping a book's own platforms have (see Book::$links): the order laid in the back office is the order the page prints them in
    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: ContributorLink::class, mappedBy: 'contributor', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $links;

    // "SET NULL" and not the default: this only records who created the contributor, and deleting that account must not be blocked by it
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?UserInterface $user = null;

    public function __construct()
    {
        $this->blocks = new ArrayCollection();
        $this->authoredBooks = new ArrayCollection();
        $this->illustratedBooks = new ArrayCollection();
        $this->authoredSeries = new ArrayCollection();
        $this->illustratedSeries = new ArrayCollection();
        $this->credits = new ArrayCollection();
        $this->medias = new ArrayCollection();
        $this->links = new ArrayCollection();
    }

    // The name and nothing else: a template printing "{{ book.author }}" wrote the string this entity replaces, and goes on printing the same thing without being touched
    public function __toString(): string
    {
        return (string) $this->name;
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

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

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function setWebsite(?string $website): static
    {
        $this->website = $website;

        return $this;
    }

    public function getCreation(): ?\DateTimeImmutable
    {
        return $this->creation;
    }

    public function setCreation(\DateTimeInterface $creation): static
    {
        $this->creation = \DateTimeImmutable::createFromInterface($creation);

        return $this;
    }

    public function getModification(): ?\DateTimeImmutable
    {
        return $this->modification;
    }

    public function setModification(\DateTimeInterface $modification): static
    {
        $this->modification = \DateTimeImmutable::createFromInterface($modification);

        return $this;
    }

    /** @return Collection<int, Book> */
    public function getAuthoredBooks(): Collection
    {
        return $this->authoredBooks;
    }

    /** @return Collection<int, Book> */
    public function getIllustratedBooks(): Collection
    {
        return $this->illustratedBooks;
    }

    /** @return Collection<int, Serie> */
    public function getAuthoredSeries(): Collection
    {
        return $this->authoredSeries;
    }

    /** @return Collection<int, Serie> */
    public function getIllustratedSeries(): Collection
    {
        return $this->illustratedSeries;
    }

    /** @return Collection<int, BookContributor> */
    public function getCredits(): Collection
    {
        return $this->credits;
    }

    // Every book they had a hand in, whichever hat they wore - what their page lists, an illustrated album belonging on it as much as a text. Written once here rather than merged again in each template, and deduplicated: the two collections overlap on a book they both wrote and drew
    /** @return list<Book> */
    public function getBooks(): array
    {
        // The ones they only narrated or translated belong on their page just as much - a voice reading a story is credited on it, and their page would otherwise stand empty
        $credited = array_map(static fn (BookContributor $credit): ?Book => $credit->getBook(), $this->credits->toArray());

        // What the catalog no longer shows is left out here, the collections being read whole (see ContributorRepository::findOneBySlugWithWorks()): a book in the trash, set aside, in a serie set aside or replaced by a newer version (Book::isShownInCatalog())
        $books = [];
        foreach ([...$this->authoredBooks, ...$this->illustratedBooks, ...$credited] as $book) {
            if (null !== $book && $book->isShownInCatalog()) {
                $books[spl_object_id($book)] = $book;
            }
        }

        return array_values($books);
    }

    // The same for the series, read by their page under the books
    /** @return list<Serie> */
    public function getSeries(): array
    {
        $series = [];
        foreach ([...$this->authoredSeries, ...$this->illustratedSeries] as $serie) {
            if (!$serie->isHidden() && !$serie->isDeleted()) {
                $series[spl_object_id($serie)] = $serie;
            }
        }

        return array_values($series);
    }

    /** @return Collection<int, ContributorMedia> */
    public function getMedias(): Collection
    {
        return $this->medias;
    }

    public function addMedia(ContributorMedia $media): static
    {
        if (!$this->medias->contains($media)) {
            $this->medias->add($media);
            $media->setContributor($this);
        }

        return $this;
    }

    public function removeMedia(ContributorMedia $media): static
    {
        if ($this->medias->removeElement($media) && $media->getContributor() === $this) {
            $media->setContributor(null);
        }

        return $this;
    }

    /** @return Collection<int, ContributorLink> */
    public function getLinks(): Collection
    {
        return $this->links;
    }

    public function addLink(ContributorLink $link): static
    {
        if (!$this->links->contains($link)) {
            $this->links->add($link);
            $link->setContributor($this);
        }

        return $this;
    }

    public function removeLink(ContributorLink $link): static
    {
        if ($this->links->removeElement($link) && $link->getContributor() === $this) {
            $link->setContributor(null);
        }

        return $this;
    }

    public function getUser(): ?UserInterface
    {
        return $this->user;
    }

    public function setUser(?UserInterface $user): static
    {
        $this->user = $user;

        return $this;
    }

    // Their photograph, the one their card and the top of their page are drawn with
    public function getPortraits(): Collection
    {
        return $this->medias->filter(fn (ContributorMedia $m) => 'portrait' === $m->getKind());
    }

    public function addPortrait(ContributorMedia $media): static
    {
        $media->setKind('portrait');

        return $this->addMedia($media);
    }

    public function removePortrait(ContributorMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // The picture their page opens on, behind their name - the same "background" a book and a serie carry
    public function getBackgrounds(): Collection
    {
        return $this->medias->filter(fn (ContributorMedia $m) => 'background' === $m->getKind());
    }

    public function addBackground(ContributorMedia $media): static
    {
        $media->setKind('background');

        return $this->addMedia($media);
    }

    public function removeBackground(ContributorMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // The parts they are credited under across the whole catalog, which is what their page and their card say under their name: nobody carries the word "author" on their row, it is read from what credits them. The two columns first, in the order a book's sheet prints them, then whatever the rows name - a person signing one book and reading another is both, and says so once each
    /** @return list<string> */
    public function getRoles(): array
    {
        $roles = [];

        if ($this->hasShown($this->authoredBooks) || $this->hasShown($this->authoredSeries)) {
            $roles[] = 'author';
        }

        if ($this->hasShown($this->illustratedBooks) || $this->hasShown($this->illustratedSeries)) {
            $roles[] = 'illustrator';
        }

        foreach ($this->credits as $credit) {
            $book = $credit->getBook();
            $role = (string) $credit->getRole();
            if (null !== $book && self::isShown($book) && '' !== $role && !\in_array($role, $roles, true)) {
                $roles[] = $role;
            }
        }

        return $roles;
    }

    // Whether any of a collection is still on the site, read by getRoles() so the word under their name answers to the same rule as the list it stands above
    private function hasShown(Collection $entities): bool
    {
        return array_any($entities->toArray(), fn ($entity) => self::isShown($entity));
    }

    // What the catalog shows of a book or a serie - the rule getBooks() reads a credited book by, gathered here so both say it once
    private static function isShown(Book | Serie $entity): bool
    {
        return !$entity->isHidden()
            && !$entity->isDeleted()
            && (!$entity instanceof Book || null === $entity->getNewerVersion());
    }

    // Whether a book or a serie still credits them - what refuses them the trash, the same rule a serie holding a book answers to (see ContributorCrudController::deleteEntity()). Counts the rows already in the trash too: they name them just as much, and are what the foreign key would trip on the day the person is removed for good
    public function holdsContent(): bool
    {
        return !$this->authoredBooks->isEmpty()
            || !$this->illustratedBooks->isEmpty()
            || !$this->authoredSeries->isEmpty()
            || !$this->illustratedSeries->isEmpty()
            || !$this->credits->isEmpty();
    }

    // What the site still credits them on, which is what setting them aside would leave pointing at a page answering 404 (see ContributorCrudController::updateEntity). A book or a serie already hidden, or in the trash, is off the site too and holds nothing back
    public function holdsVisibleContent(): bool
    {
        return array_any([...$this->getBooks(), ...$this->getSeries()], fn ($entity) => !$entity->isHidden() && !$entity->isDeleted());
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
            'summary' => $this->summary,
            default => null,
        };
    }
}
