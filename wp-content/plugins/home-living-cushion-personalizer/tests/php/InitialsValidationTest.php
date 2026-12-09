<?php

use PHPUnit\Framework\TestCase;
use function HomeLiving\CushionPersonalizer\normalize_initials;

defined( 'ABSPATH' ) || exit;

final class InitialsValidationTest extends TestCase {
	/**
	 * @dataProvider initials_cases
	 */
	public function test_normalizes_initials( $input, ?string $expected ): void {
		self::assertSame( $expected, normalize_initials( $input ) );
	}

	public static function initials_cases(): iterable {
		$fixture = file_get_contents( dirname( __DIR__ ) . '/initials-cases.json' );
		foreach ( json_decode( $fixture, true, 512, JSON_THROW_ON_ERROR ) as $case ) {
			yield json_encode( $case['input'], JSON_UNESCAPED_UNICODE ) => array( $case['input'], $case['expected'] );
		}

		yield 'array' => array( array( 'AB' ), null );
		yield 'integer' => array( 12, null );
		yield 'null' => array( null, null );
		yield 'malformed UTF-8' => array( "\xFF", null );
	}
}
