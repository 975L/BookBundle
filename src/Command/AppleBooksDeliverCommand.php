<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\BookBundle\Command;

use c975L\BookBundle\Service\AppleBooksDelivery;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

// Delivers the ebooks ticked "Apple" to Apple Books through Transporter, nightly (see BookMaintenanceTaskProvider) or by hand. A refusal is told as a warning and the run goes on, a failing console command raising an alert in prod
#[AsCommand(
    name: 'c975l:book:apple:deliver',
    description: 'Delivers the ebooks ticked "Apple" whose files changed to Apple Books through Transporter'
)]
class AppleBooksDeliverCommand extends Command
{
    public function __construct(
        private readonly AppleBooksDelivery $delivery,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('isbn', null, InputOption::VALUE_REQUIRED, 'Only the edition of this ISBN')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Sends the files again even when unchanged')
            ->addOption('verify', null, InputOption::VALUE_NONE, 'Has Apple check the packages without delivering them');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // A site not set up for Apple Books sends nothing, silently, the task being scheduled everywhere the bundle is
        if (!$this->delivery->isConfigured()) {
            if ($output->isVerbose() || null !== $input->getOption('isbn')) {
                $io->note('Apple Books is not set up: fill in the "book-apple-*" settings.');
            }

            return Command::SUCCESS;
        }

        $verify = (bool) $input->getOption('verify');
        $count = 0;
        foreach ($this->delivery->pending($input->getOption('isbn'), (bool) $input->getOption('force')) as $edition) {
            try {
                // What a verification says the run would do, the vendor id included: what to check before the first delivery
                $done = $this->delivery->deliver($edition, $verify);
                $io->writeln(sprintf('%s%s %s under %s: %s', $verify ? 'would be ' : '', $done['action'], $edition->getIsbn(), $done['vendorId'], $edition->getBook()?->getTitle()));
                ++$count;
            } catch (\Throwable $e) {
                $io->warning(sprintf('%s: %s', $edition->getIsbn(), $e->getMessage()));
            }
        }

        $io->success(sprintf('%d edition(s) %s.', $count, $verify ? 'verified by Apple Books' : 'delivered to Apple Books'));

        return Command::SUCCESS;
    }
}
