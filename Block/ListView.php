<?php
/**
 * SMCstylus_Reviews – Review list of the Reviews tab (review/product/listAjax): Magento's list with the module's
 * columns, the chosen sort and the configured page size. Replaces product.info.product_additional_data there.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Block;

use SMCstylus\Reviews\ViewModel\Reviews;

class ListView extends \Magento\Review\Block\Product\View\ListView
{
    public function getReviewsCollection()
    {
        if ($this->_reviewsCollection === null) {
            /** @var Reviews $viewModel */
            $viewModel = $this->getData('view_model');
            $viewModel->prepareList(parent::getReviewsCollection());
            // runs before the pager takes the collection in _prepareLayout()
            $this->getLayout()->getBlock('product_review_list.toolbar')?->setLimit($viewModel->perPage());
        }

        return $this->_reviewsCollection;
    }
}
