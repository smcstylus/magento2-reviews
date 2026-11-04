<?php
/**
 * SMCstylus_Reviews – The unsubscribe link of the review request email (smcreviews/optout?e=&s=&k=).
 *
 * GET shows a small page with a button (mail scanners that open links never unsubscribe anyone); the POST of that
 * button (form key checked by Magento) records the address hash for the store view and confirms. Never cached.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Controller\Optout;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Reviews\Model\OptOut;

class Index implements HttpGetActionInterface, HttpPostActionInterface
{
    public function __construct(
        private readonly Http $request,
        private readonly PageFactory $pageFactory,
        private readonly OptOut $optOut
    ) {
    }

    public function execute(): Page
    {
        $hash = (string)$this->request->getParam('e');
        $storeId = (int)$this->request->getParam('s');
        $signature = (string)$this->request->getParam('k');
        if (!$this->optOut->isValid($hash, $storeId, $signature)) {
            $state = 'invalid';
        } elseif ($this->request->isPost()) {
            $this->optOut->add($hash, $storeId);
            $state = 'done';
        } else {
            $state = $this->optOut->has($hash, $storeId) ? 'done' : 'ask';
        }
        $page = $this->pageFactory->create();
        $page->getConfig()->getTitle()->set(__('Review request emails'));
        $page->getConfig()->setRobots('NOINDEX,NOFOLLOW');
        $page->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $block = $page->getLayout()->getBlock('smcreviews.optout');
        if ($block) {
            $block->addData(['state' => $state, 'hash' => $hash, 'store' => $storeId, 'signature' => $signature]);
        }

        return $page;
    }
}
