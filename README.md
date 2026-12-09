# Home & Living

Home & Living is a WooCommerce storefront running in WordPress Studio. Git tracks
the custom child theme, Cushion Personalizer plugin, and project tooling.
Studio manages WordPress, the bundled themes and plugins, local configuration,
the database, and uploads.

## Local development

1. Use a WordPress Studio site with WooCommerce and the [Purple parent theme](https://woocommerce.com/products/purple/)
   installed. The current site uses WordPress 7.1.5, PHP 8.3, WooCommerce 11.3.1,
   and Purple 1.1.0.
2. Keep the tracked `wp-content` paths in the Studio site root. In WordPress,
   activate WooCommerce and the **Home & Living Demo Child** theme. See
   [STUDIO.md](STUDIO.md) for Studio's local workflow.
3. Configure the shop in WordPress or restore a Studio backup to reproduce the
   catalog, uploads, and Site Editor customizations.

Use the child theme for templates, styles, and patterns. Put store functionality
in a project-owned plugin and add its directory to `.gitignore` so Git can track it.
Use WooCommerce's blocks for cart and checkout. Extend them with the
[Cart and Checkout extensibility APIs](https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/)
and use [WooCommerce CRUD APIs for order data](https://developer.woocommerce.com/docs/features/orders/high-performance-order-storage/recipe-book/)
to support both order storage modes.

## Cushion personalization

See the [Cushion Personalizer setup and tests](wp-content/plugins/home-living-cushion-personalizer/README.md).

## Code checks

From the site root, install the development dependencies and run the checks.
Use a Node.js version supported by `package.json` and PHP with `intl` and
`mbstring`. CI uses Node.js 24 and PHP 8.3.

```sh
npm ci
composer --working-dir=wp-content/plugins/home-living-cushion-personalizer install
npm run lint
npm test
npm run test:php
```

`npm run lint:php` checks runtime PHP in the plugin and child theme.
`npm run lint:js` checks the personalizer's storefront JavaScript. GitHub Actions
runs both linters and unit tests on pull requests. The browser purchase tests use
the local Studio shop and are documented in the personalizer README.

## Commits

Follow [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/),
for example `fix(theme): correct product image spacing`. Run
`git config --local core.hooksPath .githooks` after cloning to enable the
versioned commit-message check for this repository.
