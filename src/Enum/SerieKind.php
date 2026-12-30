<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Enum;

// Books or planches, deciding which index lists the serie, null falling back to what it actually holds
enum SerieKind: string
{
    case Book = 'book';
    case Strip = 'strip';

    // The translation key of the kind's name, in the "book" domain
    public function label(): string
    {
        return 'label.' . $this->value;
    }
}
