<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Enum;

// The card a link prints in on the book page, the shop one including the site's own shop beside digital bookshops
enum BookLinkGroup: string
{
    case Epub = 'epub';
    case Audio = 'audio';
    case Podcast = 'podcast';
    case Video = 'video';
}
