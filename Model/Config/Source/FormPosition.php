<?php
/**
 * SMCstylus_Reviews – Where the review form sits: above or below the review list.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class FormPosition implements OptionSourceInterface
{
    public const ABOVE = 'above';
    public const BELOW = 'below';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::ABOVE, 'label' => __('Above the reviews')],
            ['value' => self::BELOW, 'label' => __('Below the reviews')],
        ];
    }
}
