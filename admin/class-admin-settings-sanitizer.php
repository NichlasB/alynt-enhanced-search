<?php
/**
 * Admin settings sanitizer for Alynt Enhanced Search.
 *
 * @package    Alynt_Enhanced_Search
 * @subpackage Alynt_Enhanced_Search/admin
 * @since      1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitizes plugin settings input before saving to the database.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.0.0
 */
class Alynt_ES_Admin_Settings_Sanitizer {
	private const CSS_DRAFT_TTL   = 300;
	private const CSS_DRAFT_BYTES = 65536;

	/**
	 * Sanitizes all plugin settings fields from a submitted options form.
	 *
	 * @since 1.0.0
	 *
	 * @param array $input Raw input array from the settings form submission.
	 *
	 * @return array Sanitized settings array.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		$sanitized['post_types']                    = $this->sanitize_post_types( $input );
		$sanitized['results_per_page']              = $this->sanitize_int(
			$input,
			'results_per_page',
			Alynt_ES_Search_Settings::RESULTS_PER_PAGE_BOUNDS,
			__( 'Results per page must be between 1 and 50. The previous value was kept.', 'alynt-enhanced-search' )
		);
		$sanitized['max_columns']                   = $this->sanitize_int(
			$input,
			'max_columns',
			array(
				'default' => 3,
				'min'     => 1,
				'max'     => 5,
			),
			__( 'Maximum columns must be between 1 and 5. The previous value was kept.', 'alynt-enhanced-search' )
		);
		$sanitized['show_excerpt']                  = ! empty( $input['show_excerpt'] );
		$sanitized['show_featured_images_general']  = ! empty( $input['show_featured_images_general'] );
		$sanitized['show_featured_images_products'] = ! empty( $input['show_featured_images_products'] );
		$sanitized['excerpt_length']                = $this->sanitize_int(
			$input,
			'excerpt_length',
			array(
				'default' => 20,
				'min'     => 5,
				'max'     => 100,
			),
			__( 'Excerpt length must be between 5 and 100 words. The previous value was kept.', 'alynt-enhanced-search' )
		);

		foreach ( Alynt_ES_Search_Settings::get_color_defaults() as $field => $default ) {
			$sanitized[ $field ] = $this->sanitize_color( $input, $field, $default );
		}

		$sanitized['custom_css'] = $this->sanitize_custom_css( $input['custom_css'] ?? '' );

		return $sanitized;
	}

	/**
	 * Validates custom styles and retains the saved CSS on rejection.
	 *
	 * @param mixed $submitted Submitted CSS value.
	 * @return string
	 */
	private function sanitize_custom_css( $submitted ) {
		$validation = Alynt_ES_Custom_CSS::validate( $submitted );
		$reason     = $validation['reason'];

		if ( '' === $reason ) {
			return $validation['css'];
		}

		if ( 'invalid' === $reason ) {
			add_settings_error( 'alynt_es_settings', 'alynt_es_custom_css_invalid', esc_html( self::css_error_message( $reason ) ) );
			return Alynt_ES_Search_Settings::get_settings()['custom_css'];
		}
		$message = self::css_error_message( $reason );
		$user_id = get_current_user_id();
		if ( $user_id && current_user_can( 'manage_options' ) ) {
			if ( strlen( $submitted ) > self::CSS_DRAFT_BYTES
				|| ! set_transient(
					'alynt_es_css_draft_' . $user_id,
					array(
						'css'    => $submitted,
						'reason' => $reason,
					),
					self::CSS_DRAFT_TTL
				) ) {
				$message .= ' ' . __( 'The draft could not be restored in the editor.', 'alynt-enhanced-search' );
			}
		}

		add_settings_error( 'alynt_es_settings', 'alynt_es_custom_css_' . $reason, esc_html( $message ) );
		return Alynt_ES_Search_Settings::get_settings()['custom_css'];
	}

