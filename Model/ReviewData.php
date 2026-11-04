<?php
/**
 * SMCstylus_Reviews – The module's own data of a review (table smcstylus_review): shop reply,
 * verified buyer flag and helpful vote counts. One row per review, created on first write.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Framework\App\ResourceConnection;

class ReviewData
{
    public const TABLE = 'smcstylus_review';

    private const EMPTY = [
        'reply' => null, 'reply_at' => null, 'reply_admin_user' => null, 'reply_notified_at' => null,
        'verified' => 0, 'helpful_yes' => 0, 'helpful_no' => 0,
    ];

    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    public function get(int $reviewId): array
    {
        $db = $this->resource->getConnection();
        $row = $db->fetchRow(
            $db->select()->from($this->resource->getTableName(self::TABLE))->where('review_id = ?', $reviewId)
        );

        return ($row ?: []) + ['review_id' => $reviewId] + self::EMPTY;
    }

    /**
     * Writes only the given columns; the others keep their value (or the default on a new row).
     */
    public function save(int $reviewId, array $fields): void
    {
        $fields = array_intersect_key($fields, self::EMPTY);
        if (!$fields) {
            return;
        }
        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName(self::TABLE),
            ['review_id' => $reviewId] + $fields,
            array_keys($fields)
        );
    }
}
