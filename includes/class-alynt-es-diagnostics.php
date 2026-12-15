<?php
/**
 * Site-local diagnostics for Alynt Enhanced Search.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores a bounded history of known failure events.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */
class Alynt_ES_Diagnostics {
	public const ENABLED_OPTION = 'alynt_es_diagnostics_enabled';
	public const LOG_TRANSIENT  = 'alynt_es_diagnostics_log';
	public const MAX_EVENTS     = 100;
	public const RETENTION_DAYS = 7;

	private const EVENTS = array(
		'search_query_failed'        => array(
			'category' => 'database',
			'level'    => 'error',
		),
		'results_cache_write_failed' => array(
			'category' => 'cache',
			'level'    => 'warning',
		),
		'search_headers_unavailable' => array(
			'category' => 'response',
			'level'    => 'warning',
		),
		'rate_limit_write_failed'    => array(
			'category' => 'cache',
			'level'    => 'warning',
		),
		'cache_registry_failed'      => array(
			'category' => 'cache',
			'level'    => 'warning',
		),
	);

	/**
	 * Determines whether an administrator has enabled recording.
	 *
	 * @return bool Whether recording is enabled.
	 * @since 1.3.0
	 */
	public static function is_enabled(): bool {
		return in_array( get_option( self::ENABLED_OPTION, false ), array( true, 1, '1' ), true );
	}

	/**
	 * Records a known failure. Only the event code and timestamp are stored.
	 *
	 * @param string $code Known event code.
	 * @return void
	 * @since 1.3.0
	 */
	public static function record( string $code ): void {
		if ( ! isset( self::EVENTS[ $code ] ) ) {
			return;
		}

		try {
			$enabled = self::is_enabled();
		} catch ( Throwable $throwable ) {
			return;
		}

		if ( ! $enabled ) {
			return;
		}

		try {
			$now      = time();
			$previous = self::recent_records( $now );
			$events   = $previous;
			array_unshift(
				$events,
				array(
					'timestamp' => $now,
					'code'      => $code,
				)
			);
			$events = array_slice( $events, 0, self::MAX_EVENTS );

			if ( $previous === $events || set_transient( self::LOG_TRANSIENT, $events, self::RETENTION_DAYS * DAY_IN_SECONDS ) ) {
				return;
			}
		} catch ( Throwable $throwable ) {
			self::report_storage_failure();
			return;
		}

		self::report_storage_failure();
	}

	/**
	 * Uses the existing debug log once per request if diagnostic storage fails.
	 */
	private static function report_storage_failure(): void {
		static $reported = false;

		if ( $reported || ! defined( 'WP_DEBUG' ) || ! WP_DEBUG || ! defined( 'WP_DEBUG_LOG' ) || ! WP_DEBUG_LOG ) {
			return;
		}

		$reported = true;
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Fixed fallback message, opt-in and debug-log only.
		error_log( '[Alynt Enhanced Search] Could not store a diagnostic event.' );
	}

	/**
	 * Returns validated events for the viewer and JSON export, newest first.
	 *
	 * @return array Structured, display-ready events.
	 * @since 1.3.0
	 */
	public static function get_events(): array {
		$messages = array(
			'search_query_failed'        => __( 'WordPress could not complete a search query.', 'alynt-enhanced-search' ),
			'results_cache_write_failed' => __( 'Search results could not be cached.', 'alynt-enhanced-search' ),
			'search_headers_unavailable' => __( 'The search page could not send cache-control headers because output had already started.', 'alynt-enhanced-search' ),
			'rate_limit_write_failed'    => __( 'The search request count could not be updated.', 'alynt-enhanced-search' ),
			'cache_registry_failed'      => __( 'Cached search results could not be registered for cleanup.', 'alynt-enhanced-search' ),
		);

		return array_map(
			static function ( array $record ) use ( $messages ): array {
				$code = $record['code'];

				return array(
					'timestamp' => gmdate( 'c', $record['timestamp'] ),
					'code'      => $code,
					'category'  => self::EVENTS[ $code ]['category'],
					'level'     => self::EVENTS[ $code ]['level'],
					'message'   => $messages[ $code ],
				);
			},
			self::recent_records( time() )
		);
	}

	/**
	 * Clears the diagnostic log for the current site.
	 *
	 * @return string Whether the log was cleared, empty, or could not be cleared.
	 * @since 1.3.0
	 */
	public static function clear(): string {
		try {
			if ( false === get_transient( self::LOG_TRANSIENT ) ) {
				return 'empty';
			}

			return delete_transient( self::LOG_TRANSIENT ) || false === get_transient( self::LOG_TRANSIENT ) ? 'cleared' : 'failed';
		} catch ( Throwable $throwable ) {
			return 'failed';
		}
	}

	/**
	 * Removes expired entries and projects stored data onto allowed fields.
	 *
	 * @param int $now Current Unix timestamp.
	 * @return array Recent event codes and timestamps.
	 */
	private static function recent_records( int $now ): array {
		$cutoff = $now - self::RETENTION_DAYS * DAY_IN_SECONDS;
		$events = array();

		foreach ( (array) get_transient( self::LOG_TRANSIENT ) as $record ) {
			if ( ! is_array( $record ) || ! isset( $record['code'], $record['timestamp'] ) ) {
				continue;
			}

			$code      = $record['code'];
			$timestamp = $record['timestamp'];

			if ( ! is_string( $code ) || ! isset( self::EVENTS[ $code ] ) || ! is_int( $timestamp ) || $timestamp <= $cutoff || $timestamp > $now ) {
				continue;
			}

			$events[] = array(
				'timestamp' => $timestamp,
				'code'      => $code,
			);

			if ( count( $events ) >= self::MAX_EVENTS ) {
				break;
			}
		}

		return $events;
	}
}
