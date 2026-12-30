<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Twig;

use c975L\BookBundle\Entity\Media;
use c975L\BookBundle\Entity\StripMedia;
use c975L\UiBundle\Service\ImageDimensionsReader;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Twig\Attribute\AsTwigFunction;

// Highres filename checked on disk, since older uploads have none and would 404
class BookHighresExtension
{
    public function __construct(
        private readonly ParameterBagInterface $parameterBag,
        private readonly ImageDimensionsReader $imageDimensionsReader,
    ) {
    }

    // Highres path for zoom, null when missing or no wider than the stored file
    public function highres(?Media $media): ?string
    {
        $filename = $media?->getHighresFilename();
        if (null === $filename) {
            return null;
        }

        $dimensions = $this->imageDimensionsReader->read($this->parameterBag->get('kernel.project_dir') . '/public/' . $filename);

        return null !== $dimensions && $dimensions['width'] > $media->getImageWidth() ? $filename : null;
    }

    #[AsTwigFunction('strip_highres')]
    public function stripHighres(?StripMedia $media): ?string
    {
        return $this->highres($media);
    }
}
