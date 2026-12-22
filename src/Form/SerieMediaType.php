<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Form;

use c975L\BookBundle\Entity\SerieMedia;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Vich\UploaderBundle\Form\Type\VichFileType;
use Vich\UploaderBundle\Form\Type\VichImageType;

class SerieMediaType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('position', HiddenType::class, [
                'attr' => ['class' => 'ui-sort-position'],
            ])

            // A PDF for the flyer, an image for every other kind: a plain file field then, VichImageType having no thumbnail to show for it
            ->add('file', $options['pdf'] ? VichFileType::class : VichImageType::class, [
                'label' => 'label.media',
                'required' => false,
                'allow_delete' => true,
                'download_uri' => true,
                // The flyer's link reads its file's name: Vich's own label would go untranslated, the form speaking the "book" domain
                ...($options['pdf'] ? ['download_label' => static fn (SerieMedia $media): array => ['download_label' => basename((string) $media->getName()), 'download_label_translation_domain' => false]] : []),
                'asset_helper' => true,
                'constraints' => [
                    $options['pdf']
                        ? new File(maxSize: '100M', extensions: ['pdf' => 'application/pdf'])
                        : new File(maxSize: '100M', mimeTypes: SerieMedia::IMAGE_UPLOAD_TYPES),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SerieMedia::class,
            'translation_domain' => 'book',
            'pdf' => false,
        ]);
        $resolver->setAllowedTypes('pdf', 'bool');
    }
}
