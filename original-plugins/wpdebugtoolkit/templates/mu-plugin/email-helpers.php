<?php
/**
 * Shared Email Helper Functions
 *
 * This file contains email-related functions shared between:
 * - MU-plugin (templates/mu-plugin/wpdebugtoolkit-notifications.php)
 * - Error_Notifier service (includes/services/class-error-notifier.php)
 *
 * @package WP_Debug_Toolkit_Pro
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wpdt_get_viewer_slug' ) ) {
	/**
	 * Retrieve the viewer directory slug from options 
	 *
	 * @return string
	 */
	function wpdt_get_viewer_slug() {
		$slug = get_option( 'debug_toolkit_viewer_custom_url', 'wpdebugtoolkit' );

		if ( ! is_string( $slug ) ) {
			$slug = 'wpdebugtoolkit';
		}

		$slug = trim( $slug );
		$slug = trim( $slug, '/' );

		if ( $slug === '' ) {
			$slug = 'wpdebugtoolkit';
		}

		$sanitized = preg_replace( '/[^a-zA-Z0-9_-]/', '', $slug );

		return $sanitized ?: 'wpdebugtoolkit';
	}
}

if ( ! function_exists( 'wpdt_get_viewer_base_url' ) ) {
	/**
	 * Build the absolute viewer base URL.
	 *
	 * @return string
	 */
	function wpdt_get_viewer_base_url() {
		$home_url = function_exists( 'home_url' ) ? home_url( '/' ) : ( defined( 'WP_HOME' ) ? WP_HOME : 'http://localhost/' );
		$home_url = rtrim( $home_url, '/' ) . '/';

		return $home_url . wpdt_get_viewer_slug() . '/';
	}
}

/**
 * Strip ABSPATH from a file path for safe display in emails and logs.
 *
 * @param string $file_path Absolute file path.
 * @return string Relative path from WordPress root, or basename as fallback.
 */
function wpdt_sanitize_file_path( $file_path ) {
	$document_root = defined( 'ABSPATH' ) ? rtrim( ABSPATH, '/' ) : '';

	if ( ! empty( $document_root ) && strpos( $file_path, $document_root ) === 0 ) {
		return '/' . ltrim( substr( $file_path, strlen( $document_root ) ), '/' );
	}

	return basename( $file_path );
}

/**
 * Check if error type supports recovery mode
 *
 * @param int $error_type Error type constant (E_ERROR, E_PARSE, etc.)
 * @return bool True if error type supports recovery mode
 */
function wpdt_is_recoverable_error( $error_type ) {
	$recoverable_types = array(
		E_ERROR,
		E_PARSE,
		E_USER_ERROR,
	);

	return in_array( $error_type, $recoverable_types, true );
}

/**
 * Build error notification email HTML
 *
 * @param array       $error          Error details from error_get_last()
 * @param string|null $recovery_url   Optional recovery mode URL for fatal errors
 * @param array|null  $customization  Optional email customization settings
 * @return string HTML email content
 */
