<?php
/**
 * SMCstylus_Reviews – Photo types a customer may upload: JPG and PNG only, and only when PHP's GD can read them,
 * since every upload is re-encoded. Checked like the other SMCstylus uploads: extension, first bytes, content type.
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
    public const MIME = ['jpg' => 'image/jpeg', 'png' => 'image/png'];

    /** First bytes of each type (as the other SMCstylus upload checks) */
    public const MAGIC = ['jpg' => '/^\xFF\xD8\xFF/', 'png' => '/^\x89PNG\r\n\x1A\n/'];

    /** File name extensions accepted for each type */
    public const EXTENSIONS = ['jpg' => ['jpg', 'jpeg'], 'png' => ['png']];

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

        return $out;
    }

    public function toOptionArray(): array
    {
        $supported = self::supported();
        $out = [];
        foreach (['jpg' => 'JPG', 'png' => 'PNG'] as $value => $label) {
            $out[] = ['value' => $value, 'label' => in_array($value, $supported, true) ? $label : (string)__('%1 (not supported by this server)', $label)];
        }

        return $out;
    }
}
