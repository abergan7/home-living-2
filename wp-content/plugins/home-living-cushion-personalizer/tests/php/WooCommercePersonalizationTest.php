<?php

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use PHPUnit\Framework\TestCase;
use const HomeLiving\CushionPersonalizer\COLOR_FIELD;
use const HomeLiving\CushionPersonalizer\ENABLED_META;
use const HomeLiving\CushionPersonalizer\FIELD;
use const HomeLiving\CushionPersonalizer\ORDER_COLOR_ID;
use const HomeLiving\CushionPersonalizer\REORDER_LINE;
use function HomeLiving\CushionPersonalizer\add_form_cart_item_data;
use function HomeLiving\CushionPersonalizer\add_store_api_cart_item_data;
use function HomeLiving\CushionPersonalizer\display_cart_item_initials;
use function HomeLiving\CushionPersonalizer\initials_enabled;
use function HomeLiving\CushionPersonalizer\invalid_initials_message;
use function HomeLiving\CushionPersonalizer\restore_order_item_initials;
use function HomeLiving\CushionPersonalizer\save_order_item_initials;
use function HomeLiving\CushionPersonalizer\save_product_setting;
use function HomeLiving\CushionPersonalizer\sync_order_item_initials_color;

defined( 'ABSPATH' ) || exit;

/**
 * @backupGlobals enabled
 */
final class WooCommercePersonalizationTest extends TestCase {
	private const PARENT_ID = 10;
	private const VARIATION_ID = 11;
	private const SIMPLE_ID = 12;
	private const CART_DATA = array( 'other_data' => 'preserved' );

	protected function setUp(): void {
		$_POST = array();
		$_GET = array();
		PersonalizerTestEnvironment::$rest_request = false;
		PersonalizerTestEnvironment::$products = array(
			self::PARENT_ID => $this->product( 'variable', 'yes' ),
			self::VARIATION_ID => $this->variation(),
			self::SIMPLE_ID => $this->product( 'simple', 'yes' ),
		);
	}

	protected function tearDown(): void {
		PersonalizerTestEnvironment::$products = array();
		PersonalizerTestEnvironment::$rest_request = false;
	}

	public function test_only_enabled_simple_or_variable_products_accept_initials(): void {
		self::assertTrue( initials_enabled( $this->product( 'simple', 'yes' ) ) );
		self::assertTrue( initials_enabled( wc_get_product( self::PARENT_ID ) ) );
		self::assertFalse( initials_enabled( $this->product( 'simple', '' ) ) );
		self::assertFalse( initials_enabled( $this->product( 'simple', 'no' ) ) );
		self::assertFalse( initials_enabled( $this->product( 'grouped', 'yes' ) ) );
		self::assertFalse( initials_enabled( false ) );
	}

	public function test_variation_inherits_its_parents_setting(): void {
		$variation = wc_get_product( self::VARIATION_ID );
		self::assertTrue( initials_enabled( $variation ) );

		PersonalizerTestEnvironment::$products[ self::PARENT_ID ] = $this->product( 'variable', '' );
		self::assertFalse( initials_enabled( $variation ) );

		unset( PersonalizerTestEnvironment::$products[ self::PARENT_ID ] );
		self::assertFalse( initials_enabled( $variation ) );
	}

	public function test_saves_the_checked_product_setting(): void {
		$_POST[ ENABLED_META ] = 'yes';
		$product = $this->createMock( WC_Product::class );
		$product->expects( self::once() )->method( 'update_meta_data' )->with( ENABLED_META, 'yes' );
		$product->expects( self::never() )->method( 'delete_meta_data' );

		save_product_setting( $product );
	}

	public function test_removes_the_unchecked_product_setting(): void {
		$product = $this->createMock( WC_Product::class );
		$product->expects( self::once() )->method( 'delete_meta_data' )->with( ENABLED_META );
		$product->expects( self::never() )->method( 'update_meta_data' );

		save_product_setting( $product );
	}

