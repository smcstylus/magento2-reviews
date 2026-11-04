<?php
/**
 * SMCstylus_Reviews – What the theme templates need: settings of the store view, the theme registry, the summary,
 * the list sort and the rich results data.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\ViewModel;

use Magento\Catalog\Model\Product;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\Renderer\Placeholder;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Review\Model\ResourceModel\Review\Collection;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Reviews\Model\Config;
use SMCstylus\Reviews\Model\Config\Source\JsonLdOutput;
use SMCstylus\Reviews\Model\Config\Source\PhotoTypes;
use SMCstylus\Reviews\Model\Config\Source\Sort;
use SMCstylus\Reviews\Model\Photos;
use SMCstylus\Reviews\Model\ReviewData;
use SMCstylus\Reviews\Model\Summary;
use SMCstylus\Reviews\Model\Themes;

class Reviews implements ArgumentInterface
{
    /** Reviews in the rich results */
    public const JSONLD_REVIEWS = 5;

    private array $summaries = [];

    public function __construct(
        private readonly Config $config,
        private readonly Themes $themes,
        private readonly Summary $summary,
        private readonly StoreManagerInterface $storeManager,
        private readonly ResolverInterface $localeResolver,
        private readonly RequestInterface $request,
        private readonly UrlInterface $url,
        private readonly Photos $photos
    ) {
    }

    public function template(string $part): string
    {
        return $this->themes->template($this->config->theme($this->storeId()), $part);
    }

    public function showSummary(): bool
    {
        return $this->config->showSummary($this->storeId());
    }

    public function showSort(): bool
    {
        return $this->config->showSort($this->storeId());
    }

    /**
     * Whether the form starts open: always for a product without reviews.
     */
    public function formOpen(int $total): bool
    {
        return $total === 0 || !$this->config->formCollapsed($this->storeId());
    }

    /**
     * Whether the theme puts its form below the review list (setting Form Position); every theme honours it.
     */
    public function formBelow(): bool
    {
        return $this->config->formBelow($this->storeId());
    }

    /**
     * Pages only when there are more approved reviews than fit on one page (replies are part of their review).
     */
    public function showPager(int $total): bool
    {
        return $total > $this->perPage();
    }

    public function showReply(): bool
    {
        return $this->config->replyEnabled($this->storeId());
    }

    public function replyLabel(): string
    {
        return $this->config->replyLabel($this->storeId());
    }

    public function showVerified(): bool
    {
        return $this->config->verifiedEnabled($this->storeId());
    }

    public function showVotes(): bool
    {
        return $this->config->votesEnabled($this->storeId());
    }

    public function jsonLd(): bool
    {
        return $this->config->jsonLdEnabled($this->storeId());
    }

    /**
     * The module's own JSON-LD script (rich results on, output "own").
     */
    public function jsonLdOwn(): bool
    {
        return $this->jsonLd() && $this->config->jsonLdOutput($this->storeId()) === JsonLdOutput::OWN;
    }

    /**
     * Rich results handed to the theme's Product JSON-LD (rich results on, output "theme").
     */
    public function jsonLdTheme(): bool
    {
        return $this->jsonLd() && $this->config->jsonLdOutput($this->storeId()) === JsonLdOutput::THEME;
    }

    public function photosEnabled(): bool
    {
        return $this->config->photosEnabled($this->storeId());
    }

    /**
     * Photos of the listed (approved) reviews, review_id => photos; empty while photos are off.
     *
     * @param iterable<\Magento\Review\Model\Review> $reviews
     */
    public function photos(iterable $reviews): array
    {
        if (!$this->photosEnabled()) {
            return [];
        }
        $ids = [];
        foreach ($reviews as $review) {
            $ids[] = (int)$review->getId();
        }

        return $this->photos->forReviews($ids);
    }

    /**
     * The latest photos of a product's approved reviews (theme 7 tile); empty while photos are off.
     */
    public function productPhotos(int $productId, int $limit = 4): array
    {
        return $this->photosEnabled() ? $this->photos->forProduct($productId, $this->storeId(), $limit) : [];
    }

    /**
     * What the "Add photos" field needs: limit, size, accepted types (only those the server can read).
     *
     * @return array{max: int, bytes: int, mb: int, types: string[], mime: string[], accept: string}
     */
    public function uploadRules(): array
    {
        $storeId = $this->storeId();
        $types = $this->config->photoTypes($storeId);
        $mime = array_values(array_intersect_key(PhotoTypes::MIME, array_flip($types)));
        $ext = array_merge(...array_map(fn($t) => $t === 'jpg' ? ['.jpg', '.jpeg'] : ['.' . $t], $types ?: []));

        return [
            'max' => $this->config->photosMax($storeId),
            'bytes' => $this->config->photosMaxBytes($storeId),
            'mb' => (int)($this->config->photosMaxBytes($storeId) / 1048576),
            'types' => $types,
            'mime' => $mime,
            'accept' => implode(',', array_merge($ext, $mime)),
        ];
    }

    /**
     * Texts of the photo viewer (reviews.js and the widget).
     */
    public static function photoLabels(): array
    {
        return [
            'close' => (string)__('Close'),
            'prev' => (string)__('Previous photo'),
            'next' => (string)__('Next photo'),
            'of' => (string)__('Photo %1 of %2'),
        ];
    }

    /**
     * @return array{total: int, voted: int, average: float, stars: array<int, int>, verified: int, photos: int}
     */
    public function summary(int $productId): array
    {
        return $this->summaries[$productId] ??= $this->summary->get($productId, $this->storeId());
    }

    /**
     * Approved reviews with 4 or 5 stars (rounded).
     */
    public static function good(array $summary): int
    {
        return $summary['stars'][4] + $summary['stars'][5];
    }

    /**
     * The most helpful approved review (newest when nobody voted), for the pull quote of theme 5.
     *
     * @return array{review_id: string, nickname: string, title: string, detail: string, helpful: string, verified: string, rating: ?float}|null
     */
    public function topReview(int $productId): ?array
    {
        return $this->summary->top($productId, $this->storeId(), 1)[0] ?? null;
    }

    /**
     * First letter of a name, upper case ("?" for an empty one), for the avatars.
     */
    public static function initial(string $name): string
    {
        $name = trim($name);

        return $name === '' ? '?' : mb_strtoupper(mb_substr($name, 0, 1));
    }

    /**
     * Initial of the shop (Store Information > Store Name, else the store view name) for the reply avatar.
     */
    public function storeInitial(): string
    {
        return self::initial($this->config->storeName($this->storeId()) ?: (string)$this->storeManager->getStore()->getFrontendName());
    }

    /**
     * A text cut at the last word before $max characters, with "…".
     */
    public static function cut(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $part = mb_substr($text, 0, $max);
        $space = mb_strrpos($part, ' ');

        return rtrim($space ? mb_substr($part, 0, $space) : $part, ' ,.;:') . '…';
    }

    /**
     * The average with one decimal, in the store's locale (4,5 in Romanian, 4.5 in English).
     */
    public function average(float $average): string
    {
        $nf = new \NumberFormatter($this->localeResolver->getLocale(), \NumberFormatter::DECIMAL);
        $nf->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 1);
        $nf->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 1);

        return (string)$nf->format($average);
    }

    /**
     * A 0-100 share rounded to the step of the smcr-wN width classes (5).
     */
    public static function step(float $percent): int
    {
        return (int)(round(max(0, min(100, $percent)) / 5) * 5);
    }

    /**
     * "1 review", "5 reviews", "20 reviews": the (many) phrase lets languages such as Romanian say "20 de recenzii".
     */
    public static function countLabel(int $n): string
    {
        if ($n === 1) {
            return (string)__('1 review');
        }

        return $n % 100 === 0 || $n % 100 >= 20 ? self::phrase(__('%1 reviews (many)', $n), '%1 reviews') : (string)__('%1 reviews', $n);
    }

    /**
     * A phrase with a context key ("Read more (review text)"), or the plain phrase when the store's locale has no
     * translation file of this module (an en_GB store would otherwise show the key itself).
     */
    public static function phrase(Phrase $phrase, string $plain): string
    {
        $out = $phrase->render();
        $raw = (new Placeholder())->render([$phrase->getText()], $phrase->getArguments());

        return $out === $raw ? (string)__($plain, ...$phrase->getArguments()) : $out;
    }

    public function currentSort(): string
    {
        $sort = (string)$this->request->getParam('sort');

        return isset(Sort::ORDERS[$sort]) ? $sort : $this->config->defaultSort($this->storeId());
    }

    /**
     * Sort code => [label, URL of the first page of the list in that order]; the list filters (theme 10) stay.
     */
    public function sortOptions(int $productId): array
    {
        $out = [];
        foreach (Sort::ORDERS as $code => $label) {
            $out[$code] = [(string)__($label), $this->listUrl($productId, $code, $this->starFilter(), $this->verifiedFilter(), $this->photoFilter())];
        }

        return $out;
    }

    /**
     * First page of the review list (review/product/listAjax) in an order, with an optional star (1-5),
     * verified-buyers or with-photos filter.
     */
    public function listUrl(int $productId, ?string $sort = null, int $stars = 0, bool $verified = false, bool $photos = false): string
    {
        $query = ['sort' => $sort ?? $this->currentSort()];
        if ($stars >= 1 && $stars <= 5) {
            $query['stars'] = $stars;
        }
        if ($verified) {
            $query['verified'] = 1;
        }
        if ($photos) {
            $query['photos'] = 1;
        }

        return $this->url->getUrl('review/product/listAjax', ['id' => $productId, '_query' => $query]);
    }

    /**
     * The star filter of the list request (theme 10): 1-5, 0 = all. A review counts under its rounded rating,
     * like the summary bars.
     */
    public function starFilter(): int
    {
        $stars = (int)$this->request->getParam('stars');

        return $stars >= 1 && $stars <= 5 ? $stars : 0;
    }

    /**
     * The "verified buyers only" filter of the list request (theme 10), only while the badge is on.
     */
    public function verifiedFilter(): bool
    {
        return (bool)$this->request->getParam('verified') && $this->showVerified();
    }

    /**
     * The "with photos only" filter of the list request (theme 10), only while photos are on.
     */
    public function photoFilter(): bool
    {
        return (bool)$this->request->getParam('photos') && $this->photosEnabled();
    }

    public function perPage(): int
    {
        return $this->config->perPage($this->storeId());
    }

    /**
     * Adds the module's columns (smc_reply, smc_reply_at, smc_verified, smc_yes, smc_no, smc_rating 1-5), the
     * chosen order and the list filters (star = rounded rating, verified buyers, with photos) to the review list,
     * before it is loaded. Null arguments come from the request.
     */
    public function prepareList(Collection $collection, ?string $sort = null, ?int $stars = null, ?bool $verified = null, ?bool $photos = null): Collection
    {
        $sort ??= $this->currentSort();
        $stars ??= $this->starFilter();
        $verified ??= $this->verifiedFilter();
        $photos ??= $this->photoFilter();
        $resource = $collection->getResource();
        $rating = '(SELECT AVG(v.percent) / 20 FROM ' . $resource->getTable('rating_option_vote') . ' v WHERE v.review_id = main_table.review_id)';
        $collection->getSelect()->joinLeft(
            ['smc' => $resource->getTable(ReviewData::TABLE)],
            'smc.review_id = main_table.review_id',
            [
                'smc_reply' => 'smc.reply', 'smc_reply_at' => 'smc.reply_at', 'smc_verified' => 'smc.verified',
                'smc_yes' => new \Zend_Db_Expr('COALESCE(smc.helpful_yes, 0)'),
                'smc_no' => new \Zend_Db_Expr('COALESCE(smc.helpful_no, 0)'),
                'smc_rating' => new \Zend_Db_Expr($rating),
            ]
        );
        if ($stars >= 1 && $stars <= 5) {
            // same rounding as Summary::compute() (half away from zero on an exact DECIMAL average)
            $collection->getSelect()->where('ROUND(' . $rating . ') = ?', $stars);
        }
        if ($verified) {
            $collection->getSelect()->where('smc.verified = 1');
        }
        if ($photos) {
            $collection->getSelect()->where('EXISTS(SELECT 1 FROM ' . $resource->getTable(Photos::TABLE) . ' ph WHERE ph.review_id = main_table.review_id)');
        }
        // setDateOrder() already sorts by created_at DESC: it stays as the tie-breaker
        $first = match ($sort) {
            'helpful' => [['smc_yes', 'DESC'], ['smc_no', 'ASC']],
            'highest' => [['smc_rating IS NULL', 'ASC'], ['smc_rating', 'DESC']],
            'lowest' => [['smc_rating IS NULL', 'ASC'], ['smc_rating', 'ASC']],
            default => [],
        };
        foreach (array_reverse($first) as [$field, $dir]) {
            $collection->unshiftOrder($field, $dir);
        }

        return $collection;
    }

    /**
     * The JSON-LD Product of the rich results ("own" output: the 5 most helpful reviews), or null without approved
     * reviews.
     */
    public function jsonLdData(Product $product): ?array
    {
        $rating = $this->structuredData((int)$product->getId(), false);
        if (!$rating) {
            return null;
        }
        $url = (string)$product->getProductUrl();
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            '@id' => $url . '#product',
            'name' => (string)$product->getName(),
            'sku' => (string)$product->getSku(),
            'url' => $url,
        ];
        $image = (string)$product->getImage();
        if ($image !== '' && $image !== 'no_selection') {
            $data['image'] = $this->storeManager->getStore($this->storeId())->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . 'catalog/product' . $image;
        }

        return $data + $rating;
    }

    /**
     * The schema.org aggregateRating and review (up to 5: the most helpful, or the latest) of a product's approved
     * reviews, [] without any. Shop replies are not reviews and are never included.
     *
     * @return array{aggregateRating?: array, review?: array}
     */
    public function structuredData(int $productId, bool $latest): array
    {
        $storeId = $this->storeId();
        $s = $this->summary($productId);
        if (!$s['total']) {
            return [];
        }
        $data = [];
        if ($s['voted']) {
            $data['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => round($s['average'], 1),
                'bestRating' => 5,
                'worstRating' => 1,
                'ratingCount' => $s['voted'],
                'reviewCount' => $s['total'],
            ];
        }
        foreach ($this->summary->top($productId, $storeId, self::JSONLD_REVIEWS, $latest) as $row) {
            $review = [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => trim((string)$row['nickname'])],
                'datePublished' => substr((string)$row['created_at'], 0, 10),
                'reviewBody' => trim((string)$row['detail']),
            ];
            if (trim((string)$row['title']) !== '') {
                $review['name'] = trim((string)$row['title']);
            }
            if ($row['rating'] !== null) {
                $review['reviewRating'] = ['@type' => 'Rating', 'ratingValue' => $row['rating'], 'bestRating' => 5, 'worstRating' => 1];
            }
            $data['review'][] = $review;
        }

        return $data;
    }

    /**
     * Options of SMCstylus_Reviews/js/reviews.
     */
    public function jsConfig(): array
    {
        return [
            'votes' => $this->showVotes(),
            'voteUrl' => $this->url->getUrl('smcreviews/vote/add'),
            'stateUrl' => $this->url->getUrl('smcreviews/vote/state'),
            'photos' => self::photoLabels(),
        ];
    }

    private function storeId(): int
    {
        return (int)$this->storeManager->getStore()->getId();
    }
}
