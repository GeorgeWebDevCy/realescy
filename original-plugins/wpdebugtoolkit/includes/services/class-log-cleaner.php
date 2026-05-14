<?php
namespace DebugToolkit\Services;

use DebugToolkit\Error_Handler;

/**
 * Log Cleaner Service
 * Handles automatic cleanup of old error logs and query logs
 *
 * @package DebugToolkit\Services
 */
class Log_Cleaner {

    /**
     * Clean old error logs (debug.log)
     * Supports multiple cleanup methods: delete, archive, truncate
     *
     * @return array Result with statistics
     */
    public function cleanup_error_logs() {
        try {
            $retention_days = (int) get_option('dbtk_error_log_retention_days', 30);
            $cleanup_method = get_option('dbtk_error_log_cleanup_method', 'archive');

            if ($retention_days <= 0) {
                return [
                    'success' => true,
                    'message' => 'Error log cleanup disabled (retention set to 0)',
                    'action' => 'skipped',
                ];
            }

            $log_file = WP_CONTENT_DIR . '/debug.log';

            if (!file_exists($log_file)) {
                return [
                    'success' => true,
                    'message' => 'No error log file found',
                    'action' => 'none',
                ];
            }

            $seconds_per_day = defined('DAY_IN_SECONDS') ? DAY_IN_SECONDS : 86400;
            $age_days = (time() - filemtime($log_file)) / $seconds_per_day;

            if ($age_days > $retention_days) {
                switch ($cleanup_method) {
                    case 'delete':
                        // Delete completely
                        if (@unlink($log_file)) {
                            // Create new empty log
                            @file_put_contents($log_file, '');

                            Error_Handler::log(
                                sprintf('Deleted old error log (age: %.1f days, retention: %d days)',
                                    $age_days, $retention_days),
                                'Log Cleaner'
                            );

                            return [
                                'success' => true,
                                'message' => sprintf('Error log deleted (age: %.1f days)', $age_days),
                                'action' => 'deleted',
                            ];
                        } else {
                            return [
                                'success' => false,
                                'message' => 'Failed to delete error log (permission denied)',
                                'action' => 'failed',
                            ];
                        }

                    case 'truncate':
                        // Truncate to configured keep size
                        $keep_mb = (int) get_option('dbtk_error_log_truncate_keep_mb', 10);
                        $keep_bytes = $keep_mb * 1024 * 1024;
                        $file_size = filesize($log_file);

                        if ($file_size > $keep_bytes) {
                            $handle = @fopen($log_file, 'r');
                            if (!$handle) {
                                return [
                                    'success' => false,
                                    'message' => 'Failed to open error log for reading',
                                    'action' => 'failed',
                                ];
                            }

                            fseek($handle, -$keep_bytes, SEEK_END);
                            // Use stream_get_contents instead of fread to read all requested bytes
                            $content = stream_get_contents($handle, $keep_bytes);
                            fclose($handle);

                            $truncated = @file_put_contents(
                                $log_file,
                                "[...truncated due to age exceeding {$retention_days} days...]\n" . $content
                            );

                            if ($truncated === false) {
                                return [
                                    'success' => false,
                                    'message' => 'Failed to truncate error log (permission denied)',
                                    'action' => 'failed',
                                ];
                            }

                            Error_Handler::log(
                                sprintf('Truncated old error log (age: %.1f days, kept last %dMB)',
                                    $age_days, $keep_mb),
                                'Log Cleaner'
                            );

                            return [
                                'success' => true,
                                'message' => sprintf('Error log truncated (age: %.1f days, kept last %dMB)', $age_days, $keep_mb),
                                'action' => 'truncated',
                            ];
                        } else {
                            // File is smaller than keep size > clear it
                            @file_put_contents($log_file, '');
                            return [
                                'success' => true,
                                'message' => sprintf('Error log cleared (age: %.1f days)', $age_days),
                                'action' => 'cleared',
                            ];
                        }

                    case 'archive':
                    default:
                        // Archive with date stamp
                        $archive = $log_file . '.old.' . date('Y-m-d');

                        if (@rename($log_file, $archive)) {
                            // Create new empty log
                            @file_put_contents($log_file, '');

                            Error_Handler::log(
                                sprintf('Archived old error log (age: %.1f days, retention: %d days)',
                                    $age_days, $retention_days),
                                'Log Cleaner'
                            );

                            return [
                                'success' => true,
                                'message' => sprintf('Error log archived (age: %.1f days)', $age_days),
                                'action' => 'archived',
                                'archive_path' => $archive,
                            ];
                        } else {
                            return [
                                'success' => false,
                                'message' => 'Failed to archive error log (permission denied)',
                                'action' => 'failed',
                            ];
                        }
                }
            }

            return [
                'success' => true,
                'message' => sprintf('Error log is %.1f days old (retention: %d days, no action needed)',
                    $age_days, $retention_days),
                'action' => 'none',
            ];

        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Log Cleaner - Error Log Cleanup');
            return [
                'success' => false,
                'message' => 'Exception during error log cleanup: ' . $e->getMessage(),
                'action' => 'error',
            ];
        }
    }

