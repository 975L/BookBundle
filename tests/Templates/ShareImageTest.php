<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Templates;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFunction;

// Renders the share image lines of each page alone, without a whole kernel
class ShareImageTest extends TestCase
{
    private const string TEMPLATES = __DIR__ . '/../../templates/';

    // A page shares its own picture, or null so that the layout shares the site's image rather than a placeholder
    /** @param array<string, mixed> $context */
    #[DataProvider('providePages')]
    public function testThePageSharesItsOwnPictureOrLeavesItToTheLayout(string $template, array $context, string $expected): void
    {
        $this->assertSame($expected, $this->shareImage($template, $context));
    }

    /** @return iterable<string, array{string, array<string, mixed>, string}> */
    public static function providePages(): iterable
    {
        $picture = 'medias/item-1.webp';
        $url = 'https://example.com/medias/item-1.webp';

        yield 'contributor' => ['contributor/display.html.twig', ['contributor' => ['portraits' => [$picture]]], $url];
        yield 'contributor without portrait' => ['contributor/display.html.twig', ['contributor' => ['portraits' => []]], 'null'];
        yield 'serie' => ['serie/display.html.twig', ['serie' => ['covers' => [$picture]]], $url];
        yield 'serie without cover' => ['serie/display.html.twig', ['serie' => ['covers' => []]], 'null'];
        yield 'strip' => ['strip/display.html.twig', ['isPublished' => true, 'strip' => ['shareMedia' => $picture]], $url];
        yield 'strip without media' => ['strip/display.html.twig', ['isPublished' => true, 'strip' => ['shareMedia' => null]], 'null'];
        yield 'upcoming strip' => ['strip/display.html.twig', ['isPublished' => false, 'strip' => ['shareMedia' => $picture]], 'null'];
        yield 'book' => ['book/display.html.twig', ['book' => ['cover' => $picture]], $url];
        yield 'book without cover' => ['book/display.html.twig', ['book' => ['cover' => null]], 'null'];
        yield 'listen' => ['listen/display.html.twig', ['book' => ['cover' => $picture]], $url];
        yield 'listen without cover' => ['listen/display.html.twig', ['book' => ['cover' => null]], 'null'];
    }

    // The layout fills a null ogImage before the blocks render, so the site's image would be published as the cover
    #[DataProvider('provideStructuredDataPages')]
    public function testTheStructuredDataNeverTakesTheSharedImage(string $template): void
    {
        $found = preg_match('/_json_ld\(\w+, (\w+),/', (string) file_get_contents(self::TEMPLATES . $template), $matches);

        $this->assertSame(1, $found);
        $this->assertNotSame('ogImage', $matches[1]);
    }

    /** @return iterable<string, array{string}> */
    public static function provideStructuredDataPages(): iterable
    {
        yield 'contributor' => ['contributor/display.html.twig'];
        yield 'serie' => ['serie/display.html.twig'];
        yield 'strip' => ['strip/display.html.twig'];
        yield 'book' => ['book/display.html.twig'];
    }

    /** @param array<string, mixed> $context */
    private function shareImage(string $template, array $context): string
    {
        $found = preg_match('/(?:\{% set (?:portraitUrl|coverUrl|shareUrl) = [^\n]+%\}\n)?\{% set ogImage = [^\n]+%\}/', (string) file_get_contents(self::TEMPLATES . $template), $matches);
        $this->assertSame(1, $found, 'The page no longer sets its share image this way - check this test still says what it means.');

        $twig = new Environment(new ArrayLoader(['page' => $matches[0] . "{{ ogImage ?? 'null' }}"]), ['autoescape' => false, 'strict_variables' => true]);
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => '/' . $path));
        $twig->addFunction(new TwigFunction('absolute_url', static fn (string $path): string => 'https://example.com' . $path));
        $twig->addFunction(new TwigFunction('book_cover', static fn (array $book): ?string => $book['cover']));

        return $twig->render('page', $context);
    }
}