function wpdt_build_notification_email_html( $error, $recovery_url = null, $customization = null ) {
	$error = wp_parse_args(
		is_array( $error ) ? $error : array(),
		array(
			'type'    => E_ERROR,
			'message' => 'Unknown error occurred',
			'file'    => 'Unknown file',
			'line'    => 0,
		)
	);

	// Load customization settings with defaults
	$defaults = array(
		'company_name'          => '',
		'logo_url'              => '',
		'brand_color'           => '#e83f94',
		'from_name'             => 'WP Debug Toolkit',
		'email_intro'           => '',
		'recovery_button_text'  => 'Enter Recovery Mode',
		'recovery_description'  => '',
		'footer_text'           => '',
		'support_email'         => '',
		'support_url'           => '',
		'button_style'          => 'gradient',
		'email_width'           => 'standard',
		'font_family'           => 'system',
		'white_label_mode'      => false,
		'include_recovery'      => true,
	);

	$custom = is_array( $customization ) ? array_merge( $defaults, $customization ) : $defaults;

	// Apply customization settings
	$company_name = ! empty( $custom['company_name'] )
		? $custom['company_name']
		: ( function_exists( 'get_bloginfo' ) ? get_bloginfo( 'name' ) : 'WordPress Site' );

	$brand_color   = $custom['brand_color'];
	$email_width   = wpdt_get_email_width( $custom['email_width'] );
	$font_family   = wpdt_get_email_font( $custom['font_family'] );

	// Set logo URL with default fallback to wpdt email logo
	$logo_url = ! empty( $custom['logo_url'] ) ? esc_url( $custom['logo_url'] ) : '';
	if ( empty( $logo_url ) ) {

		if ( defined( 'DBTK_DEBUG_TOOLKIT_URL' ) ) {
			$logo_url = DBTK_DEBUG_TOOLKIT_URL . 'assets/email-logo.png';
		} elseif ( function_exists( 'plugins_url' ) && defined( 'WP_PLUGIN_DIR' ) ) {
			$plugin_file = WP_PLUGIN_DIR . '/wpdebugtoolkit/wpdebugtoolkit.php';
			if ( file_exists( $plugin_file ) ) {
				$logo_url = plugins_url( 'assets/email-logo.png', $plugin_file );
			}
		}
	}

	$logo_height   = ! empty( $custom['logo_height'] ) ? absint( $custom['logo_height'] ) : 40;
	$button_style  = wpdt_get_button_style( $custom['button_style'], $brand_color );

	// Process custom intro and footer text
	$custom_intro  = ! empty( $custom['email_intro'] ) ? wpdt_process_email_variables( $custom['email_intro'], $custom ) : '';
	$custom_footer = ! empty( $custom['footer_text'] ) ? wpdt_process_email_variables( $custom['footer_text'], $custom ) : '';

	$site_name = function_exists( 'get_bloginfo' )
		? get_bloginfo( 'name' )
		: 'WordPress Site';

	if ( function_exists( 'home_url' ) ) {
		$site_url = home_url();
	} elseif ( defined( 'WP_HOME' ) ) {
		$site_url = WP_HOME;
	} elseif ( defined( 'WP_SITEURL' ) ) {
		$site_url = WP_SITEURL;
	} else {
		$site_url = 'http://localhost';
	}

	$viewer_url = wpdt_get_viewer_base_url();
	$viewer_url_href = esc_url( $viewer_url );
	$button_style_attr = esc_attr( $button_style );
	$site_url_href = esc_url( $site_url );
	$site_url_label = esc_html( $site_url );

	// Error details with proper escaping
	$error_type    = wpdt_map_error_type( $error['type'] );
	$error_message = esc_html( $error['message'] );

	$error_file = esc_html( wpdt_sanitize_file_path( $error['file'] ) );

	$error_line    = (int) $error['line'];
	$timestamp     = esc_html( wp_date( 'Y-m-d H:i:s' ) );

	// Request information with sanitization
	$request_uri = isset( $_SERVER['REQUEST_URI'] )
		? esc_html( wp_unslash( $_SERVER['REQUEST_URI'] ) )
		: 'Unknown';

	// Only show path, not query parameters
	$request_uri_parts = explode( '?', $request_uri, 2 );
	$request_uri       = $request_uri_parts[0];

	$referrer = isset( $_SERVER['HTTP_REFERER'] )
		? esc_html( wp_unslash( $_SERVER['HTTP_REFERER'] ) )
		: 'Direct access';

	// User information
	$user_info = '';
	if ( function_exists( 'get_current_user_id' ) ) {
		$user_id = get_current_user_id();
		if ( $user_id ) {
			$user_info = '<p style="margin: 0 0 8px 0; color: #4b5563; font-size: 14px;"><strong>User ID:</strong> ' . (int) $user_id . '</p>';
		}
	}

	// Recovery mode section for fatal errors
	$recovery_section = '';
	if ( $custom['include_recovery'] && wpdt_is_recoverable_error( $error['type'] ) ) {
		$recovery_section = wpdt_get_recovery_section( $recovery_url, $custom );
	}

	// Build header HTML (with logo if provided, otherwise text)
	$header_html = '';
	if ( ! empty( $logo_url ) ) {
		$header_html = '<img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( $company_name ) . '" style="max-height: ' . esc_attr( $logo_height ) . 'px; max-width: 100%; height: auto; display: block; margin: 0 auto 12px auto;" />';
	}
	$header_html .= '<h1 style="margin: 0; color: #ffffff; font-size: 24px; font-weight: 600;">Error Notification</h1>';
	$header_html .= '<p style="margin: 8px 0 0 0; color: rgba(255,255,255,0.8); font-size: 14px;">' . esc_html( $company_name ) . '</p>';

	// Build intro HTML (if custom intro provided)
	$intro_html = '';
	if ( ! empty( $custom_intro ) ) {

		$intro_html = '<p style="margin: 0 0 20px 0; color: #374151; font-size: 16px; line-height: 1.6;">'
			. wp_kses( nl2br( $custom_intro ), array( 'br' => array() ) )
			. '</p>';
	}

	// Build custom footer HTML (if custom footer provided)
	$custom_footer_html = '';
	if ( ! empty( $custom_footer ) ) {
		$custom_footer_html  = '<div style="margin: 20px 0 0 0; padding: 16px; background-color: #f9fafb; border-radius: 4px; border-top: 1px solid #e5e7eb;">';
		$custom_footer_html .= '<p style="margin: 0; color: #4b5563; font-size: 13px; line-height: 1.6; text-align: center;">'
			. wp_kses( nl2br( $custom_footer ), array( 'br' => array() ) )
			. '</p>';
		$custom_footer_html .= '</div>';
	}

	// Build attribution HTML (show only if white-label mode is disabled)
	$attribution_html = '';
	if ( ! $custom['white_label_mode'] ) {
		$attribution_html = '<tr>';
		$attribution_html .= '<td style="background-color: #f9fafb; padding: 20px 30px; border-top: 1px solid #e5e7eb;">';
		$attribution_html .= '<p style="margin: 0 0 8px 0; color: #6b7280; font-size: 12px; text-align: center;">';
		$attribution_html .= 'This notification was sent by <strong>WP Debug Toolkit Pro</strong>';
		$attribution_html .= '</p>';
		$attribution_html .= '<p style="margin: 0; color: #6b7280; font-size: 12px; text-align: center;">';
		$attribution_html .= '<a href="' . $site_url . '/wp-admin/admin.php?page=wpdebugtoolkit" style="color: ' . $brand_color . '; text-decoration: none;">Configure notification settings</a>';
		$attribution_html .= '</p>';
		$attribution_html .= '</td>';
		$attribution_html .= '</tr>';
	}

	$html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error Notification</title>
</head>
<body style="margin: 0; padding: 0; font-family: {$font_family}; background-color: #f3f4f6;">
    <table role="presentation" style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 40px 20px;">
                <table role="presentation" style="max-width: {$email_width}; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">

                    <tr>
                        <td style="background: linear-gradient(135deg, {$brand_color} 0%, {$brand_color}dd 100%); padding: 30px; text-align: center; border-radius: 5px;">
                            {$header_html}
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 30px;">
                            {$intro_html}

                            <p style="margin: 0 0 20px 0; color: #374151; font-size: 16px; line-height: 1.5;">
                                An error has been detected on your WordPress site:
                            </p>

                            <table role="presentation" style="width: 100%; background-color: #fef2f2; border-radius: 8px; margin: 20px 0;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <p style="margin: 0 0 12px 0; color: #1f2937; font-size: 14px;">
                                            <strong style="color: #dc2626;">Error Type:</strong><br>
                                            <span style="font-family: 'Courier New', monospace; font-size: 13px;">{$error_type}</span>
                                        </p>
                                        <p style="margin: 0 0 12px 0; color: #1f2937; font-size: 14px;">
                                            <strong style="color: #dc2626;">Message:</strong><br>
                                            <span style="font-family: 'Courier New', monospace; font-size: 13px;">{$error_message}</span>
                                        </p>
                                        <p style="margin: 0 0 12px 0; color: #1f2937; font-size: 14px;">
                                            <strong style="color: #dc2626;">File:</strong><br>
                                            <span style="font-family: 'Courier New', monospace; font-size: 13px;">{$error_file}</span>
                                        </p>
                                        <p style="margin: 0 0 12px 0; color: #1f2937; font-size: 14px;">
                                            <strong style="color: #dc2626;">Line:</strong>
                                            <span style="font-family: 'Courier New', monospace; font-size: 13px;">{$error_line}</span>
                                        </p>
                                        <p style="margin: 0; color: #1f2937; font-size: 14px;">
                                            <strong style="color: #dc2626;">Time:</strong>
                                            <span style="font-family: 'Courier New', monospace; font-size: 13px;">{$timestamp}</span>
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" style="width: 100%; background-color: #f9fafb; border-radius: 8px; margin: 20px 0;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <h3 style="margin: 0 0 12px 0; color: #1f2937; font-size: 16px; font-weight: 600;">Request Details</h3>
                                        <p style="margin: 0 0 8px 0; color: #4b5563; font-size: 14px;">
                                            <strong>Request URI:</strong><br>
                                            <span style="font-family: 'Courier New', monospace; font-size: 13px;">{$request_uri}</span>
                                        </p>
                                        <p style="margin: 0 0 8px 0; color: #4b5563; font-size: 14px;">
                                            <strong>Referrer:</strong><br>
                                            <span style="font-family: 'Courier New', monospace; font-size: 13px;">{$referrer}</span>
                                        </p>
                                        {$user_info}
                                    </td>
                                </tr>
                            </table>

                            {$recovery_section}

                            <table role="presentation" style="width: 100%; margin: 30px 0;">
                                <tr>
                                    <td style="text-align: center;">
                                        <a href="{$viewer_url_href}" style="{$button_style_attr}">
                                            View Error Logs
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 20px 0 0 0; padding: 15px; background-color: #f9fafb; border-left: 3px solid {$brand_color}; border-radius: 4px; color: #4b5563; font-size: 13px; line-height: 1.6;">
                                <strong>Tip:</strong> The WP Debug Toolkit standalone viewer works even if WordPress is down.
                                You can view detailed error logs and debug information at any time.
                            </p>

                            {$custom_footer_html}
                        </td>
                    </tr>

                    {$attribution_html}

                </table>

                <table role="presentation" style="max-width: {$email_width}; margin: 20px auto 0;">
                    <tr>
                        <td style="text-align: center; padding: 0 20px;">
                            <p style="margin: 0; color: #9ca3af; font-size: 11px; line-height: 1.5;">
                                Site: <a href="{$site_url_href}" style="color: #6b7280; text-decoration: none;">{$site_url_label}</a>
                            </p>
                        </td>
                    </tr>
                </table>

            </td>
        </tr>
    </table>
</body>
</html>
HTML;

	return $html;
}

