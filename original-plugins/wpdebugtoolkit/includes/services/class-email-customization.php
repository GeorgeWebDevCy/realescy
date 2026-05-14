<?php

namespace DebugToolkit\Services;

use DebugToolkit\Core;
use DebugToolkit\Error_Handler;
use WP_Error;

/**
 * Email Customization Service
 */
class Email_Customization {

	/**
	 * Option name for email customization settings
	 */
	const OPTION_NAME = 'wpdt_email_customization';

	/**
	 * Default customization settings
	 */
	const DEFAULTS = array(
		// Branding
		'company_name'          => '',
		'logo_url'              => '',
		'logo_height'           => 40,
		'brand_color'           => '#e83f94',
		'from_name'             => 'WP Debug Toolkit',

		// Content
		'email_intro'           => '',
		'recovery_button_text'  => 'Enter Recovery Mode',
		'recovery_description'  => '',
		'footer_text'           => '',
		'support_email'         => '',
		'support_url'           => '',

		// Styling
		'button_style'          => 'gradient',
		'email_width'           => 'standard',
		'font_family'           => 'system',

		// Advanced
		'white_label_mode'      => false,
		'include_recovery'      => true,
	);

	/**
	 * Maximum character limits
	 */
	const LIMITS = array(
		'company_name'          => 100,
		'from_name'             => 100,
		'email_intro'           => 500,
		'recovery_button_text'  => 50,
		'recovery_description'  => 300,
		'footer_text'           => 500,
	);

	/**
	 * Cached settings for request lifecycle
	 *
	 * @var array|null
	 */
	private $cached_settings = null;

	/**
	 * Constructor
	 */
	public function __construct() {
		add_filter( 'recovery_mode_email', array( $this, 'customize_from_name' ), 5, 2 );
	}

	/**
	 * Get email customization settings
	 *
	 * @return array Merged settings with defaults
	 */
	public function get_settings() {
		if ( null !== $this->cached_settings ) {
			return $this->cached_settings;
		}

		$saved = get_option( self::OPTION_NAME, array() );

		$settings = array_merge( self::DEFAULTS, $saved );

		// Fill in empty support email with admin email
		if ( empty( $settings['support_email'] ) ) {
			$settings['support_email'] = get_option( 'admin_email' );
		}

		// Fill in empty support URL with home URL
		if ( empty( $settings['support_url'] ) ) {
			$settings['support_url'] = home_url();
		}

		// Fill in empty company name with site name
		if ( empty( $settings['company_name'] ) ) {
			$settings['company_name'] = get_bloginfo( 'name' );
		}

		// Fill in empty logo URL with default plugin email logo
		if ( empty( $settings['logo_url'] ) && defined( 'DBTK_DEBUG_TOOLKIT_URL' ) ) {
			$settings['logo_url'] = DBTK_DEBUG_TOOLKIT_URL . 'assets/email-logo.png';
		}

		$this->cached_settings = $settings;

		return $settings;
	}

	/**
	 * Save email customization settings
	 *
	 * @param mixed $settings Settings to save (must be array)
	 * @return array|WP_Error Saved settings or error
	 */
	public function save_settings( $settings ) {
		// Validate input type
		if ( ! is_array( $settings ) ) {
			return new \WP_Error(
				'invalid_input',
				'Settings must be an array',
				array( 'status' => 400 )
			);
		}

		$validation = $this->validate_settings( $settings );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$sanitized = $this->sanitize_settings( $settings );

		$updated = update_option( self::OPTION_NAME, $sanitized );

		if ( ! $updated && get_option( self::OPTION_NAME ) !== $sanitized ) {
			return new \WP_Error(
				'save_failed',
				'Failed to save email customization settings',
				array( 'status' => 500 )
			);
		}

		$this->cached_settings = null;

		return $this->get_settings();
	}

	/**
	 * Reset settings to defaults
	 *
	 * @return array Default settings
	 */
	public function reset_settings() {
		delete_option( self::OPTION_NAME );
		$this->cached_settings = null;
		return $this->get_settings();
	}

