<?php

namespace DebugToolkit;

require_once __DIR__ . '/utils.php';

/**
 * Error handler
 */
class Error_Handler {
    /**
     * Error levels
     */
    const LEVEL_ERROR = 'error';
    const LEVEL_WARNING = 'warning';
    const LEVEL_INFO = 'info';
    const LEVEL_DEBUG = 'debug';
    
    /**
     * Original error handler
     */
    private static $original_error_handler = null;
    
    /**
     * Check if error handler is registered
     */
    private static $is_registered = false;

    /**
     * Registration lock
     */
    private static $registration_lock = false;

    /**
     * Recursion protection
     */
    private static $logging_depth = 0;
    private static $max_logging_depth = 3;
    
    /**
     * Cached log level 
     */
    private static $cached_log_level = null;
    
    /**
     * Levels priority map
     */
    private static $levels_map = [
        self::LEVEL_DEBUG => 0,
        self::LEVEL_INFO => 1,
        self::LEVEL_WARNING => 2,
        self::LEVEL_ERROR => 3
    ];
    
    /**
     * PHP error types to log level mapping
     */
    private static $error_level_map = [
        E_ERROR => self::LEVEL_ERROR,
        E_WARNING => self::LEVEL_WARNING,
        E_PARSE => self::LEVEL_ERROR,
        E_NOTICE => self::LEVEL_INFO,
        E_CORE_ERROR => self::LEVEL_ERROR,
        E_CORE_WARNING => self::LEVEL_WARNING,
        E_COMPILE_ERROR => self::LEVEL_ERROR,
        E_COMPILE_WARNING => self::LEVEL_WARNING,
        E_USER_ERROR => self::LEVEL_ERROR,
        E_USER_WARNING => self::LEVEL_WARNING,
        E_USER_NOTICE => self::LEVEL_INFO,
        2048 => self::LEVEL_INFO, // E_STRICT (deprecated in PHP 8.4)
        E_RECOVERABLE_ERROR => self::LEVEL_ERROR,
        E_DEPRECATED => self::LEVEL_INFO,
        E_USER_DEPRECATED => self::LEVEL_INFO
    ];
    
    /**
     * PHP error types 
     */
    private static $error_type_map = [
        E_ERROR => 'Fatal error',
        E_WARNING => 'Warning',
        E_PARSE => 'Parse error',
        E_NOTICE => 'Notice',
        E_CORE_ERROR => 'Core Error',
        E_CORE_WARNING => 'Core Warning',
        E_COMPILE_ERROR => 'Compile Error',
        E_COMPILE_WARNING => 'Compile Warning',
        E_USER_ERROR => 'Fatal error',
        E_USER_WARNING => 'Warning',
        E_USER_NOTICE => 'Notice',
        2048 => 'Strict Standards', // E_STRICT (deprecated in PHP 8.4)
        E_RECOVERABLE_ERROR => 'Catchable fatal error',
        E_DEPRECATED => 'Deprecated',
        E_USER_DEPRECATED => 'Deprecated'
    ];
    
    /**
     * Get current logging level 
     * 
     * @return string
     */
    private static function get_log_level() {

        if (defined('DBTK_LOG_LEVEL')) {
            $defined_level = strtolower(DBTK_LOG_LEVEL);
            $valid_levels = [self::LEVEL_DEBUG, self::LEVEL_INFO, self::LEVEL_WARNING, self::LEVEL_ERROR];
            if (in_array($defined_level, $valid_levels)) {
                return $defined_level;
            }
        }
        
        $option_level = get_option('debug_toolkit_log_level', null);
        if ($option_level) {
            $valid_levels = [self::LEVEL_DEBUG, self::LEVEL_INFO, self::LEVEL_WARNING, self::LEVEL_ERROR];
            if (in_array($option_level, $valid_levels)) {
                return $option_level;
            }
        }
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            return self::LEVEL_DEBUG;
        }
        
