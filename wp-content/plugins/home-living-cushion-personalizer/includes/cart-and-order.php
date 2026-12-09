<?php

namespace HomeLiving\CushionPersonalizer;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;

defined( 'ABSPATH' ) || exit;

const ORDER_META       = 'Initials';
const ORDER_COLOR_META = 'Initials color';
const ORDER_COLOR_ID   = '_home_living_initials_color_id';
const LEGACY_COLOR     = 'home_living_cushion_legacy_initials_color';
const REORDER_LINE     = 'home_living_cushion_reorder_line';

function add_form_cart_item_data( array $data, $product_id ): array {
	if ( wp_is_rest_endpoint() || ! initials_enabled( wc_get_product( $product_id ) ) ) {
		return $data;
	}

	$params = array_intersect_key(
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing
		$_POST + $_GET,
		array(
			FIELD       => true,
			COLOR_FIELD => true,
		)
	);
	$personalization = validate_personalization( wp_unslash( $params ) );
	if ( is_wp_error( $personalization ) ) {
		throw new \Exception( $personalization->get_error_message() );
	}

	return array_replace( $data, $personalization );
}
add_filter( 'woocommerce_add_cart_item_data', __NAMESPACE__ . '\add_form_cart_item_data', 10, 2 );

function add_store_api_cart_item_data( array $data, \WP_REST_Request $request ): array {
	if ( ! initials_enabled( wc_get_product( $data['id'] ) ) ) {
		return $data;
	}

	$personalization = validate_personalization( $request->get_params() );
	if ( is_wp_error( $personalization ) ) {
		throw new RouteException( $personalization->get_error_code(), $personalization->get_error_message(), 400 );
	}

	$data['cart_item_data'] = array_replace( $data['cart_item_data'], $personalization );
	return $data;
}
add_filter( 'woocommerce_store_api_add_to_cart_data', __NAMESPACE__ . '\add_store_api_cart_item_data', 10, 2 );

function cart_item_initials_color_id( array $item ): string {
	return $item[ COLOR_FIELD ] ?? CART_INITIALS_COLOR_FALLBACK;
}

function cart_item_initials_color_name( array $item ): string {
	return $item[ LEGACY_COLOR ] ?? initials_palette()[ cart_item_initials_color_id( $item ) ]['name'];
}

function initials_color_id_from_name( string $name ): ?string {
	$palette = initials_palette();
	$id      = strtolower( str_replace( ' ', '-', trim( $name ) ) );
	if ( isset( $palette[ $id ] ) ) {
		return $id;
	}

	foreach ( $palette as $id => $color ) {
		if ( $name === $color['name'] ) {
			return $id;
		}
	}
	return null;
}

function restore_order_item_initials( array $data, \WC_Order_Item_Product $item ): array {
	$initials = $item->get_meta( ORDER_META );
	if ( ! is_string( $initials ) || '' === $initials ) {
		return $data;
	}

	$product = $item->get_product();
	if ( $product instanceof \WC_Product && ! $product->is_sold_individually() ) {
		$data[ REORDER_LINE ] = $item->get_id();
	}

	if ( ! initials_enabled( wc_get_product( $item->get_product_id() ) ) ) {
		return $data;
	}

	$name  = $item->get_meta( ORDER_COLOR_META );
	$name  = is_string( $name ) ? $name : '';
	$color = initials_color_id_from_name( $name );

	if ( null === $color && '' !== $name ) {
		$stored_color = $item->get_meta( ORDER_COLOR_ID );
		if ( is_string( $stored_color ) && isset( initials_palette()[ $stored_color ] ) ) {
			$color = $stored_color;
		}
	}

	$restored = personalization_cart_data( $initials, $color ?? CART_INITIALS_COLOR_FALLBACK );
	if ( null === $color && '' !== $name ) {
		$restored[ LEGACY_COLOR ] = $name;
	}

	return array_replace( $data, $restored );
}
add_filter( 'woocommerce_order_again_cart_item_data', __NAMESPACE__ . '\restore_order_item_initials', 10, 2 );

function normalized_variation_attributes( $variation_id, $variation ): ?array {
	if ( ! $variation_id || ! is_array( $variation ) || count( $variation ) < 2 ) {
		return null;
	}

	ksort( $variation );
	return $variation;
}

function merge_reorder_lines( \WC_Cart $cart, array $contents, array $reorder_data ): array {
	$merged = array();
	foreach ( $contents as $key => $item ) {
		if ( isset( $reorder_data[ $key ], $item[ REORDER_LINE ] ) ) {
			unset( $item[ REORDER_LINE ] );
			list( $product_id, $variation_id, $variation, $data ) = $reorder_data[ $key ];
			$normalized = normalized_variation_attributes( $variation_id, $variation );
			$key        = $cart->generate_cart_id( $product_id, $variation_id, $normalized ?? $variation, $data );
			if ( null !== $normalized ) {
				$key = existing_variation_cart_key( $cart, $contents, $key, $product_id, $variation_id, $normalized, $data );
			}
			$item['key'] = $key;
		}

		if ( isset( $merged[ $key ] ) ) {
			$merged[ $key ]['quantity'] += $item['quantity'];
		} else {
			$merged[ $key ] = $item;
		}
	}
	return $merged;
}

