<?php
/**
 * Removes Alynt Enhanced Search data when WordPress uninstalls the plugin.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */

// WordPress authorizes deletion before setting this constant, including CLI uninstalls.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) || ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-alynt-es-search-cache-manager.php';
require_once __DIR__ . '/includes/class-alynt-es-diagnostics.php';

/**
 * Deletes an owned option, accepting an already-absent value on retry.
 *
 * @param string   $name       Owned option name.
 * @param int|null $network_id Network for a legacy option, or null for a site option.
 * @return void
 * @throws RuntimeException If the option could not be removed.
 */
function alynt_es_uninstall_delete_option( $name, $network_id = null ) {
	global $wpdb;

	$wpdb->last_error = '';
	$deleted          = null === $network_id ? delete_option( $name ) : delete_network_option( $network_id, $name );
	if ( '' !== $wpdb->last_error ) {
		throw new RuntimeException( 'Could not remove a plugin option.' );
	}
	if ( $deleted ) {
		return;
	}

	$missing = new stdClass();
	$value   = null === $network_id ? get_option( $name, $missing ) : get_network_option( $network_id, $name, $missing );
	if ( $missing !== $value || '' !== $wpdb->last_error ) {
		throw new RuntimeException( 'Could not remove a plugin option.' );
	}
}

/**
 * Removes a known transient and any database rows left by a previous cache backend.
 *
 * @param string $key Owned transient key.
 * @return void
 * @throws RuntimeException If the external cache retains a known transient.
 */
function alynt_es_uninstall_delete_transient( $key ) {
	if ( wp_using_ext_object_cache() && ! delete_transient( $key ) && false !== get_transient( $key ) ) {
		throw new RuntimeException( 'Could not remove a plugin transient.' );
	}

	alynt_es_uninstall_delete_option( '_transient_' . $key );
	alynt_es_uninstall_delete_option( '_transient_timeout_' . $key );
}

/**
 * Discovers database-backed transients in bounded batches.
 *
 * @return void
 * @throws RuntimeException If WordPress could not list the transient rows.
 */
function alynt_es_uninstall_delete_transient_rows() {
	global $wpdb;

	$cursor         = 0;
	$value_prefix   = '_transient_';
	$timeout_prefix = '_transient_timeout_';
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy transient rows have no complete registry.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_id, option_name FROM {$wpdb->options}
				WHERE option_id > %d AND (option_name LIKE %s OR option_name LIKE %s)
				ORDER BY option_id ASC LIMIT 100",
				$cursor,
				$wpdb->esc_like( $value_prefix . 'alynt_es_' ) . '%',
				$wpdb->esc_like( $timeout_prefix . 'alynt_es_' ) . '%'
			)
		);
		if ( '' !== $wpdb->last_error ) {
			throw new RuntimeException( 'Could not list plugin transients.' );
		}

		$row_count = count( $rows );
		$keys      = array();
		foreach ( $rows as $row ) {
			$cursor = (int) $row->option_id;
			$prefix = 0 === strpos( $row->option_name, $timeout_prefix ) ? $timeout_prefix : $value_prefix;
			$key    = substr( $row->option_name, strlen( $prefix ) );
			if ( 1 === preg_match( '/\Aalynt_es_(?:[a-f0-9]{32}|rl_[a-f0-9]{32}|css_draft_[1-9][0-9]*|diagnostics_log)\z/', $key ) ) {
				$keys[ $key ] = true;
			}
		}

		foreach ( array_keys( $keys ) as $key ) {
			alynt_es_uninstall_delete_transient( $key );
		}
	} while ( 100 === $row_count );
}

/**
 * Removes the settings and identified transients for the selected site.
 *
 * @return void
 * @throws RuntimeException If the legacy transient registry cannot be read.
 */
function alynt_es_uninstall_site() {
	global $wpdb;

	$wpdb->last_error = '';
	$cache_keys       = Alynt_ES_Search_Cache_Manager::get_cache_keys();
	if ( '' !== $wpdb->last_error ) {
		throw new RuntimeException( 'Could not read the legacy plugin cache registry.' );
	}

	foreach ( $cache_keys as $key ) {
		alynt_es_uninstall_delete_transient( $key );
	}

	alynt_es_uninstall_delete_transient( Alynt_ES_Diagnostics::LOG_TRANSIENT );
	// Cache-only rate counters and drafts have no registry and expire on their own.
	alynt_es_uninstall_delete_transient_rows();
	alynt_es_uninstall_delete_option( 'alynt_es_settings' );
	alynt_es_uninstall_delete_option( Alynt_ES_Diagnostics::ENABLED_OPTION );
	alynt_es_uninstall_delete_option( Alynt_ES_Search_Cache_Manager::CACHE_KEYS_OPTION );
}

/**
 * Uninstalls data from each site and cleans historical network options.
 *
 * @return void
 * @throws RuntimeException If WordPress could not list the sites or networks.
 */
function alynt_es_uninstall_multisite() {
	global $wpdb;

	$args = array(
		'fields'        => 'ids',
		'number'        => 100,
		'offset'        => 0,
		'orderby'       => 'id',
		'order'         => 'ASC',
		'cache_results' => false,
	);
	do {
		$wpdb->last_error = '';
		$site_ids         = get_sites( $args );
		if ( '' !== $wpdb->last_error ) {
			throw new RuntimeException( 'Could not list sites for plugin cleanup.' );
		}

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			try {
				alynt_es_uninstall_site();
			} finally {
				restore_current_blog();
			}
		}
		$site_count      = count( $site_ids );
		$args['offset'] += $site_count;
	} while ( $args['number'] === $site_count );

	$args['offset'] = 0;
	do {
		$wpdb->last_error = '';
		$network_ids      = get_networks( $args );
		if ( '' !== $wpdb->last_error ) {
			throw new RuntimeException( 'Could not list networks for plugin cleanup.' );
		}

		foreach ( $network_ids as $network_id ) {
			alynt_es_uninstall_delete_option( 'alynt_es_settings', (int) $network_id );
			alynt_es_uninstall_delete_option( Alynt_ES_Search_Cache_Manager::CACHE_KEYS_OPTION, (int) $network_id );
		}
		$network_count   = count( $network_ids );
		$args['offset'] += $network_count;
	} while ( $args['number'] === $network_count );
}

try {
	if ( is_multisite() ) {
		alynt_es_uninstall_multisite();
	} else {
		alynt_es_uninstall_site();
	}
} catch ( Throwable $exception ) {
	wp_die(
		esc_html__( 'Alynt Enhanced Search could not finish removing its data. Check your site storage and retry deleting the plugin.', 'alynt-enhanced-search' ),
		'',
		array( 'response' => 500 )
	);
}
