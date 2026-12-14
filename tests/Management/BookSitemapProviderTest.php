<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Management;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Entity\BookVideo;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Management\BookSitemapProvider;
use c975L\BookBundle\Service\BookCategoryServiceInterface;
use c975L\BookBundle\Service\BookPublicUrlResolver;
use c975L\BookBundle\Service\BookServiceInterface;
use c975L\BookBundle\Service\BookSnippetBuilder;
use c975L\BookBundle\Service\BookTranslatedLocales;
use c975L\BookBundle\Service\BookTranslator;
use c975L\BookBundle\Service\ContributorServiceInterface;
use c975L\BookBundle\Service\SerieServiceInterface;
use c975L\BookBundle\Service\StripServiceInterface;
use c975L\BookBundle\Tests\BookPublicUrlGeneratorTestTrait;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Service\RatingSnippetBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// What public/sitemap-book.xml declares, and what public/llms.txt is built from - see ConfigBundle's SitemapWriter and SeoFilesWriter
class BookSitemapProviderTest extends TestCase
{
    use BookPublicUrlGeneratorTestTrait;

    // A real BookPublicUrlResolver over a real UrlGenerator, so the urls asserted below are the ones the routes actually produce
    private function createProvider(
        array $books = [],
        array $series = [],
        array $strips = [],
        array $contributors = [],
        array $categories = [],
        string $siteUrl = 'https://example.com',
        array $prefixes = [],
        array $locales = ['fr'],
        array $stripLocales = ['fr'],
        bool $stripsIndexFilled = true,
    ): BookSitemapProvider {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn($siteUrl);

        $bookService = $this->createStub(BookServiceInterface::class);
        // The sitemap lists every page that answers, replaced versions included (see BookRepository::findAllOnline())
        $bookService->method('findAllOnline')->willReturn($books);
        $serieService = $this->createStub(SerieServiceInterface::class);
        $serieService->method('findAll')->willReturn($series);
        // What the strips index lists (see StripController::index())
        $serieService->method('findWithStrips')->willReturn($stripsIndexFilled ? [$this->serie()] : []);
        $stripService = $this->createStub(StripServiceInterface::class);
        $stripService->method('findAllPublished')->willReturn($strips);
        // Only the people a shown book or serie still credits, which is what the index lists too (see ContributorRepository::findCredited())
        $contributorService = $this->createStub(ContributorServiceInterface::class);
        $contributorService->method('findCredited')->willReturn($contributors);
        // Only the categories holding a book the site shows, which is what their index lists too (see BookCategoryRepository::findWithBooks())
        $categoryService = $this->createStub(BookCategoryServiceInterface::class);
        $categoryService->method('findWithBooks')->willReturn($categories);

        // The key itself as its own translation, so what an url carries can be told from what a catalog says
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $urlGenerator = $this->createUrlGenerator();
        $siteLocales = new SiteLocales($locales, 'fr');

        // The languages a planche was really written in, which alone its alternates name (see BookTranslatedLocales::forStrip())
        $bookTranslator = $this->createStub(BookTranslator::class);
        $bookTranslator->method('translatedLocales')->willReturn($stripLocales);

        return new BookSitemapProvider(
            new BookPublicUrlResolver($configService, $this->createRoutePrefix($prefixes), $this->createLocalizedUrlGenerator($urlGenerator), $urlGenerator, $siteLocales),
            new BookTranslatedLocales($siteLocales, $bookTranslator),
            $categoryService,
            $bookService,
            $contributorService,
            $serieService,
            $stripService,
            $translator,
            // A real builder, so the videos a book declares are the very VideoObjects its page publishes
            new BookSnippetBuilder($this->createStub(BookPublicUrlResolver::class), $this->createStub(RatingSnippetBuilder::class), $configService),
        );
    }

    private function book(): Book
    {
        return new Book()
            ->setTitle('Tome 1')
            ->setSlug('tome-1')
            ->setSummary('Une histoire de pirates')
            ->setModification(new \DateTimeImmutable('2026-01-15'));
    }

    private function serie(): Serie
    {
        return new Serie()
            ->setTitle('La Compagnie des Ombres')
            ->setSlug('la-compagnie-des-ombres')
            ->setSummary('Le résumé de la série')
            ->setModification(new \DateTimeImmutable('2026-02-20'));
    }

    private function strip(): Strip
    {
        return new Strip()
            ->setTitle('Planche 1')
            ->setSlug('planche-1')
            ->setModification(new \DateTimeImmutable('2026-03-25'));
    }

    private function category(): BookCategory
    {
        return new BookCategory()
            ->setTitle('Romans')
            ->setSlug('romans')
            ->setSummary('Le résumé de la catégorie')
            ->setModification(new \DateTimeImmutable('2026-05-10'));
    }

