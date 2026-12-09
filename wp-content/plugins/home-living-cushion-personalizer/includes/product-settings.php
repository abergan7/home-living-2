<?php

namespace HomeLiving\CushionPersonalizer;

defined( 'ABSPATH' ) || exit;

const ENABLED_META = '_home_living_enable_initials';

function initials_enabled( $product ): bool {
	if ( $product instanceof \WC_Product_Variation ) {
		$product = wc_get_product( $product->get_parent_id() );
	}

	return $product instanceof \WC_Product
		&& $product->is_type( array( 'simple', 'variable' ) )
		&& 'yes' === $product->get_meta( ENABLED_META );
}

function render_product_setting() {
	global $product_object;

	woocommerce_wp_checkbox(
		array(
			'id'            => ENABLED_META,
			'label'         => __( 'Enable initials', 'home-living-cushion-personalizer' ),
			'description'   => __( 'Let shoppers add optional initials to this product.', 'home-living-cushion-personalizer' ),
			'wrapper_class' => 'show_if_simple show_if_variable',
			'value'         => $product_object->get_meta( ENABLED_META ),
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', __NAMESPACE__ . '\render_product_setting' );

function save_product_setting( \WC_Product $product ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( 'yes' === ( $_POST[ ENABLED_META ] ?? null ) ) {
		$product->update_meta_data( ENABLED_META, 'yes' );
	} else {
		$product->delete_meta_data( ENABLED_META );
	}
}
add_action( 'woocommerce_admin_process_product_object', __NAMESPACE__ . '\save_product_setting' );

function missing_unicode_notice() {
	if ( unicode_available() || ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p>' .
		esc_html__( 'Home & Living Cushion Personalizer requires the PHP intl and mbstring extensions to accept initials.', 'home-living-cushion-personalizer' ) .
		'</p></div>';
}
add_action( 'admin_notices', __NAMESPACE__ . '\missing_unicode_notice' );
