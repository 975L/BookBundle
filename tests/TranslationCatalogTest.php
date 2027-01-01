<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Service\BookSampleCatalog;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// A label renamed in a form and forgotten in the catalogs shows as its raw key, which nothing else here would catch
class TranslationCatalogTest extends TestCase
{
    private const array LOCALES = ['fr', 'en', 'es', 'it', 'no', 'pt', 'sv', 'nl', 'de', 'fi', 'da', 'pl', 'el', 'cs', 'hu', 'ro', 'sk', 'bg', 'hr', 'sl', 'et', 'lv', 'lt', 'is'];

    /** @return array<string, string> */
    private static function catalog(string $locale): array
    {
        $xml = simplexml_load_file(dirname(__DIR__) . '/translations/book.' . $locale . '.xlf');
        $keys = [];
        foreach ($xml->file->body->{'trans-unit'} as $unit) {
            $keys[(string) $unit->source] = (string) $unit->target;
        }

        return $keys;
    }

    /** @return iterable<string, array{string}> */
    public static function locales(): iterable
    {
        foreach (self::LOCALES as $locale) {
            yield $locale => [$locale];
        }
    }

    #[DataProvider('locales')]
    public function testTheKeysTheFormsNameAreTranslated(string $locale): void
    {
        $catalog = self::catalog($locale);

        foreach (['label.links', 'label.link_kind', 'label.link_url', 'label.link_url-help', 'label.edition', 'label.editions', 'label.editions-help', 'label.edition_kind', 'label.isbn', 'label.published', 'label.pages', 'label.edition_pages-help', 'label.media', 'label.audios-help', 'label.listen_links-help', 'label.buy_links-help', 'label.to_be_published'] as $key) {
            $this->assertArrayHasKey($key, $catalog, sprintf('"%s" is missing from the %s catalog', $key, $locale));
            $this->assertNotSame('', $catalog[$key]);
        }
    }

    // The demo writes its sample books in this language, which their edit screen has to offer
    #[DataProvider('locales')]
    public function testTheSampleBooksAreInALanguageTheBackOfficeOffers(string $locale): void
    {
        $this->assertContains(self::catalog($locale)[BookSampleCatalog::LANGUAGE_KEY], Book::LANGUAGES);
    }

    public function testEveryCatalogHoldsTheSameKeys(): void
    {
        $reference = array_keys(self::catalog('fr'));
        sort($reference);

        foreach (self::LOCALES as $locale) {
            $keys = array_keys(self::catalog($locale));
            sort($keys);
            $this->assertSame($reference, $keys, sprintf('The %s catalog diverges from the french one', $locale));
        }
    }
}
