<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Email;

use c975L\UiBundle\Contract\EmailTemplateProviderInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Admin-editable email templates, two per kind, subscription acknowledgement and release, nothing else ever sent
class BookEmailTemplateProvider implements EmailTemplateProviderInterface
{
    // The acknowledgement, sent the moment somebody subscribes: it carries the unsubscribe link, which the parution e-mail cannot - by then the row is gone, and that message is the last one
    public const string RELEASE_ALERT_CONFIRMATION = 'book_release_alert_confirmation';

    // The one e-mail the whole waiting list exists for
    public const string BOOK_RELEASED = 'book_released';

    // The same two halves for a planche, worded for it: a planche "est parue" and is read, where a book "est paru" and is discovered
    public const string STRIP_RELEASE_ALERT_CONFIRMATION = 'strip_release_alert_confirmation';

    public const string STRIP_RELEASED = 'strip_released';

    // Listed rather than read from kernel.enabled_locales, since the translator's fallback would seed untranslated sentences
    private const array LOCALES = ['fr', 'en', 'es'];

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function getEmailTemplates(): array
    {
        $templates = [];
        foreach (self::LOCALES as $locale) {
            foreach ($this->structure($locale) as $name => $blocks) {
                $templates[$name][$locale] = $blocks;
            }
        }

        return $templates;
    }

    /**
     * @return array<string, list<array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}>>
     */
    private function structure(string $locale): array
    {
        return [
            self::RELEASE_ALERT_CONFIRMATION => [
                $this->html('label.release_alert_confirmation_intro', $locale, ['%book%' => '<a href="{{ book_url }}">{{ book_title }}</a>']),
                $this->text('label.release_alert_confirmation_once', $locale),
                $this->html('label.release_alert_confirmation_unsubscribe', $locale, ['%url%' => '<a href="{{ unsubscribe_url }}">{{ unsubscribe_url }}</a>']),
            ],
            self::BOOK_RELEASED => [
                $this->text('label.book_released_intro', $locale, ['%book%' => '{{ book_title }}']),
                ['button', null, null, null, $this->trans('label.book_released_discover', $locale), '{{ book_url }}'],
                $this->text('label.book_released_last', $locale),
            ],
            self::STRIP_RELEASE_ALERT_CONFIRMATION => [
                $this->html('label.release_alert_confirmation_intro', $locale, ['%book%' => '<a href="{{ strip_url }}">{{ strip_title }}</a>']),
                $this->text('label.release_alert_confirmation_once', $locale),
                $this->html('label.release_alert_confirmation_unsubscribe', $locale, ['%url%' => '<a href="{{ unsubscribe_url }}">{{ unsubscribe_url }}</a>']),
            ],
            self::STRIP_RELEASED => [
                $this->text('label.strip_released_intro', $locale, ['%strip%' => '{{ strip_title }}']),
                ['button', null, null, null, $this->trans('label.strip_released_read', $locale), '{{ strip_url }}'],
                $this->text('label.strip_released_last', $locale),
            ],
        ];
    }

    /** @return array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string} */
    private function text(string $key, string $locale, array $parameters = []): array
    {
        return ['text', null, null, $this->trans($key, $locale, $parameters), null, null];
    }

    // The anchor comes from the parameter so translators write no HTML, placeholder values being escaped at render time
    /** @return array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string} */
    private function html(string $key, string $locale, array $parameters = []): array
    {
        return ['html', null, null, $this->trans($key, $locale, $parameters), null, null];
    }

    // Turns a catalogue parameter into the "{{ name }}" placeholder EmailTemplate blocks use, as admins see it in the editor
    private function trans(string $key, string $locale, array $parameters = []): string
    {
        return $this->translator->trans($key, $parameters, 'book', $locale);
    }
}
