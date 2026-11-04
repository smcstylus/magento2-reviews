<?php
/**
 * SMCstylus_Reviews – Photo types a customer may upload. A type is accepted only when PHP's GD can read it, since
 * every upload is re-encoded (WebP needs GD built with WebP).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class PhotoTypes implements OptionSourceInterface
{
    /** type => MIME */
    public const MIME = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    /**
     * Types GD can decode on this server.
     *
     * @return string[]
     */
    public static function supported(): array
    {
        $gd = function_exists('gd_info') ? gd_info() : [];
        $out = [];
        if (!empty($gd['JPEG Support'])) {
            $out[] = 'jpg';
        }
        if (!empty($gd['PNG Support'])) {
            $out[] = 'png';
        }
        if (!empty($gd['WebP Support']) && function_exists('imagecreatefromwebp')) {
            $out[] = 'webp';
        }

        return $out;
    }

    public function toOptionArray(): array
    {
        $supported = self::supported();
        $out = [];
        foreach (['jpg' => 'JPG', 'png' => 'PNG', 'webp' => 'WebP'] as $value => $label) {
            $out[] = ['value' => $value, 'label' => in_array($value, $supported, true) ? $label : (string)__('%1 (not supported by this server)', $label)];
        }

        return $out;
    }
}
