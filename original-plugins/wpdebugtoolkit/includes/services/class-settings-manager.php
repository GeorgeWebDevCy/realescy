<?php
namespace DebugToolkit\Services;

/**
 * Settings Manager Service
 * @package DebugToolkit\Services
 */
class Settings_Manager {

    /**
     * Constructor - Initialize hooks
     */
    public function __construct() {
    }

    /**
     * Get all plugin settings grouped by category
     *
     * @return array Settings data
     */
    public function get_all_settings() {
        return [
            'logs' => [
                'query_log_retention_days' => (int) get_option('dbtk_query_log_retention_days', 30),
                'error_log_retention_days' => (int) get_option('dbtk_error_log_retention_days', 30),
                'auto_cleanup_enabled' => (bool) get_option('dbtk_auto_cleanup_enabled', true),
                'error_log_max_size_mb' => (int) get_option('dbtk_error_log_max_size_mb', 50),
                'query_log_max_size_mb' => (int) get_option('dbtk_query_log_max_size_mb', 100),
                'error_log_cleanup_method' => get_option('dbtk_error_log_cleanup_method', 'archive'),
                'archived_log_retention_days' => (int) get_option('dbtk_archived_log_retention_days', 90),
                'error_log_truncate_keep_mb' => (int) get_option('dbtk_error_log_truncate_keep_mb', 10),
            ],
            'php' => [
                'memory_limit_enabled' => (bool) get_option('dbtk_enable_memory_limit', false),
                'memory_limit' => get_option('dbtk_memory_limit', '256M'),
                'upload_limit_enabled' => (bool) get_option('dbtk_enable_upload_limit', false),
                'upload_max_filesize' => get_option('dbtk_upload_max_filesize', '64M'),
            ],
            'current' => $this->get_current_php_limits(),
        ];
    }

