<?php

namespace DebugToolkit\Services;

use DebugToolkit\Error_Handler;
use DebugToolkit\Traits\Path_Utils;

require_once __DIR__ . '/../utils.php';
require_once __DIR__ . '/../class-dbtk-backtrace.php';

/**
 * Query Logger 
 * 
 * Logs WordPress database queries to files (not database) with analysis.
 * Provides duplicate detection, slow query identification, and performance insights.
 * 
 * @package DebugToolkit\Services
 */
class Query_Logger {
    use Path_Utils;
    use \DebugToolkit\Traits\Query_Recording;

    /**
     * Query log file path
     * @var string|null
     */
    private $log_file = null;
    
    /**
     * Slow query threshold in seconds
     * @var float
     */
    private $threshold = 0.05; // 50ms default
    
    /**
     * Whether query logging is enabled
     * @var bool
     */
    private $enabled = false;
    
    /**
     * Maximum log file size in bytes (10MB)
     * @var int
     */
    private $max_log_size = 10485760;

    /**
     * Request start time for total page generation tracking
     * @var float|null
     */
    private $request_start_time = null;

    /**
     * Encryption prefix for encrypted query log lines
     * @var string
     */
    private const LOG_LINE_PREFIX = 'DBTKQ1:';

    /**
     * Constructor
     */
    public function __construct() {
        $this->log_file = $this->get_query_log_path();
        $this->threshold = defined('DBTK_SLOW_QUERY_THRESHOLD') ? DBTK_SLOW_QUERY_THRESHOLD : 0.05;
        $this->max_log_size = defined('DBTK_MAX_QUERY_LOG_SIZE') ? DBTK_MAX_QUERY_LOG_SIZE : 10485760;
    }

    /**
     * Initialize query logging
     *
     * @return bool Success status
     */
    public function init() {
        return Error_Handler::execute_with_error_handling(function() {

            if (!$this->is_query_logging_enabled() && !$this->is_recording_active()) {
                return false;
            }

            $this->enabled = true;

            $this->request_start_time = defined('WP_START_TIMESTAMP') ? WP_START_TIMESTAMP : microtime(true);

            // Enable SAVEQUERIES if not already enabled
            if (!defined('SAVEQUERIES') || !SAVEQUERIES) {
                if (!defined('SAVEQUERIES')) {
                    define('SAVEQUERIES', true);
                }
            }

            // Log queries on shutdown with high priority to capture everything
            add_action('shutdown', [$this, 'log_queries'], 999);

            return true;
        }, 'Query Logger - Initialize');
    }


    /**
     * Enable query logging
     *
     * @return bool Success status
     */
    public function enable() {

        $debug_manager = \DebugToolkit\Core::get_service('debug_manager');
        if ($debug_manager) {
            try {
                // Enable both SAVEQUERIES and enhanced_query_logging (syncs to viewer file)
                $debug_manager->update_settings([
                    'savequeries' => true,
                    'enhanced_query_logging' => true,
                ]);
            } catch (\Exception $e) {
                Error_Handler::log_exception($e, 'Query Logger - SAVEQUERIES Enable');
            }
        }

        return $this->init();
    }

    /**
     * Disable query logging
     *
     * @return bool Success status
     */
    public function disable() {

        $this->enabled = false;

        remove_action('shutdown', [$this, 'log_queries'], 999);

        // Also disable SAVEQUERIES and enhanced_query_logging in wp-config.php
        $debug_manager = \DebugToolkit\Core::get_service('debug_manager');
        if ($debug_manager) {
            try {
                $debug_manager->update_settings([
                    'savequeries' => false,
                    'enhanced_query_logging' => false,
                ]);
            } catch (\Exception $e) {
                Error_Handler::log_exception($e, 'Query Logger - SAVEQUERIES Disable');
            }
        }

        return true;
    }

    /**
     * Check if query logging is enabled
     *
     * @return bool
     */
    public function is_enabled() {
        return $this->enabled;
    }

    /**
     * Log queries to file with analysis
     *
     * @return void
     */
    public function log_queries() {
        if (!$this->enabled) {
            return;
        }

        global $wpdb;

        if (!defined('SAVEQUERIES') || !SAVEQUERIES) {
            return;
        }

        if (empty($wpdb->queries)) {
            return;
        }

        $query_data = $this->analyze_queries($wpdb->queries);
        $this->write_to_file($query_data);
        
        
        // Clean up old logs periodically
        if (rand(1, 100) === 1) { 
            $this->cleanup_old_logs();
        }
    }

