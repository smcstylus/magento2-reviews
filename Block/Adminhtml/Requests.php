<?php
/**
 * SMCstylus_Reviews – Review Emails page block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use SMCstylus\Reviews\Model\Config;
use SMCstylus\Reviews\Model\OptOut;
use SMCstylus\Reviews\Model\Requests as RequestsModel;

class Requests extends Template
{
    public function __construct(
        Context $context,
        private readonly RequestsModel $requests,
        private readonly OptOut $optOut,
        private readonly Config $config,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Store views with the email on (names).
     *
     * @return string[]
     */
    public function getEnabledStores(): array
    {
        $names = [];
        foreach ($this->_storeManager->getStores() as $store) {
            if ($this->config->requestEnabled((int)$store->getId())) {
                $names[] = (string)$store->getName();
            }
        }

        return $names;
    }

    public function getStartDate(): string
    {
        return $this->config->requestStartDate();
    }

    public function getRows(): array
    {
        return $this->requests->recent(200);
    }

    public function getCounts(): array
    {
        return $this->requests->counts();
    }

    public function getOptOuts(): int
    {
        return $this->optOut->count();
    }

    public function storeName(int $storeId): string
    {
        try {
            return (string)$this->_storeManager->getStore($storeId)->getName();
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            return '#' . $storeId;
        }
    }

    public function statusLabel(string $status): string
    {
        return (string)match ($status) {
            RequestsModel::SENT => __('Sent'),
            RequestsModel::FAILED => __('Failed (not tried again)'),
            RequestsModel::NO_EMAIL => __('Skipped: no email address'),
            RequestsModel::OPTED_OUT => __('Skipped: unsubscribed'),
            RequestsModel::NO_PRODUCTS => __('Skipped: no product on sale any more'),
            RequestsModel::REVIEWED => __('Skipped: every product already reviewed'),
            default => $status,
        };
    }

    public function getOrderUrl(int $orderId): string
    {
        return $this->getUrl('sales/order/view', ['order_id' => $orderId]);
    }

    public function getConfigUrl(): string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_reviews']);
    }
}
