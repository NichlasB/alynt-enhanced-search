<?php
/**
 * Administrator controls for Alynt Enhanced Search diagnostics.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the diagnostics panel on the existing settings screen.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */
class Alynt_ES_Diagnostics_Admin {
	private const CAPABILITY     = 'manage_options';
	private const SETTINGS_GROUP = 'alynt_es_diagnostics';
	private const EXPORT_ACTION  = 'alynt_es_export_diagnostics';
	private const CLEAR_ACTION   = 'alynt_es_clear_diagnostics';

	/**
	 * Registers administrator settings and authenticated request handlers.
	 *
	 * @since 1.3.0
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_' . self::EXPORT_ACTION, array( $this, 'export' ) );
		add_action( 'admin_post_' . self::CLEAR_ACTION, array( $this, 'clear' ) );
	}

	/**
	 * Registers the opt-in setting with the WordPress Settings API.
	 *
	 * @return void
	 * @since 1.3.0
	 */
	public function register_settings(): void {
		register_setting(
			self::SETTINGS_GROUP,
			Alynt_ES_Diagnostics::ENABLED_OPTION,
			array(
				'type'              => 'boolean',
				'default'           => false,
				'sanitize_callback' => static function ( $value ): bool {
					return in_array( $value, array( true, 1, '1' ), true );
				},
			)
		);
	}

	/**
	 * Renders the settings, log viewer, and admin controls.
	 *
	 * @return void
	 * @since 1.3.0
	 */
	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$events         = Alynt_ES_Diagnostics::get_events();
		$enabled        = Alynt_ES_Diagnostics::is_enabled();
		$settings_group = self::SETTINGS_GROUP;
		$export_action  = self::EXPORT_ACTION;
		$clear_action   = self::CLEAR_ACTION;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads a fixed notice code from our post-action redirect.
		$clear_result  = isset( $_GET['alynt_es_clear_result'] ) ? sanitize_key( wp_unslash( $_GET['alynt_es_clear_result'] ) ) : '';
		$clear_notices = array(
			'cleared' => __( 'Diagnostic events cleared.', 'alynt-enhanced-search' ),
			'empty'   => __( 'There were no diagnostic events to clear.', 'alynt-enhanced-search' ),
			'failed'  => __( 'Could not clear the diagnostic events. Please try again.', 'alynt-enhanced-search' ),
		);

		require __DIR__ . '/partials/diagnostics.php';
	}

	/**
	 * Downloads the validated events for this site.
	 *
	 * @return void
	 * @since 1.3.0
	 */
	public function export(): void {
		self::authorize( self::EXPORT_ACTION );

		try {
			$json = wp_json_encode( array( 'events' => Alynt_ES_Diagnostics::get_events() ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		} catch ( Throwable $throwable ) {
			$json = false;
		}

		if ( false === $json || headers_sent() ) {
			wp_die(
				esc_html__( 'Could not download the diagnostic events. Go back and try again.', 'alynt-enhanced-search' ),
				'',
				array(
					'response'  => 500,
					'back_link' => true,
				)
			);
		}

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="alynt-enhanced-search-diagnostics.json"' );
		header( 'X-Content-Type-Options: nosniff' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The response is a JSON attachment.
		echo $json;
		exit;
	}

	/**
	 * Clears the log after explicit confirmation and returns to settings.
	 *
	 * @return void
	 * @since 1.3.0
	 */
	public function clear(): void {
		self::authorize( self::CLEAR_ACTION );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- authorize() verifies the clear action nonce.
		$confirmation = sanitize_text_field( wp_unslash( $_POST['alynt_es_confirm_clear'] ?? '' ) );
		if ( '1' !== $confirmation ) {
			wp_die( esc_html__( 'Confirm that you want to clear the diagnostic events.', 'alynt-enhanced-search' ), '', array( 'response' => 400 ) );
		}

		$result = Alynt_ES_Diagnostics::clear();
		$url    = add_query_arg( 'alynt_es_clear_result', $result, admin_url( 'options-general.php?page=alynt-enhanced-search#alynt-es-diagnostics' ) );
		if ( ! wp_safe_redirect( $url, 303 ) ) {
			wp_die(
				esc_html__( 'Could not return to the diagnostics page. Open Enhanced Search settings to see the current events.', 'alynt-enhanced-search' ),
				'',
				array(
					'response'  => 500,
					'back_link' => true,
				)
			);
		}
		exit;
	}

	/**
	 * Requires an authenticated administrator, POST, and the action nonce.
	 *
	 * @param string $action Action-specific nonce name.
	 * @return void
	 */
	private static function authorize( string $action ): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage search diagnostics.', 'alynt-enhanced-search' ), '', array( 'response' => 403 ) );
		}

		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			wp_die( esc_html__( 'Open Enhanced Search settings and use the diagnostics buttons to try again.', 'alynt-enhanced-search' ), '', array( 'response' => 405 ) );
		}

		check_admin_referer( $action );
	}
}
