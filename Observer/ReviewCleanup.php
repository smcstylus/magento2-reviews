<?php
/**
 * SMCstylus_Reviews – When a review is deleted its photo files go too (the rows go with the review: foreign key);
 * when a review is saved or deleted the pages with a reviews widget are refreshed (cache tag of Block\Widget\Reviews).
 * Events: review_delete_before, review_delete_commit_after, review_save_commit_after.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Observer;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;
use SMCstylus\Reviews\Block\Widget\Reviews as Widget;
use SMCstylus\Reviews\Model\Photos;

class ReviewCleanup implements ObserverInterface
{
    public function __construct(
        private readonly Photos $photos,
        private readonly EventManager $eventManager,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $review = $event->getData('data_object');
        try {
            if ($event->getName() === 'review_delete_before') {
                // the rows are gone after the delete: remember the files
                $review->setData('smc_photo_files', $this->photos->filesOf((int)$review->getId()));
                return;
            }
            if ($event->getName() === 'review_delete_commit_after') {
                $this->photos->removeFiles((array)$review->getData('smc_photo_files'));
            }
            $this->eventManager->dispatch('clean_cache_by_tags', ['object' => new class implements IdentityInterface {
                public function getIdentities()
                {
                    return [Widget::CACHE_TAG];
                }
            }]);
        } catch (\Throwable $e) {
            $this->logger->error('SMCstylus Reviews: cleanup of review ' . (int)$review->getId() . ': ' . $e->getMessage());
        }
    }
}
