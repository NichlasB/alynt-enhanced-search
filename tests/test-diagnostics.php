<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

require_once PLUGIN_PATH . '/includes/class-alynt-es-diagnostics.php';
require_once PLUGIN_PATH . '/admin/class-alynt-es-diagnostics-admin.php';

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

class Test_Alynt_ES_Diagnostics extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( '__' )->alias( static function ( $message ) {
			return $message;
		} );
		Functions\when( 'esc_html__' )->alias( static function ( $message ) {
			return $message;
		} );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_disabled_logger_does_not_read_or_write_the_log(): void {
		Functions\expect( 'get_option' )->twice()->with( Alynt_ES_Diagnostics::ENABLED_OPTION, false )->andReturn( false );
		self::assertFalse( Alynt_ES_Diagnostics::is_enabled() );
		Functions\expect( 'get_transient' )->never();
		Functions\expect( 'set_transient' )->never();

		Alynt_ES_Diagnostics::record( 'search_query_failed' );
	}

	public function test_recording_bounds_the_log_and_discards_expired_or_unknown_entries(): void {
		$now      = time();
		$recent   = array( 'timestamp' => $now - 60, 'code' => 'search_query_failed', 'details' => 'private input' );
		$expired  = array( 'timestamp' => $now - 8 * DAY_IN_SECONDS, 'code' => 'search_query_failed' );
		$unknown  = array( 'timestamp' => $now - 10, 'code' => 'private input' );
		$previous = array_merge( array( $expired, $unknown ), array_fill( 0, 100, $recent ) );
		$saved    = array();

		Functions\expect( 'get_option' )->once()->with( Alynt_ES_Diagnostics::ENABLED_OPTION, false )->andReturn( '1' );
		Functions\expect( 'get_transient' )->once()->with( Alynt_ES_Diagnostics::LOG_TRANSIENT )->andReturn( $previous );
		Functions\expect( 'set_transient' )->once()->andReturnUsing(
			function ( $key, $value, $ttl ) use ( &$saved ) {
				self::assertSame( Alynt_ES_Diagnostics::LOG_TRANSIENT, $key );
				self::assertSame( 7 * DAY_IN_SECONDS, $ttl );
				$saved = $value;
				return true;
			}
		);

		Alynt_ES_Diagnostics::record( 'results_cache_write_failed' );

		self::assertCount( 100, $saved );
		self::assertSame( 'results_cache_write_failed', $saved[0]['code'] );
		self::assertSame( array( 'timestamp' => $now - 60, 'code' => 'search_query_failed' ), $saved[99] );
		self::assertStringNotContainsString( 'private input', json_encode( $saved ) );
	}

	public function test_viewer_and_export_data_only_expose_known_event_fields(): void {
		$timestamp = time() - 60;
		Functions\expect( 'get_transient' )->once()->with( Alynt_ES_Diagnostics::LOG_TRANSIENT )->andReturn(
			array(
				array( 'timestamp' => $timestamp, 'code' => 'search_headers_unavailable', 'query' => 'private input' ),
				array( 'timestamp' => $timestamp - 7 * DAY_IN_SECONDS, 'code' => 'search_query_failed' ),
				array( 'timestamp' => $timestamp, 'code' => 'unexpected' ),
			)
		);

		$events = Alynt_ES_Diagnostics::get_events();

		self::assertCount( 1, $events );
		self::assertSame( 'warning', $events[0]['level'] );
		self::assertSame( 'response', $events[0]['category'] );
		self::assertSame( gmdate( 'c', $timestamp ), $events[0]['timestamp'] );
		self::assertStringNotContainsString( 'private input', json_encode( $events ) );
	}

	public function test_ineligible_viewer_receives_no_diagnostics_panel(): void {
		Functions\expect( 'current_user_can' )->once()->with( 'manage_options' )->andReturn( false );
		Functions\expect( 'get_transient' )->never();

		$this->expectOutputString( '' );
		( new Alynt_ES_Diagnostics_Admin() )->render();
	}

	public function test_ineligible_export_is_rejected_before_accessing_the_log(): void {
		Functions\expect( 'current_user_can' )->once()->with( 'manage_options' )->andReturn( false );
		Functions\expect( 'check_admin_referer' )->never();
		Functions\expect( 'get_transient' )->never();
		$this->expect_wordpress_error( 403 );

		( new Alynt_ES_Diagnostics_Admin() )->export();
	}

	public function test_clear_requires_confirmation_after_nonce_validation(): void {
		$method       = $_SERVER['REQUEST_METHOD'] ?? null;
		$confirmation = $_POST['alynt_es_confirm_clear'] ?? null;
		$_SERVER['REQUEST_METHOD'] = 'POST';
		unset( $_POST['alynt_es_confirm_clear'] );

		Functions\expect( 'current_user_can' )->once()->with( 'manage_options' )->andReturn( true );
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\expect( 'check_admin_referer' )->once()->with( 'alynt_es_clear_diagnostics' );
		Functions\expect( 'delete_transient' )->never();
		$this->expect_wordpress_error( 400 );

		try {
			( new Alynt_ES_Diagnostics_Admin() )->clear();
		} finally {
			if ( null === $method ) {
				unset( $_SERVER['REQUEST_METHOD'] );
			} else {
				$_SERVER['REQUEST_METHOD'] = $method;
			}

			if ( null !== $confirmation ) {
				$_POST['alynt_es_confirm_clear'] = $confirmation;
			}
		}
	}

	private function expect_wordpress_error( int $status ): void {
		Functions\expect( 'wp_die' )->once()->andReturnUsing(
			static function ( $message, $title, $args ): void {
				throw new RuntimeException( 'WordPress response ' . $args['response'] );
			}
		);
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'WordPress response ' . $status );
	}
}
