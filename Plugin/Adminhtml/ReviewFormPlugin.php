<?php
/**
 * SMCstylus_Reviews – Adds the "Shop reply" fieldset (reply, its date and author, "notify the author"), the
 * verified buyer flag and the "Customer Photos" fieldset (thumbnails, delete per photo) to Marketing > All Reviews >
 * edit. Saved by Observer\SaveReply.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Plugin\Adminhtml;

use Magento\Framework\Data\Form;
use Magento\Framework\Escaper;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Review\Block\Adminhtml\Edit\Form as ReviewForm;
use SMCstylus\Reviews\Model\Config;
use SMCstylus\Reviews\Model\Photos;
use SMCstylus\Reviews\Model\ReplyMailer;
use SMCstylus\Reviews\Model\ReviewData;

class ReviewFormPlugin
{
    public function __construct(
        private readonly Registry $registry,
        private readonly ReviewData $data,
        private readonly Config $config,
        private readonly ReplyMailer $mailer,
        private readonly TimezoneInterface $timezone,
        private readonly Escaper $escaper,
        private readonly Photos $photos
    ) {
    }

    public function beforeSetForm(ReviewForm $subject, Form $form): array
    {
        $review = $this->registry->registry('review_data');
        $id = $review ? (int)$review->getId() : 0;
        if (!$id) {
            return [$form];
        }
        $row = $this->data->get($id);
        $fieldset = $form->addFieldset('smc_reviews', ['legend' => __('Shop Reply'), 'class' => 'fieldset-wide']);
        $fieldset->addField('smc_verified', 'note', [
            'label' => __('Verified Buyer'),
            'text' => $this->escaper->escapeHtml($row['verified'] ? __('Yes: the author bought this product') : __('No')),
        ]);
        $fieldset->addField('smc_reply', 'textarea', [
            'label' => __('Reply'),
            'name' => 'smc_reply',
            'value' => (string)$row['reply'],
            'style' => 'height:10em;',
            'note' => __('Shown under the review. Empty: no reply.'),
        ]);
        if ($row['reply_at']) {
            $info = (string)__('Answered on %1 by %2.', $this->date($row['reply_at']), (string)$row['reply_admin_user'] ?: '-');
            if ($row['reply_notified_at']) {
                $info .= ' ' . __('Author emailed on %1.', $this->date($row['reply_notified_at']));
            }
            $fieldset->addField('smc_reply_info', 'note', ['label' => __('Reply Date'), 'text' => $this->escaper->escapeHtml($info)]);
        }
        $storeId = (int)$review->getData('store_id');
        $email = $this->mailer->authorEmail($id);
        $canMail = $email !== '' && $this->config->replyEmail($storeId);
        $fieldset->addField('smc_reply_notify', 'checkbox', [
            'label' => __('Notify the Author by Email'),
            'name' => 'smc_reply_notify',
            'value' => 1,
            'disabled' => !$canMail,
            'note' => $email === ''
                ? __('The author has no customer account, so there is no email address.')
                : ($canMail ? __('Sent to %1 when you save.', $email) : __('Emails to the authors are switched off in Stores > Configuration > SMCstylus > Reviews > Shop Reply.')),
        ]);
        $photos = $this->photos->forReviews([$id])[$id] ?? [];
        if ($photos) {
            $html = '<div class="smcr-admin-photos" style="display:flex;flex-wrap:wrap;gap:12px">';
            foreach ($photos as $i => $p) {
                $html .= '<label style="display:flex;flex-direction:column;align-items:center;gap:4px;font-weight:normal">'
                    . '<a href="' . $this->escaper->escapeUrl($p['url']) . '" target="_blank" rel="noopener">'
                    . '<img src="' . $this->escaper->escapeUrl($p['thumb']) . '" alt="' . $this->escaper->escapeHtmlAttr(__('Photo %1', $i + 1)) . '"'
                    . ' style="width:96px;height:96px;object-fit:cover;border:1px solid #ccc"/></a>'
                    . '<span><input type="checkbox" name="smc_photo_delete[]" value="' . (int)$p['id'] . '"/> ' . $this->escaper->escapeHtml(__('Delete')) . '</span></label>';
            }
            $form->addFieldset('smc_reviews_photos', ['legend' => __('Customer Photos'), 'class' => 'fieldset-wide'])
                ->addField('smc_photos', 'note', [
                    'label' => __('Photos'),
                    'text' => $html . '</div>',
                    'note' => __('Shown on the site only while the review is approved. Ticked photos are deleted (file included) when you save.'),
                ]);
        }

        return [$form];
    }

    private function date(string $utc): string
    {
        return $this->timezone->formatDateTime($utc, \IntlDateFormatter::MEDIUM, \IntlDateFormatter::SHORT);
    }
}
