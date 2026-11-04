<?php
/**
 * SMCstylus_Reviews – Adds the module's layout handles to the product page and the review list when it is on for the store view,
 * so with the module off the theme's own Reviews tab renders untouched.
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
use Magento\Framework\View\Page\Config as PageConfig;
use SMCstylus\Reviews\Model\Config;
use SMCstylus\Reviews\Model\Themes;

class AddLayoutHandles implements ObserverInterface
{
    public const HANDLES = [
        'catalog_product_view' => 'smcstylus_reviews_product',
        'review_product_listajax' => 'smcstylus_reviews_list',
    ];

    public function __construct(
        private readonly Config $config,
        private readonly Themes $themes,
        private readonly PageConfig $pageConfig
    ) {
    }

    public function execute(Observer $observer): void
    {
        $action = strtolower((string)$observer->getEvent()->getData('full_action_name'));
        if (!isset(self::HANDLES[$action]) || !$this->config->isEnabled()) {
            return;
        }
        $observer->getEvent()->getData('layout')->getUpdate()->addHandle(self::HANDLES[$action]);
        if ($action === 'catalog_product_view') {
            $this->pageConfig->addPageAsset('SMCstylus_Reviews::css/reviews.css');
            $this->pageConfig->addPageAsset($this->themes->css($this->config->theme()));
        }
    }
}
