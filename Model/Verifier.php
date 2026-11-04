<?php
/**
 * SMCstylus_Reviews – Verified buyer.
 *
 * A review is verified when its author has a customer account (review_detail.customer_id) and an order of
 * that account, or of its email address (a guest order with the same email counts too), contains the reviewed
 * product and is in one of the statuses of Verified Buyer > Order Statuses. Guest reviews carry no email in
 * Magento, so they are never verified. The flag is stored when the review is saved (posted, edited, approved)
 * and by `bin/magento smcstylus:reviews:verify` for existing reviews.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Framework\App\ResourceConnection;

class Verifier
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly Config $config,
        private readonly ReviewData $data
    ) {
    }

    public function isVerified(int $reviewId): bool
    {
        $db = $this->resource->getConnection();
        $author = $db->fetchRow(
            $db->select()
                ->from(['r' => $this->resource->getTableName('review')], ['product_id' => 'entity_pk_value'])
                ->join(['d' => $this->resource->getTableName('review_detail')], 'd.review_id = r.review_id', ['customer_id'])
                ->joinLeft(['c' => $this->resource->getTableName('customer_entity')], 'c.entity_id = d.customer_id', ['email'])
                ->where('r.review_id = ?', $reviewId)
        );

        return $author ? $this->hasBought((int)$author['customer_id'], (string)$author['email'], (int)$author['product_id']) : false;
    }

    /**
     * Whether the customer (by id or email) has an order with the product in a "bought" status.
     */
    public function hasBought(int $customerId, string $email, int $productId): bool
    {
        $statuses = $this->config->verifiedStatuses();
        if ($customerId <= 0 || $productId <= 0 || !$statuses) {
            return false;
        }
        $db = $this->resource->getConnection();
        $who = $db->quoteInto('o.customer_id = ?', $customerId);
        if ($email !== '') {
            $who .= ' OR ' . $db->quoteInto('o.customer_email = ?', $email);
        }
        $select = $db->select()
            ->from(['o' => $this->resource->getTableName('sales_order')], [new \Zend_Db_Expr('1')])
            ->join(['i' => $this->resource->getTableName('sales_order_item')], 'i.order_id = o.entity_id', [])
            ->where('i.product_id = ?', $productId)
            ->where('o.status IN (?)', $statuses)
            ->where($who)
            ->limit(1);

        return (bool)$db->fetchOne($select);
    }

    /**
     * Recomputes and stores the flag. Returns it.
     */
    public function update(int $reviewId): bool
    {
        $verified = $this->isVerified($reviewId);
        $this->data->save($reviewId, ['verified' => (int)$verified]);

        return $verified;
    }

    /**
     * Recomputes every product review written from a customer account; guest reviews are reset to 0.
     *
     * @return array{checked: int, verified: int}
     */
    public function backfill(): array
    {
        $db = $this->resource->getConnection();
        $ids = $db->fetchCol(
            $db->select()
                ->from(['r' => $this->resource->getTableName('review')], ['review_id'])
                ->join(['d' => $this->resource->getTableName('review_detail')], 'd.review_id = r.review_id', [])
                ->join(['e' => $this->resource->getTableName('review_entity')], "e.entity_id = r.entity_id AND e.entity_code = 'product'", [])
                ->where('d.customer_id IS NOT NULL')
        );
        $verified = 0;
        foreach ($ids as $id) {
            $verified += (int)$this->update((int)$id);
        }
        $table = $this->resource->getTableName(ReviewData::TABLE);
        $db->update($table, ['verified' => 0], $ids ? ['review_id NOT IN (?)' => $ids] : []);

        return ['checked' => count($ids), 'verified' => $verified];
    }
}