        return self::LEVEL_ERROR;
    }
    
    /**
     * Cache invalidation hooks
     */
    public static function init_cache_hooks(): void {

        add_action('update_option_debug_toolkit_log_level', [__CLASS__, 'clear_log_level_cache']);
        add_action('add_option_debug_toolkit_log_level', [__CLASS__, 'clear_log_level_cache']);
        add_action('delete_option_debug_toolkit_log_level', [__CLASS__, 'clear_log_level_cache']);
    }
    
    /**
     * Check if message should be logged based on level
     * 
     * @param string $level
     * @return bool
     */
    private static function should_log($level) {
        if (self::$cached_log_level === null) {
            self::$cached_log_level = self::get_log_level();
        }
        
        $current_priority = self::$levels_map[self::$cached_log_level] ?? 3;
        $message_priority = self::$levels_map[$level] ?? 3;
        
        return $message_priority >= $current_priority;
    }
    
    /**
     * Clear cached log level when settings change
     */
    public static function clear_log_level_cache(): void {
        self::$cached_log_level = null;
    }
    
    /**
     * Get current log level
     * 
     * @return string
     */
    public static function get_current_log_level() {
        return self::get_log_level();
    }
    
    /**
     * Set log level via WordPress options
     * 
     * @param string $level
     * @return bool
     */
    public static function set_log_level($level) {
        $valid_levels = [self::LEVEL_DEBUG, self::LEVEL_INFO, self::LEVEL_WARNING, self::LEVEL_ERROR];
        if (in_array($level, $valid_levels)) {
            $result = update_option('debug_toolkit_log_level', $level);
            if ($result) {
                self::clear_log_level_cache();
            }
            return $result;
        }
        return false;
    }
    
    /**
     * Get all available log levels
     * 
     * @return array
     */
    public static function get_available_log_levels() {
        return [
            self::LEVEL_ERROR => __('Critical errors only', 'wpdebugtoolkit'),
            self::LEVEL_WARNING => __('Warnings and errors', 'wpdebugtoolkit'),
            self::LEVEL_INFO => __('Info, warnings and errors', 'wpdebugtoolkit'),
            self::LEVEL_DEBUG => __('All messages (development)', 'wpdebugtoolkit')
        ];
    }
    
    /**
     * Custom error handler to intercept PHP errors
     */
    public static function register_error_handler(): bool {

        if (self::$is_registered) {
            return true;
        }
        
        self::$registration_lock = false;
        
        $previous_handler = set_error_handler([__CLASS__, 'handle_php_error']);
        
        $current_handler = set_error_handler(function(){});
        restore_error_handler();
        
        if (!is_array($current_handler) || $current_handler[0] !== __CLASS__) {

            if ($previous_handler !== null) {
                set_error_handler($previous_handler);
            } else {
                restore_error_handler();
            }
            return false;
        }
        
        self::$original_error_handler = $previous_handler;
        self::$is_registered = true;
        return true;
    }
    
    /**
     * Unregister custom error handler
     *
     * @return void
     */
    public static function unregister_error_handler() {
        if (!self::$is_registered) {
            return;
        }
        
        if (self::$original_error_handler !== null) {
            set_error_handler(self::$original_error_handler);
        } else {
            restore_error_handler();
        }
        
        self::$original_error_handler = null;
        self::$is_registered = false;
    }
    
    /**
     * Handle PHP errors and filter based on log level
     *
     * @param int $errno Error number
     * @param string $errstr Error message
     * @param string $errfile File where error occurred
     * @param int $errline Line number
     * @return bool True to prevent default error handler
     */
    public static function handle_php_error($errno, $errstr, $errfile, $errline) {

        if (!self::$is_registered) {
            return false;
        }

        if (self::$logging_depth >= self::$max_logging_depth) {
            return false;
        }

        if (!(error_reporting() & $errno)) {
            // This ensures MU-plugin notification handler gets called even for suppressed errors
            if (self::$original_error_handler !== null) {
                return call_user_func(self::$original_error_handler, $errno, $errstr, $errfile, $errline);
            }
            return false;
        }

        $log_level = self::$error_level_map[$errno] ?? self::LEVEL_DEBUG;

        if (!self::should_log($log_level)) {
            // This ensures MU-plugin notification handler gets called
            if (self::$original_error_handler !== null) {
                return call_user_func(self::$original_error_handler, $errno, $errstr, $errfile, $errline);
            }
            return true;
        }

        $error_type = self::$error_type_map[$errno] ?? 'Unknown error';

        // Build error message in WordPress format
        $message = sprintf('PHP %s: %s in %s on line %d', $error_type, $errstr, $errfile, $errline);

        if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            self::$logging_depth++;
            try {

                if (is_string(WP_DEBUG_LOG)) {
                    // Custom log file path specified
                    error_log($message . "\n", 3, WP_DEBUG_LOG);
                } else {
                    error_log($message);
                }
            } finally {
                self::$logging_depth--;
                if (self::$logging_depth < 0) {
                    self::$logging_depth = 0;
                }
            }
        }

        // This ensures MU-plugin notification handler gets called after we've logged
        // Handler chain: Main plugin logs > MU-plugin sends emails > Default handler
        if (self::$original_error_handler !== null) {
            return call_user_func(self::$original_error_handler, $errno, $errstr, $errfile, $errline);
        }

        if (defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY && !defined('DOING_AJAX')) {
            return false;
        }

        return true;
    }
    
    /**
     * Log an error message
     *
     * @param string $message The error message
     * @param string $context The context in which the error occurred
     * @param string $level The error level (error, warning, info, debug)
     * @return void
     */
    public static function log($message, $context = '', $level = 'debug') {
        if (!self::should_log($level)) {
            return;
        }
        
        $plugin_name = 'Debug Toolkit';
        $log_message = sprintf('[%s]%s %s', 
            $plugin_name, 
            !empty($context) ? " [$context]" : '', 
            $message
        );
        
        error_log($log_message);
    }
    
    /**
     * Log an exception
     *
     * @param \Exception $e The exception to log
     * @param string $context The context in which the exception occurred
     * @return void
     */
    public static function log_exception(\Exception $e, $context = '') {

        if (!defined('WP_DEBUG') || !WP_DEBUG) {
            $message = sprintf('Exception: %s', self::sanitize_error_message($e->getMessage()));
        } else {
            $message = sprintf(
                'Exception: %s in %s:%d. Trace: %s', 
                $e->getMessage(), 
                $e->getFile(), 
                $e->getLine(),
                $e->getTraceAsString()
            );
        }
        
        self::log($message, $context);
    }
    
    /**
     * Removes sensitive information like file paths
     *
     * @param string $message
     *
     * @return null|string
     */
    private static function sanitize_error_message($message): ?string {

        $wp_patterns = [
            '#[a-zA-Z]:[/\\\\][^:]*[/\\\\]wp-content[/\\\\]#' => '/wp-content/',
            '#[/\\\\][^/\\\\\s]*[/\\\\]wp-content[/\\\\]#' => '/wp-content/',
            '#[a-zA-Z]:[/\\\\][^:]*[/\\\\]wp-admin[/\\\\]#' => '/wp-admin/',
            '#[/\\\\][^/\\\\\s]*[/\\\\]wp-admin[/\\\\]#' => '/wp-admin/',
            '#[a-zA-Z]:[/\\\\][^:]*[/\\\\]wp-includes[/\\\\]#' => '/wp-includes/',
            '#[/\\\\][^/\\\\\s]*[/\\\\]wp-includes[/\\\\]#' => '/wp-includes/',
            
            '#[a-zA-Z]:[/\\\\][^:]*[/\\\\]wpdebugtoolkit[/\\\\]#' => '/wpdebugtoolkit/',
            '#[/\\\\][^/\\\\\s]*[/\\\\]wpdebugtoolkit[/\\\\]#' => '/wpdebugtoolkit/',
        ];
        
        foreach ($wp_patterns as $pattern => $replacement) {
            $message = preg_replace($pattern, $replacement, $message);
        }
        
        $path_patterns = [
            '#[a-zA-Z]:[/\\\\][^:\s]*\.(php|js|css|html)#' => '[file]',

            '#/[a-zA-Z0-9_/\-\.]*\.(php|js|css|html)#' => '[file]',
            '#\.\.[/\\\\]#' => '',
            '#/home/[^/\s]*/[^/\s]*/#' => '/[home]/',
            '#/usr/[^/\s]*/#' => '/[usr]/',
            '#/var/[^/\s]*/#' => '/[var]/',
        ];
        
        foreach ($path_patterns as $pattern => $replacement) {
            $message = preg_replace($pattern, $replacement, $message);
        }
        
        $message = preg_replace('#\s+on\s+line\s+\d+#i', ' on line [X]', $message);
        $message = preg_replace('#:\d+\s*$#', ':[X]', $message);
        
        $sensitive_patterns = [
            '#/tmp/[^\s]*#' => '/tmp/[file]',
            '#/cache/[^\s]*#' => '/cache/[file]',
            '#session_[a-zA-Z0-9]+#' => 'session_[ID]',
        ];
        
        foreach ($sensitive_patterns as $pattern => $replacement) {
            $message = preg_replace($pattern, $replacement, $message);
        }
        
        return $message;
    }
    
    /**
     * Create a WP_Error object 
     *
     * @param string $code Error code
     * @param string $message Error message
     * @param int $status HTTP status code
     * @return \WP_Error
     */
    public static function create_wp_error($code, $message, $status = 400) {
        return new \WP_Error(
            $code,
            $message,
            ['status' => $status]
        );
    }
    
    /**
     * Handle filesystem operation safely
     *
     * @param callable $operation The filesystem operation to perform
     * @param string $error_message Error message if operation fails
     * @param bool $silent 
     * @return mixed 
     * @throws \Exception 
     */
    public static function fs_operation($operation, $error_message = 'File operation failed', $silent = false) {
        if (!is_callable($operation)) {
            throw new \Exception('Invalid operation provided');
        }
        
        // CGI environments 
        if (is_cgi_environment()) {
            try {
                $result = $operation();
                if ($result === false) {
                    throw new \Exception($error_message);
                }
                return $result;
            } catch (\Exception $e) {

                if (function_exists('error_log')) {
                    error_log('Debug Toolkit Error: ' . $e->getMessage());
                }
                
                if (!$silent) {
                    throw $e;
                }
                return false;
            }
        }
        
        // Non-CGI environments
        try {
            $result = $operation();
            if ($result === false) {
                throw new \Exception($error_message);
            }
            return $result;
        } catch (\Exception $e) {
            self::log_exception($e, 'Filesystem Operation');
            
            if (!$silent) {
                throw $e;
            }
            return false;
        }
    }

    /**
     * Execute an operation with error handling
     * 
     * @param callable $operation 
     * @param string $context 
     * @param string $error_message 
     * @param callable $cleanup_callback 
     * @return mixed 
     * @throws \Exception 
     */
    public static function execute_with_error_handling($operation, $context, $error_message = null, $cleanup_callback = null) {
        if (!is_callable($operation)) {
            throw new \Exception('Invalid operation provided');
        }
        
        if (is_cgi_environment()) {
            try {
                return $operation();
            } catch (\Exception $e) {

                if (function_exists('error_log')) {
                    error_log('Debug Toolkit Error [' . $context . ']: ' . $e->getMessage());
                }
                
                if ($cleanup_callback !== null && is_callable($cleanup_callback)) {
                    try {
                        $cleanup_callback();
                    } catch (\Exception $cleanup_e) {
                        if (function_exists('error_log')) {
                            error_log('Debug Toolkit Cleanup Error [' . $context . ']: ' . $cleanup_e->getMessage());
                        }
                    }
                }
                
                if ($error_message !== null) {
                    throw new \Exception($error_message . ': ' . $e->getMessage(), $e->getCode(), $e);
                }
                
                throw $e;
            }
        }
        
        // Non-CGI envs
        try {
            return $operation();
        } catch (\Exception $e) {

            self::log_exception($e, $context);
            
            if ($cleanup_callback !== null && is_callable($cleanup_callback)) {
                try {
                    $cleanup_callback();
                } catch (\Exception $cleanup_e) {
                    self::log_exception($cleanup_e, $context . ' Cleanup');
                }
            }
            
            if ($error_message !== null) {
                throw new \Exception($error_message . ': ' . $e->getMessage(), $e->getCode(), $e);
            }
            
            throw $e;
        }
    }
}