/**
 * Get site name for email notifications
 *
 * @return string Site name
 */
function wpdt_get_site_name() {
	if ( function_exists( 'get_bloginfo' ) ) {
		return get_bloginfo( 'name' );
	}

	if ( defined( 'WP_SITEURL' ) ) {
		return parse_url( WP_SITEURL, PHP_URL_HOST );
	}

	if ( defined( 'WP_HOME' ) ) {
		return parse_url( WP_HOME, PHP_URL_HOST );
	}

	return 'WordPress Site';
}

/**
 * Build email subject line
 *
 * @param array $error Error details from error_get_last()
 * @return string Email subject
 */
function wpdt_build_email_subject( $error ) {
	$site_name = wpdt_get_site_name();
	$error_type = wpdt_map_error_type( $error['type'] );

	return sprintf( '[%s] %s detected', $site_name, $error_type );
}

/**
 * Get WordPress recovery mode section HTML for fatal errors
 *
 * @param string|null $recovery_url   Optional recovery mode URL
 * @param array       $customization  Optional email customization settings
 * @return string HTML for recovery mode section
 */
function wpdt_get_recovery_section( $recovery_url = null, $customization = array() ) {
	// Check if WordPress recovery mode is available (WordPress 5.2+)
	if ( ! class_exists( 'WP_Recovery_Mode' ) ) {
		return '';
	}

	// Get custom button text
	$button_text = ! empty( $customization['recovery_button_text'] )
		? $customization['recovery_button_text']
		: 'Enter Recovery Mode';

	// Get brand color and button style from customization
	$brand_color  = ! empty( $customization['brand_color'] ) ? $customization['brand_color'] : '#e83f94';
	$button_style = ! empty( $customization['button_style'] ) ? $customization['button_style'] : 'gradient';
	$button_css   = wpdt_get_button_style( $button_style, $brand_color );

	if ( ! empty( $recovery_url ) ) {
		// Have recovery URL - show button
		$description = ! empty( $customization['recovery_description'] )
			? $customization['recovery_description']
			: 'This error prevents your site from loading normally. Use the recovery mode button below to access your WordPress admin safely and resolve the issue.';

		return '<table role="presentation" style="width: 100%; background-color: #e83f940d; border-radius: 8px; margin: 24px 0;">
                                <tr>
                                    <td style="padding: 24px;">
                                        <table role="presentation" style="width: 100%;">
                                            <tr>
                                                <td>
                                                    <h3 style="margin: 0 0 4px 0; color: #991b1b; font-size: 18px; font-weight: 700; display: flex; align-items: center;">
                                                        Fatal Error Detected
                                                    </h3>
                                                    <p style="margin: 0 0 16px 0; color: #7f1d1d; font-size: 14px; line-height: 1.6;">
                                                        ' . esc_html( $description ) . '
                                                    </p>

                                                    <table role="presentation" style="width: 100%; margin: 16px 0;">
                                                        <tr>
                                                            <td style="text-align: center;">
                                                                <a href="' . esc_url( $recovery_url ) . '" style="' . esc_attr( $button_css ) . '">
                                                                    ' . esc_html( $button_text ) . '
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    </table>

                                                    <div style="background-color: rgba(255, 255, 255, 0.6); border-radius: 6px; padding: 14px; margin: 16px 0;">
                                                        <p style="margin: 0 0 8px 0; color: #7f1d1d; font-size: 13px; font-weight: 600;">
                                                            What Recovery Mode Does:
                                                        </p>
                                                        <ul style="margin: 0; padding-left: 20px; color: #7f1d1d; font-size: 13px; line-height: 1.8;">
                                                            <li>Lets you access WordPress admin safely</li>
                                                            <li>Disables problematic plugins automatically</li>
                                                            <li>Allows you to troubleshoot without breaking your site further</li>
                                                            <li>Expires in 24 hours for security</li>
                                                        </ul>
                                                    </div>

                                                    <p style="margin: 12px 0 0 0; color: #991b1b; font-size: 12px; font-style: italic; text-align: center;">
                                                        This recovery link is single-use and will expire in 24 hours
                                                    </p>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>';
	}

	// No recovery URL - different default message (no mention of "button below")
	$description = ! empty( $customization['recovery_description'] )
		? $customization['recovery_description']
		: 'This is a fatal error that may prevent your site from loading. WordPress will send you a separate recovery mode email with a special link.';

	return '<table role="presentation" style="width: 100%; background-color: #e83f940d; border-radius: 8px; margin: 20px 0;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <h3 style="margin: 0 0 12px 0; color: #991b1b; font-size: 16px; font-weight: 600;">Fatal Error - Recovery Mode Available</h3>
                                        <p style="margin: 0 0 12px 0; color: #7f1d1d; font-size: 14px; line-height: 1.5;">
                                            ' . esc_html( $description ) . '
                                        </p>
                                        <p style="margin: 0; color: #7f1d1d; font-size: 14px; line-height: 1.5;">
                                            <strong>What to do:</strong> Check your email for a message from WordPress with the subject "Site Experiencing Technical Difficulties" which contains a recovery link to safely deactivate the problematic plugin or theme.
                                        </p>
                                    </td>
                                </tr>
                            </table>';
}