	/**
	 * @dataProvider form_initials
	 */
	public function test_adds_normalized_form_initials( ?string $post, ?string $get, array $expected ): void {
		$_POST = null === $post ? array() : array( FIELD => $post );
		$_GET  = null === $get ? array() : array( FIELD => $get );

		self::assertSame( self::CART_DATA + $expected, add_form_cart_item_data( self::CART_DATA, self::PARENT_ID ) );
	}

	public static function form_initials(): iterable {
		yield 'POST takes priority' => array( ' čž ', 'CD', array( FIELD => 'ČŽ' ) );
		yield 'query string' => array( null, ' ab ', array( FIELD => 'AB' ) );
		yield 'blank POST takes priority' => array( '  ', 'AB', array() );
		yield 'no initials' => array( null, null, array() );
	}

	public function test_both_add_paths_use_the_same_data_for_the_default_and_legacy_cart_key(): void {
		$default = array( FIELD => 'AB' );
		$ivory = $default + array( COLOR_FIELD => 'ivory' );
		foreach ( array(
			array( array( FIELD => ' ab ' ), $default ),
			array( array( FIELD => ' ab ', COLOR_FIELD => 'dark-brown' ), $default ),
			array( array( FIELD => ' ab ', COLOR_FIELD => 'ivory' ), $ivory ),
			array( array( FIELD => '   ', COLOR_FIELD => array( 'invalid' ) ), array() ),
			array( array( COLOR_FIELD => '' ), array() ),
		) as list( $params, $expected ) ) {
			$_POST = $params;
			$expected_data = self::CART_DATA + $expected;
			self::assertSame( $expected_data, add_form_cart_item_data( self::CART_DATA, self::PARENT_ID ) );
			self::assertSame( $expected_data, add_store_api_cart_item_data( $this->store_api_data(), $this->request( $params ) )['cart_item_data'] );
		}
	}

	public function test_form_color_uses_post_before_query_string(): void {
		$_GET = array( FIELD => 'ab', COLOR_FIELD => 'ivory' );
		self::assertSame(
			self::CART_DATA + array( FIELD => 'AB', COLOR_FIELD => 'ivory' ),
			add_form_cart_item_data( self::CART_DATA, self::PARENT_ID )
		);

		$_POST[ COLOR_FIELD ] = 'dark-brown';
		self::assertSame( self::CART_DATA + array( FIELD => 'AB' ), add_form_cart_item_data( self::CART_DATA, self::PARENT_ID ) );
	}

	public function test_accepts_initials_color_on_a_simple_product(): void {
		$_POST = array( FIELD => ' ab ', COLOR_FIELD => 'ivory' );
		$data = $this->store_api_data();
		$data['id'] = self::SIMPLE_ID;
		$expected = self::CART_DATA + array( FIELD => 'AB', COLOR_FIELD => 'ivory' );

		self::assertSame( $expected, add_form_cart_item_data( self::CART_DATA, self::SIMPLE_ID ) );
		self::assertSame( $expected, add_store_api_cart_item_data( $data, $this->request( $_POST ) )['cart_item_data'] );
	}

	public function test_both_add_paths_reject_unsupported_and_malformed_colors(): void {
		foreach ( array( 'blue', '', ' Ivory ', '#f5efe4', array( 'ivory' ), 0, false, null ) as $color ) {
			$params = array( FIELD => 'AB', COLOR_FIELD => $color );
			$_POST = $params;
			try {
				add_form_cart_item_data( self::CART_DATA, self::PARENT_ID );
				self::fail( 'Invalid color should raise a form exception.' );
			} catch ( Exception $exception ) {
				self::assertSame( 'Choose an available initials color.', $exception->getMessage() );
			}

			try {
				add_store_api_cart_item_data( $this->store_api_data(), $this->request( $params ) );
				self::fail( 'Invalid color should raise a Store API exception.' );
			} catch ( RouteException $exception ) {
				self::assertSame( 'home_living_invalid_initials_color', $exception->getErrorCode() );
				self::assertSame( 400, $exception->getCode() );
				self::assertSame( 'Choose an available initials color.', $exception->getMessage() );
			}
		}
	}

