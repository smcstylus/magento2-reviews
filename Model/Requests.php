<?php
/**
 * SMCstylus_Reviews – Review request email after delivery.
 *
 * An order gets the email when, for its store view, the module and Review Request Email are on, and:
 * - its status is now one of Review Request Email > Order Statuses;
 * - it was placed on or after the Start Date (empty: set to today the first time the email runs switched on);
 * - it reached one of those statuses at least "Days" days ago: the first entry of the order's status history with one
 *   of the statuses, or, when the history has none, the order's last update;
 * - it was never handled before: every handled order gets one row in smcstylus_review_request (sent, failed or the
 *   reason it was skipped), so an order is mailed once, ever, and a failed email is not tried again;
 * - it has an email address that did not unsubscribe for the store view;
 * - it has products that still exist, are enabled and visible in the store view and, with "Only Customers who Did
 *   Not Review the Product Yet", that the customer (account or email address) has not reviewed; at most 6 per email.
 * Runs every day at 10:00 (cron) and from `bin/magento smcstylus:reviews:requests [--dry-run] [--limit=N] [--store=code]`.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\App\Area;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Mail\TransportInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class Requests
{
    public const TABLE = 'smcstylus_review_request';
    public const MAX_PRODUCTS = 6;
    public const CRON_LIMIT = 500;

    public const SENT = 'sent';
    public const FAILED = 'failed';
    public const NO_EMAIL = 'no_email';
    public const OPTED_OUT = 'opted_out';
    public const NO_PRODUCTS = 'no_products';
    public const REVIEWED = 'reviewed';
    public const WOULD_SEND = 'would_send';
    public const TAKEN = 'taken';
    private const SENDING = 'sending';

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly Config $config,
        private readonly OptOut $optOut,
        private readonly StoreManagerInterface $storeManager,
        private readonly ProductCollectionFactory $productCollectionFactory,
        private readonly Visibility $visibility,
        private readonly ImageHelper $imageHelper,
        private readonly Emulation $emulation,
        private readonly TransportBuilder $transportBuilder,
        private readonly TimezoneInterface $timezone,
        private readonly DateTime $dateTime,
        private readonly WriterInterface $configWriter,
        private readonly TypeListInterface $cacheTypeList,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Cron: smcstylus_reviews_requests, every day at 10:00.
     */
    public function cron(): void
    {
        $this->run(false, self::CRON_LIMIT);
    }

    /**
     * Handles the orders that are due. Returns one row per order: order (number), store (code), status, products.
     *
     * @return array<int, array{order: string, store: string, status: string, products: int}>
     */
    public function run(bool $dryRun = false, int $limit = self::CRON_LIMIT, ?int $onlyStoreId = null): array
    {
        $done = [];
        foreach ($this->storeManager->getStores() as $store) {
            $storeId = (int)$store->getId();
            if (($onlyStoreId !== null && $storeId !== $onlyStoreId) || !$this->config->requestEnabled($storeId)) {
                continue;
            }
            $start = $this->startDate($dryRun);
            foreach ($this->candidates($storeId, $start, $limit - count($done)) as $order) {
                $done[] = ['order' => (string)$order['increment_id'], 'store' => (string)$store->getCode(),
                    'status' => $this->handle($order, $dryRun), 'products' => (int)($order['products'] ?? 0)];
            }
            if (count($done) >= $limit) {
                break;
            }
        }

        return $done;
    }

    /**
     * The start date (YYYY-MM-DD); when not set yet, today, saved for good (except in a dry run).
     */
    public function startDate(bool $dryRun = false): string
    {
        $start = $this->config->requestStartDate();
        if ($start === '') {
            $start = $this->timezone->date()->format('Y-m-d');
            if (!$dryRun) {
                $this->configWriter->save('smc_reviews/request/start_date', $start);
                $this->cacheTypeList->cleanType('config');
            }
        }

        return $start;
    }

    /**
     * Orders of a store view that are due and were never handled, oldest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function candidates(int $storeId, string $startDate, int $limit): array
    {
        $statuses = $this->config->requestStatuses();
        if ($limit <= 0 || !$statuses || $startDate === '') {
            return [];
        }
        $db = $this->resource->getConnection();
        $reached = new \Zend_Db_Expr('COALESCE(MIN(h.created_at), o.updated_at)');
        $select = $db->select()
            ->from(['o' => $this->resource->getTableName('sales_order')], [
                'entity_id', 'increment_id', 'store_id', 'customer_id', 'customer_email', 'customer_firstname', 'customer_lastname',
                'reached_at' => $reached,
            ])
            ->joinLeft(['q' => $this->resource->getTableName(self::TABLE)], 'q.order_id = o.entity_id', [])
            ->joinLeft(
                ['h' => $this->resource->getTableName('sales_order_status_history')],
                $db->quoteInto('h.parent_id = o.entity_id AND h.status IN (?)', $statuses),
                []
            )
            ->where('o.store_id = ?', $storeId)
            ->where('o.status IN (?)', $statuses)
            ->where('o.created_at >= ?', $this->timezone->convertConfigTimeToUtc($startDate . ' 00:00:00'))
            ->where('q.order_id IS NULL')
            ->group('o.entity_id')
            ->having('reached_at <= ?', $this->dateTime->gmtDate('Y-m-d H:i:s', time() - $this->config->requestDays($storeId) * 86400))
            ->order('o.entity_id')
            ->limit($limit);

        return $db->fetchAll($select);
    }

    /**
     * Sends (or in a dry run only checks) the email of one order and records the outcome. Returns the status.
     */
    public function handle(array &$order, bool $dryRun = false): string
    {
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName(self::TABLE);
        $orderId = (int)$order['entity_id'];
        $storeId = (int)$order['store_id'];
        // claim the order first: two runs at the same time never mail it twice
        if (!$dryRun && !$db->insertArray($table, ['order_id', 'store_id', 'status'], [[$orderId, $storeId, self::SENDING]], AdapterInterface::INSERT_IGNORE)) {
            return self::TAKEN;
        }
        try {
            $products = [];
            $status = $this->check($order, $products);
            $order['products'] = count($products);
            if ($status === '') {
                $transport = $this->build($order, $products);
                if ($dryRun) {
                    $status = self::WOULD_SEND;
                } else {
                    $this->deliver($transport);
                    $status = self::SENT;
                }
            }
        } catch (\Throwable $e) {
            $status = self::FAILED;
            // never the address in the log
            $this->logger->error(sprintf('SMCstylus Reviews: review request of order %s failed: %s', $order['increment_id'],
                preg_replace('/\S+@\S+/', '***', $e->getMessage())));
        }
        if (!$dryRun) {
            $db->update($table, ['status' => $status, 'sent_at' => $this->dateTime->gmtDate()], ['order_id = ?' => $orderId]);
        }

        return $status;
    }

    /**
     * Why the order is skipped ('' = send it); fills $products with the cards of the email.
     */
    public function check(array $order, array &$products): string
    {
        $email = trim((string)$order['customer_email']);
        $storeId = (int)$order['store_id'];
        if ($email === '') {
            return self::NO_EMAIL;
        }
        if ($this->optOut->isOptedOut($email, $storeId)) {
            return self::OPTED_OUT;
        }
        $ids = $this->orderProducts((int)$order['entity_id'], $storeId);
        if (!$ids) {
            return self::NO_PRODUCTS;
        }
        if ($this->config->requestOnlyNotReviewed($storeId)) {
            $ids = array_values(array_diff($ids, $this->reviewed($ids, (int)$order['customer_id'], $email)));
            if (!$ids) {
                return self::REVIEWED;
            }
        }
        $products = $this->cards(array_slice($ids, 0, self::MAX_PRODUCTS), $storeId);

        return $products ? '' : self::NO_PRODUCTS;
    }

    /**
     * Products of the order (parent lines, in order) that exist and are enabled and visible in the store view.
     *
     * @return int[]
     */
    public function orderProducts(int $orderId, int $storeId): array
    {
        $db = $this->resource->getConnection();
        $ids = array_values(array_unique(array_map('intval', $db->fetchCol($db->select()
            ->from($this->resource->getTableName('sales_order_item'), ['product_id'])
            ->where('order_id = ?', $orderId)
            ->where('parent_item_id IS NULL')
            ->where('product_id IS NOT NULL')
            ->order('item_id')))));
        if (!$ids) {
            return [];
        }
        $live = $this->productCollectionFactory->create()
            ->setStoreId($storeId)
            ->addStoreFilter($storeId)
            ->addIdFilter($ids)
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->setVisibility($this->visibility->getVisibleInSiteIds())
            ->getAllIds();

        return array_values(array_intersect($ids, array_map('intval', $live)));
    }

    /**
     * Products of the list the customer (account id, or the email of an account) already reviewed, in any store view.
     *
     * @param int[] $productIds
     * @return int[]
     */
    public function reviewed(array $productIds, int $customerId, string $email): array
    {
        $db = $this->resource->getConnection();
        $who = $db->quoteInto('c.email = ?', $email);
        if ($customerId > 0) {
            $who .= ' OR ' . $db->quoteInto('d.customer_id = ?', $customerId);
        }

        return array_map('intval', $db->fetchCol($db->select()->distinct()
            ->from(['r' => $this->resource->getTableName('review')], ['entity_pk_value'])
            ->join(['e' => $this->resource->getTableName('review_entity')], "e.entity_id = r.entity_id AND e.entity_code = 'product'", [])
            ->join(['d' => $this->resource->getTableName('review_detail')], 'd.review_id = r.review_id', [])
            ->joinLeft(['c' => $this->resource->getTableName('customer_entity')], 'c.entity_id = d.customer_id', [])
            ->where('r.entity_pk_value IN (?)', $productIds)
            ->where($who)));
    }

    /**
     * The product cards of the email, made in the store view: name, page, picture and the five star links that open
     * the review form with that many stars chosen (?rating=N#review-form).
     *
     * @param int[] $ids
     * @return array<int, array{name: string, url: string, image: string, stars: array<int, string>}>
     */
    public function cards(array $ids, int $storeId): array
    {
        $cards = [];
        $this->emulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);
        try {
            $collection = $this->productCollectionFactory->create()
                ->setStoreId($storeId)
                ->addIdFilter($ids)
                ->addAttributeToSelect(['name', 'small_image', 'thumbnail'])
                ->addUrlRewrite();
            $byId = [];
            foreach ($collection as $product) {
                $byId[(int)$product->getId()] = $product;
            }
            foreach ($ids as $id) {
                if (!isset($byId[$id])) {
                    continue;
                }
                $product = $byId[$id];
                $url = (string)$product->getProductUrl();
                $stars = [];
                foreach (range(1, 5) as $n) {
                    $stars[$n] = self::ratingUrl($url, $n);
                }
                $cards[] = [
                    'name' => (string)$product->getName(),
                    'url' => $url . '#review-form',
                    'image' => (string)$this->imageHelper->init($product, 'product_small_image')->resize(240, 240)->getUrl(),
                    'stars' => $stars,
                ];
            }
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }

        return $cards;
    }

    public static function ratingUrl(string $productUrl, int $stars): string
    {
        return $productUrl . (str_contains($productUrl, '?') ? '&' : '?') . 'rating=' . $stars . '#review-form';
    }

    /**
     * The ready-to-send email of an order.
     */
    public function build(array $order, array $products): TransportInterface
    {
        $storeId = (int)$order['store_id'];
        $email = trim((string)$order['customer_email']);
        $name = trim($order['customer_firstname'] . ' ' . $order['customer_lastname']);

        return $this->transportBuilder
            ->setTemplateIdentifier($this->config->requestTemplate($storeId))
            ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
            ->setTemplateVars([
                'customer_name' => trim((string)$order['customer_firstname']),
                'order_number' => (string)$order['increment_id'],
                'products' => $products,
                'optout_url' => $this->optOut->url($email, $storeId),
            ])
            ->setFromByScope($this->config->requestSender($storeId), $storeId)
            ->addTo($email, $name)
            ->getTransport();
    }

    protected function deliver(TransportInterface $transport): void
    {
        $transport->sendMessage();
    }

    /**
     * The latest handled orders for the admin page.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 200): array
    {
        $db = $this->resource->getConnection();

        return $db->fetchAll($db->select()
            ->from(['q' => $this->resource->getTableName(self::TABLE)], ['order_id', 'store_id', 'sent_at', 'status'])
            ->joinLeft(['o' => $this->resource->getTableName('sales_order')], 'o.entity_id = q.order_id', ['increment_id'])
            ->order('q.sent_at DESC')
            ->order('q.order_id DESC')
            ->limit($limit));
    }

    /**
     * @return array<string, int> status => number of orders
     */
    public function counts(): array
    {
        $db = $this->resource->getConnection();

        return array_map('intval', $db->fetchPairs($db->select()
            ->from($this->resource->getTableName(self::TABLE), ['status', 'COUNT(*)'])
            ->group('status')));
    }
}
