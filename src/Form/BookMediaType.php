<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Form;

use c975L\BookBundle\Entity\BookMedia;
use c975L\BookBundle\Service\BookCustomizationRegistry;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BookMediaType extends AbstractType
{
    use MediaFileFieldTrait;

    public function __construct(private readonly BookCustomizationRegistry $customizationRegistry)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('position', HiddenType::class, [
            'attr' => ['class' => 'ui-sort-position'],
        ]);

        $this->addIdField($builder);

        // A version's files include pages, recording and flipbook, told apart by kind, the version being implied by the parent form
        $this->addFileField($builder, 'label.media');

        $kinds = $this->customizationRegistry->getMediaKinds();

        if ([] !== $kinds) {
            $builder->add('kind', ChoiceType::class, [
                'label' => 'label.media_kind',
                'required' => false,
                'choices' => array_flip($kinds),
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BookMedia::class,
            'translation_domain' => 'book',
        ]);
    }
}
