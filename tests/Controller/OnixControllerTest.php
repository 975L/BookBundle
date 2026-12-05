<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Controller;

use c975L\BookBundle\Controller\OnixController;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Repository\BookRepository;
use c975L\BookBundle\Service\BookOnixBuilder;
use c975L\BookBundle\Service\BookPendingVersions;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// The feed is served as XML, cached an hour, in the name of the publisher the settings give - the site's name for want of one - announcing the new versions waiting for their day, whose cover it serves until then
class OnixControllerTest extends TestCase
{
    /** @var array{books?: list<Book>, sender?: string, baseUrl?: string} what the builder was handed */
    private array $built = [];

    private string $cover = '';

    public function testTheFeedIsPublicXml(): void
    {
        $response = $this->createController(['book-onix-publisher' => 'Éditions Test'])->feed(Request::create('https://example.org/onix.xml'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('<ONIXMessage/>', $response->getContent());
        $this->assertSame('application/xml; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertTrue($response->headers->hasCacheControlDirective('public'));
        $this->assertSame('3600', $response->headers->getCacheControlDirective('max-age'));
        $this->assertSame('Éditions Test', $this->built['sender']);
        $this->assertSame('https://example.org', $this->built['baseUrl']);
    }

    public function testThePublisherFallsBackOnTheSiteName(): void
    {
        $this->createController(['book-onix-publisher' => ' ', 'site-name' => 'Mon site'])->feed(Request::create('https://example.org/onix.xml'));

        $this->assertSame('Mon site', $this->built['sender']);
    }

    public function testTheVersionsStillToComeAreAnnounced(): void
    {
        $this->createController([])->feed(Request::create('https://example.org/onix.xml'));

        $this->assertSame(['item-1', 'item-1 illustrated'], array_map(static fn (Book $book): ?string => $book->getTitle(), $this->built['books'] ?? []));
    }

    public function testTheCoverOfAVersionStillToComeIsServed(): void
    {
        $this->cover = (string) tempnam(sys_get_temp_dir(), 'cover');

        $response = $this->createController([])->forthcomingCover('item-1');
        unlink($this->cover);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->headers->hasCacheControlDirective('public'));
    }

    public function testNoOtherCoverIsServed(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->createController([])->forthcomingCover('item-2');
    }

    // A book hidden, in the trash or of a hidden serie leaves the feed, and its kept cover is served no more
    public function testNoCoverIsServedForABookTheFeedNoLongerSends(): void
    {
        $this->cover = (string) tempnam(sys_get_temp_dir(), 'cover');
        $this->expectException(NotFoundHttpException::class);

        try {
            $this->createController([])->forthcomingCover('item-3');
        } finally {
            unlink($this->cover);
        }
    }

    /** @param array<string, string> $configs */
    private function createController(array $configs): OnixController
    {
        $repository = $this->createStub(BookRepository::class);
        $repository->method('findAllForOnix')->willReturn([new Book()->setSlug('item-1')->setTitle('item-1')]);

        $builder = $this->createStub(BookOnixBuilder::class);
        $builder->method('build')->willReturnCallback(function (array $books, string $sender, string $baseUrl): string {
            $this->built = ['books' => $books, 'sender' => $sender, 'baseUrl' => $baseUrl];

            return '<ONIXMessage/>';
        });

        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): ?string => $configs[$key] ?? null);

        $pendingVersions = $this->createStub(BookPendingVersions::class);
        $pendingVersions->method('forthcoming')->willReturn([new Book()->setTitle('item-1 illustrated')]);
        $pendingVersions->method('cover')->willReturnCallback(fn (string $slug): ?string => '' !== $this->cover ? $this->cover : null);

        return new OnixController($repository, $builder, $configService, $pendingVersions);
    }
}
