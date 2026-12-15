<?php
/**
 * Standalone search template for Alynt Enhanced Search.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$search_view = Alynt_ES_Search_Template::get_search_view();
if ( is_wp_error( $search_view['results'] ) ) {
	$search_error = $search_view['results'];
	$error_data   = $search_error->get_error_data();
	if ( isset( $error_data['status'] ) ) {
		status_header( $error_data['status'] );
		Alynt_ES_Search_Access::send_retry_after( $search_error );
	}
}

get_header();
?>
<main id="alynt-es-search-main">
	<?php require_once __DIR__ . '/search-results.php'; ?>
</main>
<?php
get_footer();
