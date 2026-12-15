<?php
/**
 * Color settings fields for Alynt Enhanced Search.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the color picker callbacks registered by the settings registry.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */
trait Alynt_ES_Admin_Color_Fields {

	/**
	 * Renders the search icon color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function search_icon_color_callback() {
		$this->render_color_field( 'search_icon_color', __( 'Color for the search icon.', 'alynt-enhanced-search' ) );
	}

	/**
	 * Renders the search page background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function search_page_bg_color_callback() {
		$this->render_color_field( 'search_page_bg_color', __( 'Background color for the search page container.', 'alynt-enhanced-search' ), '.alynt-es-search-page' );
	}

	/**
	 * Renders the main title text color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function main_title_text_color_callback() {
		$this->render_color_field( 'main_title_text_color', __( 'Text color for the main search title.', 'alynt-enhanced-search' ), '.alynt-es-main-title' );
	}

	/**
	 * Renders the toggle pill background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function toggle_pill_bg_color_callback() {
		$this->render_color_field( 'toggle_pill_bg_color', __( 'Background color for toggle pills.', 'alynt-enhanced-search' ), '.alynt-es-toggle-pill' );
	}

	/**
	 * Renders the toggle pill text color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function toggle_pill_text_color_callback() {
		$this->render_color_field( 'toggle_pill_text_color', __( 'Text color for toggle pills.', 'alynt-enhanced-search' ), '.alynt-es-toggle-pill' );
	}

	/**
	 * Renders the active toggle pill background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function toggle_pill_active_bg_color_callback() {
		$this->render_color_field( 'toggle_pill_active_bg_color', __( 'Background color for active toggle pills.', 'alynt-enhanced-search' ), '.alynt-es-toggle-pill.active' );
	}

	/**
	 * Renders the active toggle pill text color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function toggle_pill_active_text_color_callback() {
		$this->render_color_field( 'toggle_pill_active_text_color', __( 'Text color for active toggle pills.', 'alynt-enhanced-search' ), '.alynt-es-toggle-pill.active' );
	}

	/**
	 * Renders the result card border color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function result_card_border_color_callback() {
		$this->render_color_field( 'result_card_border_color', __( 'Border color for result cards and card images.', 'alynt-enhanced-search' ), '.alynt-es-result-card, .alynt-es-card-image' );
	}

	/**
	 * Renders the card title text color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function card_title_text_color_callback() {
		$this->render_color_field( 'card_title_text_color', __( 'Text color for card titles.', 'alynt-enhanced-search' ), '.alynt-es-card-title' );
	}

	/**
	 * Renders the card excerpt container background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function card_excerpt_container_bg_color_callback() {
		$this->render_color_field( 'card_excerpt_container_bg_color', __( 'Background color for card excerpt container.', 'alynt-enhanced-search' ), '.alynt-es-card-excerpt-container' );
	}

	/**
	 * Renders the card excerpt text color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function card_excerpt_text_color_callback() {
		$this->render_color_field( 'card_excerpt_text_color', __( 'Text color for card excerpts.', 'alynt-enhanced-search' ), '.alynt-es-card-excerpt' );
	}

	/**
	 * Renders the category badge border color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function category_border_color_callback() {
		$this->render_color_field( 'category_border_color', __( 'Border color for category tags.', 'alynt-enhanced-search' ), '.alynt-es-card-category' );
	}

	/**
	 * Renders the category badge text color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function category_text_color_callback() {
		$this->render_color_field( 'category_text_color', __( 'Text color for category tags.', 'alynt-enhanced-search' ), '.alynt-es-card-category' );
	}

	/**
	 * Renders the category badge background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function category_bg_color_callback() {
		$this->render_color_field( 'category_bg_color', __( 'Background color for category tags.', 'alynt-enhanced-search' ), '.alynt-es-card-category' );
	}

	/**
	 * Renders the product image background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function product_image_bg_color_callback() {
		$this->render_color_field( 'product_image_bg_color', __( 'Background color for product images.', 'alynt-enhanced-search' ), '.alynt-es-card-image.product-image' );
	}

	/**
	 * Renders the result card background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function result_card_bg_color_callback() {
		$this->render_color_field( 'result_card_bg_color', __( 'Background color for result cards.', 'alynt-enhanced-search' ), '.alynt-es-result-card' );
	}

	/**
	 * Renders the pagination item background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function pagination_item_bg_color_callback() {
		$this->render_color_field( 'pagination_item_bg_color', __( 'Background color for pagination items.', 'alynt-enhanced-search' ), '.alynt-es-pagination-item' );
	}

	/**
	 * Renders the pagination item text color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function pagination_item_text_color_callback() {
		$this->render_color_field( 'pagination_item_text_color', __( 'Text color for pagination items.', 'alynt-enhanced-search' ), '.alynt-es-pagination-item' );
	}

	/**
	 * Renders the active pagination item background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function pagination_current_bg_color_callback() {
		$this->render_color_field( 'pagination_current_bg_color', __( 'Background color for current pagination item.', 'alynt-enhanced-search' ), '.alynt-es-pagination-item.current' );
	}

	/**
	 * Renders the active pagination item text color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function pagination_current_text_color_callback() {
		$this->render_color_field( 'pagination_current_text_color', __( 'Text color for current pagination item.', 'alynt-enhanced-search' ), '.alynt-es-pagination-item.current' );
	}

	/**
	 * Renders the pagination item border color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function pagination_item_border_color_callback() {
		$this->render_color_field( 'pagination_item_border_color', __( 'Border color for pagination items.', 'alynt-enhanced-search' ), '.alynt-es-pagination-item' );
	}

	/**
	 * Renders the search form border color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function search_form_border_color_callback() {
		$this->render_color_field( 'search_form_border_color', __( 'Border color for search form.', 'alynt-enhanced-search' ), '.alynt-es-search-form' );
	}

	/**
	 * Renders the search form background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function search_form_bg_color_callback() {
		$this->render_color_field( 'search_form_bg_color', __( 'Background color for search form.', 'alynt-enhanced-search' ), '.alynt-es-search-form' );
	}

	/**
	 * Renders the search submit button background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function search_submit_bg_color_callback() {
		$this->render_color_field( 'search_submit_bg_color', __( 'Background color for search submit button.', 'alynt-enhanced-search' ), '.alynt-es-search-submit' );
	}

	/**
	 * Renders the search submit button hover background color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function search_submit_bg_hover_color_callback() {
		$this->render_color_field( 'search_submit_bg_hover_color', __( 'Background color for search submit button on hover.', 'alynt-enhanced-search' ), '.alynt-es-search-submit:hover' );
	}

	/**
	 * Renders the search submit button text color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function search_submit_text_color_callback() {
		$this->render_color_field( 'search_submit_text_color', __( 'Text color for search submit button.', 'alynt-enhanced-search' ), '.alynt-es-search-submit' );
	}

	/**
	 * Renders the search submit button hover text color picker field.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function search_submit_text_hover_color_callback() {
		$this->render_color_field( 'search_submit_text_hover_color', __( 'Text color for search submit button on hover.', 'alynt-enhanced-search' ), '.alynt-es-search-submit:hover' );
	}

	/**
	 * Renders a linked text and color input.
	 *
	 * @param string $field         Settings field key.
	 * @param string $description   Translatable field description.
	 * @param string $selector      CSS selector shown as a code example.
	 * @return void
	 */
	private function render_color_field( $field, $description, $selector = '' ) {
		$settings      = Alynt_ES_Search_Settings::get_settings();
		$default_color = Alynt_ES_Search_Settings::get_color_defaults()[ $field ];
		$value         = $settings[ $field ] ?? $default_color;

		echo '<input type="text" id="alynt_es_' . esc_attr( $field ) . '" name="alynt_es_settings[' . esc_attr( $field ) . ']" value="' . esc_attr( $value ) . '" class="color-text" aria-describedby="alynt_es_' . esc_attr( $field ) . '_help" pattern="^#[0-9A-Fa-f]{6}$" placeholder="' . esc_attr( $default_color ) . '">';
		$picker_label = sprintf(
			/* translators: %s: Description of the color setting. */
			__( 'Choose color. %s', 'alynt-enhanced-search' ),
			$description
		);
		echo '<input type="color" value="' . esc_attr( $value ) . '" class="color-picker" data-target="alynt_es_settings[' . esc_attr( $field ) . ']" aria-label="' . esc_attr( $picker_label ) . '">';
		echo '<p class="description" id="alynt_es_' . esc_attr( $field ) . '_help">' . esc_html( $description );
		if ( '' !== $selector ) {
			echo ' <code>' . esc_html( $selector ) . '</code>';
		}
		echo '</p>';
	}
}
