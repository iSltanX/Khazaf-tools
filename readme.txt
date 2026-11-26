=== Mizan Tools ===
Contributors: bysultan
Tags: woocommerce, free shipping, whatsapp, dark mode, saudi riyal
Requires at least: 7.1
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Honest store blocks for WooCommerce: free-shipping progress, delivery promise, WhatsApp, trust line, sticky add to cart, dark mode, riyal symbol.

== Description ==

Mizan Tools adds a few small blocks that WooCommerce stores often ask for, built to tell shoppers the truth: no fake countdowns, no invented stock levels, no numbers typed twice.

It is the companion plugin of the Mizan Store theme, and works with any block theme. Its blocks take their colors and sizes from the theme's own presets.

**Blocks**

* **Free Shipping Progress.** Shows how much more the cart needs for free shipping. The amount comes from the “Free shipping” method of your WooCommerce shipping zones (the zone that matches the shopper's address), so it is never out of date. The bar updates when the cart changes, in the mini-cart, the cart and the checkout.
* **Delivery Promise.** A line you write about delivery times or pickup, with an optional icon. It shows only what you type.
* **WhatsApp Button.** A plain link to a chat with your number on wa.me, with an optional prefilled message. Nothing from WhatsApp loads on your site. If you make it open a new tab, shoppers are told.
* **Business Trust Line.** Your commercial registration and VAT numbers, with an optional link to a public page where shoppers can check them.
* **Sticky Add to Cart.** On phones, keeps the price and the Add to cart button at the bottom of the screen while the main button is out of view. It uses the page's own add-to-cart form, so quantities, options and notices work as usual.
* **Dark Mode Toggle.** Switches the site to the dark style variation of the active theme, and can follow the visitor's device setting until they choose.

Two patterns combine the blocks: “Shipping, delivery and help” and “Business details and dark mode”.

**The new Saudi riyal symbol**

Under WooCommerce → Settings → General you can show the new Saudi riyal symbol instead of “ر.س”. The plugin prints it as the Unicode character U+20C1 (SAUDI RIYAL SIGN, added in Unicode 17.0) and bundles no image or font of it, so the visitor's own fonts draw it. Devices whose fonts do not include the character yet may show a box instead.

In prices, screen readers announce the character as “Riyal”. Where WooCommerce passes the symbol as plain text (the block cart, checkout and mini-cart), the character stands alone, and screen readers name it only if their speech data already knows it. Emails and the dashboard keep the WooCommerce symbol.

**Accessibility**

* Every control is a real button or link, reachable with the keyboard, with a visible focus outline from your theme.
* The free-shipping bar is a labelled progress bar with a text value, and changes are announced politely.
* Links that open a new tab say so to screen readers and show an icon.
* Animations respect the reduced-motion preference, and high-contrast modes keep the bar and the riyal symbol visible.

**Privacy**

Mizan Tools does not track visitors, does not collect personal data and makes no requests to other sites.

* The free-shipping bar asks your own site (the `mizan-tools/v1/free-shipping` REST route) for the visitor's cart progress after the cart changes. The answer is built from the visitor's own cart session.
* The dark mode choice is saved in the visitor's browser (localStorage, key `mizan-tools-color-scheme`) and never leaves it.
* The WhatsApp button is a link. WhatsApp receives nothing unless the shopper follows it.

**External services**

The plugin itself connects to no external service. Two blocks print links to other sites, which the visitor's browser opens only when the visitor follows them:

* WhatsApp Button links to wa.me, a service of WhatsApp LLC, with the store's number and the optional prefilled message the store owner wrote. Nothing is sent before the visitor clicks. WhatsApp terms: https://www.whatsapp.com/legal/terms-of-service, privacy policy: https://www.whatsapp.com/legal/privacy-policy
* Business Trust Line links to the verification page address the store owner enters, if any.

Designed and developed by Sultan (https://bysltan.com/themes).

== Installation ==

1. Install and activate WooCommerce.
2. Upload the `mizan-tools` folder to `/wp-content/plugins/`, or install the plugin from Plugins → Add New.
3. Activate Mizan Tools.
4. In the Site Editor, add the blocks where you want them. Places that work well:
   * Free Shipping Progress: at the top of the Mini-Cart footer (in the Mini-Cart template part), under the Add to cart button in the single product template, or below the cart.
   * Sticky Add to Cart: once, anywhere in the single product template.
   * Dark Mode Toggle: in the header or footer template part, so it is on every page.
5. To use the new riyal symbol, go to WooCommerce → Settings → General and check “Saudi riyal symbol”.

== Frequently Asked Questions ==

= The free-shipping bar does not show. Why? =

It needs a “Free shipping” method that is enabled and requires a minimum order amount (“A minimum order amount” or “A minimum order amount OR a coupon”), in the shipping zone that matches the shopper's address, or your store address before the shopper gives one. Methods that require a coupon together with a minimum amount are skipped, because the bar could not tell the truth about them. If the zone also has free shipping without any condition, every order already ships free, so the bar stays hidden. The bar also hides for carts that need no shipping.

= Does the free-shipping bar count discounts and tax? =

It counts the cart the same way WooCommerce does when it decides whether free shipping is available, including the method's “Apply minimum order rule before coupon discount” setting.

= The dark mode toggle does not show. Why? =

The toggle switches to a style variation of your theme with a dark background. It shows nothing when the theme has none, or when the site already uses a dark style. You can pick the variation in the block settings.

The dark scheme applies on pages that show the toggle, so place it in the header or footer to keep the visitor's choice on every page.

= Why doesn't the riyal symbol show on some devices? =

The Saudi riyal sign is a new Unicode character, U+20C1, added in Unicode 17.0 (September 2025). The plugin bundles no image or font of the symbol, so it shows only where the visitor's own fonts include it. Older phones, computers and fonts may show an empty box or a blank space instead, until their system updates add the character. Screen readers still announce “Riyal” in product prices. If many of your shoppers see a box, turn the option off to go back to WooCommerce's symbol.

= Can I keep the old symbol in PDF invoices or exports? =

Yes. Return false from the `mizan_tools_replace_riyal_symbol` filter in the code that builds them, and WooCommerce's symbol is used there. Some invoice plugins replace the symbol themselves: PDF Invoices & Packing Slips for WooCommerce, for example, prints the currency code (SAR) by default, and its `wpo_wcpdf_pdf_filters` hook is the place to add the filter.

= Will my site break if I deactivate the plugin? =

No. Its blocks are rendered on the server, so without the plugin they disappear from the storefront. The editor offers to remove them. The riyal symbol returns to WooCommerce's default.

= Does the plugin add a settings page or notices? =

No. Its only setting is the riyal symbol checkbox in WooCommerce → Settings → General, stored in one option, `mizan_tools_settings`, which is removed when you delete the plugin (from every site, on a multisite network).

== Screenshots ==

1. Free Shipping Progress: how much more the cart needs for free shipping, from your shipping settings.
2. Delivery Promise: your own line about delivery times or pickup, with an optional icon.
3. WhatsApp Button: a plain link to a chat with your store on wa.me.
4. Business Trust Line: your commercial registration and VAT numbers, with an optional verification link.
5. Sticky Add to Cart: the price and the Add to cart button kept at the bottom of the screen on phones.
6. Dark Mode Toggle: switches the site to the dark style variation of your theme.

== Changelog ==

= 0.1.0 =
* First release: Free Shipping Progress, Delivery Promise, WhatsApp Button, Business Trust Line, Sticky Add to Cart and Dark Mode Toggle blocks, two patterns, and an option that shows the new Saudi riyal symbol as the Unicode character U+20C1, drawn by the visitor's own fonts.

== Copyright ==

Mizan Tools WordPress Plugin, Copyright 2026 Sultan (https://bysltan.com/themes)
Mizan Tools is distributed under the terms of the GNU GPL v2 or later.

This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.

== Resources ==

Block icons
Copyright 2026 Sultan
License: GPLv2 or later, https://www.gnu.org/licenses/gpl-2.0.html
Drawn for this plugin.

Saudi riyal symbol: designed by the Saudi Central Bank (SAMA). The plugin bundles none of its files; it prints the Unicode character U+20C1 (Unicode 17.0) in the visitor's own font.
