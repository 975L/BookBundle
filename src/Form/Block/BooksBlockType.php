<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Form\Block;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// The data sub-form of the "book_books" kind - the head it shares with every other listing is in AbstractBookListingBlockType
class BooksBlockType extends AbstractBookListingBlockType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        // Restricts the listing to a category by slug since block data is JSON without entities, empty meaning the whole catalog
        $builder
            ->add('categorySlug', TextType::class, [
                'label' => 'label.block_category_slug',
                'help' => 'label.block_category_slug_help',
                'required' => false,
            ])
        ;

        // Phone layout of covers, stacked grid or horizontal rail, identical from two columns up
        $builder
            ->add('variant', ChoiceType::class, [
                'label' => 'label.block_books_variant',
                'help' => 'label.block_books_variant_help',
                'required' => false,
                'choices' => [
                    'label.block_books_variant_grid' => '',
                    'label.block_books_variant_rail' => 'rail',
                ],
                // No placeholder: the stored empty value is the grid itself, not the absence of a choice
                'placeholder' => false,
            ])
        ;

        $this->addSelectionFields($builder, 'label.block_max_books');
        $this->addDisplayMoreField($builder, 'label.block_display_more_books');
    }
}