    /**
     * Get query logging statistics
     *
     * @return array Statistics data
     */
    public function get_statistics() {
        return Error_Handler::execute_with_error_handling(function() {

            $this->enabled = $this->is_query_logging_enabled();
            
            $base_data = [
                'enabled' => $this->enabled,
                'threshold' => $this->threshold,
                'max_log_size' => $this->max_log_size,
                'max_log_size_human' => size_format($this->max_log_size),
                'log_file_path' => $this->log_file,
                'log_file_exists' => file_exists($this->log_file)
            ];
            
            if (!file_exists($this->log_file)) {
                return [
                    'success' => true,
                    'data' => array_merge($base_data, [
                        'total_entries' => 0,
                        'request_batches' => 0,
                        'total_queries' => 0,
                        'file_size' => 0,
                        'file_size_human' => size_format(0),
                        'last_modified' => null,
                        'last_modified_human' => null
                    ])
                ];
            }

            $file_size = filesize($this->log_file);
            $last_modified = filemtime($this->log_file);

            // Each log line is one HTTP request's batch of queries (encrypted JSON).
            // Count batches (lines) and sum the query count embedded in each batch.
            $batch_count = 0;
            $query_count = 0;
            $handle = fopen($this->log_file, 'r');
            if ($handle) {
                while (($line = fgets($handle)) !== false) {
                    if (trim($line) === '') {
                        continue;
                    }
                    $batch_count++;
                    $decrypted = $this->decrypt_log_line($line);
                    if ($decrypted === null) {
                        continue;
                    }
                    $entry = json_decode($decrypted, true);
                    if (is_array($entry) && isset($entry['stats']['total_queries'])) {
                        $query_count += (int) $entry['stats']['total_queries'];
                    } elseif (is_array($entry) && isset($entry['queries']) && is_array($entry['queries'])) {
                        $query_count += count($entry['queries']);
                    }
                }
                fclose($handle);
            }

            return [
                'success' => true,
                'data' => array_merge($base_data, [
                    'total_entries' => $batch_count, // Back-compat alias for request_batches.
                    'request_batches' => $batch_count,
                    'total_queries' => $query_count,
                    'file_size' => $file_size,
                    'file_size_human' => size_format($file_size),
                    'last_modified' => $last_modified,
                    'last_modified_human' => $last_modified ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), $last_modified) : null
                ])
            ];
        }, 'Query Logger - Get Statistics');
    }

    /**
     * Get recent query entries
     *
     * @param int $limit Number of entries to return
     * @return array Recent query entries
     */
    public function get_recent_queries($limit = 10) {
        return Error_Handler::execute_with_error_handling(function() use ($limit) {
            if (!file_exists($this->log_file)) {
                return [
                    'success' => true,
                    'data' => []
                ];
            }

            $limit = max(1, (int) $limit);
            $entries = $this->read_recent_query_entries($limit);

            if ($entries === null) {
                return [
                    'success' => false,
                    'error' => 'Unable to read query log file'
                ];
            }

            return [
                'success' => true,
                'data' => array_reverse($entries) 
            ];
        }, 'Query Logger - Get Recent Queries');
    }

    /**
     * Read recent query entries without loading entire log file
     *
     * @param int $limit
     * @return array|null
     */
    private function read_recent_query_entries($limit) {
        $file_size = filesize($this->log_file);
        if ($file_size === false) {
            return null;
        }

        $handle = fopen($this->log_file, 'r');
        if (!$handle) {
            return null;
        }

        $lines = [];

        // Count total lines to calculate real average line length.
        // Query log entries are large encrypted blobs (~500KB each),
        // so a hardcoded estimate would be wildly inaccurate.
        $total_lines = 0;
        while (fgets($handle) !== false) {
            $total_lines++;
        }

        if ($total_lines === 0) {
            fclose($handle);
            return [];
        }

        // For small entry counts, just read everything sequentially
        if ($total_lines <= $limit) {
            rewind($handle);
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);
                if ($line !== '') {
                    $lines[] = $line;
                }
            }
        } else {
            // Tail-like strategy: seek based on actual average line length
            $avg_line_length = (int) ceil($file_size / $total_lines);
            $start_pos = max(0, $file_size - ($limit * $avg_line_length) - $avg_line_length);

            rewind($handle);
            fseek($handle, $start_pos);

            if ($start_pos > 0) {
                // Skip partial line if we seeked mid-line
                fgets($handle);
            }

            while (($line = fgets($handle)) !== false) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                $lines[] = $line;
            }
        }

        fclose($handle);

        if (empty($lines)) {
            return [];
        }

        $recent_lines = array_slice($lines, -$limit);
        $entries = [];

        foreach ($recent_lines as $line) {
            $json = $this->decrypt_log_line($line);
            if ($json === null) {
                continue;
            }

            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                $entries[] = $decoded;
            }
        }

        return $entries;
    }

    /**
     * Clear query log file
     *
     * @return array Result
     */
    public function clear_log() {
        return Error_Handler::execute_with_error_handling(function() {
            if (file_exists($this->log_file)) {
                if (unlink($this->log_file)) {
                    return [
                        'success' => true,
                        'message' => 'Query log cleared successfully'
                    ];
                } else {
                    return [
                        'success' => false,
                        'error' => 'Failed to clear query log file'
                    ];
                }
            } else {
                return [
                    'success' => true,
                    'message' => 'Query log file does not exist'
                ];
            }
        }, 'Query Logger - Clear Log');
    }

    /**
     * Clear all query log files
     *
     * @return array Result with deleted count
     */
    public function clear_all_logs() {
        return Error_Handler::execute_with_error_handling(function() {
            $log_dir = dirname($this->log_file);
            $pattern = $log_dir . '/queries-*.log*';
            $files = glob($pattern);

            // Log what we found 
            Error_Handler::log(
                sprintf('Clear all logs - Pattern: %s, Found: %d files', $pattern, count($files)),
                'Query Logger - Clear All Logs'
            );

            if (empty($files)) {
                return [
                    'success' => true,
                    'message' => 'No query log files found',
                    'deleted_count' => 0
                ];
            }

            $deleted_count = 0;
            $failed = [];

            foreach ($files as $file) {

                $basename = basename($file);
                if (strpos($basename, 'queries-') !== 0) {
                    continue;
                }

                if (@unlink($file)) {
                    $deleted_count++;
                    Error_Handler::log(
                        sprintf('Deleted: %s', $basename),
                        'Query Logger - Clear All Logs'
                    );
                } else {
                    $failed[] = $basename;
                    Error_Handler::log(
                        sprintf('Failed to delete: %s (errno: %s)', $basename, error_get_last()['message'] ?? 'unknown'),
                        'Query Logger - Clear All Logs'
                    );
                }
            }

            if (!empty($failed)) {
                return [
                    'success' => false,
                    'error' => sprintf('Failed to delete %d file(s): %s', count($failed), implode(', ', $failed)),
                    'deleted_count' => $deleted_count
                ];
            }

            return [
                'success' => true,
                'message' => sprintf('%d query log file(s) cleared successfully', $deleted_count),
                'deleted_count' => $deleted_count
            ];
        }, 'Query Logger - Clear All Logs');
    }

    /**
     * Analyze queries
     * This method now does ALL analysis to eliminate re-processing in API
     *
     * @param array $queries Raw query data from $wpdb->queries
     * @return array Fully analyzed query data ready for frontend consumption
     */
    private function analyze_queries($queries) {
        // Note: Component caching is handled by standalone cache in viewer API
        
        $analyzed = [];
        $duplicates = [];
        $slow_queries = [];
        $total_time = 0;
        $query_types = [];
        $component_attribution = [];

        foreach ($queries as $i => $query) {
            $sql = $query[0];
            $time = (float) $query[1];
            $stack = $query[2] ?? '';

            $total_time += $time;

            // Detect slow queries
            $is_slow = $time > $this->threshold;
            if ($is_slow) {
                $slow_queries[] = $i;
            }

            // Analyze query type
            $query_type = $this->get_query_type($sql);
            if (!isset($query_types[$query_type])) {
                $query_types[$query_type] = 0;
            }
            $query_types[$query_type]++;

            // Detect duplicates by normalizing the query
            $normalized_sql = $this->normalize_sql($sql);
            $sql_hash = md5($normalized_sql);
            
            if (isset($duplicates[$sql_hash])) {
                $duplicates[$sql_hash]['count']++;
                $duplicates[$sql_hash]['indexes'][] = $i;
                $duplicates[$sql_hash]['total_time'] += $time;
            } else {
                $duplicates[$sql_hash] = [
                    'sql' => $sql,
                    'normalized' => $normalized_sql,
                    'count' => 1,
                    'indexes' => [$i],
                    'total_time' => $time
                ];
            }

            // Analyze query component from stack trace
            $component_info = $this->analyze_query_component($query, $stack);
            
            // Track component attribution
            $display_name = $component_info['display_name'];
            if (!isset($component_attribution[$display_name])) {
                $component_attribution[$display_name] = 0;
            }
            $component_attribution[$display_name]++;

            // Extract affected rows and error message from enhanced db.php drop-in data
            $affected_rows = null;
            $error_message = null;
            if (isset($query['dbtk_result'])) {
                if (is_wp_error($query['dbtk_result'])) {
                    $affected_rows = 0; // Error queries have 0 affected rows
                    $error_message = $query['dbtk_result']->get_error_message();
                } else {
                    $affected_rows = (int) $query['dbtk_result'];
                }
            }

            // Build fully processed query entry
            $analyzed[] = [
                'sql' => $sql,
                'time' => $time,
                'type' => $query_type,
                'is_slow' => $is_slow,
                'caller' => $component_info['caller'],
                'component' => $component_info['display_name'],
                'stack_trace' => $component_info['stack_trace'],
                'file_path' => $component_info['file_path'],
                // Additional data for advanced filtering
                'component_slug' => $component_info['component']['slug'],
                'component_type' => $component_info['component']['type'],
                'normalized_sql' => $normalized_sql,
                'sql_hash' => $sql_hash,
                // Performance insights
                'time_category' => $this->categorize_query_time($time),
                'complexity_score' => $this->calculate_query_complexity($sql),
                'affected_rows' => $affected_rows,
                'error' => $error_message
            ];
        }

        // Detect N+1 query patterns
        $analyzed = $this->detect_n_plus_1_patterns($analyzed);

        // Filter actual duplicates and enhance with display info
        $actual_duplicates = [];
        foreach ($duplicates as $dup) {
            if ($dup['count'] > 1) {
                $actual_duplicates[] = [
                    'sql' => $dup['sql'],
                    'count' => $dup['count'],
                    'total_time' => round($dup['total_time'], 4),
                    'avg_time' => round($dup['total_time'] / $dup['count'], 4),
                    'indexes' => $dup['indexes'],
                    'impact_score' => $this->calculate_duplicate_impact($dup)
                ];
            }
        }

        // Sort by impact
        usort($actual_duplicates, function($a, $b) {
            return $b['impact_score'] <=> $a['impact_score'];
        });

        // Sort component attribution by query count
        arsort($component_attribution);

        // Performance analysis
        $performance_analysis = $this->analyze_performance($queries, $total_time, $slow_queries, $actual_duplicates);

        // Memory tracking 
        $memory_peak = memory_get_peak_usage(true);
        $memory_current = memory_get_usage(true);
        $memory_limit_str = ini_get('memory_limit');
        $memory_limit = $this->parse_memory_limit($memory_limit_str);
        $memory_percent = $memory_limit > 0 ? round(($memory_peak / $memory_limit) * 100, 1) : 0;

        // Total page generation time
        $page_generation_time = $this->request_start_time ? microtime(true) - $this->request_start_time : 0;

        // Check for active recording tag
        $recording_meta = get_option( 'dbtk_recording_meta', [] );
        $recording_tag  = ! empty( $recording_meta['tag'] ) ? $recording_meta['tag'] : null;

        $entry = [
            'timestamp' => current_time('mysql'),
            'url' => $_SERVER['REQUEST_URI'] ?? '',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'user_id' => function_exists('get_current_user_id') ? get_current_user_id() : 0,
            'page_generation_time' => round($page_generation_time, 4),
            'stats' => [
                'total_queries' => count($queries),
                'total_time' => round($total_time, 4),
                'avg_time' => count($queries) > 0 ? round($total_time / count($queries), 4) : 0,
                'slow_queries' => count($slow_queries),
                'duplicate_groups' => count($actual_duplicates),
                'query_types' => $query_types,
                'component_attribution' => array_slice($component_attribution, 0, 10, true), 
                'performance_score' => $performance_analysis['score'],
                'recommendations' => $performance_analysis['recommendations']
            ],
            'memory' => [
                'peak_bytes' => $memory_peak,
                'peak_mb' => round($memory_peak / 1024 / 1024, 2),
                'current_bytes' => $memory_current,
                'current_mb' => round($memory_current / 1024 / 1024, 2),
                'limit_bytes' => $memory_limit,
                'limit_mb' => $memory_limit > 0 ? round($memory_limit / 1024 / 1024, 2) : 0,
                'limit_str' => $memory_limit_str,
                'percent_used' => $memory_percent,
                'is_high' => $memory_percent > 80
            ],
            'queries' => $analyzed,
            'duplicates' => $actual_duplicates,
            'slow_query_indexes' => $slow_queries,
            'analysis' => $performance_analysis
        ];

        if ( $recording_tag ) {
            $entry['recording_tag'] = $recording_tag;
        }

        return $entry;
    }

    /**
     * Comprehensive component analysis for a single query
     *
     * @param array $query Query data
     * @param string $stack Stack trace
     * @return array Complete component information
     */
    private function analyze_query_component($query, $stack) {

        // Use enhanced data from our db.php drop-in if available
        if (isset($query['dbtk_trace']) && $query['dbtk_trace'] instanceof \DBTK_Backtrace) {
            $component_info = $this->extract_enhanced_component_info($query['dbtk_trace']);
        } else {
            // Fallback to stack trace parsing with caching
            $component_info = $this->extract_stack_component_info($stack);
        }

        return $component_info;
    }

    /**
     * Extract component info from enhanced DBTK_Backtrace
     *
     * @param \DBTK_Backtrace $trace
     * @return array
     */
    private function extract_enhanced_component_info($trace) {
        $filtered_trace = $trace->get_filtered_trace();

        // Find the actual caller 
        $caller_frame = null;
        $meaningful_frame = null;
        $meaningful_component = null;

        foreach ($filtered_trace as $frame) {
            $frame_component = \DBTK_Backtrace::get_frame_component($frame);

            if (!isset($frame['file'])) {
                continue;
            }

            if (!$caller_frame) {
                $caller_frame = $frame;
            }

            if (!$meaningful_frame && $frame_component && $frame_component->type !== 'core') {
                $meaningful_frame = $frame;
                $meaningful_component = $frame_component;
                break; // Found it, stop looking
            }
        }

        // Use the meaningful component, or fall back to trace component if none found
        $dbtk_component = $meaningful_component ?: $trace->get_component();

        // Component resolution handled by standalone viewer cache
        $component = ['name' => $dbtk_component->name, 'type' => $dbtk_component->type, 'slug' => null, 'display_name' => $dbtk_component->name];

        // Use meaningful frame if found, otherwise fall back to first frame
        $actual_caller_frame = $meaningful_frame ?: $caller_frame;

        $caller = 'Unknown';
        $file_path = '';
        if ($actual_caller_frame && isset($actual_caller_frame['file'])) {
            $caller = basename($actual_caller_frame['file']);
            if (isset($actual_caller_frame['line'])) {
                $caller .= ':' . $actual_caller_frame['line'];
            }
            $file_path = $this->normalize_path($actual_caller_frame['file']);
        }

        $stack_trace = [];
        foreach ($filtered_trace as $frame) {

            $function = isset($frame['display']) ? $frame['display'] : $frame['function'] ?? '';
            $class = $frame['class'] ?? '';

            // Skip if this is a DBTK_DB internal method
            if ($class === 'DBTK_DB' || strpos($function, 'DBTK_DB') !== false) {
                continue;
            }

            $frame_component = \DBTK_Backtrace::get_frame_component($frame);
            $stack_trace[] = [
                'component' => $frame_component ? $frame_component->name : 'Unknown',
                'component_type' => $frame_component ? $frame_component->type : 'unknown',
                'file' => isset($frame['file']) ? basename($frame['file']) : '',
                'full_path' => $this->normalize_path($frame['file'] ?? ''),
                'line' => isset($frame['line']) ? $frame['line'] : null,
                'function' => $function
            ];
        }

        return [
            'component' => $component,
            'caller' => $caller,
            'stack_trace' => $stack_trace,
            'file_path' => $file_path,
            'display_name' => $component['display_name']
        ];
    }

    /**
     * Extract component info from raw stack trace
     *
     * @param string $stack
     * @return array
     */
    private function extract_stack_component_info($stack) {
        $stack_info = $this->parse_stack_trace($stack);
        $stack_trace = $stack_info['trace'];

        $file_path = null;

        if (!empty($stack_trace)) {

            $meaningful_frame = null;
            foreach ($stack_trace as $frame) {
                if (isset($frame['component_type']) && $frame['component_type'] === 'plugin') {
                    $meaningful_frame = $frame;
                    break;
                } elseif (isset($frame['component_type']) && $frame['component_type'] === 'theme') {
                    $meaningful_frame = $frame;
                    break;
                }
            }

            if ($meaningful_frame) {
                $target_frame = $meaningful_frame;
                $component = [
                    'name' => $target_frame['component'] ?? 'Unknown',
                    'type' => $target_frame['component_type'] ?? 'unknown',
                    'slug' => null,
                    'display_name' => $target_frame['component'] ?? 'Unknown'
                ];
            } else {
                // No plugin/theme frames found - check if it's WordPress core
                $first_frame = $stack_trace[0];
                $first_file = $first_frame['full_path'] ?? '';

                if (strpos($first_file, 'wp-') === 0 ||
                    strpos($first_file, '/wp-') !== false ||
                    in_array(basename($first_file), ['index.php', 'wp-blog-header.php', 'wp-load.php', 'wp-config.php', 'wp-settings.php'])) {
                    $component = [
                        'name' => 'WordPress Core',
                        'type' => 'core',
                        'slug' => null,
                        'display_name' => 'WordPress Core'
                    ];
                } else {
                    $component = [
                        'name' => 'Unknown',
                        'type' => 'unknown',
                        'slug' => null,
                        'display_name' => 'Unknown'
                    ];
                }
                $target_frame = $first_frame;
            }
            $file_path = $this->normalize_path($target_frame['full_path']);

            $caller = $target_frame['file'];
            if ($target_frame['line']) {
                $caller .= ':' . $target_frame['line'];
            }
        } else {
            // No stack trace available - mark as unknown
            $component = [
                'name' => 'Unknown',
                'type' => 'unknown',
                'slug' => null,
                'display_name' => 'Unknown'
            ];
            $caller = 'Background Process';
        }

        return [
            'component' => $component,
            'caller' => $caller,
            'stack_trace' => $stack_trace,
            'file_path' => $file_path,
            'display_name' => $component['display_name']
        ];
    }

    /**
     * Detect component from file path
     *
     * @param string $file_path
     * @return array Component info with name and type
     */
    private function detect_component_from_path($file_path) {
        // Handle absolute paths, relative paths, and paths starting with /plugins/
        if (strpos($file_path, WP_PLUGIN_DIR) === 0 ||
            strpos($file_path, 'wp-content/plugins/') !== false ||
            strpos($file_path, '/plugins/') === 0) {
            $component = $this->detect_plugin_dynamically($file_path);
            if ($component['name'] !== 'Unknown') {
                return $component;
            }
        }

        // Theme detection 
        if (strpos($file_path, WP_CONTENT_DIR . '/themes/') === 0 || strpos($file_path, 'wp-content/themes/') !== false) {
            $component = $this->detect_theme_dynamically($file_path);
            if ($component['name'] !== 'Unknown') {
                return $component;
            }
        }

        // MU Plugins detection
        if (defined('WPMU_PLUGIN_DIR') && strpos($file_path, WPMU_PLUGIN_DIR) === 0) {
            return $this->detect_mu_plugin_dynamically($file_path);
        }

        // WordPress Core detection
        if (strpos($file_path, ABSPATH . 'wp-includes/') === 0 ||
            strpos($file_path, ABSPATH . 'wp-admin/') === 0) {
            return ['name' => 'WordPress Core', 'type' => 'core'];
        }

        return ['name' => 'Unknown', 'type' => 'unknown'];
    }

    /**
     * Dynamically detect plugin information from file path
     *
     * @param string $file_path
     * @return array Component info
     */
    private function detect_plugin_dynamically($file_path) {
        // Handle relative paths first
        if (strpos($file_path, 'wp-content/plugins/') !== false && strpos($file_path, WP_PLUGIN_DIR) !== 0) {
            $relative_path = substr($file_path, strpos($file_path, 'wp-content/plugins/') + 19);
            return $this->detect_plugin_dynamically(WP_PLUGIN_DIR . '/' . $relative_path);
        }

        // Handle paths starting with /plugins/
        if (strpos($file_path, '/plugins/') === 0) {
            $relative_path = substr($file_path, 9); // Remove '/plugins/'
            return $this->detect_plugin_dynamically(WP_PLUGIN_DIR . '/' . $relative_path);
        }

        // Use WordPress's built-in plugin_basename function 
        if (function_exists('plugin_basename') && strpos($file_path, WP_PLUGIN_DIR) === 0) {
            $plugin_basename = plugin_basename($file_path);
            $plugin_dir = explode('/', $plugin_basename)[0];

            // Check active plugins to find the main plugin file
            if (function_exists('get_option')) {
                $active_plugins = get_option('active_plugins', []);
                foreach ($active_plugins as $active_plugin) {
                    if (strpos($active_plugin, $plugin_dir . '/') === 0 || $active_plugin === $plugin_dir . '.php') {
                        $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $active_plugin, false, false);
                        if (!empty($plugin_data['Name'])) {
                            return [
                                'name' => $plugin_data['Name'],
                                'type' => 'plugin'
                            ];
                        }
                    }
                }
            }

            $possible_main_files = [
                $plugin_dir . '/' . $plugin_dir . '.php',
                $plugin_dir . '.php'
            ];

            foreach ($possible_main_files as $main_file) {
                if (function_exists('get_plugin_data') && file_exists(WP_PLUGIN_DIR . '/' . $main_file)) {
                    $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $main_file, false, false);
                    if (!empty($plugin_data['Name'])) {
                        return [
                            'name' => $plugin_data['Name'],
                            'type' => 'plugin'
                        ];
                    }
                }
            }

            // Use directory name as a last resort
            return [
                'name' => ucwords(str_replace(['-', '_'], ' ', $plugin_dir)),
                'type' => 'plugin'
            ];
        }

        return ['name' => 'Unknown', 'type' => 'unknown'];
    }

    /**
     * Detect theme info from file path
     *
     * @param string $file_path
     * @return array Component info
     */
    private function detect_theme_dynamically($file_path) {
        // Extract theme directory name
        preg_match('/\/themes\/([^\/]+)\//', $file_path, $matches);
        if (!isset($matches[1])) {
            return ['name' => 'Unknown', 'type' => 'unknown'];
        }

        $theme_slug = $matches[1];

        // Use WordPress theme API if available
        if (function_exists('wp_get_theme')) {
            $theme = wp_get_theme($theme_slug);
            if ($theme->exists()) {
                return [
                    'name' => $theme->get('Name'),
                    'type' => 'theme',
                    'version' => $theme->get('Version'),
                    'author' => $theme->get('Author')
                ];
            }
        }

        // Convert slug to readable name if the above fails
        $theme_name = ucwords(str_replace(['-', '_'], ' ', $theme_slug));
        return ['name' => $theme_name, 'type' => 'theme'];
    }

    /**
     * Detect MU plugin info
     *
     * @param string $file_path
     * @return array Component info
     */
    private function detect_mu_plugin_dynamically($file_path) {
        $mu_plugin_file = basename($file_path);

        // Try to get plugin data
        if (substr($mu_plugin_file, -4) === '.php' && function_exists('get_plugin_data')) {
            $plugin_data = get_plugin_data($file_path, false, false);
            if (!empty($plugin_data['Name'])) {
                return [
                    'name' => $plugin_data['Name'] . ' (MU)',
                    'type' => 'mu-plugin',
                    'version' => $plugin_data['Version'] ?? null
                ];
            }
        }

        // Fallback for MU plugins
        $name = str_replace('.php', '', $mu_plugin_file);
        $name = ucwords(str_replace(['-', '_'], ' ', $name));
        return ['name' => $name . ' (MU)', 'type' => 'mu-plugin'];
    }

    /**
     * Categorize query execution time
     *
     * @param float $time
     * @return string
     */
    private function categorize_query_time($time) {
        if ($time < 0.01) return 'fast';      
        if ($time < 0.05) return 'normal';  
        if ($time < 0.1) return 'slow';      
        if ($time < 0.5) return 'very_slow';  
        return 'critical';                    
    }

    /**
     * Calculate query complexity score
     *
     * @param string $sql
     *
     * @return float|int Score 1-10
     *
     * @psalm-return 1|10|float
     */
    private function calculate_query_complexity($sql) {
        $score = 1;
        $sql_upper = strtoupper($sql);
        
        // JOIN operations
        $score += substr_count($sql_upper, 'JOIN') * 2;
        
        // Subqueries
        $score += substr_count($sql_upper, 'SELECT') - 1; // -1 for main SELECT
        
        // Functions and aggregations
        $score += substr_count($sql_upper, 'COUNT(');
        $score += substr_count($sql_upper, 'SUM(');
        $score += substr_count($sql_upper, 'AVG(');
        $score += substr_count($sql_upper, 'GROUP BY');
        $score += substr_count($sql_upper, 'ORDER BY');
        
        // Complex conditions
        $score += substr_count($sql_upper, 'LIKE') * 0.5;
        $score += substr_count($sql_upper, 'IN (') * 0.5;
        
        return min(10, max(1, $score));
    }

    /**
     * Detect potential N+1 query patterns
     *
     * @param array $analyzed Processed queries
     * @return array Queries with potential_n_plus_1 flag
     */
    private function detect_n_plus_1_patterns($analyzed) {
        $pattern_groups = [];

        // Group queries by actual SQL, not normalized
        foreach ($analyzed as $idx => $query) {
            $pattern = $query['sql'];  
            if (!isset($pattern_groups[$pattern])) {
                $pattern_groups[$pattern] = [];
            }
            $pattern_groups[$pattern][] = $idx;
        }

        // Flag queries that appear 5+ times 
        $n_plus_1_threshold = 5;
        foreach ($pattern_groups as $indices) {
            if (count($indices) >= $n_plus_1_threshold) {
                foreach ($indices as $idx) {
                    $analyzed[$idx]['potential_n_plus_1'] = true;
                    $analyzed[$idx]['n_plus_1_count'] = count($indices);
                }
            }
        }

        return $analyzed;
    }

    /**
     * Calculate duplicate impact score
     *
     * @param array $duplicate
     * @return float
     */
    private function calculate_duplicate_impact($duplicate) {
        // Impact = count * total_time * complexity_factor
        $complexity_factor = strlen($duplicate['sql']) > 200 ? 1.5 : 1.0;
        return $duplicate['count'] * $duplicate['total_time'] * $complexity_factor;
    }

    /**
     * Analyze overall performance 
     *
     * @param array $queries
     * @param float $total_time
     * @param array $slow_queries
     * @param array $duplicates
     * @return array
     */
    private function analyze_performance($queries, $total_time, $slow_queries, $duplicates) {
        $query_count = count($queries);
        $slow_count = count($slow_queries);
        $duplicate_count = count($duplicates);
        
        $score = 100;
        
        // Deduct for excessive queries
        if ($query_count > 100) $score -= 30;
        elseif ($query_count > 50) $score -= 15;
        elseif ($query_count > 25) $score -= 5;
        
        // Deduct for slow queries
        if ($slow_count > 0) {
            $slow_ratio = $slow_count / $query_count;
            $score -= $slow_ratio * 40;
        }
        
        // Deduct for total time
        if ($total_time > 2.0) $score -= 20;
        elseif ($total_time > 1.0) $score -= 10;
        elseif ($total_time > 0.5) $score -= 5;
        
        // Deduct for duplicates
        $score -= $duplicate_count * 2;
        
        $score = max(0, min(100, $score));
        
        // Generate recommendations
        $recommendations = [];
        
        if ($query_count > 50) {
            $recommendations[] = 'High query count detected - consider implementing query optimization or caching';
        }
        
        if ($slow_count > 0) {
            $recommendations[] = 'Slow queries detected - review database indexes and query optimization';
        }
        
        if ($duplicate_count > 5) {
            $recommendations[] = 'Multiple duplicate queries found - implement query result caching';
        }
        
        if ($total_time > 1.0) {
            $recommendations[] = 'Total query time exceeds 1 second - performance optimization recommended';
        }
        
        if (empty($recommendations)) {
            $recommendations[] = 'Query performance looks good';
        }
        
        return [
            'score' => round($score),
            'grade' => $this->get_performance_grade($score),
            'recommendations' => $recommendations,
            'metrics' => [
                'queries_per_second' => $total_time > 0 ? round($query_count / $total_time, 2) : 0,
                'slow_query_ratio' => round(($slow_count / max(1, $query_count)) * 100, 1),
                'duplicate_query_ratio' => round(($duplicate_count / max(1, $query_count)) * 100, 1)
            ]
        ];
    }

    /**
     * Get performance grade from score
     *
     * @param float $score
     * @return string
     */
    private function get_performance_grade($score) {
        if ($score >= 90) return 'A';
        if ($score >= 80) return 'B';  
        if ($score >= 70) return 'C';
        if ($score >= 60) return 'D';
        return 'F';
    }

    /**
     * Normalize file path for consistent display
     *
     * @param string $path
     * @return string
     */
    private function normalize_path($path) {
        if (empty($path)) return '';
        
        $path = str_replace('\\', '/', $path);
        
        // Extract relative path from WordPress root
        if (preg_match('/.*\/wp-content\/(.+)/', $path, $matches)) {
            return 'wp-content/' . $matches[1];
        }
        if (preg_match('/.*\/(wp-(?:includes|admin)\/.+)/', $path, $matches)) {
            return $matches[1];
        }
        
        return basename($path);
    }

    /**
     * Parse stack trace to extract detailed information
     *
     * @param string $stack Stack trace string
     * @return array Parsed stack information
     */
    private function parse_stack_trace($stack) {
        $result = [
            'trace' => [],
            'caller' => 'Unknown'
        ];
        
        if (empty($stack)) {
            return $result;
        }
        
        $stack_items = explode(',', $stack);
        $first_meaningful = null;
        
        foreach ($stack_items as $item) {
            $item = trim($item);
            if (empty($item)) continue;
            
            $function = null;
            
            // Parse stack trace frames for component detection
            
            if (preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*(?:->|::)?[a-zA-Z_][a-zA-Z0-9_]*?)\(/', $item, $func_matches)) {
                $function = $func_matches[1];
                if (preg_match('/\(([^)]*)\)/', $item, $content_matches)) {
                    $item = $content_matches[1];
                }
            }
            
            $item = trim($item, "'\"");
            
            if (preg_match('/([^\\s\\(,]+\\.php)(?:[\\(:]([0-9]+)\\)?)?/', $item, $matches)) {
                $file_path = trim($matches[1], "'\"");
                $line_number = isset($matches[2]) ? (int)$matches[2] : null;
                
                // Detect component from file path
                $full_file_path = $file_path;
                if (strpos($file_path, '/') !== 0) {
                    // Try to resolve relative path to full path
                    if (strpos($file_path, 'wp-content/') === 0) {
                        $full_file_path = WP_CONTENT_DIR . '/' . substr($file_path, 11);
                    } elseif (file_exists(ABSPATH . $file_path)) {
                        $full_file_path = ABSPATH . $file_path;
                    } elseif (file_exists(WP_CONTENT_DIR . '/' . $file_path)) {
                        $full_file_path = WP_CONTENT_DIR . '/' . $file_path;
                    }
                }
                $detected = $this->detect_component_from_path($full_file_path);
                $component = $detected['name'];
                $component_type = $detected['type'];
                
                $relative_path = $file_path;
                if (preg_match('/.*\\/wp-content\\/(.+)/', $file_path, $rel_matches)) {
                    $relative_path = 'wp-content/' . $rel_matches[1];
                } elseif (preg_match('/.*\\/(wp-(?:includes|admin)\\/.+)/', $file_path, $rel_matches)) {
                    $relative_path = $rel_matches[1];
                }
                
                $filename_only = basename($file_path);
                
                $trace_item = [
                    'component' => $component,
                    'component_type' => $component_type,
                    'file' => $filename_only,
                    'full_path' => $relative_path,
                    'line' => $line_number,
                    'function' => $function
                ];
                
                $result['trace'][] = $trace_item;
                
                if (!$first_meaningful && $component !== 'wpdebugtoolkit') {
                    $first_meaningful = $trace_item;
                }
            }
        }
        
        // Set caller
        if ($first_meaningful) {
            $result['caller'] = $first_meaningful['file'];
            if ($first_meaningful['line']) {
                $result['caller'] .= ':' . $first_meaningful['line'];
            }
        } elseif (!empty($result['trace'])) {
            $first = $result['trace'][0];
            $result['caller'] = $first['file'];
            if ($first['line']) {
                $result['caller'] .= ':' . $first['line'];
            }
        }
        
        return $result;
    }
    


    /**
     * Get query type from SQL
     *
     * @param string $sql SQL query
     * @return string Query type
     */
    private function get_query_type($sql) {
        $sql = trim(strtoupper($sql));
        
        if (strpos($sql, 'SELECT') === 0) return 'SELECT';
        if (strpos($sql, 'INSERT') === 0) return 'INSERT';
        if (strpos($sql, 'UPDATE') === 0) return 'UPDATE';
        if (strpos($sql, 'DELETE') === 0) return 'DELETE';
        if (strpos($sql, 'SHOW') === 0) return 'SHOW';
        if (strpos($sql, 'DESCRIBE') === 0) return 'DESCRIBE';
        
        return 'OTHER';
    }

    /**
     * Normalize SQL for duplicate detection
     *
     * @param string $sql Original SQL
     *
     * @return null|string Normalized SQL
     */
    private function normalize_sql($sql): ?string {

        $normalized = preg_replace('/\s+/', ' ', trim($sql));
        
        $normalized = preg_replace('/\b\d+\b/', '?', $normalized); 
        $normalized = preg_replace("/'[^']*'/", '?', $normalized); 
        $normalized = preg_replace('/"[^"]*"/', '?', $normalized);
        
        return $normalized;
    }

    /**
     * Write query data to log file
     *
     * @param array $data Query data to log
     * @return void
     */
    private function write_to_file($data) {
        try {

            if (file_exists($this->log_file) && filesize($this->log_file) > $this->max_log_size) {
                $this->rotate_log();
            }

            $payload = json_encode($data);
            if ($payload === false) {
                return;
            }

            $log_entry = $this->encrypt_log_line($payload) . "\n";

            dbtk_fs_operation(function() use ($log_entry) {
                return file_put_contents(
                    $this->log_file,
                    $log_entry,
                    FILE_APPEND | LOCK_EX
                );
            });

            // Also write to token-specific log file during shareable recordings.
            $meta = get_option( 'dbtk_recording_meta', [] );
            if ( ! empty( $meta['log_file'] ) ) {
                $log_dir     = dirname( $this->log_file );
                $custom_path = $log_dir . '/' . basename( $meta['log_file'] );
                dbtk_fs_operation( function() use ( $log_entry, $custom_path ) {
                    return file_put_contents(
                        $custom_path,
                        $log_entry,
                        FILE_APPEND | LOCK_EX
                    );
                });
            }
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Query Logger - Write to File');
        }
    }

    /**
     * Rotate log file when it gets too large
     *
     * @return void
     */
    private function rotate_log() {
        try {
            $backup_file = $this->log_file . '.old';
            
            if (file_exists($backup_file)) {
                unlink($backup_file);
            }
            
            rename($this->log_file, $backup_file);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Query Logger - Rotate Log');
        }
    }

    /**
     * Clean up old log files
     * Public method to allow manual cleanup triggering
     *
     * @return int Number of deleted log files
     */
    public function cleanup_old_logs(): int {
        try {
            $log_dir = dirname($this->log_file);

            $retention_days = (int) get_option('dbtk_query_log_retention_days', 30);
            if ($retention_days <= 0 && defined('DBTK_QUERY_LOG_RETENTION')) {
                $retention_days = (int) DBTK_QUERY_LOG_RETENTION;
            }

            if ($retention_days <= 0) {
                return 0; 
            }

            $seconds_per_day = defined('DAY_IN_SECONDS') ? DAY_IN_SECONDS : 86400;
            $cutoff_time = time() - ($retention_days * $seconds_per_day);

            if (!is_dir($log_dir)) {
                return 0;
            }

            $deleted_count = 0;
            $files = glob($log_dir . '/queries-*.log*');

            foreach ($files as $file) {
                if (filemtime($file) < $cutoff_time) {
                    if (@unlink($file)) {
                        $deleted_count++;
                    }
                }
            }

            if ($deleted_count > 0) {
                Error_Handler::log(
                    sprintf('Cleaned up %d old query log files (retention: %d days)',
                        $deleted_count, $retention_days),
                    'Query Logger - Cleanup'
                );
            }

            return $deleted_count;
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Query Logger - Cleanup Old Logs');
            return 0;
        }
    }

    /**
     * Clean up query logs by total size
     * Deletes oldest logs first when total exceeds max size
     *
     * @return int Number of deleted log files
     */
    public function cleanup_by_size(): int {
        try {
            $log_dir = dirname($this->log_file);

            // Get max size from option
            $max_size_mb = (int) get_option('dbtk_query_log_max_size_mb', 100);
            if ($max_size_mb <= 0) {
                return 0; 
            }

            $max_size_bytes = $max_size_mb * 1024 * 1024;

            if (!is_dir($log_dir)) {
                return 0;
            }

            // Get all query log files with their sizes and modification times
            $files = glob($log_dir . '/queries-*.log*');
            if (!$files) {
                return 0;
            }

            $file_info = [];
            $total_size = 0;
            foreach ($files as $file) {
                $size = filesize($file);
                $file_info[] = [
                    'path' => $file,
                    'size' => $size,
                    'mtime' => filemtime($file),
                ];
                $total_size += $size;
            }

            // If under limit, nothing to do
            if ($total_size <= $max_size_bytes) {
                return 0;
            }

            usort($file_info, function($a, $b) {
                return $a['mtime'] <=> $b['mtime'];
            });

            // Delete oldest files until we're under the limit
            $deleted_count = 0;
            $current_size = $total_size;

            foreach ($file_info as $info) {
                // Stop if we're under the limit (with 10% buffer)
                $target_size = $max_size_bytes * 0.9; 
                if ($current_size <= $target_size) {
                    break;
                }

                if (@unlink($info['path'])) {
                    $current_size -= $info['size'];
                    $deleted_count++;
                }
            }

            if ($deleted_count > 0) {
                $freed_mb = round(($total_size - $current_size) / 1024 / 1024, 2);
                Error_Handler::log(
                    sprintf('Cleaned up %d query log files, freed %s MB (limit: %d MB)',
                        $deleted_count, $freed_mb, $max_size_mb),
                    'Query Logger - Size Cleanup'
                );
            }

            return $deleted_count;
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Query Logger - Cleanup By Size');
            return 0;
        }
    }

    /**
     * Check if query logging is enabled via settings
     *
     * @return bool
     */
    private function is_query_logging_enabled() {

        $enhanced_logging = get_option('debug_toolkit_enhanced_query_logging', false);

        $developer_override = get_option('dbtk_always_log_queries', false);

        $constant_enabled = defined('DBTK_QUERY_LOG_ENABLED') && DBTK_QUERY_LOG_ENABLED;

        return $enhanced_logging || $developer_override || $constant_enabled;
    }

    /**
     * Parse memory limit string to bytes
     *
     * @param string $limit Memory limit string (e.g., "256M", "1G", "-1")
     * @return int Memory limit in bytes, or 0 if unlimited
     */
    private function parse_memory_limit($limit) {
        $limit = trim($limit);

        // Handle unlimited memory
        if ($limit === '-1' || $limit === '0') {
            return 0;
        }

        // Handle numeric bytes
        if (is_numeric($limit)) {
            return (int) $limit;
        }

        $value = (int) $limit;
        $suffix = strtoupper(substr($limit, -1));

        switch ($suffix) {
            case 'G':
                return $value * 1024 * 1024 * 1024;
            case 'M':
                return $value * 1024 * 1024;
            case 'K':
                return $value * 1024;
            default:
                return $value;
        }
    }

    /**
     * Encrypt a single log line payload (JSON) using libsodium (preferred) or OpenSSL (fallback).
     * Returns plaintext JSON if crypto is unavailable.
     *
     * Format:
     *   DBTKQ1:<base64(binary)>
     *
     * Binary layout:
     *   1 byte alg_id (1=sodium_secretbox, 2=aes-256-gcm)
     *   nonce (24 bytes for sodium, 12 bytes for gcm)
     *   (for gcm) tag (16 bytes)
     *   ciphertext (remaining)
     *
     * @param string $json
     * @return string
     */
    private function encrypt_log_line(string $json): string {
        $key = $this->get_or_create_query_log_key_raw();
        if ($key === null) {
            return $json;
        }

        // Prefer libsodium if available (fast + safe)
        if (function_exists('sodium_crypto_secretbox') && function_exists('random_bytes')) {
            try {
                $nonce = random_bytes(24);
                $ciphertext = sodium_crypto_secretbox($json, $nonce, $key);
                $blob = chr(1) . $nonce . $ciphertext;
                return self::LOG_LINE_PREFIX . base64_encode($blob);
            } catch (\Throwable $e) {
                // fall through to openssl
            }
        }

        // OpenSSL fallback (AES-256-GCM)
        if (function_exists('openssl_encrypt') && function_exists('random_bytes')) {
            $nonce = random_bytes(12);
            $tag = '';
            $ciphertext = openssl_encrypt($json, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);
            if (is_string($ciphertext) && $ciphertext !== '' && is_string($tag) && strlen($tag) === 16) {
                $blob = chr(2) . $nonce . $tag . $ciphertext;
                return self::LOG_LINE_PREFIX . base64_encode($blob);
            }
        }

        // Last resort: plaintext
        return $json;
    }

    /**
     * Decrypt a stored log line back into JSON string.
     * Supports both encrypted (DBTKQ1:...) and legacy plaintext JSON.
     *
     * @param string $line
     * @return string|null JSON string or null if unreadable
     */
    private function decrypt_log_line(string $line): ?string {
        $line = trim($line);
        if ($line === '') {
            return null;
        }

        // Legacy plaintext
        if (strpos($line, self::LOG_LINE_PREFIX) !== 0) {
            return $line;
        }

        $b64 = substr($line, strlen(self::LOG_LINE_PREFIX));
        $blob = base64_decode($b64, true);
        if ($blob === false || $blob === '') {
            return null;
        }

        $alg_id = ord($blob[0]);
        $key = $this->get_or_create_query_log_key_raw();
        if ($key === null) {
            return null;
        }

        if ($alg_id === 1) {
            if (!function_exists('sodium_crypto_secretbox_open')) {
                return null;
            }
            if (strlen($blob) < 1 + 24 + 1) {
                return null;
            }
            $nonce = substr($blob, 1, 24);
            $ciphertext = substr($blob, 1 + 24);
            try {
                $plain = sodium_crypto_secretbox_open($ciphertext, $nonce, $key);
                return is_string($plain) ? $plain : null;
            } catch (\Throwable $e) {
                return null;
            }
        }

        if ($alg_id === 2) {
            if (!function_exists('openssl_decrypt')) {
                return null;
            }
            if (strlen($blob) < 1 + 12 + 16 + 1) {
                return null;
            }
            $nonce = substr($blob, 1, 12);
            $tag = substr($blob, 1 + 12, 16);
            $ciphertext = substr($blob, 1 + 12 + 16);
            $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);
            return is_string($plain) && $plain !== '' ? $plain : null;
        }

        return null;
    }

    /**
     * Decrypt all lines in a log file and return decoded entries.
     *
     * @param string $file_path Absolute path to the log file.
     * @return array Array of decoded log entries.
     */
    public function decrypt_log_file( string $file_path ): array {
        if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
            return [];
        }

        $lines   = file( $file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
        $entries = [];

        if ( ! is_array( $lines ) ) {
            return [];
        }

        foreach ( $lines as $line ) {
            $json = $this->decrypt_log_line( $line );
            if ( $json === null ) {
                continue;
            }
            $decoded = json_decode( $json, true );
            if ( is_array( $decoded ) ) {
                $entries[] = $decoded;
            }
        }

        return $entries;
    }

    /**
     * Get or create the raw 32-byte encryption key used for query logs.
     * Stored in WP option `dbtk_query_log_key` as base64-encoded 32 bytes.
     *
     * IMPORTANT: This function never rotates a valid key.
     *
     * @return string|null 32-byte binary key, or null if crypto is unavailable
     */
    private function get_or_create_query_log_key_raw(): ?string {
        // If neither crypto backend exists, don't pretend we can encrypt
        $has_crypto = function_exists('sodium_crypto_secretbox') || function_exists('openssl_encrypt');
        if (!$has_crypto) {
            return null;
        }

        $existing = get_option('dbtk_query_log_key', '');
        if (is_string($existing) && $existing !== '') {
            $decoded = base64_decode($existing, true);
            if ($decoded !== false && strlen($decoded) === 32) {
                return $decoded;
            }
        }

        try {
            $raw = random_bytes(32);
            $b64 = base64_encode($raw);
            update_option('dbtk_query_log_key', $b64, false);
            return $raw;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get query log file path
     *
     * @return string Log file path
     */
    private function get_query_log_path() {

        $upload_base = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/uploads' : ABSPATH . 'wp-content/uploads';
        $log_dir = $upload_base . '/debug-toolkit/queries';

        if (!file_exists($log_dir)) {

            if (!mkdir($log_dir, 0755, true) && !is_dir($log_dir)) {
                Error_Handler::log('Failed to create query log directory: ' . $log_dir, 'Query Logger');
            }

            // Prevent directory listing on all web servers
            $index_content = "<?php http_response_code(403); exit; // Silence is golden.\n";
            foreach ([$log_dir, dirname($log_dir)] as $dir) {
                $index_file = $dir . '/index.php';
                if (is_dir($dir) && !file_exists($index_file)) {
                    file_put_contents($index_file, $index_content);
                }
            }
        }

        return $log_dir . '/queries-' . date('Y-m') . '.log';
    }
}