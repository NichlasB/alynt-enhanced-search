<?php
/**
 * Pagination builder for Alynt Enhanced Search.
 *
 * @package    Alynt_Enhanced_Search
 * @subpackage Alynt_Enhanced_Search/includes
 * @since      1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds a pagination data structure for search results.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */
class Alynt_ES_Pagination_Builder {

	/**
	 * Builds the pagination array for a given result set.
	 *
	 * @since 1.0.0
	 *
	 * @param int $current_page The current page number (1-based).
	 * @param int $per_page     Number of results per page.
	 * @param int $total_posts  Total number of matching posts.
	 *
	 * @return array Pagination data including page links, previous/next buttons, and total pages.
	 */
	public function build( $current_page, $per_page, $total_posts ) {
		$total_pages = min( Alynt_ES_Search_Settings::MAX_PAGE, (int) ceil( $total_posts / $per_page ) );

		if ( $current_page > max( 1, $total_pages ) ) {
			return array(
				array(
					'type'    => 'page',
					'page'    => 1,
					'text'    => __( 'Back to first page', 'alynt-enhanced-search' ),
					'current' => false,
				),
			);
		}

		if ( $total_pages <= 1 ) {
			return array();
		}

		$pagination = array();
		$range      = 2;
		$start      = max( 1, $current_page - $range );
		$end        = min( $total_pages, $current_page + $range );

		$this->append_previous_link( $pagination, $current_page );
		$this->append_leading_pages( $pagination, $start );
		$this->append_page_window( $pagination, $start, $end, $current_page );
		$this->append_trailing_pages( $pagination, $end, $total_pages );
		$this->append_next_link( $pagination, $current_page, $total_pages );

		return $pagination;
	}

	/**
	 * Appends the previous-page link when there is a previous page.
	 *
	 * @param array $pagination   Pagination items being assembled.
	 * @param int   $current_page Current page number.
	 * @return void
	 */
	private function append_previous_link( &$pagination, $current_page ) {
		if ( $current_page <= 1 ) {
			return;
		}

		$pagination[] = array(
			'type'       => 'prev',
			'page'       => $current_page - 1,
			'text'       => '‹',
			'aria_label' => __( 'Previous page', 'alynt-enhanced-search' ),
		);
	}

	/**
	 * Appends the first page and any gap before the visible range.
	 *
	 * @param array $pagination Pagination items being assembled.
	 * @param int   $start      First page in the visible range.
	 * @return void
	 */
	private function append_leading_pages( &$pagination, $start ) {
		if ( $start <= 1 ) {
			return;
		}

		$pagination[] = $this->build_page_item( 1 );

		if ( $start > 2 ) {
			$pagination[] = array(
				'type' => 'ellipsis',
				'text' => '...',
			);
		}
	}

	/**
	 * Appends the pages around the current page.
	 *
	 * @param array $pagination   Pagination items being assembled.
	 * @param int   $start        First page in the visible range.
	 * @param int   $end          Last page in the visible range.
	 * @param int   $current_page Current page number.
	 * @return void
	 */
	private function append_page_window( &$pagination, $start, $end, $current_page ) {
		for ( $page_number = $start; $page_number <= $end; $page_number++ ) {
			$pagination[] = $this->build_page_item( $page_number, $page_number === $current_page );
		}
	}

	/**
	 * Appends any gap and the last page after the visible range.
	 *
	 * @param array $pagination  Pagination items being assembled.
	 * @param int   $end         Last page in the visible range.
	 * @param int   $total_pages Total number of available pages.
	 * @return void
	 */
	private function append_trailing_pages( &$pagination, $end, $total_pages ) {
		if ( $end >= $total_pages ) {
			return;
		}

		if ( $end < $total_pages - 1 ) {
			$pagination[] = array(
				'type' => 'ellipsis',
				'text' => '...',
			);
		}

		$pagination[] = $this->build_page_item( $total_pages );
	}

	/**
	 * Builds a numbered control with a descriptive accessible name.
	 *
	 * @param int  $page    Page number.
	 * @param bool $current Whether the page is currently displayed.
	 * @return array
	 */
	private function build_page_item( $page, $current = false ) {
		return array(
			'type'       => 'page',
			'page'       => $page,
			'text'       => (string) $page,
			'current'    => $current,
			/* translators: %d: Search results page number. */
			'aria_label' => sprintf( __( 'Page %d', 'alynt-enhanced-search' ), $page ),
		);
	}

	/**
	 * Appends the next-page link when more results are available.
	 *
	 * @param array $pagination   Pagination items being assembled.
	 * @param int   $current_page Current page number.
	 * @param int   $total_pages  Total number of available pages.
	 * @return void
	 */
	private function append_next_link( &$pagination, $current_page, $total_pages ) {
		if ( $current_page >= $total_pages ) {
			return;
		}

		$pagination[] = array(
			'type'       => 'next',
			'page'       => $current_page + 1,
			'text'       => '›',
			'aria_label' => __( 'Next page', 'alynt-enhanced-search' ),
		);
	}
}
