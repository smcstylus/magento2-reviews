<?php
/**
 * SMCstylus_Reviews – bin/magento smcstylus:reviews:photos-clean [--dry-run]: deletes the customer photo files whose
 * review no longer exists (for example after a product was deleted) and the empty photo folders.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Console;

use SMCstylus\Reviews\Model\Photos;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class PhotosCleanCommand extends Command
{
    public function __construct(private readonly Photos $photos)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('smcstylus:reviews:photos-clean')
            ->setDescription('Delete customer photo files whose review no longer exists, and empty photo folders')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only list what would be deleted');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dry = (bool)$input->getOption('dry-run');
        $r = $this->photos->clean($dry);
        if ($output->isVerbose() || $dry) {
            foreach (array_merge($r['files'], $r['folders']) as $path) {
                $output->writeln('  ' . Photos::DIR . $path);
            }
        }
        $output->writeln(sprintf('%s%d file(s) (%.1f MB) and %d empty folder(s)%s.', $dry ? 'Would delete ' : 'Deleted ',
            count($r['files']), $r['bytes'] / 1048576, count($r['folders']), $dry ? '; nothing was deleted' : ''));

        return Command::SUCCESS;
    }
}
