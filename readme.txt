=== Restock Alert for WooCommerce ===
Contributors: coderimran
Tags: woocommerce, back in stock, restock, stock alert, email notification
Requires at least: 6.2
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let customers sign up to be notified by email when an out-of-stock product is back in stock.

== Description ==

Restock Alert for WooCommerce captures demand that would otherwise be lost. When a product goes out of stock, a "Notify Me" form appears on the product page. Customers enter their email, and as soon as the product is restocked, they receive an automatic notification.

**Features:**

* **Notify Me form** — appears automatically on out-of-stock product pages, no theme editing required.
* **Instant restock email** — fires automatically when a product's stock status changes to "in stock".
* **Duplicate prevention** — the same email cannot subscribe to the same product twice while a pending alert exists.
* **Admin dashboard** — view pending and notified subscriber counts, browse the full subscriber list, and export to CSV.
* **Customizable email** — edit the subject line and body from the Settings tab using `{product}`, `{url}`, and `{site}` template tags.
* **Clean uninstall** — subscriber data is removed only when the plugin is fully deleted, never on deactivation.

= Why this plugin =

Most back-in-stock plugins are either part of a heavy marketing suite or require a paid plan for basic functionality. This plugin does one thing well: it captures restock demand and emails customers automatically, with no bloat and no recurring fees.

= Email template tags =

Use these in your custom email subject or body:

* `{product}` — replaced with the product name
* `{url}` — replaced with the product page URL
* `{site}` — replaced with your site name

== Installation ==

1. Upload the `restock-alert-for-woocommerce` folder to `/wp-content/plugins/`, or install directly through the WordPress Plugins screen.
2. Activate the plugin. WooCommerce must be installed and active.
3. The subscribers table is created automatically on activation.
4. Go to **WooCommerce → Restock Alerts** to view subscribers and configure email settings.

== Frequently Asked Questions ==

= Does this work with variable products? =

The form appears on simple and variable products that are out of stock and have stock management enabled.

= Will customers receive duplicate emails if a product goes in and out of stock multiple times? =

No. Once a subscriber is notified, their row is marked with a `notified_at` timestamp. They will need to sign up again if the product goes out of stock a second time.

= Where is subscriber data stored? =

In a dedicated `wp_rafw_subscribers` database table, created on plugin activation and removed on full plugin deletion.

= Does this send emails through my existing email setup? =

Yes. It uses WordPress's built-in `wp_mail()` function, so it works with whatever email configuration or SMTP plugin you already have in place.

= Can I export subscriber data? =

Yes. Go to **WooCommerce → Restock Alerts → Alerts tab** and click "Export CSV".

== Screenshots ==

1. The "Notify Me" form on an out-of-stock product page.
2. Admin dashboard — Alerts tab showing subscriber list with status badges.
3. Admin dashboard — Settings tab for customizing button text and email content.

== Changelog ==

= 1.0.0 =
* Initial release.
* Notify Me form on out-of-stock product pages.
* Automatic restock email to pending subscribers.
* Admin subscriber list with pending/notified status and CSV export.
* Customizable email subject and body with template tags.

== Upgrade Notice ==

= 1.0.0 =
Initial release.