	public function test_rejects_an_array_submitted_through_the_form(): void {
		$_POST[ FIELD ] = array( 'AB' );

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( invalid_initials_message() );
		add_form_cart_item_data( self::CART_DATA, self::PARENT_ID );
	}

	public function test_ignores_form_data_during_rest_requests(): void {
		PersonalizerTestEnvironment::$rest_request = true;
		$_POST[ FIELD ] = 'A1';

		self::assertSame( self::CART_DATA, add_form_cart_item_data( self::CART_DATA, self::PARENT_ID ) );
	}

	public function test_ignores_personalization_for_a_disabled_product(): void {
		PersonalizerTestEnvironment::$products[ self::PARENT_ID ] = $this->product( 'variable', '' );
		$_POST = array( FIELD => 'A1', COLOR_FIELD => 'blue' );
		$data = $this->store_api_data();
		$request = $this->createMock( WP_REST_Request::class );
		$request->expects( self::never() )->method( 'get_params' );

		self::assertSame( self::CART_DATA, add_form_cart_item_data( self::CART_DATA, self::PARENT_ID ) );
		self::assertSame( $data, add_store_api_cart_item_data( $data, $request ) );
	}

	public function test_adds_normalized_store_api_initials_to_the_variation(): void {
		$data = $this->store_api_data();
		$expected = $data;
		$expected['cart_item_data'][ FIELD ] = 'ASSC';

		self::assertSame( $expected, add_store_api_cart_item_data( $data, $this->request( array( FIELD => ' aßc ' ) ) ) );
	}

	public function test_omits_blank_store_api_initials(): void {
		$data = $this->store_api_data();

		self::assertSame( $data, add_store_api_cart_item_data( $data, $this->request( array( FIELD => ' ' ) ) ) );
		self::assertSame( $data, add_store_api_cart_item_data( $data, $this->request( array() ) ) );
	}

	public function test_store_api_reports_invalid_initials_as_a_bad_request(): void {
		try {
			add_store_api_cart_item_data( $this->store_api_data(), $this->request( array( FIELD => 'A1' ) ) );
			self::fail( 'Invalid initials should raise a Store API exception.' );
		} catch ( RouteException $exception ) {
			self::assertSame( 'home_living_invalid_initials', $exception->getErrorCode() );
			self::assertSame( 400, $exception->getCode() );
			self::assertSame( invalid_initials_message(), $exception->getMessage() );
		}
	}

	public function test_displays_cart_initials_and_color_without_removing_existing_data(): void {
		$display = array( array( 'key' => 'Color', 'value' => 'Olive' ) );

		self::assertSame( $display, display_cart_item_initials( $display, array() ) );
		$expected = $display;
		$expected[] = array( 'key' => 'Initials', 'value' => 'ČŽ' );
		$expected[] = array( 'key' => 'Initials color', 'value' => 'Dark Brown' );
		self::assertSame( $expected, display_cart_item_initials( $display, array( FIELD => 'ČŽ' ) ) );
		$expected[ 2 ]['value'] = 'Ivory';
		self::assertSame( $expected, display_cart_item_initials( $display, array( FIELD => 'ČŽ', COLOR_FIELD => 'ivory' ) ) );
	}

	public function test_saves_initials_and_color_as_unique_order_line_metadata(): void {
		foreach ( array(
			array( array( FIELD => 'ČŽ' ), 'Dark Brown', 'dark-brown' ),
			array( array( FIELD => 'ČŽ', COLOR_FIELD => 'ivory' ), 'Ivory', 'ivory' ),
		) as list( $values, $color, $color_id ) ) {
			$item = $this->createMock( WC_Order_Item_Product::class );
			$metadata = array();
			$item->method( 'add_meta_data' )->willReturnCallback(
				static function ( $key, $value, $unique ) use ( &$metadata ) {
					$metadata[] = array( $key, $value, $unique );
				}
			);

			save_order_item_initials( $item, 'cart-key', $values );

			self::assertSame( array(
				array( 'Initials', 'ČŽ', true ),
				array( 'Initials color', $color, true ),
				array( ORDER_COLOR_ID, $color_id, true ),
			), $metadata );
		}
	}

