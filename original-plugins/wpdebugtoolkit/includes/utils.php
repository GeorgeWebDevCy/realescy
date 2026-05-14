<?php

/**
 * Check for CGI/FastCGI env
 *
 * @return bool
 */
function is_cgi_environment() {
    $sapi = PHP_SAPI;
    
    return (
        $sapi === 'cgi' ||
        $sapi === 'cgi-fcgi' ||
        strpos($sapi, 'fpm') !== false ||
        (isset($_SERVER['GATEWAY_INTERFACE']) && stripos($_SERVER['GATEWAY_INTERFACE'], 'CGI') !== false) ||
        (isset($_SERVER['SERVER_SOFTWARE']) && stripos($_SERVER['SERVER_SOFTWARE'], 'CGI') !== false)
    );
}

/**
 * Clear caches
 */
function clear_caching_plugins_cache(): void {
    $option_keys = [
        'dbtk_product_activation',
        'debug_toolkit_license_status',
        'debug_toolkit_license_last_check',
    ];

    if (function_exists('wp_cache_delete')) {
        foreach ($option_keys as $key) {
            wp_cache_delete($key, 'options');
            if (is_multisite()) {
                wp_cache_delete($key, 'site-options');
            }
        }
    }

    if (function_exists('delete_transient')) {
        delete_transient('dbtk_license_cache');
    }

    if (is_multisite() && function_exists('delete_site_transient')) {
        delete_site_transient('dbtk_license_cache');
    }

    do_action('wpdebugtoolkit_caches_cleared', $option_keys);
}

/**
 * Safe file operation wrapper (bootstrap fallback pattern)
 * Handles CGI environments
 *
 * @param callable $operation The file operation to perform
 * @param string $error_message Error message if operation fails
 * @param bool $silent Whether to suppress exceptions
 * @return mixed Result of the operation or false on failure
 * @throws \Exception If operation fails and not silent
 */
function dbtk_fs_operation($operation, $error_message = 'File operation failed', $silent = false) {

    if (class_exists('\\DebugToolkit\\Error_Handler')) {
        return \DebugToolkit\Error_Handler::fs_operation($operation, $error_message, $silent);
    }

    // Fallback for early bootstrap 
    try {
        if (!is_callable($operation)) {
            throw new \Exception('Invalid operation provided');
        }
        
        $result = $operation();
        
        if ($result === false) {
            throw new \Exception($error_message);
        }
        
        return $result;
    } catch (\Exception $e) {
        if (!$silent) {
            throw $e;
        }
        return false;
    }
}

if (!function_exists('wpdt_log')) {
    /**
     * Convenience helper for logging messages through WPDT //Pending docs
     *
     * @param mixed  $message Log message or data structure. Arrays/objects are JSON encoded.
     * @param string $context Short identifier (e.g. feature or plugin name).
     * @param string $level   debug|info|warning|error (defaults to debug)
     *
     * @return void
     */
    function wpdt_log($message, string $context = 'custom', string $level = 'debug'): void {
        if (!class_exists('\\DebugToolkit\\Error_Handler')) {
            return;
        }

        if (!is_scalar($message)) {
            $encoded = wp_json_encode($message);
            $message = $encoded !== false ? $encoded : print_r($message, true);
        }

        $level = strtolower($level);
        $level_map = [
            'debug'   => \DebugToolkit\Error_Handler::LEVEL_DEBUG,
            'info'    => \DebugToolkit\Error_Handler::LEVEL_INFO,
            'warning' => \DebugToolkit\Error_Handler::LEVEL_WARNING,
            'error'   => \DebugToolkit\Error_Handler::LEVEL_ERROR,
        ];

        $resolved_level = $level_map[$level] ?? $level_map['debug'];

        \DebugToolkit\Error_Handler::log((string) $message, $context, $resolved_level);
    }
}