    /**
     * Get current PHP limits from runtime
     *
     * @return array Current PHP configuration
     */
    public function get_current_php_limits() {
        return [
            'memory_limit' => ini_get('memory_limit'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_upload_size' => size_format(wp_max_upload_size()),
            'wp_memory_limit' => defined('WP_MEMORY_LIMIT') ? WP_MEMORY_LIMIT : 'not set',
        ];
    }

    /**
     * Update log retention settings
     *
     * @param array $settings Settings to update
     * @return array Result with success status
     */
    public function update_log_retention($settings) {
        $results = [];
        $has_failures = false;

        if (isset($settings['query_log_retention_days'])) {
            $days = (int) $settings['query_log_retention_days'];

            if ($days < 0 || $days > 365) {
                $results['query_log_retention_days'] = [
                    'success' => false,
                    'message' => 'Query log retention must be between 0 and 365 days',
                ];
                $has_failures = true;
            } else {
                update_option('dbtk_query_log_retention_days', $days);
                $results['query_log_retention_days'] = [
                    'success' => true,
                    'message' => sprintf('Query log retention set to %d days', $days),
                ];
            }
        }

        if (isset($settings['error_log_retention_days'])) {
            $days = (int) $settings['error_log_retention_days'];

            if ($days < 0 || $days > 365) {
                $results['error_log_retention_days'] = [
                    'success' => false,
                    'message' => 'Error log retention must be between 0 and 365 days',
                ];
                $has_failures = true;
            } else {
                update_option('dbtk_error_log_retention_days', $days);
                $results['error_log_retention_days'] = [
                    'success' => true,
                    'message' => sprintf('Error log retention set to %d days', $days),
                ];
            }
        }

        if (isset($settings['auto_cleanup_enabled'])) {
            $enabled = (bool) $settings['auto_cleanup_enabled'];
            update_option('dbtk_auto_cleanup_enabled', $enabled);
            $results['auto_cleanup_enabled'] = [
                'success' => true,
                'message' => $enabled ? 'Automatic cleanup enabled' : 'Automatic cleanup disabled',
            ];
        }

        if (isset($settings['error_log_max_size_mb'])) {
            $size = (int) $settings['error_log_max_size_mb'];

            if ($size < 1 || $size > 1000) {
                $results['error_log_max_size_mb'] = [
                    'success' => false,
                    'message' => 'Error log max size must be between 1 and 1000 MB',
                ];
                $has_failures = true;
            } else {
                update_option('dbtk_error_log_max_size_mb', $size);
                $results['error_log_max_size_mb'] = [
                    'success' => true,
                    'message' => sprintf('Error log max size set to %d MB', $size),
                ];
            }
        }

        if (isset($settings['query_log_max_size_mb'])) {
            $size = (int) $settings['query_log_max_size_mb'];

            if ($size < 1 || $size > 5000) {
                $results['query_log_max_size_mb'] = [
                    'success' => false,
                    'message' => 'Query log max size must be between 1 and 5000 MB',
                ];
                $has_failures = true;
            } else {
                update_option('dbtk_query_log_max_size_mb', $size);
                $results['query_log_max_size_mb'] = [
                    'success' => true,
                    'message' => sprintf('Query log max size set to %d MB', $size),
                ];
            }
        }

        if (isset($settings['error_log_cleanup_method'])) {
            $method = $settings['error_log_cleanup_method'];

            // Validate cleanup method
            $valid_methods = ['delete', 'archive', 'truncate'];
            if (!in_array($method, $valid_methods)) {
                $results['error_log_cleanup_method'] = [
                    'success' => false,
                    'message' => 'Invalid cleanup method. Must be delete, archive, or truncate.',
                ];
                $has_failures = true;
            } else {
                update_option('dbtk_error_log_cleanup_method', $method);
                $results['error_log_cleanup_method'] = [
                    'success' => true,
                    'message' => sprintf('Error log cleanup method set to "%s"', $method),
                ];
            }
        }

        if (isset($settings['archived_log_retention_days'])) {
            $days = (int) $settings['archived_log_retention_days'];

            if ($days < 0 || $days > 365) {
                $results['archived_log_retention_days'] = [
                    'success' => false,
                    'message' => 'Archived log retention must be between 0 and 365 days',
                ];
                $has_failures = true;
            } else {
                update_option('dbtk_archived_log_retention_days', $days);
                $results['archived_log_retention_days'] = [
                    'success' => true,
                    'message' => sprintf('Archived log retention set to %d days', $days),
                ];
            }
        }

        if (isset($settings['error_log_truncate_keep_mb'])) {
            $size = (int) $settings['error_log_truncate_keep_mb'];

            if ($size < 1 || $size > 100) {
                $results['error_log_truncate_keep_mb'] = [
                    'success' => false,
                    'message' => 'Truncate keep size must be between 1 and 100 MB',
                ];
                $has_failures = true;
            } else {
                update_option('dbtk_error_log_truncate_keep_mb', $size);
                $results['error_log_truncate_keep_mb'] = [
                    'success' => true,
                    'message' => sprintf('Truncate keep size set to %d MB', $size),
                ];
            }
        }

        return [
            'success' => !$has_failures,
            'results' => $results,
        ];
    }

    /**
     * Update memory limit setting
     * Saves to option and writes to wp-config.php via Debug_Manager
     *
     * @param array $settings Memory limit settings
     * @return array Result with success status
     */
    public function update_memory_limit($settings) {
        $enabled = isset($settings['enabled']) ? (bool) $settings['enabled'] : false;
        $memory_limit = isset($settings['memory_limit']) ? $settings['memory_limit'] : '';

        if ($enabled && empty($memory_limit)) {
            return [
                'success' => false,
                'message' => 'Memory limit value is required when enabling this feature.',
            ];
        }

        // If enabled, write to wp-config.php first
        if ($enabled && !empty($memory_limit)) {
            try {
                $debug_manager = \DebugToolkit\Core::get_service('debug_manager');
                $debug_manager->update_memory_limit($memory_limit);

                // Only save to options after a successful wp-config.php write
                update_option('dbtk_enable_memory_limit', true);
                update_option('dbtk_memory_limit', $memory_limit);

                return [
                    'success' => true,
                    'message' => sprintf('Memory limit set to %s in wp-config.php', $memory_limit),
                ];
            } catch (\Exception $e) {
                return [
                    'success' => false,
                    'message' => 'Failed to update wp-config.php: ' . $e->getMessage(),
                ];
            }
        }

        update_option('dbtk_enable_memory_limit', false);
        if (!empty($memory_limit)) {
            update_option('dbtk_memory_limit', $memory_limit);
        }

        return [
            'success' => true,
            'message' => 'Memory limit disabled (constant remains in wp-config.php until manually removed)',
        ];
    }

    /**
     * Update upload limit setting
     * Saves to option and applies via upload_size_limit filter
     *
     * @param array $settings Upload limit settings
     * @return array Result with success status
     */
    public function update_upload_limit($settings) {
        $enabled = isset($settings['enabled']) ? (bool) $settings['enabled'] : false;
        $upload_max = isset($settings['upload_max_filesize']) ? $settings['upload_max_filesize'] : '';

        // Validate: if enabled, upload_max_filesize must be provided and non-empty
        if ($enabled && empty($upload_max)) {
            return [
                'success' => false,
                'message' => 'Upload limit value is required when enabling this feature.',
            ];
        }

        // Validate format if value is provided
        if (!empty($upload_max) && !preg_match('/^\d+(M|G|K)$/i', $upload_max)) {
            return [
                'success' => false,
                'message' => 'Invalid upload limit format. Use format like "64M" or "1G".',
            ];
        }

        // Save settings
        update_option('dbtk_enable_upload_limit', $enabled);
        if (!empty($upload_max)) {
            update_option('dbtk_upload_max_filesize', $upload_max);
        }

        return [
            'success' => true,
            'message' => $enabled
                ? sprintf('Upload limit set to %s (applied via WordPress filter)', $upload_max)
                : 'Upload limit disabled',
        ];
    }

    /**
     * Trigger manual log cleanup
     * Cleans up old query logs and error logs
     *
     * @return array Result with cleanup statistics
     */
    public function trigger_manual_cleanup() {
        try {
            $query_logs_deleted = 0;
            $query_logs_deleted_by_size = 0;
            $error_log_cleaned = false;

            // Query log cleanup by age 
            try {
                $query_logger = \DebugToolkit\Core::get_service('query_logger');
                if ($query_logger) {

                    $query_logs_deleted = $query_logger->cleanup_old_logs();
                }
            } catch (\Exception $e) {
                \DebugToolkit\Error_Handler::log(
                    'Query log cleanup (by age) failed: ' . $e->getMessage(),
                    'Settings Manager'
                );
            }

            // Query log cleanup by size 
            try {
                $query_logger = \DebugToolkit\Core::get_service('query_logger');
                if ($query_logger) {
                    $query_logs_deleted_by_size = $query_logger->cleanup_by_size();
                }
            } catch (\Exception $e) {
                \DebugToolkit\Error_Handler::log(
                    'Query log cleanup (by size) failed: ' . $e->getMessage(),
                    'Settings Manager'
                );
            }

            // Error log cleanup 
            try {
                $log_cleaner = \DebugToolkit\Core::get_service('log_cleaner');
                if ($log_cleaner) {
                    $cleanup_result = $log_cleaner->run_cleanup();
                    // Check if error log was actually archived/cleaned
                    if (isset($cleanup_result['results']['error_log_cleanup']['action'])) {
                        $error_log_cleaned = ($cleanup_result['results']['error_log_cleanup']['action'] === 'archived');
                    }
                }
            } catch (\Exception $e) {
                \DebugToolkit\Error_Handler::log(
                    'Error log cleanup failed: ' . $e->getMessage(),
                    'Settings Manager'
                );
            }

            $total_query_logs_deleted = $query_logs_deleted + $query_logs_deleted_by_size;

            return [
                'success' => true,
                'message' => 'Manual cleanup completed',
                'cleanup_results' => [
                    'query_logs_deleted' => $total_query_logs_deleted,
                    'error_log_cleaned' => $error_log_cleaned,
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Cleanup failed: ' . $e->getMessage(),
            ];
        }
    }
}
