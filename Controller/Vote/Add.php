<?php
/**
 * SMCstylus_Reviews – POST smcreviews/vote/add (review_id, value 1|-1, form_key): records a helpful vote.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Controller\Vote;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Reviews\Model\Config;
use SMCstylus\Reviews\Model\VoterCookie;
use SMCstylus\Reviews\Model\Votes;

class Add implements HttpPostActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly Config $config,
        private readonly Votes $votes,
        private readonly VoterCookie $voterCookie
    ) {
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        $result->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $storeId = (int)$this->storeManager->getStore()->getId();
        $reviewId = (int)$this->request->getParam('review_id');
        $value = (int)$this->request->getParam('value');
        if (!$this->config->isEnabled($storeId) || !$this->config->votesEnabled($storeId)
            || !in_array($value, [1, -1], true) || !$this->votes->isVotable($reviewId, $storeId)) {
            return $result->setHttpResponseCode(400)->setData(['ok' => false]);
        }
        $voter = $this->voterCookie->getOrCreate();
        $added = $this->votes->vote($reviewId, $voter, $storeId, $value);

        return $result->setData(['ok' => true, 'added' => $added] + $this->votes->state([$reviewId], $voter, $storeId)[$reviewId]);
    }
}
