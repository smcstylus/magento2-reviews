<?php
/**
 * SMCstylus_Reviews – Settings row "Guest Reviews": a link to Magento's own setting instead of a copy of it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Block\Adminhtml\System;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

class GuestLink extends Field
{
    protected function _getElementHtml(AbstractElement $element): string
    {
        $url = $this->getUrl('adminhtml/system_config/edit', ['section' => 'catalog']) . '#catalog_review-link';

        return '<a href="' . $this->escapeUrl($url) . '">'
            . $this->escapeHtml(__('Catalog > Product Reviews > Allow Guests to Write Reviews')) . '</a>';
    }

    protected function _isInheritCheckboxRequired(AbstractElement $element): bool
    {
        return false;
    }
}
