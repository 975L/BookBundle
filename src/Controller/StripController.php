<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Controller;

use c975L\BookBundle\Entity\Strip;
use c975L\BookBundle\Routing\BookRoutePrefix;
use c975L\BookBundle\Service\BookTranslatedLocales;
use c975L\BookBundle\Service\BookTranslator;
use c975L\BookBundle\Service\SerieServiceInterface;
use c975L\BookBundle\Service\StripServiceInterface;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\Routing\Attribute\Route;

// Same as BookController: the first segment is a ConfigBundle entry, empty when the strips are not served here (see BookRoutePrefix)
class StripController extends AbstractController
{
    private const string INDEX_CONDITION = "service('" . BookRoutePrefix::ALIAS . "').matches('book-route-strips', params['strips_prefix'])";

    private const string DISPLAY_CONDITION = "service('" . BookRoutePrefix::ALIAS . "').matches('book-route-strip', params['strip_prefix'])";

    private const string SHORTCUT_CONDITION = "service('" . BookRoutePrefix::ALIAS . "').matches('book-route-strip-shortcut', params['strip_shortcut'])";

    public function __construct(
        private readonly BookTranslatedLocales $translatedLocales,
        private readonly BookTranslator $bookTranslator,
        private readonly LocalizedRouteNegotiator $negotiator,
        private readonly LocalizedUrlGenerator $localizedUrlGenerator,
        private readonly SerieServiceInterface $serieService,
        private readonly StripServiceInterface $stripService,
    ) {
    }

    // Lists strip series rather than planches, which are read inside their serie, avoiding one set at two addresses
    #[Route(
        '/{_locale}/{strips_prefix}',
        name: 'strip_index_localized',
        requirements: ['_locale' => '%c975l_config.locales_pattern%'],
        methods: ['GET'],
        condition: self::INDEX_CONDITION
    )]
    #[Route(
        '/{strips_prefix}',
        name: 'strip_index',
        methods: ['GET'],
        condition: self::INDEX_CONDITION
    )]
    public function index(Request $request): Response
    {
        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $this->translatedLocales->forIndex(), 'strip_index');
        if (null !== $askedLanguage) {
            return $this->negotiator->vary($request, $askedLanguage);
        }

        $series = $this->serieService->findWithStripsPaginated($request->query);

        // The language being read laid over the titles and summaries, for this render and no longer (see BookTranslator::apply)
        $this->bookTranslator->apply($series);

        return $this->negotiator->vary($request, $this->render(
            '@c975LBook/strip/index.html.twig',
            ['series' => $series]
        ));
    }

    // Resolves the slug here so an unknown planche url can fall back on its number or slug start instead of a 404
    #[Route(
        '/{_locale}/{strip_prefix}/{slug}',
        name: 'strip_display_localized',
        requirements: [
            '_locale' => '%c975l_config.locales_pattern%',
            'slug' => '^([a-z0-9\-]+)',
        ],
        methods: ['GET'],
        condition: self::DISPLAY_CONDITION
    )]
    #[Route(
        '/{strip_prefix}/{slug}',
        name: 'strip_display',
        requirements: ['slug' => '^([a-z0-9\-]+)'],
        methods: ['GET'],
        condition: self::DISPLAY_CONDITION
    )]
    public function display(string $slug, Request $request): Response
    {
        $strip = $this->stripService->findOneBySlug($slug);

        // No planche has this slug, tried before legacy numbered or truncated urls so a slug like "003" is still served
        if (null === $strip) {
            return $this->fallbackRedirect($slug);
        }

        // A strip in the trash is off the site, and says so (see BookController::display() for why 410 and not 404)
        if ($strip->isDeleted()) {
            throw new GoneHttpException();
        }

        // A planche set aside by its editor, or told in a serie set aside, is off the site for as long as the box is ticked (see BookController::display() for why 404 and not 410)
        if (!$strip->isShownInCatalog()) {
            throw $this->createNotFoundException();
        }

        // A strip that has never been published is not publicly reachable
        if (null === $strip->getPublished()) {
            throw $this->createNotFoundException();
        }

        $locales = $this->translatedLocales->forStrip($strip);

        // A planche not written in the language of the url moves to the one it was written in rather than answering 404: the arrows and the cards of a page read in that language still link to it
        if (!$this->negotiator->isTranslated($request, $locales)) {
            return $this->redirectToRoute('strip_display', ['slug' => $slug], Response::HTTP_MOVED_PERMANENTLY);
        }

        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $locales, 'strip_display', ['slug' => $slug]);
        if (null !== $askedLanguage) {
            return $this->negotiator->vary($request, $askedLanguage);
        }

        $previousNext = $this->stripService->findPreviousNext($strip);

        // The planche, the serie telling it, the people it names and the two planches beside it, all read on this page (see BookTranslator::apply)
        $this->bookTranslator->apply(array_filter([$strip, $strip->getSerie(), ...$strip->getCharacters(), $previousNext['previous'], $previousNext['next']]));

        return $this->negotiator->vary($request, $this->render(
            '@c975LBook/strip/display.html.twig',
            [
                'strip' => $strip,
                'previousNext' => $previousNext,
            ]
        ));
    }

    // Short link of one letter and the planche number (/s3), no url served when the letter setting is empty
    #[Route(
        '/{strip_shortcut}{number}',
        name: 'strip_shortcut',
        requirements: [
            'strip_shortcut' => '[a-z]{1,3}',
            'number' => '[0-9]{1,4}',
        ],
        methods: ['GET'],
        condition: self::SHORTCUT_CONDITION
    )]
    public function shortcut(int $number): Response
    {
        return $this->toStrip($this->stripService->findOneByNumber($number));
    }

    // What an url naming no planche is answered: the number it opens on, failing that the one planche whose slug it begins, and anything else is a 404 (see BookController::fallbackRedirect())
    private function fallbackRedirect(string $slug): Response
    {
        $number = preg_match('/^([0-9]{1,4})(-|$)/', $slug, $matches) ? (int) $matches[1] : null;

        $numbered = null === $number ? null : $this->stripService->findOneByNumber($number);

        // A slug opening on digits ("2026-la-rentree") no number leads to may still be one cut short
        return $this->toStrip($numbered ?? $this->stripService->findOneBySlugPrefix($slug));
    }

    // 301 and not 302: the numbered or shortened url is the one indexed and shared (see BookController::toBook())
    private function toStrip(?Strip $strip): Response
    {
        if (null === $strip) {
            throw $this->createNotFoundException();
        }

        // Through the generator rather than redirectToRoute(): a numbered url read at "/en/replique/003" leads to the planche's English page (see LocalizedUrlGenerator::path)
        return $this->redirect(
            $this->localizedUrlGenerator->path('strip_display', ['slug' => $strip->getSlug()]),
            Response::HTTP_MOVED_PERMANENTLY
        );
    }
}
