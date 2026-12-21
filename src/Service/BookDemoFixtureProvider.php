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
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Entity\BookMedia;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\SerieMedia;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Entity\StripMedia;
use c975L\BookBundle\Enum\BookEditionKind;
use c975L\BookBundle\Enum\SerieKind;
use c975L\BookBundle\Enum\StripMediaKind;
use c975L\UiBundle\Contract\DemoFixtureLinkerInterface;
use c975L\UiBundle\Contract\DemoFixtureProviderInterface;
use c975L\UiBundle\Registry\PlaceholderMediaRegistry;
use c975L\UiBundle\Service\DemoFixtureMediaCopier;
use c975L\UiBundle\Service\DemoFixtureTranslator;
use Symfony\Contracts\Translation\TranslatorInterface;

// The catalog a demo site is seeded with, from the very data the block showcase renders (see BookSampleCatalog) - persisted here, where the showcase only ever builds entities it never writes
class BookDemoFixtureProvider implements DemoFixtureLinkerInterface, DemoFixtureProviderInterface
{
    // The catalogue every sample text is read from, in the language the site is written in and in each of the others
    private const string DOMAIN = 'book';

    // What each declared picture of a book is, in the order declared - "-1" the cover, "-2" the fourth cover, "-3" the backdrop its page opens on: three kinds and not three covers, a page reading them one by one (see book/display.html.twig)
    private const array KINDS = ['cover', 'cover_back', 'background'];

    // The same three read off a serie: its cover, the emblem above its title, the picture its page opens on (see Serie::addCover(), addLogo() and addBackground(), the kind telling them apart)
    private const array SERIE_KINDS = ['cover', 'logo', 'background'];

    // The public price of the demo's ebook, in cents like BookEdition::$price
    private const int EBOOK_PRICE = 499;

    // The day both series were opened, written down like the rest of the dataset rather than taken from the clock
    private const string CREATION = '2024-05-14';

    public function __construct(
        private readonly BookSampleCatalog $catalog,
        private readonly DemoFixtureTranslator $demoFixtureTranslator,
        private readonly TranslatorInterface $translator,
        private readonly PlaceholderMediaRegistry $placeholderMediaRegistry,
        private readonly DemoFixtureMediaCopier $demoFixtureMediaCopier,
    ) {
    }

    // The medias ride the ORM cascade off Book, so a reload fires VichUploader's removal listener on each and takes the file off the disk with the row; the serie is the inverse side and cascades nothing, so each book is yielded on its own, the serie first for the books to name it. A catalog with no picture is still a catalog - the card falls back on "no-cover.webp" - so nothing here needs the site to declare a media
    public function getDemoFixtures(): iterable
    {
        // The two people the demo credits, yielded before anything naming them: a book pointing at a row not yet recorded has nothing to point at
        $author = $this->contributor(BookSampleCatalog::AUTHOR, 'camille-ferrand', 1);
        $illustrator = $this->contributor(BookSampleCatalog::ILLUSTRATOR, 'noe-berthier', 2);

        yield $author;
        yield $illustrator;

        $series = [];

        foreach ($this->catalog->getSeries() as $position => $spec) {
            $series[$spec['slug']] = $this->serie($spec, SerieKind::Book, $author, $position + 1);

            yield $series[$spec['slug']];
        }

        foreach ($this->catalog->getBooks() as $spec) {
            yield $this->book($spec, $series[$spec['serie']], $author, $illustrator);
        }

        // The serie telling planches, yielded before the planches naming it, which carry their own pictures along by cascade
        $stripSerie = $this->serie($this->catalog->getStripSerie(), SerieKind::Strip, $author, \count($series) + 1);

        yield $stripSerie;

        foreach ($this->catalog->getStrips() as $spec) {
            yield $this->strip($spec, $stripSerie);
        }
    }

    // The very same catalog said in each of the other languages the site declares, its keys being already written there (see DemoFixtureTranslator)
    /** @return iterable<object> */
    public function getLinkedDemoFixtures(): iterable
    {
        return $this->demoFixtureTranslator->translations();
    }