	/**
	 * Validate settings
	 *
	 * @param array $settings Settings to validate
	 * @return true|WP_Error True if valid, WP_Error if invalid
	 */
	private function validate_settings( $settings ) {
		$errors = array();

		if ( isset( $settings['company_name'] ) && strlen( $settings['company_name'] ) > self::LIMITS['company_name'] ) {
			$errors['company_name'] = sprintf( 'Company name must be %d characters or less', self::LIMITS['company_name'] );
		}

		if ( isset( $settings['from_name'] ) && strlen( $settings['from_name'] ) > self::LIMITS['from_name'] ) {
			$errors['from_name'] = sprintf( 'From name must be %d characters or less', self::LIMITS['from_name'] );
		}

		if ( isset( $settings['email_intro'] ) && strlen( $settings['email_intro'] ) > self::LIMITS['email_intro'] ) {
			$errors['email_intro'] = sprintf( 'Email introduction must be %d characters or less', self::LIMITS['email_intro'] );
		}

		if ( isset( $settings['recovery_button_text'] ) && strlen( $settings['recovery_button_text'] ) > self::LIMITS['recovery_button_text'] ) {
			$errors['recovery_button_text'] = sprintf( 'Recovery button text must be %d characters or less', self::LIMITS['recovery_button_text'] );
		}

		if ( isset( $settings['recovery_description'] ) && strlen( $settings['recovery_description'] ) > self::LIMITS['recovery_description'] ) {
			$errors['recovery_description'] = sprintf( 'Recovery description must be %d characters or less', self::LIMITS['recovery_description'] );
		}

		if ( isset( $settings['footer_text'] ) && strlen( $settings['footer_text'] ) > self::LIMITS['footer_text'] ) {
			$errors['footer_text'] = sprintf( 'Footer text must be %d characters or less', self::LIMITS['footer_text'] );
		}

		if ( ! empty( $settings['logo_url'] ) && ! filter_var( $settings['logo_url'], FILTER_VALIDATE_URL ) ) {
			$errors['logo_url'] = 'Logo URL must be a valid URL';
		}

		if ( isset( $settings['logo_height'] ) && ( ! is_numeric( $settings['logo_height'] ) || $settings['logo_height'] < 20 || $settings['logo_height'] > 200 ) ) {
			$errors['logo_height'] = 'Logo height must be between 20 and 200 pixels';
		}

		if ( ! empty( $settings['support_email'] ) && ! is_email( $settings['support_email'] ) ) {
			$errors['support_email'] = 'Support email must be a valid email address';
		}

		if ( ! empty( $settings['support_url'] ) && ! filter_var( $settings['support_url'], FILTER_VALIDATE_URL ) ) {
			$errors['support_url'] = 'Support URL must be a valid URL';
		}

		if ( isset( $settings['brand_color'] ) && ! preg_match( '/^#[a-f0-9]{6}$/i', $settings['brand_color'] ) ) {
			$errors['brand_color'] = 'Brand color must be a valid hex color (e.g., #e83f94)';
		}

		if ( isset( $settings['button_style'] ) && ! in_array( $settings['button_style'], array( 'gradient', 'solid', 'outlined' ), true ) ) {
			$errors['button_style'] = 'Button style must be gradient, solid, or outlined';
		}

		if ( isset( $settings['email_width'] ) && ! in_array( $settings['email_width'], array( 'narrow', 'standard', 'wide' ), true ) ) {
			$errors['email_width'] = 'Email width must be narrow, standard, or wide';
		}

		if ( isset( $settings['font_family'] ) && ! in_array( $settings['font_family'], array( 'system', 'arial', 'helvetica', 'georgia', 'verdana' ), true ) ) {
			$errors['font_family'] = 'Font family must be system, arial, helvetica, georgia, or verdana';
		}

		if ( ! empty( $errors ) ) {
			return new \WP_Error( 'validation_failed', 'Validation failed', $errors );
		}

		return true;
	}

	/**
	 * Validate and sanitize user-provided customization
	 *
	 * @param mixed $customization Customization data to validate
	 * @return array|WP_Error Sanitized customization array or WP_Error on failure
	 */
	private function validate_and_sanitize_customization( $customization ) {

		if ( ! is_array( $customization ) ) {
			return new \WP_Error(
				'invalid_input',
				'Customization must be an array',
				array( 'status' => 400 )
			);
		}

		// Validate settings
		$validation = $this->validate_settings( $customization );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		return $this->sanitize_settings( $customization );
	}

