# Changelog

All notable changes to the MandrakeCRM WooCommerce plugin. This file is generated from the
`== Changelog ==` section of `readme.txt`, the one published on WordPress.org.

## 3.37
* The "MandrakeCRM API Connection Issue" notice no longer shows when the API works: an
  email to an address that bounced before, or an order with no email, no longer counts as a
  failure, and a successful send clears the notice. It now means 5 failures in a row.
* "Lost your password" in My Account: when MandrakeCRM does not send the reset email, the
  WooCommerce reset email goes out instead (before, the customer got no email).

## 3.36
* PHP 8.6: the classic checkout refresh no longer stops with an error when it receives a
  malformed form, in the checkout checkboxes too (tested on PHP 8.6).

## 3.35
* Tested with WordPress 7.2 and WooCommerce 11.3.
* PHP 8.6: the classic checkout refresh no longer stops with an error when it receives a
  malformed form while a coupon from a link is waiting.

## 3.34
* MandrakeCRM coupon links now apply the coupon by themselves: the link of the "coupon
  activated" email and of the customer portal (?mandrake_coupon=) adds the coupon to the cart
  and opens the same page without the parameter. WooCommerce still decides whether the coupon
  is valid and shows its own message; only MandrakeCRM coupon formats are accepted.
* A coupon that cannot be applied yet waits in the customer's session (up to 7 days, while the
  session lasts): with an empty cart, it is applied with the first product; for a guest and a
  coupon tied to an email, as soon as the email is entered at checkout (classic and block
  checkout). If WooCommerce rejects it (another email, minimum spend), its message shows and
  the coupon keeps waiting until the email or the cart's products change (not for a new
  address, shipping or payment method). While it waits, it never replaces a coupon the
  customer applied, and its messages never stop the checkout.
* Classic checkout: when the coupon is applied or rejected while the customer fills in the
  checkout, the message shows in a line of its own below the email field (read out by screen
  readers) and the discount in the order review. The page does not move and no field is
  marked as missing.
* Link previews and crawlers change nothing, pages served by a cache apply the coupon through
  the Store API, and a page that shows the coupon's message is never stored by a page cache.
  Filter `mandrakecrm_apply_coupon_from_link` to turn it off.
* `apply_coupon`, `coupon_code` and `cb_coupon` are no longer read from the address: the coupon
  of a MandrakeCRM link is `mandrake_coupon`, cashback coupons included.
