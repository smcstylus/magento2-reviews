<?php
/**
 * SMCstylus_Reviews – bin/magento smcstylus:reviews:verify: recomputes the verified buyer flag of every review.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Console;

use SMCstylus\Reviews\Model\Verifier;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class VerifyCommand extends Command
{
    public function __construct(private readonly Verifier $verifier)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('smcstylus:reviews:verify')
            ->setDescription('Recompute the "Verified buyer" flag of every product review');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $r = $this->verifier->backfill();
        $output->writeln(sprintf('Checked %d reviews written from a customer account: %d verified.', $r['checked'], $r['verified']));

        return Command::SUCCESS;
    }
}
