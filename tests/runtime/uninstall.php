<?php
/**
 * Exercises core uninstall with single-site and multisite scratch databases.
 *
 * The disposable core directory must contain a .alynt-es-test marker. Set
 * ALYNT_EDGE_TEST_ROOT and ALYNT_EDGE_TEST_PORT as for search.php. Create empty
 * edge_review and edge_network databases on the isolated loopback instance,
 * and copy the plugin into the scratch WordPress plugins directory.
 *
 * Run setup-single, cache, setup-network, seed-network, failure, network,
 * and repeat as separate CLI processes. Run cache against an independent
 * database from the multisite scenarios.
 */
$root = getenv( 'ALYNT_EDGE_TEST_ROOT' );
$port = filter_var( getenv( 'ALYNT_EDGE_TEST_PORT' ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1024, 'max_range' => 65535 ) ) );
$mode = $argv[1] ?? '';
$modes = array( 'setup-single', 'cache', 'setup-network', 'seed-network', 'failure', 'network', 'repeat' );
if ( 'cli' !== PHP_SAPI || ! $root || ! $port || ! is_file( $root . '/.alynt-es-test' ) || ! in_array( $mode, $modes, true ) ) {
	throw new RuntimeException( 'This test requires a marked disposable WordPress directory and a scratch database.' );
}

$single = in_array( $mode, array( 'setup-single', 'cache' ), true );
$setup  = in_array( $mode, array( 'setup-single', 'setup-network' ), true );
define( 'DB_NAME', $single ? 'edge_review' : 'edge_network' );
define( 'DB_USER', 'root' );
define( 'DB_PASSWORD', '' );
define( 'DB_HOST', '127.0.0.1:' . $port );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'WP_HOME', 'http://search.example.invalid' );
define( 'WP_SITEURL', WP_HOME );
define( 'WP_DEFAULT_THEME', 'edge-test' );
define( 'ABSPATH', $root . '/wordpress/' );
$table_prefix = 'wp_';

$_SERVER['HTTP_HOST']   = 'search.example.invalid';
$_SERVER['REQUEST_URI'] = '/';
if ( $setup ) {
	define( 'WP_INSTALLING', true );
} elseif ( ! $single ) {
	define( 'MULTISITE', true );
	define( 'SUBDOMAIN_INSTALL', false );
	define( 'DOMAIN_CURRENT_SITE', $_SERVER['HTTP_HOST'] );
	define( 'PATH_CURRENT_SITE', '/' );
	define( 'SITE_ID_CURRENT_SITE', 1 );
	define( 'BLOG_ID_CURRENT_SITE', 1 );
}
require ABSPATH . 'wp-settings.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

function alynt_es_uninstall_assert( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}

function alynt_es_uninstall_seed_site(): void {
	update_option( 'alynt_es_settings', array( 'results_per_page' => 2 ) );
	update_option( 'alynt_es_diagnostics_enabled', true );
	update_option( 'alynt_es_cache_keys', array( 'alynt_es_' . str_repeat( 'a', 32 ), 'unrelated' ) );
	set_transient( 'alynt_es_diagnostics_log', array( 'synthetic event' ), 300 );
	set_transient( 'alynt_es_css_draft_10', array( 'css' => 'synthetic draft' ), 300 );
	set_transient( 'alynt_es_rl_' . str_repeat( 'b', 32 ), 1, 60 );
	set_transient( 'unrelated', 'keep', 300 );
	update_option( '_transient_timeout_alynt_es_css_draft_11', time() + 300 );
	update_option( '_transient_alynt_es_extra', 'keep' );
}

