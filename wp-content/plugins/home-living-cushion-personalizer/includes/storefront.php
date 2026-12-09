<?php

namespace HomeLiving\CushionPersonalizer;

defined( 'ABSPATH' ) || exit;

const PREVIEW_NAMESPACE = 'home-living-cushion-personalizer/v1';
const PREVIEW_ROUTE     = '/initials-preview';

function register_initials_preview_route() {
	register_rest_route(
		PREVIEW_NAMESPACE,
		PREVIEW_ROUTE,
		array(
			'methods'             => \WP_REST_Server::CREATABLE,
			'permission_callback' => '__return_true',
			'callback'            => __NAMESPACE__ . '\get_initials_preview',
			'args'                => array(
				'initials' => array(
					'type'     => 'string',
					'required' => true,
				),
			),
		)
	);
}
add_action( 'rest_api_init', __NAMESPACE__ . '\register_initials_preview_route' );

function get_initials_preview( \WP_REST_Request $request ): array {
	return array( 'initials' => normalize_initials( $request->get_param( 'initials' ) ) );
}

function is_personalized_product_page( $product ): bool {
	return is_product()
		&& $product instanceof \WC_Product
		&& get_queried_object_id() === $product->get_id()
		&& initials_enabled( $product )
		&& unicode_available();
}

function enqueue_storefront_assets() {
	if ( ! is_product() || ! is_personalized_product_page( wc_get_product( get_queried_object_id() ) ) ) {
		return;
	}

	wp_enqueue_style( HANDLE, plugins_url( 'assets/storefront-preview.css', PLUGIN_FILE ), array(), VERSION );

	$validation_module = HANDLE . '/initials-validation';
	wp_register_script_module( $validation_module, plugins_url( 'assets/initials-validation.js', PLUGIN_FILE ), array(), VERSION );
	wp_enqueue_script_module( HANDLE, plugins_url( 'assets/storefront-preview.js', PLUGIN_FILE ), array( $validation_module ), VERSION );
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_storefront_assets' );

function render_initials_field() {
	?>
	<div class="hlcp-field" data-hlcp-fields data-hlcp-preview-url="<?php echo esc_url( rest_url( PREVIEW_NAMESPACE . PREVIEW_ROUTE ) ); ?>">
		<div class="is-layout-flex">
			<div>
				<div><label for="hlcp-initials"><?php esc_html_e( 'Initials (optional)', 'home-living-cushion-personalizer' ); ?></label></div>
				<input
					id="hlcp-initials" name="<?php echo esc_attr( FIELD ); ?>" type="text"
					autocomplete="off" autocapitalize="characters" spellcheck="false"
					aria-describedby="hlcp-initials-hint hlcp-initials-error"
					data-hlcp-initials
					data-error="<?php echo esc_attr( invalid_initials_message() ); ?>"
					data-pending="<?php esc_attr_e( 'Checking initials…', 'home-living-cushion-personalizer' ); ?>"
					data-unavailable="<?php esc_attr_e( 'The initials preview is unavailable. You can still add this item to your cart.', 'home-living-cushion-personalizer' ); ?>"
				/>
			</div>
			<div>
				<div><label for="hlcp-initials-color"><?php echo esc_html( initials_color_label() ); ?></label></div>
				<select id="hlcp-initials-color" name="<?php echo esc_attr( COLOR_FIELD ); ?>" data-hlcp-initials-color>
					<?php foreach ( initials_palette() as $id => $color ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>" data-hex="<?php echo esc_attr( $color['hex'] ); ?>" <?php selected( $id, DEFAULT_INITIALS_COLOR ); ?>>
							<?php echo esc_html( $color['name'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<small id="hlcp-initials-hint"><?php esc_html_e( 'Enter 1–3 letters.', 'home-living-cushion-personalizer' ); ?></small>
		<p class="hlcp-error" id="hlcp-initials-error" aria-live="polite" data-hlcp-initials-error></p>
	</div>
	<?php
}

function render_variable_initials_field() {
	global $product;
	if ( is_personalized_product_page( $product ) && $product->is_type( 'variable' ) ) {
		render_initials_field();
	}
}
add_action( 'woocommerce_after_variations_table', __NAMESPACE__ . '\render_variable_initials_field' );

function render_simple_initials_field() {
	global $product;
	if ( is_personalized_product_page( $product ) && $product->is_type( 'simple' ) ) {
		render_initials_field();
	}
}
add_action( 'woocommerce_before_add_to_cart_button', __NAMESPACE__ . '\render_simple_initials_field' );
