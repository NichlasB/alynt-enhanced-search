<?php
/**
 * Access checks shared by the public search entry points.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks search permissions and reserves capacity before running a query.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */
class Alynt_ES_Search_Access {
	private const REQUEST_LIMIT  = 30;
	private const WINDOW_SECONDS = 60;

	/**
	 * Authorizes a search and reserves a slot for a nonempty query.
	 *
	 * @param bool $has_query Whether the request has a search term.
	 * @return WP_Error|null Rejection or null when authorized.
	 */
	public static function authorize( bool $has_query ): ?WP_Error {
		if ( is_user_logged_in() && ! current_user_can( 'read' ) ) {
			return new WP_Error(
				'permission_denied',
				__( 'Your account cannot use this search. Contact the site administrator if you need access.', 'alynt-enhanced-search' ),
				array( 'status' => 403 )
			);
		}

		if ( ! $has_query ) {
			return null;
		}

		try {
			$retry_after = self::reserve_slot();
		} catch ( Throwable $exception ) {
			$retry_after = null;
		}

		if ( null === $retry_after ) {
			Alynt_ES_Diagnostics::record( 'rate_limit_write_failed' );
			return new WP_Error(
				'search_unavailable',
				__( 'We could not load search results. Please try again.', 'alynt-enhanced-search' ),
				array( 'status' => 503 )
			);
		}

		if ( $retry_after > 0 ) {
			return new WP_Error(
				'rate_limited',
				__( 'Too many searches. Wait up to a minute, then submit your search again.', 'alynt-enhanced-search' ),
				array(
					'status'      => 429,
					'retry_after' => $retry_after,
				)
			);
		}

		return null;
	}

	/**
	 * Sends the retry interval when the response headers are still available.
	 *
	 * @param WP_Error $error Search rejection.
	 * @return void
	 */
	public static function send_retry_after( WP_Error $error ): void {
		$data = $error->get_error_data();

		if ( isset( $data['retry_after'] ) && ! headers_sent() ) {
			header( 'Retry-After: ' . (int) $data['retry_after'] );
		}
	}

	/**
	 * Reserves a slot under a database advisory lock shared by PHP workers.
	 *
	 * @return int|null Zero on admission, seconds until reset, or null on storage failure.
	 */
	private static function reserve_slot(): ?int {
		global $wpdb;

		$remote_address = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: '';
		$validated_ip   = filter_var( $remote_address, FILTER_VALIDATE_IP );
		$key            = 'alynt_es_rl_' . md5( false === $validated_ip ? 'unknown' : inet_ntop( inet_pton( $validated_ip ) ) );
		$lock           = hash( 'sha256', DB_NAME . '|' . $wpdb->options . '|' . $key );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Transient reads and writes must be serialized across workers.
		$acquired = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 1)', $lock ) );
		if ( 1 !== (int) $acquired ) {
			return null;
		}

		try {
			$counter = get_transient( $key );
			$now     = time();
			if ( ! is_array( $counter ) || ! isset( $counter['count'], $counter['expires'] )
				|| ! is_int( $counter['count'] ) || $counter['count'] < 0
				|| ! is_int( $counter['expires'] ) || $counter['expires'] <= $now
				|| $counter['expires'] > $now + self::WINDOW_SECONDS ) {
				$counter = array(
					'count'   => 0,
					'expires' => $now + self::WINDOW_SECONDS,
				);
			}

			$remaining = $counter['expires'] - $now;
			if ( $counter['count'] >= self::REQUEST_LIMIT ) {
				return $remaining;
			}

			++$counter['count'];

			return set_transient( $key, $counter, $remaining ) ? 0 : null;
		} finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Release the lock on the same connection that took it.
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}
}
