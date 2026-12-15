<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

Alynt_ES_Loader::load_shared();
Alynt_ES_Loader::load_frontend();
Alynt_ES_Loader::load_admin();

class Test_Alynt_ES_Custom_CSS extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wp_strip_all_tags' )->alias( 'strip_tags' );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * @dataProvider stylesheets
	 */
	public function test_stylesheet_policy( $submitted, string $reason ): void {
		self::assertSame(
			array(
				'css'    => '' === $reason ? $submitted : '',
				'reason' => $reason,
			),
			Alynt_ES_Custom_CSS::validate( $submitted )
		);
	}

	public static function stylesheets(): array {
		return array(
			'empty'          => array( '', '' ),
			'layout'         => array( '@media (min-width: 20rem) { .card { display: grid; color: var(--ink); } }', '' ),
			'local image'    => array( '.card { background: url("/wp-content/uploads/card.png"); }', '' ),
			'local fragment' => array( '.card { filter: url(#mask); }', '' ),
			'quoted label'   => array( '.card::after { content: "Remember the url() setting"; }', '' ),
			'remote image'   => array( '.card { background: url("https://assets.example.invalid/card.png"); }', 'unsafe' ),
			'import'         => array( '@import "theme.css";', 'unsafe' ),
			'oversize'       => array( str_repeat( 'é', 10001 ), 'too_long' ),
			'old array'      => array( array( 'not CSS text' ), 'invalid' ),
		);
	}

	public function test_rejected_save_keeps_existing_css_and_the_admin_draft(): void {
		$valid   = '.card { color: #333; }';
		$invalid = '.card { background: url("https://assets.example.invalid/card.png"); }';

		Functions\when( '__' )->returnArg();
		Functions\when( 'esc_html' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\expect( 'get_post_types' )->once()->andReturn( array( 'post' => 'post' ) );
		Functions\expect( 'get_current_user_id' )->once()->andReturn( 7 );
		Functions\expect( 'current_user_can' )->once()->with( 'manage_options' )->andReturn( true );
		Functions\expect( 'set_transient' )->once()->with( 'alynt_es_css_draft_7', array( 'css' => $invalid, 'reason' => 'unsafe' ), 300 )->andReturn( true );
		Functions\expect( 'add_settings_error' )->once()->with( 'alynt_es_settings', 'alynt_es_custom_css_unsafe', \Mockery::type( 'string' ) );
		Functions\expect( 'get_option' )->once()->with( 'alynt_es_settings', array() )->andReturn( array( 'custom_css' => $valid ) );
		Functions\when( 'wp_parse_args' )->alias(
			static function ( array $settings, array $defaults ): array {
				return array_replace( $defaults, $settings );
			}
		);

		$sanitizer = new Alynt_ES_Admin_Settings_Sanitizer();
		$saved     = $sanitizer->sanitize_settings( array( 'post_types' => array( 'post' ), 'custom_css' => $invalid ) );
		self::assertSame( $valid, $saved['custom_css'] );
	}

	/**
	 * @dataProvider legacy_stylesheets
	 */
	public function test_old_invalid_styles_stay_out_of_rendered_css( string $stored ): void {
		Functions\when( 'wp_parse_args' )->alias(
			static function ( array $settings, array $defaults ): array {
				return array_replace( $defaults, $settings );
			}
		);
		Functions\when( 'wp_style_is' )->justReturn( true );
		Functions\when( 'is_search' )->justReturn( true );
		Functions\when( 'sanitize_hex_color' )->alias(
			static function ( string $color ): ?string {
				return preg_match( '/^#[\da-f]{3}(?:[\da-f]{3})?$/i', $color ) ? $color : null;
			}
		);
		// The old renderer passes its colors through WordPress's attribute escaper.
		Functions\when( 'esc_attr' )->returnArg();
		Functions\expect( 'get_option' )->once()->with( 'alynt_es_settings', array() )->andReturn( array( 'custom_css' => $stored ) );
		$rendered = '';
		Functions\expect( 'wp_add_inline_style' )->once()->andReturnUsing(
			static function ( string $handle, string $css ) use ( &$rendered ): void {
				$rendered = $css;
			}
		);
		( new Alynt_ES_Search_Style_Manager() )->enqueue_dynamic_styles();

		self::assertStringContainsString( '.alynt-es-search-page { background-color: #ffffff', $rendered );
		self::assertStringNotContainsString( '.legacy-card', $rendered );
	}

	public static function legacy_stylesheets(): array {
		return array(
			'legacy external reference' => array( '.legacy-card { background: url("https://assets.example.invalid/card.png"); }' ),
			'legacy oversized style'    => array( '.legacy-card { color: #333; }' . str_repeat( ' ', 10001 ) . '.legacy-detail { display: grid; }' ),
		);
	}
}
