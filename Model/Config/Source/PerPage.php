<?php
/**
 * SMCstylus_Reviews – Reviews per page choices.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class PerPage implements OptionSourceInterface
{
    public const CHOICES = [5, 10, 15, 20, 25];
    public const DEFAULT = 10;

    public function toOptionArray(): array
    {
        return array_map(static fn(int $n): array => ['value' => $n, 'label' => (string)$n], self::CHOICES);
    }
}
