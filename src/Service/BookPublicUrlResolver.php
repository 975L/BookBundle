<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\BookBundle\Entity\Serie;
use c975L\BookBundle\Routing\BookRoutePrefix;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// Single builder of public URLs via the router, passing prefix and "site-url" host since cron has no request
class BookPublicUrlResolver
{
    // Public route to the config entry of its first segment, public because BookLinkLocalizer uses the same map
    public const array ROUTE_PREFIXES = [
        'book_index' => 'book-route-books',
        'book_display' => 'book-route-book',
        'book_listen_index' => 'book-route-listen',
        'book_listen' => 'book-route-listen',
        'book_category_index' => 'book-route-categories',
        'book_category_display' => 'book-route-categories',
        'contributor_index' => 'book-route-contributors',
        'contributor_display' => 'book-route-contributor',
        'serie_index' => 'book-route-series',
        'serie_display' => 'book-route-series',
        'strip_index' => 'book-route-strips',
        'strip_serie_display' => 'book-route-strips',
        'strip_display' => 'book-route-strip',
    ];

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly BookRoutePrefix $routePrefix,
        private readonly LocalizedUrlGenerator $localizedUrlGenerator,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly SiteLocales $siteLocales,
    ) {
    }

    // Which of the two routes reads a serie, the one below the index listing its kind (see SerieKind): said once here rather than at each of the dozen places generating that url
    public static function serieRoute(Serie $serie): string
    {
        return $serie->isStripSerie() ? 'strip_serie_display' : 'serie_display';
    }

    // Null when "site-url" isn't configured yet, a sitemap accepting no relative url, and null too for a family this site doesn't serve
    public function resolve(string $route, array $parameters = []): ?string
    {
        $siteUrl = $this->siteUrl();
        $path = $this->resolvePath($route, $parameters);

        return null === $siteUrl || null === $path ? null : $siteUrl . $path;
    }

    // URL path without host, null when the family prefix is empty since a link would be dead
    public function resolvePath(string $route, array $parameters = []): ?string
    {
        $slug = self::ROUTE_PREFIXES[$route] ?? throw new \InvalidArgumentException(sprintf('The route "%s" is not one of this bundle\'s public routes.', $route));
        $prefix = $this->routePrefix->get($slug);
        if ('' === $prefix) {
            return null;
        }

        return $this->urlGenerator->generate(
            $route,
            [BookRoutePrefix::PREFIXES[$slug] => $prefix, ...$parameters],
            UrlGeneratorInterface::ABSOLUTE_PATH
        );
    }

    // Path in the page's language for templates, resolvePath() staying canonical for sitemap, hreflang and JSON-LD
    /** @param array<string, mixed> $parameters */
    public function resolveLocalizedPath(string $route, array $parameters = []): ?string
    {
        $slug = self::ROUTE_PREFIXES[$route] ?? throw new \InvalidArgumentException(sprintf('The route "%s" is not one of this bundle\'s public routes.', $route));
        $prefix = $this->routePrefix->get($slug);
        if ('' === $prefix) {
            return null;
        }

        // The prefix is passed rather than left to the request context, exactly as above: one rule for the two, and nothing to remember about which of them may run without a request
        return $this->localizedUrlGenerator->path($route, [BookRoutePrefix::PREFIXES[$slug] => $prefix, ...$parameters]);
    }

    // Absolute URL per language for sitemap alternates, empty if only itself, asked of the router since cron has no request
    /**
     * @param array<string, mixed> $parameters
     * @param list<string>         $locales
     *
     * @return array<string, string> hreflang => absolute url
     */
    public function resolveAlternates(string $route, array $parameters, array $locales): array
    {
        $siteUrl = $this->siteUrl();
        $default = $this->siteLocales->getDefaultLocale();
        if (null === $siteUrl || \count($locales) < 2 || !\in_array($default, $locales, true)) {
            return [];
        }

        $slug = self::ROUTE_PREFIXES[$route] ?? throw new \InvalidArgumentException(sprintf('The route "%s" is not one of this bundle\'s public routes.', $route));
        $prefix = $this->routePrefix->get($slug);
        if ('' === $prefix) {
            return [];
        }

        $parameters = [BookRoutePrefix::PREFIXES[$slug] => $prefix, ...$parameters];

        $alternates = [];
        foreach ($locales as $locale) {
            try {
                $alternates[$locale] = $siteUrl . ($locale === $default
                    ? $this->urlGenerator->generate($route, $parameters)
                    : $this->urlGenerator->generate($route . LocalizedUrlGenerator::LOCALIZED_SUFFIX, $parameters + ['_locale' => $locale]));
            } catch (RoutingExceptionInterface) {
                // No localised twin, or none answering for these parameters: there is no group to declare rather than a sitemap that cannot be written at all
                return [];
            }
        }

        return $alternates;
    }

    // The configured host without its trailing slash, null when unconfigured - every generated path already opens with a slash, and a "site-url" saved as "https://example.com/" would otherwise double it
    private function siteUrl(): ?string
    {
        $siteUrl = trim((string) $this->configService->get('site-url'));

        return '' === $siteUrl ? null : rtrim($siteUrl, '/');
    }
}
