<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Service;

use c975L\BookBundle\Service\AppleBooksTransporter;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

// Transporter as the delivery drives it, played by a stand-in script: the account and provider on its command line, the password in its environment only, Apple's refusals read back
class AppleBooksTransporterTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/apple-books-transporter-' . uniqid();
        mkdir($this->directory);
        // Logs its arguments and the password it was handed, answers a lookup with a vendor id, refuses a package whose path says so
        file_put_contents($this->directory . '/iTMSTransporter', <<<'SH'
            #!/bin/sh
            echo "$@ pass=$BOOK_APPLE_PASSWORD" >> "$(dirname "$0")/calls"
            if [ "$2" = "lookupMetadata" ]; then
                mkdir -p "$6/123.itmsp" && if [ -f "$(dirname "$0")/record.xml" ]; then cp "$(dirname "$0")/record.xml" "$6/123.itmsp/metadata.xml"; else echo '<package><book><vendor_id>abc123</vendor_id></book></package>' > "$6/123.itmsp/metadata.xml"; fi
            fi
            case "$4" in
                *refused*) echo 'ERROR ITMS-4113: "The ISBN already exists with vendor identifier 660e4f4deec24" at package/book/metadata'; exit 1 ;;
                *broken*) echo 'Could not connect'; exit 2 ;;
            esac
            echo '1 package was uploaded successfully'
            SH);
        chmod($this->directory . '/iTMSTransporter', 0o755);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->directory);
    }

    public function testItIsSetUpOnlyWithEveryPieceFilledIn(): void
    {
        $this->assertTrue($this->transporter()->isConfigured());
        $this->assertFalse($this->transporter(['book-apple-password' => ' '])->isConfigured());
    }

    public function testNoOtherProgramIsRun(): void
    {
        $this->expectExceptionMessageIsOrContains('names no iTMSTransporter');
        $this->transporter(['book-apple-transporter' => '/bin/sh'])->send('/packages/item-1.itmsp');
    }

    public function testAnUploadSignsInWithThePasswordInTheEnvironmentOnly(): void
    {
        $output = $this->transporter()->send('/packages/item-1.itmsp');
        $call = (string) file_get_contents($this->directory . '/calls');

        $this->assertStringContainsString('uploaded successfully', $output);
        $this->assertStringContainsString('-m upload -f /packages/item-1.itmsp -u user@example.org -p @env:BOOK_APPLE_PASSWORD -itc_provider provider', $call);
        $this->assertStringEndsWith("pass=secret42\n", $call);
    }

    public function testAVerificationIsAskedForAsSuch(): void
    {
        $this->transporter()->send('/packages/item-1.itmsp', true);

        $this->assertStringStartsWith('-m verify ', (string) file_get_contents($this->directory . '/calls'));
    }

    // A refusal is thrown with Apple's own words, the vendor id of an ISBN already taken read from them
    public function testARefusalIsThrownWithAppleErrors(): void
    {
        try {
            $this->transporter()->send('/packages/refused.itmsp');
            $this->fail('No refusal thrown');
        } catch (\RuntimeException $e) {
            $this->assertStringStartsWith('ITMS-4113: ', $e->getMessage());
            $this->assertSame('660e4f4deec24', AppleBooksTransporter::existingVendorId($e->getMessage()));
        }
    }

    public function testAFailureWithoutAppleErrorsIsThrownWithItsLastLine(): void
    {
        $this->expectExceptionMessageIsOrContains('Could not connect');
        $this->transporter()->send('/packages/broken.itmsp');
    }

    public function testNoVendorIdIsReadFromAnotherError(): void
    {
        $this->assertNull(AppleBooksTransporter::existingVendorId('ITMS-5000: "Something else"'));
    }

    // The record Apple holds, read under its vendor id, comes back with every offer no longer cleared for sale
    public function testAWithdrawalTakesEveryOfferOffSale(): void
    {
        file_put_contents($this->directory . '/record.xml', '<package><book><vendor_id>abc123</vendor_id><products><product><territory>FR</territory><cleared_for_sale>true</cleared_for_sale></product><product><territory>US</territory><cleared_for_sale>true</cleared_for_sale></product></products></book></package>');
        $package = $this->transporter()->withdrawalPackage('abc123', $this->directory . '/withdraw');
        $metadata = (string) file_get_contents($package . '/metadata.xml');

        $this->assertStringStartsWith('-m lookupMetadata -vendor_id abc123 ', (string) file_get_contents($this->directory . '/calls'));
        $this->assertSame(2, substr_count($metadata, '<cleared_for_sale>false</cleared_for_sale>'));
        $this->assertStringNotContainsString('<cleared_for_sale>true', $metadata);
    }

    public function testTheVendorIdIsReadFromTheLookup(): void
    {
        $this->assertSame('abc123', $this->transporter()->vendorIdOf('6844236252', $this->directory . '/lookup'));
        $this->assertStringStartsWith('-m lookupMetadata -apple_id 6844236252 ', (string) file_get_contents($this->directory . '/calls'));
    }

    /** @param array<string, string> $settings */
    private function transporter(array $settings = []): AppleBooksTransporter
    {
        $settings += ['book-apple-transporter' => $this->directory . '/iTMSTransporter', 'book-apple-provider' => 'provider', 'book-apple-user' => 'user@example.org', 'book-apple-password' => 'secret42'];
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): ?string => $settings[$key] ?? null);

        return new AppleBooksTransporter($configService);
    }
}
