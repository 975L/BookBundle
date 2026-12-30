<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Contract;

// Site additions to the catalog, its vocabulary and book fields, implemented by the app via the "book.customization_provider" tag
interface BookCustomizationProviderInterface
{
    // File kinds offered by the media form, empty falling back to BookMediaKind, declared only for kinds the bundle does not know
    /** @return array<string, string> kind => label (a plain label or a translation key of the "book" domain) */
    public function getMediaKinds(): array;

    // Editions the site publishes, each a BookEdition with its own ISBN, a format not a text version, empty falling back to BookEditionKind
    /** @return array<string, string> kind => label (a plain label or a translation key of the "book" domain) */
    public function getEditionKinds(): array;

    // Contributor roles beyond author and illustrator, which are book columns, empty falling back to BookContributorRole
    /** @return array<string, string> role => label (a plain label or a translation key of the "book" domain) */
    public function getContributorRoles(): array;

    // Platforms for books, each with name, BookLinkGroup card and icon path, empty falling back to BookLinkKind
    /** @return array<string, array{label: string, group: string, icon: string}> kind => platform */
    public function getLinkKinds(): array;

    // Levels for printable documents, used as kind and thumbnail caption in order, empty captioning each by its title
    /** @return array<string, string> kind => label (a plain label or a translation key of the "book" domain) */
    public function getPrintableKinds(): array;

    // Book page layout by section key, order being the page order, sections cached until change or midnight unless "cache" forbids
    /** @return array<string, array{anchor?: string, label?: string, intro?: string, domain?: string, icon?: array<int, string|int>, animation?: string, template?: string, form?: string, field?: string, filename?: string, cache?: bool}> */
    public function getSections(): array;

    // Form type mapped on Book::$data for the site's own book fields, null when it adds none
    /** @return class-string|null */
    public function getDataFormType(): ?string;
}