/**
 * Map PHP error code to human-readable string
 *
 * @param int $code PHP error code constant
 * @return string Human-readable error type
 */
function wpdt_map_error_type( $code ) {
	static $types = array(
		E_ERROR             => 'E_ERROR (Fatal Error)',
		E_WARNING           => 'E_WARNING (Warning)',
		E_PARSE             => 'E_PARSE (Parse Error)',
		E_NOTICE            => 'E_NOTICE (Notice)',
		E_CORE_ERROR        => 'E_CORE_ERROR (Core Error)',
		E_CORE_WARNING      => 'E_CORE_WARNING (Core Warning)',
		E_COMPILE_ERROR     => 'E_COMPILE_ERROR (Compile Error)',
		E_COMPILE_WARNING   => 'E_COMPILE_WARNING (Compile Warning)',
		E_USER_ERROR        => 'E_USER_ERROR (User Error)',
		E_USER_WARNING      => 'E_USER_WARNING (User Warning)',
		E_USER_NOTICE       => 'E_USER_NOTICE (User Notice)',
		2048                => 'E_STRICT (Strict)', // E_STRICT (deprecated in PHP 8.4)
		E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR (Recoverable Error)',
		E_DEPRECATED        => 'E_DEPRECATED (Deprecated)',
		E_USER_DEPRECATED   => 'E_USER_DEPRECATED (User Deprecated)',
	);

	return isset( $types[ $code ] ) ? $types[ $code ] : 'Unknown Error (' . (int) $code . ')';
}

