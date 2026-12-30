<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Twig;

use c975L\BookBundle\Controller\Management\BookCategoryCrudController;
use c975L\BookBundle\Controller\Management\BookCrudController;
use c975L\BookBundle\Controller\Management\CharacterCrudController;
use c975L\BookBundle\Controller\Management\ContributorCrudController;
use c975L\BookBundle\Controller\Management\SerieCrudController;
use c975L\BookBundle\Controller\Management\StripCrudController;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Service\BookCustomizationRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

// Maps page sections to their edit fields for the hover pencil, "focusField" opening the right tab and field
class BookEditUrlExtension
{
    // Section anchor to form property, unlisted anchors getting no pencil
    private const array BOOK_FIELDS = [
        'hero' => 'title',
        'resume' => 'summary',
        'apercu' => 'videos',
        'pages' => 'pages',
        'editions' => 'editions',
        'shops' => 'buyLinks',
        'podcasts' => 'listenLinks',
        'crowdfunding' => 'crowdfunding',
        'presse' => 'presses',
        'marketing' => 'marketings',
        'printables' => 'printables',
        'informations' => 'published',
    ];

    private const array SERIE_FIELDS = [
        'hero' => 'title',
        'resume' => 'summary',
        'characters' => 'characters',
    ];

    // A person page's works are edited on each book, so they get no pencil
    private const array CONTRIBUTOR_FIELDS = [
        'hero' => 'name',
        'shops' => 'links',
    ];

    private const array STRIP_FIELDS = [
        'hero' => 'title',
        // Panels and page open their own collections, "medias" opening the gallery of planches without roles
        'medias' => 'medias',
        'cases' => 'caseMedias',
        'page' => 'pageMedias',
        'summary' => 'summary',
        'characters' => 'characters',
        'sourceUrl' => 'sourceUrl',
    ];

    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly BookCustomizationRegistry $customizationRegistry,
    ) {
    }

    /** @return array<string, string> */
    #[AsTwigFunction('book_edit_urls')]
    public function book(Book $book): array
    {
        return $this->urls(BookCrudController::class, $book->getId(), array_merge(self::BOOK_FIELDS, $this->declaredFields()));
    }

    // Field a site section is written in, giving it a pencil like the bundle's own, often "data"
    /** @return array<string, string> */
    private function declaredFields(): array
    {
        $fields = [];

        foreach ($this->customizationRegistry->getSections() as $key => $declaration) {
            if (\is_string($declaration['field'] ?? null) && '' !== $declaration['field']) {
                $fields[$key] = $declaration['field'];
            }
        }

        return $fields;
    }

    /** @return array<string, string> */
    #[AsTwigFunction('serie_edit_urls')]
    public function serie(Serie $serie): array
    {
        return $this->urls(SerieCrudController::class, $serie->getId(), self::SERIE_FIELDS);
    }

    /** @return array<string, string> */
    #[AsTwigFunction('contributor_edit_urls')]
    public function contributor(Contributor $contributor): array
    {
        return $this->urls(ContributorCrudController::class, $contributor->getId(), self::CONTRIBUTOR_FIELDS);
    }

    /** @return array<string, string> */
    #[AsTwigFunction('strip_edit_urls')]
    public function strip(Strip $strip): array
    {
        return $this->urls(StripCrudController::class, $strip->getId(), self::STRIP_FIELDS);
    }

    // The whole screen rather than one of its fields: a card in a listing stands for the row entire, where a section of its own page stands for the field it is printed from
    #[AsTwigFunction('strip_edit_url')]
    public function stripEditUrl(Strip $strip): ?string
    {
        return $this->editUrl(StripCrudController::class, $strip->getId());
    }

    // The same, for the card a book is reached by
    #[AsTwigFunction('book_edit_url')]
    public function bookEditUrl(Book $book): ?string
    {
        return $this->editUrl(BookCrudController::class, $book->getId());
    }

    // And for a serie's, which its own screen edits whole: a serie has no page cut into sections, it has a summary and the books it holds
    #[AsTwigFunction('serie_edit_url')]
    public function serieEditUrl(Serie $serie): ?string
    {
        return $this->editUrl(SerieCrudController::class, $serie->getId());
    }

    // And for a category's, which its own screen edits whole: a category has no page cut into sections, it has a summary and the books it holds
    #[AsTwigFunction('book_category_edit_url')]
    public function categoryEditUrl(BookCategory $category): ?string
    {
        return $this->editUrl(BookCategoryCrudController::class, $category->getId());
    }

    // And for the card a person is reached by, which their own screen edits whole
    #[AsTwigFunction('contributor_edit_url')]
    public function contributorEditUrl(Contributor $contributor): ?string
    {
        return $this->editUrl(ContributorCrudController::class, $contributor->getId());
    }

    // One character's own screen, which is what the pencil over their portrait leads to (see Serie:Characters)
    #[AsTwigFunction('character_edit_url')]
    public function characterEditUrl(Character $character): ?string
    {
        return $this->editUrl(CharacterCrudController::class, $character->getId());
    }

    private function editUrl(string $crudControllerFqcn, ?int $entityId): ?string
    {
        // A row with no id has no screen to point at - an in-memory one, a fixture preview
        if (null === $entityId) {
            return null;
        }

        // Swallowed for the same reason as urls() below
        try {
            return $this->adminUrlGenerator
                ->unsetAll()
                ->setController($crudControllerFqcn)
                ->setAction(Action::EDIT)
                ->setEntityId($entityId)
                ->generateUrl()
            ;
        } catch (\Throwable) {
            return null;
        }
    }

    // Swallows URL generation errors, which occur when the admin route cache is emptied, to avoid 500ing editors' pages
    /**
     * @param array<string, string> $fields
     *
     * @return array<string, string>
     */
    private function urls(string $crudControllerFqcn, ?int $entityId, array $fields): array
    {
        if (null === $entityId) {
            return [];
        }

        $urls = [];

        try {
            foreach ($fields as $anchor => $field) {
                $urls[$anchor] = $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController($crudControllerFqcn)
                    ->setAction(Action::EDIT)
                    ->setEntityId($entityId)
                    ->set('focusField', $field)
                    ->generateUrl()
                ;
            }
        } catch (\Throwable) {
            return [];
        }

        return $urls;
    }
}
