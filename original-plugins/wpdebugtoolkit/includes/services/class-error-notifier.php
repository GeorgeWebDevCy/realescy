<?php

namespace DebugToolkit\Services;

use DebugToolkit\Error_Handler;
use DebugToolkit\Constants;

// Include shared email helper functions
// Check if already loaded by MU-plugin 
if ( ! function_exists( 'wpdt_build_notification_email_html' ) ) {
	require_once Constants::DBTK_PATH . '/templates/mu-plugin/email-helpers.php';
}

/**
 * Error Notifier Service
 *
 * Provides admin interface for notification settings and history.
 *
 * This service doesn't handle error catching - that's handled by the MU-plugin
 * (templates/mu-plugin/wpdebugtoolkit-notifications.php) 
 *
 */
class Error_Notifier {

	/**
	 * History retention period 
	 */
	const HISTORY_RETENTION_DAYS = 7;

	/**
	 * Maximum number of history entries to keep
	 */
	const MAX_HISTORY_ENTRIES = 1000;

	/**
	 * Default rate limit 
	 */
	const DEFAULT_RATE_LIMIT = 3600; 

	/**
	 * Default global limit (emails per hour)
	 */
	const DEFAULT_GLOBAL_LIMIT = 10;

	/**
	 * @var array Notification settings
	 */
	private $settings = array();

	/**
	 * @var string Path to notification history file
	 */
	private $history_file;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->load_settings();
		$this->history_file = WP_CONTENT_DIR . '/debug-toolkit/notification-history.php';
	}

	/**
	 * Load settings from WordPress options
	 */
	private function load_settings() {
		$defaults = array(
			'enabled'            => false,
			'email'              => get_option( 'admin_email' ),
			'levels'             => array(
				E_ERROR      => true, 
				E_PARSE      => true, 
				E_USER_ERROR => true,  
				E_WARNING    => false, 
				E_NOTICE     => false, 
				E_DEPRECATED => false, 
				2048         => false, // E_STRICT (deprecated in PHP 8.4)
			),
			'rate_limit'         => self::DEFAULT_RATE_LIMIT,
			'global_limit'       => self::DEFAULT_GLOBAL_LIMIT,
			'include_backtrace'  => false,   
		);

		$saved          = get_option( 'wpdt_notification_settings', array() );
		$this->settings = array_merge( $defaults, $saved );

		if ( empty( $this->settings['email'] ) ) {
			$this->settings['email'] = get_option( 'admin_email' );
		}
	}

	/**
	 * Send email notification
	 *
	 * @param array $error Error details
	 * @return bool Success
	 */
	private function send_notification( $error ) {
		$subject = wpdt_build_email_subject( $error );
		$message = wpdt_build_notification_email_html( $error, null ); 
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		try {

			if ( function_exists( 'wp_mail' ) ) {
				$result = wp_mail( $this->settings['email'], $subject, $message, $headers );

				if ( ! $result ) {

					return wpdt_send_via_native_mail( $this->settings['email'], $subject, $message, $headers );
				}

				return $result;
			}

			return wpdt_send_via_native_mail( $this->settings['email'], $subject, $message, $headers );

		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e );
			return false;
		}
	}

	/**
	 * Load notification history from file
	 *
	 * @return array
	 */
	private function load_history() {
		if ( ! file_exists( $this->history_file ) ) {
			return array( 'notifications' => array() );
		}

		$content = file_get_contents( $this->history_file );
		if ( $content === false ) {
			return array( 'notifications' => array() );
		}

		// Strip PHP die guard prefix before parsing JSON
		$guard = "<?php die('Access denied.'); ?>\n";
		if ( strpos( $content, $guard ) === 0 ) {
			$content = substr( $content, strlen( $guard ) );
		}

		$history = json_decode( $content, true );
		if ( ! is_array( $history ) || ! isset( $history['notifications'] ) ) {
			return array( 'notifications' => array() );
		}

		return $history;
	}

	/**
	 * Get notification settings
	 *
	 * @return array
	 */
	public function get_settings() {
		return $this->settings;
	}

	/**
	 * Update notification settings
	 *
	 * @param array $settings New settings
	 * @return bool Success
	 */
	public function update_settings( $settings ) {
		$updated = update_option( 'wpdt_notification_settings', $settings );

		if ( $updated ) {
			$this->load_settings();
		}

		return $updated;
	}

	/**
	 * Get notification history
	 *
	 * @param int $limit Maximum number of entries to return
	 * @return array
	 */
	public function get_history( $limit = 100 ) {
		$history = $this->load_history();

		// Sort by timestamp descending 
		usort( $history['notifications'], function ( $a, $b ) {
			return $b['timestamp'] - $a['timestamp'];
		} );

		// Limit results
		if ( count( $history['notifications'] ) > $limit ) {
			$history['notifications'] = array_slice( $history['notifications'], 0, $limit );
		}

		return $history;
	}

	/**
	 * Send test notification
	 *
	 * @return bool Success
	 */
	public function send_test_notification() {
		if ( empty( $this->settings['email'] ) || ! is_email( $this->settings['email'] ) ) {
			Error_Handler::log( 'Test notification failed: No valid email configured', 'warning' );
			return false;
		}

		$test_error = array(
			'type'    => E_USER_NOTICE,
			'message' => 'This is a test notification from WP Debug Toolkit Pro',
			'file'    => __FILE__,
			'line'    => __LINE__,
		);

		return $this->send_notification( $test_error );
	}
}
