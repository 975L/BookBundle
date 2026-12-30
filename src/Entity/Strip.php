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
use c975L\BookBundle\Enum\StripMediaKind;
use c975L\BookBundle\Repository\StripRepository;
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

#[ORM\Entity(repositoryClass: StripRepository::class)]
#[ORM\Table(name: 'book_strip')]
#[UniqueEntity('slug')]
class Strip implements HasBlocksInterface, TrashableInterface, \Stringable, TranslatedRowInterface
{
    use HasBlocksTrait;
    use HideableTrait;
    use TrashableTrait;
    use CreationTrait;
    use ModificationTrait;
    use UserTrait;

    // Roles with their own back-office field, all others falling to getOtherMedias() so every media stays editable
    private const array OWN_COLLECTION_KINDS = [
        StripMediaKind::Page->value,
        StripMediaKind::Panel->value,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\Length(max: 100)]
    private ?string $title = null;

    #[ORM\Column(length: 100)]
    #[Assert\Length(max: 100)]
    private ?string $slug = null;

    #[ORM\Column(nullable: true)]
    private ?int $number = null;

    // Speakers as the serie's own characters, so renaming one applies to every planche
    #[ORM\ManyToMany(targetEntity: Character::class, inversedBy: 'strips')]
    #[ORM\JoinTable(name: 'book_strip_character')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $characters;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $summary = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    #[Assert\Url(protocols: ['http', 'https'])]
    private ?string $sourceUrl = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $published = null;

    #[ORM\ManyToOne(targetEntity: Serie::class, inversedBy: 'strips')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Serie $serie = null;

    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'book_strip_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $blocks;

    #[Assert\Valid]
    // The id breaks ties since typed positions are not unique and the database order would vary between loads
    #[ORM\OneToMany(targetEntity: StripMedia::class, mappedBy: 'strip', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $medias;

    public function __construct()
    {
        $this->blocks = new ArrayCollection();
        $this->characters = new ArrayCollection();
        $this->medias = new ArrayCollection();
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

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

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

    /** @return Collection<int, Character> */
    public function getCharacters(): Collection
    {
        return $this->characters;
    }

    public function addCharacter(Character $character): static
    {
        if (!$this->characters->contains($character)) {
            $this->characters->add($character);
        }

        return $this;
    }

    public function removeCharacter(Character $character): static
    {
        $this->characters->removeElement($character);

        return $this;
    }

    // Characters as name and slug pairs, the shape the chips and structured data already expect
    /** @return array<int, array{name: string, slug: string}> */
    public function getCharactersList(): array
    {
        $list = [];

        foreach ($this->characters as $character) {
            $list[] = ['name' => (string) $character->getName(), 'slug' => (string) $character->getSlug()];
        }

        return $list;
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

    public function getSourceUrl(): ?string
    {
        return $this->sourceUrl;
    }

    public function setSourceUrl(?string $sourceUrl): static
    {
        $this->sourceUrl = $sourceUrl;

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

    // A planche dated ahead, which its page announces and a release alert is offered on. Unlike a book, an undated planche is a draft its page answers 404 for, not one still to come
    public function isToBePublished(): bool
    {
        return null !== $this->published && $this->published->format('Ymd') > new \DateTimeImmutable()->format('Ymd');
    }

    // Whether the site still shows it regardless of date, mirroring publishedQueryBuilder() for PHP checks
    public function isShownInCatalog(): bool
    {
        return !$this->isDeleted()
            && !$this->isHidden()
            && (null === $this->serie || !$this->serie->isHidden());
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

    /** @return Collection<int, StripMedia> */
    public function getMedias(): Collection
    {
        return $this->medias;
    }

    // The medias playing one role, in the order they are shown - what the page reads to tell the panels from the page they were cut from (see StripMediaKind and Strip:Medias).
    /** @return Collection<int, StripMedia> */
    public function getMediasByKind(string $kind): Collection
    {
        return $this->medias->filter(
            static fn (StripMedia $media): bool => $kind === $media->getKind()
        );
    }

    // Listing image chosen by role, not rank, in a different order from getShareMedia() which prefers the whole page
    public function getThumbnailMedia(): ?StripMedia
    {
        foreach ([StripMediaKind::Thumbnail->value, StripMediaKind::Card->value] as $kind) {
            $media = $this->getMediasByKind($kind)->first();

            if ($media instanceof StripMedia) {
                return $media;
            }
        }

        $media = $this->medias->first();

        return $media instanceof StripMedia ? $media : null;
    }

    // Share image: the whole page for drawings, the square card for texts, else the first media
    public function getShareMedia(): ?StripMedia
    {
        foreach ([StripMediaKind::Page->value, StripMediaKind::Card->value] as $kind) {
            $media = $this->getMediasByKind($kind)->first();

            if ($media instanceof StripMedia) {
                return $media;
            }
        }

        $media = $this->medias->first();

        return $media instanceof StripMedia ? $media : null;
    }

    // One view and adder per role for back-office fields, each adder setting its role and delegating to addMedia()

    /** @return Collection<int, StripMedia> */
    public function getPageMedias(): Collection
    {
        return $this->getMediasByKind(StripMediaKind::Page->value);
    }

    public function addPageMedia(StripMedia $media): static
    {
        return $this->addMedia($media->setKind(StripMediaKind::Page->value));
    }

    public function removePageMedia(StripMedia $media): static
    {
        return $this->removeMedia($media);
    }

    /** @return Collection<int, StripMedia> */
    public function getCaseMedias(): Collection
    {
        return $this->getMediasByKind(StripMediaKind::Panel->value);
    }

    public function addCaseMedia(StripMedia $media): static
    {
        return $this->addMedia($media->setKind(StripMediaKind::Panel->value));
    }

    public function removeCaseMedia(StripMedia $media): static
    {
        return $this->removeMedia($media);
    }

    // Medias not claimed by the three collections, including roleless imports, cards and thumbnails, else editable nowhere
    /** @return Collection<int, StripMedia> */
    public function getOtherMedias(): Collection
    {
        return $this->medias->filter(
            static fn (StripMedia $media): bool => !in_array((string) $media->getKind(), self::OWN_COLLECTION_KINDS, true)
        );
    }

    public function addOtherMedia(StripMedia $media): static
    {
        return $this->addMedia($media);
    }

    public function removeOtherMedia(StripMedia $media): static
    {
        return $this->removeMedia($media);
    }

    public function addMedia(StripMedia $media): static
    {
        if (!$this->medias->contains($media)) {
            $this->medias->add($media);
            $media->setStrip($this);
        }

        return $this;
    }

    public function removeMedia(StripMedia $media): static
    {
        if ($this->medias->removeElement($media)) {
            if ($media->getStrip() === $this) {
                $media->setStrip(null);
            }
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