	public function test_reorder_restores_distinct_cart_data_from_current_and_legacy_order_lines(): void {
		foreach ( array(
			array( '', '', '', array() ),
			array( 'ASSC', '', '', array( FIELD => 'ASSC' ) ),
			array( 'AB', '', 'ivory', array( FIELD => 'AB' ) ),
			array( 'AB', 'Ivory', '', array( FIELD => 'AB', COLOR_FIELD => 'ivory' ) ),
			array( 'AB', 'Dark Brown', 'ivory', array( FIELD => 'AB' ) ),
			array( 'AB', 'Ivory', 'dark-brown', array( FIELD => 'AB', COLOR_FIELD => 'ivory' ) ),
			array( 'AB', 'Ivoire', 'ivory', array( FIELD => 'AB', COLOR_FIELD => 'ivory' ) ),
			array( 'AB', 'Ivoire', '', array( FIELD => 'AB', 'home_living_cushion_legacy_initials_color' => 'Ivoire' ) ),
		) as list( $initials, $color, $color_id, $expected ) ) {
			$item = $this->createStub( WC_Order_Item_Product::class );
			$item->method( 'get_id' )->willReturn( 21 );
			$item->method( 'get_product_id' )->willReturn( self::PARENT_ID );
			$item->method( 'get_product' )->willReturn( wc_get_product( self::VARIATION_ID ) );
			$item->method( 'get_meta' )->willReturnMap( array(
				array( 'Initials', true, 'view', $initials ),
				array( 'Initials color', true, 'view', $color ),
				array( ORDER_COLOR_ID, true, 'view', $color_id ),
			) );

			$restored = restore_order_item_initials( self::CART_DATA, $item );
			if ( $expected ) {
				$expected = array( REORDER_LINE => 21 ) + $expected;
			}
			self::assertSame( self::CART_DATA + $expected, $restored );
			if ( '' !== $color && '' === $color_id ) {
				self::assertSame( $color, display_cart_item_initials( array(), $restored )[1]['value'] );
			}
		}
	}

	public function test_reorder_omits_personalization_for_disabled_or_missing_products(): void {
		$item = $this->createStub( WC_Order_Item_Product::class );
		$item->method( 'get_id' )->willReturn( 21 );
		$item->method( 'get_product_id' )->willReturn( self::SIMPLE_ID );
		$item->method( 'get_product' )->willReturnCallback( static function () {
			return wc_get_product( self::SIMPLE_ID );
		} );
		$item->method( 'get_meta' )->willReturnMap( array(
			array( 'Initials', true, 'view', 'AB' ),
			array( 'Initials color', true, 'view', 'Ivory' ),
			array( ORDER_COLOR_ID, true, 'view', 'ivory' ),
		) );

		$personalization = array( FIELD => 'AB', COLOR_FIELD => 'ivory' );
		self::assertSame( self::CART_DATA + array( REORDER_LINE => 21 ) + $personalization, restore_order_item_initials( self::CART_DATA, $item ) );

		PersonalizerTestEnvironment::$products[ self::SIMPLE_ID ] = $this->product( 'simple', 'yes', true );
		self::assertSame( self::CART_DATA + $personalization, restore_order_item_initials( self::CART_DATA, $item ) );

		PersonalizerTestEnvironment::$products[ self::SIMPLE_ID ] = $this->product( 'simple', 'no' );
		self::assertSame( self::CART_DATA + array( REORDER_LINE => 21 ), restore_order_item_initials( self::CART_DATA, $item ) );

		PersonalizerTestEnvironment::$products[ self::SIMPLE_ID ] = $this->product( 'simple', 'no', true );
		self::assertSame( self::CART_DATA, restore_order_item_initials( self::CART_DATA, $item ) );

		unset( PersonalizerTestEnvironment::$products[ self::SIMPLE_ID ] );
		self::assertSame( self::CART_DATA, restore_order_item_initials( self::CART_DATA, $item ) );
	}

