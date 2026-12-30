<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Contract;

// One platform link, a kind from the site's vocabulary plus the full address, read the same way for books and people
interface PlatformLinkInterface
{
    public function getKind(): ?string;

    public function getUrl(): ?string;
}
