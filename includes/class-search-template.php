<?php
/**
 * Search template bootstrap for Alynt Enhanced Search.
 *
 * @package    Alynt_Enhanced_Search
 * @subpackage Alynt_Enhanced_Search/includes
 * @since      1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bootstrap class for the search template loader and style manager.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */
class Alynt_ES_Search_Template {

	/**
	 * Registers the search-template override.
	 *
	 * @var Alynt_ES_Search_Template_Loader
	 */
	private $loader;
	/**
	 * Registers search styles and response headers.
	 *
	 * @var Alynt_ES_Search_Style_Manager
	 */
	private $style_manager;

	/**
	 * Constructor. Instantiates the template loader and style manager.
	 *
	 * @since 1.0.0
	 *
	 * @param Alynt_ES_Search_Template_Loader|null $loader        Template loader instance.
	 * @param Alynt_ES_Search_Style_Manager|null   $style_manager Style manager instance.
	 */
	public function __construct( $loader = null, $style_manager = null ) {
		$this->loader        = $loader ? $loader : new Alynt_ES_Search_Template_Loader();
		$this->style_manager = $style_manager ? $style_manager : new Alynt_ES_Search_Style_Manager();
	}

	/**
	 * Returns the current plugin settings.
	 *
	 * @since 1.0.0
	 *
	 * @return array Current plugin settings.
	 */
	public static function get_settings() {
		return Alynt_ES_Search_Settings::get_settings();
	}

	/**
	 * Checks whether WooCommerce is active.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if WooCommerce is active, false otherwise.
	 */
	public static function is_woocommerce_enabled() {
		return Alynt_ES_Search_Settings::is_woocommerce_enabled();
	}

	/**
	 * Runs the initial search for both search views and ordinary GET navigation.
	 *
	 * @return array Initial search state and payload.
	 * @since 1.3.0
	 */
	public static function get_search_view() {
		$settings    = self::get_settings();
		$query       = Alynt_ES_Search_Settings::limit_search_term( sanitize_text_field( get_search_query( false ) ) );
		$woocommerce = self::is_woocommerce_enabled();

		// These are public, read-only search links.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$type = isset( $_GET['alynt_es_type'] ) ? sanitize_key( wp_unslash( $_GET['alynt_es_type'] ) ) : '';
		$page = isset( $_GET['alynt_es_page'] ) && is_scalar( $_GET['alynt_es_page'] )
			? Alynt_ES_Search_Settings::limit_search_page( intval( wp_unslash( $_GET['alynt_es_page'] ) ) )
			: 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! $woocommerce ) {
			$type = 'general';
		} elseif ( ! in_array( $type, array( 'general', 'products' ), true ) ) {
			$type = '' === $query ? 'products' : 'general';
		}

		$results = null;
		if ( '' !== $query ) {
			$results = Alynt_ES_Search_Access::authorize( true );
		}

		if ( '' !== $query && null === $results ) {
			Alynt_ES_Loader::load_query();
			$service = new Alynt_ES_Search_Query_Service(
				new Alynt_ES_Search_Result_Formatter(),
				new Alynt_ES_Pagination_Builder()
			);
			$results = $service->perform_search( $query, $type, $page, $settings['results_per_page'], $settings );
		}

		return array(
			'settings'    => $settings,
			'query'       => $query,
			'woocommerce' => $woocommerce,
			'type'        => $type,
			'page'        => $page,
			'results'     => $results,
		);
	}
}
