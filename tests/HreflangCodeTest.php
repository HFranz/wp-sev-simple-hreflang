<?php

declare( strict_types=1 );

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HreflangCodeTest extends TestCase {

	public static function validCodes(): array {
		return array(
			'language only'               => array( 'de', 'de' ),
			'language and region'         => array( 'de-AT', 'de-AT' ),
			'x-default'                   => array( 'x-default', 'x-default' ),
			'x-default in uppercase'      => array( 'X-Default', 'x-default' ),
			'language and script'         => array( 'zh-Hant', 'zh-Hant' ),
			'language, script and region' => array( 'zh-hant-tw', 'zh-Hant-TW' ),
			'wrong casing'                => array( 'EN-us', 'en-US' ),
			'WordPress locale format'     => array( 'en_US', 'en-US' ),
			'surrounding whitespace'      => array( '  fr-CA ', 'fr-CA' ),
		);
	}

	#[DataProvider( 'validCodes' )]
	public function test_normalizes_valid_codes( string $input, string $expected ): void {
		$this->assertSame( $expected, sevmatic_hreflang_normalize_code( $input ) );
	}

	public static function invalidCodes(): array {
		return array(
			'empty'                      => array( '' ),
			'language name'              => array( 'english' ),
			'unknown language'           => array( 'xx' ),
			'UK instead of GB'           => array( 'en-UK' ),
			'region only'                => array( 'US' ),
			'unknown script'             => array( 'zh-Abcd' ),
			'too many parts'             => array( 'de-DE-AT' ),
			'UN M.49 region'             => array( 'es-419' ),
			'trailing separator'         => array( 'de-' ),
			'three-letter language code' => array( 'deu' ),
		);
	}

	#[DataProvider( 'invalidCodes' )]
	public function test_rejects_invalid_codes( string $input ): void {
		$this->assertNull( sevmatic_hreflang_normalize_code( $input ) );
	}

	public function test_sanitize_rows_normalizes_valid_codes_and_keeps_invalid_ones_as_entered(): void {
		$this->assertSame(
			array(
				array( 'hreflang' => 'en-US', 'href' => 'https://example.com/en/' ),
				array( 'hreflang' => 'en-UK', 'href' => 'https://example.com/uk/' ),
			),
			sevmatic_hreflang_sanitize_rows(
				array(
					array( 'hreflang' => 'en_us', 'href' => 'https://example.com/en/' ),
					array( 'hreflang' => 'en-UK', 'href' => 'https://example.com/uk/' ),
					array( 'hreflang' => 'fr', 'href' => '' ),
					'not a row',
				)
			)
		);
	}

	public function test_sanitize_rows_returns_an_empty_array_for_non_array_input(): void {
		$this->assertSame( array(), sevmatic_hreflang_sanitize_rows( 'garbage' ) );
	}

	public static function siteLanguages(): array {
		return array(
			'plain locale'          => array( 'de-DE', 'de-DE' ),
			'formal variant'        => array( 'de-DE-formal', 'de-DE' ),
			'informal variant'      => array( 'de-CH-informal', 'de-CH' ),
			'language only'         => array( 'fi', 'fi' ),
			'nothing valid at all'  => array( 'tlh', 'tlh' ),
		);
	}

	#[DataProvider( 'siteLanguages' )]
	public function test_site_language_drops_locale_variants( string $bloginfo, string $expected ): void {
		Fixtures::reset();
		Fixtures::$bloginfo['language'] = $bloginfo;

		$this->assertSame( $expected, sevmatic_hreflang_site_language() );
	}
}
