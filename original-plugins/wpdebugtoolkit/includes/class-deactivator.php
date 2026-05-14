<?php

namespace DebugToolkit;

use DebugToolkit\Error_Handler;
use DebugToolkit\Filesystem_Utils;
use DebugToolkit\Constants;
use DebugToolkit\Services\Debug_Manager;

/**
 * Fired during plugin deactivation
 */
class Deactivator {

    /**
     * Deactivate the plugin
     */
    public static function deactivate(): void {

        Error_Handler::unregister_error_handler();

        wp_clear_scheduled_hook( 'dbtk_daily_log_cleanup' );

        self::remove_db_dropin_if_ours();
        self::remove_viewer();
        self::reset_debug_settings();
    }

    /**
     * Remove the external viewer if it exists
     */
    private static function remove_viewer(): void {
        try {
            $viewer_manager = new Services\Viewer_Manager();
            $viewer_manager->remove();
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Deactivator Remove Viewer');
            
            $viewer_dir = trailingslashit(ABSPATH) . self::get_viewer_slug();
            if (file_exists($viewer_dir)) {
                Filesystem_Utils::recursively_delete_directory($viewer_dir, true);
            }
        }
        
        update_option('debug_toolkit_viewer_installed', false);
    }

    /**
     * Reset debug settings on deactivation
     *
     * @return void
     */
    private static function reset_debug_settings() {
        try {
            $config_file = Filesystem_Utils::get_debug_config_path();
            if (!$config_file || !file_exists($config_file)) {
                return;
            }

            Filesystem_Utils::with_writable_file($config_file, function($config_file) {
                $backup_file = Filesystem_Utils::get_config_backup_path( $config_file );
                if (file_exists($backup_file) && is_readable($backup_file)) {
                    Error_Handler::fs_operation(
                        function() use ($backup_file, $config_file) {
                            return copy($backup_file, $config_file);
                        },
                        __('Failed to restore backup of wp-config.php during deactivation.', 'wpdebugtoolkit'),
                        true
                    );

                    Error_Handler::fs_operation(
                        function() use ($backup_file) {
                            return unlink($backup_file);
                        },
                        __('Failed to remove backup file after restoration.', 'wpdebugtoolkit'),
                        true
                    );

                    // Clean up legacy backup location (SEC-073).
                    $legacy_backup = $config_file . '.wpdebugtoolkit-backup';
                    if ( file_exists( $legacy_backup ) ) {
                        @unlink( $legacy_backup );
                    }

                    self::clean_up_options();
                    return;
                }

                // If no backup file, manually clean up the constants
                self::cleanup_debug_constants($config_file);
                self::clean_up_options();
            });

        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Deactivation');
        }
    }
    
    /**
     * Clean up debug constants
     *
     * @param string $config_file Path to wp-config.php
     */
    private static function cleanup_debug_constants($config_file): void {
        try {
            $config_content = Error_Handler::fs_operation(
                function() use ($config_file) {
                    return file_get_contents($config_file);
                },
                __('Failed to read wp-config.php file content during cleanup.', 'wpdebugtoolkit')
            );
            
            $debug_constants = [
                'WP_DEBUG' => get_option('debug_toolkit_wp_debug_original', false),
                'WP_DEBUG_DISPLAY' => get_option('debug_toolkit_wp_debug_display_original', false),
                'WP_DEBUG_LOG' => get_option('debug_toolkit_wp_debug_log_original', false)
            ];
            
            // GridPane REQUIRES WP_DEBUG to be true or it makes the site explode
            if (Filesystem_Utils::is_gridpane()) {
                $debug_constants['WP_DEBUG'] = true;
            }
            
            // Remove all instances of debug constants
            foreach (array_keys($debug_constants) as $constant) {
                $config_content = self::remove_all_constant_definitions($config_content, $constant);
            }
            
            foreach ($debug_constants as $constant => $original_value) {
                if ($original_value !== false) {
                    $config_content = self::add_constant_definition($config_content, $constant, $original_value);
                }
            }
            
            Error_Handler::fs_operation(
                function() use ($config_file, $config_content) {
                    $result = @file_put_contents($config_file, $config_content);
                    
                    if ($result === false) {

                        $handle = @fopen($config_file, 'w');
                        if ($handle !== false) {
                            $write_result = @fwrite($handle, $config_content);
                            @fclose($handle);
                            return $write_result !== false;
                        }
                        return false;
                    }
                    return true;
                },
                __('Failed to write cleaned wp-config.php during deactivation.', 'wpdebugtoolkit'),
                true
            );
            
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Debug Constants Cleanup');
        }
    }
    
