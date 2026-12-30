<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Form;

use c975L\BookBundle\Entity\Media;
use Symfony\Component\Form\Event\PreSetDataEvent;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Validator\Constraints\File;
use Vich\UploaderBundle\Form\Type\VichFileType;
use Vich\UploaderBundle\Form\Type\VichImageType;

// File field for mixed media rows, images using VichImageType so thumbnail and media-preview.js work
trait MediaFileFieldTrait
{
    // Hidden unmapped row id read by ea-sortable.js to post row moves, without which drag and drop reverts
    private function addIdField(FormBuilderInterface $builder): void
    {
        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (PreSetDataEvent $event): void {
            $media = $event->getData();

            // A row just added holds no id yet: it stays out of the mechanism until it is saved
            if (!$media instanceof Media || null === $media->getId()) {
                return;
            }

            $event->getForm()->add('id', HiddenType::class, [
                'mapped' => false,
                'data' => (string) $media->getId(),
            ]);
        });
    }

    private function addFileField(FormBuilderInterface $builder, string $label): void
    {
        // Placeholder replaced below, added first so "file" keeps its declared position
        $builder->add('file', VichFileType::class, $this->fileOptions($label));

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (PreSetDataEvent $event) use ($label): void {
            $media = $event->getData();

            // A row just added holds no file yet, so nothing says it will be an image: it is served the plain file field, and shows its thumbnail once saved
            $isImage = $media instanceof Media && str_starts_with($media->getMimeType(), 'image/');

            $event->getForm()->add('file', $isImage ? VichImageType::class : VichFileType::class, $this->fileOptions($label));
        });
    }

    /** @return array<string, mixed> */
    private function fileOptions(string $label): array
    {
        return [
            'label' => $label,
            'required' => false,
            'allow_delete' => true,
            'download_uri' => true,
            'asset_helper' => true,
            'constraints' => [
                new File(maxSize: '100M', extensions: array_fill_keys(Media::FILE_UPLOAD_EXTENSIONS, Media::FILE_UPLOAD_TYPES)),
            ],
        ];
    }
}
