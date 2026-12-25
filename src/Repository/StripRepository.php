<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Repository;

use c975L\BookBundle\Entity\Character;
use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Entity\Strip;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Strip>
 *
 * @method Strip|null find($id, $lockMode = null, $lockVersion = null)
 * @method Strip|null findOneBy(array $criteria, array $orderBy = null)
 * @method Strip[]    findAll()
 * @method Strip[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StripRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Strip::class);
    }

    // The owners of the given Block rows, their blocks joined: what the front-end "Edit this block" hover button needs to reach the screen a block is composed on (see BookBlockEditUrlProvider)
    /**
     * @param int[] $blockIds
     *
     * @return Strip[]
     */
    public function findByBlockIds(array $blockIds): array
    {
        if ([] === $blockIds) {
            return [];
        }

        return $this->createQueryBuilder('e')
            ->select('e, b')
            ->innerJoin('e.blocks', 'b')
            ->andWhere('b.id IN (:blockIds)')
            ->setParameter('blockIds', $blockIds)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findAllPublished(?int $number = null): array
    {
        $query = $this->publishedQueryBuilder();

        if (null !== $number) {
            $query->setMaxResults($number);
        }

        return $this->withMedias($query->getQuery()->getResult());
    }

    // The published planches not posted yet, the latest first - what a post's content is chosen among
    /**
     * @param list<string> $excludedIds
     *
     * @return list<Strip>
     */
    public function findPostableLatest(array $excludedIds, int $limit): array
    {
        $query = $this->publishedQueryBuilder()->setMaxResults($limit);

        if ([] !== $excludedIds) {
            $query->andWhere('s.id NOT IN (:excluded)')->setParameter('excluded', array_map(intval(...), $excludedIds));
        }

        return array_values($this->withMedias($query->getQuery()->getResult()));
    }

    // Every planche a reader can open, the latest published first
    private function publishedQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.serie', 'serie')
            ->andWhere('s.isDeleted = false')
            // Every listing below carries the same pair: a planche set aside by its editor is off the site exactly as long as the box is ticked - out of the lists, out of the navigation from one planche to the next, out of the sitemap at its next run (see Entity\Trait\HideableTrait)
            ->andWhere('s.hidden = false')
            // A planche of a serie set aside is no more shown than the serie telling it: reading it here covers every way a row is written - the form, the index switch, the import and the fixtures - where a guard on each of them would not. The listings narrowed to one serie below are already reached through that serie's own page, which answers 404 when it is set aside
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('s.published IS NOT NULL')
            ->andWhere('s.published <= :now')
            ->orderBy('s.published', \SortDirection::Descending)
            // Two planches published the same day are read newest first all the same, on the id the navigation from one to the next ties on too (see findPreviousNext) - a number is nullable where an id never is
            ->addOrderBy('s.id', \SortDirection::Descending)
            ->setParameter('now', new \DateTimeImmutable())
        ;
    }

    // "$character": the same listing, narrowed down to who speaks - the filter the chips of a serie's page lay (see Strip:Characters)
    public function findAllPublishedBySerie(Serie $serie, ?int $number = null, ?string $character = null): array
    {
        // The thumbnails each card shows, read in one query for the whole list rather than one per card
        return $this->withMedias($this->serieQueryBuilder($serie, $character)->setMaxResults($number)->getQuery()->getResult());
    }

    // One page of that listing, cut in SQL rather than out of every planche of the serie
    /** @return Strip[] */
    public function findPagePublishedBySerie(Serie $serie, int $offset, int $limit, ?string $character = null): array
    {
        return $this->withMedias($this->serieQueryBuilder($serie, $character)
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult());
    }

    // How many planches that listing holds
    public function countPublishedBySerie(Serie $serie, ?string $character = null): int
    {
        return (int) $this->serieQueryBuilder($serie, $character)
            ->select('COUNT(s.id)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    // A few planches of a serie drawn at random: the ids drawn first, then those planches alone, in the order drawn
    /** @return list<Strip> */
    public function findRandomPublishedBySerie(Serie $serie, int $number): array
    {
        $ids = $this->serieQueryBuilder($serie)->select('s.id')->getQuery()->getSingleColumnResult();
        shuffle($ids);
        $ids = \array_slice($ids, 0, $number);

        if ([] === $ids) {
            return [];
        }

        $strips = $this->withMedias($this->findBy(['id' => $ids]));
        $drawn = array_flip($ids);
        usort($strips, static fn (Strip $a, Strip $b): int => $drawn[$a->getId()] <=> $drawn[$b->getId()]);

        return $strips;
    }

    // The planches of a serie a reader can open, those a character speaks in when one is named
    private function serieQueryBuilder(Serie $serie, ?string $character = null): QueryBuilder
    {
        $query = $this->createQueryBuilder('s')
            ->andWhere('s.serie = :serie')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('s.published IS NOT NULL')
            ->andWhere('s.published <= :now')
            // The latest published first, as in the listing of all planches: a serie holding hundreds of them opens on what has just come out
            ->orderBy('s.number', \SortDirection::Descending)
            ->addOrderBy('s.published', \SortDirection::Descending)
            ->addOrderBy('s.id', \SortDirection::Descending)
            ->setParameter('serie', $serie)
            ->setParameter('now', new \DateTimeImmutable())
        ;

        if (null !== $character && '' !== $character) {
            // An EXISTS and not a join: a slug is unique within its serie only, and two characters sharing one would list the planche twice, the count and the pages with it
            $query
                ->andWhere('EXISTS (SELECT c.id FROM ' . Character::class . ' c INNER JOIN c.strips cs WHERE cs = s AND c.slug = :character)')
                ->setParameter('character', $character)
            ;
        }

        return $query;
    }

    public function findAllByCharacter(string $character): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.serie', 'serie')
            ->innerJoin('s.characters', 'c')
            ->andWhere('c.slug = :character')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('s.published IS NOT NULL')
            ->andWhere('s.published <= :now')
            ->orderBy('s.published', \SortDirection::Descending)
            ->addOrderBy('s.id', \SortDirection::Descending)
            ->setParameter('character', $character)
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->getResult()
        ;
    }

    // Whether a planche waits for a date still ahead, read for the same reason as BookRepository::hasScheduled(): a serie publishing one a week always has the next one dated, and an entry cached today would hold it back on the day it comes out
    public function hasScheduled(): bool
    {
        return [] !== $this->createQueryBuilder('s')
            ->select('s.id')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('s.published > :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(1)
            ->getQuery()
            ->getResult()
        ;
    }

    // The planche a number leads to, which a numbered url and a short link both ask for (see StripController::shortcut()) - a planche has no version replacing it, so its number names it alone. The same filters as the rest of the catalog: a number leads to what reads today, never to a draft or to a planche in the trash - which would answer 404 while the published planche bearing that number would never be reached
    public function findOneByNumber(int $number): ?Strip
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.serie', 'serie')
            ->andWhere('s.number = :number')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('s.published IS NOT NULL')
            ->andWhere('s.published <= :now')
            ->setParameter('number', $number)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('s.id', \SortDirection::Ascending)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    // The one planche whose slug opens on what was asked, with the filters of findOneByNumber(): null when too short to tell or when two planches open alike (see BookRepository::findOneBySlugPrefix())
    public function findOneBySlugPrefix(string $prefix): ?Strip
    {
        if (\strlen($prefix) < BookRepository::SLUG_PREFIX_MIN_LENGTH) {
            return null;
        }

        $strips = $this->createQueryBuilder('s')
            ->leftJoin('s.serie', 'serie')
            ->andWhere('s.slug LIKE :prefix')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('s.published IS NOT NULL')
            ->andWhere('s.published <= :now')
            ->setParameter('prefix', addcslashes($prefix, '%_\\') . '%')
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(2)
            ->getQuery()
            ->getResult()
        ;

        return 1 === \count($strips) ? $strips[0] : null;
    }

    public function findPreviousNext(Strip $strip): array
    {
        $previous = $this->createQueryBuilder('s')
            ->andWhere('s.serie = :serie')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('s.published IS NOT NULL')
            ->andWhere('s.published <= :now')
            ->andWhere('s.published < :current OR (s.published = :current AND s.id < :id)')
            ->orderBy('s.published', \SortDirection::Descending)
            ->addOrderBy('s.id', \SortDirection::Descending)
            ->setMaxResults(1)
            ->setParameter('serie', $strip->getSerie())
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('current', $strip->getPublished())
            ->setParameter('id', $strip->getId())
            ->getQuery()
            ->getOneOrNullResult()
        ;

        $next = $this->createQueryBuilder('s')
            ->andWhere('s.serie = :serie')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('s.published IS NOT NULL')
            ->andWhere('s.published <= :now')
            ->andWhere('s.published > :current OR (s.published = :current AND s.id > :id)')
            ->orderBy('s.published', \SortDirection::Ascending)
            ->addOrderBy('s.id', \SortDirection::Ascending)
            ->setMaxResults(1)
            ->setParameter('serie', $strip->getSerie())
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('current', $strip->getPublished())
            ->setParameter('id', $strip->getId())
            ->getQuery()
            ->getOneOrNullResult()
        ;

        // At either end the serie loops rather than stopping: from the last planche the reader goes back to the first, and the bar keeps its three places filled instead of showing a hole. A serie of one loops on itself, which is no navigation at all, so it keeps its nulls
        $previous ??= $this->findEnd($strip, \SortDirection::Descending);
        $next ??= $this->findEnd($strip, \SortDirection::Ascending);

        return ['previous' => $previous, 'next' => $next];
    }

    // The first or the last planche of the serie the given one belongs to, whichever end the loop asks for
    private function findEnd(Strip $strip, \SortDirection $direction): ?Strip
    {
        $end = $this->createQueryBuilder('s')
            ->andWhere('s.serie = :serie')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('s.published IS NOT NULL')
            ->andWhere('s.published <= :now')
            ->orderBy('s.published', $direction)
            ->addOrderBy('s.id', $direction)
            ->setMaxResults(1)
            ->setParameter('serie', $strip->getSerie())
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->getOneOrNullResult()
        ;

        return $end === $strip ? null : $end;
    }

    // The images a feed or a post reads, loaded in one query for the whole list rather than one per planche (see Strip::getRepresentativeMedia()). Kept out of the listing queries themselves, as the covers of the books are (see BookCoversTrait): a to-many join multiplies the rows their setMaxResults() then cuts
    /**
     * @param Strip[] $strips
     *
     * @return Strip[] The same planches, in the same order, their medias already loaded
     */
    private function withMedias(array $strips): array
    {
        $ids = array_values(array_filter(array_map(static fn (Strip $strip): ?int => $strip->getId(), $strips)));

        if ([] === $ids) {
            return $strips;
        }

        // The result is dropped on purpose: hydrating it fills the medias collection of the very planches the caller already holds
        $this->createQueryBuilder('s')
            ->select('s', 'medias')
            ->leftJoin('s.medias', 'medias')
            ->andWhere('s.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;

        return $strips;
    }

    // The characters speaking in one serie, each named once - the ones its own listing offers to filter on, which is who actually speaks in a published planche and not everyone the serie declares. Entities rather than a name and a slug, so the language being read can be laid over them (see BookTranslator::apply), and rooted on the character since Doctrine selects no joined entity without its root
    /** @return list<Character> */
    public function findCharactersBySerie(Serie $serie): array
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select('c')
            ->distinct()
            ->from(Character::class, 'c')
            ->innerJoin('c.strips', 's')
            ->andWhere('s.serie = :serie')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('s.published IS NOT NULL')
            ->andWhere('s.published <= :now')
            ->orderBy('c.name', \SortDirection::Ascending)
            ->setParameter('serie', $serie)
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->getResult()
        ;
    }

    // "$serieId": the search a serie's own page carries, which looks inside that serie alone - the same field asks the whole site elsewhere (see strip/index.html.twig)
    public function search(string $query, ?int $serieId = null): array
    {
        if (empty($query)) {
            return [];
        }

        // Who speaks is a relation since the characters became entities: joined and matched on their name, each planche counted once however many of them match
        $builder = $this->createQueryBuilder('s')
            ->leftJoin('s.serie', 'serie')
            ->leftJoin('s.characters', 'c')
            ->distinct()
        ;

        if (null !== $serieId) {
            $builder
                ->andWhere('s.serie = :serie')
                ->setParameter('serie', $serieId)
            ;
        }

        return $builder
            // The summary too: a planche is looked for by what is said in it as much as by its title or by who says it - and a title numbering the plate ("Réplique 042") answers nothing a visitor would type
            ->andWhere('s.title LIKE :query OR c.name LIKE :query OR s.summary LIKE :query')
            ->andWhere('s.isDeleted = false')
            ->andWhere('s.hidden = false')
            ->andWhere('serie IS NULL OR serie.hidden = false')
            ->andWhere('s.published IS NOT NULL')
            ->andWhere('s.published <= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('s.published', \SortDirection::Descending)
            ->addOrderBy('s.id', \SortDirection::Descending)
            ->getQuery()
            ->getResult()
        ;
    }
}
