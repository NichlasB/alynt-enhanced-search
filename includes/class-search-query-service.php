<?php
/**
 * Search query service for Alynt Enhanced Search.
 *
 * @package    Alynt_Enhanced_Search
 * @subpackage Alynt_Enhanced_Search/includes
 * @since      1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-alynt-es-search-query-clauses.php';

/**
 * Handles search query execution and result assembly.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */
class Alynt_ES_Search_Query_Service {

	/**
	 * Search result formatter instance.
	 *
	 * @var Alynt_ES_Search_Result_Formatter
	 */
	private $formatter;

	/**
	 * Pagination builder instance.
	 *
	 * @var Alynt_ES_Pagination_Builder
	 */
	private $pagination_builder;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Alynt_ES_Search_Result_Formatter $formatter          Result formatter instance.
	 * @param Alynt_ES_Pagination_Builder      $pagination_builder Pagination builder instance.
	 */
	public function __construct( $formatter, $pagination_builder ) {
		$this->formatter          = $formatter;
		$this->pagination_builder = $pagination_builder;
	}

	/**
	 * Executes a search query and returns the formatted results payload.
	 *
	 * @since 1.0.0
	 *
	 * @param string $query    The search query string.
	 * @param string $type     Search group. Use 'products' for products or 'general' for configured non-product types.
	 * @param int    $page     Current page number.
	 * @param int    $per_page Number of results per page.
	 * @param array  $settings Current plugin settings.
	 *
	 * @return array|WP_Error Results payload including posts, pagination, and totals.
	 */
	public function perform_search( $query, $type, $page, $per_page, $settings ) {
		$query = trim( $query );

		if ( $query === '' ) {
			return array(
				'posts'       => array(),
				'pagination'  => array(),
				'total'       => 0,
				'search_term' => '',
			);
		}

		$criteria = array(
			'query'    => $query,
			'type'     => $type,
			'page'     => $page,
			'per_page' => $per_page,
		);
		$args     = $this->build_search_args( $criteria, $settings );

		if ( empty( $args['post_type'] ) ) {
			return array(
				'posts'       => array(),
				'pagination'  => array(),
				'total'       => 0,
				'search_term' => $query,
				'unavailable' => true,
			);
		}

		add_filter( 'posts_search', array( $this, 'custom_search_filter' ), 10, 2 );
		add_filter( 'posts_orderby', array( $this, 'custom_search_orderby' ), 10, 2 );

		try {
			$search_query = $this->run_query( $args );
			if ( is_wp_error( $search_query ) ) {
				return $search_query;
			}

			return $this->build_results_payload( $search_query, $criteria, $settings );
		} catch ( Throwable $throwable ) {
			return $this->search_error();
		} finally {
			remove_filter( 'posts_search', array( $this, 'custom_search_filter' ), 10 );
			remove_filter( 'posts_orderby', array( $this, 'custom_search_orderby' ), 10 );
		}
	}

	/**
	 * Builds the WordPress query arguments for a search request.
	 *
	 * @param array $criteria Search term, type, page, and page size.
	 * @param array $settings Current plugin settings.
	 *
	 * @return array
	 */
	private function build_search_args( array $criteria, $settings ) {
		$args = array(
			's'                   => $criteria['query'],
			'alynt_es_search'     => true,
			'post_type'           => $this->get_post_types_for_search( $criteria['type'], $settings ),
			'post_status'         => 'publish',
			'posts_per_page'      => $criteria['per_page'],
			'paged'               => $criteria['page'],
			'suppress_filters'    => false,
			'has_password'        => false,
			'ignore_sticky_posts' => true,
		);

		if ( $criteria['type'] === 'products' && class_exists( 'WooCommerce' ) ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to limit product searches to in-stock items.
			$args['meta_query'] = array(
				array(
					'key'     => '_stock_status',
					'value'   => 'instock',
					'compare' => '=',
				),
			);
		}

		return $args;
	}