    // A serie of the given kind, its pictures read off "serie/<slug>" and its title and summary staged for the other languages
    /**
     * @param array{slug: string, title: string, summary: string} $spec
     */
    private function serie(array $spec, SerieKind $kind, Contributor $author, int $position): Serie
    {
        $serie = new Serie()
            ->setSlug($spec['slug'])
            ->setTitle($this->trans($spec['title']))
            ->setSummary($this->trans($spec['summary']))
            ->setKind($kind->value)
            ->setLanguage($this->language())
            ->setAuthor($author)
            ->setPosition($position)
            ->setCreation(new \DateTimeImmutable(self::CREATION))
            ->setModification(new \DateTimeImmutable(self::CREATION));

        foreach ($this->pictures('serie', $spec['slug']) as $index => $image) {
            // Past the three kinds there is nothing left for a picture to be, so it is left aside rather than filed as a second backdrop
            if (!isset(self::SERIE_KINDS[$index])) {
                break;
            }

            $media = $this->serieMedia($image, self::SERIE_KINDS[$index], $index + 1);

            // A picture the site declares and no longer has on disk: the serie is seeded without it rather than not at all
            if (null !== $media) {
                $serie->addMedia($media);
            }
        }

        $this->demoFixtureTranslator->stage($serie, BookTranslator::OWNER_SERIE, self::DOMAIN, ['title' => $spec['title'], 'summary' => $spec['summary']]);

        return $serie;
    }

    // A planche staged for no other language: what it says is in its drawing, written in one language, and BookTranslatedLocales answers it in that one alone. The first declared picture is the whole page, the next ones its panels in reading order, the generic pool standing in with a page alone
    /**
     * @param array{slug: string, number: int, published: string} $spec
     */
    private function strip(array $spec, Serie $serie): Strip
    {
        $date = new \DateTimeImmutable($spec['published']);

        $strip = new Strip()
            ->setSlug($spec['slug'])
            ->setTitle($this->translator->trans(BookSampleCatalog::STRIP_TITLE_KEY, ['%number%' => $spec['number']], self::DOMAIN))
            ->setNumber($spec['number'])
            ->setSerie($serie)
            ->setPublished($date)
            ->setCreation($date)
            ->setModification($date);

        foreach ($this->pictures('strip', $spec['slug']) as $index => $image) {
            $file = $this->demoFixtureMediaCopier->copy($image);

            // A picture the site declares and no longer has on disk: the planche is seeded without it rather than not at all
            if (null === $file) {
                continue;
            }

            // The kind is set before the media joins its planche, both naming the stored path (see StripMedia::getVichMediaPath())
            $media = new StripMedia();
            $media->setKind(0 === $index ? StripMediaKind::Page->value : StripMediaKind::Panel->value);
            $media->setPosition($index + 1);
            $media->setFile($file);
            $strip->addMedia($media);
        }

        return $strip;
    }

    // A made-up person, dated like the rest of the dataset rather than from the clock. No portrait: a demo catalog reads whole without one, and the card falls back on the bundle's "no-portrait.webp", the silhouette standing where a book falls back on its "no-cover.webp"
    private function contributor(string $name, string $slug, int $position): Contributor
    {
        return new Contributor()
            ->setName($name)
            ->setSlug($slug)
            ->setPosition($position)
            ->setCreation(new \DateTimeImmutable(self::CREATION))
            ->setModification(new \DateTimeImmutable(self::CREATION));
    }

