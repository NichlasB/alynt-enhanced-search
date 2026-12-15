<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class Test_Alynt_ES_Startup extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_frontend_startup_registers_callable_search_shortcodes(): void {
		Functions\when( 'wp_doing_ajax' )->justReturn( false );
		Functions\when( 'is_admin' )->justReturn( false );
		$registered = array();
		Functions\expect( 'add_shortcode' )->twice()->andReturnUsing(
			static function ( string $name, callable $callback ) use ( &$registered ): void {
				$registered[ $name ] = $callback;
			}
		);

		( new Alynt_Enhanced_Search() )->init();

		self::assertArrayHasKey( 'alynt_es_search', $registered );
		self::assertArrayHasKey( 'alynt_es_results', $registered );
		self::assertSame( 'render_shortcode', $registered['alynt_es_search'][1] );
		self::assertSame( 'render_results_shortcode', $registered['alynt_es_results'][1] );
	}
}
