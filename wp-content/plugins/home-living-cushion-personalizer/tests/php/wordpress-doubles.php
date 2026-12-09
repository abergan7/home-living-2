<?php

namespace {
	defined( 'ABSPATH' ) || exit;

	final class PersonalizerTestEnvironment {
		public static $products = array();
		public static $rest_request = false;
	}

	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {}
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {}

	function __( $text, $domain ) {
		return $text;
	}

	function esc_html( $text ) {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}

	function wp_is_rest_endpoint() {
		return PersonalizerTestEnvironment::$rest_request;
	}

	function wp_unslash( $value ) {
		if ( is_array( $value ) ) {
			return array_map( __FUNCTION__, $value );
		}
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}

	function wc_get_product( $id ) {
		return PersonalizerTestEnvironment::$products[ $id ] ?? false;
	}

	abstract class WC_Product {
		abstract public function is_type( $type );
		abstract public function is_sold_individually();
		abstract public function get_meta( $key );
		abstract public function update_meta_data( $key, $value );
		abstract public function delete_meta_data( $key );
	}

	abstract class WC_Product_Variation extends WC_Product {
		abstract public function get_parent_id();
	}

	abstract class WC_Order_Item_Product {
		abstract public function get_id();
		abstract public function get_product();
		abstract public function get_product_id();
		abstract public function add_meta_data( $key, $value, $unique = false );
		abstract public function get_meta( $key, $single = true, $context = 'view' );
		abstract public function meta_exists( $key );
		abstract public function update_meta_data( $key, $value );
		abstract public function delete_meta_data( $key );
	}

	abstract class WC_Meta_Data {
		public $id;
		public $value;
		abstract public function get_changes();
	}

	abstract class WP_REST_Request {
		abstract public function get_params();
	}

	class WP_Error {
		private $code;
		private $message;

		public function __construct( $code, $message ) {
			$this->code = $code;
			$this->message = $message;
		}

		public function get_error_code() {
			return $this->code;
		}

		public function get_error_message() {
			return $this->message;
		}
	}

	function is_wp_error( $value ) {
		return $value instanceof WP_Error;
	}
}

namespace Automattic\WooCommerce\StoreApi\Exceptions {
	class RouteException extends \Exception {
		private $error_code;

		public function __construct( $error_code, $message, $http_status ) {
			parent::__construct( $message, $http_status );
			$this->error_code = $error_code;
		}

		public function getErrorCode() {
			return $this->error_code;
		}
	}
}
