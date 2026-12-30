<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Repository;

use c975L\BookBundle\Entity\Media;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends \Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository<\c975L\BookBundle\Entity\Media>
 */
class MediaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Media::class);
    }

    // The rows naming a stored file, whatever the owner they hang off - what the declared-files health check walks (see UiBundle's AbstractDeclaredFilesHealthCheckProvider)
    /** @return Media[] */
    public function findWithFilename(): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.name IS NOT NULL AND m.name != :empty')
            ->setParameter('empty', '')
            ->orderBy('m.name', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }

    // Every PDF of this bundle for the thumbnail check, matched on the stored name which alone tells the type
    /** @return Media[] */
    public function findPdfs(): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.name LIKE :pdf')
            ->setParameter('pdf', '%.pdf')
            ->orderBy('m.name', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }
}
