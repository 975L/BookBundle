<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Entity;

use c975L\UiBundle\Contract\VichMediaNamableInterface;
use c975L\UiBundle\Contract\VichPrivateFileInterface;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

// A file of an edition (EPUB, PDF, MP3, covers), kept outside public/ since buyers pay for it, the shop getting a copy
#[ORM\Entity]
#[Vich\Uploadable]
class BookEditionFile extends Media implements VichPrivateFileInterface, VichMediaNamableInterface
{
    #[ORM\ManyToOne(targetEntity: BookEdition::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?BookEdition $edition = null;

    // Shop price of this file, tax included, in cents, distinct from the edition price the ONIX announces
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $price = null;

    // An EPUB whose pages are read aloud along their text (media overlays) - what the shop tells the buyer, who can turn the voice off in the reader
    #[ORM\Column(options: ['default' => false])]
    private bool $readAloud = false;

    public function getEdition(): ?BookEdition
    {
        return $this->edition;
    }

    public function setEdition(?BookEdition $edition): static
    {
        $this->edition = $edition;

        return $this;
    }

    public function getPrice(): ?int
    {
        return $this->price;
    }

    public function setPrice(?int $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function isReadAloud(): bool
    {
        return $this->readAloud;
    }

    public function setReadAloud(bool $readAloud): static
    {
        $this->readAloud = $readAloud;

        return $this;
    }

    // The book the file belongs to, which the files' health check links the row back to (see BookFilesHealthCheckProvider)
    public function getBook(): ?Book
    {
        return $this->edition?->getBook();
    }

    public function getPrivateDirectory(): string
    {
        return 'private';
    }

    public function getVichMediaPath(): string
    {
        return self::MEDIA_DIRECTORY . '/editions/' . ($this->getBook()?->getSlug() ?? 'temp') . '-' . ($this->getKind() ?? 'file');
    }
}
