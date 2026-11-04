<?php
/**
 * SMCstylus_Reviews – Reviews for the widget: approved reviews of one store view from one product, the latest of
 * the shop, or chosen ids (in the given order), with a minimum rating and optionally only those with photos; plus
 * the average and count of a product or of the whole store view (home strip, sidebar).
 *
 * The rating of a review is the average of its rating votes on a 1-5 scale; the minimum compares the rounded
 * rating, like the summary bars, so a review without rating is left out from 2 stars up.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Review\Model\Review;

class WidgetSource
{
    public const PRODUCT = 'product';
    public const LATEST = 'latest';
    public const IDS = 'ids';
    public const MAX = 30;

    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @param array{source: string, product_id?: int, ids?: int[], count: int, min_rating?: int, only_photos?: bool} $o
     * @return array<int, array{review_id: string, product_id: string, nickname: string, title: string, detail: string, created_at: string, verified: string, rating: ?float}>
     */
    public function reviews(array $o, int $storeId): array
    {
        $count = max(1, min(self::MAX, (int)$o['count']));
        $select = $this->approved($storeId)
            ->join(['d' => $this->resource->getTableName('review_detail')], 'd.review_id = r.review_id', ['nickname', 'title', 'detail'])
            ->joinLeft(['s' => $this->resource->getTableName(ReviewData::TABLE)], 's.review_id = r.review_id', [])
            ->columns([
                'product_id' => 'r.entity_pk_value',
                'created_at' => 'r.created_at',
                'verified' => new \Zend_Db_Expr('COALESCE(s.verified, 0)'),
            ]);
        switch ($o['source']) {
            case self::PRODUCT:
                $select->where('r.entity_pk_value = ?', (int)($o['product_id'] ?? 0));
                break;
            case self::IDS:
                $ids = array_values(array_unique(array_filter(array_map('intval', $o['ids'] ?? []))));
                if (!$ids) {
                    return [];
                }
                $select->where('r.review_id IN (?)', $ids)->order(new \Zend_Db_Expr('FIELD(r.review_id, ' . implode(',', $ids) . ')'));
                break;
            case self::LATEST:
                break;
            default:
                return [];
        }
        $select->order(['r.created_at DESC', 'r.review_id DESC']);
        $min = (int)($o['min_rating'] ?? 1);
        if ($min > 1) {
            $select->where('ROUND((' . $this->votes() . ') / 20) >= ?', min(5, $min));
        }
        if (!empty($o['only_photos'])) {
            $select->where('EXISTS(SELECT 1 FROM ' . $this->resource->getTableName(Photos::TABLE) . ' ph WHERE ph.review_id = r.review_id)');
        }
        // a few more than asked: reviews of products that are off or hidden are dropped by the widget
        $rows = $this->resource->getConnection()->fetchAll($select->limit($count + 10));
        foreach ($rows as &$row) {
            $row['rating'] = $row['pct'] === null ? null : round((float)$row['pct'] / 20, 1);
        }

        return $rows;
    }

    /**
     * Approved reviews of a store view (of one product when given): count, rated count, average 1-5.
     *
     * @return array{total: int, voted: int, average: float}
     */
    public function stats(int $storeId, ?int $productId = null): array
    {
        $inner = $this->approved($storeId);
        if ($productId) {
            $inner->where('r.entity_pk_value = ?', $productId);
        }
        $db = $this->resource->getConnection();
        $row = $db->fetchRow($db->select()->from(['t' => $inner], [
            'total' => 'COUNT(*)', 'voted' => 'COUNT(t.pct)', 'average' => new \Zend_Db_Expr('AVG(t.pct) / 20'),
        ]));

        return ['total' => (int)($row['total'] ?? 0), 'voted' => (int)($row['voted'] ?? 0), 'average' => (float)($row['average'] ?? 0)];
    }

    private function votes(): string
    {
        return 'SELECT AVG(v.percent) FROM ' . $this->resource->getTableName('rating_option_vote') . ' v WHERE v.review_id = r.review_id';
    }

    private function approved(int $storeId): Select
    {
        return $this->resource->getConnection()->select()
            ->from(['r' => $this->resource->getTableName('review')], ['review_id', 'pct' => new \Zend_Db_Expr('(' . $this->votes() . ')')])
            ->join(['rs' => $this->resource->getTableName('review_store')], 'rs.review_id = r.review_id', [])
            ->join(['e' => $this->resource->getTableName('review_entity')], "e.entity_id = r.entity_id AND e.entity_code = 'product'", [])
            ->where('r.status_id = ?', Review::STATUS_APPROVED)
            ->where('rs.store_id = ?', $storeId);
    }
}
