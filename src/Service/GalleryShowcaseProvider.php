<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Entity\BookMedia;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\SerieMedia;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Entity\StripMedia;
use c975L\UiBundle\Contract\GalleryShowcaseProviderInterface;
use c975L\UiBundle\Registry\PlaceholderMediaRegistry;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

// Shows all 5 of BookBundle's block kinds in a block gallery/showcase (see UiBundle's GalleryShowcaseRegistry, consumed by the public block showcase). None fit BlockFixtureProviderInterface: their templates all resolve real content live via book_block_*() (BookBlockExtension), querying Book/Serie/Strip straight from the database. Rendered here instead, directly against the same underlying components with in-memory (never persisted) sample entities, bypassing those queries.
class GalleryShowcaseProvider implements GalleryShowcaseProviderInterface
{
    public function __construct(
        private readonly Environment $twig,
        private readonly TranslatorInterface $translator,
        private readonly PlaceholderMediaRegistry $placeholderMediaRegistry,
        private readonly BookSampleCatalog $catalog,
    ) {
    }

    public function getShowcases(): array
    {
        return [
            $this->translator->trans('label.gallery_showcase_book_series', [], 'book') => [
                'description' => $this->translator->trans('label.gallery_showcase_book_series_description', [], 'book'),
                'kind' => 'book_series',
                // Keyed by the label the showcase prints under each panel, not by the stored value: the interface reads that key as a name (see GalleryShowcaseProviderInterface), and the three are already written in every locale, the form choosing among them
                'variants' => [
                    $this->trans('label.block_series_variant_cards') => $this->seriesVariant(),
                    $this->trans('label.block_series_variant_tiles') => $this->seriesVariant('tiles'),
                    $this->trans('label.block_series_variant_thumbnails') => $this->seriesVariant('thumbnails'),
                ],
            ],
            $this->translator->trans('label.gallery_showcase_book_categories', [], 'book') => [
                'description' => $this->translator->trans('label.gallery_showcase_book_categories_description', [], 'book'),
                'kind' => 'book_categories',
                'variants' => ['' => $this->categoriesVariant()],
            ],
            $this->translator->trans('label.gallery_showcase_book_books', [], 'book') => [
                'description' => $this->translator->trans('label.gallery_showcase_book_books_description', [], 'book'),
                'kind' => 'book_books',
                'variants' => ['' => $this->booksVariant()],
            ],
            $this->translator->trans('label.gallery_showcase_book_to_be_published', [], 'book') => [
                'description' => $this->translator->trans('label.gallery_showcase_book_to_be_published_description', [], 'book'),
                'kind' => 'book_to_be_published',
                'variants' => ['' => $this->toBePublishedVariant()],
            ],
            $this->translator->trans('label.gallery_showcase_book_serie_strips', [], 'book') => [
                'description' => $this->translator->trans('label.gallery_showcase_book_serie_strips_description', [], 'book'),
                'kind' => 'book_serie_strips',
                'variants' => ['' => $this->serieStripsVariant()],
            ],
        ];
    }

    // A rail of series is read for its covers: each sample carries one, Serie/Serie.html.twig otherwise falling back on the bundle's "no-cover.webp" - which is what an app declaring no picture at all still gets. The samples are never persisted, so they carry no id: the counts the tile and vignette variants print are asked for none of them, and both show their language alone
    private function seriesVariant(string $variant = ''): string
    {
        $series = [];

        foreach ($this->catalog->getSeries() as $rank => $spec) {
            $serie = new Serie()
                ->setTitle($this->trans($spec['title']))
                ->setSlug($spec['slug'])
                // Only the tile variant prints it, and it is what shows that variant's own shape
                ->setSummary($this->trans($spec['summary']))
                ->setLanguage($this->trans(BookSampleCatalog::LANGUAGE_KEY));

            $picture = $this->picture('serie', $spec['slug'], $rank);

            if (null !== $picture) {
                $serie->addCover(new SerieMedia()->setName($picture));
            }

            $series[] = $serie;
        }

        return $this->twig->render('@c975LBook/components/Serie/Series.html.twig', [
            'series' => $series,
            // The card leading to the whole catalog belongs to the card variant alone (see Serie/Series.html.twig)
            'displayMore' => '' === $variant ? 'true' : 'false',
            'variant' => $variant,
        ]);
    }