function alynt_es_uninstall_expect_clean_site(): void {
	foreach ( array( 'alynt_es_settings', 'alynt_es_diagnostics_enabled', 'alynt_es_cache_keys' ) as $option ) {
		alynt_es_uninstall_assert( 'missing' === get_option( $option, 'missing' ), "Option was retained: $option" );
	}

	$keys = array( 'alynt_es_diagnostics_log', 'alynt_es_css_draft_10', 'alynt_es_css_draft_11', 'alynt_es_rl_' . str_repeat( 'b', 32 ) );
	foreach ( $keys as $key ) {
		alynt_es_uninstall_assert( 'missing' === get_option( '_transient_' . $key, 'missing' ), "Transient value was retained: $key" );
		alynt_es_uninstall_assert( 'missing' === get_option( '_transient_timeout_' . $key, 'missing' ), "Transient timeout was retained: $key" );
	}

	alynt_es_uninstall_assert( 'keep' === get_option( '_transient_unrelated' ), 'An unrelated transient was removed.' );
	alynt_es_uninstall_assert( 'keep' === get_option( '_transient_alynt_es_extra' ), 'A key with a similar prefix was removed.' );
}

if ( $setup ) {
	require ABSPATH . 'wp-admin/includes/upgrade.php';
	add_filter( 'pre_wp_mail', '__return_true' );
	wp_install( 'Disposable uninstall fixture', 'fixture-admin', 'admin@example.invalid', false, '', wp_generate_password() );
	if ( ! $single ) {
		global $wpdb;
		// Network Setup populates the global table aliases before creating the schema.
		foreach ( $wpdb->tables( 'ms_global' ) as $table => $prefixed_table ) {
			$wpdb->$table = $prefixed_table;
		}
		install_network();
		$result = populate_network( 1, 'search.example.invalid', 'admin@example.invalid', 'Disposable primary network', '/', false );
		alynt_es_uninstall_assert( ! is_wp_error( $result ) && 1 === (int) $wpdb->get_var( "SELECT blog_id FROM {$wpdb->blogs} WHERE blog_id = 1" ), 'Could not populate the primary network.' );
	}
	printf( "WordPress fixture setup complete (%s).\n", $mode );
	exit;
}

$plugin = 'alynt-enhanced-search/alynt-enhanced-search.php';
alynt_es_uninstall_assert( is_uninstallable_plugin( $plugin ), 'The scratch plugin lacks a core uninstall entry point.' );

if ( 'cache' === $mode ) {
	alynt_es_uninstall_seed_site();
	$tracked = 'alynt_es_' . str_repeat( 'a', 32 );
	for ( $i = 1; $i <= 104; $i++ ) {
		set_transient( 'alynt_es_css_draft_' . ( 1000 + $i ), 'synthetic', 300 );
	}
	wp_using_ext_object_cache( true );
	set_transient( $tracked, 'fixture result', 30 );
	set_transient( 'alynt_es_diagnostics_log', 'fixture log', 300 );
	set_transient( 'alynt_es_css_draft_10', 'fixture draft', 300 );
	set_transient( 'unrelated', 'keep cached', 300 );
	wp_cache_set( 'unrelated', 'keep cached', 'scratch' );

	alynt_es_uninstall_assert( 0 === get_current_user_id(), 'Expected CLI uninstall without an authenticated user.' );
	uninstall_plugin( $plugin );
	alynt_es_uninstall_expect_clean_site();
	foreach ( array( $tracked, 'alynt_es_diagnostics_log', 'alynt_es_css_draft_10' ) as $key ) {
		alynt_es_uninstall_assert( false === get_transient( $key ), "Discoverable external cache entry was retained: $key" );
	}
	alynt_es_uninstall_assert( 'keep cached' === get_transient( 'unrelated' ), 'An unrelated cached transient was removed.' );
	alynt_es_uninstall_assert( 'keep cached' === wp_cache_get( 'unrelated', 'scratch' ), 'An unrelated cache group was flushed.' );
	for ( $i = 1; $i <= 104; $i++ ) {
		alynt_es_uninstall_assert( 'missing' === get_option( '_transient_alynt_es_css_draft_' . ( 1000 + $i ), 'missing' ), 'Second batch retained a value.' );
		alynt_es_uninstall_assert( 'missing' === get_option( '_transient_timeout_alynt_es_css_draft_' . ( 1000 + $i ), 'missing' ), 'Second batch retained a timeout.' );
	}
	echo "Single-site uninstall removed three options and targeted transient batches while preserving other cache data.\n";
	exit;
}

