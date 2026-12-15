<?php
/**
 * Admin settings fields for Alynt Enhanced Search.
 *
 * @package    Alynt_Enhanced_Search
 * @subpackage Alynt_Enhanced_Search/admin
 * @since      1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/trait-alynt-es-admin-color-fields.php';

/**
 * Defines and renders all admin settings fields for the plugin options page.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */
class Alynt_ES_Admin_Settings_Fields {

	use Alynt_ES_Admin_Color_Fields;

	/**
	 * Renders the post types selection field.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function post_types_callback() {
		$settings       = Alynt_ES_Search_Settings::get_settings();
		$selected_types = isset( $settings['post_types'] ) ? $settings['post_types'] : array( 'post', 'page', 'product' );
		$post_types     = get_post_types( array( 'public' => true ), 'objects' );

		echo '<fieldset aria-describedby="alynt_es_post_types_help">';
		echo '<legend class="screen-reader-text">' . esc_html__( 'Post Types to Include', 'alynt-enhanced-search' ) . '</legend>';
		foreach ( $post_types as $post_type ) {
			echo '<label>';
			echo '<input type="checkbox" name="alynt_es_settings[post_types][]" value="' . esc_attr( $post_type->name ) . '"' . checked( in_array( $post_type->name, $selected_types, true ), true, false ) . '> ';
			echo esc_html( $post_type->label );
			echo '</label><br>';
		}
		echo '</fieldset>';
		echo '<p class="description" id="alynt_es_post_types_help">' . esc_html__( 'Select which post types should be included in search results. Pages, Posts, and Products are selected by default.', 'alynt-enhanced-search' ) . '</p>';
	}

	/**
	 * Renders the results per page number input field.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function results_per_page_callback() {
		$this->render_number_field(
			'results_per_page',
			Alynt_ES_Search_Settings::RESULTS_PER_PAGE_BOUNDS,
			__( 'Number of search results to display per page.', 'alynt-enhanced-search' )
		);
	}

	/**
	 * Renders the maximum columns select field.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function max_columns_callback() {
		$settings = Alynt_ES_Search_Settings::get_settings();
		$value    = isset( $settings['max_columns'] ) ? $settings['max_columns'] : 3;

		echo '<select id="alynt_es_max_columns" name="alynt_es_settings[max_columns]" aria-describedby="alynt_es_max_columns_help">';
		for ( $i = 1; $i <= 5; $i++ ) {
			echo '<option value="' . esc_attr( $i ) . '"' . selected( (int) $value, $i, false ) . '>' . esc_html(
				sprintf(
					/* translators: %d: number of columns. */
					_n( '%d column', '%d columns', $i, 'alynt-enhanced-search' ),
					$i
				)
			) . '</option>';
		}
		echo '</select>';
		echo '<p class="description" id="alynt_es_max_columns_help">' . esc_html__( 'Maximum number of columns in the results grid (1-5).', 'alynt-enhanced-search' ) . '</p>';
	}

	/**
	 * Renders the show excerpt checkbox field.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function show_excerpt_callback() {
		$this->render_checkbox_field( 'show_excerpt', __( 'Display excerpts in search result cards', 'alynt-enhanced-search' ) );
	}

	/**
	 * Renders the excerpt length number input field.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function excerpt_length_callback() {
		$this->render_number_field(
			'excerpt_length',
			array(
				'default' => 20,
				'min'     => 5,
				'max'     => 100,
			),
			__( 'Maximum number of words to display in excerpts.', 'alynt-enhanced-search' )
		);
	}

	/**
	 * Renders the show featured images (general posts) checkbox field.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function show_featured_images_general_callback() {
		$this->render_checkbox_field( 'show_featured_images_general', __( 'Show featured images for general pages (posts, pages, etc.)', 'alynt-enhanced-search' ) );
	}

	/**
	 * Renders the show featured images (products) checkbox field.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function show_featured_images_products_callback() {
		$this->render_checkbox_field( 'show_featured_images_products', __( 'Show featured images for WooCommerce products', 'alynt-enhanced-search' ) );
	}

	/**
	 * Renders the custom CSS textarea field.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function custom_css_callback() {
		$settings = Alynt_ES_Search_Settings::get_settings();
		$draft    = Alynt_ES_Admin_Settings_Sanitizer::take_css_draft();
		$value    = $draft ? $draft['css'] : $settings['custom_css'];

		$description = $draft ? 'alynt_es_custom_css_error alynt_es_custom_css_help' : 'alynt_es_custom_css_help';
		echo '<textarea id="alynt_es_custom_css" name="alynt_es_settings[custom_css]" rows="10" cols="80" class="large-text code" aria-describedby="' . esc_attr( $description ) . '"';
		if ( $draft ) {
			echo ' aria-invalid="true"';
		}
		echo '>' . esc_textarea( $value ) . '</textarea>';
		if ( $draft ) {
			echo '<p class="alynt-es-field-error" id="alynt_es_custom_css_error" role="alert">' . esc_html( Alynt_ES_Admin_Settings_Sanitizer::css_error_message( $draft['reason'] ) ) . '</p>';
		}
		echo '<p class="description" id="alynt_es_custom_css_help">' . esc_html__( 'Style the search page and results with CSS. Use relative paths inside url() for local assets.', 'alynt-enhanced-search' );
		echo ' <span id="alynt_es_custom_css_keyboard_help" hidden>' . esc_html__( 'To leave the code editor, press Escape, then Tab or Shift+Tab.', 'alynt-enhanced-search' ) . '</span></p>';
	}

	/**
	 * Renders a number input using the setting's configured limits.
	 *
	 * @param string $field       Setting name.
	 * @param array  $bounds      Default value, minimum, and maximum.
	 * @param string $description Field help text.
	 * @return void
	 */
	private function render_number_field( $field, array $bounds, $description ) {
		$settings = Alynt_ES_Search_Settings::get_settings();
		$value    = isset( $settings[ $field ] ) ? $settings[ $field ] : $bounds['default'];

		echo '<input type="number" id="alynt_es_' . esc_attr( $field ) . '" name="alynt_es_settings[' . esc_attr( $field ) . ']" value="' . esc_attr( $value ) . '" min="' . esc_attr( $bounds['min'] ) . '" max="' . esc_attr( $bounds['max'] ) . '" class="small-text" aria-describedby="alynt_es_' . esc_attr( $field ) . '_help">';
		echo '<p class="description" id="alynt_es_' . esc_attr( $field ) . '_help">' . esc_html( $description ) . '</p>';
	}

	/**
	 * Renders a boolean setting and its label.
	 *
	 * @param string $field Setting name.
	 * @param string $label Checkbox label.
	 * @return void
	 */
	private function render_checkbox_field( $field, $label ) {
		$settings = Alynt_ES_Search_Settings::get_settings();
		echo '<label>';
		echo '<input type="checkbox" name="alynt_es_settings[' . esc_attr( $field ) . ']" value="1"' . checked( ! empty( $settings[ $field ] ), true, false ) . '> ';
		echo esc_html( $label );
		echo '</label>';
	}
}
