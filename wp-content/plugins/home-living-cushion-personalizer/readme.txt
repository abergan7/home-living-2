=== Home & Living Cushion Personalizer ===
Requires at least: 6.5
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.2.1
License: GPL-2.0-or-later

Adds optional initials to WooCommerce products and a live preview in the WooCommerce Product Gallery block.

== Installation ==

1. Activate WooCommerce and make sure PHP has the `intl` and `mbstring` extensions enabled.
2. In WordPress admin, open Plugins → Add New Plugin → Upload Plugin. Choose the plugin ZIP, install it, and activate it.
3. Edit a simple or variable product. In Product data → General, turn on Enable initials and update the product. For a variable product, the setting applies to every variation.

The ZIP contains the plugin. Enable initials on the products you want to personalize on the destination site.

== Storefront ==

The field uses standard WooCommerce add-to-cart form hooks. The image preview appears on the main image and in the enlarged view when the product template uses WooCommerce's Product Gallery block.

Initials accept one to three letters, including accented letters. Shoppers can choose Dark Brown or Ivory, with Dark Brown selected by default. The cart and new order line items show the initials and their color. Shoppers can leave the initials field blank.
