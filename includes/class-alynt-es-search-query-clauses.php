<?php
/**
 * WordPress query filters for Alynt Enhanced Search.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the search and ordering clauses for the plugin query.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */
class Alynt_ES_Search_Query_Clauses {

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
	public static function custom_search_filter( $search, $wp_query ) {
		global $wpdb;

		if ( empty( $search ) || ! $wp_query->is_search() || ! $wp_query->get( 'alynt_es_search' ) ) {
			return $search;
		}

		$search_term = $wp_query->get( 's' );

		if ( ! is_string( $search_term ) || '' === $search_term ) {
			return $search;
		}

		$search_term = '%' . $wpdb->esc_like( $search_term ) . '%';

		return $wpdb->prepare(
			" AND (
	            ({$wpdb->posts}.post_title LIKE %s) OR
	            ({$wpdb->posts}.post_content LIKE %s) OR
	            ({$wpdb->posts}.post_excerpt LIKE %s)
	        )",
			$search_term,
			$search_term,
			$search_term
		);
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
	public static function custom_search_orderby( $orderby, $wp_query ) {
		global $wpdb;

		if ( ! $wp_query->is_search() || ! $wp_query->get( 'alynt_es_search' ) ) {
			return $orderby;
		}

		$search_term = $wp_query->get( 's' );

		if ( ! is_string( $search_term ) || '' === $search_term ) {
			return $orderby;
		}

		$title_prefix_match   = $wpdb->esc_like( $search_term ) . '%';
		$title_contains_match = '%' . $wpdb->esc_like( $search_term ) . '%';

		return $wpdb->prepare(
			"CASE
                WHEN {$wpdb->posts}.post_title LIKE %s THEN 1
                WHEN {$wpdb->posts}.post_title LIKE %s THEN 2
                ELSE 3
            END ASC,
            {$wpdb->posts}.post_date DESC",
			$title_prefix_match,
			$title_contains_match
		);
	}
}