if ( 'seed-network' === $mode ) {
	global $wpdb;
	// Add a real second network for the historical network-option check.
	$wpdb->insert( $wpdb->site, array( 'id' => 2, 'domain' => 'second.example.invalid', 'path' => '/' ) );
	alynt_es_uninstall_assert( null !== get_network( 2 ), 'Could not create the second synthetic network.' );
	update_network_option( 1, 'alynt_es_settings', 'legacy' );
	update_network_option( 2, 'alynt_es_cache_keys', 'legacy' );
	update_network_option( 2, 'unrelated_network', 'keep' );

	for ( $i = 2; $i <= 102; $i++ ) {
		$id = wp_insert_site(
			array(
				'domain'     => DOMAIN_CURRENT_SITE,
				'path'       => '/fixture-' . $i . '/',
				'network_id' => 1,
			)
		);
		alynt_es_uninstall_assert( ! is_wp_error( $id ), 'Could not create a synthetic site.' );
	}
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site ) {
		switch_to_blog( (int) $site );
		try {
			alynt_es_uninstall_seed_site();
		} finally {
			restore_current_blog();
		}
	}
	echo "Seeded 102 WordPress sites and historical options on two networks.\n";
	exit;
}

if ( 'failure' === $mode ) {
	global $wpdb;
	$wpdb->suppress_errors( true );
	add_filter( 'query', static function ( $sql ) {
		if ( 2 === get_current_blog_id() && 0 === strpos( $sql, 'DELETE FROM' ) && false !== strpos( $sql, "'alynt_es_settings'" ) ) {
			// A nonexistent scratch table makes a single owned delete fail.
			return 'DELETE FROM alynt_fixture_missing_table WHERE 1 = 0';
		}
		return $sql;
	} );
	add_filter( 'wp_die_handler', static function () {
		return static function ( $message, $title, $args ) {
			throw new LogicException( $message, $args['response'] );
		};
	} );

	try {
		uninstall_plugin( $plugin );
		throw new RuntimeException( 'Expected a controlled cleanup failure.' );
	} catch ( LogicException $error ) {
		alynt_es_uninstall_assert( 500 === $error->getCode(), 'Cleanup did not return the expected failure status.' );
		alynt_es_uninstall_assert( false !== strpos( $error->getMessage(), 'retry deleting the plugin' ), 'Missing retry instruction.' );
		alynt_es_uninstall_assert( false === strpos( $error->getMessage(), 'alynt_fixture_missing_table' ), 'Raw database detail leaked into the response.' );
	}
	alynt_es_uninstall_assert( 1 === get_current_blog_id() && ! ms_is_switched(), 'Failure left the current site switched.' );
	echo "A database failure was reported without leaking raw details and restored the original site.\n";
	exit;
}

uninstall_plugin( $plugin );
$sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
alynt_es_uninstall_assert( 102 === count( $sites ), 'The multisite fixture must cross the default 100-site batch.' );
foreach ( $sites as $site ) {
	switch_to_blog( (int) $site );
	try {
		alynt_es_uninstall_expect_clean_site();
	} finally {
		restore_current_blog();
	}
}
alynt_es_uninstall_assert( 'missing' === get_network_option( 1, 'alynt_es_settings', 'missing' ), 'Legacy settings were retained on the primary network.' );
alynt_es_uninstall_assert( 'missing' === get_network_option( 2, 'alynt_es_cache_keys', 'missing' ), 'Legacy registry was retained on the second network.' );
alynt_es_uninstall_assert( 'keep' === get_network_option( 2, 'unrelated_network' ), 'Unrelated network settings were removed.' );
alynt_es_uninstall_assert( 1 === get_current_blog_id() && ! ms_is_switched(), 'Multisite uninstall left the original site switched.' );
printf( "Multisite %s passed on %d sites and two networks.\n", $mode, count( $sites ) );
