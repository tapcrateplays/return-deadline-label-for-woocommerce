=== Return Deadline Label for WooCommerce ===
Contributors: tapcrateplays
Tags: woocommerce, returns, return policy, product label, deadline
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show a clear "return by" deadline on every WooCommerce product. Set your return window once — the deadline date updates automatically every day.

== Description ==

Shoppers hesitate when the return policy is buried in a footer link. Return Deadline Label puts the answer where the buying decision happens: right on the product page, with a concrete date.

Set your return window (for example 30 days) once in WooCommerce → Return Deadline Label. The plugin calculates "today + your window" and shows a label such as:

> Free returns within 30 days — return by January 25, 2027

Because the date is calculated on every page load, it never goes stale and you never have to edit product descriptions when the calendar moves.

**Features**

* One store-wide return window, applied to every product automatically.
* Concrete deadline date, formatted with your site date format and timezone.
* Custom label text with `{days}` and `{date}` placeholders.
* Three automatic positions on the product page: after price, before the add-to-cart button, or after the add-to-cart button.
* Optional compact label under each product title on shop and category pages.
* Per-product override: give a product a different window, or enter 0 to hide the label for that product only.
* Option to hide the label on downloadable products.
* Background, text, and border colors to match your theme.
* Shortcodes for manual placement: `[return_deadline_label]` (full styled label) and `[return_deadline_date]` (plain date text).
* Developer filter `rdlfw_label_text` to adjust the final text in code.
* Lightweight: one small CSS file, no JavaScript, no external requests, no tracking.
* Translation-ready (text domain `return-deadline-label-for-woocommerce`).
* Declares compatibility with WooCommerce High-Performance Order Storage (HPOS). The plugin stores no order data.

**Important:** this label is informational only. It does not create, change, or enforce your store return policy. Enter the same number of days as your published policy and make sure your policy complies with local consumer law.

== Installation ==

1. In your WordPress dashboard, go to Plugins → Add New, search for "Return Deadline Label for WooCommerce", then click Install Now and Activate. (Or upload the plugin zip via Plugins → Add New → Upload Plugin.)
2. Make sure WooCommerce is installed and active.
3. Go to WooCommerce → Return Deadline Label.
4. Enter your return window in days, adjust the label text and position, and save.
5. Visit any product page to see the label. To place it manually instead, choose "Shortcode only" and add `[return_deadline_label]` where you want it.

== Frequently Asked Questions ==

= Does the deadline date update by itself? =
Yes. It is calculated from the current date in your site timezone plus your return window, on every page load. There is nothing to update manually.

= Can different products have different return windows? =
Yes. Edit a product, open Product data → General, and set "Return window override (days)". Leave it empty to use the store-wide value, or enter 0 to hide the label for that product.

= How do I hide the label on downloadable products? =
Tick "Hide the label on downloadable products" in WooCommerce → Return Deadline Label. It is on by default.

= Can I put the label somewhere else, like a tab or a banner? =
Yes. Choose "Shortcode only" as the position, then place `[return_deadline_label]` anywhere shortcodes run. Use `[return_deadline_date]` if you only need the date inside your own sentence.

= Does this plugin handle actual returns or refunds? =
No. It only displays your return deadline. Returns, refunds, and exchanges still work the way they do in your store today.

= Does it work with HPOS (High-Performance Order Storage)? =
Yes. Compatibility is declared, and the plugin stores no order data.

= What happens when I delete the plugin? =
Its settings and per-product overrides are removed from your database.

== Screenshots ==

1. Product page with the return deadline label under the price.
2. Settings page: return window, label text, position, and colors, with a live preview.
3. Shop page with the compact label under each product title.
4. Per-product override field in Product data → General.

== Changelog ==

= 1.0.0 =
* Initial release: store-wide return window with automatic deadline date, three product-page positions, compact shop label, per-product override, downloadable-product hiding, color options, and two shortcodes.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
