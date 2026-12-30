<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Form\Block;

use c975L\UiBundle\Form\Block\AbstractBlockType;
use c975L\UiBundle\Form\Block\HasAnchorFieldTrait;
use c975L\UiBundle\Form\Block\HasBackgroundFieldTrait;
use c975L\UiBundle\Form\TrixEditorType;
use c975L\UiBundle\Service\BlockAnchorSlugger;
use c975L\UiBundle\Validator\SafeUrl;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// Shared listing head (anchor, eyebrow, title, paragraph, flat), built in so head and grid move and translate together
abstract class AbstractBookListingBlockType extends AbstractBlockType
{
    use HasAnchorFieldTrait;
    use HasBackgroundFieldTrait;

    protected const string TRANSLATION_DOMAIN = 'book';

    public function __construct(
        private readonly BlockAnchorSlugger $anchorSlugger,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addAnchorField($builder, $this->anchorSlugger);

        $builder
            ->add('eyebrow', TextType::class, [
                'label' => 'label.block_eyebrow',
                'required' => false,
            ])
            // Optional, like the eyebrow above it: a listing typed with neither renders as a bare grid of covers, which is what every page composed before these fields existed shows
            ->add('title', TextType::class, [
                'label' => 'label.block_title',
                'required' => false,
            ])
            ->add('content', TrixEditorType::class, [
                'label' => 'label.block_content',
                'required' => false,
            ])
            // The link closing the head, against its far edge - what a listing showing a cut of a catalog points at its whole. Both needed, either alone printing a broken link
            ->add('linkLabel', TextType::class, [
                'label' => 'label.block_link_label',
                'required' => false,
            ])
            ->add('linkUrl', TextType::class, [
                'label' => 'label.block_link_url',
                'help' => 'label.block_link_url_help',
                'required' => false,
                'constraints' => [new SafeUrl()],
            ])
        ;

        $this->addBackgroundField($builder);
    }

    // The rows a listing draws, and how it picks them - added by the kinds having a whole catalog to cut into, not by the one pointing at a single serie
    protected function addSelectionFields(FormBuilderInterface $builder, string $maxLabel): void
    {
        $builder
            ->add('max', IntegerType::class, [
                'label' => $maxLabel,
                'required' => false,
                'attr' => ['min' => 1],
            ])
            // Only with a maximum, picking which rows to keep, the block skipping its cache so each render redraws
            ->add('random', CheckboxType::class, [
                'label' => 'label.block_random',
                'help' => 'label.block_random_help',
                'required' => false,
            ])
        ;
    }

    // The card closing the grid, the one leading to the whole catalog - only for the listings a page of their own answers to
    protected function addDisplayMoreField(FormBuilderInterface $builder, string $label): void
    {
        $builder->add('displayMore', CheckboxType::class, [
            'label' => $label,
            'required' => false,
        ]);
    }
}
