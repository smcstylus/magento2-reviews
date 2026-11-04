<?php
/**
 * SMCstylus_Reviews – Adds the customer photos of a review posted from the storefront form (review/product/post),
 * once the review is saved. Photos outside the rules are left out with a message to the customer; the review itself
 * is always kept. Photos are shown only once the review is approved.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Observer;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use SMCstylus\Reviews\Model\Config;
use SMCstylus\Reviews\Model\Photos;

class UploadPhotos implements ObserverInterface
{
    public const FIELD = 'smcr_photos';

    public function __construct(
        private readonly HttpRequest $request,
        private readonly Photos $photos,
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly MessageManager $messageManager,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(Observer $observer): void
    {
        $id = (int)$observer->getEvent()->getData('data_object')->getId();
        if (!$id || $this->request->getFullActionName() !== 'review_product_post') {
            return;
        }
        $storeId = (int)$this->storeManager->getStore()->getId();
        if (!$this->config->isEnabled($storeId) || !$this->config->photosEnabled($storeId)) {
            return;
        }
        $files = Photos::files($this->request->getFiles(self::FIELD));
        foreach ($files as &$f) {
            if (!is_uploaded_file($f['tmp_name'])) {
                $f['error'] = UPLOAD_ERR_NO_FILE + 100; // not an HTTP upload: refused by Photos::check()
            }
        }
        unset($f);
        if (!$files) {
            return;
        }
        try {
            $result = $this->photos->add($id, $files, $storeId);
        } catch (\Throwable $e) {
            $this->logger->error('SMCstylus Reviews: photos of review ' . $id . ': ' . $e->getMessage());
            $this->messageManager->addNoticeMessage(__('Your review was sent, but its photos could not be added.'));
            return;
        }
        foreach ($result['rejected'] as $n => $why) {
            $this->messageManager->addNoticeMessage(__('Photo %1 was not added: %2.', $n, $why));
        }
    }
}
