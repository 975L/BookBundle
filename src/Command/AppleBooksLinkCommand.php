<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Command;

use c975L\BookBundle\Service\AppleBooksLinker;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

// Puts the Apple Books link on the books Apple has started selling, nightly (see BookMaintenanceTaskProvider) or by hand
#[AsCommand(
    name: 'c975l:book:apple:link',
    description: 'Adds the Apple Books link to the books out whose ebook Apple sells'
)]
class AppleBooksLinkCommand extends Command
{
    public function __construct(
        private readonly AppleBooksLinker $linker,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $count = 0;
        foreach ($this->linker->pending() as $book) {
            try {
                $url = $this->linker->link($book);
            } catch (ExceptionInterface $e) {
                // Apple answering no more - it limits the lookups of one address - the rest waits for the next night, a warning since a failing command raises an alert in prod
                $io->warning(sprintf('Apple Books does not answer, the other books wait for the next run: %s', $e->getMessage()));

                break;
            }

            if (null !== $url) {
                $io->writeln(sprintf('%s: %s', $book->getTitle(), $url));
                ++$count;
            }
        }

        $io->success(sprintf('%d book(s) linked to Apple Books.', $count));

        return Command::SUCCESS;
    }
}
