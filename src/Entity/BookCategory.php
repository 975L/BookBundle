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
use c975L\BookBundle\Enum\BookSubjectScheme;
use c975L\BookBundle\Repository\BookCategoryRepository;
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

// Flat many-to-many book category with its own page, optional, off entirely when "book-route-categories" is empty
#[ORM\Entity(repositoryClass: BookCategoryRepository::class)]
#[ORM\Table(name: 'book_category')]
#[UniqueEntity('slug')]
class BookCategory implements HasBlocksInterface, TrashableInterface, \Stringable, TranslatedRowInterface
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

    // The order the categories show in, which the editor lays by dragging them on their screen (see BookCategoryCrudController::reorder()): without it a list read in the order its rows were created
    #[ORM\Column(options: ['default' => 0])]
    private int $position = 0;

    #[ORM\Column(length: 100)]
    #[Assert\Length(max: 100)]
    private ?string $title = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\Length(max: 100)]
    private ?string $slug = null;

    // What the category page says of itself, and what its meta description is built from: a listing carrying nothing but a title is a page with no content of its own
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $summary = null;

    // Codes of the subject per trade scheme (CLIL, Thema, BISAC), several codes of one scheme written one after another
    /** @var array<string, string>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $codes = null;

    // The id breaks ties since typed positions and shared dates are not unique and the database order would be arbitrary

    // What the category page says beyond the books it lists - composed in the back office with UiBundle's kinds, the same way a serie's page is
    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'book_category_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $blocks;

    #[ORM\ManyToMany(targetEntity: Book::class, mappedBy: 'categories')]
    private Collection $books;

    public function __construct()
    {
        $this->blocks = new ArrayCollection();
        $this->books = new ArrayCollection();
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

    /** @return array<string, string> */
    public function getCodes(): array
    {
        return $this->codes ?? [];
    }

    // Empty codes are dropped, so a scheme left blank in the form is no key at all
    /** @param array<string, string|null>|null $codes */
    public function setCodes(?array $codes): static
    {
        $codes = array_filter(array_map(static fn (?string $code): string => trim((string) $code), $codes ?? []), static fn (string $code): bool => '' !== $code);
        $this->codes = [] === $codes ? null : $codes;

        return $this;
    }

    // The codes of one scheme, split on spaces and commas
    /** @return list<string> */
    public function getCodesOf(BookSubjectScheme $scheme): array
    {
        return array_values(array_filter(preg_split('/[\s,;]+/', $this->getCodes()[$scheme->value] ?? '') ?: []));
    }

    /**
     * @return Collection<int, Book>
     */
    public function getBooks(): Collection
    {
        return $this->books;
    }

    // The owning side is the book, which is the one screen a category is picked on (see BookCrudController): both ends are kept in step here so a category loaded in memory lists what was just added to it
    public function addBook(Book $book): static
    {
        if (!$this->books->contains($book)) {
            $this->books->add($book);
            $book->addCategory($this);
        }

        return $this;
    }

    public function removeBook(Book $book): static
    {
        if ($this->books->removeElement($book)) {
            $book->removeCategory($this);
        }

        return $this;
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
