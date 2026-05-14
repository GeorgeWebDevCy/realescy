<?php

namespace DebugToolkit;

use DebugToolkit\Error_Handler;
use DebugToolkit\Filesystem_Utils;

/**
 * Fired during plugin uninstallation.
 */
class Uninstaller {
    /**
     * Uninstall the plugin.
     */
    public static function uninstall(): void {

        Deactivator::deactivate();

        self::delete_options();

        self::remove_upload_directory();

        self::remove_debug_toolkit_directory();

        self::remove_mu_plugin();
    }

    /**
     * Delete all plugin options and transients.
     */
    private static function delete_options(): void {
        $options = [
            // Core debug settings (debug_toolkit_ prefix).
            'debug_toolkit_debug_enabled',
            'debug_toolkit_debug_display',
            'debug_toolkit_debug_log',
            'debug_toolkit_enabled',
            'debug_toolkit_viewer_password',
            'debug_toolkit_viewer_installed',
            'debug_toolkit_custom_config_path',
            'debug_toolkit_custom_log_path',
            'debug_toolkit_custom_log_path_override',
            'debug_toolkit_use_custom_paths',
            'debug_toolkit_viewer_password_hash',
            'debug_toolkit_viewer_password_protection_enabled',
            'debug_toolkit_viewer_custom_url',
            'debug_toolkit_log_level',
            'debug_toolkit_trusted_proxy_ips',
            // Original-value backups (debug_toolkit_ prefix).
            'debug_toolkit_wp_debug_original',
            'debug_toolkit_wp_debug_display_original',
            'debug_toolkit_wp_debug_log_original',
            // License (debug_toolkit_ prefix).
            'debug_toolkit_license_status',
            'debug_toolkit_license_last_check',
            // License (dbtk_ prefix).
            'dbtk_license',
            'dbtk_product_activation',
            // Query logging (dbtk_ prefix).
            'dbtk_query_logging_enabled',
            'dbtk_query_log_key',
            'dbtk_always_log_queries',
            'dbtk_recording_meta',
            'dbtk_recording_tokens',
            // Settings manager (dbtk_ prefix).
            'dbtk_query_log_retention_days',
            'dbtk_error_log_retention_days',
            'dbtk_auto_cleanup_enabled',
            'dbtk_error_log_max_size_mb',
            'dbtk_query_log_max_size_mb',
            'dbtk_error_log_cleanup_method',
            'dbtk_archived_log_retention_days',
            'dbtk_error_log_truncate_keep_mb',
            'dbtk_enable_memory_limit',
            'dbtk_memory_limit',
            'dbtk_enable_upload_limit',
            'dbtk_upload_max_filesize',
            'dbtk_max_execution_time',
            'dbtk_last_cleanup_timestamp',
            // MU-plugin (dbtk_ prefix).
            'dbtk_recovery_fallback_last_sent',
            // Notifications (wpdt_ prefix).
            'wpdt_notification_settings',
            'wpdt_email_customization',
            // UI preferences (wpdebugtoolkit_ prefix).
            'wpdebugtoolkit_menu_location',
            'wpdebugtoolkit_show_admin_bar',
            'wpdebugtoolkit_show_partner_discounts',
            'wpdebugtoolkit_notifications_enabled',
            'wpdebugtoolkit_notification_email',
            'wpdebugtoolkit_notification_levels',
        ];

        foreach ( $options as $option ) {
            delete_option( $option );
        }

        // MU-plugin recovery fallback rate-limit option
        delete_option('dbtk_recovery_fallback_last_sent');

        self::delete_transients();
    }

    /**
     * Delete all plugin transients.
     */
    private static function delete_transients(): void {
        // Literal transients.
        delete_transient( 'dbtk_cleanup_lock' );
        delete_transient( 'dbtk_recording_until' );
        delete_transient( 'dbtk_license_cache' );
        delete_transient( 'wpdt_test_notification_global' );
        delete_transient( 'wpdt_test_email_global' );

        // Dynamic transients — clean up via targeted SQL.
        global $wpdb;
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wpdt_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_wpdt_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_dbtk_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_dbtk_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_edd_sl_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_edd_sl_%'" );
    }

    /**
     * Remove plugin upload directory
     */
    private static function remove_upload_directory(): void {
        $upload_dir = wp_upload_dir();
        $plugin_upload_dir = $upload_dir['basedir'] . '/wpdebugtoolkit';

        if (file_exists($plugin_upload_dir)) {
            Filesystem_Utils::recursively_delete_directory($plugin_upload_dir, true);
        }
    }

    /**
     * Remove the debug-toolkit data directory.
     *
     * Contains config backups (SEC-073) and notification history (SEC-130).
     */
    private static function remove_debug_toolkit_directory(): void {
        $dir = WP_CONTENT_DIR . '/debug-toolkit/';
        if ( is_dir( $dir ) ) {
            Filesystem_Utils::recursively_delete_directory( $dir, true );
        }
    }

    /**
     * Remove MU-plugin and related files
     * This removes all MU-plugin files installed by our notification system.
     */
    private static function remove_mu_plugin(): void {
        try {

            $installer = new Services\MU_Plugin_Installer();

            if ( $installer->is_fully_installed() ) {
                $result = $installer->remove();

                if ( $result['success'] ) {
                    Error_Handler::log( 'MU-plugin removed during uninstall', 'info' );
                } else {

                    Error_Handler::log(
                        'Failed to remove MU-plugin during uninstall: ' . $result['message'],
                        'warning'
                    );
                }
            }
        } catch ( \Exception $e ) {

            Error_Handler::log_exception( $e, 'Uninstaller MU-Plugin Removal' );
        }
    }
} 