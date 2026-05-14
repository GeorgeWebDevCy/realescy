<?php
/**
 * Utility functions 
 *
 * @package wpdebugtoolkit
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-dbtk-component.php';

class DBTK_Util {

    /**
     * Get component for a file path
     *
     * @param string $file File path
     * @return DBTK_Component Component object
     */
    public static function get_file_component($file) {
        $component = new DBTK_Component();
        
        if (!$file) {
            return $component;
        }

        // Get file directories 
        $file_dirs = self::get_file_dirs();

        foreach ($file_dirs as $type => $dir) {
            if ($dir && strpos($file, $dir) === 0) {
                $component->type = $type;
                
                switch ($type) {
                    case 'plugin':
                        $component = self::get_plugin_component($file, $component);
                        break;
                    case 'mu-plugin':
                        $component = self::get_mu_plugin_component($file, $component);
                        break;
                    case 'theme':
                        $component = self::get_theme_component($file, $component);
                        break;
                    case 'core':
                        $component->name = 'WordPress Core';
                        $component->context = 'core';
                        break;
                    default:
                        $component->name = 'Other';
                        $component->context = 'other';
                        break;
                }
                
                return $component;
            }
        }

        return $component;
    }

    /**
     * Get file directories 
     *
     * @return array Directory mappings
     */
    public static function get_file_dirs() {
        static $file_dirs = null;
        
        if ($file_dirs === null) {
            $file_dirs = array();
            
            $normalize_path = /**
             * @return string|string[]
             *
             * @psalm-return array<string>|string
             */
            function($path) {
                return str_replace('\\', '/', $path);
            };
            
            // Plugin directory
            if (defined('WP_PLUGIN_DIR')) {
                $file_dirs['plugin'] = $normalize_path(WP_PLUGIN_DIR);
            } elseif (defined('WP_CONTENT_DIR')) {
                $file_dirs['plugin'] = $normalize_path(WP_CONTENT_DIR . '/plugins');
            }
            
            // MU Plugin directory
            if (defined('WPMU_PLUGIN_DIR')) {
                $file_dirs['mu-plugin'] = $normalize_path(WPMU_PLUGIN_DIR);
            } elseif (defined('WP_CONTENT_DIR')) {
                $file_dirs['mu-plugin'] = $normalize_path(WP_CONTENT_DIR . '/mu-plugins');
            }
            
            // Theme directories 
            if (defined('WP_CONTENT_DIR')) {
                $file_dirs['theme'] = $normalize_path(WP_CONTENT_DIR . '/themes');
            }
            
            // WordPress core
            if (defined('ABSPATH')) {
                $file_dirs['core'] = $normalize_path(ABSPATH);
            }
        }
        
        return $file_dirs;
    }

    /**
     * Get plugin component info
     *
     * @param string $file File path
     * @param DBTK_Component $component Component object to populate
     * @return DBTK_Component
     */
    protected static function get_plugin_component($file, $component) {

        $plugin_dir = null;
        if (defined('WP_PLUGIN_DIR')) {
            $plugin_dir = str_replace('\\', '/', WP_PLUGIN_DIR);
        } elseif (defined('WP_CONTENT_DIR')) {
            $plugin_dir = str_replace('\\', '/', WP_CONTENT_DIR . '/plugins');
        }
        
        if (!$plugin_dir) {
            return $component;
        }
        
        $relative_path = str_replace($plugin_dir . '/', '', $file);
        $plugin_folder = explode('/', $relative_path)[0];
        
        // Try to get plugin name from headers without WordPress functions
        $plugin_file = $plugin_dir . '/' . $plugin_folder . '/' . $plugin_folder . '.php';
        if (!file_exists($plugin_file)) {
            // Try common alternative names ¯\_(ツ)_/¯ 
            $alternatives = ['plugin.php', 'index.php', basename($plugin_folder) . '.php'];
            foreach ($alternatives as $alt) {
                $test_file = $plugin_dir . '/' . $plugin_folder . '/' . $alt;
                if (file_exists($test_file)) {
                    $plugin_file = $test_file;
                    break;
                }
            }
        }
        
        $plugin_name = $plugin_folder;
        if (file_exists($plugin_file)) {
            // Simple plugin name extraction 
            $content = file_get_contents($plugin_file);
            if ($content && preg_match('/Plugin Name:\s*(.+)/i', $content, $matches)) {
                $plugin_name = trim($matches[1]);
            }
        }
        
        $component->name = $plugin_name;
        $component->context = $plugin_folder;
        
        return $component;
    }

    /**
     * Get MU plugin component info
     *
     * @param string $file File path
     * @param DBTK_Component $component Component object to populate
     * @return DBTK_Component
     */
    protected static function get_mu_plugin_component($file, $component) {

        $mu_plugin_dir = null;
        if (defined('WPMU_PLUGIN_DIR')) {
            $mu_plugin_dir = str_replace('\\', '/', WPMU_PLUGIN_DIR);
        } elseif (defined('WP_CONTENT_DIR')) {
            $mu_plugin_dir = str_replace('\\', '/', WP_CONTENT_DIR . '/mu-plugins');
        }
        
        if (!$mu_plugin_dir) {
            return $component;
        }
        
        $relative_path = str_replace($mu_plugin_dir . '/', '', $file);
        $parts = explode('/', $relative_path);
        $mu_plugin = $parts[0];
        
        $component->name = $mu_plugin;
        $component->context = $mu_plugin;
        $component->type = 'mu-plugin';
        
        return $component;
    }

    /**
     * Get theme component info
     *
     * @param string $file File path
     * @param DBTK_Component $component Component object to populate
     * @return DBTK_Component
     */
    protected static function get_theme_component($file, $component) {
        $theme_name = 'Unknown Theme';
        $theme_context = 'unknown';
        
        if (defined('WP_CONTENT_DIR')) {
            $themes_dir = str_replace('\\', '/', WP_CONTENT_DIR . '/themes');
            if (strpos($file, $themes_dir) === 0) {
                $relative_path = str_replace($themes_dir . '/', '', $file);
                $theme_folder = explode('/', $relative_path)[0];
                
                // Try to get theme name from style.css
                $style_file = $themes_dir . '/' . $theme_folder . '/style.css';
                if (file_exists($style_file)) {
                    $content = file_get_contents($style_file);
                    if ($content && preg_match('/Theme Name:\s*(.+)/i', $content, $matches)) {
                        $theme_name = trim($matches[1]);
                    }
                }
                
                if ($theme_name === 'Unknown Theme') {
                    $theme_name = $theme_folder;
                }
                
                $theme_context = $theme_folder;
            }
        }
        
        $component->name = $theme_name;
        $component->context = $theme_context;
        
        return $component;
    }
}