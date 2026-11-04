<?php
/**
 * SMCstylus_Reviews – "Was this helpful?" votes.
 *
 * A voter is a random id kept in a cookie; the table stores only sha256(id|store), never an IP. One vote per
 * voter and review: a second vote is ignored. The counts are kept in smcstylus_review for sorting.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

class Votes
{
    public const TABLE = 'smcstylus_review_vote';

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ReviewData $data
    ) {
    }

    public static function voterHash(string $voterId, int $storeId): string
    {
        return hash('sha256', $voterId . '|' . $storeId);
    }

    /**
     * Whether the review is approved and shown on the store view.
     */
    public function isVotable(int $reviewId, int $storeId): bool
    {
        $db = $this->resource->getConnection();

        return (bool)$db->fetchOne(
            $db->select()
                ->from(['r' => $this->resource->getTableName('review')], [new \Zend_Db_Expr('1')])
                ->join(['s' => $this->resource->getTableName('review_store')], 's.review_id = r.review_id', [])
                ->where('r.review_id = ?', $reviewId)
                ->where('r.status_id = ?', \Magento\Review\Model\Review::STATUS_APPROVED)
                ->where('s.store_id = ?', $storeId)
        );
    }

    /**
     * Records the vote (+1 / -1) unless this voter already voted on the review. Returns true when recorded.
     */
    public function vote(int $reviewId, string $voterId, int $storeId, int $value): bool
    {
        $db = $this->resource->getConnection();
        $added = $db->insertArray(
            $this->resource->getTableName(self::TABLE),
            ['review_id', 'voter', 'value'],
            [[$reviewId, self::voterHash($voterId, $storeId), $value > 0 ? 1 : -1]],
            AdapterInterface::INSERT_IGNORE
        );
        if ($added) {
            $counts = $db->fetchRow(
                $db->select()
                    ->from($this->resource->getTableName(self::TABLE), [
                        'yes' => new \Zend_Db_Expr('SUM(value = 1)'),
                        'no' => new \Zend_Db_Expr('SUM(value = -1)'),
                    ])
                    ->where('review_id = ?', $reviewId)
            );
            $this->data->save($reviewId, ['helpful_yes' => (int)$counts['yes'], 'helpful_no' => (int)$counts['no']]);
        }

        return (bool)$added;
    }

    /**
     * Current counts and this voter's vote for the given reviews.
     *
     * @param int[] $reviewIds
     * @return array<int, array{yes: int, no: int, mine: int}>
     */
    public function state(array $reviewIds, ?string $voterId, int $storeId): array
    {
        $reviewIds = array_values(array_unique(array_filter(array_map('intval', $reviewIds))));
        if (!$reviewIds) {
            return [];
        }
        $db = $this->resource->getConnection();
        $out = array_fill_keys($reviewIds, ['yes' => 0, 'no' => 0, 'mine' => 0]);
        $rows = $db->fetchAll(
            $db->select()
                ->from($this->resource->getTableName(ReviewData::TABLE), ['review_id', 'helpful_yes', 'helpful_no'])
                ->where('review_id IN (?)', $reviewIds)
        );
        foreach ($rows as $row) {
            $out[(int)$row['review_id']]['yes'] = (int)$row['helpful_yes'];
            $out[(int)$row['review_id']]['no'] = (int)$row['helpful_no'];
        }
        if ($voterId) {
            $mine = $db->fetchPairs(
                $db->select()
                    ->from($this->resource->getTableName(self::TABLE), ['review_id', 'value'])
                    ->where('review_id IN (?)', $reviewIds)
                    ->where('voter = ?', self::voterHash($voterId, $storeId))
            );
            foreach ($mine as $id => $value) {
                $out[(int)$id]['mine'] = (int)$value;
            }
        }

        return $out;
    }
}