    /**
     * Truncate oversized debug.log 
     *
     * @param int|null $max_mb Maximum file size in MB (null = use setting)
     * @return array Result with statistics
     */
    public function truncate_large_logs($max_mb = null) {
        // Get from option if not provided
        if ($max_mb === null) {
            $max_mb = (int) get_option('dbtk_error_log_max_size_mb', 50);
        }
        try {
            $log_file = WP_CONTENT_DIR . '/debug.log';

            if (!file_exists($log_file)) {
                return [
                    'success' => true,
                    'message' => 'No error log file found',
                    'action' => 'none',
                ];
            }

            $size_mb = filesize($log_file) / 1024 / 1024;

            if ($size_mb > $max_mb) {
                // Keep configured amount
                $keep_mb = (int) get_option('dbtk_error_log_truncate_keep_mb', 10);
                $keep_bytes = $keep_mb * 1024 * 1024;
                $handle = @fopen($log_file, 'r');

                if (!$handle) {
                    return [
                        'success' => false,
                        'message' => 'Failed to open error log for reading',
                        'action' => 'failed',
                    ];
                }

                fseek($handle, -$keep_bytes, SEEK_END);
                // Use stream_get_contents instead of fread to read all requested bytes
                $content = stream_get_contents($handle, $keep_bytes);
                fclose($handle);

                $truncated = @file_put_contents(
                    $log_file,
                    "[...truncated due to size exceeding {$max_mb}MB...]\n" . $content
                );

                if ($truncated === false) {
                    return [
                        'success' => false,
                        'message' => 'Failed to truncate error log (permission denied)',
                        'action' => 'failed',
                    ];
                }

                Error_Handler::log(
                    sprintf('Truncated oversized error log (%.2f MB -> %d MB)', $size_mb, $keep_mb),
                    'Log Cleaner'
                );

                return [
                    'success' => true,
                    'message' => sprintf('Error log truncated from %.2f MB to %d MB', $size_mb, $keep_mb),
                    'action' => 'truncated',
                    'original_size_mb' => $size_mb,
                ];
            }

            return [
                'success' => true,
                'message' => sprintf('Error log size OK (%.2f MB / %d MB)', $size_mb, $max_mb),
                'action' => 'none',
            ];

        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Log Cleaner - Truncate Large Logs');
            return [
                'success' => false,
                'message' => 'Exception during log truncation: ' . $e->getMessage(),
                'action' => 'error',
            ];
        }
    }

    /**
     * Clean up old archived error log files
     * Only runs when cleanup method is 'archive'
     *
     * @return array Result with statistics
     */
    public function cleanup_archived_logs() {
        try {
            // Only run if using archive method
            $cleanup_method = get_option('dbtk_error_log_cleanup_method', 'archive');
            if ($cleanup_method !== 'archive') {
                return [
                    'success' => true,
                    'message' => 'Archive cleanup skipped (not using archive method)',
                    'action' => 'skipped',
                ];
            }

            $retention_days = (int) get_option('dbtk_archived_log_retention_days', 90);

            if ($retention_days <= 0) {
                return [
                    'success' => true,
                    'message' => 'Archived log cleanup disabled (retention set to 0)',
                    'action' => 'skipped',
                ];
            }

            $log_dir = WP_CONTENT_DIR;
            $deleted_count = 0;
            $deleted_files = [];

            // Find all archived log files (debug.log.old.*)
            $pattern = $log_dir . '/debug.log.old.*';
            $archived_files = glob($pattern);

            if (empty($archived_files)) {
                return [
                    'success' => true,
                    'message' => 'No archived log files found',
                    'action' => 'none',
                ];
            }

            $seconds_per_day = defined('DAY_IN_SECONDS') ? DAY_IN_SECONDS : 86400;
            $cutoff_time = time() - ($retention_days * $seconds_per_day);

            foreach ($archived_files as $archive_file) {
                $file_age = filemtime($archive_file);

                if ($file_age < $cutoff_time) {
                    if (@unlink($archive_file)) {
                        $deleted_count++;
                        $deleted_files[] = basename($archive_file);
                    }
                }
            }

            if ($deleted_count > 0) {
                Error_Handler::log(
                    sprintf('Deleted %d archived log file(s) older than %d days',
                        $deleted_count, $retention_days),
                    'Log Cleaner'
                );

                return [
                    'success' => true,
                    'message' => sprintf('Deleted %d archived log file(s)', $deleted_count),
                    'action' => 'deleted',
                    'deleted_count' => $deleted_count,
                    'deleted_files' => $deleted_files,
                ];
            }

            return [
                'success' => true,
                'message' => sprintf('All archived logs are within %d day retention period', $retention_days),
                'action' => 'none',
            ];

        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Log Cleaner - Archived Log Cleanup');
            return [
                'success' => false,
                'message' => 'Exception during archived log cleanup: ' . $e->getMessage(),
                'action' => 'error',
            ];
        }
    }

    /**
     * Run all cleanup tasks
     *
     * @return array Combined results
     */
    public function run_cleanup() {
        $results = [];

        // Only run if auto-cleanup is enabled
        if (!get_option('dbtk_auto_cleanup_enabled', true)) {
            return [
                'success' => true,
                'message' => 'Auto-cleanup is disabled',
                'results' => [],
            ];
        }

        // Clean old error logs
        $results['error_log_cleanup'] = $this->cleanup_error_logs();

        // Truncate large logs
        $results['log_truncation'] = $this->truncate_large_logs();

        // Clean old archived error logs
        $results['archived_log_cleanup'] = $this->cleanup_archived_logs();

        // Clean query logs by size
        try {
            $query_logger = \DebugToolkit\Core::get_service('query_logger');
            if ($query_logger) {
                $deleted = $query_logger->cleanup_by_size();
                $results['query_log_size_cleanup'] = [
                    'success' => true,
                    'message' => sprintf('%d query log(s) deleted by size', $deleted),
                    'deleted_count' => $deleted,
                ];
            }
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Log Cleaner - Query Size Cleanup');
            $results['query_log_size_cleanup'] = [
                'success' => false,
                'message' => 'Query size cleanup failed: ' . $e->getMessage(),
            ];
        }

        return [
            'success' => true,
            'message' => 'Cleanup tasks completed',
            'results' => $results,
        ];
    }
}
