<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Enum;

// Default edition kinds, stored as plain strings so sites can declare their own
enum BookEditionKind: string
{
    case Paper = 'paper';
    case Digital = 'digital';
    case Audio = 'audio';

    // The translation key of the edition's name, in the "book" domain
    public function label(): string
    {
        return 'label.edition_' . $this->value;
    }

    // Meaning of a site kind from its words: "audio" a recording, "digital", "ebook", "epub" or "pdf" a file, else a printed book
    public static function of(?string $kind): self
    {
        $kind = strtolower((string) $kind);

        return match (true) {
            str_contains($kind, 'audio') => self::Audio,
            str_contains($kind, 'digital'), str_contains($kind, 'ebook'), str_contains($kind, 'epub'), str_contains($kind, 'pdf') => self::Digital,
            default => self::Paper,
        };
    }

    /** @return array<string, string> kind => label */
    public static function defaults(): array
    {
        $defaults = [];
        foreach (self::cases() as $case) {
            $defaults[$case->value] = $case->label();
        }

        return $defaults;
    }
}
