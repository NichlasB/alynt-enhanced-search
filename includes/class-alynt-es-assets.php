<?php
/**
 * Asset registration for Alynt Enhanced Search.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues frontend and settings assets and supplies their script configuration.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */
class Alynt_ES_Assets {

	/**
	 * Enqueues front-end CSS and JavaScript assets.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function enqueue_scripts() {
		if ( ! is_search() ) {
			self::enqueue_search_shell_styles();
			return;
		}

		$settings = Alynt_ES_Search_Settings::get_settings();

		if ( self::asset_exists( 'assets/dist/frontend/index.css' ) ) {
			wp_enqueue_style( 'alynt-es-search-shell', self::get_asset_url( 'assets/dist/frontend/index.css' ), array(), self::get_asset_version( 'assets/dist/frontend/index.css' ) );
		} else {
			self::enqueue_search_source_styles();
		}

		if ( self::asset_exists( 'assets/dist/frontend/index.js' ) ) {
			wp_enqueue_script( 'alynt-es-search-init', self::get_asset_url( 'assets/dist/frontend/index.js' ), array( 'jquery' ), self::get_asset_version( 'assets/dist/frontend/index.js' ), true );
		} else {
			self::enqueue_search_source_scripts();
		}

		wp_localize_script(
			'alynt-es-search-init',
			'alyntESConfig',
			array(
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'nonce'              => wp_create_nonce( 'alynt_es_nonce' ),
				'searchDelay'        => 300,
				'requestTimeout'     => 10000,
				'maxPage'            => Alynt_ES_Search_Settings::MAX_PAGE,
				'woocommerceEnabled' => Alynt_ES_Search_Settings::is_woocommerce_enabled(),
				'showExcerpt'        => $settings['show_excerpt'],
				'initialQuery'       => get_search_query(),
				'i18n'               => array(
					'searchFailed'     => __( 'We could not complete your search. Please try again.', 'alynt-enhanced-search' ),
					'serverError'      => __( 'Search is temporarily unavailable. Please try again in a moment.', 'alynt-enhanced-search' ),
					'networkError'     => __( 'Could not connect to search. Check your connection and try again.', 'alynt-enhanced-search' ),
					'offlineError'     => __( 'You are offline. Reconnect and try again.', 'alynt-enhanced-search' ),
					'rateLimited'      => __( 'Too many searches. Wait up to a minute, then submit your search again.', 'alynt-enhanced-search' ),
					'permissionDenied' => __( 'Your account cannot use this search. Contact the site administrator if you need access.', 'alynt-enhanced-search' ),
					'unavailable'      => __( 'There are no searchable content types in this category.', 'alynt-enhanced-search' ),
					'pageUnavailable'  => __( 'There are no results on this page. Go back to the first page to continue your search.', 'alynt-enhanced-search' ),
					'timeoutError'     => __( 'Search is taking longer than expected. Please try again.', 'alynt-enhanced-search' ),
					'sessionExpired'   => __( 'Your session expired. Refresh the page and try your search again.', 'alynt-enhanced-search' ),
					'retrySearch'      => __( 'Try again', 'alynt-enhanced-search' ),
					'searching'        => __( 'Searching...', 'alynt-enhanced-search' ),
					/* translators: %s: Search term. */
					'noResults'        => __( 'No results found for "%s". Try different keywords.', 'alynt-enhanced-search' ),
					'noQuery'          => __( 'Enter a search term to find content.', 'alynt-enhanced-search' ),
				),
			)
		);
	}

	/**
	 * Enqueues admin CSS and JavaScript assets on the plugin's settings page.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook The current admin page hook suffix.
	 *
	 * @return void
	 */
	public static function enqueue_admin_scripts( $hook ) {
		if ( 'settings_page_alynt-enhanced-search' !== $hook ) {
			return;
		}

		$code_editor_settings = wp_enqueue_code_editor(
			array(
				'type'       => 'text/css',
				'codemirror' => array(
					'indentUnit'     => 4,
					'tabSize'        => 4,
					'indentWithTabs' => true,
					'lineNumbers'    => true,
					'lineWrapping'   => true,
					'extraKeys'      => array(
						'Tab'       => 'defaultTab',
						'Shift-Tab' => 'indentLess',
					),
				),
			)
		);

		if ( self::asset_exists( 'assets/dist/admin/index.css' ) ) {
			wp_enqueue_style( 'alynt-es-admin-style', self::get_asset_url( 'assets/dist/admin/index.css' ), array(), self::get_asset_version( 'assets/dist/admin/index.css' ) );
		} else {
			wp_enqueue_style( 'alynt-es-admin-style', self::get_asset_url( 'assets/css/admin-style.css' ), array(), self::get_asset_version( 'assets/css/admin-style.css' ) );
		}

		$dependencies = array( 'jquery' );
		if ( $code_editor_settings ) {
			$dependencies[] = 'code-editor';
		}

		if ( self::asset_exists( 'assets/dist/admin/index.js' ) ) {
			wp_enqueue_script( 'alynt-es-admin-script', self::get_asset_url( 'assets/dist/admin/index.js' ), $dependencies, self::get_asset_version( 'assets/dist/admin/index.js' ), true );
		} else {
			wp_enqueue_script( 'alynt-es-admin-script', self::get_asset_url( 'assets/js/admin-script.js' ), $dependencies, self::get_asset_version( 'assets/js/admin-script.js' ), true );
		}

		wp_localize_script(
			'alynt-es-admin-script',
			'alyntESAdminConfig',
			array(
				'codeEditor' => array(
					'textareaId' => 'alynt_es_custom_css',
					'settings'   => $code_editor_settings,
				),
				'i18n'       => array(
					'invalidColor'   => __( 'Please enter a six-digit hex color like #1a2b3c.', 'alynt-enhanced-search' ),
					'unsavedChanges' => __( 'You have unsaved changes. Leave this page without saving?', 'alynt-enhanced-search' ),
					'saving'         => __( 'Saving settings…', 'alynt-enhanced-search' ),
					'clearing'       => __( 'Clearing diagnostic events…', 'alynt-enhanced-search' ),
				),
			)
		);
	}

	/**
	 * Enqueues the unbundled frontend styles as a fallback when dist assets are unavailable.
	 *
	 * @return void
	 */
	private static function enqueue_search_source_styles() {
		self::enqueue_search_shell_styles();
		wp_enqueue_style( 'alynt-es-search-controls', self::get_asset_url( 'assets/css/search-controls.css' ), array( 'alynt-es-search-shell' ), self::get_asset_version( 'assets/css/search-controls.css' ) );
		wp_enqueue_style( 'alynt-es-search-results', self::get_asset_url( 'assets/css/search-results.css' ), array( 'alynt-es-search-controls' ), self::get_asset_version( 'assets/css/search-results.css' ) );
		wp_enqueue_style( 'alynt-es-search-responsive', self::get_asset_url( 'assets/css/search-responsive.css' ), array( 'alynt-es-search-results' ), self::get_asset_version( 'assets/css/search-responsive.css' ) );
	}

	/**
	 * Enqueues the lightweight shell stylesheet used by shortcode buttons and icons.
	 *
	 * @return void
	 */
	private static function enqueue_search_shell_styles() {
		wp_enqueue_style( 'alynt-es-search-shell', self::get_asset_url( 'assets/css/search-shell.css' ), array(), self::get_asset_version( 'assets/css/search-shell.css' ) );
	}

	/**
	 * Enqueues the unbundled frontend scripts as a fallback when dist assets are unavailable.
	 *
	 * @return void
	 */
	private static function enqueue_search_source_scripts() {
		wp_enqueue_script( 'alynt-es-search-utils', self::get_asset_url( 'assets/js/search-utils.js' ), array( 'jquery' ), self::get_asset_version( 'assets/js/search-utils.js' ), true );
		wp_enqueue_script( 'alynt-es-search-render', self::get_asset_url( 'assets/js/search-render.js' ), array( 'jquery', 'alynt-es-search-utils' ), self::get_asset_version( 'assets/js/search-render.js' ), true );
		wp_enqueue_script( 'alynt-es-search-api', self::get_asset_url( 'assets/js/search-api.js' ), array( 'jquery', 'alynt-es-search-render' ), self::get_asset_version( 'assets/js/search-api.js' ), true );
		wp_enqueue_script( 'alynt-es-search-events', self::get_asset_url( 'assets/js/search-events.js' ), array( 'jquery', 'alynt-es-search-api' ), self::get_asset_version( 'assets/js/search-events.js' ), true );
		wp_enqueue_script( 'alynt-es-search-init', self::get_asset_url( 'assets/js/search-init.js' ), array( 'jquery', 'alynt-es-search-events' ), self::get_asset_version( 'assets/js/search-init.js' ), true );
	}

	/**
	 * Checks whether a plugin asset exists on disk.
	 *
	 * @param string $relative_path Relative asset path.
	 *
	 * @return bool
	 */
	private static function asset_exists( $relative_path ) {
		return file_exists( self::get_asset_file_path( $relative_path ) );
	}

	/**
	 * Builds the public URL for a plugin asset.
	 *
	 * @param string $relative_path Relative asset path.
	 *
	 * @return string
	 */
	private static function get_asset_url( $relative_path ) {
		return ALYNT_ES_PLUGIN_URL . ltrim( str_replace( '\\', '/', $relative_path ), '/' );
	}

	/**
	 * Resolves the cache-busting version string for a plugin asset.
	 *
	 * @param string $relative_path Relative asset path.
	 *
	 * @return string
	 */
	private static function get_asset_version( $relative_path ) {
		$asset_file = self::get_asset_file_path( $relative_path );
		$modified   = is_file( $asset_file ) ? filemtime( $asset_file ) : false;

		return false === $modified ? ALYNT_ES_VERSION : (string) $modified;
	}

	/**
	 * Builds the absolute filesystem path for a plugin asset.
	 *
	 * @param string $relative_path Relative asset path.
	 *
	 * @return string
	 */
	private static function get_asset_file_path( $relative_path ) {
		return ALYNT_ES_PLUGIN_DIR . str_replace( '/', DIRECTORY_SEPARATOR, ltrim( $relative_path, '/\\' ) );
	}
}
