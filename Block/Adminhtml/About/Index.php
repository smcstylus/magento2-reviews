<?php
/**
 * SMCstylus_Reviews – About block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Block\Adminhtml\About;

use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;

class Index extends AbstractAbout
{
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_Reviews';
    }

    public function getIconClass(): string
    {
        return 'ri-star-smile-line';
    }

    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_reviews']);
    }

    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smcreviews/help/index');
    }
}
