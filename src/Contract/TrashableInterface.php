<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Contract;

// Implemented by serie, book and strip, only trashed on deletion, so BookTrashManager handles all three alike
interface TrashableInterface
{
    public function getId(): ?int;

    public function getSlug(): ?string;

    public function isDeleted(): bool;

    public function setIsDeleted(bool $isDeleted): static;

    public function setModification(\DateTimeInterface $modification): static;
}
