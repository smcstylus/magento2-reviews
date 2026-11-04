<?php
/**
 * SMCstylus_Reviews – Sort orders of the review list.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class Sort implements OptionSourceInterface
{
    public const NEWEST = 'newest';

    /** sort code => label; the SQL lives in ViewModel\Reviews::applySort() */
    public const ORDERS = [
        'newest' => 'Newest',
        'helpful' => 'Most helpful',
        'highest' => 'Highest rating',
        'lowest' => 'Lowest rating',
    ];

    public function toOptionArray(): array
    {
        $out = [];
        foreach (self::ORDERS as $value => $label) {
            $out[] = ['value' => $value, 'label' => __($label)];
        }

        return $out;
    }
}
