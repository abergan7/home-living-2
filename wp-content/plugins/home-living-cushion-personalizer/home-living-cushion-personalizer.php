<?php
/**
 * Plugin Name: Home & Living Cushion Personalizer
 * Description: Adds optional initials and a live cushion photo preview to enabled WooCommerce products.
 * Version: 1.2.1
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 * Text Domain: home-living-cushion-personalizer
 *
 * @package HomeLivingCushionPersonalizer
 */

namespace HomeLiving\CushionPersonalizer;

defined( 'ABSPATH' ) || exit;

const VERSION     = '1.2.1';
const PLUGIN_FILE = __FILE__;
const HANDLE      = 'home-living-cushion-personalizer';
const FIELD       = 'home_living_cushion_initials';
const COLOR_FIELD = 'home_living_cushion_initials_color';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', PLUGIN_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', PLUGIN_FILE, true );
		}
	}
);

require_once __DIR__ . '/includes/validation.php';

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( \WooCommerce::class ) ) {
			return;
		}

		require_once __DIR__ . '/includes/product-settings.php';
		require_once __DIR__ . '/includes/cart-and-order.php';
		require_once __DIR__ . '/includes/storefront.php';
	}
);
