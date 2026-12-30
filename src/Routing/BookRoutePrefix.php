<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Routing;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\Routing\Attribute\AsRoutingConditionService;
use Symfony\Contracts\Service\ResetInterface;

// Route first segments edited in back office and read per request, an empty value disabling the pair instead of a default
#[AsRoutingConditionService(alias: self::ALIAS)]
class BookRoutePrefix implements ResetInterface
{
    public const string ALIAS = 'book_route_prefix';

    // The condition of every listening route, the pages and their JSON alike: one copy, so neither is served without the other (see ListenController and ListenJsonController)
    public const string LISTEN_CONDITION = "service('" . self::ALIAS . "').matches('book-route-listen', params['listen_prefix'])";

    // Prefix config slug to route parameter, one pair per family except series under their index, plus two short links
    public const array PREFIXES = [
        'book-route-books' => 'books_prefix',
        'book-route-book' => 'book_prefix',
        'book-route-series' => 'series_prefix',
        'book-route-categories' => 'categories_prefix',
        'book-route-contributors' => 'contributors_prefix',
        'book-route-contributor' => 'contributor_prefix',
        'book-route-strips' => 'strips_prefix',
        'book-route-strip' => 'strip_prefix',
        'book-route-book-shortcut' => 'book_shortcut',
        'book-route-strip-shortcut' => 'strip_shortcut',
        // The books that can be listened to, and each one played below it ("/ecouter/{slug}") - empty by default, the listening pages being a site's choice (see ListenController)
        'book-route-listen' => 'listen_prefix',
    ];

    /** @var array<string, string> */
    private array $prefixes = [];

    public function __construct(
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // Empty when unset, so the routes match nothing, read once per request
    public function get(string $slug): string
    {
        return $this->prefixes[$slug] ??= trim((string) $this->configService->get($slug), " \t\n\r\0\x0B/");
    }

    // Route condition check, without which "/{book_prefix}/{slug}" would swallow every two-segment url
    public function matches(string $slug, mixed $segment): bool
    {
        $prefix = $this->get($slug);

        return '' !== $prefix && is_string($segment) && $segment === $prefix;
    }

    // Whether a family is served here at all, which the sitemap and the menu targets ask before offering its pages
    public function isEnabled(string $slug): bool
    {
        return '' !== $this->get($slug);
    }

    // Dropped between two requests so a worker runtime (FrankenPHP, RoadRunner...) still picks up a prefix changed in the dashboard
    public function reset(): void
    {
        $this->prefixes = [];
    }
}
