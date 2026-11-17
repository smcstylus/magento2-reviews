# Changelog

All notable changes to this module are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.2.0] - 2026-11-17

### Added

- Settings > Storefront URLs > My Reviews Page: the address of the customer's reviews page for each store view, in its language (default `my-reviews`). The native `/review/customer/` keeps working.
- Requires SMCstylus_MainCore 1.31.0 or later (localized module pages).

## [1.1.0] - 2026-11-14

### Added

- Admin: a tab bar at the top of every page of the module, with the same entries as its menu and in the same order (also on its Settings page in Stores > Configuration). The current page is marked, and an admin only sees the tabs of the pages their role may open.
- Requires SMCstylus_MainCore 1.30.5 or later (the tab bar, with the page buttons on the same row).

### Changed

- Admin menu: "Configuration" is now "Settings", like in the other SMCstylus modules.

## [1.0.1] - 2026-11-04

### Changed

- Customer photos: JPG and PNG only (WebP is no longer offered). An upload is checked like the other SMCstylus uploads: the file name extension, the first bytes of the file, its content type and the decoded image must all agree, so a file renamed to .jpg or a JPEG named .png is refused.

## [1.0.0] - 2026-11-04

First public release, under the MIT licence. Needs SMCstylus Main Core 1.14.0 or later.

### Added
- Product Reviews tab in 10 themes, one per store view (1 Summary + list, 2 Card with initial, 3 Two columns,
  4 Timeline, 5 Editorial, 6 Compact, 7 Mosaic, 8 Dark, 9 Conversation, 10 Filters), each with its summary, list
  and form; works with any storefront theme; the theme's own tab comes back when the module is off for a store view.
- List: sort (newest, most helpful, highest, lowest), 5–25 reviews per page, AJAX pages or "More reviews", star,
  verified and photo filters (theme 10), "Read more"; form above or below the list, collapsed until "Write a review".
- Shop reply written in Marketing > All Reviews, shown under the review, optional email to the author.
- "Verified buyer" badge from the author's orders in chosen statuses; `bin/magento smcstylus:reviews:verify`.
- "Was this helpful?" votes, one per visitor and review (hashed cookie id, no IP), loaded apart from the cached page.
- Customer photos: upload in every form, re-encoded with GD into new JPEGs (EXIF/GPS dropped, orientation applied,
  1600 px, 480 px thumbnails, random names), moderated with the review, photo viewer, admin delete, files removed
  with the review.
- Widget "SMCstylus Reviews" for CMS pages, blocks and layouts: one product, the latest of the store or chosen
  reviews; grid, carousel, home strip or sidebar list; "C · Quote" or theme styles.
- Rich results: AggregateRating and Review JSON-LD as the module's own script or handed to the theme's Product JSON-LD
  (block `smcstylus.reviews.jsonld.data`); no list microdata while it is on.
- Review request email after delivery: one per order, ever, a set number of days after the order reached the
  chosen statuses (status history, else last update), only orders placed from the Start Date on (empty = the day the
  email is first switched on), only products still on sale and, by default, not yet reviewed by the customer, at most
  6 per email; five star links open the review form with that many stars chosen (`?rating=N#review-form`, every
  theme); signed unsubscribe link with a confirmation page (address kept only as a hash, per store view); cron every
  day at 10:00 and `bin/magento smcstylus:reviews:requests [--dry-run] [--limit=N] [--store=code]`; admin page
  SMCstylus Tools > Reviews > Review Emails with the latest 200 handled orders. Table `smcstylus_review_optout`.
- `bin/magento smcstylus:reviews:photos-clean [--dry-run]`: deletes photo files left after their reviews were
  deleted with a product, and empty photo folders.
- Settings for every feature (Stores > Configuration > SMCstylus > Reviews), full Help and About pages, translations
  en/ro/fr/de/it, `Test/check-reviews.php` (193 checks) and `Test/check-i18n.php`.