	/**
	 * Returns the current administrator's rejected CSS draft once.
	 *
	 * @return array|null
	 * @since 1.3.0
	 */
	public static function take_css_draft(): ?array {
		$user_id = get_current_user_id();
		if ( ! $user_id || ! current_user_can( 'manage_options' ) ) {
			return null;
		}

		$key   = 'alynt_es_css_draft_' . $user_id;
		$draft = get_transient( $key );
		if ( ! is_array( $draft ) || ! isset( $draft['css'], $draft['reason'] )
			|| ! is_string( $draft['css'] ) || ! in_array( $draft['reason'], array( 'unsafe', 'too_long' ), true ) ) {
			return null;
		}

		delete_transient( $key );
		return $draft;
	}

	/**
	 * Gives the administrator an actionable CSS validation message.
	 *
	 * @param string $reason Validation failure code.
	 * @return string
	 * @since 1.3.0
	 */
	public static function css_error_message( string $reason ): string {
		if ( 'unsafe' === $reason ) {
			return __( 'Remove imported stylesheets, external URLs, image functions that load resources, and script expressions. Use a relative path inside url() for a local asset. Your saved CSS was kept.', 'alynt-enhanced-search' );
		}

		if ( 'too_long' === $reason ) {
			return __( 'Shorten your custom CSS to 10,000 characters or fewer. Your saved CSS was kept.', 'alynt-enhanced-search' );
		}

		return __( 'Enter valid custom CSS text. Your saved CSS was kept.', 'alynt-enhanced-search' );
	}

	/**
	 * Retains public post types and preserves the existing selection when invalid.
	 *
	 * @param array $input Submitted settings.
	 * @return string[]
	 */
	private function sanitize_post_types( $input ) {
		if ( ! isset( $input['post_types'] ) || ! is_array( $input['post_types'] ) ) {
			add_settings_error(
				'alynt_es_settings',
				'alynt_es_post_types_missing',
				esc_html__( 'Choose at least one content type to include in search results.', 'alynt-enhanced-search' ),
				'error'
			);

			return Alynt_ES_Search_Settings::get_settings()['post_types'];
		}

		$post_types         = array_filter( array_map( 'sanitize_text_field', $input['post_types'] ) );
		$allowed_post_types = array_keys( get_post_types( array( 'public' => true ) ) );
		$post_types         = array_values( array_intersect( $post_types, $allowed_post_types ) );

		if ( empty( $post_types ) ) {
			add_settings_error(
				'alynt_es_settings',
				'alynt_es_post_types_empty',
				esc_html__( 'Choose at least one content type to include in search results.', 'alynt-enhanced-search' ),
				'error'
			);

			return Alynt_ES_Search_Settings::get_settings()['post_types'];
		}

		return $post_types;
	}

	/**
	 * Validates a whole-number setting against its configured limits.
	 *
	 * @param array  $input         Submitted settings.
	 * @param string $field         Setting name.
	 * @param array  $bounds        Default value, minimum, and maximum.
	 * @param string $error_message Notice for a rejected value.
	 * @return int
	 */
	private function sanitize_int( $input, $field, array $bounds, $error_message ) {
		if ( ! isset( $input[ $field ] ) || '' === $input[ $field ] ) {
			return $bounds['default'];
		}

		$raw_value = $input[ $field ];
		$value     = is_scalar( $raw_value ) && ! is_bool( $raw_value )
			&& preg_match( '/\A[0-9]+\z/', trim( (string) $raw_value ) )
			? (int) $raw_value
			: 0;

		if ( $value < $bounds['min'] || $value > $bounds['max'] ) {
			add_settings_error( 'alynt_es_settings', 'alynt_es_' . $field . '_invalid', esc_html( $error_message ), 'error' );
			return Alynt_ES_Search_Settings::get_settings()[ $field ];
		}

		return $value;
	}