    private function contributor(): Contributor
    {
        return new Contributor()
            ->setName('Tim Loval')
            ->setSlug('tim-loval')
            ->setSummary('Auteur des Triados')
            ->setModification(new \DateTimeImmutable('2026-04-30'));
    }

    // The name is what the written file is called, public/sitemap-book.xml, and what the index declares
    public function testSitemapNameIsBook(): void
    {
        $this->assertSame('book', $this->createProvider()->getSitemapName());
    }

    // The four listing pages open the sitemap, the strips one as soon as it lists a serie
    public function testGetUrlsDeclaresTheFourIndexes(): void
    {
        $urls = $this->createProvider()->getUrls();

        $this->assertSame(
            ['https://example.com/livres', 'https://example.com/series', 'https://example.com/strips', 'https://example.com/auteurs'],
            array_column($urls, 'loc')
        );
        $this->assertSame(['label.books', 'label.series', 'label.strips_series', 'label.contributors'], array_column($urls, 'title'));
    }

    // A strips index listing no serie is an empty page: out of the sitemap in every language, a planche told by no serie keeping its own entry
    public function testGetUrlsLeavesOutAStripsIndexListingNothing(): void
    {
        $locs = array_column($this->createProvider(strips: [$this->strip()], locales: ['fr', 'en'], stripsIndexFilled: false)->getUrls(), 'loc');

        $this->assertNotContains('https://example.com/strips', $locs);
        $this->assertNotContains('https://example.com/en/strips', $locs);
        $this->assertContains('https://example.com/strip/planche-1', $locs);
    }

    // A published book is declared under its own route, with its modification date as lastmod
    public function testGetUrlsDeclaresAPublishedBook(): void
    {
        $urls = $this->createProvider([$this->book()])->getUrls();

        $this->assertSame([
            'loc' => 'https://example.com/livre/tome-1',
            'lastmod' => '2026-01-15',
            'changefreq' => 'monthly',
            'priority' => 8,
            'title' => 'Tome 1',
            'description' => 'Une histoire de pirates',
            'alternates' => [],
        ], $urls[1]);
    }

    // A book's YouTube video goes along with its url, for the sitemap template to write as <video:video>
    public function testGetUrlsDeclaresTheVideosOfABook(): void
    {
        $video = new BookVideo()->setTitle('Le film')->setYoutubeUrl('https://www.youtube-nocookie.com/embed/7xb-GaWG0c8')->setUpdatedAt(new \DateTimeImmutable('2026-01-15', new \DateTimeZone('UTC')));
        $book = $this->book()->addVideo($video);

        $this->assertSame([[
            '@type' => 'VideoObject',
            'name' => 'Le film',
            'description' => 'Une histoire de pirates',
            'thumbnailUrl' => 'https://i.ytimg.com/vi/7xb-GaWG0c8/hqdefault.jpg',
            'embedUrl' => 'https://www.youtube-nocookie.com/embed/7xb-GaWG0c8',
            'uploadDate' => '2026-01-15T00:00:00+00:00',
        ]], $this->createProvider([$book])->getUrls()[1]['videos']);
    }

    public function testGetUrlsDeclaresASerie(): void
    {
        $urls = $this->createProvider([], [$this->serie()])->getUrls();

        $this->assertSame([
            'loc' => 'https://example.com/series/la-compagnie-des-ombres',
            'lastmod' => '2026-02-20',
            'changefreq' => 'monthly',
            'priority' => 8,
            'title' => 'La Compagnie des Ombres',
            'description' => 'Le résumé de la série',
            'alternates' => [],
        ], $urls[2]);
    }

    // A strip carries no title, and so contributes nothing to llms.txt - an index of plates being what the sitemap already is
    public function testGetUrlsDeclaresAStripWithoutTitleNorDescription(): void
    {
        $urls = $this->createProvider([], [], [$this->strip()])->getUrls();

        $this->assertSame([
            'loc' => 'https://example.com/strip/planche-1',
            'lastmod' => '2026-03-25',
            'changefreq' => 'monthly',
            'priority' => 6,
            'alternates' => [],
        ], $urls[3]);
    }

    // A site declaring one language keeps the sitemap it has always had, byte for byte
    public function testASingleLanguageSiteDeclaresNoAlternates(): void
    {
        foreach ($this->createProvider([$this->book()], [$this->serie()])->getUrls() as $url) {
            $this->assertSame([], $url['alternates']);
        }
    }