* Cashback balance: a new route signs, on the store's server, who the logged-in customer is
  (`GET mandrakecrm/v1/cashback/identity`, the account's email, valid for 5 minutes), so the
  balance no longer needs any secret in the site's pages. Its answers, like those of the
  assistant's identity route, also tell page caches not to store them.
* Privacy: the suggested text now names the other providers the widget loads code from
  (Cloudflare Turnstile in the chat, jsDelivr in the previous WhatsApp button), says what the
  chat, the product offer at checkout and the cashback balance also send, does not call the
  chat window's storage first-party, and gives the closing cookie of the previous sign-up
  window its real duration (3,600 days).

## 3.33
* Both checkout checkboxes now read the same way: "I want to receive promotions, news and
  exclusive offers from {your store} by email." and "... on WhatsApp." They still start
  ticked, and the translation travels with the plugin until the language pack has it.
* Privacy: the suggested text in Settings > Privacy > Policy Guide now lists every cookie and
  browser storage item of the plugin and of the MandrakeCRM widget (sign-up window, WhatsApp
  button and chat), says the widget is loaded from MandrakeCRM and sends it what visitors
  enter, and shows in your store's language.
* Fix: when a customer retries a declined payment and a checkbox had no answer in that order
  (for example, you turned the WhatsApp checkbox on in between), its answer is now saved with
  its proof, without changing the other one.
* The checkout script no longer keeps checking for jQuery every second after the first minute.

## 3.32
* The email checkbox at checkout now names your store, like the WhatsApp one: "I would like
  to receive marketing emails from {your store} about promotions, new products, and exclusive
  offers." Both checkboxes still start ticked. The translation travels with the plugin, so
  the text shows in your store's language even before the language pack is updated.
* Proof of every answer: each order keeps the exact text of each checkbox, the language, the
  store name, whether the WhatsApp box started ticked, the plugin version and the checkout
  type (classic or blocks), so MandrakeCRM can show what each customer accepted or declined.
* When you rename your store in MandrakeCRM, the checkout shows the new name within minutes:
  MandrakeCRM sends a signed notice to a new REST route (POST
  /wp-json/mandrakecrm/v1/settings), accepted only with your store token's signature. If
  that notice cannot reach your site, the plugin asks MandrakeCRM in the background at most
  once an hour, when a checkout page loads; it never calls MandrakeCRM while a visitor waits.
* Fix: in the classic checkout, a checkbox the customer unticked no longer comes back ticked
  when the checkout refreshes (a new postcode or address, another shipping method, a coupon
  or a declined payment). Only the first time does a box start as your store set it.
* Fix: the classic checkout also keeps the customer's choice when the whole page loads again
  (refresh, back from the cart, a payment gateway that reloads the checkout), and it works
  with optimizers that delay scripts (WP Rocket, LiteSpeed Cache, Autoptimize).
* When a customer retries a declined payment and changes a checkbox, the order keeps the new
  answer as the customer's own; the proof of the first answer stays.
* The new account email no longer delays "Place order": it goes out in the background
  through Action Scheduler (the WooCommerce queue), also on sites without WP-Cron.
* Privacy: Settings > Privacy > Policy Guide now has a suggested text with the plugin's
  cookies, what each one is for and how long it lasts.

## 3.31
* After an update, the plugin tells MandrakeCRM its new version once, in the background, so
  your MandrakeCRM panel shows it at once (before, it waited for the daily sync or for you to
  save the settings). It never slows down the update or your pages, and it retries an hour
  later if MandrakeCRM does not answer.
* Faster transactional emails for stores whose server is far from Brazil: every call to
  MandrakeCRM now goes to the region where its data lives (São Paulo). Advanced: the
  MANDRAKECRM_API_REGION constant in wp-config.php changes it.
* If MandrakeCRM does not answer an order email in time, the plugin tries once more a minute
  later before sending WooCommerce's email. Your customer no longer gets the same email twice
  when the first one did go out.

## 3.30
* MandrakeCRM's sales assistant can chat with your visitors on your site. When a customer
  is logged in, the assistant can recognize them through a new REST route
  (GET /wp-json/mandrakecrm/v1/agent/identity): it answers only to your own pages, never
  to other sites, with the customer's id and e-mail signed with your store token and valid
  for 15 minutes. Nothing is printed in your pages, so cached pages never carry it.
* Signed cart links can now add the agreed products to the customer's current cart instead
  of replacing it, and open the cart page.
* An order placed after a chat with the assistant on your site records that conversation
  (hidden order field). A signed cart link still takes precedence.
* The MandrakeCRM widget script is now cached by the browser per plugin version instead of
  being downloaded again on every page view.
* No new settings or remote calls.

## 3.29
* MandrakeCRM's sales assistant can quote shipping for a postcode with the same zones,
  shipping classes and shipping methods as your checkout, through a new REST route
  (POST /wp-json/mandrakecrm/v1/agent/shipping-quote). WooCommerce calculates the rates for
  the products and the destination without creating a cart, a session or a customer, so no
  abandoned cart is recorded. The route only answers requests signed with your store token.
* When that route is not reachable, the assistant quotes through the WooCommerce Store API:
  those quote carts are no longer recorded as abandoned carts, and their session lasts one
  hour instead of 48. They are recognized by a header signed with your store token, which a
  visitor's browser cannot create, so a real customer's cart is always tracked as before.
* No new settings or remote calls.

## 3.28
* New: signed cart links. MandrakeCRM's sales assistant can send a customer a link that
  fills the cart with the products you agreed on and opens the checkout. Prices, stock and
  coupons always come from WooCommerce, never from the link; a product that cannot be
  bought is skipped with a notice. Links are signed with your store token and expire in
  72 hours or less; a link without a valid signature changes nothing.
* The order records which conversation it came from (hidden order field), in the classic
  and the block checkout.
* No new settings or remote calls.

## 3.27
* New: "Order details" (the customer invoice you send from the order screen with "Send
  order details to customer", also for orders pending payment) now goes out with your
  MandrakeCRM template when "Transactional Emails" is on.
* Fix: an order email turned off in MandrakeCRM (processing, on hold, completed, cancelled,
  failed, customer note or order details) left the customer without any email, because
  WooCommerce's copy was off too. Now WooCommerce sends its own email instead, exactly
  when WooCommerce would have sent it. The same happens if MandrakeCRM cannot be reached.
* Failed sends are now written to WooCommerce > Status > Logs (source "mandrakecrm") and
  count for the "MandrakeCRM API Connection Issue" notice. An email you turned off in
  MandrakeCRM does not count as a failure.
* The refund email works as before: WooCommerce keeps sending its own.

## 3.26
* Abandoned carts: the order now records which cart it came from, so MandrakeCRM can
  link the purchase to that exact cart instead of guessing by email and date.
* Fix: a purchase now also closes the customer's other open carts (another browser or
  device, same email or account), so nobody gets "complete your purchase" messages
  after buying.
* Fix: a cart that stays full after a paid purchase (some redirect payment methods) is
  no longer tracked again as a new abandoned cart. An unpaid order (for example a
  pending Pix or boleto) keeps the cart in the recovery flow until it is paid.
* Fix: the block checkout now closes the cart when the order is placed and keeps the
  recovery link on the order, like the classic checkout.
* Logged-in customers get a new cart for each shopping session, so carts from different
  months are no longer merged into one.
* No new settings, texts or remote calls. Deleting the plugin also removes the cart
  counter it keeps on each user.

## 3.25
* New: WhatsApp consent at checkout. A separate checkbox, "I agree to receive offers
  from <your store> on WhatsApp", sits next to the email one, in the classic and the
  block checkout. MandrakeCRM records the customer's choice with the order date.
* The checkbox is shown on every MandrakeCRM plan, so the consents are ready when you
  send WhatsApp campaigns (Scale plan). It shows your store name in MandrakeCRM. You can
  turn it off in WooCommerce > MandrakeCRM > "WhatsApp Checkbox at Checkout" (on by default).
* Fix: the email checkbox now reaches MandrakeCRM, in the classic and the block checkout.
  It only counts when the order is placed: a new customer who leaves it ticked stays
  subscribed and one who unticks it gets no campaigns (order emails still arrive); it never
  changes an existing subscriber or someone who unsubscribed.
* Fix: with "Transactional Emails" on, WooCommerce 11 also sent its own new
  account email (and, in some steps, its processing and failed order emails), so the
  customer got two. Now only MandrakeCRM's arrives.
* The order page in the admin shows the customer's WhatsApp choice.
* No remote calls were added to the checkout.
* Compatibility: the recovery token of abandoned carts and the Brazilian Market fields of
  the order emails are now read and saved through the order object, so they also work
  with High-Performance Order Storage (HPOS).
* Fix: malformed coupon or checkout-field requests no longer cause a server error.
* Abandoned carts waiting to be processed are now handled oldest first.
* Fix: a new visit that arrives with UTM parameters now replaces the campaign data of the
  previous visit instead of mixing both, so each order keeps where it really came from.

## 3.24
* Performance: order emails (processing, on hold, completed, refunded, cancelled,
  failed) are now sent in the background with Action Scheduler, the WooCommerce job
  queue. Checkout no longer waits for the MandrakeCRM API: with card payments that
  move the order to on hold and then processing, the customer saved up to ~15
  seconds on the "Place order" button. Changing order statuses in bulk from the admin
  is fast again for the same reason.
* Fix: the same order email was requested twice when an order changed status (once
  per WooCommerce notification and once per status change). It is now queued once.
* The email content is unchanged and still describes the status that triggered it,
  even if the order has moved on when it is sent. Emails go out within about a
  minute (as soon as WP-Cron or a server cron runs the queue). To send them during
  the request as before, use the `mandrakecrm_async_order_emails` filter.

## 3.23
* Tested up to WooCommerce 11.1.
* Translations updated: the bundled .pot now matches every string in the plugin,
  and the English (UK), Spanish and Portuguese (Brazil and Portugal) translations
  include the current plugin name.

## 3.22
* Fix: changing a cart quantity could fail with a fatal error when the theme sent
  the key of an item that was no longer in the cart (e.g. WoodMart's mini-cart from
  a stale tab). `WC_Cart::set_quantity()` does not validate the key and adds an
  entry without a product; that entry is now dropped before totals are calculated,
  and abandoned-cart tracking skips any cart item without a valid product.
* Tested up to WordPress 7.1.

## 3.21
* Fix: orders placed through the block checkout recorded no campaign attribution
  at all. `woocommerce_checkout_create_order` only exists in the classic checkout;
  the Store API builds the order separately and never fires it, so every block
  checkout store was losing 100% of its UTM data — with or without a page cache.
  Attribution is now also saved from
  `woocommerce_store_api_checkout_update_order_meta`.
* Attribution is written once per order: if an order already carries UTM data it
  is left untouched, so the classic and block entry points cannot stamp it twice.

## 3.20
* Fix: campaign attribution was lost on stores with a full-page cache. UTM
  parameters were only read on the server, and a page cache serves a stored
  copy without ever starting PHP, so a visitor landing on a cached page with
  `?utm_source=...` produced no tracking cookie and their order had no
  attribution. Measured on a production store: only 70% of campaign orders
  were attributed.
* UTM parameters are now also captured in the browser, which runs on every page
  view regardless of the cache. Same cookie, same 30-day window, same order
  meta — no change to stored data or to existing reports.
* Server-side capture is kept as well, so visitors with JavaScript disabled are
  still tracked and page-cache behavior stays exactly as before.
* Hardening: values read back from the tracking cookie are now restricted to
  known UTM keys and capped in length.

## 3.19
* Removed debug logging that was triggering on every request and saturating
  server logs on customer sites. Improves performance and reduces disk I/O.
* Security: removed debug entries that were writing customer emails and
  password-reset URLs to PHP error logs.

## 3.18
* Marketing opt-in checkbox now inherits the store's primary brand color
  (resolved from common theme CSS variables: Woodmart, Astra, generic
  `--primary-color`, `--brand-color`, `--wp--preset--color--primary`, and
  WooCommerce default). Border-left accent of the box also matches.
* Fix: duplicate checkmark overlay in themes that decorate native checkboxes
  with their own `::before/::after` SVG. The checkbox is now fully custom-
  rendered with `appearance:none` plus an inline SVG checkmark, so only one
  check is shown regardless of the theme.

## 3.17
* New: Cashback redemption coupons are auto-applied to the cart from a deep-link.
* When the customer clicks "Aplicar agora" on the redemption widget, the URL
  carries `?apply_coupon=CB-XXXXXXXX`. The plugin detects it, calls
  `WC()->cart->apply_coupon()` and redirects to the cart page so the discount
  shows up immediately — no manual paste needed.
* Strict whitelist: only codes matching `^CB-[A-Z0-9]{8}$` are applied; any
  other coupon code in the URL is ignored. Idempotent: re-loading the URL
  does not duplicate the coupon.
* WC native security still enforced (email_restrictions, usage_limit,
  expiration, etc.). The plugin only triggers the apply — WC validates.

## 3.16
* Widget script now loads on checkout and cart pages to support Order Bump and other checkout widgets
* No behavior change for product/home/shop pages — existing widgets continue working as before
* Each widget in the bundle internally detects its applicable context

## 3.15
* Internal release — version bump for plugin maintenance

## 3.14
* Internal release — version bump for plugin maintenance

## 3.13
* Renaming popup → widget across the entire plugin interface
* Stability and performance improvements

## 3.12
* Added Privacy Policy and Terms of Service pages
* Improved compliance with WordPress.org plugin guidelines
* Fixed activation check when WooCommerce is not installed

## 3.11
* Improved admin interface and user-facing text
* Complete internationalization (English, Portuguese, Spanish)
* Documentation updates

## 2.0.0
* New plugin architecture with HPOS and Block Checkout compatibility
* Modern admin UI and improved security
* Enhanced marketing attribution tracking

## 1.0.0
* Initial release