    // No picture on these ones: a category's card is its name and the sentence under it, which is what the kind draws on a real site too (see components/Category/Category.html.twig)
    private function categoriesVariant(): string
    {
        $categories = [];

        foreach ($this->catalog->getCategories() as $spec) {
            $categories[] = new BookCategory()
                ->setTitle($this->trans($spec['title']))
                ->setSlug($spec['slug'])
                ->setSummary($this->trans($spec['summary']));
        }

        return $this->twig->render('@c975LBook/components/Category/Categories.html.twig', [
            'categories' => $categories,
            'displayMore' => 'true',
        ]);
    }

    // A cover is what a catalog shows of a book, so each sample carries one, on the same terms as a serie's
    private function booksVariant(): string
    {
        $books = [];

        // The released ones: a card of a book still to come prints "à paraître", which the next variant is for
        foreach ($this->released(true) as $rank => $spec) {
            $book = new Book()
                ->setTitle($this->trans($spec['title']))
                ->setSlug($spec['slug'])
                ->setLanguage($this->trans(BookSampleCatalog::LANGUAGE_KEY))
                ->setPublished(new \DateTimeImmutable($spec['published']));

            $books[] = $this->covered($book, $spec['slug'], $rank);
        }

        return $this->twig->render('@c975LBook/components/Book/Books.html.twig', [
            'books' => $books,
            'displayMore' => 'true',
        ]);
    }

    // "published" left null on purpose: Book/Book.html.twig reads it to display the "à paraître" wording, and the catalog holds one such book for exactly this. The same grid as the variant above, which is what the kind now draws: its heading is typed on the block and no longer written by a component of its own
    private function toBePublishedVariant(): string
    {
        $books = [];

        foreach ($this->released(false) as $rank => $spec) {
            $book = new Book()
                ->setTitle($this->trans($spec['title']))
                ->setSlug($spec['slug'])
                ->setLanguage($this->trans(BookSampleCatalog::LANGUAGE_KEY));

            $books[] = $this->covered($book, $spec['slug'], $rank);
        }

        return $this->twig->render('@c975LBook/components/Book/Books.html.twig', [
            'books' => $books,
        ]);
    }

    // A planche is read for its drawing: Strip/Card.html.twig prints no image when a strip has no media, so each sample carries the page the site declares for it (keyed "strip/<slug>", the one the seeded demo files first), failing which one of the generic pool dealt by rank, an app declaring none keeping the bare cards
    private function serieStripsVariant(): string
    {
        $strips = [];

        foreach ($this->catalog->getStrips() as $rank => $spec) {
            $strip = new Strip()
                ->setTitle($this->translator->trans(BookSampleCatalog::STRIP_TITLE_KEY, ['%number%' => $spec['number']], 'book'))
                ->setSlug($spec['slug'])
                ->setNumber($spec['number'])
                ->setPublished(new \DateTimeImmutable($spec['published']));

            $picture = $this->picture('strip', $spec['slug'], $rank);

            if (null !== $picture) {
                $strip->addMedia(new StripMedia()->setName($picture));
            }

            $strips[] = $strip;
        }

        return $this->twig->render('@c975LBook/components/Strip/Cards.html.twig', [
            'strips' => $strips,
        ]);
    }

    // book_cover() reads the kind before anything else, which addCover() is what sets - a picture posed by setName() alone would only be found by its fallback on the first image
    private function covered(Book $book, string $slug, int $rank): Book
    {
        $picture = $this->picture('book', $slug, $rank);

        if (null !== $picture) {
            $book->addCover(new BookMedia()->setName($picture));
        }

        return $book;
    }

    // The picture a sample card shows: the one the site declares for that row, keyed "book/<slug>", "serie/<slug>" or "strip/<slug>" - the keys the seeded demo reads, so showcase and demo show the same cover - failing which one of the generic pool, dealt by rank, two cards of a rail sharing a photograph reading as a bug (where BookDemoFixtureProvider deals off the slug, a stored row standing in no rail)
    private function picture(string $owner, string $slug, int $rank): ?string
    {
        $declared = $this->placeholderMediaRegistry->getImagesFor($owner . '/' . $slug);

        if ([] !== $declared) {
            return $declared[0];
        }

        $pool = $this->placeholderMediaRegistry->getImages();

        return [] === $pool ? null : $pool[$rank % \count($pool)];
    }

    // The catalog's books, out or still to come - the two the "books" and "to be published" variants each stand for.
    /** @return list<array{slug: string, title: string, summary: string, serie: string, published: ?string, creation: string, number: int, illustrated: bool, age: string}> */
    private function released(bool $out): array
    {
        return array_values(array_filter(
            $this->catalog->getBooks(),
            static fn (array $spec): bool => $out === (null !== $spec['published']),
        ));
    }

    private function trans(string $key): string
    {
        return $this->translator->trans($key, [], 'book');
    }
}
