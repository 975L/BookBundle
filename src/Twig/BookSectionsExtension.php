<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Twig;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookPrintable;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\CharacterMedia;
use c975L\BookBundle\Entity\Media;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Service\BookCustomizationRegistry;
use c975L\UiBundle\Registry\PageSectionRegistry;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFunction;

// Sections the page actually holds, used by hero and render so no button targets a missing one
class BookSectionsExtension
{
    // Sections the bundle prints, plus hero and summary, "edition" and "serie" listed so old declarations open no ghost card
    private const array OWN_KEYS = [
        'hero',
        'resume',
        'pages',
        'apercu',
        'crowdfunding',
        'shops',
        'podcasts',
        'presse',
        'marketing',
        'printables',
        'informations',
        'edition',
        'serie',
    ];

    public function __construct(
        private readonly BookCustomizationRegistry $customizationRegistry,
        private readonly TranslatorInterface $translator,
        private readonly PageSectionRegistry $pageSectionRegistry = new PageSectionRegistry([]),
    ) {
    }

    // Named in the language the page is read in, handed by the template (see book_ui_locale()), the book's own for want of one
    /**
     * @return array<int, array<string, mixed>>
     */
    #[AsTwigFunction('book_sections')]
    public function book(Book $book, ?string $locale = null): array
    {
        $locale ??= $book->getLanguage();
        $shops = $book->getPublished() instanceof \DateTimeInterface && $book->getPublished()->format('Ymd') <= date('Ymd');

        // Gestures follow the hero order (read, listen, watch, buy), so the blue button leads lower than the others
        $sections = array_merge(
            // The summary is no section: it is the sentence the book opens on, printed under the hero by the page itself (Book:Resume) - with no title and no anchor, it has nothing to do in the table of contents
            $this->sections([
                // The pages the book shows (Book::getPages()), once it is out as the component prints them
                'pages' => ['label.read', !$book->isToBePublished() && !$book->getPages()->isEmpty()],
                // Where the book is listened to: the recording itself once the book is out, as much as the platforms carrying it, the card holding both
                'podcasts' => ['label.podcasts', (!$book->isToBePublished() && [] !== self::audioMedias($book)) || [] !== $this->customizationRegistry->getLinksOf($book, 'audio') || [] !== $this->customizationRegistry->getLinksOf($book, 'podcast')],
                // The videos the book holds as files, and the platforms it is watched on - one card, the way the stores and the podcast apps share theirs, printed once the book is out
                'apercu' => ['label.watch', !$book->isToBePublished() && (!$book->getVideos()->isEmpty() || [] !== $this->customizationRegistry->getLinksOf($book, 'video'))],
            ], $locale),
            $this->sections([
                // Where a book not yet paid for is helped along, which comes before where a book already out is bought
                'crowdfunding' => ['label.crowdfunding', '' !== (string) $book->getCrowdfunding()],
                // A free book is obtained rather than bought: same section, its name and its sentence saying so (see Book::isFree())
                'shops' => [$book->isFree() ? 'label.get_free' : 'label.buy', $shops && [] !== $this->customizationRegistry->getLinksOf($book, 'epub')],
                'presse' => ['label.presse', !$book->getPresses()->isEmpty()],
                'marketing' => ['label.marketing', !$book->getMarketings()->isEmpty()],
                // Right before the informations: what a reader takes away once the book is read, the informations closing the page - nothing to take away from a book not out yet
                'printables' => ['label.printables', !$book->isToBePublished() && [] !== $book->getPublishedPrintables()],
                // Always: a book with no field filled in still says when it comes out and who wrote it
                'informations' => ['label.informations', true],
            ], $locale),
        );

        return $this->withPageSections($this->laidOut($sections, $locale), $book, $locale);
    }

    // Inserts sections from other bundles or the site after the one named, else at the end, skipping duplicate or reserved keys
    /**
     * @param array<int, array<string, mixed>> $sections
     *
     * @return array<int, array<string, mixed>>
     */
    private function withPageSections(array $sections, Book $book, ?string $locale): array
    {
        foreach ($this->pageSectionRegistry->sectionsFor('book', $book, (string) $locale) as $added) {
            $keys = array_column($sections, 'key');
            if (\in_array($added->key, $keys, true) || \in_array($added->key, self::OWN_KEYS, true)) {
                continue;
            }
            $position = null === $added->after ? false : array_search($added->after, $keys, true);
            array_splice($sections, false === $position ? \count($sections) : (int) $position + 1, 0, [[
                'key' => $added->key,
                'anchor' => $added->anchor ?? $added->key,
                'label' => $added->label,
                'intro' => (string) $added->intro,
                'template' => $added->template,
                'context' => $added->context,
                'offered' => $added->offered,
                'cache' => $added->cacheable,
            ]]);
        }

        return $sections;
    }

