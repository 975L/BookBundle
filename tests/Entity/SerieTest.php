<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Entity;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\SerieMedia;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Enum\SerieKind;
use PHPUnit\Framework\TestCase;

class SerieTest extends TestCase
{
    // The guard the "Masqué" switch reads: a serie whose books are still shown would leave each of them naming a page that answers 404 (see SerieCrudController::updateEntity)
    public function testASerieHoldingAShownBookHoldsVisibleContent(): void
    {
        $serie = new Serie();
        $serie->addBook(new Book());

        $this->assertTrue($serie->holdsVisibleContent());
    }

    // Set aside or trashed, what it holds is off the site too and holds the serie back from nothing - unlike holdsContent(), which the trash reads and which counts every row
    public function testWhatIsAlreadyOffTheSiteHoldsTheSerieBackFromNothing(): void
    {
        $serie = new Serie();
        $serie->addBook(new Book()->setHidden(true));
        $serie->addStrip(new Strip()->setIsDeleted(true));

        $this->assertTrue($serie->holdsContent());
        $this->assertFalse($serie->holdsVisibleContent());
    }

    public function testAnEmptySerieHoldsNothingVisible(): void
    {
        $this->assertFalse(new Serie()->holdsVisibleContent());
    }

    // Which index a serie answers to, the breadcrumb reading it to send a visitor back where the serie actually is listed
    public function testADeclaredKindDecidesWhichIndexHoldsTheSerie(): void
    {
        $serie = new Serie()->setKind(SerieKind::Strip->value);

        $this->assertTrue($serie->isStripSerie());
    }

    // What it declares wins over what it holds: a serie filed under books stays there even once a planche is added to it
    public function testADeclaredKindWinsOverWhatTheSerieHolds(): void
    {
        $serie = new Serie()->setKind(SerieKind::Book->value);
        $serie->addStrip(new Strip());

        $this->assertFalse($serie->isStripSerie());
    }

    // A site that never filled the field in keeps its series listed all the same, filed by what they hold - the very fallback SerieRepository writes in DQL
    public function testASerieDeclaringNothingIsFiledByWhatItHolds(): void
    {
        $serie = new Serie();
        $serie->addStrip(new Strip());

        $this->assertTrue($serie->isStripSerie());
    }

    public function testASerieDeclaringNothingAndHoldingNoPlancheIsNotOneOfPlanches(): void
    {
        $this->assertFalse(new Serie()->isStripSerie());
    }

    // The face a planche's chip wears, held by the character the serie peoples itself with
    public function testACharacterIsFoundBySlugInsideItsSerie(): void
    {
        $serie = new Serie();
        $matteo = new Character()->setName('Mattéo')->setSlug('matteo');
        $serie->addCharacter($matteo);

        $this->assertSame($serie, $matteo->getSerie());
        $this->assertSame($matteo, $serie->getCharacter('matteo'));
        $this->assertNull($serie->getCharacter('leia'));
    }

    // What parts one serie's people into more than one row of cards, and what gathers them all under one where it names none
    public function testTheCharactersArePartedIntoTheRowsThePagePresents(): void
    {
        $serie = new Serie();
        $serie->addCharacter(new Character()->setName('Kady')->setSlug('kady')->setGroupName('Les Héros'));
        $serie->addCharacter(new Character()->setName('Manolo')->setSlug('manolo')->setGroupName('Les méchants'));
        $serie->addCharacter(new Character()->setName('Zoé')->setSlug('zoe'));

        $groups = $serie->getCharacterGroups();

        $this->assertSame(['Les Héros', 'Les méchants', ''], array_keys($groups));
        $this->assertCount(1, $groups['']);
    }

    // A serie's page lists what its catalog lists: neither a book in the trash, one set aside, nor one a newer version replaces, the others in the collection's order
    public function testTheShownBooksLeaveOutWhatTheCatalogLeavesOut(): void
    {
        $serie = new Serie();
        $serie->addBook($first = new Book()->setTitle('item-1'));
        $serie->addBook(new Book()->setTitle('item-2')->setHidden(true));
        $serie->addBook(new Book()->setTitle('item-3')->setIsDeleted(true));
        $serie->addBook(new Book()->setTitle('item-4')->setNewerVersion(new Book()));
        $serie->addBook($last = new Book()->setTitle('item-5'));

        $this->assertSame([$first, $last], $serie->getShownBooks());
    }

    // The flyer is a media of its own kind, apart from the images, and a row saved without a file stands for no flyer
    public function testTheFlyerIsTheFirstFlyerRowHoldingAFile(): void
    {
        $serie = new Serie();
        $serie->addCover(new SerieMedia()->setName('medias/book/series/cover-catalog.webp'));
        $this->assertNull($serie->getFlyer());

        $serie->addFlyer(new SerieMedia());
        $serie->addFlyer($flyer = new SerieMedia()->setName('medias/book/series/flyer-catalog.pdf'));

        $this->assertSame('flyer', $flyer->getKind());
        $this->assertCount(2, $serie->getFlyers());
        $this->assertCount(1, $serie->getCovers());
        $this->assertSame($flyer, $serie->getFlyer());
    }
}
