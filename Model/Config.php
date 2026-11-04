<?php
/**
 * SMCstylus_Reviews – Settings, per store view unless noted.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use SMCstylus\Reviews\Model\Config\Source\FormPosition;
use SMCstylus\Reviews\Model\Config\Source\JsonLdOutput;
use SMCstylus\Reviews\Model\Config\Source\PerPage;
use SMCstylus\Reviews\Model\Config\Source\PhotoTypes;
use SMCstylus\Reviews\Model\Config\Source\Sort;

class Config
{
    private const PREFIX = 'smc_reviews/';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->flag('general/enabled', $storeId);
    }

    public function theme(?int $storeId = null): int
    {
        return (int)$this->value('general/theme', $storeId);
    }

    public function perPage(?int $storeId = null): int
    {
        $n = (int)$this->value('general/per_page', $storeId);

        return in_array($n, PerPage::CHOICES, true) ? $n : PerPage::DEFAULT;
    }

    public function defaultSort(?int $storeId = null): string
    {
        $sort = (string)$this->value('general/default_sort', $storeId);

        return isset(Sort::ORDERS[$sort]) ? $sort : Sort::NEWEST;
    }

    public function formBelow(?int $storeId = null): bool
    {
        return $this->value('general/form_position', $storeId) === FormPosition::BELOW;
    }

    public function showSort(?int $storeId = null): bool
    {
        return $this->flag('general/show_sort', $storeId);
    }

    public function showSummary(?int $storeId = null): bool
    {
        return $this->flag('general/show_summary', $storeId);
    }

    public function formCollapsed(?int $storeId = null): bool
    {
        return $this->flag('general/form_collapsed', $storeId);
    }

    public function replyEnabled(?int $storeId = null): bool
    {
        return $this->flag('reply/enabled', $storeId);
    }

    /**
     * The reply heading with {{store name}} filled in. The default label is translated; a typed one stays as typed.
     */
    public function replyLabel(?int $storeId = null): string
    {
        $label = trim((string)$this->value('reply/label', $storeId)) ?: 'Reply from {{store name}}';

        return str_replace('{{store name}}', $this->storeName($storeId), (string)__($label));
    }

    /**
     * Stores > Configuration > General > Store Information > Store Name.
     */
    public function storeName(?int $storeId = null): string
    {
        return trim((string)$this->value('general/store_information/name', $storeId, ''));
    }

    public function replyEmail(?int $storeId = null): bool
    {
        return $this->flag('reply/email', $storeId);
    }

    public function replyEmailTemplate(?int $storeId = null): string
    {
        return (string)$this->value('reply/email_template', $storeId);
    }

    public function replySender(?int $storeId = null): string
    {
        return (string)$this->value('reply/sender', $storeId);
    }

    public function verifiedEnabled(?int $storeId = null): bool
    {
        return $this->flag('verified/enabled', $storeId);
    }

    /**
     * Order statuses that count as bought (global).
     *
     * @return string[]
     */
    public function verifiedStatuses(): array
    {
        $raw = (string)$this->scopeConfig->getValue(self::PREFIX . 'verified/statuses');

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public function votesEnabled(?int $storeId = null): bool
    {
        return $this->flag('votes/enabled', $storeId);
    }

    public function jsonLdEnabled(?int $storeId = null): bool
    {
        return $this->flag('jsonld/enabled', $storeId);
    }

    /**
     * Rich results output: 'own' = the module's JSON-LD script, 'theme' = data handed to the theme's Product
     * JSON-LD through the block smcstylus.reviews.jsonld.data.
     */
    public function jsonLdOutput(?int $storeId = null): string
    {
        return $this->value('jsonld/output', $storeId) === JsonLdOutput::THEME ? JsonLdOutput::THEME : JsonLdOutput::OWN;
    }

    public function photosEnabled(?int $storeId = null): bool
    {
        return $this->flag('photos/enabled', $storeId);
    }

    public function photosMax(?int $storeId = null): int
    {
        return max(1, min(10, (int)$this->value('photos/max_count', $storeId)));
    }

    /**
     * Largest upload per photo, in bytes.
     */
    public function photosMaxBytes(?int $storeId = null): int
    {
        return max(1, min(20, (int)$this->value('photos/max_size', $storeId))) * 1024 * 1024;
    }

    /**
     * Allowed photo types (jpg, png, webp) that the server can also read: WebP only where GD has it.
     *
     * @return string[]
     */
    public function photoTypes(?int $storeId = null): array
    {
        $types = array_map('trim', explode(',', (string)$this->value('photos/types', $storeId)));

        return array_values(array_filter(array_intersect(PhotoTypes::supported(), $types)));
    }

    /**
     * Review request email: the module and the email are both on for the store view.
     */
    public function requestEnabled(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId) && $this->flag('request/enabled', $storeId);
    }

    public function requestDays(?int $storeId = null): int
    {
        return max(0, min(365, (int)$this->value('request/days', $storeId)));
    }

    /**
     * Order statuses after which the review request is sent (global).
     *
     * @return string[]
     */
    public function requestStatuses(): array
    {
        $raw = (string)$this->scopeConfig->getValue(self::PREFIX . 'request/statuses');

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public function requestTemplate(?int $storeId = null): string
    {
        return (string)$this->value('request/email_template', $storeId);
    }

    public function requestSender(?int $storeId = null): string
    {
        return (string)$this->value('request/sender', $storeId);
    }

    public function requestOnlyNotReviewed(?int $storeId = null): bool
    {
        return $this->flag('request/only_not_reviewed', $storeId);
    }

    /**
     * Orders placed before this date (YYYY-MM-DD, global) are never emailed; '' when not set yet.
     */
    public function requestStartDate(): string
    {
        $date = trim((string)$this->scopeConfig->getValue(self::PREFIX . 'request/start_date'));

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';
    }

    private function flag(string $path, ?int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    private function value(string $path, ?int $storeId, string $prefix = self::PREFIX): mixed
    {
        return $this->scopeConfig->getValue($prefix . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
