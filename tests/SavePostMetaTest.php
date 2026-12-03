<?php

declare( strict_types=1 );

use PHPUnit\Framework\TestCase;

final class SavePostMetaTest extends TestCase {

	protected function setUp(): void {
		Fixtures::reset();
		$_POST = array();

		Fixtures::$existingPostTypes[]                       = 'product';
		Fixtures::$filters['sev_simple_hreflang_post_types'] = array( 'post', 'page', 'product' );
		Fixtures::$postTypes[3]                              = 'product';
		Fixtures::$currentUserCapabilities['edit_post']      = true;
		$_POST['sevmatic_hreflang_post_nonce']               = 'anything';
		$_POST['sevmatic_hreflang']                          = array( array( 'hreflang' => 'en_us', 'href' => 'https://example.com/en/shirt/' ) );
	}

	protected function tearDown(): void {
		$_POST = array();
	}

	public function test_saves_normalized_rows_from_the_classic_meta_box(): void {
		sevmatic_hreflang_save_post_meta( 3 );

		$this->assertSame(
			array( array( 'hreflang' => 'en-US', 'href' => 'https://example.com/en/shirt/' ) ),
			Fixtures::$postMeta[3]['hreflang_alternates']
		);
	}

	public function test_does_nothing_without_the_meta_box_nonce(): void {
		// Block editor saves go through the REST API and never carry the nonce.
		unset( $_POST['sevmatic_hreflang_post_nonce'] );

		sevmatic_hreflang_save_post_meta( 3 );

		$this->assertArrayNotHasKey( 3, Fixtures::$postMeta );
	}

	public function test_does_nothing_for_a_post_type_that_is_not_enabled(): void {
		Fixtures::$filters['sev_simple_hreflang_post_types'] = array( 'post', 'page' );

		sevmatic_hreflang_save_post_meta( 3 );

		$this->assertArrayNotHasKey( 3, Fixtures::$postMeta );
	}

	public function test_does_nothing_without_the_edit_post_capability(): void {
		Fixtures::$currentUserCapabilities['edit_post'] = false;

		sevmatic_hreflang_save_post_meta( 3 );

		$this->assertArrayNotHasKey( 3, Fixtures::$postMeta );
	}

	public function test_deletes_the_meta_when_every_row_was_removed(): void {
		Fixtures::$postMeta[3]['hreflang_alternates'] = array( array( 'hreflang' => 'en', 'href' => 'https://example.com/en/' ) );
		unset( $_POST['sevmatic_hreflang'] );

		sevmatic_hreflang_save_post_meta( 3 );

		$this->assertArrayNotHasKey( 'hreflang_alternates', Fixtures::$postMeta[3] );
	}
}
