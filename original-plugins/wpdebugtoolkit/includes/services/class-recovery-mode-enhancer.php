<?php

namespace DebugToolkit\Services;

use DebugToolkit\Constants;
use DebugToolkit\Core;
use DebugToolkit\Error_Handler;

/**
 * Recovery Mode Enhancer Service
 *
 * Enhances WordPress recovery mode emails with WPDT info
 */
class Recovery_Mode_Enhancer {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_filter( 'recovery_mode_email', array( $this, 'enhance_recovery_email' ), 10, 2 );
		add_filter( 'recovery_email_debug_info', array( $this, 'add_debug_info' ), 10, 1 );
	}

	/**
	 * Enhance recovery mode email with WPDT info
	 *
	 * @param array  $email Email parameters
	 * @param string $url   Recovery mode URL
	 * @return array Modified email
	 */
	public function enhance_recovery_email( $email, $url ) {
		$viewer_url = $this->get_viewer_base_url();
		$admin_url  = admin_url( 'admin.php?page=wpdebugtoolkit' );

		$enhancement  = "\n\n";
		$enhancement .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
		$enhancement .= "WP DEBUG TOOLKIT PRO - ENHANCED ERROR INFORMATION\n";
		$enhancement .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

		$enhancement .= "VIEW DETAILED ERROR LOGS\n\n";
		$enhancement .= "The WP Debug Toolkit standalone viewer provides detailed error\n";
		$enhancement .= "information and works even if WordPress is completely down:\n\n";
		$enhancement .= $viewer_url . "\n\n";

		$enhancement .= "The standalone viewer shows:\n";
		$enhancement .= "  - Complete error logs with stack traces\n";
		$enhancement .= "  - Exact file and line number where error occurred\n";
		$enhancement .= "  - Recent error history and patterns\n";
		$enhancement .= "  - Database query performance issues\n";
		$enhancement .= "  - Advanced debugging tools\n\n";

		$enhancement .= "RECOMMENDED NEXT STEPS\n\n";
		$enhancement .= "1. Visit the standalone viewer to see full error details:\n";
		$enhancement .= "   " . $viewer_url . "\n\n";

		$enhancement .= "2. Use the recovery link above to safely access your site\n\n";

		$enhancement .= "3. Once recovered, check your error notification settings:\n";
		$enhancement .= "   " . $admin_url . "\n\n";

		$enhancement .= "WHY THIS ERROR OCCURRED\n\n";
		$enhancement .= "WordPress detected a fatal error that prevented your site from\n";
		$enhancement .= "loading properly. This is usually caused by:\n\n";
		$enhancement .= "  - A recently activated or updated plugin\n";
		$enhancement .= "  - A theme incompatibility\n";
		$enhancement .= "  - A PHP version mismatch\n";
		$enhancement .= "  - A memory limit issue\n\n";

		$enhancement .= "ABOUT THE STANDALONE VIEWER\n\n";
		$enhancement .= "Unlike other debugging tools, the WP Debug Toolkit viewer:\n\n";
		$enhancement .= "  - Works independently of WordPress (no WordPress = no problem)\n";
		$enhancement .= "  - Requires no WordPress login (uses separate authentication)\n";
		$enhancement .= "  - Provides real-time error monitoring\n";
		$enhancement .= "  - Shows historical error patterns\n";
		$enhancement .= "  - Includes advanced filtering and search\n\n";

		$enhancement .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
		$enhancement .= "This enhanced notification is provided by WP Debug Toolkit Pro\n";
		$enhancement .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

		// Append to the WordPress message
		if ( isset( $email['message'] ) ) {
			$email['message'] .= $enhancement;
		}

		return $email;
	}

	/**
	 * Add additional debug information to recovery email
	 *
	 * @param array $debug_info Existing debug info
	 * @return array Modified debug info
	 */
	public function add_debug_info( $debug_info ) {
		// Add WP Debug Toolkit specific debug info
		$debug_info['wpdt_version'] = 'WP Debug Toolkit Pro v' . Constants::DBTK_VERSION;

		// Check if standalone viewer is installed
		$viewer_path                              = trailingslashit( ABSPATH ) . $this->get_viewer_slug() . '/index.php';
		$viewer_installed                         = file_exists( $viewer_path );
		$debug_info['wpdt_viewer_installed']      = $viewer_installed ? 'Yes' : 'No';

		// Check if error notifications are enabled
		$notification_settings                    = get_option( 'wpdt_notification_settings', array() );
		$notifications_enabled                    = ! empty( $notification_settings['enabled'] );
		$debug_info['wpdt_notifications_enabled'] = $notifications_enabled ? 'Yes' : 'No';

		// Check if MU-plugin is installed
		$mu_plugin_installed                      = file_exists( WP_CONTENT_DIR . '/mu-plugins/' . Constants::DBTK_MU_PLUGIN_FILE );
		$debug_info['wpdt_mu_plugin_installed']   = $mu_plugin_installed ? 'Yes' : 'No';

		// Check if query logging is enabled
		$query_logger = Core::get_service( 'query_logger' );
		if ( $query_logger ) {
			$query_logging_enabled                    = $query_logger->is_enabled();
			$debug_info['wpdt_query_logging_enabled'] = $query_logging_enabled ? 'Yes' : 'No';
		}

		return $debug_info;
	}

	/**
	 * Get the current viewer slug.
	 *
	 * @return string
	 */
	private function get_viewer_slug(): string {
		try {
			$manager = Core::get_service( 'viewer_manager' );
			if ( $manager ) {
				return $manager->get_viewer_url();
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'Failed to retrieve viewer slug for recovery email' );
		}

		$slug = get_option( 'debug_toolkit_viewer_custom_url', Constants::DBTK_VIEWER_DIR );
		if ( ! is_string( $slug ) ) {
			$slug = Constants::DBTK_VIEWER_DIR;
		}

		$slug = trim( $slug );
		$slug = trim( $slug, '/' );

		if ( $slug === '' ) {
			$slug = Constants::DBTK_VIEWER_DIR;
		}

		return preg_replace( '/[^a-zA-Z0-9_-]/', '', $slug ) ?: Constants::DBTK_VIEWER_DIR;
	}

	/**
	 * Build the absolute viewer base URL.
	 *
	 * @return string
	 */
	private function get_viewer_base_url(): string {
		return trailingslashit( home_url( '/' . $this->get_viewer_slug() ) );
	}
}
