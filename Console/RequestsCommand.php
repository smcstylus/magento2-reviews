<?php
/**
 * SMCstylus_Reviews – bin/magento smcstylus:reviews:requests [--dry-run] [--limit=N] [--store=code]: sends the review
 * request emails that are due now (what the daily cron does). Prints order numbers only, never addresses.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Console;

use Magento\Framework\App\Area;
use Magento\Framework\App\AreaList;
use Magento\Framework\App\State;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Reviews\Model\Requests;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class RequestsCommand extends Command
{
    public function __construct(
        private readonly Requests $requests,
        private readonly State $state,
        private readonly AreaList $areaList,
        private readonly StoreManagerInterface $storeManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('smcstylus:reviews:requests')
            ->setDescription('Send the review request emails that are due (what the daily cron does)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only list the orders and what would happen; nothing is sent or recorded')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'At most this many orders', (string)Requests::CRON_LIMIT)
            ->addOption('store', null, InputOption::VALUE_REQUIRED, 'Only this store view (code)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->state->setAreaCode(Area::AREA_CRONTAB);
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            // area already set
        }
        // as cron:run does: without it the email texts stay untranslated
        $this->areaList->getArea(Area::AREA_CRONTAB)->load(Area::PART_TRANSLATE);
        $storeId = null;
        if ($input->getOption('store') !== null) {
            try {
                $storeId = (int)$this->storeManager->getStore((string)$input->getOption('store'))->getId();
            } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
                $output->writeln('<error>Unknown store view: ' . $input->getOption('store') . '</error>');
                return Command::FAILURE;
            }
        }
        $dry = (bool)$input->getOption('dry-run');
        $rows = $this->requests->run($dry, max(1, (int)$input->getOption('limit')), $storeId);
        foreach ($rows as $row) {
            $output->writeln(sprintf('%-20s %-10s %-12s %d product(s)', $row['order'], $row['store'], $row['status'], $row['products']));
        }
        $count = array_count_values(array_column($rows, 'status'));
        ksort($count);
        $output->writeln(sprintf('%s%d order(s)%s', $dry ? 'Dry run, nothing sent or recorded: ' : '', count($rows),
            $count ? ': ' . implode(', ', array_map(fn($k, $v) => "$k $v", array_keys($count), $count)) : ''));

        return Command::SUCCESS;
    }
}
