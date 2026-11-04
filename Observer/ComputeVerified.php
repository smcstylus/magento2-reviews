<?php
/**
 * SMCstylus_Reviews – Stores the verified buyer flag whenever a review is saved (posted, edited, approved).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;
use SMCstylus\Reviews\Model\Verifier;

class ComputeVerified implements ObserverInterface
{
    public function __construct(private readonly Verifier $verifier, private readonly LoggerInterface $logger)
    {
    }

    public function execute(Observer $observer): void
    {
        $id = (int)$observer->getEvent()->getData('data_object')->getId();
        if (!$id) {
            return;
        }
        try {
            $this->verifier->update($id);
        } catch (\Throwable $e) {
            // never block saving the review itself
            $this->logger->error('SMCstylus Reviews: verified flag of review ' . $id . ': ' . $e->getMessage());
        }
    }
}