/**
 * Global utility functions
 */

if (!function_exists('dbtk_log_error')) {
    /**
     * Log an error message
     *
     * @param string|\Exception 
     * @param string 
     * @return void
     */
    function dbtk_log_error($message_or_exception, $context = '', $level = 'error') {
        if ($message_or_exception instanceof \Exception) {
            Error_Handler::log_exception($message_or_exception, $context);
        } else {
            Error_Handler::log($message_or_exception, $context, $level);
        }
    }
}

if (!function_exists('dbtk_create_error')) {
    /**
     * Create a WP_Error object 
     *
     * @param string $code Error code
     * @param string $message Error message
     * @param int $status HTTP status code
     * @return \WP_Error
     */
    function dbtk_create_error($code, $message, $status = 400) {
        return Error_Handler::create_wp_error($code, $message, $status);
    }
}

if (!function_exists('dbtk_fs_operation')) {
    /**
     * Handle filesystem operation 
     *
     * @param callable $operation 
     * @param string $error_message 
     * @param bool $silent 
     * @return mixed 
     */
    function dbtk_fs_operation($operation, $error_message = 'File operation failed', $silent = false) {
        return Error_Handler::fs_operation($operation, $error_message, $silent);
    }
}

if (!function_exists('dbtk_execute_with_error_handling')) {
    /**
     * Execute an operation with standardized error handling
     * 
     * @param callable $operation 
     * @param string $context 
     * @param string $error_message 
     * @param callable $cleanup_callback 
     * @return mixed 
     */
    function dbtk_execute_with_error_handling($operation, $context, $error_message = null, $cleanup_callback = null) {
        return Error_Handler::execute_with_error_handling($operation, $context, $error_message, $cleanup_callback);
    }
} 