    // Lays the site's section layout over the bundle's, unchanged when nothing is declared
    /**
     * @param array<int, array<string, mixed>> $sections
     *
     * @return array<int, array<string, mixed>>
     */
    private function laidOut(array $sections, ?string $locale): array
    {
        $declared = $this->customizationRegistry->getSections();

        if ([] === $declared) {
            return $sections;
        }

        $order = array_keys($declared);
        $laidOut = [];

        foreach ($sections as $position => $section) {
            $own = $declared[$section['key']] ?? [];
            $rank = array_search($section['key'], $order, true);

            // A section the site says nothing about comes after the ones it placed, in the order this bundle lays them out
            $laidOut[] = [false === $rank ? \count($order) : $rank, $position, $this->dressed($section, $own, $locale)];
        }

        foreach ($this->declaredOwn($declared, $locale) as $rank => $section) {
            // Before the bundle's own sections of the same rank, there being none: a rank belongs to one key, and the site placed this one itself
            $laidOut[] = [$rank, -1, $section];
        }

        usort($laidOut, static fn (array $left, array $right): int => [$left[0], $left[1]] <=> [$right[0], $right[1]]);

        return array_column($laidOut, 2);
    }

    // Site-only sections, opened only when they declare a "template", else the card would be titled and empty
    /**
     * @param array<string, array<string, mixed>> $declared
     *
     * @return array<int, array<string, mixed>> rank => section
     */
    private function declaredOwn(array $declared, ?string $locale): array
    {
        $own = [];

        foreach (array_keys($declared) as $rank => $key) {
            if (\in_array($key, self::OWN_KEYS, true) || '' === (string) ($declared[$key]['template'] ?? '')) {
                continue;
            }

            $own[$rank] = $this->dressed(['key' => $key, 'anchor' => $key, 'label' => ''], $declared[$key], $locale);
        }

        return $own;
    }

    // The anchor and the label are translation keys as much as plain words: an untranslated one comes back as it stands, which is what lets a site hand over "Boutiques" as readily as "label.buy"
    /**
     * @param array<string, mixed> $section
     * @param array<string, mixed> $own
     *
     * @return array<string, mixed>
     */
    private function dressed(array $section, array $own, ?string $locale): array
    {
        $domain = \is_string($own['domain'] ?? null) ? $own['domain'] : 'book';

        foreach (['anchor', 'label', 'intro'] as $name) {
            if (\is_string($own[$name] ?? null) && '' !== $own[$name]) {
                $section[$name] = $this->translator->trans($own[$name], [], $domain, $locale);
            }
        }

        // "form" sets the card shape and "cache" false keeps all sections out of the cache
        foreach (['icon', 'animation', 'template', 'form', 'cache'] as $name) {
            if (isset($own[$name]) && [] !== $own[$name] && '' !== $own[$name]) {
                $section[$name] = $own[$name];
            }
        }

        return $section;
    }

    // Fragment declared for any page part, sections or hero, empty string when none so templates need no extra guard
    #[AsTwigFunction('book_section_template')]
    public function sectionTemplate(string $key): string
    {
        $declared = $this->customizationRegistry->getSections()[$key] ?? [];

        return \is_string($declared['template'] ?? null) ? $declared['template'] : '';
    }

    // The anchor a section is reached at, which the site may rename (see BookCustomizationProviderInterface::getSections()): what a link from outside the page has to aim at
    #[AsTwigFunction('book_section_anchor')]
    public function sectionAnchor(string $key, ?string $locale = null): string
    {
        $declared = $this->customizationRegistry->getSections()[$key] ?? [];
        $anchor = \is_string($declared['anchor'] ?? null) && '' !== $declared['anchor'] ? $declared['anchor'] : $key;

        return $this->translator->trans($anchor, [], \is_string($declared['domain'] ?? null) ? $declared['domain'] : 'book', $locale);
    }

    // Today's printable documents grouped by level, unknown levels last so removing a level hides nothing
    /** @return list<array{label: string, printables: list<BookPrintable>}> */
    #[AsTwigFunction('book_printables_by_kind')]
    public function printablesByKind(Book $book, ?string $locale = null): array
    {
        $locale ??= $book->getLanguage();
        $kinds = $this->customizationRegistry->getPrintableKinds();
        $groups = array_fill_keys(array_keys($kinds), []);
        $unfiled = [];

        foreach ($book->getPublishedPrintables() as $printable) {
            if (isset($groups[(string) $printable->getKind()])) {
                $groups[(string) $printable->getKind()][] = $printable;
            } else {
                $unfiled[] = $printable;
            }
        }

        $printed = [];
        foreach ($groups as $kind => $printables) {
            if ([] !== $printables) {
                $printed[] = ['label' => $this->translator->trans($kinds[$kind], [], 'book', $locale), 'printables' => $printables];
            }
        }

        return [] === $unfiled ? $printed : [...$printed, ['label' => '', 'printables' => $unfiled]];
    }

    // Whatever the book is listened to as
    /**
     * @return list<Media>
     */
    #[AsTwigFunction('book_audio_medias')]
    public static function audioMedias(Book $book): array
    {
        return array_values(array_filter(
            $book->getMedias()->toArray(),
            static fn (Media $media): bool => str_starts_with($media->getMimeType(), 'audio/')
        ));
    }

