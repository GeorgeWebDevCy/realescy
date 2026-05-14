<?php
/**
 * Custom Fatal Error Handler Drop-in for WP Debug Toolkit Pro
 *
 * WordPress will use this instead of the default WP_Fatal_Error_Handler.
 * This thin wrapper ensures error notifications are sent during fatal errors.
 *
 * @package WP_Debug_Toolkit_Pro
 * @since 1.0.0
 */

// Load WordPress's default fatal error handler
require_once ABSPATH . WPINC . '/class-wp-fatal-error-handler.php';

/**
 * Custom Fatal Error Handler
 *
 * Extends WordPress's default handler to integrate with WP Debug Toolkit
 * notification system. All business logic is in the MU-plugin.
 */
class WPDT_Custom_Fatal_Error_Handler extends WP_Fatal_Error_Handler {

	/**
	 * Handle fatal error
	 *
	 * Calls parent handler first, then delegates to MU-plugin for notifications.
	 */
	public function handle() {
		// Let WordPress handle the error first (recovery mode, etc.)
		parent::handle();

		// Delegate notification logic to MU-plugin
		if ( class_exists( 'WPDT_Error_Notification_Handler' ) ) {
			WPDT_Error_Notification_Handler::send_notification_for_fatal_error();
		}
	}
}

// Return handler instance for WordPress to use
return new WPDT_Custom_Fatal_Error_Handler();
