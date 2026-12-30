<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Entity;

use c975L\BookBundle\Repository\BookSettingsRepository;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Trait\HasBlocksTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// Single-row entity holding the blocks composed above the catalog index listing
#[ORM\Entity(repositoryClass: BookSettingsRepository::class)]
#[ORM\Table(name: 'book_settings')]
class BookSettings implements \Stringable, HasBlocksInterface, TranslatedRowInterface
{
    use HasBlocksTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // The catalog's own line, said once above everything the blocks compose below it - left empty, the page falls back to the sentence it has always printed there
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $intro = null;

    // Blocks above the catalog index listing, the id breaking ties between equal positions
    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'book_settings_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $blocks;

    public function __construct()
    {
        $this->blocks = new ArrayCollection();
    }

    // Never read by a visitor, the row having no name of its own: what EasyAdmin writes in its breadcrumb and its flash messages
    public function __toString(): string
    {
        return 'books';
    }

    // Translation laid over the texts below, unmapped so rendering another language never writes over the original
    /** @var array<string, string|null>|null */
    private ?array $translated = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    // The language being rendered first, the text the row was written with otherwise
    public function getIntro(): ?string
    {
        return $this->translated['intro'] ?? $this->intro;
    }

    public function setIntro(?string $intro): static
    {
        $this->intro = $intro;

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
            'intro' => $this->intro,
            default => null,
        };
    }
}
