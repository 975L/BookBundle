<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Mcp;

use c975L\BookBundle\Contract\TrashableInterface;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookCategory;
use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Contributor;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Mcp\McpGuard;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\String\Slugger\AsciiSlugger;

// What every catalog tool shares: the role of its screen, a row found by its kind and id, a unique slug, the account stamped as last editor and the entity's constraints run before the flush
class CatalogRows
{
    // The rows an agent names by kind, as the tools and the trash take them
    public const array KINDS = [
        'book' => Book::class,
        'serie' => Serie::class,
        'contributor' => Contributor::class,
        'character' => Character::class,
        'strip' => Strip::class,
        'category' => BookCategory::class,
    ];

    // Rows a list gives at most
    public const int LIMIT = 50;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly McpGuard $guard,
        private readonly Security $security,
        private readonly ClockInterface $clock,
    ) {
    }

    // Writing the catalog is the editor's business, as on its screens
    public function editor(): void
    {
        $this->guard->role('site-role-editor', 'This account may not work on the catalog.');
    }

    // Publishing, showing, hiding and deleting are the administrator's
    public function admin(): void
    {
        $this->guard->role('site-role-admin', 'Only an administrator publishes, shows, hides or deletes in the catalog.');
    }

    // A row by its kind and id, one in the trash answering as unknown unless asked for
    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    public function find(string $class, int $id, bool $trashed = false): object
    {
        $row = $this->entityManager->find($class, $id);
        if (!$row instanceof $class || ($row instanceof TrashableInterface && $row->isDeleted() !== $trashed)) {
            throw new ToolCallException(sprintf('No %s %d%s.', $this->kindOf($class), $id, $trashed ? ' in the trash' : ''));
        }

        return $row;
    }

    // The class an agent names by its kind, refused when unknown or not among those allowed
    /**
     * @param list<string> $allowed
     *
     * @return class-string
     */
    public function classOf(string $kind, array $allowed): string
    {
        if (!\in_array($kind, $allowed, true)) {
            throw new ToolCallException(sprintf('The kind is one of %s.', implode(', ', $allowed)));
        }

        return self::KINDS[$kind];
    }

    // The rows of a family whose name holds the words, the trash left aside, first by their position then the latest
    /**
     * @param class-string $class
     *
     * @return list<object>
     */
    public function search(string $class, string $field, ?string $search, ?\Closure $narrow = null): array
    {
        $builder = $this->entityManager->getRepository($class)->createQueryBuilder('r')
            ->setMaxResults(self::LIMIT);
        if (is_subclass_of($class, TrashableInterface::class)) {
            $builder->andWhere('r.isDeleted = false');
        }
        if (property_exists($class, 'position')) {
            $builder->addOrderBy('r.position', \SortDirection::Ascending);
        }
        $builder->addOrderBy('r.id', \SortDirection::Descending);
        $words = trim((string) $search);
        if ('' !== $words) {
            $builder->andWhere(sprintf('r.%s LIKE :words', $field))->setParameter('words', '%' . addcslashes($words, '%_') . '%');
        }
        if (null !== $narrow) {
            $narrow($builder);
        }

        return $builder->getQuery()->getResult();
    }

    // A slug from the name, a number added while another row of the family holds it
    /** @param class-string $class */
    public function slug(string $class, string $name, int $max): string
    {
        $base = mb_substr(strtolower(new AsciiSlugger()->slug($name)->toString()), 0, $max - 5);
        $root = '' === $base ? $this->kindOf($class) : $base;
        $slug = $root;
        $number = 2;
        while (null !== $this->entityManager->getRepository($class)->findOneBy(['slug' => $slug])) {
            $slug = $root . '-' . $number++;
        }

        return $slug;
    }

    // A text trimmed and cut to its column, null when empty; null itself meaning "not given" is the caller's
    public static function text(?string $value, ?int $max = null): ?string
    {
        $text = trim((string) $value);
        if ('' === $text) {
            return null;
        }

        return null === $max ? $text : mb_substr($text, 0, $max);
    }

    // A name that cannot be empty, cut to its column
    public static function name(string $value, int $max, string $what): string
    {
        $name = self::text($value, $max);
        if (null === $name) {
            throw new ToolCallException(sprintf('The %s is empty.', $what));
        }

        return $name;
    }

    // A day typed by the agent, YYYY-MM-DD, null when empty
    public static function day(string $day): ?\DateTimeImmutable
    {
        $text = trim($day);
        if ('' === $text) {
            return null;
        }
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $text);
        if (false === $parsed || $parsed->format('Y-m-d') !== $text) {
            throw new ToolCallException('The day is written YYYY-MM-DD.');
        }

        return $parsed;
    }

    // A new row stamped as its screen does, checked and saved
    public function create(object $row): object
    {
        $now = $this->clock->now();
        if (method_exists($row, 'setCreation')) {
            $row->setCreation($now);
        }
        $this->touch($row);
        $this->guard->valid($row);
        $this->entityManager->persist($row);
        $this->entityManager->flush();

        return $row;
    }

    // A changed row stamped as its screen does, checked and saved
    public function save(object $row): object
    {
        $this->touch($row);
        $this->guard->valid($row);
        $this->entityManager->flush();

        return $row;
    }

    // The day of the clock, for a publication
    public function today(): \DateTimeImmutable
    {
        return $this->clock->now()->setTime(0, 0);
    }

    // The account named as last editor and the day of the change, where the row keeps them
    private function touch(object $row): void
    {
        if (method_exists($row, 'setModification')) {
            $row->setModification($this->clock->now());
        }
        $user = $this->security->getUser();
        if (method_exists($row, 'setUser')) {
            $row->setUser($user instanceof UserInterface ? $user : null);
        }
    }

    // The kind an agent names a family by
    /** @param class-string $class */
    private function kindOf(string $class): string
    {
        return (string) array_search($class, self::KINDS, true) ?: 'row';
    }
}
