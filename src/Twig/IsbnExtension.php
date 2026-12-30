<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Twig;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Twig\Attribute\AsTwigFilter;

// ISBN hyphenation from roots the site declares, since cut points vary and cannot be deduced from the number
class IsbnExtension
{
    // The roots the publisher was granted, one per line and hyphenated as they are printed
    private const string PREFIXES_CONFIG = 'book-isbn-prefixes';

    public function __construct(private readonly ConfigServiceInterface $configService)
    {
    }

    // Hyphenates on a declared root, else no hyphens, since wrong ones read as another publisher's ISBN
    #[AsTwigFilter('isbn')]
    public function isbnFilter(mixed $data): string
    {
        $digits = self::digits((string) $data);
        $root = $this->root($digits);

        if (null === $root) {
            return $digits;
        }

        $rest = substr($digits, \strlen(self::digits($root)));

        return $root . '-' . substr($rest, 0, -1) . '-' . substr($rest, -1);
    }

    // Longest declared root that leaves room for publication and check digit
    private function root(string $digits): ?string
    {
        $declared = (string) $this->configService->get(self::PREFIXES_CONFIG);
        $found = null;

        foreach (preg_split('/[\r\n,;]+/', $declared) ?: [] as $root) {
            $root = trim($root);
            $length = \strlen(self::digits($root));

            if (0 === $length || $length > \strlen($digits) - 2 || !str_starts_with($digits, self::digits($root))) {
                continue;
            }

            if (null === $found || $length > \strlen(self::digits($found))) {
                $found = $root;
            }
        }

        return $found;
    }

    // A number read through its digits alone and the X check digit of an ISBN-10, an ISBN being stored bare and declared hyphenated
    private static function digits(string $value): string
    {
        return strtoupper(preg_replace('/[^0-9X]/i', '', $value) ?? '');
    }
}