    // The books holding a recording: what the listening pages list, and their JSON with them (see ListenJsonController::index())
    /**
     * @param Book[] $books
     *
     * @return list<Book>
     */
    public static function withAudio(array $books): array
    {
        return array_values(array_filter($books, static fn (Book $book): bool => [] !== self::audioMedias($book)));
    }

    // The files of a given kind, whatever version carries them - which book_media() does not do, reading only those of the book itself
    /**
     * @return list<Media>
     */
    #[AsTwigFunction('book_medias_of_kind')]
    public static function mediasOfKind(Book $book, string ...$kinds): array
    {
        return array_values(array_filter(
            $book->getMedias()->toArray(),
            static fn (Media $media): bool => \in_array((string) $media->getKind(), $kinds, true)
        ));
    }

    // A book's named image (cover, cover_back, background), null if absent so the page can fall back
    #[AsTwigFunction('book_media')]
    public static function media(Book $book, string $kind): ?Media
    {
        return $book->mediasOfKind($kind)->first() ?: null;
    }

    // Images standing for something else, none of which may stand in for a missing cover
    private const array NOT_A_COVER = ['cover_back', 'background', 'video_cover'];

    // Book image: cover, else first image file, else another version's image, to avoid printing an mp4 or "no cover"
    #[AsTwigFunction('book_cover')]
    public static function cover(Book $book): ?Media
    {
        $cover = self::ownCover($book);
        if ($cover instanceof Media) {
            return $cover;
        }

        foreach (BookVersionExtension::versions($book) as $version) {
            $cover = self::ownCover($version);
            if ($cover instanceof Media) {
                return $cover;
            }
        }

        return null;
    }

    // Its fourth cover, borrowed like the cover from another version of the same text for want of one of its own: the newly illustrated version would otherwise show a borrowed front and no back
    #[AsTwigFunction('book_back_cover')]
    public static function backCover(Book $book): ?Media
    {
        foreach ([$book, ...BookVersionExtension::versions($book)] as $version) {
            $backCover = $version->getBackCovers()->first();
            if ($backCover instanceof Media) {
                return $backCover;
            }
        }

        return null;
    }

    // What the book carries itself, borrowing nothing from anyone
    private static function ownCover(Book $book): ?Media
    {
        $candidates = $book->getCoverCandidates();

        return array_find($candidates, static fn (Media $media): bool => 'cover' === $media->getKind())
            ?? array_find($candidates, static fn (Media $media): bool => str_starts_with($media->getMimeType(), 'image/') && !\in_array((string) $media->getKind(), self::NOT_A_COVER, true));
    }

    // Whether the characters section adds anything to the chips, only when a face or presentation exists
    private function hasPresentedCharacters(Serie $serie): bool
    {
        // The text first, carried by the row the character was loaded with, where the face costs a query per character
        return $serie->getCharacters()->exists(
            static fn (int $key, Character $character): bool => '' !== (string) $character->getPresentation() || $character->getMedia() instanceof CharacterMedia
        );
    }

    // Named in the language the page is read in, as a book's are
    /**
     * @return array<int, array{anchor: string, label: string}>
     */
    #[AsTwigFunction('serie_sections')]
    public function serie(Serie $serie, ?string $locale = null): array
    {
        // Planches form their own section, listed whole and grown on scroll, the summary being no section
        return $this->sections([
            // Above what the serie holds and not below it: a serie opens on who peoples it, and that presentation is read before the hundred planches it explains
            'characters' => ['label.characters_section', $this->hasPresentedCharacters($serie)],
            'books' => ['label.serie_books', [] !== $serie->getShownBooks()],
            'strips' => ['label.strips', !$serie->getStrips()->isEmpty()],
        ], $locale ?? $serie->getLanguage());
    }

    /**
     * @param array<string, array{0: string, 1: bool}> $candidates
     *
     * @return array<int, array{anchor: string, label: string}>
     */
    private function sections(array $candidates, ?string $locale): array
    {
        $sections = [];

        foreach ($candidates as $anchor => [$key, $isPresent]) {
            if ($isPresent) {
                // The key is what the section is named by everywhere else - the site's declaration, the pencil's map of fields - where the anchor is only what the page writes as an id, and the site may rename it
                $section = ['key' => $anchor, 'anchor' => $anchor, 'label' => $this->translator->trans($key, [], 'book', $locale)];
                $intro = $this->intro($key, $locale);

                if ('' !== $intro) {
                    $section['intro'] = $intro;
                }

                $sections[] = $section;
            }
        }

        return $sections;
    }

    // Section intro sentence, translated from the label's key, a key returned as is meaning there is none
    private function intro(string $label, ?string $locale): string
    {
        $key = $label . '-intro';
        $intro = $this->translator->trans($key, [], 'book', $locale);

        return $intro === $key ? '' : $intro;
    }
}