function existing_variation_cart_key( \WC_Cart $cart, array $contents, string $key, int $product_id, int $variation_id, array $variation, array $data ): string {
	if ( isset( $contents[ $key ] ) ) {
		return $key;
	}

	foreach ( $contents as $existing_key => $item ) {
		if ( isset( $item[ REORDER_LINE ] ) || $item['product_id'] !== $product_id || $item['variation_id'] !== $variation_id ) {
			continue;
		}

		$attributes = normalized_variation_attributes( $variation_id, $item['variation'] );
		if ( $attributes === $variation && (
			$existing_key === $cart->generate_cart_id( $product_id, $variation_id, $item['variation'], $data ) ||
			$existing_key === $cart->generate_cart_id( $product_id, $variation_id, $variation, $data )
		) ) {
			return $existing_key;
		}
	}

	return $key;
}

function register_reorder_line_merge() {
	$reorder_data   = array();
	$reorder_cart   = null;
	$generating_key = false;

	add_filter(
		'woocommerce_empty_cart_when_order_again',
		static function ( $empty_cart ) use ( &$reorder_cart ) {
			$reorder_cart = $empty_cart ? array() : (array) WC()->session->get( 'cart' );
			return $empty_cart;
		},
		PHP_INT_MAX
	);

	add_action(
		'woocommerce_ordered_again',
		static function () use ( &$reorder_cart ) {
			$reorder_cart = null;
		}
	);

	add_filter(
		'woocommerce_cart_id',
		static function ( $key, $product_id, $variation_id, $variation, $data ) use ( &$reorder_data, &$reorder_cart, &$generating_key ) {
			if ( $generating_key || ! is_array( $data ) ) {
				return $key;
			}

			if ( isset( $data[ REORDER_LINE ] ) ) {
				unset( $data[ REORDER_LINE ] );
				$reorder_data[ $key ] = array( $product_id, $variation_id, $variation, $data );
				return $key;
			}

			$normalized = normalized_variation_attributes( $variation_id, $variation );
			$cart       = WC()->cart;
			if ( null === $normalized || ! $cart instanceof \WC_Cart ) {
				return $key;
			}

			$generating_key = true;
			try {
				if ( null === $reorder_cart ) {
					return existing_variation_cart_key( $cart, $cart->get_cart_contents(), $key, $product_id, $variation_id, $normalized, $data );
				}

				$product = wc_get_product( $variation_id );
				if ( ! $product instanceof \WC_Product || ! $product->is_sold_individually() ) {
					return $key;
				}

				$normalized_key = $cart->generate_cart_id( $product_id, $variation_id, $normalized, $data );
				return existing_variation_cart_key( $cart, $reorder_cart, $normalized_key, $product_id, $variation_id, $normalized, $data );
			} finally {
				$generating_key = false;
			}
		},
		PHP_INT_MAX,
		5
	);

	add_filter(
		'woocommerce_cart_contents_changed',
		static function ( array $contents ) use ( &$reorder_data, &$generating_key ): array {
			if ( ! $reorder_data || $generating_key ) {
				return $contents;
			}

			$cart = WC()->cart;
			if ( ! $cart instanceof \WC_Cart ) {
				return $contents;
			}

			$generating_key = true;
			try {
				return merge_reorder_lines( $cart, $contents, $reorder_data );
			} finally {
				$generating_key = false;
			}
		}
	);
}
register_reorder_line_merge();

function sync_order_item_initials_color( $item ) {
	if ( ! $item instanceof \WC_Order_Item_Product || ! $item->get_id() || ! $item->meta_exists( ORDER_COLOR_ID ) ) {
		return;
	}

	$names = $item->get_meta( ORDER_COLOR_META, false, 'edit' );
	$name  = reset( $names );
	$value = $name->value ?? '';
	$color = is_string( $value ) ? initials_color_id_from_name( $value ) : null;
	if ( null !== $color ) {
		$item->update_meta_data( ORDER_COLOR_ID, $color );
		return;
	}

	if ( ! $name || ! $name->id || '' === $value || $name->get_changes() ) {
		$item->delete_meta_data( ORDER_COLOR_ID );
	}
}
add_action( 'woocommerce_before_order_item_object_save', __NAMESPACE__ . '\sync_order_item_initials_color' );

function display_cart_item_initials( array $display, array $item ): array {
	if ( isset( $item[ FIELD ] ) ) {
		$display[] = array(
			'key'   => __( 'Initials', 'home-living-cushion-personalizer' ),
			'value' => esc_html( $item[ FIELD ] ),
		);
		$display[] = array(
			'key'   => initials_color_label(),
			'value' => esc_html( cart_item_initials_color_name( $item ) ),
		);
	}
	return $display;
}
add_filter( 'woocommerce_get_item_data', __NAMESPACE__ . '\display_cart_item_initials', 10, 2 );

function save_order_item_initials( \WC_Order_Item_Product $item, $cart_item_key, array $values ) {
	if ( isset( $values[ FIELD ] ) ) {
		$item->add_meta_data( ORDER_META, $values[ FIELD ], true );
		$item->add_meta_data( ORDER_COLOR_META, cart_item_initials_color_name( $values ), true );
		if ( ! isset( $values[ LEGACY_COLOR ] ) ) {
			$item->add_meta_data( ORDER_COLOR_ID, cart_item_initials_color_id( $values ), true );
		}
	}
}
add_action( 'woocommerce_checkout_create_order_line_item', __NAMESPACE__ . '\save_order_item_initials', 10, 3 );

add_filter(
	'woocommerce_hidden_order_itemmeta',
	static function ( array $keys ): array {
		$keys[] = ORDER_COLOR_ID;
		return $keys;
	}
);

function display_order_item_initials_color_key( string $key, $meta ): string {
	return ORDER_COLOR_META === $meta->key ? initials_color_label() : $key;
}
add_filter( 'woocommerce_order_item_display_meta_key', __NAMESPACE__ . '\display_order_item_initials_color_key', 10, 2 );