	public function test_synchronizes_the_saved_color_id_after_an_order_line_edit(): void {
		foreach ( array(
			array( 'Dark Brown', array( 'value' => 'Dark Brown' ), 'dark-brown', false ),
			array( 'Ivory', array( 'value' => 'Ivory' ), 'ivory', false ),
			array( 'Ivoire', array(), null, false ),
			array( 'Custom color', array( 'value' => 'Custom color' ), null, true ),
			array( null, array(), null, true ),
		) as list( $value, $changes, $new_color, $delete_color ) ) {
			$metadata = array();
			if ( null !== $value ) {
				$meta        = $this->createStub( WC_Meta_Data::class );
				$meta->id    = 1;
				$meta->value = $value;
				$meta->method( 'get_changes' )->willReturn( $changes );
				$metadata[] = $meta;
			}

			$item = $this->createMock( WC_Order_Item_Product::class );
			$item->method( 'get_id' )->willReturn( 1 );
			$item->method( 'meta_exists' )->with( ORDER_COLOR_ID )->willReturn( true );
			$item->method( 'get_meta' )->with( 'Initials color', false, 'edit' )->willReturn( $metadata );
			$item->expects( null === $new_color ? self::never() : self::once() )->method( 'update_meta_data' )->with( ORDER_COLOR_ID, $new_color );
			$item->expects( $delete_color ? self::once() : self::never() )->method( 'delete_meta_data' )->with( ORDER_COLOR_ID );

			sync_order_item_initials_color( $item );
		}
	}

	public function test_leaves_the_color_id_assigned_to_a_new_order_line(): void {
		$meta        = $this->createStub( WC_Meta_Data::class );
		$meta->value = 'Ivoire';

		$item = $this->createMock( WC_Order_Item_Product::class );
		$item->method( 'get_id' )->willReturn( 0 );
		$item->method( 'meta_exists' )->with( ORDER_COLOR_ID )->willReturn( true );
		$item->method( 'get_meta' )->with( 'Initials color', false, 'edit' )->willReturn( array( $meta ) );
		$item->expects( self::never() )->method( 'update_meta_data' );
		$item->expects( self::never() )->method( 'delete_meta_data' );

		sync_order_item_initials_color( $item );
	}

	public function test_omits_order_metadata_for_plain_items(): void {
		$item = $this->createMock( WC_Order_Item_Product::class );
		$item->expects( self::never() )->method( 'add_meta_data' );

		save_order_item_initials( $item, 'cart-key', array() );
	}

	private function product( string $type, string $setting, bool $sold_individually = false ): WC_Product {
		$product = $this->createStub( WC_Product::class );
		$product->method( 'is_type' )->willReturnCallback(
			static function ( $types ) use ( $type ): bool {
				return in_array( $type, (array) $types, true );
			}
		);
		$product->method( 'get_meta' )->with( ENABLED_META )->willReturn( $setting );
		$product->method( 'is_sold_individually' )->willReturn( $sold_individually );
		return $product;
	}

	private function variation(): WC_Product_Variation {
		$variation = $this->createStub( WC_Product_Variation::class );
		$variation->method( 'get_parent_id' )->willReturn( self::PARENT_ID );
		return $variation;
	}

	private function request( array $params ): WP_REST_Request {
		$request = $this->createMock( WP_REST_Request::class );
		$request->expects( self::once() )->method( 'get_params' )->willReturn( $params );
		return $request;
	}

	private function store_api_data(): array {
		return array(
			'id'             => self::VARIATION_ID,
			'cart_item_data' => self::CART_DATA,
		);
	}
}
