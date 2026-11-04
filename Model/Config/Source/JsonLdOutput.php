<?php
/**
 * SMCstylus_Reviews – How the rich results are output: the module's own JSON-LD script, or added to the theme's
 * Product JSON-LD (the theme asks the layout for the block smcstylus.reviews.jsonld.data).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class JsonLdOutput implements OptionSourceInterface
{
    public const OWN = 'own';
    public const THEME = 'theme';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::OWN, 'label' => __('Own JSON-LD script')],
            ['value' => self::THEME, 'label' => __("Add to the theme's product JSON-LD")],
        ];
    }
}
