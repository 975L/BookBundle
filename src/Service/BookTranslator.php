<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Entity\BookSettings;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Media;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Service\AbstractRowTranslator;

// What this catalog says in another language, one row in every language with its translations beside it as a page's are (see SiteBundle's PageTranslator), the line the catalog's index opens on included - only what a visitor reads, never a slug, an ISBN or a person's own name
class BookTranslator extends AbstractRowTranslator
{
    // The vocabulary this bundle's rows are named with, the way Page and Product name theirs - a plain string, no foreign key ever pointing at it (see UiBundle's Translation)
    public const string OWNER_BOOK = 'book_book';

    public const string OWNER_SERIE = 'book_serie';

    public const string OWNER_CATEGORY = 'book_category';

    public const string OWNER_STRIP = 'book_strip';

    public const string OWNER_CHARACTER = 'book_character';

    public const string OWNER_CONTRIBUTOR = 'book_contributor';

    // A picture's own title, which is what a press cutting, a promotional visual and a document to print show under themselves (see Book:Presse, Book:Marketing and Book:Printable), and what names a drawing to colour in an app
    public const string OWNER_MEDIA = 'book_media';

    public const string OWNER_SETTINGS = 'book_settings';

    // What a translation may cover of a book: the title it is read under, and the summary printed under it
    public const array BOOK_FIELDS = ['title', 'summary'];

    public const array SERIE_FIELDS = ['title', 'summary'];

    public const array CATEGORY_FIELDS = ['title', 'summary'];

    public const array STRIP_FIELDS = ['title', 'summary'];

    // A character is renamed by the translation the book was given, and the page reading them follows
    public const array CHARACTER_FIELDS = ['name', 'presentation'];

    // The presentation alone: a person's name is the same in every language, and rewriting an author's name is not translating
    public const array CONTRIBUTOR_FIELDS = ['summary'];

    // What a translation may cover of a picture: the title printed under it, which stands as its alternative text too
    public const array MEDIA_FIELDS = ['title'];

    // The catalog's own line above the listing, the only prose the settings row holds that a visitor reads
    public const array SETTINGS_FIELDS = ['intro'];

    // The texts a language screen offers as a line rather than as prose: a row's own name, which a listing, a card and a <title> read
    public const array LINE_FIELDS = ['title', 'name'];

    // The vocabulary a row is filed under, a row of another bundle refused rather than filed under a name that is not its own
    public function owner(TranslatedRowInterface $row): string
    {
        return match (true) {
            $row instanceof Book => self::OWNER_BOOK,
            $row instanceof Serie => self::OWNER_SERIE,
            $row instanceof BookCategory => self::OWNER_CATEGORY,
            $row instanceof Strip => self::OWNER_STRIP,
            $row instanceof Character => self::OWNER_CHARACTER,
            $row instanceof Media => self::OWNER_MEDIA,
            $row instanceof BookSettings => self::OWNER_SETTINGS,
            $row instanceof Contributor => self::OWNER_CONTRIBUTOR,
            default => throw new \InvalidArgumentException(\sprintf('"%s" is not translated by this bundle.', $row::class)),
        };
    }

    // The texts of a row a translation may cover, its own name first
    /** @return list<string> */
    public function fields(TranslatedRowInterface $row): array
    {
        return match (true) {
            $row instanceof Book => self::BOOK_FIELDS,
            $row instanceof Serie => self::SERIE_FIELDS,
            $row instanceof BookCategory => self::CATEGORY_FIELDS,
            $row instanceof Strip => self::STRIP_FIELDS,
            $row instanceof Character => self::CHARACTER_FIELDS,
            $row instanceof Media => self::MEDIA_FIELDS,
            $row instanceof BookSettings => self::SETTINGS_FIELDS,
            $row instanceof Contributor => self::CONTRIBUTOR_FIELDS,
            default => throw new \InvalidArgumentException(\sprintf('"%s" is not translated by this bundle.', $row::class)),
        };
    }
}
