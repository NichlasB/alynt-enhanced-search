<?php
/**
 * CLI smoke test for disposable WordPress core and a loopback MariaDB instance.
 *
 * Set ALYNT_EDGE_TEST_ROOT to a scratch directory with a wordpress subdirectory
 * and a .alynt-es-test marker. Set ALYNT_EDGE_TEST_PORT to the scratch database
 * port. Use a fresh edge_review database and load this plugin through a scratch
 * mu-plugin. Run setup, then native, shortcode, ajax, native-limited and
 * shortcode-limited in separate processes.
 */
$root = getenv( 'ALYNT_EDGE_TEST_ROOT' );
$port = filter_var( getenv( 'ALYNT_EDGE_TEST_PORT' ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1024, 'max_range' => 65535 ) ) );
$mode = $argv[1] ?? '';
if ( 'cli' !== PHP_SAPI || ! $root || ! $port || ! is_file( $root . '/.alynt-es-test' )
	|| ! in_array( $mode, array( 'setup', 'native', 'shortcode', 'ajax', 'native-limited', 'shortcode-limited' ), true ) ) {
	throw new RuntimeException( 'This fixture requires a marked disposable WordPress directory, a loopback database port, and a valid mode.' );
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

if ( 'setup' === $mode ) {
	define( 'WP_INSTALLING', true );
} elseif ( 'ajax' === $mode ) {
	define( 'DOING_AJAX', true );
}
require ABSPATH . 'wp-settings.php';

function alynt_es_test_assert( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}

function alynt_es_test_search_context( $term, $page ) {
	$GLOBALS['wp_query'] = new WP_Query( array( 's' => $term, 'post_type' => 'post' ) );
	$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
	$_GET['alynt_es_page'] = (string) $page;
}

if ( 'setup' === $mode ) {
	require ABSPATH . 'wp-admin/includes/upgrade.php';
	add_filter( 'pre_wp_mail', '__return_true' );
	$user = wp_install( 'Disposable search fixture', 'fixture-admin', 'admin@example.invalid', false, '', wp_generate_password() );
	update_option( 'alynt_es_settings', array( 'results_per_page' => 2, 'post_types' => array( 'post' ), 'custom_css' => array( 'old' ) ) );
	foreach ( array( 'Mint article', 'Mint without permalink', 'Mint second page', 'Mint fourth', '0 ranked title', 'Number in the content' ) as $title ) {
		$id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_content' => 'Number in the content' === $title ? 'A phrase containing 0.' : 'Fixture content.',
				'post_status'  => 'publish',
				'post_type'    => 'post',
				'post_author'  => $user['user_id'],
			),
			true
		);
		alynt_es_test_assert( $id && ! is_wp_error( $id ), 'Fixture post could not be seeded.' );
	}
	printf( "Seeded six synthetic posts on WordPress %s.\n", get_bloginfo( 'version' ) );
	exit;
}

if ( 'ajax' === $mode ) {
	$_POST                  = array( 'query' => 'Mint', 'type' => 'general', 'page' => '1000', 'nonce' => wp_create_nonce( 'alynt_es_nonce' ) );
	$_SERVER['REMOTE_ADDR'] = '192.0.2.1';
	add_filter( 'wp_die_ajax_handler', static function () {
		return static function () {
			throw new LogicException( 'fixture response complete' );
		};
	} );

	ob_start();
	try {
		do_action( 'wp_ajax_nopriv_alynt_es_search' );
		throw new RuntimeException( 'Guest AJAX endpoint did not send a response.' );
	} catch ( LogicException $response ) {
		alynt_es_test_assert( 'fixture response complete' === $response->getMessage(), 'AJAX terminated unexpectedly.' );
	} finally {
		$json = ob_get_clean();
	}
	$data = json_decode( $json, true );
	alynt_es_test_assert( true === ( $data['success'] ?? null ), 'Expected a successful guest AJAX response.' );
	alynt_es_test_assert( 'Mint' === $data['data']['search_term'] && true === $data['data']['page_unavailable'], 'AJAX needs a distinct stale-page state.' );
	alynt_es_test_assert( array( 1 ) === array_column( $data['data']['pagination'], 'page' ), 'AJAX should return one recovery control.' );
	echo "Guest AJAX registration and stale-page recovery passed.\n";
	exit;
}