/**
 * Generate unique hash for error deduplication
 *
 * Normalizes error messages to ensure similar errors get the same hash,
 * which improves rate limiting and prevents notification spam.
 *
 * @param array $error Error details from error_get_last()
 * @return string MD5 hash
 */
function wpdt_get_error_hash( $error ) {
	$message = isset( $error['message'] ) ? $error['message'] : '';

	$message = preg_replace( '/\n(Stack trace:|Trace de pile:|Stapelüberlauf:).*$/is', '', $message );
	$message = preg_replace( '/\n#\d+.*$/s', '', $message ); // Remove lines starting with #0, #1, etc.
	$message = trim( $message );

	// Normalize memory exhaustion errors
	if ( 0 === strpos( $message, 'Allowed memory' ) ) {
		$message = preg_replace( '/\s*\(.*?\)\s*/', '', $message );
	}

	// Normalize file operation warnings by removing dynamic parts
	$message = preg_replace( '/\((\/[^)]+)\)/', '()', $message );

	$hash_data = array(
		'type'    => isset( $error['type'] ) ? $error['type'] : 0,
		'message' => $message,
		'file'    => isset( $error['file'] ) ? $error['file'] : '',
		'line'    => isset( $error['line'] ) ? $error['line'] : 0,
	);

	$json = function_exists( 'wp_json_encode' )
		? wp_json_encode( $hash_data )
		: json_encode( $hash_data );

	return md5( $json );
}

/**
 * Get email width from settings
 *
 * @param string $width_setting Width setting (narrow|standard|wide)
 * @return string Width in pixels
 */
function wpdt_get_email_width( $width_setting ) {
	static $widths = array(
		'narrow'   => '500px',
		'standard' => '600px',
		'wide'     => '700px',
	);

	return isset( $widths[ $width_setting ] ) ? $widths[ $width_setting ] : $widths['standard'];
}

/**
 * Get email font family CSS
 *
 * @param string $font_setting Font setting (system|arial|helvetica|georgia|verdana)
 * @return string Font family CSS
 */
function wpdt_get_email_font( $font_setting ) {
	static $fonts = array(
		'system'     => '-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif',
		'arial'      => 'Arial, sans-serif',
		'helvetica'  => 'Helvetica, Arial, sans-serif',
		'georgia'    => 'Georgia, serif',
		'verdana'    => 'Verdana, Geneva, sans-serif',
	);

	return isset( $fonts[ $font_setting ] ) ? $fonts[ $font_setting ] : $fonts['system'];
}

/**
 * Process template variables in custom text
 *
 * @param string $text          Text with variables
 * @param array  $customization Customization settings
 * @return string Processed text
 */
