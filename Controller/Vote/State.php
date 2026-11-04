<?php
/**
 * SMCstylus_Reviews – GET smcreviews/vote/state?ids=1,2,3: current helpful counts and the visitor's own votes. Never cached,
 * because the review list around it is (full page cache / Varnish).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Controller\Vote;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Reviews\Model\VoterCookie;
use SMCstylus\Reviews\Model\Votes;

class State implements HttpGetActionInterface
{
    private const MAX_IDS = 50;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly Votes $votes,
        private readonly VoterCookie $voterCookie
    ) {
    }

    public function execute(): Json
    {
        $ids = array_slice(explode(',', (string)$this->request->getParam('ids')), 0, self::MAX_IDS);
        $state = $this->votes->state($ids, $this->voterCookie->get(), (int)$this->storeManager->getStore()->getId());

        return $this->jsonFactory->create()
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true)
            ->setData((object)$state);
    }
}
