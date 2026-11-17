<?php
/**
 * SMCstylus_Reviews – Help block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_Reviews';
    }

    public function getIconClass(): string
    {
        return 'ri-star-smile-line';
    }

    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_reviews']);
    }

    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smcreviews/about/index');
    }

    public function getDocSections(): array
    {
        return [
            [
                'id' => 'overview',
                'title' => (string)__('1. What it does'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The product Reviews tab gets a summary (average rating, number of reviews per star), a sortable list with pages, the review form and, under each review, the shop reply, the "Verified buyer" badge and "Was this helpful?" votes. Google gets the rating as JSON-LD.')],
                    ['type' => 'p', 'text' => (string)__('Also: 10 themes, customer photos, a reviews widget for any page, and an email after delivery asking for a review. Every feature has its own switch.')],
                    ['type' => 'p', 'text' => (string)__('Magento\'s reviews, ratings and moderation stay as they are: the module only adds its own data next to them. When it is off for a store view, the theme\'s own Reviews tab comes back unchanged.')],
                ],
            ],
            [
                'id' => 'settings',
                'title' => (string)__('2. Settings'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Stores > Configuration > SMCstylus > Reviews. Every setting can be changed per store view, except the order statuses, which count for all store views. The module is off after installation.')],
                    ['type' => 'table', 'head' => [(string)__('Setting'), (string)__('What it does')], 'rows' => [
                        [(string)__('Enabled'), (string)__('Shows the module\'s Reviews tab on this store view. Default: No.')],
                        [(string)__('Theme'), (string)__('The look of the summary, the list and the form. Default: 1 · Summary + list. See 3. Themes.')],
                        [(string)__('Reviews per Page'), (string)__('5, 10, 15, 20 or 25, default 10. Only reviews are counted: a shop reply belongs to its review. The pages appear only when there are more reviews, and change without reloading the page.')],
                        [(string)__('Default Sort, Show the Sort Control'), (string)__('Newest (default), most helpful, highest or lowest rating; the visitor can change it unless the control is hidden.')],
                        [(string)__('Show the Summary'), (string)__('Average rating, number of reviews per star and the "Write a review" button. Default: Yes.')],
                        [(string)__('Hide the Form until "Write a review"'), (string)__('Default: Yes. The form is always open when the product has no reviews yet.')],
                        [(string)__('Form Position'), (string)__('The form opens above (default) or below the list of reviews.')],
                        [(string)__('Guest Reviews'), (string)__('Whether guests may write reviews is Magento\'s own setting: the link opens it.')],
                    ]],
                ],
            ],
            [
                'id' => 'themes',
                'title' => (string)__('3. Themes'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Each theme is a summary, a list and its own form; all of them have the shop reply, the badge, votes and photos. Pick one per store view in General > Theme.')],
                    ['type' => 'table', 'head' => [(string)__('Theme'), (string)__('Look')], 'rows' => [
                        [(string)__('1 · Summary + list'), (string)__('Average and bars per star on the left, the list on the right; numbered pages.')],
                        [(string)__('2 · Card with initial'), (string)__('Each review a card with the author\'s initial; "More reviews" button.')],
                        [(string)__('3 · Two columns'), (string)__('Reviews in two columns under a wide summary; numbered pages.')],
                        [(string)__('4 · Timeline'), (string)__('Reviews on a vertical timeline; the form in 3 steps.')],
                        [(string)__('5 · Editorial'), (string)__('The most helpful review as a large quote, the others like an article; underlined form fields.')],
                        [(string)__('6 · Compact'), (string)__('Dense list with one distribution bar and a form in one line; for long pages.')],
                        [(string)__('7 · Mosaic'), (string)__('Cards in columns, a tile with the customer photos, the form in a side panel (a bottom sheet on phones).')],
                        [(string)__('8 · Dark'), (string)__('Dark background, gold ring with the average, dark form fields.')],
                        [(string)__('9 · Conversation'), (string)__('Reviews as messages, the shop reply as the answer bubble; message-box form.')],
                        [(string)__('10 · Filters'), (string)__('Filter buttons per star, verified buyers and photos, "Read more" on long texts, form with "1★ Poor … 5★ Excellent" buttons.')],
                    ]],
                    ['type' => 'p', 'text' => (string)__('Themes 2, 4, 5, 7, 9 and 10 add the next page with "More reviews"; themes 1, 3, 6 and 8 show numbered pages. Both load without reloading the page and keep the sort and the filter.')],
                ],
            ],
            [
                'id' => 'reply',
                'title' => (string)__('4. Shop reply'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Marketing > All Reviews > open a review: the "Shop Reply" box takes the reply. It is shown under the review with its date and the label of the settings ("Reply from {{store name}}"). Emptying the box removes the reply.')],
                    ['type' => 'p', 'text' => (string)__('Tick "Notify the Author by Email" to email the author when you save. It works only when Shop Reply > Email the Author is on for the store view where the review was written and the author wrote it from a customer account: Magento keeps no email address for guest reviews.')],
                ],
            ],
            [
                'id' => 'verified',
                'title' => (string)__('5. Verified buyer'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('A review gets the "Verified buyer" badge when it was written from a customer account and that account, or its email address, has an order containing the product in one of the statuses of Verified Buyer > Order Statuses (default: Complete). Guest reviews are never verified, because they carry no email address.')],
                    ['type' => 'p', 'text' => (string)__('The flag is computed when a review is posted, edited or approved. For existing reviews, or after changing the statuses, run:')],
                    ['type' => 'code', 'text' => 'bin/magento smcstylus:reviews:verify'],
                ],
            ],
            [
                'id' => 'votes',
                'title' => (string)__('6. Helpful votes and sorting'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Every visitor can vote once per review. The vote is tied to a random id in a cookie of the visitor\'s browser; only a hash of it is stored, never the IP address. The counts are loaded separately from the cached page, so they are always current.')],
                    ['type' => 'p', 'text' => (string)__('Sort: newest, most helpful (yes minus no votes), highest or lowest rating. The default comes from General > Default Sort.')],
                ],
            ],
            [
                'id' => 'photos',
                'title' => (string)__('7. Customer photos'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('With Customer Photos on, the form of every theme has "Add photos". The browser checks the number, size and type first; the server checks them again and accepts only real images that PHP GD can read.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Every photo is drawn again into a new JPEG: the camera data (EXIF, GPS) is not copied, the EXIF orientation is applied, the long side is at most 1600 px, and a 480 px thumbnail is made.'),
                        (string)__('File names are random, under pub/media/smcstylus/reviews/; the original name is never kept.'),
                        (string)__('Photos are moderated with their review: they show only once the review is approved. A refused photo never stops the review; the customer sees why.'),
                        (string)__('Marketing > All Reviews > a review > "Customer Photos": delete single photos. Deleting the review deletes its photo files.'),
                        (string)__('Deleting a product deletes its reviews and their photo rows, but Magento does not tell the module: remove the files left behind with the command below (--dry-run only lists them).'),
                    ]],
                    ['type' => 'code', 'text' => "bin/magento smcstylus:reviews:photos-clean --dry-run\nbin/magento smcstylus:reviews:photos-clean"],
                ],
            ],
            [
                'id' => 'widget',
                'title' => (string)__('8. Reviews widget'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The "SMCstylus Reviews" widget shows approved reviews of the current store view anywhere: on the home page, in a CMS page or block, or in a layout. It shows nothing while the module is off for the store view.')],
                    ['type' => 'table', 'head' => [(string)__('Option'), (string)__('Values')], 'rows' => [
                        [(string)__('Source'), (string)__('The latest reviews of the shop; the reviews of one product (SKU, product chooser, or empty for the product of the page); chosen reviews by ID, in the order typed.')],
                        [(string)__('Number of Reviews, Minimum Rating, Only Reviews with Photos'), (string)__('1 to 30 reviews; 1 to 5 stars and up; photos need Customer Photos on.')],
                        [(string)__('Display'), (string)__('Grid (2, 3 or 4 columns on computers, 2 on tablets, 1 on phones), carousel (arrows, dots, keyboard, optional scrolling by itself), dark home page strip with the shop\'s average, or a sidebar list.')],
                        [(string)__('Style'), (string)__('"C · Quote" or the look of themes 1 to 10.')],
                        [(string)__('Show the Product'), (string)__('Product name, picture and link on each review; by default yes for the latest and the chosen reviews.')],
                    ]],
                    ['type' => 'p', 'text' => (string)__('In a CMS page or block: Insert Widget > SMCstylus Reviews, or write the directive by hand:')],
                    ['type' => 'code', 'text' => '{{widget type="SMCstylus\\\\Reviews\\\\Block\\\\Widget\\\\Reviews" source="latest" count="9" display="carousel" style="c"}}'],
                    ['type' => 'p', 'text' => (string)__('Content > Widgets > Add Widget (type SMCstylus Reviews) places it on chosen pages and containers. In a layout file:')],
                    ['type' => 'code', 'text' => "<block class=\"SMCstylus\\Reviews\\Block\\Widget\\Reviews\" name=\"home.reviews\">\n    <arguments>\n        <argument name=\"source\" xsi:type=\"string\">latest</argument>\n        <argument name=\"count\" xsi:type=\"string\">12</argument>\n        <argument name=\"display\" xsi:type=\"string\">strip</argument>\n    </arguments>\n</block>"],
                ],
            ],
            [
                'id' => 'jsonld',
                'title' => (string)__('9. Rich results'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('With Rich Results on, Google gets the average rating (AggregateRating) and the top reviews as JSON-LD, and the review list has no microdata of its own, so nothing is counted twice. Shop replies are never sent as reviews.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Output "Own JSON-LD script" (default): the module adds a Product with the rating and the 5 most helpful reviews. For themes that have no Product JSON-LD.'),
                        (string)__('Output "Add to the theme\'s product JSON-LD": no script of its own. The rating and the 5 latest reviews are given to the theme, which adds them to its own Product. The theme\'s JSON-LD template must read the block smcstylus.reviews.jsonld.data (method getStructuredData()); without that, choose the own script.'),
                    ]],
                    ['type' => 'warn', 'text' => (string)__('Google must see one Product per page. If the theme or another module already outputs a Product with a rating, use "Add to the theme\'s product JSON-LD" or switch the other rating off.')],
                ],
            ],
            [
                'id' => 'request',
                'title' => (string)__('10. Review request email'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('After delivery the customer gets one email with the products of the order: picture, name, five stars and a "Write a review" button. A star opens the product page with the form open and that many stars chosen (?rating=1 to 5); the button opens the form.')],
                    ['type' => 'p', 'text' => (string)__('An order is emailed when, for its store view, the module and the email are on, and:')],
                    ['type' => 'ul', 'items' => [
                        (string)__('its status is now one of Order Statuses (on many shops "Complete"; add your own "delivered" status if you have one);'),
                        (string)__('it was placed on or after the Start Date: empty means the day the email is first switched on, so older orders are never emailed;'),
                        (string)__('it reached one of those statuses at least "Days after" days ago: the first entry of the order\'s status history with one of the statuses, or, without one, the order\'s last update;'),
                        (string)__('it has an email address that did not unsubscribe for the store view;'),
                        (string)__('it has products that are still enabled and visible on the store view and, with "Only Customers who Did Not Review the Product Yet", that the customer (account or email address) has not reviewed yet. At most 6 products per email.'),
                    ]],
                    ['type' => 'p', 'text' => (string)__('Every order is handled once, ever: sent, failed (not tried again) or skipped with the reason. SMCstylus Tools > Reviews > Review Emails lists the latest 200. The cron sends every day at 10:00 (the shop\'s time zone), at most 500 orders per run.')],
                    ['type' => 'p', 'text' => (string)__('The email speaks the language of the store view. Its footer says why the customer gets it and has an unsubscribe link: a small page asks to confirm, then the address (stored only as a hash) never gets a review request from that store view again. Change the text in Marketing > Email Templates (template "SMCstylus Reviews: review request after delivery").')],
                    ['type' => 'note', 'text' => (string)__('Before switching it on, see what would be sent: the dry run sends and records nothing.')],
                    ['type' => 'code', 'text' => "bin/magento smcstylus:reviews:requests --dry-run\nbin/magento smcstylus:reviews:requests --store=default --limit=20"],
                ],
            ],
            [
                'id' => 'commands',
                'title' => (string)__('11. Console commands'),
                'blocks' => [
                    ['type' => 'table', 'head' => [(string)__('Command'), (string)__('What it does')], 'rows' => [
                        ['smcstylus:reviews:verify', (string)__('Recomputes the "Verified buyer" flag of every review.')],
                        ['smcstylus:reviews:requests [--dry-run] [--limit=N] [--store=code]', (string)__('Sends the review request emails that are due now, like the cron. Prints order numbers only, never addresses.')],
                        ['smcstylus:reviews:photos-clean [--dry-run]', (string)__('Deletes photo files whose review no longer exists and the empty photo folders.')],
                    ]],
                ],
            ],
            [
                'id' => 'cache',
                'title' => (string)__('12. Page cache and theme'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The product page and the review list are cached (full page cache, Varnish). A new reply or an approved review refreshes the product\'s cache. Votes are never part of the cached page.')],
                    ['type' => 'p', 'text' => (string)__('Colours come from CSS custom properties on .smcr, for example:')],
                    ['type' => 'code', 'text' => '.smcr { --smcr-star: #f5a623; --smcr-accent: #8c6a4f; --smcr-ok: #2e7d32; }'],
                ],
            ],
            [
                'id' => 'urls',
                'title' => (string)__('13. Address of the My Reviews page'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The My Reviews page is part of the customer account. Its address is a setting for each store view (Storefront URLs > My Reviews Page): write the word in that store\'s language, and the links in the shop and in emails use it as /<key>.')],
                    ['type' => 'note', 'text' => (string)__('A key that is empty, or not made of lowercase letters, digits and hyphens, falls back to `my-reviews`. The native address `/review/customer/` keeps working. A single review keeps its native address.')],
                ],
            ],
        ];
    }
}
