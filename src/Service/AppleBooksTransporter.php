<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

// Apple's Transporter, run on the server where it is installed ("book-apple-transporter"), signed in with an app-specific password: no SMS code to type, so a scheduled run delivers on its own (see AppleBooksDelivery)
class AppleBooksTransporter
{
    // An upload of a heavy read-aloud EPUB takes minutes, Process stopping at 60 s otherwise
    private const int TIMEOUT = 3600;

    // The only program a setting may name, never another one run with the account
    private const string PROGRAM = 'iTMSTransporter';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // Set up when the program, the provider and the account are all filled in, a site without them sending nothing
    public function isConfigured(): bool
    {
        return array_all(['book-apple-transporter', 'book-apple-provider', 'book-apple-user', 'book-apple-password'], fn (string $key): bool => '' !== trim((string) $this->configService->get($key)));
    }

    // The vendor id Apple files a book under, read from its Apple ID - the number of its Apple Books link - null when Apple knows no such book
    public function vendorIdOf(string $appleId, string $directory): ?string
    {
        new Filesystem()->mkdir($directory);
        $this->run(['-m', 'lookupMetadata', '-apple_id', $appleId, '-destination', $directory]);
        $metadata = glob($directory . '/*.itmsp/metadata.xml') ?: [];

        return 1 === preg_match('#<vendor_id>([^<]+)</vendor_id>#', (string) file_get_contents($metadata[0] ?? '/dev/null'), $match) ? $match[1] : null;
    }

    // The package taking a book off sale in every country: its record as Apple holds it, read under its vendor id, each offer no longer cleared for sale - nothing else of it changed
    public function withdrawalPackage(string $vendorId, string $directory): string
    {
        new Filesystem()->mkdir($directory);
        $this->run(['-m', 'lookupMetadata', '-vendor_id', $vendorId, '-destination', $directory]);
        $metadata = glob($directory . '/*.itmsp/metadata.xml') ?: [];
        if ([] === $metadata) {
            throw new \RuntimeException('Apple holds no book under the vendor id ' . $vendorId . '.');
        }
        file_put_contents($metadata[0], str_replace('<cleared_for_sale>true</cleared_for_sale>', '<cleared_for_sale>false</cleared_for_sale>', (string) file_get_contents($metadata[0])));

        return \dirname($metadata[0]);
    }

    // Uploads a package, or only has Apple check it when $verify, throwing Apple's errors when it is refused
    public function send(string $package, bool $verify = false): string
    {
        return $this->run(['-m', $verify ? 'verify' : 'upload', '-f', $package]);
    }

    // The vendor id an "ISBN already exists" refusal names, a book created on Apple's own site holding one of Apple's drawing
    public static function existingVendorId(string $message): ?string
    {
        return 1 === preg_match('/ITMS-4113:.*?vendor identifier ([A-Za-z0-9_.-]+)/', $message, $match) ? $match[1] : null;
    }

    // Runs Transporter, the password handed over in its environment and never on the command line
    /** @param list<string> $arguments */
    private function run(array $arguments): string
    {
        $program = trim((string) $this->configService->get('book-apple-transporter'));
        if (self::PROGRAM !== basename($program)) {
            throw new \RuntimeException('The "book-apple-transporter" setting names no ' . self::PROGRAM . '.');
        }

        $process = new Process(
            [$program, ...$arguments, '-u', trim((string) $this->configService->get('book-apple-user')), '-p', '@env:BOOK_APPLE_PASSWORD', '-itc_provider', trim((string) $this->configService->get('book-apple-provider')), '-v', 'informational'],
            null,
            ['BOOK_APPLE_PASSWORD' => (string) $this->configService->get('book-apple-password')],
            null,
            self::TIMEOUT,
        );
        $process->run();
        $output = $process->getOutput() . $process->getErrorOutput();

        preg_match_all('/ERROR (ITMS-\d+: .+)/', $output, $errors);
        if (!$process->isSuccessful() || [] !== $errors[1]) {
            $lines = array_filter(array_map(trim(...), explode("\n", $output)));
            throw new \RuntimeException([] !== $errors[1] ? implode("\n", array_unique($errors[1])) : (string) (end($lines) ?: 'Transporter failed.'));
        }

        return $output;
    }
}
