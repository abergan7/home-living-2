# Home & Living Cushion Personalizer

## Package

From the site root, run the packaging script with Bash and `zip` installed.

```sh
bash wp-content/plugins/home-living-cushion-personalizer/package.sh
```

The ZIP is written to the site root. The script accepts an optional output
directory. See [installation and requirements](readme.txt) for the destination site.

## Tests

Run the unit tests from the site root. PHP needs Composer and the `intl` and
`mbstring` extensions. JavaScript uses Node.js 20 or newer. Both suites run
independently of the Studio site. The PHP and browser tests share initials
validation cases, and the storefront uses the PHP validator for its preview.

```sh
composer --working-dir=wp-content/plugins/home-living-cushion-personalizer install
npm run test:php
npm test
```

Run the browser tests from the site root with WordPress Studio running.

```sh
npm ci
npx playwright install chromium
WP_BASE_URL="<local Studio site URL>" \
WP_STUDIO_ADMIN_URL="<local Studio auto-login URL>" \
  npx playwright test -c wp-content/plugins/home-living-cushion-personalizer/playwright.config.cjs
```

For the preview, input, and cart checks, set only `WP_BASE_URL` and append
`--grep-invert 'reorders |carries initials through checkout'`
to the Playwright command. Each reorder test uses the Studio auto-login URL to
create a temporary shopper and orders, then removes its fixtures.

The Playwright tests use the Washed Linen Cushion Cover with initials enabled and
photos for all four colors. They use Stoneware Dinner Plate with initials
disabled. On the local test store, enable guest checkout and Cash on delivery,
and configure a shipping rate that covers California, United States. The suite
places one local order for `cushion-test@example.test` and opens it in
WooCommerce admin via Studio's auto-login URL.
