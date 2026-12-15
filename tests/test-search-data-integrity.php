<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

Alynt_ES_Loader::load_shared();
Alynt_ES_Loader::load_query();
require_once PLUGIN_PATH . '/includes/class-alynt-es-ajax-handler.php';

class Test_Alynt_ES_Search_Data_Integrity extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wp_parse_args' )->alias(
			static function ( $settings, $defaults ) {
				return array_merge( $defaults, $settings );
			}
		);
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_ajax_requeries_and_applies_changed_saved_page_size(): void {
		$rate_limit_key = 'alynt_es_rl_' . md5( '192.0.2.1' );
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\expect( 'wp_verify_nonce' )->twice()->with( 'fixture', 'alynt_es_nonce' )->andReturn( true );
		Functions\expect( 'is_user_logged_in' )->twice()->andReturn( false );
		Functions\expect( 'is_wp_error' )->twice()->andReturn( false );
		Functions\expect( 'get_option' )->twice()->with( 'alynt_es_settings', array() )->andReturn(
			array( 'results_per_page' => 12 ),
			array( 'results_per_page' => 900 )
		);
		$this->expect_database_lock( 2 );
		$expiry = time() + 55;
		// The rate counter is the only transient AJAX may read or write.
		Functions\expect( 'get_transient' )->twice()->with( $rate_limit_key )->andReturn( false, array( 'count' => 1, 'expires' => $expiry ) );
		Functions\expect( 'set_transient' )->once()->with(
			$rate_limit_key,
			\Mockery::on( static function ( array $counter ): bool {
				return 1 === $counter['count'] && $counter['expires'] >= time() + 59;
			} ),
			60
		)->andReturn( true );
		Functions\expect( 'set_transient' )->once()->with(
			$rate_limit_key,
			array( 'count' => 2, 'expires' => $expiry ),
			\Mockery::on( static function ( int $ttl ): bool {
				return 53 <= $ttl && 55 >= $ttl;
			} )
		)->andReturn( true );
		Functions\expect( 'wp_send_json_success' )->twice()->andReturnUsing(
			static function ( array $payload ) {
				throw new Alynt_ES_Search_Test_Response( $payload );
			}
		);

		$service = \Mockery::mock( Alynt_ES_Search_Query_Service::class );
		$first   = array( 'posts' => array( array( 'id' => 14 ) ), 'total' => 1 );
		$second  = array( 'posts' => array(), 'total' => 0 );
		$service->shouldReceive( 'perform_search' )->once()->with( 'mint', 'general', 1, 12, \Mockery::type( 'array' ) )->andReturn( $first );
		$service->shouldReceive( 'perform_search' )->once()->with( 'mint', 'general', 1, 50, \Mockery::type( 'array' ) )->andReturn( $second );
		$handler = new Alynt_ES_Ajax_Handler( $service );

		$original_post   = $_POST;
		$original_server = $_SERVER;
		try {
			$_POST                  = array( 'query' => 'mint', 'nonce' => 'fixture' );
			$_SERVER['REMOTE_ADDR'] = '192.0.2.1';
			self::assertSame( $first, $this->capture_ajax_response( $handler ) );
			self::assertSame( $second, $this->capture_ajax_response( $handler ) );
		} finally {
			$_POST   = $original_post;
			$_SERVER = $original_server;
		}
	}

	public function test_retired_and_malformed_saved_types_do_not_reach_the_query(): void {
		Functions\expect( 'get_option' )->once()->with( 'alynt_es_settings', array() )->andReturn(
			array( 'post_types' => array( 'retired_type', array( 'page' ) ) )
		);
		Functions\expect( 'get_post_types' )->once()->with( array( 'public' => true ) )->andReturn( array( 'page' => 'page' ) );

		$settings = Alynt_ES_Search_Settings::get_settings();
		$service  = new Alynt_ES_Search_Query_Service( null, null );
		$result   = $service->perform_search( 'mint', 'general', 1, $settings['results_per_page'], $settings );

		self::assertTrue( $result['unavailable'] );
		self::assertSame( array(), $result['posts'] );
	}

	public function test_empty_saved_type_list_stays_empty_and_page_size_is_bounded(): void {
		Functions\expect( 'get_option' )->once()->with( 'alynt_es_settings', array() )->andReturn(
			array( 'post_types' => array(), 'results_per_page' => -5 )
		);
		$settings = Alynt_ES_Search_Settings::get_settings();

		self::assertSame( array(), $settings['post_types'] );
		self::assertSame( 1, $settings['results_per_page'] );
	}

	/**
	 * @dataProvider rejected_search_cases
	 */
	public function test_rejected_searches_do_not_query( $nonce, $nonce_valid, $count, $code, $status ): void {
		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\expect( 'wp_verify_nonce' )->once()->with( is_string( $nonce ) ? $nonce : '', 'alynt_es_nonce' )->andReturn( $nonce_valid );
		Functions\expect( 'set_transient' )->never();

		if ( 'rate_limited' === $code ) {
			$this->expect_database_lock( 1 );
			Functions\expect( 'is_user_logged_in' )->once()->andReturn( false );
			Functions\expect( 'get_transient' )->once()->andReturn( array( 'count' => $count, 'expires' => time() + 30 ) );
		} else {
			Functions\expect( 'get_transient' )->never();
			if ( 'permission_denied' === $code ) {
				Functions\expect( 'is_user_logged_in' )->once()->andReturn( true );
				Functions\expect( 'current_user_can' )->once()->with( 'read' )->andReturn( false );
			} elseif ( 'search_unavailable' === $code ) {
				$this->expect_database_lock( 1, false );
				Functions\expect( 'is_user_logged_in' )->once()->andReturn( false );
				Functions\expect( 'get_option' )->with( Alynt_ES_Diagnostics::ENABLED_OPTION, false )->once()->andReturn( false );
			}
		}

		Functions\expect( 'wp_send_json_success' )->never();
		Functions\expect( 'wp_send_json_error' )->once()->andReturnUsing(
			static function ( array $payload, int $http_status ) {
				throw new Alynt_ES_Search_Test_Response( array( $http_status, $payload['code'] ) );
			}
		);

		$service = \Mockery::mock( Alynt_ES_Search_Query_Service::class );
		$service->shouldNotReceive( 'perform_search' );
		$original_post   = $_POST;
		$original_server = $_SERVER;
		try {
			$_POST = array( 'query' => 'mint' );
			if ( null !== $nonce ) {
				$_POST['nonce'] = $nonce;
			}
			$_SERVER['REMOTE_ADDR'] = '192.0.2.1';
			$response               = $this->capture_ajax_response( new Alynt_ES_Ajax_Handler( $service ) );
			self::assertSame( array( $status, $code ), $response );
		} finally {
			$_POST   = $original_post;
			$_SERVER = $original_server;
		}
	}

	public static function rejected_search_cases(): array {
		return array(
			'missing nonce'       => array( null, false, 0, 'session_expired', 403 ),
			'malformed nonce'     => array( array( 'unexpected' ), false, 0, 'session_expired', 403 ),
			'nonce rejected'      => array( 'fixture-expired', false, 0, 'session_expired', 403 ),
			'account cannot read' => array( 'fixture-valid', 1, 0, 'permission_denied', 403 ),
			'rate limit'          => array( 'fixture-valid', 1, 30, 'rate_limited', 429 ),
			'limiter unavailable' => array( 'fixture-valid', 1, 0, 'search_unavailable', 503 ),
		);
	}

	public function test_invalid_saved_css_falls_back_to_empty(): void {
		Functions\expect( 'get_option' )->once()->with( 'alynt_es_settings', array() )->andReturn(
			array( 'custom_css' => array( 'legacy fixture' ) )
		);

		self::assertSame( '', Alynt_ES_Search_Settings::get_settings()['custom_css'] );
	}

	public function test_shared_search_limits_keep_characters_and_bound_pages(): void {
		$term = str_repeat( 'é', 201 );

		self::assertSame( str_repeat( 'é', 200 ), Alynt_ES_Search_Settings::limit_search_term( ' ' . $term . ' ' ) );
		self::assertSame( 1, Alynt_ES_Search_Settings::limit_search_page( -1 ) );
		self::assertSame( 1000, Alynt_ES_Search_Settings::limit_search_page( 1001 ) );
	}

	private function expect_database_lock( int $count, bool $acquired = true ): void {
		$wpdb          = \Mockery::mock();
		$wpdb->options = 'wp_options';
		$wpdb->shouldReceive( 'prepare' )->with( 'SELECT GET_LOCK(%s, 1)', \Mockery::type( 'string' ) )->times( $count )->andReturn( 'take window lock' );
		$wpdb->shouldReceive( 'get_var' )->with( 'take window lock' )->times( $count )->andReturn( $acquired ? '1' : '0' );

		if ( $acquired ) {
			$wpdb->shouldReceive( 'prepare' )->with( 'SELECT RELEASE_LOCK(%s)', \Mockery::type( 'string' ) )->times( $count )->andReturn( 'release window lock' );
			$wpdb->shouldReceive( 'get_var' )->with( 'release window lock' )->times( $count )->andReturn( '1' );
		}

		$GLOBALS['wpdb'] = $wpdb;
	}

	private function capture_ajax_response( Alynt_ES_Ajax_Handler $handler ): array {
		try {
			$handler->handle_search();
		} catch ( Alynt_ES_Search_Test_Response $response ) {
			return $response->payload;
		}

		self::fail( 'Expected a JSON response.' );
	}
}

class Alynt_ES_Search_Test_Response extends Exception {
	public $payload;

	public function __construct( array $payload ) {
		$this->payload = $payload;
	}
}