	/**
	 * Sanitize settings
	 *
	 * @param array $settings Settings to sanitize
	 * @return array Sanitized settings
	 */
	private function sanitize_settings( $settings ) {
		$sanitized = array();

		// Text fields
		$text_fields = array( 'company_name', 'from_name', 'email_intro', 'recovery_button_text', 'recovery_description', 'footer_text' );
		foreach ( $text_fields as $field ) {
			if ( isset( $settings[ $field ] ) ) {
				$sanitized[ $field ] = sanitize_text_field( $settings[ $field ] );
			}
		}

		// URL fields
		$url_fields = array( 'logo_url', 'support_url' );
		foreach ( $url_fields as $field ) {
			if ( isset( $settings[ $field ] ) ) {
				$sanitized[ $field ] = esc_url_raw( $settings[ $field ] );
			}
		}

		// Email field
		if ( isset( $settings['support_email'] ) ) {
			$sanitized['support_email'] = sanitize_email( $settings['support_email'] );
		}

		// Color field
		if ( isset( $settings['brand_color'] ) ) {
			$sanitized['brand_color'] = sanitize_hex_color( $settings['brand_color'] );
		}

		// Numeric fields with bounds checking
		if ( isset( $settings['logo_height'] ) ) {
			$height = absint( $settings['logo_height'] );
			$sanitized['logo_height'] = max( 20, min( 200, $height ) );
		}

		$allowed_values = array(
			'button_style' => array( 'gradient', 'solid', 'outlined' ),
			'email_width'  => array( 'narrow', 'standard', 'wide' ),
			'font_family'  => array( 'system', 'arial', 'helvetica', 'georgia', 'verdana' ),
		);

		foreach ( $allowed_values as $field => $allowed ) {
			if ( isset( $settings[ $field ] ) ) {
				$value = sanitize_text_field( $settings[ $field ] );

				// Only save if value is in allowed list
				if ( in_array( $value, $allowed, true ) ) {
					$sanitized[ $field ] = $value;
				} else {
					Error_Handler::log(
						sprintf(
							'Invalid value "%s" for field "%s". Allowed: %s',
							$value,
							$field,
							implode( ', ', $allowed )
						),
						'warning'
					);
				}
			}
		}


		$boolean_fields = array( 'white_label_mode', 'include_recovery' );
		foreach ( $boolean_fields as $field ) {
			if ( isset( $settings[ $field ] ) ) {
				$sanitized[ $field ] = filter_var(
					$settings[ $field ],
					FILTER_VALIDATE_BOOLEAN,
					FILTER_NULL_ON_FAILURE
				);

				if ( null === $sanitized[ $field ] ) {
					$sanitized[ $field ] = false;
				}
			}
		}

		return $sanitized;
	}

	/**
	 * Generate HTML preview of email with customization
	 *
	 * @param array $customization Optional customization settings
	 * @return string HTML email preview
	 */
	public function generate_preview( $customization = null ) {
		if ( null === $customization ) {
			$customization = $this->get_settings();
		} else {
			// Validate and sanitize user-provided customization 
			$customization = $this->validate_and_sanitize_customization( $customization );
			if ( is_wp_error( $customization ) ) {
				Error_Handler::log( 'Invalid customization in preview - ' . $customization->get_error_message(), 'warning' );
				return '';
			}
		}

		// Sample error for preview
		$sample_error = array(
			'type'    => E_ERROR,
			'message' => 'Call to undefined function some_plugin_function()',
			'file'    => '/wp-content/plugins/example-plugin/includes/class-example.php',
			'line'    => 142,
		);

		// Sample recovery URL
		$sample_recovery_url = home_url( '/wp-login.php?action=enter_recovery_mode&rm_token=SAMPLE_TOKEN&rm_key=SAMPLE_KEY' );

		if ( ! function_exists( 'wpdt_build_notification_email_html' ) ) {
			$email_helpers_path = plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'templates/mu-plugin/email-helpers.php';
			if ( file_exists( $email_helpers_path ) ) {
				require_once $email_helpers_path;
			}
		}

		// Generate HTML with customization
		if ( function_exists( 'wpdt_build_notification_email_html' ) ) {
			return wpdt_build_notification_email_html( $sample_error, $sample_recovery_url, $customization );
		}

		Error_Handler::log( 'Email helper functions not loaded for preview generation', 'error' );

		return '<div style="padding: 40px; text-align: center; background: #fef2f2; border: 1px solid #dc2626; border-radius: 8px; color: #991b1b;">'
			. '<h3 style="margin: 0 0 16px 0; color: #dc2626;">Preview Unavailable</h3>'
			. '<p style="margin: 0;">Email preview could not be generated. Please check system logs for details.</p>'
			. '</div>';
	}

