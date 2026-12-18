<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Tests\Command;

use c975L\BookBundle\Command\AppleBooksLinkCommand;
use c975L\BookBundle\Entity\Book;
use c975L\BookBundle\Service\AppleBooksLinker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\Exception\TransportException;

// Run every night on every site: it tells the books linked and never fails, a console error raising an alert in prod
class AppleBooksLinkCommandTest extends TestCase
{
    public function testTheBooksLinkedAreTold(): void
    {
        $linker = $this->createStub(AppleBooksLinker::class);
        $linker->method('pending')->willReturn([new Book()->setTitle('item-1'), new Book()->setTitle('item-2')]);
        $linker->method('link')->willReturnCallback(static fn (Book $book): ?string => 'item-1' === $book->getTitle() ? 'https://books.apple.com/fr/book/id1' : null);

        $tester = new CommandTester(new AppleBooksLinkCommand($linker));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('item-1: https://books.apple.com/fr/book/id1', $tester->getDisplay());
        $this->assertStringNotContainsString('item-2', $tester->getDisplay());
        $this->assertStringContainsString('1 book(s) linked', $tester->getDisplay());
    }

    // Apple answering no more is asked nothing else that night
    public function testARefusalStopsTheRunWithoutFailing(): void
    {
        $linker = $this->createMock(AppleBooksLinker::class);
        $linker->method('pending')->willReturn([new Book(), new Book()]);
        $linker->expects($this->once())->method('link')->willThrowException(new TransportException('Forbidden'));

        $tester = new CommandTester(new AppleBooksLinkCommand($linker));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('Forbidden', $tester->getDisplay());
    }
}
