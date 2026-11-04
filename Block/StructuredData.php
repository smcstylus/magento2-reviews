<?php
/**
 * SMCstylus_Reviews – Rich results handed to the theme (output "Add to the theme's product JSON-LD"): block
 * smcstylus.reviews.jsonld.data renders nothing; the theme's Product JSON-LD merges getStructuredData() into its
 * Product. Empty with the module, the rich results or this output off, so the theme then uses its own data.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Block;

use Magento\Framework\Registry;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;
use SMCstylus\Reviews\Model\Config;

class StructuredData extends AbstractBlock
{
    public function __construct(
        Context $context,
        private readonly Registry $registry,
        private readonly Config $config,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * schema.org aggregateRating and review (up to 5 latest approved reviews) of the current product.
     *
     * @return array{aggregateRating?: array, review?: array}
     */
    public function getStructuredData(): array
    {
        /** @var \SMCstylus\Reviews\ViewModel\Reviews $viewModel */
        $viewModel = $this->getData('view_model');
        $product = $this->registry->registry('product');
        if (!$viewModel || !$product || !$product->getId() || !$this->config->isEnabled() || !$viewModel->jsonLdTheme()) {
            return [];
        }

        return $viewModel->structuredData((int)$product->getId(), true);
    }
}
