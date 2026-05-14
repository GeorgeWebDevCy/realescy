<?php

namespace DebugToolkit\Traits;

/**
 * Path utility functions trait
 */
trait Path_Utils {
    /**
     * Normalize path
     *
     * @param string $path 
     * @param bool $remove_trailing_slash 
     *
     * @return null|string
     */
    public static function normalize_path($path, $remove_trailing_slash = true): ?string {

        if (function_exists('wp_normalize_path')) {
            $path = wp_normalize_path($path);
        } else {

            $path = str_replace('\\', '/', $path);
            $path = preg_replace('|/+|', '/', $path);
        }
        
        // Convert relative paths to absolute paths
        if (strpos($path, '../') !== false || strpos($path, './') === 0) {

            if (defined('ABSPATH')) {
                $resolved_path = realpath(ABSPATH . '/' . ltrim($path, './'));
                if ($resolved_path !== false) {
                    $path = $resolved_path;
                } else {
                    $base_path = rtrim(ABSPATH, '/');
                    
                    $full_path = $base_path . '/' . $path;
                    $parts = explode('/', $full_path);
                    $resolved_parts = [];
                    
                    foreach ($parts as $part) {
                        if ($part === '' || $part === '.') {
                            continue;
                        } elseif ($part === '..') {
                            array_pop($resolved_parts);
                        } else {
                            $resolved_parts[] = $part;
                        }
                    }
                    
                    $path = '/' . implode('/', $resolved_parts);
                }

                $path = str_replace('\\', '/', $path);
                $path = preg_replace('|/+|', '/', $path);
            }
        }
        
        if ($remove_trailing_slash) {
            $path = rtrim($path, '/\\');
        }
        
        return $path;
    }
    
    /**
     * Handle environments where ABSPATH != web root
     *
     * @return null|string
     */
    public static function get_web_root(): ?string {

        // Flywheel: DOCUMENT_ROOT is /wordpress (read-only core), but the real
        // writable web root is /www/. Return it before the DOCUMENT_ROOT check
        // fires on the symlinked wp-config.php.
        if (\DebugToolkit\Filesystem_Utils::is_flywheel() && is_dir('/www') && is_writable('/www')) {
            return '/www';
        }

        if (!empty($_SERVER['DOCUMENT_ROOT']) && is_dir($_SERVER['DOCUMENT_ROOT'])) {
            $doc_root = self::normalize_path($_SERVER['DOCUMENT_ROOT']);
            
            $test_paths = [
                $doc_root . '/wp-config.php',
                $doc_root . '/index.php',
                $doc_root . '/wp-content'
            ];
            
            foreach ($test_paths as $test_path) {
                if (file_exists($test_path)) {
                    return $doc_root;
                }
            }
        }
        
        $home_url = home_url('/');
        $home_path = parse_url($home_url, PHP_URL_PATH);
        
        if ($home_path && $home_path !== '/') {

            $current_path = self::normalize_path(ABSPATH);
            $relative_path = trim($home_path, '/');
            
            if (substr($current_path, -strlen($relative_path)) === $relative_path) {
                $web_root = substr($current_path, 0, -strlen($relative_path));
                if (is_dir($web_root)) {
                    return rtrim($web_root, '/');
                }
            }
        }
        
        $current_dir = self::normalize_path(ABSPATH);
        $max_levels = 5; 
        
        for ($i = 0; $i < $max_levels; $i++) {

            if (self::looks_like_web_root($current_dir)) {
                return $current_dir;
            }
            
            $parent_dir = dirname($current_dir);
            if ($parent_dir === $current_dir) {
                break; 
            }
            $current_dir = $parent_dir;
        }
        
        $potential_roots = [
            '/srv/htdocs',
            '/var/www/html',
            '/home/public_html',
            '/public_html',
            '/htdocs',
            '/www'
            // If you're a developer and are here and want to suggest more, drop me an email to support@wpdebugtoolkit.com :)
        ];
        
        foreach ($potential_roots as $root) {
            if (is_dir($root) && self::looks_like_web_root($root)) {
                return $root;
            }
        }
        
        return self::normalize_path(ABSPATH);
    }
    
    /**
     * Check if directory is web root
     * 
     * @param string $dir
     * @return bool
     */
    private static function looks_like_web_root($dir) {

        $indicators = [
            'index.php',
            'wp-config.php', 
            '.htaccess',
            'wp-content',
            'robots.txt'
        ];
        
        $found_indicators = 0;
        foreach ($indicators as $indicator) {
            if (file_exists($dir . '/' . $indicator)) {
                $found_indicators++;
            }
        }
        
        return $found_indicators >= 2;
    }
} 