function wpdt_process_email_variables( $text, $customization = array() ) {
	if ( empty( $text ) ) {
		return $text;
	}

	$site_name = ! empty( $customization['company_name'] )
		? $customization['company_name']
		: ( function_exists( 'get_bloginfo' ) ? get_bloginfo( 'name' ) : '' );

	$variables = array(
		'{site_name}'     => $site_name,
		'{site_url}'      => function_exists( 'home_url' ) ? home_url() : '',
		'{date}'          => function_exists( 'wp_date' ) ? wp_date( get_option( 'date_format' ) ) : date_i18n( get_option( 'date_format' ) ),
		'{time}'          => function_exists( 'wp_date' ) ? wp_date( get_option( 'time_format' ) ) : date_i18n( get_option( 'time_format' ) ),
		'{support_email}' => ! empty( $customization['support_email'] ) ? $customization['support_email'] : get_option( 'admin_email' ),
		'{support_url}'   => ! empty( $customization['support_url'] ) ? $customization['support_url'] : ( function_exists( 'home_url' ) ? home_url() : '' ),
	);

	return str_replace( array_keys( $variables ), array_values( $variables ), $text );
}

/**
 * Send email using PHP's native mail() function
 *
 * Fallback mail sending function when wp_mail() is unavailable or fails.
 * Used by both MU plugin and Error_Notifier service.
 *
 * @param string $to      Recipient email address
 * @param string $subject Email subject
 * @param string $message Email message (HTML)
 * @param array  $headers Email headers array
 * @return bool Success
 */
function wpdt_send_via_native_mail( $to, $subject, $message, $headers ) {
	// Validate recipient email
	if ( empty( $to ) || ( function_exists( 'is_email' ) && ! is_email( $to ) ) ) {
		error_log( 'WP Debug Toolkit: Invalid recipient email address: ' . $to );
		return false;
	}

	// Convert headers array to string if needed
	$headers_string = is_array( $headers ) ? implode( "\r\n", $headers ) : $headers;

	// Remove any newlines or carriage returns
	$subject = str_replace( array( "\r", "\n", "\r\n" ), '', $subject );

	return @mail( $to, $subject, $message, $headers_string );
}

/**
 * Get button style CSS from setting
 *
 * @param string $style       Button style (gradient|solid|outlined)
 * @param string $brand_color Brand color hex code
 * @return string Button CSS styles
 */
function wpdt_get_button_style( $style, $brand_color ) {
	if ( ! preg_match( '/^#[0-9a-fA-F]{3,6}$/', $brand_color ) ) {
		$brand_color = '#e83f94'; // Safe fallback
	}
	// Escape for HTML attribute
	$safe_color = esc_attr( $brand_color );

	$base_styles = 'display: inline-block; padding: 16px 40px; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 16px; text-transform: uppercase; letter-spacing: 0.5px;';

	switch ( $style ) {
		case 'solid':
			return $base_styles . ' background: ' . $safe_color . ';';
		case 'outlined':
			return $base_styles . ' background: transparent; color: ' . $safe_color . '; border: 2px solid ' . $safe_color . ';';
		case 'gradient':
		default:
			return $base_styles . ' background: linear-gradient(135deg, ' . $safe_color . ' 0%, ' . $safe_color . 'dd 100%);';
	}
}

/**
 * Build batch notification email subject
 *
 * Generates subject line for batch notifications with error count.
 *
 * @param int $error_count Number of errors in batch
 * @return string Email subject
 */
function wpdt_build_batch_email_subject( $error_count ) {
	$site_name = wpdt_get_site_name();

	// Pluralize "error"
	$error_label = $error_count === 1 ? 'error' : 'errors';

	return sprintf(
		'%d %s detected on %s',
		$error_count,
		$error_label,
		$site_name
	);
}

/**
 * Get error type badge color
 *
 * Returns appropriate color for error type badge based on severity.
 *
 * @param int $error_type PHP error constant
 * @return string Hex color code
 */
function wpdt_get_error_type_color( $error_type ) {
	// Use static array to avoid recreation on every call
	static $colors = array(
		E_ERROR             => '#dc2626', // Fatal
		E_PARSE             => '#dc2626', // Fatal
		E_USER_ERROR        => '#dc2626', // Fatal
		E_CORE_ERROR        => '#dc2626', // Fatal
		E_COMPILE_ERROR     => '#dc2626', // Fatal
		E_WARNING           => '#ea580c', // Warning
		E_USER_WARNING      => '#ea580c', // Warning
		E_CORE_WARNING      => '#ea580c', // Warning
		E_COMPILE_WARNING   => '#ea580c', // Warning
		E_NOTICE            => '#2563eb', // Notice
		E_USER_NOTICE       => '#2563eb', // Notice
		2048                => '#7c3aed', // E_STRICT (deprecated in PHP 8.4)
		E_DEPRECATED        => '#ca8a04', // Deprecated
		E_USER_DEPRECATED   => '#ca8a04', // Deprecated
		E_RECOVERABLE_ERROR => '#dc2626', // Recoverable
	);

	return isset( $colors[ $error_type ] ) ? $colors[ $error_type ] : '#6b7280';
}