$limited = in_array( $mode, array( 'native-limited', 'shortcode-limited' ), true );
alynt_es_test_search_context( 'Mint', $limited ? 1 : 1000 );
if ( $limited ) {
	$_SERVER['REMOTE_ADDR'] = '192.0.2.2';
	$key                    = 'alynt_es_rl_' . md5( '192.0.2.2' );
	set_transient( $key, array( 'count' => 30, 'expires' => time() + 55 ), 55 );
	add_action(
		'pre_get_posts',
		static function ( WP_Query $query ) {
			alynt_es_test_assert( ! $query->get( 'alynt_es_search' ), 'A limited request must stop before the plugin query.' );
		}
	);
}
alynt_es_test_assert( shortcode_exists( 'alynt_es_results' ), 'The frontend did not register the results shortcode.' );
$native_template = apply_filters( 'template_include', ABSPATH . 'index.php' );
alynt_es_test_assert( ALYNT_ES_PLUGIN_DIR . 'templates/search.php' === $native_template, 'The native template override did not register.' );
if ( in_array( $mode, array( 'native', 'native-limited' ), true ) ) {
	ob_start();
	require $native_template;
	$html = ob_get_clean();
	alynt_es_test_assert( '' === do_shortcode( '[alynt_es_results]' ), 'The native template and shortcode rendered twice.' );
} else {
	$html = do_shortcode( '[alynt_es_results][alynt_es_results]' );
}
alynt_es_test_assert( 1 === substr_count( $html, 'class="alynt-es-search-page"' ), 'Expected exactly one results interface.' );
if ( $limited ) {
	alynt_es_test_assert( false !== strpos( $html, 'Too many searches.' ), 'The template must explain the search limit.' );
	alynt_es_test_assert( false === strpos( $html, 'class="alynt-es-result-card"' ), 'The limited search must not display result cards.' );
	printf( "%s rejected before the plugin query and displayed the rate limit.\n", ucfirst( $mode ) );
	exit;
}
alynt_es_test_assert( false !== strpos( $html, 'There are no results on this page' ), 'Missing stale-page message.' );
alynt_es_test_assert( 1 === preg_match( '/href="([^"]*)"[^>]*>Back to first page/', $html, $link ), 'Missing first-page recovery link.' );
parse_str( parse_url( html_entity_decode( $link[1] ), PHP_URL_QUERY ), $query_args );
alynt_es_test_assert( array( 's' => 'Mint', 'alynt_es_type' => 'general', 'alynt_es_page' => '1' ) === $query_args, 'Recovery link lost the term or content type.' );

if ( 'shortcode' === $mode ) {
	add_filter( 'post_link', static function ( $url, $post ) {
		return 'Mint without permalink' === $post->post_title ? false : $url;
	}, 10, 2 );

	Alynt_ES_Loader::load_query();
	$service  = new Alynt_ES_Search_Query_Service( new Alynt_ES_Search_Result_Formatter(), new Alynt_ES_Pagination_Builder() );
	$settings = Alynt_ES_Search_Settings::get_settings();
	alynt_es_test_assert( '' === $settings['custom_css'], 'Malformed saved CSS should fall back to empty.' );
	$page_one = $service->perform_search( 'Mint', 'general', 1, 10, $settings );
	alynt_es_test_assert( 3 === count( $page_one['posts'] ) && 4 === $page_one['total'], 'Only the result without a permalink should be omitted.' );
	$page_two = $service->perform_search( 'Mint', 'general', 2, 2, $settings );
	alynt_es_test_assert( ! empty( $page_two['posts'] ) && ! $page_two['page_unavailable'], 'Ordinary page two must remain usable.' );
	$empty = $service->perform_search( 'no matching phrase', 'general', 1, 2, $settings );
	alynt_es_test_assert( array() === $empty['posts'] && array() === $empty['pagination'] && ! $empty['page_unavailable'], 'A genuine first-page no-match must stay distinct.' );
	$zero = $service->perform_search( '0', 'general', 1, 2, $settings );
	alynt_es_test_assert( array( '0 ranked title', 'Number in the content' ) === array_column( $zero['posts'], 'title' ), 'Literal zero should match and rank the title first.' );
}

printf( "%s WordPress startup, rendering and first-page recovery passed.\n", ucfirst( $mode ) );
