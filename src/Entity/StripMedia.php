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
use c975L\UiBundle\Contract\VichMultiSizeImageInterface;
use Doctrine\ORM\Mapping as ORM;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[ORM\Entity]
#[Vich\Uploadable]
class StripMedia extends Media implements VichMediaNamableInterface, VichMultiSizeImageInterface
{
    // The three sizes left on disk by upload, highres capped at the source width
    public const int MEDIUM_WIDTH = 600;
    public const int HIGHRES_WIDTH = 1600;
    public const int THUMBNAIL_SIZE = 300;

    #[ORM\ManyToOne(targetEntity: Strip::class, inversedBy: 'medias')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Strip $strip = null;

    public function getStrip(): ?Strip
    {
        return $this->strip;
    }

    public function setStrip(?Strip $strip): static
    {
        $this->strip = $strip;

        return $this;
    }

    // The kind only counts where a planche tells several apart: without it the path would open on a dash, which the file would then carry for good
    public function getVichMediaPath(): string
    {
        $kind = (string) $this->getKind();

        return self::MEDIA_DIRECTORY . '/strips/' . ('' !== $kind ? $kind . '-' : '') . ($this->strip?->getSlug() ?? 'temp');
    }

    public function getImageWidth(): int
    {
        return self::MEDIUM_WIDTH;
    }

    public function getThumbnailSize(): int
    {
        return self::THUMBNAIL_SIZE;
    }

    public function getHighresWidth(): int
    {
        return self::HIGHRES_WIDTH;
    }

    // Named like the highres (see Media::getHighresFilename()), null for a media carrying no file
    public function getThumbnailFilename(): ?string
    {
        $name = $this->getName();

        return null === $name ? null : self::derivedFilename($name, '-thumb');
    }
}
