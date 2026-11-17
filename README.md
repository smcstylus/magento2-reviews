<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# Reviews

**Product reviews for Magento 2 in 10 themes, with shop replies, verified buyers, customer photos, helpful votes, a reviews widget, a review request email after delivery and Google rich results, every feature behind its own switch.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.6--p15%20tested-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.4-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)

[What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Features](#features) · [Configuration](#configuration)

<br>

<a href="media/readme/reviews-tab.png"><img src="media/readme/reviews-tab.png" alt="The product Reviews tab in theme 1: average 4.0 with bars per star and a Write a review button on the left, the sortable list on the right with verified buyer badges, customer photos, helpful votes and shop replies, numbered pages (demo data)" width="900"></a>

<sub>Theme 1 · Summary + list: average and bars per star, the list with photos, badges, votes and shop replies (demo data).</sub>

</div>

---

## What it does

| | |
| --- | --- |
| 🎨 **10 themes** | Summary, list and form change together; one theme per store view. Works with any storefront theme. |
| 💬 **Shop reply** | Answer a review in the admin; the reply shows under it and the author can get an email. |
| ✅ **Verified buyer** | A badge when the author's account or email address bought the product, in the order statuses you choose. |
| 📷 **Customer photos** | Up to 10 per review, re-encoded as new JPEGs without camera data, moderated with the review, with a photo viewer. |
| 👍 **Votes and sorting** | "Was this helpful?" once per visitor (no IP stored); newest, most helpful, highest or lowest. |
| 🧩 **Widget** | Reviews of one product, the latest of the shop or chosen ones, as a grid, carousel, home strip or sidebar list. |
| ✉️ **Review request email** | One email per order after delivery, with the products and clickable stars; unsubscribe link. |
| 🔎 **Rich results** | AggregateRating and Review as JSON-LD, its own script or merged into the theme's Product. |

Magento's reviews, ratings and moderation stay as they are: the module only adds its own data next to them.
When it is off for a store view, the theme's own Reviews tab comes back unchanged.

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or later (tested up to 2.4.6-p15)
- PHP 8.1 – 8.4 (tested on 8.1) with GD (JPEG and PNG)
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.31.0 or later
- Magento cron running (review request email)

## Install

```bash
composer require smcstylus/module-reviews
bin/magento module:enable SMCstylus_Reviews
bin/magento setup:upgrade
bin/magento setup:di:compile          # production mode
bin/magento setup:static-content:deploy   # production mode
bin/magento cache:flush
```

**First run:** the module is off after installation. Turn it on in **Stores → Configuration → SMCstylus →
Reviews → General → Enabled**, for the whole shop or one store view. If your theme already outputs a Product
JSON-LD with a rating, read [Rich results](#rich-results) first. For existing reviews, compute the badges once:

```bash
bin/magento smcstylus:reviews:verify
```

**Update:** `composer update smcstylus/module-reviews`, then `bin/magento setup:upgrade`,
`setup:di:compile` and `setup:static-content:deploy` (production mode) and `cache:flush`.

## Features

### Themes

**Six of the ten themes**

<a href="media/readme/themes.png"><img src="media/readme/themes.png" alt="Six review themes side by side: 2 Card with initial, 4 Timeline, 7 Mosaic with a photos tile, 8 Dark with a gold ring, 9 Conversation with reply bubbles, 10 Filters with filter buttons (demo data)" width="900"></a>

<sub>2 · Card with initial, 4 · Timeline, 7 · Mosaic, 8 · Dark, 9 · Conversation, 10 · Filters (demo data).</sub>

| Theme | Look |
| --- | --- |
| 1 · Summary + list | Average and bars per star on the left, the list on the right; numbered pages. |
| 2 · Card with initial | Each review a card with the author's initial; "More reviews" button. |
| 3 · Two columns | Reviews in two columns under a wide summary; numbered pages. |
| 4 · Timeline | Reviews on a vertical timeline; the form in 3 steps. |
| 5 · Editorial | The most helpful review as a large quote; underlined form fields. |
| 6 · Compact | Dense list with one distribution bar and a one-line form. |
| 7 · Mosaic | Cards in columns, a customer photos tile, the form in a side panel (bottom sheet on phones). |
| 8 · Dark | Dark background, gold ring with the average. |
| 9 · Conversation | Reviews as messages, the shop reply as the answer bubble. |
| 10 · Filters | Filter buttons per star, verified buyers and photos, "Read more", "1★ Poor … 5★ Excellent" buttons. |

Pages and "More reviews" load without reloading the page and keep the sort and the filter. Votes, verified
flags and the form key never live in the cached page, so full page cache and Varnish keep working. Colours are
CSS custom properties on `.smcr` (`--smcr-star`, `--smcr-accent`, `--smcr-ok`, …).

### Shop reply, verified buyer, votes

Marketing → All Reviews → a review gets a **Shop Reply** box (with the date and who answered) and a **Customer
Photos** box. Tick "Notify the Author by Email" to email the author (customer accounts only: Magento keeps no
address for guest reviews).

<a href="media/readme/admin-reply-photos.png"><img src="media/readme/admin-reply-photos.png" alt="The review edit page in the admin: Verified Buyer yes, the reply text, the reply date, the Notify the Author by Email checkbox, and two customer photos with Delete checkboxes (demo data)" width="900"></a>

<sub>The module's fieldsets on Marketing → All Reviews → edit (demo data).</sub>

The **Verified buyer** badge is computed when a review is posted, edited or approved: the author's account, or
its email address, has an order with the product in one of the chosen statuses. `bin/magento
smcstylus:reviews:verify` recomputes all reviews after you change the statuses.

### Customer photos

"Add photos" in the form of every theme. The browser checks number, size and type; the server checks again,
accepts only real images GD can read, draws each one into a new JPEG (EXIF and GPS dropped, orientation applied,
at most 1600 px, plus a 480 px thumbnail) under a random name in `pub/media/smcstylus/reviews/`. Photos show only
once the review is approved, open in a keyboard-friendly viewer and are deleted with their review.

<a href="media/readme/photo-viewer.png"><img src="media/readme/photo-viewer.png" alt="The photo viewer open over the product page: a large customer photo, previous and next arrows, a close button and Photo 1 of 2 (demo data)" width="900"></a>

<sub>The photo viewer: arrows, Esc, focus returns to the thumbnail (demo photo).</sub>

### Widget

**Content → Widgets** or **Insert Widget** in a CMS page or block: **SMCstylus Reviews**. Source (latest of
the shop, one product, chosen review ids), number, minimum rating, only with photos, display (grid, carousel,
home strip, sidebar), style ("C · Quote" or themes 1–10) and product name/picture on each review.

```text
{{widget type="SMCstylus\\Reviews\\Block\\Widget\\Reviews" source="latest" count="9" display="carousel" style="c"}}
```

<a href="media/readme/widget.png"><img src="media/readme/widget.png" alt="The widget as a carousel of quote cards with stars, photos, verified badges, arrows and dots, and below it the dark home strip with the shop average 4.4 of 5 and scrolling mini reviews (demo data)" width="900"></a>

<sub>Carousel in style "C · Quote" and the dark home page strip with the shop's average (demo data).</sub>

### Review request email

One email per order, ever: when the order has been in one of the chosen statuses (for example Complete or your
own "delivered" status) for the set number of days, the customer gets the products of the order, at most 6,
each with five clickable stars and a **Write a review** button. A star opens the product page with the form open
and that many stars already chosen (`?rating=1..5#review-form`, every theme).

<a href="media/readme/request-email.png"><img src="media/readme/request-email.png" alt="The review request email: greeting with the first name, a thank-you line, three products each with a picture, five orange stars and a Write a review button, and a footer with the unsubscribe link (demo data)" width="660"></a>

<sub>The email in English; it speaks the language of the store view (demo data).</sub>

The rules: the order's store view has the module and the email on; it was placed on or after the **Start Date**
(empty = the day the email is first switched on, so older orders are never mailed); it reached a status at
least *N* days ago (first matching entry of the status history, else the order's last update); it has an address
that did not unsubscribe; its products are still enabled and visible and, by default, not yet reviewed by that
customer. Every handled order is recorded (sent, failed or the reason it was skipped) and listed in
**SMCstylus Tools → Reviews → Review Emails**. The unsubscribe link (signed) leads to a small confirmation page;
only a hash of the address is kept. The cron sends every day at 10:00; check first with a dry run:

```bash
bin/magento smcstylus:reviews:requests --dry-run
```

### Rich results

With **Rich Results** on, Google gets the average rating and the top reviews as JSON-LD, and the list has no
microdata of its own. **Output → Own JSON-LD script** (default) adds a Product with them, for themes without a
Product JSON-LD. **Output → Add to the theme's product JSON-LD** adds nothing of its own: the theme's JSON-LD
template reads the block `smcstylus.reviews.jsonld.data` and merges `getStructuredData()` into its Product, so
Google sees one product. Shop replies are never sent as reviews.

## Configuration

**Stores → Configuration → SMCstylus → Reviews** (per store view, except the order statuses and the start date)

<a href="media/readme/settings.png"><img src="media/readme/settings.png" alt="The General and Shop Reply settings: Enabled, Theme, Reviews per Page, Default Sort, Show the Sort Control, Show the Summary, Hide the Form, Form Position, Guest Reviews link, Reply enabled, Reply Label, Email the Author" width="900"></a>

<sub>General and Shop Reply settings.</sub>

| Group | Settings (default) |
| --- | --- |
| General | Enabled (No), Theme (1), Reviews per Page (10), Default Sort (Newest), Show the Sort Control (Yes), Show the Summary (Yes), Hide the Form until "Write a review" (Yes), Form Position (above the list), link to Magento's guest reviews setting |
| Shop Reply | Enabled (Yes), Reply Label ("Reply from {{store name}}"), Email the Author when Answered (No), Email Template, Email Sender |
| Verified Buyer | Enabled (Yes), Order Statuses that Count as Bought (Complete; global) |
| Customer Photos | Enabled (No), Maximum Photos per Review (4), Maximum Size per Photo (5 MB), Allowed Types (JPG, PNG) |
| Helpful Votes | Enabled (Yes) |
| Rich Results (JSON-LD) | Enabled (Yes), Output (own JSON-LD script) |
| Storefront URLs | My Reviews Page (`my-reviews`): the address of the customer's reviews page, in each store view's language (e.g. `/recenziile-mele`); the native `/review/customer/` keeps working |
| Review Request Email | Enabled (No), Days after the Order Reached the Statuses (7), Order Statuses (Complete; global), Email Template, Email Sender, Only Customers who Did Not Review the Product Yet (Yes), Start Date (global) |

<a href="media/readme/settings-request.png"><img src="media/readme/settings-request.png" alt="The Review Request Email settings: Enabled, Days, Order Statuses, Email Template, Email Sender, Only Customers who Did Not Review the Product Yet, Start Date" width="900"></a>

<sub>Review Request Email settings.</sub>

**Help**

<a href="media/readme/help.png"><img src="media/readme/help.png" alt="The Help page in the admin: table of contents, what the module does, every setting and the ten themes" width="900"></a>

<sub>The full guide is in the admin: SMCstylus Tools → Reviews → Help.</sub>

## Uninstall

```bash
bin/magento module:disable SMCstylus_Reviews
composer remove smcstylus/module-reviews
bin/magento setup:upgrade
```

Magento's reviews and ratings stay and the theme's Reviews tab comes back. Left behind: the tables
`smcstylus_review`, `smcstylus_review_photo`, `smcstylus_review_vote`, `smcstylus_review_request`,
`smcstylus_review_optout`, the settings under `smc_reviews/*`, the photos in `pub/media/smcstylus/reviews/` and the
visitor cookie of the votes. Drop them by hand if you do not reinstall.

## Where things are

- **SMCstylus Tools → Reviews** — Review Emails, Configuration, Help, About
- **Stores → Configuration → SMCstylus → Reviews**
- **Marketing → All Reviews → edit** — Shop Reply and Customer Photos
- **Content → Widgets** — widget type *SMCstylus Reviews*
- Console: `smcstylus:reviews:verify`, `smcstylus:reviews:requests [--dry-run] [--limit=N] [--store=code]`,
  `smcstylus:reviews:photos-clean [--dry-run]` (photo files left after products were deleted)
- Cron: `smcstylus_reviews_requests`, every day at 10:00
- Storefront: `smcreviews/optout` (unsubscribe page), `smcreviews/vote/*` (votes)

## Links

- Repository: <https://github.com/smcstylus/magento2-reviews>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-reviews/issues>

## License

MIT. See [LICENSE](LICENSE), and [NOTICE](NOTICE) for the parts that come from others.

© Mihai Calin Simion · [simion.mihai.calin@gmail.com](mailto:simion.mihai.calin@gmail.com) · [smcstylus.com](https://smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
