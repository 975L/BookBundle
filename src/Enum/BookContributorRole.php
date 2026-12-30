<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Enum;

// Default contributor roles, stored as plain strings so sites can add any, excluding author and illustrator which are book columns
enum BookContributorRole: string
{
    case Narrator = 'narrator';
    case Translator = 'translator';

    // The translation key of the role's name, in the "book" domain
    public function label(): string
    {
        return 'label.role_' . $this->value;
    }

    /** @return array<string, string> role => label */
    public static function defaults(): array
    {
        $defaults = [];
        foreach (self::cases() as $case) {
            $defaults[$case->value] = $case->label();
        }

        return $defaults;
    }
}