    /**
     * Remove all definitions of a constant
     *
     * @param string $content The config file content
     * @param string $constant The constant name to remove
     *
     * @return null|string The cleaned content
     */
    private static function remove_all_constant_definitions($content, $constant): ?string {
        $patterns = [
            // Active define statements
            "/^\s*define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*[^)]+\s*\)\s*;\s*$/m",
            // Commented define statements (double slash)
            "/^\s*\/\/\s*define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*[^)]+\s*\)\s*;\s*$/m",
            // Commented define statements (hash)
            "/^\s*#\s*define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*[^)]+\s*\)\s*;\s*$/m",
            // Wrapped defines (GridPane style)
            "/if\s*\(\s*!\s*defined\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*\)\s*\)\s*{\s*define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*[^)]+\s*\)\s*;\s*}/s",
            // Empty wrapped defines that might be left behind
            "/if\s*\(\s*!\s*defined\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*\)\s*\)\s*{\s*}/s"
        ];
        
        foreach ($patterns as $pattern) {
            $content = preg_replace($pattern, '', $content);
        }
        
        // Clean up excessive blank lines
        $content = preg_replace("/\n{3,}/", "\n\n", $content);
        
        return $content;
    }
    
    /**
     * Add a constant definition to the config content
     * 
     * @param string $content The config file content
     * @param string $constant The constant name
     * @param mixed $value The constant value
     * @return string The updated content
     */
    private static function add_constant_definition($content, $constant, $value) {
        $value_string = is_bool($value) ? ($value ? 'true' : 'false') : $value;
        
        // For GridPane, use wrapped format to match their style
        if (Filesystem_Utils::is_gridpane() && $constant === 'WP_DEBUG') {
            $definition = sprintf("if ( ! defined( '%s' ) ) {\n    define( '%s', %s );\n}", $constant, $constant, $value_string);
        } else {
            $definition = sprintf("define('%s', %s);", $constant, $value_string);
        }
        
        if (Filesystem_Utils::is_gridpane() && $constant === 'WP_DEBUG') {
            $include_pattern = "/include\s+__DIR__\s*\.\s*['\"]\/secure-debug\.php['\"]\s*;/";
            if (preg_match($include_pattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
                $pos = $matches[0][1];
                return substr_replace($content, $definition . "\n\n", $pos, 0);
            }
        }
        
        // Find the best insertion point for other constants
        $insertion_markers = [
            "/* That's all",
            "/* That's It. Pencils down",
            "require_once(ABSPATH . 'wp-settings.php');",
            "require_once ABSPATH . 'wp-settings.php';",
            "?>"
        ];
        
        foreach ($insertion_markers as $marker) {
            $pos = strpos($content, $marker);
            if ($pos !== false) {
                return substr_replace($content, "\n" . $definition . "\n", $pos, 0);
            }
        }
        
        // Fallback: add to the end
        if (substr($content, -1) !== "\n") {
            $content .= "\n";
        }
        return $content . $definition . "\n";
    }
    
    /**
     * Clean up options
     */
    private static function clean_up_options(): void {
        $options_to_delete = [
            'debug_toolkit_wp_debug_original',
            'debug_toolkit_wp_debug_display_original',
            'debug_toolkit_wp_debug_log_original',
        ];
        
        foreach ($options_to_delete as $option) {
            delete_option($option);
        }
    }

    /**
     * Retrieve the viewer slug even if the viewer manager fails.
     *
     * @return string
     */
    private static function get_viewer_slug(): string {
        try {
            $viewer_manager = new Services\Viewer_Manager();
            return $viewer_manager->get_viewer_url();
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Deactivator Viewer Slug');
        }

        $slug = get_option('debug_toolkit_viewer_custom_url', Constants::DBTK_VIEWER_DIR);
        if (!is_string($slug)) {
            $slug = Constants::DBTK_VIEWER_DIR;
        }

        $slug = trim($slug);
        $slug = trim($slug, '/');

        if ($slug === '') {
            $slug = Constants::DBTK_VIEWER_DIR;
        }

        return preg_replace('/[^a-zA-Z0-9_-]/', '', $slug) ?: Constants::DBTK_VIEWER_DIR;
    }

    /**
     * Remove the db.php drop-in if it belongs to this plugin.
     *
     * Checks for our signature comment before deleting so we never
     * remove a drop-in installed by another plugin.
     */
    private static function remove_db_dropin_if_ours(): void {
        $db_file = WP_CONTENT_DIR . '/db.php';

        if ( ! file_exists( $db_file ) ) {
            return;
        }

        $content = @file_get_contents( $db_file );
        if ( $content !== false && strpos( $content, 'WP Debug Toolkit Database Drop-in' ) !== false ) {
            @unlink( $db_file );
        }
    }
} 