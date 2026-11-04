<?php
/**
 * SMCstylus_Reviews – Review request emails: addresses that asked for no more of them.
 *
 * Only a sha256 hash of the lower-case address is stored, per store view. The link in the email carries the hash, the
 * store view and an HMAC of both made with the shop's encryption key, so nobody can unsubscribe someone else's address.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\UrlFactory;

class OptOut
{
    public const TABLE = 'smcstylus_review_optout';

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly DeploymentConfig $deploymentConfig,
        private readonly UrlFactory $urlFactory
    ) {
    }

    public static function hash(string $email): string
    {
        return hash('sha256', mb_strtolower(trim($email)));
    }

    public function sign(string $hash, int $storeId): string
    {
        return hash_hmac('sha256', $hash . '|' . $storeId, 'smcr-optout|' . (string)$this->deploymentConfig->get('crypt/key'));
    }

    public function isValid(string $hash, int $storeId, string $signature): bool
    {
        return (bool)preg_match('/^[0-9a-f]{64}$/', $hash) && $storeId > 0 && hash_equals($this->sign($hash, $storeId), $signature);
    }

    /**
     * The unsubscribe link of an address for a store view (storefront URL of that store view).
     */
    public function url(string $email, int $storeId): string
    {
        $hash = self::hash($email);

        return $this->urlFactory->create()->setScope($storeId)->getUrl('smcreviews/optout', [
            '_nosid' => true,
            '_query' => ['e' => $hash, 's' => $storeId, 'k' => $this->sign($hash, $storeId)],
        ]);
    }

    public function isOptedOut(string $email, int $storeId): bool
    {
        return $this->has(self::hash($email), $storeId);
    }

    public function has(string $hash, int $storeId): bool
    {
        $db = $this->resource->getConnection();

        return (bool)$db->fetchOne($db->select()->from($this->resource->getTableName(self::TABLE), [new \Zend_Db_Expr('1')])
            ->where('email_hash = ?', $hash)->where('store_id = ?', $storeId));
    }

    public function add(string $hash, int $storeId): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName(self::TABLE),
            ['email_hash' => $hash, 'store_id' => $storeId],
            ['store_id']
        );
    }

    public function count(): int
    {
        $db = $this->resource->getConnection();

        return (int)$db->fetchOne($db->select()->from($this->resource->getTableName(self::TABLE), 'COUNT(*)'));
    }
}
