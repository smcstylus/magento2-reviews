<?php
/**
 * SMCstylus_Reviews – "SMCstylus Reviews" widget (etc/widget.xml): approved reviews of the current store view from one
 * product (SKU, chosen product, or the product of the page), the latest of the shop, or chosen review ids; shown as a
 * grid, a carousel, a dark home strip or a sidebar list, in style "C · Quote" or the look of a Reviews tab theme.
 * Renders nothing while the module is off for the store view or when no review matches.
 *
 * Full-page cache: the page carries the tags of the products shown and the widget tag, cleaned whenever a review is
 * saved or deleted (Observer\ReviewCleanup), so a newly approved review shows up.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Block\Widget;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;
use SMCstylus\Reviews\Model\Config;
use SMCstylus\Reviews\Model\Photos;
use SMCstylus\Reviews\Model\WidgetSource;
use SMCstylus\Reviews\ViewModel\Reviews as ViewModel;

class Reviews extends Template implements BlockInterface, IdentityInterface
{
    public const CACHE_TAG = 'smcr_w';
    public const DISPLAYS = ['grid', 'carousel', 'strip', 'sidebar'];
    public const STYLES = ['c', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10'];

    protected $_template = 'SMCstylus_Reviews::widget.phtml';

    private ?array $loaded = null;

    public function __construct(
        Context $context,
        private readonly Config $config,
        private readonly WidgetSource $source,
        private readonly Photos $photos,
        private readonly ProductCollectionFactory $productCollectionFactory,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly Visibility $visibility,
        private readonly ImageHelper $imageHelper,
        private readonly Registry $registry,
        private readonly ViewModel $viewModel,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getViewModel(): ViewModel
    {
        return $this->viewModel;
    }

    public function display(): string
    {
        $d = (string)$this->getData('display');

        return in_array($d, self::DISPLAYS, true) ? $d : 'grid';
    }

    public function style(): string
    {
        $s = (string)$this->getData('style');

        return in_array($s, self::STYLES, true) ? $s : 'c';
    }

    public function columns(): int
    {
        $c = (int)$this->getData('columns');

        return $c >= 2 && $c <= 4 ? $c : 3;
    }

    public function sourceType(): string
    {
        $s = (string)$this->getData('source');

        return in_array($s, [WidgetSource::PRODUCT, WidgetSource::LATEST, WidgetSource::IDS], true) ? $s : WidgetSource::LATEST;
    }

    /**
     * Product name, thumbnail and link on each review: by default for "latest" and "ids", not for one product.
     */
    public function showProduct(): bool
    {
        $v = (string)$this->getData('show_product');
        if ($v === '1' || $v === '0') {
            return $v === '1';
        }

        return $this->sourceType() !== WidgetSource::PRODUCT;
    }

    public function autoplay(): bool
    {
        return $this->display() === 'carousel' && (bool)$this->getData('autoplay');
    }

    /**
     * The product of "one product": the SKU, else the chosen product, else the product of the page.
     */
    public function productId(): int
    {
        $sku = trim((string)$this->getData('sku'));
        if ($sku !== '') {
            try {
                return (int)$this->productRepository->get($sku)->getId();
            } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
                return 0;
            }
        }
        if (preg_match('#product/(\d+)#', (string)$this->getData('product_id'), $m) || preg_match('#^(\d+)$#', (string)$this->getData('product_id'), $m)) {
            return (int)$m[1];
        }
        $current = $this->registry->registry('current_product') ?: $this->registry->registry('product');

        return $current ? (int)$current->getId() : 0;
    }

    /**
     * The reviews to show, each with 'product' (name, url, thumb) and 'photos'; [] while the module is off.
     *
     * @return array{reviews: array, stats: array{total: int, voted: int, average: float}}
     */
    public function getWidgetData(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }
        $storeId = (int)$this->_storeManager->getStore()->getId();
        $empty = ['reviews' => [], 'stats' => ['total' => 0, 'voted' => 0, 'average' => 0.0]];
        if (!$this->config->isEnabled($storeId)) {
            return $this->loaded = $empty;
        }
        $source = $this->sourceType();
        $productId = $source === WidgetSource::PRODUCT ? $this->productId() : 0;
        if ($source === WidgetSource::PRODUCT && !$productId) {
            return $this->loaded = $empty;
        }
        $count = max(1, min(WidgetSource::MAX, (int)($this->getData('count') ?: 6)));
        $onlyPhotos = (bool)$this->getData('only_photos');
        if ($onlyPhotos && !$this->config->photosEnabled($storeId)) {
            return $this->loaded = $empty;
        }
        $rows = $this->source->reviews([
            'source' => $source,
            'product_id' => $productId,
            'ids' => preg_split('/[\s,;]+/', (string)$this->getData('review_ids'), -1, PREG_SPLIT_NO_EMPTY),
            'count' => $count,
            'min_rating' => (int)$this->getData('min_rating'),
            'only_photos' => $onlyPhotos,
        ], $storeId);
        $products = $this->products(array_unique(array_column($rows, 'product_id')), $storeId);
        $rows = array_slice(array_values(array_filter($rows, fn($r) => isset($products[(int)$r['product_id']]))), 0, $count);
        $photos = $this->config->photosEnabled($storeId) ? $this->photos->forReviews(array_column($rows, 'review_id')) : [];
        foreach ($rows as &$row) {
            $row['product'] = $products[(int)$row['product_id']];
            $row['photos'] = $photos[(int)$row['review_id']] ?? [];
        }
        unset($row);
        $stats = in_array($this->display(), ['strip', 'sidebar'], true) || $source === WidgetSource::PRODUCT
            ? $this->source->stats($storeId, $productId ?: null) : $empty['stats'];

        return $this->loaded = ['reviews' => $rows, 'stats' => $stats];
    }

    public function getIdentities()
    {
        $tags = [self::CACHE_TAG];
        foreach ($this->getWidgetData()['reviews'] as $row) {
            $tags[] = Product::CACHE_TAG . '_' . (int)$row['product_id'];
        }

        return array_values(array_unique($tags));
    }

    /**
     * Enabled, visible products of the store view: id => [name, url, thumb].
     */
    private function products(array $ids, int $storeId): array
    {
        if (!$ids) {
            return [];
        }
        $collection = $this->productCollectionFactory->create()
            ->setStoreId($storeId)
            ->addStoreFilter($storeId)
            ->addIdFilter(array_map('intval', $ids))
            ->addAttributeToSelect(['name', 'thumbnail', 'small_image'])
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->setVisibility($this->visibility->getVisibleInSiteIds())
            ->addUrlRewrite();
        $out = [];
        foreach ($collection as $product) {
            $out[(int)$product->getId()] = [
                'name' => (string)$product->getName(),
                'url' => (string)$product->getProductUrl(),
                'thumb' => (string)$this->imageHelper->init($product, 'product_thumbnail_image')->getUrl(),
            ];
        }

        return $out;
    }

    protected function _toHtml()
    {
        return $this->getWidgetData()['reviews'] ? parent::_toHtml() : '';
    }
}
