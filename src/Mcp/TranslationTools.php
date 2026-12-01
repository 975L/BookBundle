<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Mcp;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Entity\BookSettings;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Service\BookTranslator;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The catalog's texts in the site's other languages, for an editor, as the language screens write them: a text left empty falling back on the one the row was written in
class TranslationTools
{
    public function __construct(
        private readonly CatalogRows $rows,
        private readonly BookTranslator $bookTranslator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // What a row says in each language besides its own, with the texts it was written in
    /**
     * @param string $kind book, serie, contributor, character, strip, category or settings
     * @param ?int   $id   id of the row, none for the settings
     *
     * @return array{locales: list<string>, source: array<string, ?string>, translations: array<string, array<string, ?string>>}
     */
    public function get(string $kind, ?int $id = null): array
    {
        $this->rows->editor();
        $row = $this->row($kind, $id);
        $source = [];
        foreach ($this->bookTranslator->fields($row) as $field) {
            $source[$field] = $row->getUntranslated($field);
        }

        return ['locales' => $this->bookTranslator->getTranslatableLocales(), 'source' => $source, 'translations' => $this->bookTranslator->all($row)];
    }

    // A row's texts written in one language, only the fields given, an empty one taking the language back to the source text
    /**
     * @param string                $kind   book, serie, contributor, character, strip, category or settings
     * @param string                $locale the language written, one of those the site offers besides its own
     * @param array<string, string> $values the texts by field, as get names them
     * @param ?int                  $id     id of the row, none for the settings
     *
     * @return array{translations: array<string, array<string, ?string>>}
     */
    public function write(string $kind, string $locale, array $values, ?int $id = null): array
    {
        $this->rows->editor();
        if (!\in_array($locale, $this->bookTranslator->getTranslatableLocales(), true)) {
            throw new ToolCallException(sprintf('The language is one of %s.', implode(', ', $this->bookTranslator->getTranslatableLocales()) ?: 'none: the site speaks a single language'));
        }
        $row = $this->row($kind, $id);
        $fields = $this->bookTranslator->fields($row);
        $unknown = array_diff(array_keys($values), $fields);
        if ([] !== $unknown) {
            throw new ToolCallException(sprintf('This row translates %s.', implode(', ', $fields)));
        }
        $this->bookTranslator->store($row, $locale, array_map(static fn (mixed $value): string => (string) $value, $values));

        return ['translations' => $this->bookTranslator->all($row)];
    }

    // The row a translation is of, the settings being the single row of the catalog page
    private function row(string $kind, ?int $id): Book | BookCategory | BookSettings | Character | Contributor | Serie | Strip
    {
        if ('settings' === $kind) {
            return $this->entityManager->getRepository(BookSettings::class)->findOneBy([]) ?? throw new ToolCallException('The catalog page has no settings yet: write its intro first.');
        }
        if (null === $id) {
            throw new ToolCallException('Give the id of the row.');
        }

        $row = $this->rows->find($this->rows->classOf($kind, array_keys(CatalogRows::KINDS)), $id);
        \assert($row instanceof Book || $row instanceof BookCategory || $row instanceof Character || $row instanceof Contributor || $row instanceof Serie || $row instanceof Strip);

        return $row;
    }
}
