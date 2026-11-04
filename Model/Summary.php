<?php
/**
 * SMCstylus_Reviews – Review summary of a product on a store view: count, average, count per star, verified,
 * with photos, plus the top reviews for the rich results. One query per product and store; the product page around it is
 * full-page cached under the product tag, which Magento cleans when a review changes.
 *
 * The rating of a review is the average of its rating votes (all rating codes), on a 1-5 scale.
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

class Summary
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @return array{total: int, voted: int, average: float, stars: array<int, int>, verified: int, photos: int}
     */
    public function get(int $productId, int $storeId): array
    {
        $photos = 'EXISTS(SELECT 1 FROM ' . $this->resource->getTableName(Photos::TABLE) . ' ph WHERE ph.review_id = r.review_id)';
        $rows = $this->resource->getConnection()->fetchAll(
            $this->approved($productId, $storeId)->columns([
                'verified' => new \Zend_Db_Expr('COALESCE(s.verified, 0)'),
                'photos' => new \Zend_Db_Expr($photos),
            ])
        );

        return self::compute($rows);
    }

    /**
     * Pure math, so it can be checked without data.
     *
     * @param array<array{pct: ?string, verified: int|string, photos?: int|string}> $rows one per approved review
     */
    public static function compute(array $rows): array
    {
        $stars = array_fill(1, 5, 0);
        $sum = 0.0;
        $voted = 0;
        $verified = 0;
        $photos = 0;
        foreach ($rows as $row) {
            $verified += (int)$row['verified'];
            $photos += (int)($row['photos'] ?? 0);
            if ($row['pct'] === null) {
                continue;
            }
            $rating = (float)$row['pct'] / 20;
            $stars[max(1, min(5, (int)round($rating)))]++;
            $sum += $rating;
            $voted++;
        }

        return [
            'total' => count($rows),
            'voted' => $voted,
            'average' => $voted ? $sum / $voted : 0.0,
            'stars' => $stars,
            'verified' => $verified,
            'photos' => $photos,
        ];
    }

    /**
     * The most helpful, then newest, approved reviews with their rating (1-5, null without votes); with $latest
     * the newest first.
     */
    public function top(int $productId, int $storeId, int $limit, bool $latest = false): array
    {
        $select = $this->approved($productId, $storeId)
            ->join(['d' => $this->resource->getTableName('review_detail')], 'd.review_id = r.review_id', ['nickname', 'title', 'detail'])
            ->columns(['created_at' => 'r.created_at'])
            ->order($latest ? ['r.created_at DESC', 'r.review_id DESC'] : ['helpful DESC', 'r.created_at DESC', 'r.review_id DESC'])
            ->columns([
                'helpful' => new \Zend_Db_Expr('COALESCE(s.helpful_yes, 0)'),
                'verified' => new \Zend_Db_Expr('COALESCE(s.verified, 0)'),
            ])
            ->limit($limit);
        $rows = $this->resource->getConnection()->fetchAll($select);
        foreach ($rows as &$row) {
            $row['rating'] = $row['pct'] === null ? null : round((float)$row['pct'] / 20, 1);
        }

        return $rows;
    }

    private function approved(int $productId, int $storeId): Select
    {
        $db = $this->resource->getConnection();
        $votes = $db->select()
            ->from(['v' => $this->resource->getTableName('rating_option_vote')], [new \Zend_Db_Expr('AVG(v.percent)')])
            ->where('v.review_id = r.review_id');

        return $db->select()
            ->from(['r' => $this->resource->getTableName('review')], ['review_id', 'pct' => new \Zend_Db_Expr('(' . $votes . ')')])
            ->join(['rs' => $this->resource->getTableName('review_store')], 'rs.review_id = r.review_id', [])
            ->join(['e' => $this->resource->getTableName('review_entity')], "e.entity_id = r.entity_id AND e.entity_code = 'product'", [])
            ->joinLeft(['s' => $this->resource->getTableName(ReviewData::TABLE)], 's.review_id = r.review_id', [])
            ->where('r.entity_pk_value = ?', $productId)
            ->where('r.status_id = ?', Review::STATUS_APPROVED)
            ->where('rs.store_id = ?', $storeId);
    }
}
