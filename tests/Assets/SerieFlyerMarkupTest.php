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

// Where the serie's flyer reads and what it writes: nothing checks it at rendering, a functional test asking for a kernel and a database
class SerieFlyerMarkupTest extends TestCase
{
    // Last of the serie's page, after the blocks whichever side of the listing they read on
    public function testTheFlyerClosesTheSeriePage(): void
    {
        $page = (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/serie/display.html.twig');
        $flyer = strpos($page, '<twig:c975LBook:Serie:Flyer');

        $this->assertNotFalse($flyer);
        $this->assertGreaterThan(strrpos($page, '<twig:c975LUi:Blocks:Blocks'), $flyer);
    }

    // Nothing is written for a serie holding no flyer, and the PDF opens in the browser's own preview
    public function testTheFlyerWritesNothingWithoutAFileAndOpensThePdf(): void
    {
        $component = (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/components/Serie/Flyer.html.twig');

        $this->assertStringContainsString('{% if flyer %}', $component);
        $this->assertStringContainsString('href="{{ asset(flyer.name) }}" target="_blank"', $component);
        $this->assertStringNotContainsString(' download', $component);
    }
}
