<?php
/**
 * Counter operations for the disposable search security fixture.
 *
 * Run with a marked scratch WordPress installation on loopback. The fixture
 * never looks up an installed WordPress site or sends an HTTP request.
 */
$root = getenv( 'ALYNT_EDGE_TEST_ROOT' );
$port = filter_var( getenv( 'ALYNT_EDGE_TEST_PORT' ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1024, 'max_range' => 65535 ) ) );
$mode = $argv[1] ?? '';
if ( 'cli' !== PHP_SAPI || ! $root || ! $port || ! is_file( $root . '/.alynt-es-test' )
	|| ! in_array( $mode, array( 'prime', 'reserve', 'slow-reserve', 'check' ), true ) ) {
	throw new RuntimeException( 'This script requires the disposable loopback search fixture and a valid mode.' );
}

define( 'DB_NAME', 'edge_review' );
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
require ABSPATH . 'wp-settings.php';

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$key                    = 'alynt_es_rl_' . md5( '127.0.0.1' );

if ( 'prime' === $mode ) {
	if ( ! set_transient( $key, array( 'count' => 29, 'expires' => time() + 55 ), 55 ) ) {
		throw new RuntimeException( 'Could not set the fixture counter.' );
	}
	exit;
}

if ( 'check' === $mode ) {
	$counter = get_transient( $key );
	if ( ! is_array( $counter ) || 30 !== $counter['count'] || array( 'count', 'expires' ) !== array_keys( $counter ) ) {
		throw new RuntimeException( 'The meter did not retain the last reservation and its expiration.' );
	}
	exit;
}

if ( 'slow-reserve' === $mode ) {
	add_filter(
		'pre_transient_' . $key,
		static function ( $value ) use ( $root ) {
			file_put_contents( $root . '/reservation-started', '' );
			usleep( 450000 );
			return $value;
		}
	);
}

$result = Alynt_ES_Search_Access::authorize( true );
echo $result ? $result->get_error_code() : 'admitted';
