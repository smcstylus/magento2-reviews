<?php
/**
 * SMCstylus_Reviews – The voter's random id, kept in a first-party cookie set only when the visitor votes.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;

class VoterCookie
{
    public const NAME = 'smc_rv_voter';

    public function __construct(
        private readonly CookieManagerInterface $cookieManager,
        private readonly CookieMetadataFactory $metadataFactory
    ) {
    }

    public function get(): ?string
    {
        $id = (string)$this->cookieManager->getCookie(self::NAME);

        return preg_match('/^[a-f0-9]{32}$/', $id) ? $id : null;
    }

    public function getOrCreate(): string
    {
        $id = $this->get();
        if ($id === null) {
            $id = bin2hex(random_bytes(16));
            $this->cookieManager->setPublicCookie(
                self::NAME,
                $id,
                $this->metadataFactory->createPublicCookieMetadata()
                    ->setDuration(365 * 86400)->setPath('/')->setHttpOnly(true)->setSecure(true)->setSameSite('Lax')
            );
        }

        return $id;
    }
}
