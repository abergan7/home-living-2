<?php

namespace HomeLiving\CushionPersonalizer;

defined( 'ABSPATH' ) || exit;

const INITIALS_COLOR_DARK_BROWN = 'dark-brown';
const INITIALS_COLOR_IVORY      = 'ivory';

const DEFAULT_INITIALS_COLOR       = INITIALS_COLOR_DARK_BROWN;
const CART_INITIALS_COLOR_FALLBACK = INITIALS_COLOR_DARK_BROWN;
const INITIALS_MAX_BYTES           = 128;

function initials_palette(): array {
	return array(
		INITIALS_COLOR_DARK_BROWN => array(
			'name' => __( 'Dark Brown', 'home-living-cushion-personalizer' ),
			'hex'  => '#271d17',
		),
		INITIALS_COLOR_IVORY      => array(
			'name' => __( 'Ivory', 'home-living-cushion-personalizer' ),
			'hex'  => '#f5efe4',
		),
	);
}

function initials_color_label(): string {
	return __( 'Initials color', 'home-living-cushion-personalizer' );
}

function validate_personalization( array $params ) {
	$initials = normalize_initials( $params[ FIELD ] ?? '' );
	if ( null === $initials ) {
		return new \WP_Error( 'home_living_invalid_initials', invalid_initials_message() );
	}

	if ( '' === $initials ) {
		return array();
	}

	$color = array_key_exists( COLOR_FIELD, $params ) ? $params[ COLOR_FIELD ] : DEFAULT_INITIALS_COLOR;
	if ( ! is_string( $color ) || ! isset( initials_palette()[ $color ] ) ) {
		return new \WP_Error(
			'home_living_invalid_initials_color',
			__( 'Choose an available initials color.', 'home-living-cushion-personalizer' )
		);
	}

	return personalization_cart_data( $initials, $color );
}

function personalization_cart_data( string $initials, string $color ): array {
	$data = array( FIELD => $initials );
	if ( CART_INITIALS_COLOR_FALLBACK !== $color ) {
		$data[ COLOR_FIELD ] = $color;
	}

	return $data;
}

function unicode_available(): bool {
	return class_exists( \Normalizer::class ) && function_exists( 'mb_strtoupper' );
}

function normalize_initials( $value ): ?string {
	if ( ! is_string( $value ) ) {
		return null;
	}

	$value = preg_replace( '/\A[\p{Z}\x09-\x0D\x{0085}]+|[\p{Z}\x09-\x0D\x{0085}]+\z/u', '', $value );
	if ( null === $value || '' === $value ) {
		return $value;
	}

	if ( strlen( $value ) > INITIALS_MAX_BYTES || ! unicode_available() ) {
		return null;
	}

	$value = \Normalizer::normalize( $value, \Normalizer::FORM_C );

	$letter = '(?!\x{2139})\p{L}(?:(?![\x{180B}-\x{180D}\x{180F}\x{FE00}-\x{FE0F}\x{E0100}-\x{E01EF}])[\p{Mn}\p{Mc}])*';
	if ( false === $value || 1 !== preg_match( '/\A(?:' . $letter . '){1,3}\z/u', $value ) ) {
		return null;
	}

	$uppercase = \Normalizer::normalize( mb_strtoupper( $value, 'UTF-8' ), \Normalizer::FORM_C );
	return false === $uppercase || strlen( $uppercase ) > INITIALS_MAX_BYTES ? null : $uppercase;
}

function invalid_initials_message(): string {
	return __( 'Enter 1–3 letters for your initials, without spaces, numbers, or symbols.', 'home-living-cushion-personalizer' );
}
