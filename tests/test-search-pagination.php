<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

Alynt_ES_Loader::load_query();

class Test_Alynt_ES_Pagination extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( '__' )->returnArg();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * @dataProvider stale_pages
	 */
	public function test_stale_page_offers_only_a_first_page_control( int $page, int $total ): void {
		$controls = ( new Alynt_ES_Pagination_Builder() )->build( $page, 12, $total );

		self::assertCount( 1, $controls );
		self::assertSame( 1, $controls[0]['page'] );
		self::assertSame( 'Back to first page', $controls[0]['text'] );
		self::assertFalse( $controls[0]['current'] );
	}

	public static function stale_pages(): array {
		return array(
			'empty offset'     => array( 2, 0 ),
			'one page remains' => array( 3, 5 ),
			'past last page'   => array( 1000, 25 ),
		);
	}

	public function test_genuine_empty_first_page_has_no_pagination(): void {
		self::assertSame( array(), ( new Alynt_ES_Pagination_Builder() )->build( 1, 12, 0 ) );
	}

	public function test_real_middle_page_preserves_the_surrounding_controls(): void {
		$controls = ( new Alynt_ES_Pagination_Builder() )->build( 2, 12, 25 );

		self::assertSame( array( 1, 1, 2, 3, 3 ), array_column( $controls, 'page' ) );
		self::assertSame( array( 'prev', 'page', 'page', 'page', 'next' ), array_column( $controls, 'type' ) );
		self::assertTrue( $controls[2]['current'] );
		self::assertSame( 'Page 2', $controls[2]['aria_label'] );
	}
}
