<?php
/**
 * SMCstylus_Reviews – Emails the author of a review when the shop answers it.
 *
 * Sent only when Shop Reply > Email the Author is on for the review's store view, the reply is not empty and the
 * author has a customer account (its email). Guest reviews have no email address in Magento: never mailed.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Mail\TransportInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;

class ReplyMailer
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly Config $config,
        private readonly ReviewData $data,
        private readonly TransportBuilder $transportBuilder,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly DateTime $dateTime
    ) {
    }

    /**
     * The author's email, or '' when the review has no customer account behind it.
     */
    public function authorEmail(int $reviewId): string
    {
        $db = $this->resource->getConnection();

        return (string)$db->fetchOne(
            $db->select()
                ->from(['d' => $this->resource->getTableName('review_detail')], [])
                ->join(['c' => $this->resource->getTableName('customer_entity')], 'c.entity_id = d.customer_id', ['email'])
                ->where('d.review_id = ?', $reviewId)
        );
    }

    /**
     * The ready-to-send message, or null when nothing may be sent.
     */
    public function build(int $reviewId): ?TransportInterface
    {
        $db = $this->resource->getConnection();
        $review = $db->fetchRow(
            $db->select()
                ->from(['r' => $this->resource->getTableName('review')], ['product_id' => 'entity_pk_value'])
                ->join(['d' => $this->resource->getTableName('review_detail')], 'd.review_id = r.review_id', ['store_id', 'nickname', 'title'])
                ->where('r.review_id = ?', $reviewId)
        );
        $reply = trim((string)$this->data->get($reviewId)['reply']);
        $email = $this->authorEmail($reviewId);
        $storeId = (int)($review['store_id'] ?? 0);
        if (!$review || $reply === '' || $email === '' || !$this->config->replyEmail($storeId)) {
            return null;
        }
        $product = $this->productRepository->getById((int)$review['product_id'], false, $storeId);

        return $this->transportBuilder
            ->setTemplateIdentifier($this->config->replyEmailTemplate($storeId))
            ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
            ->setTemplateVars([
                'nickname' => (string)$review['nickname'],
                'review_title' => (string)$review['title'],
                'reply' => $reply,
                'product_name' => (string)$product->getName(),
                'product_url' => (string)$product->getProductUrl() . '#reviews',
            ])
            ->setFromByScope($this->config->replySender($storeId), $storeId)
            ->addTo($email, (string)$review['nickname'])
            ->getTransport();
    }

    /**
     * Sends the email and records when. Returns false when nothing was sent.
     */
    public function send(int $reviewId): bool
    {
        $transport = $this->build($reviewId);
        if (!$transport) {
            return false;
        }
        $transport->sendMessage();
        $this->data->save($reviewId, ['reply_notified_at' => $this->dateTime->gmtDate()]);

        return true;
    }
}
