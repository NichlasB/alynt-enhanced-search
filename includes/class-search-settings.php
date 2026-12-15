<?php
/**
 * Search settings service for Alynt Enhanced Search.
 *
 * @package    Alynt_Enhanced_Search
 * @subpackage Alynt_Enhanced_Search/includes
 * @since      1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages retrieval of plugin settings with defaults.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */
class Alynt_ES_Search_Settings {

	/** Maximum length of a search term in characters. */
	public const MAX_QUERY_LENGTH = 200;

	/** Last page supported by the search interface. */
	public const MAX_PAGE = 1000;

	/**
	 * Default and allowed bounds for the results-per-page setting.
	 *
	 * @var array
	 */
	public const RESULTS_PER_PAGE_BOUNDS = array(
		'default' => 12,
		'min'     => 1,
		'max'     => 50,
	);

	/**
	 * Returns the default values for all plugin settings.
	 *
	 * @since 1.0.0
	 *
	 * @return array Default settings key-value pairs.
	 */
	public static function get_defaults() {
		return array(
			'post_types'                    => array( 'post', 'page', 'product' ),
			'results_per_page'              => self::RESULTS_PER_PAGE_BOUNDS['default'],
			'show_excerpt'                  => true,
			'excerpt_length'                => 20,
			'max_columns'                   => 3,
			'show_featured_images_general'  => true,
			'show_featured_images_products' => true,
		) + self::get_color_defaults() + array( 'custom_css' => '' );
	}

	/**
	 * Returns the default values shared by the search styles and admin settings.
	 *
	 * @return array Default color values keyed by setting.
	 * @since 1.3.0
	 */
	public static function get_color_defaults() {
		return array(
			'search_icon_color'               => '#333333',
			'search_page_bg_color'            => '#ffffff',
			'main_title_text_color'           => '#333333',
			'toggle_pill_bg_color'            => '#f0f0f0',
			'toggle_pill_text_color'          => '#666666',
			'toggle_pill_active_bg_color'     => '#007cba',
			'toggle_pill_active_text_color'   => '#ffffff',
			'result_card_border_color'        => '#e0e0e0',
			'card_title_text_color'           => '#333333',
			'card_excerpt_container_bg_color' => '#f9f9f9',
			'card_excerpt_text_color'         => '#666666',
			'category_border_color'           => '#cccccc',
			'category_text_color'             => '#666666',
			'category_bg_color'               => '#f9f9f9',
			'product_image_bg_color'          => '#ffffff',
			'result_card_bg_color'            => '#ffffff',
			'pagination_item_bg_color'        => '#f0f0f0',
			'pagination_item_text_color'      => '#333333',
			'pagination_current_bg_color'     => '#007cba',
			'pagination_current_text_color'   => '#ffffff',
			'pagination_item_border_color'    => '#767676',
			'search_form_border_color'        => '#767676',
			'search_form_bg_color'            => '#ffffff',
			'search_submit_bg_color'          => '#007cba',
			'search_submit_bg_hover_color'    => '#005a87',
			'search_submit_text_color'        => '#ffffff',
			'search_submit_text_hover_color'  => '#ffffff',
		);
	}

	/**
	 * Trims and bounds an already sanitized search term.
	 *
	 * @param string $term Sanitized search term.
	 * @return string
	 * @since 1.3.0
	 */
	public static function limit_search_term( $term ): string {
		return mb_substr( trim( $term ), 0, self::MAX_QUERY_LENGTH );
	}

	/**
	 * Limits an integer request page to the same range as the pagination controls.
	 *
	 * @param int $page Requested search page.
	 * @return int
	 * @since 1.3.0
	 */
	public static function limit_search_page( $page ): int {
		return min( self::MAX_PAGE, max( 1, $page ) );
	}

	/**
	 * Returns the current plugin settings with defaults and the page-size limit applied.
	 *
	 * @since 1.0.0
	 *
	 * @return array Current plugin settings.
	 */
	public static function get_settings() {
		$settings = get_option( 'alynt_es_settings', array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$merged = wp_parse_args( $settings, self::get_defaults() );

		if ( ! is_array( $merged['post_types'] ) ) {
			$merged['post_types'] = array();
		}

		if ( ! is_string( $merged['custom_css'] ) ) {
			$merged['custom_css'] = '';
		}

		$bounds                     = self::RESULTS_PER_PAGE_BOUNDS;
		$results_per_page           = is_numeric( $merged['results_per_page'] ) ? (int) $merged['results_per_page'] : $bounds['default'];
		$merged['results_per_page'] = min( $bounds['max'], max( $bounds['min'], $results_per_page ) );

		return $merged;
	}

	/**
	 * Checks whether WooCommerce is active.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if WooCommerce is active, false otherwise.
	 */
	public static function is_woocommerce_enabled() {
		$settings = self::get_settings();

		return class_exists( 'WooCommerce' ) && in_array( 'product', $settings['post_types'], true );
	}
}