    /**
     * @param array{slug: string, title: string, summary: string, serie: string, published: ?string, creation: string, number: int, illustrated: bool, age: string} $spec
     */
    private function book(array $spec, Serie $serie, Contributor $author, Contributor $illustrator): Book
    {
        $date = new \DateTimeImmutable($spec['creation']);

        $book = new Book();

        $this->demoFixtureTranslator->stage($book, BookTranslator::OWNER_BOOK, self::DOMAIN, ['title' => $spec['title'], 'summary' => $spec['summary']]);

        $book
            ->setSlug($spec['slug'])
            ->setTitle($this->trans($spec['title']))
            ->setSummary($this->trans($spec['summary']))
            ->setAuthor($author)
            ->setLanguage($this->language())
            ->setSerie($serie)
            ->setNumber($spec['number'])
            ->setAge($spec['age'])
            ->setPublished(null === $spec['published'] ? null : new \DateTimeImmutable($spec['published']))
            ->setCreation($date)
            ->setModification($date);

        // The one book credited to an illustrator, so the line a book's page prints for it has something to print
        if ($spec['illustrated']) {
            $book->setIllustrator($illustrator);
        }

        foreach ($this->pictures('book', $spec['slug']) as $position => $image) {
            // Past the three kinds there is nothing left for a picture to be, so it is left aside rather than filed as a second backdrop
            if (!isset(self::KINDS[$position])) {
                break;
            }

            $media = $this->media($image, self::KINDS[$position], $position + 1);

            // A picture the site declares and no longer has on disk: the book is seeded without it rather than not at all
            if (null !== $media) {
                $book->addMedia($media);
            }
        }

        // A few pages, so a book's "Page" list holds rows to reorder or to move to another list (see the "book-media-move" guided project)
        foreach ($this->pages($spec['slug']) as $position => $image) {
            $media = $this->media($image, 'page', $position + 1);

            if (null !== $media) {
                $book->addMedia($media);
            }
        }

        // A digital edition, folded in the form, so a book's editions hold one to unfold with its file slots (see the "book-edition-sale" guided project)
        $book->addEdition(new BookEdition()
            ->setKind(BookEditionKind::Digital->value)
            ->setPrice(self::EBOOK_PRICE)
            ->setPosition(1));

        return $book;
    }

    // Two pictures of the generic pool, read off the slug as pictures() does, none on a site declaring no pool
    /** @return list<string> */
    private function pages(string $slug): array
    {
        $pool = $this->placeholderMediaRegistry->getImages();

        if ([] === $pool) {
            return [];
        }

        $first = crc32($slug . '-page') % \count($pool);

        return [$pool[$first], $pool[($first + 1) % \count($pool)]];
    }

    // The row's own pictures where the site declares them, keyed "book/<slug>", "serie/<slug>" or "strip/<slug>" (see PlaceholderMediaProviderInterface), failing which one of the generic pool, rotated: a shelf of identical covers says less than a shelf of different ones
    /** @return list<string> */
    private function pictures(string $owner, string $slug): array
    {
        $declared = $this->placeholderMediaRegistry->getImagesFor($owner . '/' . $slug);

        if ([] !== $declared) {
            return $declared;
        }

        $pool = $this->placeholderMediaRegistry->getImages();

        if ([] === $pool) {
            return [];
        }

        // Read off the slug rather than off a counter, so the same book keeps the same picture whatever else is loaded beside it
        return [$pool[crc32($slug) % \count($pool)]];
    }

    // The kind is set before the media joins its serie, and both before anything is written: SerieMedia builds its stored path out of the two (see getVichMediaPath()), and the other way round lands in "cover-temp"
    private function serieMedia(string $image, string $kind, int $position): ?SerieMedia
    {
        $file = $this->demoFixtureMediaCopier->copy($image);

        if (null === $file) {
            return null;
        }

        $media = new SerieMedia();
        $media->setKind($kind);
        $media->setPosition($position);
        $media->setFile($file);

        return $media;
    }

    private function media(string $image, string $kind, int $position): ?BookMedia
    {
        $file = $this->demoFixtureMediaCopier->copy($image);

        if (null === $file) {
            return null;
        }

        $media = new BookMedia();
        $media->setKind($kind);
        $media->setPosition($position);
        $media->setFile($file);

        return $media;
    }

    // The locale the made-up books are written in, a key like the rest so a Spanish demo holds Spanish books
    private function language(): string
    {
        return $this->trans(BookSampleCatalog::LANGUAGE_KEY);
    }

    private function trans(string $key): string
    {
        return $this->translator->trans($key, [], self::DOMAIN);
    }
}
