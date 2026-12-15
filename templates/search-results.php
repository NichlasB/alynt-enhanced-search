<?php
/**
 * Search results content for Alynt Enhanced Search.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$search_view  = $search_view ?? Alynt_ES_Search_Template::get_search_view();
$settings     = $search_view['settings'];
$search_query = $search_view['query'];
$search_type  = $search_view['type'];
$search_page  = $search_view['page'];
$results      = $search_view['results'];
$pagination   = is_array( $results ) ? $results['pagination'] : array();
$search_url   = add_query_arg( 's', rawurlencode( $search_query ), home_url( '/' ) );
$results_url  = add_query_arg( 'alynt_es_type', $search_type, $search_url );
?>
<div class="alynt-es-search-page" data-search-type="<?php echo esc_attr( $search_type ); ?>" data-search-page="<?php echo esc_attr( $search_page ); ?>">
	<div class="alynt-es-container">
		<div class="alynt-es-header">
			<h1 class="alynt-es-main-title"><?php esc_html_e( 'Looking for Something?', 'alynt-enhanced-search' ); ?></h1>
		</div>

		<?php if ( $search_view['woocommerce'] ) : ?>
			<?php
			$search_options = array(
				'products' => __( 'Products', 'alynt-enhanced-search' ),
				'general'  => __( 'General content', 'alynt-enhanced-search' ),
			);
			?>
			<div class="alynt-es-toggle-wrapper">
				<nav class="alynt-es-toggle-pills" aria-label="<?php esc_attr_e( 'Search type', 'alynt-enhanced-search' ); ?>">
					<?php foreach ( $search_options as $option_type => $option_label ) : ?>
						<a
							class="alynt-es-toggle-pill<?php echo $option_type === $search_type ? ' active' : ''; ?>"
							data-type="<?php echo esc_attr( $option_type ); ?>"
							href="<?php echo esc_url( add_query_arg( 'alynt_es_type', $option_type, $search_url ) ); ?>"
							aria-current="<?php echo $option_type === $search_type ? 'true' : 'false'; ?>"
						><?php echo esc_html( $option_label ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
		<?php endif; ?>

		<div class="alynt-es-search-wrapper">
			<form class="alynt-es-search-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr_x( 'Search', 'search form landmark label', 'alynt-enhanced-search' ); ?>">
				<input class="alynt-es-search-type" type="hidden" name="alynt_es_type" value="<?php echo esc_attr( $search_type ); ?>">
				<input
					type="search"
					maxlength="<?php echo esc_attr( Alynt_ES_Search_Settings::MAX_QUERY_LENGTH ); ?>"
					name="s"
					class="alynt-es-search-input"
					placeholder="<?php esc_attr_e( 'Search...', 'alynt-enhanced-search' ); ?>"
					value="<?php echo esc_attr( $search_query ); ?>"
					aria-label="<?php esc_attr_e( 'Search query', 'alynt-enhanced-search' ); ?>"
					autocomplete="off"
				>
				<button type="submit" class="alynt-es-search-submit" aria-label="<?php esc_attr_e( 'Submit search', 'alynt-enhanced-search' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
						<path d="M21 21L16.514 16.506L21 21ZM19 10.5C19 15.194 15.194 19 10.5 19C5.806 19 2 15.194 2 10.5C2 5.806 5.806 2 10.5 2C15.194 2 19 5.806 19 10.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</button>
			</form>
		</div>

		<div class="alynt-es-search-status screen-reader-text" role="status" aria-atomic="true"></div>
		<div class="alynt-es-loading" style="display: none;" aria-hidden="true">
			<div class="alynt-es-spinner"></div>
			<span><?php esc_html_e( 'Searching...', 'alynt-enhanced-search' ); ?></span>
		</div>

		<div class="alynt-es-results" id="alynt-es-results" role="region" tabindex="-1" aria-label="<?php esc_attr_e( 'Search results', 'alynt-enhanced-search' ); ?>" data-columns="<?php echo esc_attr( $settings['max_columns'] ); ?>">
			<?php require __DIR__ . '/search-result-cards.php'; ?>
		</div>

		<div class="alynt-es-pagination-wrapper">
			<nav class="alynt-es-pagination" aria-label="<?php esc_attr_e( 'Search results pagination', 'alynt-enhanced-search' ); ?>">
				<?php foreach ( $pagination as $item ) : ?>
					<?php if ( 'ellipsis' === $item['type'] ) : ?>
						<span class="alynt-es-pagination-item ellipsis" aria-hidden="true"><?php echo esc_html( $item['text'] ); ?></span>
					<?php else : ?>
						<a
							class="alynt-es-pagination-item<?php echo ! empty( $item['current'] ) ? ' current' : ''; ?>"
							data-page="<?php echo esc_attr( $item['page'] ); ?>"
							href="<?php echo esc_url( add_query_arg( 'alynt_es_page', $item['page'], $results_url ) ); ?>"
							<?php if ( ! empty( $item['current'] ) ) : ?>
								aria-current="page"
							<?php endif; ?>
							<?php if ( isset( $item['aria_label'] ) ) : ?>
								aria-label="<?php echo esc_attr( $item['aria_label'] ); ?>"
							<?php endif; ?>
						><?php echo esc_html( $item['text'] ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</nav>
		</div>
	</div>
</div>

