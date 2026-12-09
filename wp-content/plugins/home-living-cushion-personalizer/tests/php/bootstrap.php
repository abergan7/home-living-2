<?php

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ );

require __DIR__ . '/wordpress-doubles.php';

$plugin_dir = dirname( __DIR__, 2 );
require $plugin_dir . '/home-living-cushion-personalizer.php';
require $plugin_dir . '/includes/product-settings.php';
require $plugin_dir . '/includes/cart-and-order.php';
