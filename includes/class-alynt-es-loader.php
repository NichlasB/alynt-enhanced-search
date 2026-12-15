<?php
/**
 * Dependency loader for Alynt Enhanced Search.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads plugin class dependencies.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */
class Alynt_ES_Loader {
	/**
	 * Loads all required plugin files.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function load() {
		self::load_shared();
		self::load_frontend();
		self::load_ajax();
		self::load_admin();
	}

	/**
	 * Loads shared dependencies required in every runtime context.
	 *
	 * @return void
	 * @since 1.1.0
	 */
	public static function load_shared() {
		self::require_files(
			array(
				'includes/class-search-settings.php',
				'includes/class-alynt-es-diagnostics.php',
				'includes/class-alynt-es-search-access.php',
				'includes/class-alynt-es-search-cache-manager.php',
			)
		);
	}

	/**
	 * Loads frontend-only dependencies.
	 *
	 * @return void
	 * @since 1.1.0
	 */
	public static function load_frontend() {
		self::require_files(
			array(
				'includes/class-alynt-es-custom-css.php',
				'public/class-shortcode.php',
				'public/class-alynt-es-search-template-loader.php',
				'public/class-search-style-manager.php',
				'includes/class-search-template.php',
			)
		);
	}

	/**
	 * Loads AJAX-only dependencies.
	 *
	 * @return void
	 * @since 1.1.0
	 */
	public static function load_ajax() {
		self::load_query();
		self::require_files( array( 'includes/class-alynt-es-ajax-handler.php' ) );
	}

	/**
	 * Loads the query and formatting services shared by AJAX and the search view.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function load_query() {
		self::require_files(
			array(
				'includes/class-search-settings.php',
				'includes/class-search-result-formatter.php',
				'includes/class-pagination-builder.php',
				'includes/class-search-query-service.php',
			)
		);
	}

	/**
	 * Loads admin-only dependencies.
	 *
	 * @return void
	 * @since 1.1.0
	 */
	public static function load_admin() {
		self::require_files(
			array(
				'includes/class-alynt-es-custom-css.php',
				'admin/class-admin-settings-fields.php',
				'admin/class-admin-settings-sanitizer.php',
				'admin/class-admin-settings-registry.php',
				'admin/class-alynt-es-diagnostics-admin.php',
				'admin/class-admin-settings-page.php',
				'includes/class-admin-settings.php',
			)
		);
	}

	/**
	 * Requires a list of plugin files.
	 *
	 * @param array $files Relative file paths.
	 *
	 * @return void
	 */
	private static function require_files( $files ) {
		foreach ( $files as $file ) {
			require_once ALYNT_ES_PLUGIN_DIR . $file;
		}
	}
}
