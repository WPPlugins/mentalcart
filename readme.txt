=== MentalCart - Side Cart & Checkout for WooCommerce ===
Contributors: mentalcart
Tags: side cart, cart drawer, checkout, woocommerce checkout, mini cart
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.16.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A slide-out side cart, a three-step checkout and a matching thank-you page for WooCommerce. Works with any theme and any payment gateway.

== Description ==

MentalCart gives your WooCommerce store a calm, modern way to buy. A side cart slides in when a shopper adds a product, a three-step checkout takes them from details to payment without clutter, and a clear thank-you page confirms the order. Everything shares one look, in MentalCart purple or black, light or dark.

Install it and the side cart works straight away. The checkout stays off until you have tried it privately and switched it on.

= Side cart =

* Opens the moment a product is added, on shop pages and product pages
* Your theme's own cart icon opens it, with no setup. For block themes there is a cart icon block, and a shortcode for everything else
* Change quantities and remove items, with "Undo" right where the item was
* "Change" on products with options: pick another size or colour without leaving the cart
* At the stock or purchase limit, + says why ("Only 3 left in stock.")
* Product images, chosen options, sale prices, a discount code field and coupon savings
* Links to the cart page open the side cart instead
* Slides in from the right or the left
* Keyboard friendly: focus stays in the open cart and Escape closes it
* Works with caching plugins: the cart is always loaded live

= Step checkout =

* Three short steps: your details, delivery, payment
* The order summary is always one tap away, with quantity and remove
* Labels inside the fields, and only the fields a store really needs: company, second address line, county and order notes can each be switched back on, and phone can be required, optional or hidden
* Delivery and payment methods as clear cards, the total on the Place order button
* Apple Pay and Google Pay buttons from WooCommerce Stripe on the payment step, and Stripe's card fields in the same colours as the checkout
* Try it privately first: only shop managers see it until you go live
* Built on WooCommerce's own checkout, so payment gateways, shipping plugins and checkout fields from other plugins keep working

= Thank-you page and order emails =

* A clear order confirmation in the same design, with the items, the addresses, downloads and the payment method's own instructions
* Optional order emails in the same design: the order's progress, a "View your order" button and the items with pictures. Off until you choose, and you can send yourself a test first

= Your store stays yours =

MentalCart never takes payments and never works out prices. Totals, tax, coupons, shipping and stock are always WooCommerce's, and every change goes through WooCommerce.

The free plugin sends no data to us or to anyone else, loads nothing from other servers and has no tracking.

= Other side cart plugins =

If another side cart plugin is active, MentalCart stays off and asks you which one to use. It never fights another plugin over the add to cart button.

= MentalCart Pro =

MentalCart is complete on its own: every feature in it works for free, with no limits.

[MentalCart Pro](https://mentalcart.com/pro/) is a separate plugin, sold on mentalcart.com and not part of this one. It adds any colour you like, an order bump, free delivery progress and Apple Pay and Google Pay in the side cart, and more in your order emails.

== Installation ==

1. Install and activate MentalCart. WooCommerce must be active.
2. Add a product to the cart on your shop: the side cart opens.
3. Go to MentalCart (in the admin menu, under Products) to choose the colour and the light or dark look.
4. To use the step checkout, set it to "Shop managers only" in the main switches on the Overview, place a test order, then set it to "Everyone".

If your theme has a cart icon, it opens the side cart. If it has none, a floating cart button appears by itself. To put an icon in the header instead, pick a menu in Side cart > Cart icon > Add to a menu, use the "MentalCart cart icon" block (Site Editor) or Elementor widget, or add the `[mentalcart_icon]` shortcode. Its size (desktop, tablet, phone), line thickness and background are set in Side cart > Cart icon.

== Frequently Asked Questions ==

= Does it replace the WooCommerce cart page? =

Yes. Shoppers edit their cart in the side cart, and links to the cart page open the side cart instead. The "Cart page" main switch brings it back.

= Can I try it before my customers see it? =

Yes. In the main switches on MentalCart (in the admin menu, under Products), set the side cart or the step checkout to "Shop managers only".

= Does it work with my payment gateway? =

Yes. The step checkout is WooCommerce's own checkout, so every gateway that works on the classic WooCommerce checkout works here. Stripe gets extra care: its card fields and express buttons match the checkout.

= My checkout page uses the Checkout block. Does that matter? =

No. When the step checkout is on, MentalCart shows its own checkout on that page. Switch MentalCart's checkout off and your block checkout is back exactly as it was.

= Which themes does it work with? =

Any theme. See "Tested themes" below for the ones we test with every release.

= Does MentalCart send any data anywhere? =

No. The free plugin sends nothing to us or anyone else.

= Will it slow my store down? =

No. MentalCart loads a small stylesheet and script only on the pages that need them, and no fonts or files from other servers.

== Tested themes ==

The side cart, step checkout and thank-you page are tested with Hello Elementor, Storefront, Astra, Kadence, Blocksy and Twenty Twenty-Five, child themes included. Other themes usually work too: try the checkout privately first.

== Screenshots ==

1. The side cart, opened after adding a product.
2. Changing a size or colour without leaving the side cart.
3. Step one of the checkout, with the order summary.
4. The payment step, with express buttons and card fields in the same colours.
5. The thank-you page.
6. Settings: colour, look and a live preview of the side cart.
7. The main switches in one place: side cart, cart page, step checkout, thank-you page and order emails.
8. The checkout checks: checkout page, payment methods, other checkout plugins, theme, page caching and https.
9. Tested themes, and the details to copy when you ask for support.

== Changelog ==

= 0.16.2 =
* Changed: the MentalCart Pro tab now just says what the separate MentalCart Pro plugin adds, with a link to mentalcart.com. The feature previews and the Pro step on the Overview are gone.

= 0.16.1 =
* New: corners for the cart icon's background or outline - round, rounded, slightly rounded or square.

= 0.16.0 =
* New: Cart icon settings - size for desktop, tablet and phone (the item count scales with it), line thickness, and background (icon only, soft circle, outline or solid).
* New: floating cart button, shown by itself on pages without a visible cart icon (or always, or never).
* New: add the cart icon to any theme menu, without a shortcode.
* New: "MentalCart cart icon" Elementor widget.
* Improved: more theme cart icons open the side cart (Blocksy, Neve, Avada), and more themes' hover mini carts are hidden (Astra, Blocksy, OceanWP, Flatsome, Woodmart, Neve, Avada).
* Fix: themes that style every button no longer put a background or border around MentalCart's icon.

= 0.15.5 =
* Tweak: the plugin's Author URI now points to the About page.

= 0.15.4 =
* Tweak: the cart icon block's template file stops right away if it is opened directly.

= 0.15.3 =
* Fix: on phones, a cart line with a Change button no longer runs off the side of the side cart.

== Upgrade Notice ==

= 0.16.2 =
A simpler MentalCart Pro tab: what Pro adds and where to find it.

= 0.16.1 =
Cart icon settings, a floating cart button, a menu option and an Elementor widget: every shop gets a cart icon without a shortcode.

= 0.15.5 =
Plugin header tidy-up for WordPress.org.

= 0.15.4 =
Small code tidy-up for WordPress.org.

= 0.15.3 =
Side cart lines fit on phones.
