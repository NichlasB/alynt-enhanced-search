<?php
/**
 * Server-rendered cards and recovery states for the search results view.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( null === $results ) : ?>
	<div class="alynt-es-no-query">
		<p><?php esc_html_e( 'Enter a search term to find content.', 'alynt-enhanced-search' ); ?></p>
	</div>
<?php elseif ( is_wp_error( $results ) ) : ?>
	<div class="alynt-es-error" role="alert">
		<p><?php echo esc_html( $results->get_error_message() ); ?></p>
		<?php if ( ! in_array( $results->get_error_code(), array( 'permission_denied', 'rate_limited' ), true ) ) : ?>
			<p><a class="alynt-es-retry button" href="<?php echo esc_url( add_query_arg( 'alynt_es_page', $search_page, $results_url ) ); ?>"><?php esc_html_e( 'Try again', 'alynt-enhanced-search' ); ?></a></p>
		<?php endif; ?>
	</div>
<?php elseif ( ! empty( $results['unavailable'] ) ) : ?>
	<div class="alynt-es-no-results">
		<p><?php esc_html_e( 'There are no searchable content types in this category.', 'alynt-enhanced-search' ); ?></p>
	</div>
<?php elseif ( ! empty( $results['page_unavailable'] ) ) : ?>
	<div class="alynt-es-no-results">
		<p><?php esc_html_e( 'There are no results on this page. Go back to the first page to continue your search.', 'alynt-enhanced-search' ); ?></p>
	</div>
<?php elseif ( empty( $results['posts'] ) ) : ?>
	<div class="alynt-es-no-results">
		<p>
			<?php
			printf(
				/* translators: %s: Search term. */
				esc_html__( 'No results found for "%s". Try different keywords.', 'alynt-enhanced-search' ),
				esc_html( $search_query )
			);
			?>
		</p>
	</div>
<?php else : ?>
	<div class="screen-reader-text">
		<?php echo esc_html( $results['result_count_text'] ); ?>
	</div>
	<div class="alynt-es-results-grid">
		<?php foreach ( $results['posts'] as $result ) : ?>
			<a href="<?php echo esc_url( $result['url'] ); ?>" class="alynt-es-result-card" aria-label="<?php echo esc_attr( $result['title'] ); ?>">
				<?php if ( ! empty( $result['featured_image'] ) ) : ?>
					<img src="<?php echo esc_url( $result['featured_image'] ); ?>" alt="" class="alynt-es-card-image<?php echo 'products' === $result['type'] ? ' product-image' : ''; ?>" loading="lazy">
				<?php endif; ?>

				<div class="alynt-es-card-content">
					<?php if ( ! empty( $result['categories'] ) ) : ?>
						<div class="alynt-es-card-categories">
							<?php foreach ( $result['categories'] as $category ) : ?>
								<span class="alynt-es-card-category"><?php echo esc_html( $category['name'] ); ?></span>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<h2 class="alynt-es-card-title"><?php echo esc_html( $result['title'] ); ?></h2>
					<?php if ( '' !== $result['excerpt'] ) : ?>
						<div class="alynt-es-card-excerpt-container"><p class="alynt-es-card-excerpt"><?php echo esc_html( $result['excerpt'] ); ?></p></div>
					<?php endif; ?>
				</div>
			</a>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