	/**
	 * Validates a color and preserves the saved value on rejection.
	 *
	 * @param array  $input         Submitted settings.
	 * @param string $field         Setting name.
	 * @param string $default_color Fallback color when the setting is omitted.
	 * @return string
	 */
	private function sanitize_color( $input, $field, $default_color ) {
		$value = isset( $input[ $field ] ) ? sanitize_text_field( $input[ $field ] ) : $default_color;

		if ( preg_match( '/^#[0-9A-Fa-f]{6}$/', $value ) ) {
			return $value;
		}

		add_settings_error(
			'alynt_es_settings',
			'alynt_es_' . $field . '_invalid',
			esc_html(
				sprintf(
					/* translators: %s: Label of the color setting being validated. */
					__( '%s must be a six-digit hex color like #1a2b3c. The previous value was kept.', 'alynt-enhanced-search' ),
					$this->get_field_label( $field )
				)
			),
			'error'
		);

		return Alynt_ES_Search_Settings::get_settings()[ $field ];
	}

	/**
	 * Returns the setting label used in validation messages.
	 *
	 * @param string $field Color setting name.
	 * @return string
	 */
	private function get_field_label( $field ) {
		$labels = array(
			'search_icon_color'               => __( 'Search icon color', 'alynt-enhanced-search' ),
			'search_page_bg_color'            => __( 'Search page background color', 'alynt-enhanced-search' ),
			'main_title_text_color'           => __( 'Main title text color', 'alynt-enhanced-search' ),
			'toggle_pill_bg_color'            => __( 'Toggle pill background color', 'alynt-enhanced-search' ),
			'toggle_pill_text_color'          => __( 'Toggle pill text color', 'alynt-enhanced-search' ),
			'toggle_pill_active_bg_color'     => __( 'Active toggle pill background color', 'alynt-enhanced-search' ),
			'toggle_pill_active_text_color'   => __( 'Active toggle pill text color', 'alynt-enhanced-search' ),
			'result_card_border_color'        => __( 'Result card border color', 'alynt-enhanced-search' ),
			'card_title_text_color'           => __( 'Card title text color', 'alynt-enhanced-search' ),
			'card_excerpt_container_bg_color' => __( 'Card excerpt container background color', 'alynt-enhanced-search' ),
			'card_excerpt_text_color'         => __( 'Card excerpt text color', 'alynt-enhanced-search' ),
			'category_border_color'           => __( 'Category border color', 'alynt-enhanced-search' ),
			'category_text_color'             => __( 'Category text color', 'alynt-enhanced-search' ),
			'category_bg_color'               => __( 'Category background color', 'alynt-enhanced-search' ),
			'product_image_bg_color'          => __( 'Product image background color', 'alynt-enhanced-search' ),
			'result_card_bg_color'            => __( 'Result card background color', 'alynt-enhanced-search' ),
			'pagination_item_bg_color'        => __( 'Pagination item background color', 'alynt-enhanced-search' ),
			'pagination_item_text_color'      => __( 'Pagination item text color', 'alynt-enhanced-search' ),
			'pagination_current_bg_color'     => __( 'Current pagination item background color', 'alynt-enhanced-search' ),
			'pagination_current_text_color'   => __( 'Current pagination item text color', 'alynt-enhanced-search' ),
			'pagination_item_border_color'    => __( 'Pagination item border color', 'alynt-enhanced-search' ),
			'search_form_border_color'        => __( 'Search form border color', 'alynt-enhanced-search' ),
			'search_form_bg_color'            => __( 'Search form background color', 'alynt-enhanced-search' ),
			'search_submit_bg_color'          => __( 'Search submit button background color', 'alynt-enhanced-search' ),
			'search_submit_bg_hover_color'    => __( 'Search submit button background color on hover', 'alynt-enhanced-search' ),
			'search_submit_text_color'        => __( 'Search submit button text color', 'alynt-enhanced-search' ),
			'search_submit_text_hover_color'  => __( 'Search submit button text color on hover', 'alynt-enhanced-search' ),
		);

		return isset( $labels[ $field ] ) ? $labels[ $field ] : $field;
	}
}