	/**
	 * Send test email with customization
	 *
	 * @param array $customization Optional customization settings
	 * @return bool|WP_Error True on success, WP_Error on failure
	 */
	public function send_test_email( $customization = null ) {
		if ( null === $customization ) {
			$customization = $this->get_settings();
		} else {
			// Validate and sanitize user-provided customization 
			$customization = $this->validate_and_sanitize_customization( $customization );
			if ( is_wp_error( $customization ) ) {
				return $customization;
			}
		}

		$admin_email = get_option( 'admin_email' );
		if ( empty( $admin_email ) ) {
			return new \WP_Error( 'no_admin_email', 'No admin email configured' );
		}

		if ( ! function_exists( 'wpdt_build_notification_email_html' ) ) {
			$email_helpers_path = plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'templates/mu-plugin/email-helpers.php';
			if ( file_exists( $email_helpers_path ) ) {
				require_once $email_helpers_path;
			}
		}

		if ( ! function_exists( 'wpdt_build_notification_email_html' ) ) {
			Error_Handler::log( 'Failed to load email helper functions for test email', 'error' );
			return new \WP_Error(
				'helpers_not_loaded',
				'Email helper functions could not be loaded. Please reinstall the plugin.'
			);
		}

		// Generate preview HTML 
		$message = $this->generate_preview( $customization );
		if ( empty( $message ) ) {
			return new \WP_Error( 'preview_failed', 'Failed to generate email preview' );
		}

		// Build subject
		$site_name    = ! empty( $customization['company_name'] ) ? $customization['company_name'] : get_bloginfo( 'name' );
		$subject      = sprintf( '[%s] Test Email - Email Design Preview', $site_name );
		$headers      = array( 'Content-Type: text/html; charset=UTF-8' );

		// Set from name if customized
		if ( ! empty( $customization['from_name'] ) ) {
			add_filter(
				'wp_mail_from_name',
				function () use ( $customization ) {
					// Remove any newlines or carriage returns 
					$from_name = str_replace( array( "\r", "\n", "\r\n" ), '', $customization['from_name'] );
					return sanitize_text_field( $from_name );
				}
			);
		}

		$result = wp_mail( $admin_email, $subject, $message, $headers );

		if ( ! $result ) {
			return new \WP_Error( 'email_failed', 'Failed to send test email' );
		}

		return true;
	}

	/**
	 * Customize from name in recovery mode emails
	 *
	 * @param array  $email Email parameters
	 * @param string $url   Recovery mode URL
	 * @return array Modified email
	 */
	public function customize_from_name( $email, $url ) {
		$settings = $this->get_settings();

		if ( ! empty( $settings['from_name'] ) ) {
			add_filter(
				'wp_mail_from_name',
				function () use ( $settings ) {
					$from_name = str_replace( array( "\r", "\n", "\r\n" ), '', $settings['from_name'] );
					return sanitize_text_field( $from_name );
				},
				999 
			);
		}

		return $email;
	}

	/**
	 * Process template variables in text
	 *
	 * @param string $text Text containing variables
	 * @param array  $customization Customization settings
	 * @return string Processed text
	 */
	public static function process_variables( $text, $customization = array() ) {
		if ( empty( $text ) ) {
			return $text;
		}

		$variables = array(
			'{site_name}'     => ! empty( $customization['company_name'] ) ? $customization['company_name'] : get_bloginfo( 'name' ),
			'{site_url}'      => home_url(),
			'{date}' => date_i18n( get_option( 'date_format' ) ),
			'{time}'          => date_i18n( get_option( 'time_format' ) ),
			'{support_email}' => ! empty( $customization['support_email'] ) ? $customization['support_email'] : get_option( 'admin_email' ),
			'{support_url}'   => ! empty( $customization['support_url'] ) ? $customization['support_url'] : home_url(),
		);

		return str_replace( array_keys( $variables ), array_values( $variables ), $text );
	}
}