	/**
	 * Builds the normalized API payload for a search result set.
	 *
	 * @param WP_Query $search_query Search query instance.
	 * @param array    $criteria     Search term, type, page, and page size.
	 * @param array    $settings     Current plugin settings.
	 *
	 * @return array
	 */
	private function build_results_payload( $search_query, array $criteria, $settings ) {
		$total_posts      = (int) $search_query->found_posts;
		$has_posts        = $search_query->have_posts();
		$page_unavailable = ! $has_posts && $criteria['page'] > 1;
		$results          = array(
			'posts'            => array(),
			'pagination'       => $this->pagination_builder->build( $criteria['page'], $criteria['per_page'], $page_unavailable ? 0 : $total_posts ),
			'total'            => $total_posts,
			'search_term'      => $criteria['query'],
			'page_unavailable' => $page_unavailable,
		);

		if ( ! $has_posts ) {
			return $results;
		}

		try {
			while ( $search_query->have_posts() ) {
				$search_query->the_post();
				$result = $this->formatter->format_post_data( get_post(), $criteria['type'], $settings );
				if ( null !== $result ) {
					$results['posts'][] = $result;
				}
			}
		} finally {
			wp_reset_postdata();
		}

		if ( $results['posts'] ) {
			$results['result_count_text'] = sprintf(
				/* translators: %s: Localized number of search results. */
				_n( '%s result found', '%s results found', $total_posts, 'alynt-enhanced-search' ),
				number_format_i18n( $total_posts )
			);
		}

		return $results;
	}

	/**
	 * Resolves which post types should be searched for the requested type.
	 *
	 * @param string $type     Requested search type.
	 * @param array  $settings Current plugin settings.
	 *
	 * @return array
	 */
	private function get_post_types_for_search( $type, $settings ) {
		if ( empty( $settings['post_types'] ) || ! is_array( $settings['post_types'] ) ) {
			return array();
		}

		$public_post_types  = get_post_types( array( 'public' => true ) );
		$enabled_post_types = array_intersect( array_filter( $settings['post_types'], 'is_string' ), $public_post_types );

		if ( $type === 'products' ) {
			return array_values( array_intersect( $enabled_post_types, array( 'product' ) ) );
		}

		return array_values( array_diff( $enabled_post_types, array( 'product' ) ) );
	}

	/**
	 * Executes a WordPress query and converts low-level failures into WP_Error objects.
	 *
	 * @param array $args Query arguments.
	 * @return WP_Query|WP_Error
	 */
	private function run_query( $args ) {
		global $wpdb;

		$wpdb->last_error = '';

		$query = new WP_Query( $args );

		if ( ! empty( $wpdb->last_error ) ) {
			return $this->search_error();
		}

		return $query;
	}

	/**
	 * Reports a query or result preparation failure without exposing details.
	 *
	 * @return WP_Error
	 */
	private function search_error() {
		Alynt_ES_Diagnostics::record( 'search_query_failed' );

		return new WP_Error(
			'alynt_es_search_query_failed',
			__( 'We could not load search results. Please try again.', 'alynt-enhanced-search' )
		);
	}


	/**
	 * Filters the SQL WHERE clause to search post title and content.
	 *
	 * Registered temporarily during perform_search() only.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $search   The WHERE clause for the search.
	 * @param WP_Query $wp_query The WP_Query instance.
	 *
	 * @return string Modified WHERE clause.
	 */
	public function custom_search_filter( $search, $wp_query ) {
		return Alynt_ES_Search_Query_Clauses::custom_search_filter( $search, $wp_query );
	}

	/**
	 * Filters the SQL ORDER BY clause to prioritize title matches.
	 *
	 * Registered temporarily during perform_search() only.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $orderby  The ORDER BY clause.
	 * @param WP_Query $wp_query The WP_Query instance.
	 *
	 * @return string Modified ORDER BY clause.
	 */
	public function custom_search_orderby( $orderby, $wp_query ) {
		return Alynt_ES_Search_Query_Clauses::custom_search_orderby( $orderby, $wp_query );
	}
}
