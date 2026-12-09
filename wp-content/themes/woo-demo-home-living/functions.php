<?php

function woo_demo_home_living_enqueue_styles() {
	$stylesheet = '/storefront.css';
	wp_enqueue_style(
		'woo-demo-home-living',
		get_stylesheet_directory_uri() . $stylesheet,
		array(),
		filemtime( get_stylesheet_directory() . $stylesheet )
	);
}
add_action( 'wp_enqueue_scripts', 'woo_demo_home_living_enqueue_styles' );

function woo_demo_home_living_category_url( string $slug ): string {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return '';
	}

	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $term ) {
		return '';
	}

	$url = get_term_link( $term );
	return is_wp_error( $url ) ? '' : $url;
}

function woo_demo_home_living_render_category_heading( string $title, string $url ): void {
	if ( $url ) {
		printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $title ) );
		return;
	}

	echo esc_html( $title );
}
