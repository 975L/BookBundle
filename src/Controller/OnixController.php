<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Controller;

use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Enum\BookChannel;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Routing\BookRoutePrefix;
use c975L\BookBundle\Service\BookOnixBuilder;
use c975L\BookBundle\Service\BookPendingVersions;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

// The catalog as a public ONIX 3.0 feed, the editions ticked "ONIX" alone (see BookChannel), the books still to come included, new versions waiting for their day among them - what a store, or a script uploading to one, reads (see BookOnixBuilder). Served at the address the "book-route-onix" entry names ("onix.xml"), empty by default: a site turns its feed on by naming it, the same way as the listening pages
class OnixController extends AbstractController
{
    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly BookOnixBuilder $onixBuilder,
        private readonly ConfigServiceInterface $configService,
        private readonly BookPendingVersions $pendingVersions,
    ) {
    }

    // The publisher the feed speaks for is the "book-onix-publisher" entry, the site's name for want of one (see BookOnixBuilder::publisher())
    #[Route(
        '/{onix_prefix}',
        name: 'book_onix',
        methods: ['GET'],
        condition: "service('" . BookRoutePrefix::ALIAS . "').matches('book-route-onix', params['onix_prefix'])"
    )]
    public function feed(Request $request): Response
    {
        $books = $this->bookRepository->findAllForOnix();
        $xml = $this->onixBuilder->build([...$books, ...$this->pendingVersions->forthcoming($books)], BookOnixBuilder::publisher($this->configService), $request->getSchemeAndHttpHost(), static fn (BookEdition $edition): bool => $edition->hasChannel(BookChannel::Onix));

        $response = new Response($xml, Response::HTTP_OK, ['Content-Type' => 'application/xml; charset=UTF-8']);
        $response->setPublic();
        $response->setMaxAge(3600);

        return $response;
    }

    // The cover of a new version still to come, which the feed points the stores to before the version is out; a 404 for any other, for a book the feed no longer sends (hidden, in the trash, its serie hidden), or once the version is out and its cover served with the book
    #[Route(
        '/{onix_prefix}/{slug}/cover.{extension}',
        name: 'book_onix_forthcoming_cover',
        requirements: ['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*', 'extension' => 'jpg|jpeg|png|webp'],
        methods: ['GET'],
        condition: "service('" . BookRoutePrefix::ALIAS . "').matches('book-route-onix', params['onix_prefix'])"
    )]
    public function forthcomingCover(string $slug): BinaryFileResponse
    {
        $sent = array_any($this->bookRepository->findAllForOnix(), static fn (Book $book): bool => $slug === $book->getSlug());
        $file = $sent ? $this->pendingVersions->cover($slug) : null;
        if (null === $file) {
            throw new NotFoundHttpException();
        }

        $response = new BinaryFileResponse($file);
        $response->setPublic();
        $response->setMaxAge(3600);

        return $response;
    }
}
