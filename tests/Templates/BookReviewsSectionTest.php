<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Templates;

use PHPUnit\Framework\TestCase;

// A book not out yet or of a serie set aside has its page, but BookFavoriteItemProvider names neither: the forms its reviews and reports fold onto answer 404
class BookReviewsSectionTest extends TestCase
{
    private const string DISPLAY = __DIR__ . '/../../templates/book/display.html.twig';

    public function testAReviewIsOnlyAskedForABookTheFormCanName(): void
    {
        $template = (string) file_get_contents(self::DISPLAY);

        $this->assertMatchesRegularExpression(
            "/\{% if not book\.toBePublished and not book\.serie\.hidden\|default\(false\) %\}\s*\{\{ ui_reviews_section\('book', book\.id\) \}\}\s*\{#[^#]*#\}\s*\{\{ ui_report\('book', book\.id\) \}\}\s*\{% endif %\}/",
            $template
        );
    }

    // The report fold sits under the same guard, BookReportTargetProvider naming no more books than the review form does
    public function testAReportIsOnlyOfferedForABookTheFormCanName(): void
    {
        $template = (string) file_get_contents(self::DISPLAY);

        $this->assertSame(1, substr_count($template, "ui_report('book', book.id)"));
    }
}
