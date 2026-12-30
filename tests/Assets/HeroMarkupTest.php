<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Assets;

use PHPUnit\Framework\TestCase;

// What a book's hero writes and does not write: nothing checks it at rendering, a functional test asking for a kernel and a database
class HeroMarkupTest extends TestCase
{
    // On a book page the serie is only named, not linked or painted, the logo staying on the serie page
    public function testTheSerieIsNamedInTheHeroAndNeitherLinkedNorPainted(): void
    {
        $hero = $this->hero();

        $this->assertStringContainsString('book.serie.title', $hero);
        $this->assertStringNotContainsString('serie_display', $hero);
        $this->assertStringNotContainsString('book-hero__logo', $hero);
    }

    // Every button reads on the section's key and writes its real anchor: a site renaming its "Shops" card anchor lost the button silently, the link pointing at an anchor the page no longer wrote
    public function testTheButtonsGoByTheSectionKeyAndWriteItsOwnAnchor(): void
    {
        $hero = $this->hero();

        $this->assertStringContainsString("sections|filter(section => section.key|default('') in", $hero);
        $this->assertStringContainsString('#{{ sectionsByKey[key].anchor }}', $hero);
        $this->assertStringNotContainsString("'shops' in anchors", $hero);
    }

    // A section a provider adds is offered in the opening where the page lays it, unless it says otherwise (see UiBundle's PageSection)
    public function testASectionAProviderAddsIsOfferedToo(): void
    {
        $this->assertStringContainsString('section.offered|default(false)', $this->hero());
    }

    // Reviews and writings are offered from the hero too, else readers would not know they exist
    public function testThePressAndTheMarketingAreOfferedToo(): void
    {
        $hero = $this->hero();

        $this->assertStringContainsString("'presse'", $hero);
        $this->assertStringContainsString("'marketing'", $hero);
        $this->assertStringContainsString("'printables'", $hero);
    }

    // Buy keeps the full color and every other gesture is stated quietly, whatever its place in the row - the primary button no longer being the last one written
    public function testOnlyBuyIsPaintedInFull(): void
    {
        $this->assertStringContainsString("'shops' == key ? 'primary' : 'secondary'", $this->hero());
    }

    // The vote on a book not out yet answers a 404, so its page offers no stars
    public function testAnUpcomingBookOffersNoRating(): void
    {
        $this->assertMatchesRegularExpression(
            "/{% if config\('book-rating'\)\|to_bool and not book\.isToBePublished %}\s+<twig:c975LUi:Rating:Rating /",
            $this->hero()
        );
    }

    private function hero(): string
    {
        return (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/components/Book/Hero.html.twig');
    }
}
