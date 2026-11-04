<?php
/**
 * SMCstylus_Reviews – Saves the shop reply of Marketing > All Reviews > edit and, when asked, emails the author;
 * deletes the photos ticked there.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Observer;

use Magento\Backend\Model\Auth\Session as AuthSession;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;
use SMCstylus\Reviews\Model\Photos;
use SMCstylus\Reviews\Model\ReplyMailer;
use SMCstylus\Reviews\Model\ReviewData;

class SaveReply implements ObserverInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly ReviewData $data,
        private readonly ReplyMailer $mailer,
        private readonly AuthSession $authSession,
        private readonly DateTime $dateTime,
        private readonly EventManager $eventManager,
        private readonly MessageManager $messageManager,
        private readonly LoggerInterface $logger,
        private readonly Photos $photos
    ) {
    }

    public function execute(Observer $observer): void
    {
        $text = $this->request->getPost('smc_reply');
        $review = $observer->getEvent()->getData('data_object');
        $id = (int)$review->getId();
        $delete = (array)$this->request->getPost('smc_photo_delete', []);
        if ($id && $delete && $this->photos->delete($id, $delete)) {
            $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $review]);
        }
        if ($text === null || !$id) {
            return; // not the edit form (mass status change, frontend, API)
        }
        $text = trim(str_replace("\r\n", "\n", (string)$text));
        if ($text !== trim((string)$this->data->get($id)['reply'])) {
            $user = $this->authSession->getUser();
            $this->data->save($id, $text === ''
                ? ['reply' => null, 'reply_at' => null, 'reply_admin_user' => null, 'reply_notified_at' => null]
                : [
                    'reply' => $text,
                    'reply_at' => $this->dateTime->gmtDate(),
                    'reply_admin_user' => $user ? trim($user->getFirstname() . ' ' . $user->getLastname()) : null,
                    'reply_notified_at' => null,
                ]);
            // the reply is part of the cached review list
            $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $review]);
        }
        if ($text === '' || !$this->request->getPost('smc_reply_notify')) {
            return;
        }
        try {
            if ($this->mailer->send($id)) {
                $this->messageManager->addSuccessMessage(__('The author was emailed about the reply.'));
            } else {
                $this->messageManager->addNoticeMessage(__('No email was sent: the author has no customer account or emails are switched off for the store view.'));
            }
        } catch (\Throwable $e) {
            $this->logger->error('SMCstylus Reviews: reply email for review ' . $id . ': ' . $e->getMessage());
            $this->messageManager->addErrorMessage(__('The reply was saved, but the email to the author could not be sent.'));
        }
    }
}
