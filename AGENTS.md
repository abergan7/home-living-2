# AI Instructions

This is a local WordPress site managed by [WordPress Studio](https://wordpress.studio/).
For WordPress Studio instructions, see @STUDIO.md
If this site has a `DESIGN.md`, follow it for any design or content work.

> **Customising this file:** Feel free to edit, extend, or replace the contents below.

## Code style

Do not add comments when writing or editing code.

- Do not duplicate code. Look for an existing helper before adding logic. Give each business rule or transformation one implementation per runtime, and reuse it across callers. Keep helpers small and close to the feature that owns them.
- Use descriptive names, focused functions, and early returns when they reduce nesting. Keep validation and normalization separate from request handling, rendering, and storage so callers can reuse the same logic.
- Match the surrounding formatting and file structure. Keep the diff focused on the task and use existing platform APIs before introducing dependencies or abstractions.
- Preserve WordPress theme, plugin, and pattern headers and block delimiters. WordPress reads them as metadata or markup.

## WordPress and PHP

- Make layout and styling changes in the `woo-demo-home-living` child theme. Use block settings and `theme.json` for shared styles, with scoped CSS for styles those settings cannot express.
- Extend WordPress through public hooks and APIs. Keep hook callbacks focused on adapting WordPress arguments and calling feature logic. Leave WordPress core, the parent theme, and third-party plugins untouched.
- Use tabs, WordPress spacing, and `snake_case` for PHP functions and variables. Keep the personalizer compatible with the minimum PHP version in its plugin header. Use the existing namespace and translate user-facing strings with the plugin's text domain. [WordPress PHP standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/)
- Validate request data on the server. Use capability checks for privileged actions and verify nonces for custom admin form or AJAX writes. Escape dynamic output where it is rendered, using the function for its context such as `esc_html()`, `esc_attr()`, or `esc_url()`. [WordPress nonces](https://developer.wordpress.org/apis/security/nonces/) · [WordPress escaping](https://developer.wordpress.org/apis/security/escaping/)
- Register and enqueue scripts and styles through WordPress, declare their dependencies, and load them where the feature is used.

## WooCommerce

- Keep product personalization, validation, and cart and order behavior in `home-living-cushion-personalizer`. Use public WooCommerce APIs and share personalization rules across the classic add-to-cart form and Store API hooks. Let each hook handle its own request and error format.
- Load products and orders through `wc_get_product()` and `wc_get_order()`. Use WooCommerce object methods to read and write their data, including order-item metadata. Keep order access compatible with High-Performance Order Storage (HPOS). Preserve existing metadata keys and values unless a change includes a migration. [WooCommerce HPOS guidance](https://developer.woocommerce.com/docs/features/orders/high-performance-order-storage/recipe-book/)

## JavaScript

- Use tabs, single quotes, semicolons, and WordPress spacing, as in `normalizeInitials( value )`. Use `camelCase`, strict equality, `const` by default, and `let` when a binding must be reassigned. [WordPress JavaScript standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/javascript/)
- Use the existing ES modules and native DOM APIs for storefront code. Keep state local to the feature, scope selectors to the relevant form or component, and use `data-*` attributes as hooks for markup the project controls.
- Keep normalization and validation independent of the DOM. Render customer text with `textContent`. Guard initialization when markup is missing, and prevent duplicate listeners or observers if WooCommerce can render the component again.

## Verification

- Keep browser feedback aligned with server validation. When initials rules change, update the shared PHP and JavaScript fixtures in `tests/initials-cases.json` in the personalizer.
- Run the relevant checks from the [personalizer README](wp-content/plugins/home-living-cushion-personalizer/README.md). Verify storefront changes on the local Studio site and cover both the classic form and Store API when cart or checkout behavior changes.

## Git commits

- Use Conventional Commits for all commit messages. Write `type(scope): description`, with an optional scope such as `storefront` or `repo`. Use a short, imperative description.
- Use `feat` for new features, `fix` for bug fixes, and a type such as `docs`, `refactor`, `test`, or `chore` when it better describes the change. For example, `fix(storefront): preserve initials when switching variations`.
- Mark breaking changes with `!` before the colon or a `BREAKING CHANGE:` footer. [Conventional Commits specification](https://www.conventionalcommits.org/en/v1.0.0/)
