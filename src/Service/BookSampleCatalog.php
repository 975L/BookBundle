<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

// One demo dataset read by both the showcase and the fixtures, texts being translation keys except people's names
class BookSampleCatalog
{
    // Made-up, and the same on every book: a catalog crediting four different authors for four books tells a story. about a publisher rather than about the bundle
    public const string AUTHOR = 'Camille Ferrand';
    public const string ILLUSTRATOR = 'Noé Berthier';

    // The locale the made-up books are written in, keyed like the rest so a Spanish demo holds Spanish books
    public const string LANGUAGE_KEY = 'label.book_sample_language';

    // The title every sample planche takes, its number filled in as "%number%"
    public const string STRIP_TITLE_KEY = 'label.book_sample_strip_title';

    // Two series, which is what the "series" block prints - one alone draws a single card and says nothing of what a rail looks like
    /** @return list<array{slug: string, title: string, summary: string}> */
    public function getSeries(): array
    {
        return [
            [
                'slug' => 'le-fil-rouge',
                'title' => 'label.book_sample_serie_thread_title',
                'summary' => 'label.book_sample_serie_thread_summary',
            ],
            [
                'slug' => 'carnets-d-atelier',
                'title' => 'label.book_sample_serie_workshop_title',
                'summary' => 'label.book_sample_serie_workshop_summary',
            ],
        ];
    }

    // The serie telling planches, apart from the two above: a rail of series is read for books, while this one is what the strips index lists and its page tells
    /** @return array{slug: string, title: string, summary: string} */
    public function getStripSerie(): array
    {
        return [
            'slug' => 'petites-cases',
            'title' => 'label.book_sample_serie_strips_title',
            'summary' => 'label.book_sample_serie_strips_summary',
        ];
    }

    // Three numbered planches for the "serie strips" block, untitled since their drawing tells the story
    /** @return list<array{slug: string, number: int, published: string}> */
    public function getStrips(): array
    {
        return [
            ['slug' => 'planche-1', 'number' => 1, 'published' => '2026-03-05'],
            ['slug' => 'planche-2', 'number' => 2, 'published' => '2026-04-02'],
            ['slug' => 'planche-3', 'number' => 3, 'published' => '2026-05-07'],
        ];
    }

    // Three categories, which is what the "categories" block prints - a card each, enough to show the grid a listing draws rather than a single heading
    /** @return list<array{slug: string, title: string, summary: string}> */
    public function getCategories(): array
    {
        return [
            [
                'slug' => 'romans',
                'title' => 'label.book_sample_category_novels_title',
                'summary' => 'label.book_sample_category_novels_summary',
            ],
            [
                'slug' => 'jeunesse',
                'title' => 'label.book_sample_category_youth_title',
                'summary' => 'label.book_sample_category_youth_summary',
            ],
            [
                'slug' => 'carnets',
                'title' => 'label.book_sample_category_notebooks_title',
                'summary' => 'label.book_sample_category_notebooks_summary',
            ],
        ];
    }

    // Demo books, two per serie, one with null "published" so it stays upcoming whatever the day
    /** @return list<array{slug: string, title: string, summary: string, serie: string, published: ?string, creation: string, number: int, illustrated: bool, age: string}> */
    public function getBooks(): array
    {
        return [
            [
                'slug' => 'le-fil-rouge-1',
                'title' => 'label.book_sample_book_thread_one_title',
                'summary' => 'label.book_sample_book_thread_one_summary',
                'serie' => 'le-fil-rouge',
                'published' => '2025-09-18',
                'creation' => '2025-06-02',
                'number' => 1,
                'illustrated' => false,
                'age' => '15-',
            ],
            [
                'slug' => 'le-fil-rouge-2',
                'title' => 'label.book_sample_book_thread_two_title',
                'summary' => 'label.book_sample_book_thread_two_summary',
                'serie' => 'le-fil-rouge',
                'published' => '2026-02-12',
                'creation' => '2025-11-24',
                'number' => 2,
                'illustrated' => false,
                'age' => '15-',
            ],
            [
                // The one with an illustrator, so the credit line on a book's page has something to print
                'slug' => 'la-maison-du-quai',
                'title' => 'label.book_sample_book_quay_title',
                'summary' => 'label.book_sample_book_quay_summary',
                'serie' => 'carnets-d-atelier',
                'published' => '2024-11-05',
                'creation' => '2024-07-15',
                'number' => 1,
                'illustrated' => true,
                'age' => '9-12',
            ],
            [
                'slug' => 'les-heures-claires',
                'title' => 'label.book_sample_book_hours_title',
                'summary' => 'label.book_sample_book_hours_summary',
                'serie' => 'carnets-d-atelier',
                'published' => null,
                'creation' => '2026-04-08',
                'number' => 2,
                'illustrated' => false,
                'age' => '15-',
            ],
        ];
    }
}