/**
 * Get email header HTML
 *
 * @param array $customization Email customization settings
 * @return string HTML header content
 */
function wpdt_get_email_header( $customization = array() ) {
	$defaults = array(
		'company_name'  => '',
		'logo_url'      => '',
		'brand_color'   => '#e83f94',
		'email_width'   => 'standard',
		'font_family'   => 'system',
	);

	$custom = is_array( $customization ) ? array_merge( $defaults, $customization ) : $defaults;

	$company_name = ! empty( $custom['company_name'] )
		? $custom['company_name']
		: ( function_exists( 'get_bloginfo' ) ? get_bloginfo( 'name' ) : 'WordPress Site' );

	$brand_color = $custom['brand_color'];
	$email_width = wpdt_get_email_width( $custom['email_width'] );
	$font_family = wpdt_get_email_font( $custom['font_family'] );

	// Set logo URL
	$logo_url = ! empty( $custom['logo_url'] ) ? esc_url( $custom['logo_url'] ) : '';
	if ( empty( $logo_url ) ) {
		if ( defined( 'DBTK_DEBUG_TOOLKIT_URL' ) ) {
			$logo_url = DBTK_DEBUG_TOOLKIT_URL . 'assets/email-logo.png';
		} elseif ( function_exists( 'plugins_url' ) && defined( 'WP_PLUGIN_DIR' ) ) {
			$plugin_file = WP_PLUGIN_DIR . '/wpdebugtoolkit/wpdebugtoolkit.php';
			if ( file_exists( $plugin_file ) ) {
				$logo_url = plugins_url( 'assets/email-logo.png', $plugin_file );
			}
		}
	}

	$logo_height = ! empty( $custom['logo_height'] ) ? absint( $custom['logo_height'] ) : 40;

	// Build header HTML
	$header_html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error Notification</title>
</head>
<body style="margin: 0; padding: 0; font-family: ' . esc_attr( $font_family ) . '; background-color: #f3f4f6;">
    <table role="presentation" style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 40px 20px;">
                <table role="presentation" style="max-width: ' . esc_attr( $email_width ) . '; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <tr>
                        <td style="background: linear-gradient(135deg, ' . esc_attr( $brand_color ) . ' 0%, ' . esc_attr( $brand_color ) . 'dd 100%); padding: 30px; text-align: center;">';

	// Add logo if available
	if ( ! empty( $logo_url ) ) {
		$header_html .= '<img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( $company_name ) . '" style="max-height: ' . esc_attr( $logo_height ) . 'px; max-width: 100%; height: auto; display: block; margin: 0 auto 12px auto;" />';
	}

	$header_html .= '<h1 style="margin: 0; color: #ffffff; font-size: 24px; font-weight: 600;">Error Notification</h1>';
	$header_html .= '<p style="margin: 8px 0 0 0; color: rgba(255,255,255,0.8); font-size: 14px;">' . esc_html( $company_name ) . '</p>';
	$header_html .= '</td>
                    </tr>';

	return $header_html;
}

/**
 * Get email footer HTML
 *
 * @param array $customization Email customization settings
 * @return string HTML footer content
 */
function wpdt_get_email_footer( $customization = array() ) {
	// Load defaults
	$defaults = array(
		'brand_color'      => '#e83f94',
		'email_width'      => 'standard',
		'white_label_mode' => false,
	);

	$custom = is_array( $customization ) ? array_merge( $defaults, $customization ) : $defaults;

	$brand_color = $custom['brand_color'];
	$email_width = wpdt_get_email_width( $custom['email_width'] );

	// Get site URL
	if ( function_exists( 'home_url' ) ) {
		$site_url = home_url();
	} elseif ( defined( 'WP_HOME' ) ) {
		$site_url = WP_HOME;
	} elseif ( defined( 'WP_SITEURL' ) ) {
		$site_url = WP_SITEURL;
	} else {
		$site_url = 'http://localhost';
	}

	$viewer_url = wpdt_get_viewer_base_url();

	$footer_html = '';

	// Add attribution if not white-labeled
	if ( ! $custom['white_label_mode'] ) {
		$footer_html .= '<tr>';
		$footer_html .= '<td style="background-color: #f9fafb; padding: 20px 30px; border-top: 1px solid #e5e7eb;">';
		$footer_html .= '<p style="margin: 0 0 8px 0; color: #6b7280; font-size: 12px; text-align: center;">';
		$footer_html .= 'This notification was sent by <strong>WP Debug Toolkit Pro</strong>';
		$footer_html .= '</p>';
		$footer_html .= '<p style="margin: 0; color: #6b7280; font-size: 12px; text-align: center;">';
		$footer_html .= '<a href="' . esc_url( $site_url ) . '/wp-admin/admin.php?page=wpdebugtoolkit" style="color: ' . esc_attr( $brand_color ) . '; text-decoration: none;">Configure notification settings</a>';
		$footer_html .= '</p>';
		$footer_html .= '</td>';
		$footer_html .= '</tr>';
	}

	$footer_html .= '</table>

                <table role="presentation" style="max-width: ' . esc_attr( $email_width ) . '; margin: 20px auto 0;">
                    <tr>
                        <td style="text-align: center; padding: 0 20px;">
                            <p style="margin: 0; color: #9ca3af; font-size: 11px; line-height: 1.5;">
                                Site: <a href="' . esc_url( $site_url ) . '" style="color: #6b7280; text-decoration: none;">' . esc_html( $site_url ) . '</a>
                            </p>
                        </td>
                    </tr>
                </table>

            </td>
        </tr>
    </table>
</body>
</html>';

	return $footer_html;
}

