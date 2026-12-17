<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Command;

use c975L\BookBundle\Command\AppleBooksDeliverCommand;
use c975L\BookBundle\Entity\BookEdition;
use c975L\BookBundle\Service\AppleBooksDelivery;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

// Scheduled on every site the catalog is installed on: silent where Apple Books is not set up, never failing on a refusal, a console error raising an alert in prod
class AppleBooksDeliverCommandTest extends TestCase
{
    public function testASiteNotSetUpSendsNothingAndSaysNothing(): void
    {
        $delivery = $this->createMock(AppleBooksDelivery::class);
        $delivery->method('isConfigured')->willReturn(false);
        $delivery->expects($this->never())->method('pending');

        $tester = new CommandTester(new AppleBooksDeliverCommand($delivery));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertSame('', $tester->getDisplay());
    }

    public function testARefusalIsAWarningAndTheRunGoesOn(): void
    {
        $refused = new BookEdition()->setIsbn('9780000000001');
        $sent = new BookEdition()->setIsbn('9780000000002');
        $delivery = $this->createMock(AppleBooksDelivery::class);
        $delivery->method('isConfigured')->willReturn(true);
        $delivery->expects($this->once())->method('pending')->with('9780000000001', true)->willReturn([$refused, $sent]);
        $delivery->method('deliver')->willReturnCallback(static fn (BookEdition $edition, bool $verify): array => $edition === $refused ? throw new \RuntimeException('ITMS-5000: "Invalid"') : ['action' => 'created', 'vendorId' => '9780000000002']);

        $tester = new CommandTester(new AppleBooksDeliverCommand($delivery));

        $this->assertSame(Command::SUCCESS, $tester->execute(['--isbn' => '9780000000001', '--force' => true]));
        $display = $tester->getDisplay();
        $this->assertStringContainsString('9780000000001: ITMS-5000', $display);
        $this->assertStringContainsString('created 9780000000002 under 9780000000002', $display);
        $this->assertStringContainsString('1 edition(s) delivered', $display);
    }

    // A verification tells what the run would do and under which vendor id
    public function testAVerificationIsPassedOnAndToldSo(): void
    {
        $delivery = $this->createMock(AppleBooksDelivery::class);
        $delivery->method('isConfigured')->willReturn(true);
        $delivery->method('pending')->willReturn([new BookEdition()->setIsbn('9780000000001')]);
        $delivery->expects($this->once())->method('deliver')->with($this->anything(), true)->willReturn(['action' => 'updated', 'vendorId' => '680bcb662eea4']);

        $tester = new CommandTester(new AppleBooksDeliverCommand($delivery));
        $tester->execute(['--verify' => true]);

        $this->assertStringContainsString('would be updated 9780000000001 under 680bcb662eea4', $tester->getDisplay());
        $this->assertStringContainsString('verified by Apple Books', $tester->getDisplay());
    }
}
