=== Khazaf Tools ===
Contributors: bysltanx
Tags: woocommerce, free shipping, whatsapp, dark mode, saudi riyal
Requires at least: 7.1
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Store blocks for WooCommerce that take every number from your store: free-shipping progress, delivery promise, WhatsApp, dark mode, riyal symbol.

== Description ==

Khazaf Tools adds a few small blocks that WooCommerce stores often ask for. Every number a shopper sees comes from your store: the free-shipping threshold from your shipping settings, prices from your products, and the rest from what you write in the blocks.

It is the companion plugin of the Khazaf Store theme. Built for block themes, and tested with Khazaf Store and Twenty Twenty-Five. Its blocks take their colors and sizes from the theme's own presets. Everything it adds is off, or absent, until you turn it on or insert it.

**Six blocks**

* **Free Shipping Progress.** Shows how much more the cart needs for free shipping. The amount comes from the “Free shipping” method of your WooCommerce shipping zones (the zone that matches the shopper's address), so it is never out of date. The bar updates when the cart changes, in the mini-cart, the cart and the checkout. What is left is rounded up to the smallest amount your store charges, never down.
* **Delivery Promise.** A line you write about delivery times or pickup, with an optional icon. It shows only what you type. On the page of a product that is out of stock or on backorder it stays hidden, because the time you wrote would not hold there; you can turn that off in the block.
* **WhatsApp Button.** A plain link to a chat with your number on wa.me, with an optional prefilled message of up to 500 characters. The number is read the way people type it: with Arabic or Persian digits, with spaces and dashes, in the local form, or with the zero left in after the country code. Nothing from WhatsApp loads on your site. If you make it open a new tab, shoppers are told.
* **Business Details.** Your commercial registration and VAT numbers, with an optional link to a public page where shoppers can check them. The block links nowhere until you type an address.
* **Sticky Add to Cart.** On phones, keeps the price and the Add to cart button at the bottom of the screen while the main button is out of view. It uses the page's own add-to-cart form, so quantities, options and notices work as usual, and it shows the price of the option the shopper selected. It does not appear for grouped or external products, nor for products that are out of stock.
* **Dark Mode Toggle.** Switches the site to the dark style variation of the active theme, and can follow the visitor's device setting until they choose.

Three patterns combine the blocks: “Shipping, delivery and help”, “Business details in the footer”, and “Business details and dark mode”.

**Three options**

Each is a checkbox that is off until you check it.

* **The new Saudi riyal symbol** (WooCommerce → Settings → General). Shows the new symbol instead of “ر.س” on the storefront. See the next section.
* **Arabic search** (WooCommerce → Settings → Products). A shopper who types «دلة» finds «دلّة». The storefront search ignores diacritics and the tatweel, and reads أ إ آ as ا, ى as ي, and ة as ه, in products, posts and pages. It covers the search form and the search results page; apps that search through the WooCommerce Store API get WooCommerce's own search. WordPress's own search still runs; this only adds matches, and lists items whose title matches first. It builds no index, so every search goes through every product, post and page: with a large catalog, try it on a copy of your store's data before turning it on.
* **Discounts on products with options** (WooCommerce → Settings → Products). WooCommerce shows a price range for a product with options, without the price before the discount. With this on, the product shows “From” and the price of its cheapest option, with that same option's regular price struck through. When the cheapest option is not the discounted one, the range stays.

**The new Saudi riyal symbol**

The plugin prints the symbol as the Unicode character U+20C1 (SAUDI RIYAL SIGN, added in Unicode 17.0) and bundles no image or font of it, so the visitor's own fonts draw it. Devices whose fonts do not include the character yet may show a box instead.

* **Position.** The symbol sits to the left of the number, with a space, in Arabic and in English, as the Saudi Central Bank's guideline asks, whatever your “Currency position” setting.
* **Where.** On the storefront and in the WooCommerce Store API, which the cart, checkout and mini-cart blocks read. The dashboard, the emails WooCommerce builds, the REST API (wc/v3), scheduled tasks and WP-CLI keep the WooCommerce symbol.
* **Screen readers.** On product cards and product pages the character is named “Riyal”, and in the text WooCommerce writes for screen readers beside a discounted price or a price range it becomes the word. In the cart, checkout and mini-cart, and in the fields of the price filter, WooCommerce builds the price in the browser from the bare character, which a screen reader names only if its speech data already knows it.

**Accessibility**

* Every control is a real button or link, reachable with the keyboard, with a visible focus outline from your theme.
* The free-shipping bar is a labelled progress bar with a text value, and changes are announced politely.
* While the sticky bar is showing, a field or link that takes focus is moved clear of it.
* Links that open a new tab say so to screen readers and show an icon.
* Animations respect the reduced-motion preference, and high-contrast modes keep the bar and the riyal symbol visible.

**Privacy**

Khazaf Tools does not track visitors, does not collect personal data and makes no requests to other sites.

* The free-shipping bar asks your own site (the `khazaf-tools/v1/free-shipping` REST route) for the visitor's cart progress after the cart changes. The answer is built from the visitor's own cart session.
* The dark mode choice is saved in the visitor's browser (localStorage, key `khazaf-tools-color-scheme`) and never leaves it. The plugin sets no cookie.
* The WhatsApp button is a link. WhatsApp receives nothing unless the shopper follows it.
* WooCommerce itself sets cookies for the cart and the session, and, from the first visit, cookies named sbjs_* for its Order Attribution feature. You can turn that feature off in WooCommerce → Settings → Advanced → Features.

**External services**

The plugin itself connects to no external service. Two blocks print links to other sites, which the visitor's browser opens only when the visitor follows them:

* WhatsApp Button links to wa.me, a service of WhatsApp LLC, with the store's number and the optional prefilled message the store owner wrote. Nothing is sent before the visitor clicks. WhatsApp terms: https://www.whatsapp.com/legal/terms-of-service, privacy policy: https://www.whatsapp.com/legal/privacy-policy
* Business Details links to the verification page address the store owner enters, if any. In the editor, the block mentions the address of the Saudi Ministry of Commerce's inquiry page as a hint; the plugin never opens it.

Designed and developed by Sultan (https://bysltan.com/themes).

== Installation ==

1. Install and activate WooCommerce.
2. Upload the `khazaf-tools` folder to `/wp-content/plugins/`, or install the plugin from Plugins → Add Plugin.
3. Activate Khazaf Tools.
4. In the Site Editor, add the blocks where you want them. Places that work well:
   * Free Shipping Progress: at the top of the Mini-Cart footer (in the Mini-Cart template part), under the Add to cart button in the single product template, or below the cart.
   * Sticky Add to Cart: once, anywhere in the single product template.
   * Dark Mode Toggle: in the header or footer template part, so it is on every page.
   * Business Details: at the bottom of the footer and of the checkout footer.
5. To use the new riyal symbol, go to WooCommerce → Settings → General and check “Saudi riyal symbol”. The two product options are at the end of WooCommerce → Settings → Products.

== Frequently Asked Questions ==

= The free-shipping bar does not show. Why? =

It needs a “Free shipping” method that is enabled and requires a minimum order amount (“A minimum order amount” or “A minimum order amount OR a coupon”), in the shipping zone that matches the shopper's address, or your store address before the shopper gives one. Methods that require a coupon together with a minimum amount are skipped, because the bar could not tell the truth about them. If the zone also has free shipping without any condition, every order already ships free, so the bar stays hidden. The bar also hides for carts that need no shipping.

= Does the free-shipping bar count discounts and tax? =

It counts the cart the same way WooCommerce does when it decides whether free shipping is available, including the method's “Apply minimum order rule before coupon discount” setting.

= Does the free-shipping bar work behind a page cache? =

Yes. A page that shows a cart's amounts tells caches not to store it, as WooCommerce does for its cart pages. When a visitor still gets a page that was built for another cart, or for an empty one, the bar notices and asks your site for that visitor's own progress. Only a visitor without JavaScript, behind a cache that stores such pages anyway, would see what the stored page had.

= The dark mode toggle does not show. Why? =

The toggle switches to a style variation of your theme with a dark background. It shows nothing when the theme has none, or when the site already uses a dark style. You can pick the variation in the block settings.

The dark scheme applies on pages that show the toggle, so place it in the header or footer to keep the visitor's choice on every page.

= Why doesn't the riyal symbol show on some devices? =

The Saudi riyal sign is a new Unicode character, U+20C1, added in Unicode 17.0 (September 2025). The plugin bundles no image or font of the symbol, so it shows only where the visitor's own fonts include it. Older phones, computers and fonts may show an empty box or a blank space instead, until their system updates add the character. If many of your shoppers see a box, turn the option off to go back to WooCommerce's symbol.

= Can I keep the old symbol in PDF invoices, exports or my own emails? =

The dashboard, WooCommerce's emails and the REST API (wc/v3) keep it already. For anything else that builds prices during a storefront request, such as an email that is not built on WooCommerce's email class, return false from the `khazaf_tools_replace_riyal_symbol` filter in the code that builds it, and WooCommerce's symbol and currency position are used there. Some invoice plugins replace the symbol themselves: PDF Invoices & Packing Slips for WooCommerce, for example, prints the currency code (SAR) by default, and its `wpo_wcpdf_pdf_filters` hook is the place to add the filter.

= My theme has its own bar at the bottom of phone screens. Will the sticky bar cover it? =

Not if the theme says how tall its bar is. The sticky bar sits above the height given in the CSS custom property `--site-bottom-bar-height`, which Khazaf Store sets for its mobile tab bar and any theme can set, or in the block's own `--khazaf-tools-sticky-offset`, which wins when both are set.

= Will my site break if I deactivate the plugin? =

No. Its blocks are rendered on the server, so without the plugin they disappear from the storefront. The editor offers to remove them. The riyal symbol, the search and the price of products with options return to WooCommerce's defaults.

= Does the plugin add a settings page or notices? =

No. Its settings are three checkboxes inside WooCommerce's own settings: the riyal symbol under General, and Arabic search and discounts on products with options under Products. They are stored in one option, `khazaf_tools_settings`, which is removed when you delete the plugin (from every site, on a multisite network).

== External services ==

The plugin makes no requests of its own: no page loads anything from another site because of it, and it sends no data anywhere. Two blocks can show links to outside services, and a link is followed only when someone clicks it.

**WhatsApp (wa.me)**

The WhatsApp Button links to wa.me, the click-to-chat service of WhatsApp LLC, so shoppers can message the store. When a shopper clicks the button, their browser opens wa.me with the store's phone number and, if the store owner wrote one, a prefilled message. Nothing reaches WhatsApp before that click.

* Terms of service: https://www.whatsapp.com/legal/terms-of-service
* Privacy policy: https://www.whatsapp.com/legal/privacy-policy

**Saudi Ministry of Commerce (mc.gov.sa)**

In the editor, the Business Details block shows the address of the Ministry of Commerce's public commercial registration inquiry (https://mc.gov.sa/ar/eservices/Pages/Commercial-data.aspx) as a hint, for store owners who want to add a verification link. The editor only displays the address: nothing is sent to the Ministry. If the store owner adds a verification link, the storefront shows it as a plain link, followed only when a visitor clicks it.

* Terms and conditions: https://mc.gov.sa/en/About/Pages/Terms-Conditions.aspx
* Privacy and personal data protection: https://mc.gov.sa/en/About/Pages/Privacyandconfidentialityof-theinformation.aspx

== Screenshots ==

1. Free Shipping Progress: how much more the cart needs for free shipping, from your shipping settings.
2. Delivery Promise: your own line about delivery times or pickup, with an optional icon.
3. WhatsApp Button: a plain link to a chat with your store on wa.me.
4. Business Details: your commercial registration and VAT numbers, with an optional verification link.
5. Sticky Add to Cart: the price and the Add to cart button kept at the bottom of the screen on phones.
6. Dark Mode Toggle: switches the site to the dark style variation of your theme.

== Changelog ==

= 1.0.0 =
First release.

* Six blocks: Free Shipping Progress, Delivery Promise, WhatsApp Button, Business Trust Line, Sticky Add to Cart and Dark Mode Toggle.
* Three patterns: “Shipping, delivery and help”, “Business details”, and “Business details and dark mode”.
* An option that shows the new Saudi riyal symbol as the Unicode character U+20C1, to the left of the number, on the storefront only.
* An option for Arabic search that ignores diacritics and letter forms.
* An option that shows a product with options at its cheapest option's price, beside that option's price before the discount.
* A complete Arabic translation.

== Copyright ==

Khazaf Tools WordPress Plugin, Copyright 2026 Sultan (https://bysltan.com/themes)
Khazaf Tools is distributed under the terms of the GNU GPL v2 or later.

This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.

== Resources ==

Block icons
Copyright 2026 Sultan
License: GPLv2 or later, https://www.gnu.org/licenses/gpl-2.0.html
Drawn for this plugin.

Saudi riyal symbol: designed by the Saudi Central Bank (SAMA). The plugin bundles none of its files; it prints the Unicode character U+20C1 (Unicode 17.0) in the visitor's own font.
