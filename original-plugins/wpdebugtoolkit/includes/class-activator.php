<?php

namespace DebugToolkit;

use DebugToolkit\Filesystem_Utils;

/**
 * Plugin activation
 */
class Activator {

    /**
     * Activate the plugin
     */
    public static function activate(): void {

        self::create_directories();

        self::set_default_options();

        self::configure_debug_settings();

        self::schedule_cleanup_task();
    }

    /**
     * Configure debug settings
     *
     * @return void
     */
    private static function configure_debug_settings() {
        try {

            $config_file = Filesystem_Utils::get_debug_config_path();
            
            if (!$config_file) {
                return;
            }
            
            // Create a backup
            $backup_file = Filesystem_Utils::get_config_backup_path( $config_file );
            if (!file_exists($backup_file) && is_readable($config_file)) {
                Error_Handler::fs_operation(
                    function() use ($config_file, $backup_file) {
                        $copied = copy($config_file, $backup_file);
                        if ($copied) {
                            chmod($backup_file, 0600);
                        }
                        return $copied;
                    },
                    __('Failed to create backup of wp-config.php during activation.', 'wpdebugtoolkit'),
                    true
                );
            }

            // Migrate legacy backup from web root (SEC-073).
            $legacy_backup = $config_file . '.wpdebugtoolkit-backup';
            if ( file_exists( $legacy_backup ) ) {
                if ( ! file_exists( $backup_file ) ) {
                    @copy( $legacy_backup, $backup_file );
                }
                @unlink( $legacy_backup );
            }
            
            // Store original values of debug constants
            $debug_constants = ['WP_DEBUG', 'WP_DEBUG_DISPLAY', 'WP_DEBUG_LOG'];
            foreach ($debug_constants as $constant) {
                $option_key = 'debug_toolkit_' . strtolower($constant) . '_original';
                
                // Only store if we haven't stored it
                if (get_option($option_key) === false) {
                    if (defined($constant)) {
                        update_option($option_key, constant($constant));
                    } else {
                        update_option($option_key, false);
                    }
                }
            }
            
            // Don't modify wp-config.php on activation - only create backups
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Activation');
        }
    }

    /**
     * Create directories
     */
    private static function create_directories(): void {
        $upload_dir = wp_upload_dir();
        $plugin_upload_dir = $upload_dir['basedir'] . '/wpdebugtoolkit';
        
        try {
            Filesystem_Utils::ensure_directory($plugin_upload_dir);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Plugin Directory Creation');
        }
    }

    /**
     * Set default options
     */
    private static function set_default_options(): void {
        $defaults = [
            'debug_enabled' => false,
            'debug_display' => false,
            'debug_log' => false,
            'viewer_password' => '',
            'viewer_installed' => false,
        ];

        foreach ($defaults as $key => $value) {
            if (get_option('debug_toolkit_' . $key) === false) {
                add_option('debug_toolkit_' . $key, $value);
            }
        }
    }
    
    /**
     * Schedule daily log cleanup task
     *
     * @return void
     */
    private static function schedule_cleanup_task(): void {
        if (!wp_next_scheduled('dbtk_daily_log_cleanup')) {
            wp_schedule_event(time(), 'daily', 'dbtk_daily_log_cleanup');
            Error_Handler::log('Scheduled daily log cleanup task', 'Activation');
        }
    }
} 