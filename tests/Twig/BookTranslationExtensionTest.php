<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Twig;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Twig\BookTranslationExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

// The language switch must work from translations too, which getTranslation() misses
class BookTranslationExtensionTest extends TestCase
{
    public function testTheOriginalOffersItsTranslations(): void
    {
        [$original, $english, $spanish] = self::family();

        $this->assertSame([$english, $spanish], BookTranslationExtension::translations($original));
    }

    // The end the visitor arrived at is not the end the family is stored from
    public function testATranslationOffersTheOriginalAndItsSiblings(): void
    {
        [$original, $english, $spanish] = self::family();

        $this->assertSame([$original, $spanish], BookTranslationExtension::translations($english));
    }

    // A book alone in its language has nowhere to send anyone, and the button is absent rather than disabled
    public function testABookWithNoTranslationOffersNone(): void
    {
        $this->assertSame([], BookTranslationExtension::translations(new Book()->setLanguage('fr')));
    }

    // A translation in the trash is off the site, and the switch would send the reader straight to its 410
    public function testATranslationInTheTrashIsNotOffered(): void
    {
        [$original, $english, $spanish] = self::family();
        $english->setIsDeleted(true);

        $this->assertSame([$spanish], BookTranslationExtension::translations($original));
    }

    // One set aside answers 404, and the switch would send the reader there
    public function testATranslationSetAsideIsNotOffered(): void
    {
        [$original, $english, $spanish] = self::family();
        $english->setHidden(true);

        $this->assertSame([$spanish], BookTranslationExtension::translations($original));
    }

    // One told in a serie set aside answers 404 as well
    public function testATranslationOfASerieSetAsideIsNotOffered(): void
    {
        [$original, $english, $spanish] = self::family();
        $english->setSerie(new Serie()->setHidden(true));

        $this->assertSame([$spanish], BookTranslationExtension::translations($original));
    }

    // A language is named in the language the page is read in, and one Intl does not know prints as its code rather than as nothing
    public function testALanguageIsNamedInTheLanguageOfThePage(): void
    {
        $this->assertSame('Anglais', BookTranslationExtension::languageName('en', 'fr'));
        $this->assertSame('French', BookTranslationExtension::languageName('fr', 'en'));
        $this->assertSame('Español', BookTranslationExtension::languageName('es', 'es'));
        $this->assertSame('xx', BookTranslationExtension::languageName('xx', 'fr'));
        $this->assertSame('', BookTranslationExtension::languageName(null, 'fr'));
    }

    // The select of a book and of a serie offers every language, named in the one of the screen
    public function testEveryLanguageIsOfferedUnderItsName(): void
    {
        $locale = \Locale::getDefault();
        \Locale::setDefault('fr');

        try {
            $choices = BookTranslationExtension::languageChoices();
        } finally {
            \Locale::setDefault($locale);
        }

        $this->assertSame(Book::LANGUAGES, array_values($choices));
        $this->assertSame('de', $choices['Allemand']);
    }

    // The language the url reads is the one this bundle's own words follow: a Spanish url printing French labels around a Spanish title is a page half translated
    public function testTheLanguageBeingReadWinsOverTheRowsOwn(): void
    {
        $request = new Request();
        $request->attributes->set('_locale', 'es');

        $this->assertSame('es', new BookTranslationExtension(new RequestStack([$request]))->uiLocale('fr'));
    }

    // Where no language is being read - no request, an url carrying none, an empty one - the row's own language answers as it always did
    public function testTheRowsOwnLanguageAnswersWhereNoneIsBeingRead(): void
    {
        $this->assertSame('fr', new BookTranslationExtension(new RequestStack())->uiLocale('fr'));

        $bare = new RequestStack([new Request()]);
        $this->assertSame('fr', new BookTranslationExtension($bare)->uiLocale('fr'));
        $this->assertNull(new BookTranslationExtension($bare)->uiLocale());

        $empty = new Request();
        $empty->attributes->set('_locale', '');
        $this->assertSame('en', new BookTranslationExtension(new RequestStack([$empty]))->uiLocale('en'));
    }

    /** @return array{Book, Book, Book} */
    private static function family(): array
    {
        $original = new Book()->setLanguage('fr');
        $english = new Book()->setLanguage('en')->setTranslationBook($original);
        $spanish = new Book()->setLanguage('es')->setTranslationBook($original);

        $original->addTranslation($english);
        $original->addTranslation($spanish);

        return [$original, $english, $spanish];
    }
}