    // Each page is declared once per language it answers in, every entry carrying the whole group: a language's url is only ever crawled if the sitemap names it
    public function testEachPageIsDeclaredOncePerLanguageWithItsWholeGroup(): void
    {
        $urls = $this->createProvider([$this->book()], [], [], [], [], 'https://example.com', [], ['fr', 'en'])->getUrls();
        $locs = array_column($urls, 'loc');

        $this->assertContains('https://example.com/livres', $locs);
        $this->assertContains('https://example.com/en/livres', $locs);
        $this->assertContains('https://example.com/livre/tome-1', $locs);
        $this->assertContains('https://example.com/en/livre/tome-1', $locs);

        $group = ['fr' => 'https://example.com/livre/tome-1', 'en' => 'https://example.com/en/livre/tome-1'];
        foreach ($urls as $url) {
            if (\in_array($url['loc'], array_values($group), true)) {
                $this->assertSame($group, $url['alternates']);
            }
        }
    }

    // A planche translated into English is declared in both languages, as one group
    public function testATranslatedStripIsDeclaredInEachLanguageItWasWrittenIn(): void
    {
        $urls = $this->createProvider(strips: [$this->strip()], locales: ['fr', 'en'], stripLocales: ['fr', 'en'])->getUrls();
        $alternates = array_column($urls, 'alternates', 'loc');

        $this->assertSame(['fr' => 'https://example.com/strip/planche-1', 'en' => 'https://example.com/en/strip/planche-1'], $alternates['https://example.com/strip/planche-1']);
    }

    // A planche written in French alone is not declared under "/en", which would name French content in English
    public function testAnUntranslatedStripIsDeclaredInItsOwnLanguageAlone(): void
    {
        $locs = array_column($this->createProvider(strips: [$this->strip()], locales: ['fr', 'en'])->getUrls(), 'loc');

        $this->assertContains('https://example.com/strip/planche-1', $locs);
        $this->assertNotContains('https://example.com/en/strip/planche-1', $locs);
    }

    // A person the catalog credits carries a title and a description, so their page is one of the lines llms.txt is built from
    public function testGetUrlsDeclaresACreditedPerson(): void
    {
        $urls = $this->createProvider([], [], [], [$this->contributor()])->getUrls();

        $this->assertSame([
            'loc' => 'https://example.com/auteur/tim-loval',
            'lastmod' => '2026-04-30',
            'changefreq' => 'monthly',
            'priority' => 7,
            'title' => 'Tim Loval',
            'description' => 'Auteur des Triados',
            'alternates' => [],
        ], $urls[4]);
    }

    // Without "site-url", BookPublicUrlResolver can't build absolute urls, and a sitemap accepts nothing else
    public function testGetUrlsReturnsEmptyArrayWhenSiteUrlIsNotConfigured(): void
    {
        $this->assertSame([], $this->createProvider([$this->book()], [$this->serie()], [$this->strip()], [$this->contributor()], [], '')->getUrls());
    }

    // A fresh install serves no category page at all, its ConfigBundle entry being empty: nothing of the family is declared until the site fills it in
    public function testGetUrlsDeclaresNoCategoryUntilTheSiteServesThem(): void
    {
        $urls = $this->createProvider(categories: [$this->category()])->getUrls();

        $this->assertSame(['https://example.com/livres', 'https://example.com/series', 'https://example.com/strips', 'https://example.com/auteurs'], array_column($urls, 'loc'));
    }

    // Once the site says under which word it serves them, the index and each category are declared like any other family
    public function testGetUrlsDeclaresACategoryWhereTheSiteServesThem(): void
    {
        $urls = $this->createProvider(
            categories: [$this->category()],
            prefixes: ['book-route-categories' => 'categories']
        )->getUrls();

        $category = array_values(array_filter($urls, static fn (array $url): bool => 'https://example.com/categories/romans' === $url['loc']))[0];
        $this->assertSame('Romans', $category['title']);
        $this->assertSame('Le résumé de la catégorie', $category['description']);
        $this->assertSame('2026-05-10', $category['lastmod']);
        $this->assertContains('https://example.com/categories', array_column($urls, 'loc'));
    }

    // A family read elsewhere has no page on this site, index included - declaring one would advertise an url the router answers nothing for
    public function testGetUrlsLeavesOutAFamilyNotServedHere(): void
    {
        $provider = $this->createProvider(
            [$this->book()],
            [],
            [$this->strip()],
            [$this->contributor()],
            [],
            'https://example.com',
            ['book-route-strips' => '', 'book-route-strip' => '', 'book-route-contributors' => '', 'book-route-contributor' => '']
        );

        $this->assertSame(
            ['https://example.com/livres', 'https://example.com/livre/tome-1', 'https://example.com/series'],
            array_column($provider->getUrls(), 'loc')
        );
    }

    // A generator that hands every url back exactly as the router built it: with no request in the stack there is no language being read, and LocalizedUrlGenerator falls through to the bare route (see ConfigBundle's LocalizedUrlGenerator::path)
    private function createLocalizedUrlGenerator(UrlGeneratorInterface $urlGenerator): LocalizedUrlGenerator
    {
        return new LocalizedUrlGenerator($urlGenerator, new SiteLocales(['fr'], 'fr'), new RequestStack());
    }
}
