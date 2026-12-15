<?php
/**
 * AJAX handler for Alynt Enhanced Search.
 *
 * @package    Alynt_Enhanced_Search
 * @subpackage Alynt_Enhanced_Search/includes
 * @since      1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles AJAX search requests from the front end.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */
class Alynt_ES_Ajax_Handler {

	/**
	 * Search query service instance.
	 *
	 * @since 1.0.0
	 *
	 * @var Alynt_ES_Search_Query_Service
	 */
	private $query_service;

	/**
	 * Constructor. Registers AJAX action hooks.
	 *
	 * @since 1.0.0
	 *
	 * @param Alynt_ES_Search_Query_Service|null $query_service Search query service instance.
	 */
	public function __construct( $query_service = null ) {
		$this->query_service = $query_service;

		if ( ! $this->query_service ) {
			$formatter           = new Alynt_ES_Search_Result_Formatter();
			$pagination_builder  = new Alynt_ES_Pagination_Builder();
			$this->query_service = new Alynt_ES_Search_Query_Service( $formatter, $pagination_builder );
		}

		add_action( 'wp_ajax_alynt_es_search', array( $this, 'handle_search' ) );
		add_action( 'wp_ajax_nopriv_alynt_es_search', array( $this, 'handle_search' ) );
	}

	/**
	 * Runs each AJAX search with the current settings and query filters.
	 *
	 * Sends a JSON success response or a nonce, permission, rate limit, or search error.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function handle_search() {
		$nonce = isset( $_POST['nonce'] ) && is_string( $_POST['nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['nonce'] ) )
			: '';
		if ( ! wp_verify_nonce( $nonce, 'alynt_es_nonce' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Your session expired. Refresh the page and try your search again.', 'alynt-enhanced-search' ),
					'code'    => 'session_expired',
				),
				403
			);
		}

		$search_query = isset( $_POST['query'] ) && is_string( $_POST['query'] )
			? Alynt_ES_Search_Settings::limit_search_term( sanitize_text_field( wp_unslash( $_POST['query'] ) ) )
			: '';
		$search_type  = isset( $_POST['type'] ) && is_string( $_POST['type'] ) && 'products' === sanitize_text_field( wp_unslash( $_POST['type'] ) )
			? 'products'
			: 'general';
		$page         = isset( $_POST['page'] ) && is_scalar( $_POST['page'] )
			? Alynt_ES_Search_Settings::limit_search_page( intval( wp_unslash( $_POST['page'] ) ) )
			: 1;

		$access = Alynt_ES_Search_Access::authorize( '' !== $search_query );
		if ( $access ) {
			$data = $access->get_error_data();
			Alynt_ES_Search_Access::send_retry_after( $access );
			wp_send_json_error(
				array(
					'message' => $access->get_error_message(),
					'code'    => $access->get_error_code(),
				),
				$data['status']
			);
		}

		$settings = Alynt_ES_Search_Settings::get_settings();
		$results  = $this->query_service->perform_search( $search_query, $search_type, $page, $settings['results_per_page'], $settings );

		if ( is_wp_error( $results ) ) {
			wp_send_json_error(
				array(
					'message' => $results->get_error_message(),
					'code'    => $results->get_error_code(),
				),
				500
			);
		}

		wp_send_json_success( $results );
	}
}