/**
 * Build batch notification email HTML
 *
 * @param array $errors        Array of error arrays
 * @param array $customization Email customization settings
 * @return string HTML email content
 */
function wpdt_build_batch_notification_email_html( $errors, $customization = array() ) {
	if ( empty( $errors ) ) {
		return '';
	}

	$error_count = count( $errors );

	$intro_text = sprintf(
		'%d %s detected on your WordPress site. Details below:',
		$error_count,
		$error_count === 1 ? 'error was' : 'errors were'
	);

	$html = wpdt_get_email_header( $customization );

	$html .= '<tr>';
	$html .= '<td style="padding: 40px 60px; background: #ffffff;">';
	$html .= '<h1 style="margin: 0 0 30px 0; font-size: 28px; color: #1e293b; font-weight: 700; letter-spacing: -0.5px;">';
	$html .= sprintf( '%d Error%s Detected', $error_count, $error_count === 1 ? '' : 's' );
	$html .= '</h1>';
	$html .= '<p style="margin: 0 0 30px 0; font-size: 16px; line-height: 1.6; color: #475569;">';
	$html .= esc_html( $intro_text );
	$html .= '</p>';

	foreach ( $errors as $index => $error ) {
		$error_number = $index + 1;

		if ( $index > 0 ) {
			$html .= '<hr style="margin: 40px 0; border: none; border-top: 2px solid #e2e8f0;">';
		}

		// Error header
		$html .= '<div style="margin-bottom: 20px;">';
		$html .= '<h2 style="margin: 0 0 15px 0; font-size: 20px; color: #1e293b; font-weight: 600;">';
		$html .= sprintf( 'Error #%d', $error_number );
		$html .= '</h2>';

		// Error type badge
		$error_type_string = wpdt_map_error_type( $error['type'] );
		$badge_color = wpdt_get_error_type_color( $error['type'] );
		$html .= '<div style="display: inline-block; padding: 6px 14px; background: ' . esc_attr( $badge_color ) . '; color: #ffffff; font-size: 13px; font-weight: 600; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 15px;">';
		$html .= esc_html( $error_type_string );
		$html .= '</div>';

		// Error details
		$html .= '<div style="background: #f8fafc; border-left: 4px solid ' . esc_attr( $badge_color ) . '; padding: 20px; border-radius: 6px; margin-top: 15px;">';

		// Message
		$html .= '<p style="margin: 0 0 12px 0; font-size: 15px; color: #0f172a; font-weight: 600;">Message:</p>';
		$html .= '<p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #334155; word-break: break-word; font-family: \'Courier New\', Courier, monospace; background: #ffffff; padding: 12px; border-radius: 4px;">';
		$html .= esc_html( $error['message'] );
		$html .= '</p>';

		// File and line
		$html .= '<p style="margin: 0 0 6px 0; font-size: 14px; color: #475569;">';
		$html .= '<strong style="color: #0f172a;">File:</strong> ';
		$html .= '<code style="background: #ffffff; padding: 4px 8px; border-radius: 4px; font-size: 13px; color: #be123c;">';
		$html .= esc_html( wpdt_sanitize_file_path( $error['file'] ) );
		$html .= '</code>';
		$html .= '</p>';

		$html .= '<p style="margin: 0; font-size: 14px; color: #475569;">';
		$html .= '<strong style="color: #0f172a;">Line:</strong> ';
		$html .= '<code style="background: #ffffff; padding: 4px 8px; border-radius: 4px; font-size: 13px; color: #be123c;">';
		$html .= esc_html( $error['line'] );
		$html .= '</code>';
		$html .= '</p>';

		$html .= '</div>';
		$html .= '</div>';
	}

	$html .= '</td>';
	$html .= '</tr>';

	$html .= wpdt_get_email_footer( $customization );

	return $html;
}

