<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Email;

use c975L\BookBundle\Email\BookEmailTemplateProvider;
use c975L\ConfigBundle\Service\CatalogueLocales;
use c975L\ConfigBundle\Service\SiteLocales;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\XliffFileLoader;
use Symfony\Component\Translation\Translator;

// Checks seeded emails against real catalogues, since a mistyped key would be seeded and mailed as is
class BookEmailTemplateProviderTest extends TestCase
{
    private const array LOCALES = ['fr', 'en', 'es', 'it', 'no', 'pt', 'sv', 'nl', 'de', 'fi', 'da', 'pl', 'el', 'cs', 'hu', 'ro', 'sk', 'bg', 'hr', 'sl', 'et', 'lv', 'lt', 'is'];

    // The two halves of each promise, a book's and a planche's, written in every language this bundle ships
    public function testEveryEmailIsDeclaredInEveryLanguageTheBundleShips(): void
    {
        $templates = $this->provider()->getEmailTemplates();

        $this->assertSame(
            [
                BookEmailTemplateProvider::RELEASE_ALERT_CONFIRMATION,
                BookEmailTemplateProvider::BOOK_RELEASED,
                BookEmailTemplateProvider::STRIP_RELEASE_ALERT_CONFIRMATION,
                BookEmailTemplateProvider::STRIP_RELEASED,
            ],
            array_keys($templates)
        );

        foreach ($templates as $blocksByLocale) {
            $this->assertSame(self::LOCALES, array_keys($blocksByLocale));
        }
    }

    // Japanese is offered but not shipped, French and Spanish are shipped but not offered
    public function testAnEmailIsDeclaredInTheLanguagesBothOfferedAndShippedOnly(): void
    {
        foreach ($this->provider(['en', 'ja'])->getEmailTemplates() as $blocksByLocale) {
            $this->assertSame(['en'], array_keys($blocksByLocale));
        }
    }

    public function testNothingComposedIntoTheEmailsIsAnUntranslatedKey(): void
    {
        foreach ($this->provider()->getEmailTemplates() as $name => $blocksByLocale) {
            foreach ($blocksByLocale as $locale => $blocks) {
                foreach ($blocks as [, $heading, , $content, $label]) {
                    foreach ([$heading, $content, $label] as $wording) {
                        $this->assertDoesNotMatchRegularExpression(
                            '/^(label|text)\./',
                            (string) $wording,
                            sprintf('"%s" (%s, %s) holds an untranslated key, which would be mailed as-is', $wording, $name, $locale)
                        );
                    }
                }
            }
        }
    }

    // Checks placeholders match those the service fills, else readers would see them raw or lose values
    public function testEveryPlaceholderIsOneTheServiceFillsIn(): void
    {
        $filled = ['book_title', 'book_url', 'strip_title', 'strip_url', 'unsubscribe_url'];
        $placed = [];

        foreach ($this->provider()->getEmailTemplates() as $blocksByLocale) {
            foreach ($blocksByLocale as $blocks) {
                foreach ($blocks as [, $heading, , $content, $label, $url]) {
                    preg_match_all('/\{\{\s*([a-z_]+)\s*}}/', $heading . $content . $label . $url, $matches);
                    $placed = [...$placed, ...$matches[1]];
                }
            }
        }

        $placed = array_values(array_unique($placed));
        sort($placed);
        sort($filled);

        $this->assertSame($filled, $placed);
    }

    // Written down as urls and nothing else, the reader was left to copy them into a browser by hand
    public function testTheAcknowledgementLinksTheBookAndTheWayOut(): void
    {
        foreach ($this->provider()->getEmailTemplates()[BookEmailTemplateProvider::RELEASE_ALERT_CONFIRMATION] as $blocks) {
            $this->assertSame('html', $blocks[0][0]);
            $this->assertStringContainsString('<a href="{{ book_url }}">{{ book_title }}</a>', (string) $blocks[0][3]);

            $this->assertSame('html', $blocks[2][0]);
            $this->assertStringContainsString('<a href="{{ unsubscribe_url }}">{{ unsubscribe_url }}</a>', (string) $blocks[2][3]);
        }

        // A planche's acknowledgement links the planche, with the variables BookReleaseAlertService fills for it
        foreach ($this->provider()->getEmailTemplates()[BookEmailTemplateProvider::STRIP_RELEASE_ALERT_CONFIRMATION] as $blocks) {
            $this->assertStringContainsString('<a href="{{ strip_url }}">{{ strip_title }}</a>', (string) $blocks[0][3]);
        }
    }

    // The parution's link is a button rather than an anchor, that e-mail having one thing to say and one place to send the reader
    public function testTheParutionKeepsItsButton(): void
    {
        foreach ($this->provider()->getEmailTemplates()[BookEmailTemplateProvider::BOOK_RELEASED] as $blocks) {
            $this->assertSame('button', $blocks[1][0]);
            $this->assertSame('{{ book_url }}', $blocks[1][5]);
        }
    }

    // Read from translations/, so a catalogue and a declaration cannot drift
    /** @param non-empty-list<string> $siteLocales */
    private function provider(array $siteLocales = self::LOCALES): BookEmailTemplateProvider
    {
        $translator = new Translator('fr');
        $translator->addLoader('xlf', new XliffFileLoader());
        foreach (self::LOCALES as $locale) {
            $translator->addResource('xlf', __DIR__ . '/../../translations/book.' . $locale . '.xlf', $locale, 'book');
        }

        return new BookEmailTemplateProvider($translator, new CatalogueLocales($translator, new SiteLocales($siteLocales, $siteLocales[0])));
    }
}
