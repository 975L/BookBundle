<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Entity;

use c975L\BookBundle\Repository\CharacterRepository;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Entity\Trait\UserTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

// A serie's characters, declared once and reused by every planche, the slug unique within a serie rather than across the site
#[ORM\Entity(repositoryClass: CharacterRepository::class)]
#[ORM\Table(name: 'book_character')]
#[ORM\UniqueConstraint(name: 'uniq_character_serie_slug', columns: ['serie_id', 'slug'])]
#[UniqueEntity(fields: ['serie', 'slug'], message: 'label.character_slug-unique')]
class Character implements \Stringable, TranslatedRowInterface
{
    use UserTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // The order they are presented in, laid by dragging them on their screen - a family is read from its eldest, not from whoever was recorded first
    #[ORM\Column(options: ['default' => 0])]
    private int $position = 0;

    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    private ?string $name = null;

    #[ORM\Column(length: 100)]
    #[Assert\Length(max: 100)]
    private ?string $slug = null;

    // What the card says of them, in the words the site wrote it - the real name, the character in a sentence, whatever the presentation carried
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $presentation = null;

    // Splits a serie's characters into several rows of cards, such as heroes and villains, empty presenting one row
    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $groupName = null;

    #[ORM\ManyToOne(targetEntity: Serie::class, inversedBy: 'characters')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Serie $serie = null;

    #[Assert\Valid]
    #[ORM\OneToMany(targetEntity: CharacterMedia::class, mappedBy: 'character', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $medias;

    #[ORM\ManyToMany(targetEntity: Strip::class, mappedBy: 'characters')]
    private Collection $strips;

    public function __construct()
    {
        $this->medias = new ArrayCollection();
        $this->strips = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->name;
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

    public function getName(): ?string
    {
        return $this->translated['name'] ?? $this->name;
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

    public function getPresentation(): ?string
    {
        return $this->translated['presentation'] ?? $this->presentation;
    }

    public function setPresentation(?string $presentation): static
    {
        $this->presentation = $presentation;

        return $this;
    }

    public function getGroupName(): ?string
    {
        return $this->groupName;
    }

    public function setGroupName(?string $groupName): static
    {
        $this->groupName = $groupName;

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

    /** @return Collection<int, CharacterMedia> */
    public function getMedias(): Collection
    {
        return $this->medias;
    }

    // The face the chips and the cards wear, or null while none is uploaded - a character then reads as their name alone, which is what every serie showed before any face existed
    public function getMedia(): ?CharacterMedia
    {
        foreach ($this->medias as $media) {
            if (null !== $media->getName()) {
                return $media;
            }
        }

        return null;
    }

    public function addMedia(CharacterMedia $media): static
    {
        if (!$this->medias->contains($media)) {
            $this->medias->add($media);
            $media->setCharacter($this);
        }

        return $this;
    }

    public function removeMedia(CharacterMedia $media): static
    {
        if ($this->medias->removeElement($media) && $media->getCharacter() === $this) {
            $media->setCharacter(null);
        }

        return $this;
    }

    /** @return Collection<int, Strip> */
    public function getStrips(): Collection
    {
        return $this->strips;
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
            'name' => $this->name,
            'presentation' => $this->presentation,
            default => null,
        };
    }
}
