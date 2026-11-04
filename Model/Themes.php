<?php
/**
 * SMCstylus_Reviews – Theme registry: the themes of the Reviews tab.
 *
 * A theme = view/frontend/templates/theme/<n>/{tab,list,form}.phtml + view/frontend/web/css/theme-<n>.css
 * (plain CSS on top of the shared css/reviews.css). Adding a theme = adding those files and setting
 * 'ready' => true below. A theme that is not ready falls back to the default one.
 * Every theme honours the shared settings through ViewModel\Reviews: formBelow() (form above or below the list),
 * formOpen(), showSummary(), showSort(), showPager(), showReply(), showVerified(), showVotes(), jsonLd().
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Framework\Data\OptionSourceInterface;

class Themes implements OptionSourceInterface
{
    public const DEFAULT = 1;

    public const PARTS = ['tab', 'list', 'form'];

    private const THEMES = [
        1 => ['label' => '1 · Summary + list', 'ready' => true],
        2 => ['label' => '2 · Card with initial', 'ready' => true],
        3 => ['label' => '3 · Two columns', 'ready' => true],
        4 => ['label' => '4 · Timeline', 'ready' => true],
        5 => ['label' => '5 · Editorial', 'ready' => true],
        6 => ['label' => '6 · Compact', 'ready' => true],
        7 => ['label' => '7 · Mosaic', 'ready' => true],
        8 => ['label' => '8 · Dark', 'ready' => true],
        9 => ['label' => '9 · Conversation', 'ready' => true],
        10 => ['label' => '10 · Filters', 'ready' => true],
    ];

    /**
     * The theme actually rendered for a configured number.
     */
    public function resolve(int $theme): int
    {
        return (self::THEMES[$theme]['ready'] ?? false) ? $theme : self::DEFAULT;
    }

    public function template(int $theme, string $part): string
    {
        if (!in_array($part, self::PARTS, true)) {
            throw new \InvalidArgumentException('Unknown theme part ' . $part);
        }

        return 'SMCstylus_Reviews::theme/' . $this->resolve($theme) . '/' . $part . '.phtml';
    }

    public function css(int $theme): string
    {
        return 'SMCstylus_Reviews::css/theme-' . $this->resolve($theme) . '.css';
    }

    /**
     * @return int[]
     */
    public function all(): array
    {
        return array_keys(self::THEMES);
    }

    public function toOptionArray(): array
    {
        $out = [];
        foreach (self::THEMES as $n => $theme) {
            $out[] = ['value' => $n, 'label' => __($theme['label'])];
        }

        return $out;
    }
}
