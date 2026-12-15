<?php
/**
 * Main plugin class for Alynt Enhanced Search.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-alynt-es-assets.php';

/**
 * Bootstraps and initializes all plugin components.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */
class Alynt_Enhanced_Search {

	/**
	 * Constructor. Registers activation, deactivation hooks and initializes the plugin on init.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'init' ) );
		register_activation_hook( ALYNT_ES_PLUGIN_FILE, array( 'Alynt_ES_Activator', 'activate' ) );
		register_deactivation_hook( ALYNT_ES_PLUGIN_FILE, array( 'Alynt_ES_Deactivator', 'deactivate' ) );
	}

	/**
	 * Loads dependencies and registers hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Loads the plugin text domain.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'alynt-enhanced-search', false, dirname( plugin_basename( ALYNT_ES_PLUGIN_FILE ) ) . '/languages/' );
	}

	/**
	 * Requires all plugin class files.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function load_dependencies() {
		require_once ALYNT_ES_PLUGIN_DIR . 'includes/class-alynt-es-loader.php';

		Alynt_ES_Loader::load_shared();

		if ( wp_doing_ajax() ) {
			Alynt_ES_Loader::load_ajax();
			return;
		}

		if ( is_admin() ) {
			Alynt_ES_Loader::load_admin();
			return;
		}

		Alynt_ES_Loader::load_frontend();
	}

	/**
	 * Instantiates feature classes and registers their WordPress hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function init_hooks() {
		if ( wp_doing_ajax() ) {
			new Alynt_ES_Ajax_Handler();
			return;
		}

		if ( is_admin() ) {
			new Alynt_ES_Admin_Settings();
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
			return;
		}

		new Alynt_ES_Shortcode();
		new Alynt_ES_Search_Template();

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueues front-end CSS and JavaScript assets.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		Alynt_ES_Assets::enqueue_scripts();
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
	public function enqueue_admin_scripts( $hook ) {
		Alynt_ES_Assets::enqueue_admin_scripts( $hook );
	}

	/**
	 * Plugin activation callback. Adds the default settings option.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function activate() {
		Alynt_ES_Activator::activate();
	}

	/**
	 * Plugin deactivation callback. Clears registered legacy search result transients.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function deactivate() {
		Alynt_ES_Deactivator::deactivate();
	}

	/**
	 * Clears registered legacy search result transients.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function clear_search_cache() {
		Alynt_ES_Search_Cache_Manager::clear_transients();
	}
}
