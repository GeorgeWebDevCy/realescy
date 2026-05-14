<?php
/**
 * WP Debug Toolkit Database Drop-in
 * 
 * This file replaces WordPress's default database class with our enhanced version
 * that captures detailed query information for debugging purposes.
 * 
 * @package wpdebugtoolkit
 */


$content_dir = dirname(__FILE__);
$plugin_dir = $content_dir . '/plugins/wpdebugtoolkit';

// Define basic constants if they don't exist yet 
if (!defined('WP_CONTENT_DIR')) {
    define('WP_CONTENT_DIR', $content_dir);
}
if (!defined('WP_PLUGIN_DIR')) {
    define('WP_PLUGIN_DIR', $content_dir . '/plugins');
}
if (!defined('WPMU_PLUGIN_DIR')) {
    define('WPMU_PLUGIN_DIR', $content_dir . '/mu-plugins');
}
if (!defined('ABSPATH')) {
    define('ABSPATH', dirname($content_dir) . '/');
}

// Check if our plugin files exist
$required_files = [
    $plugin_dir . '/includes/class-dbtk-component.php',
    $plugin_dir . '/includes/class-dbtk-util.php', 
    $plugin_dir . '/includes/class-dbtk-backtrace.php',
    $plugin_dir . '/includes/class-dbtk-db.php'
];

foreach ($required_files as $file) {
    if (!file_exists($file)) {
        return;
    }
}

// Load our enhanced database classes
require_once $plugin_dir . '/includes/class-dbtk-component.php';
require_once $plugin_dir . '/includes/class-dbtk-util.php';
require_once $plugin_dir . '/includes/class-dbtk-backtrace.php';
require_once $plugin_dir . '/includes/class-dbtk-db.php';

// Create the global $wpdb using our enhanced class
global $wpdb;

if (!isset($wpdb)) {
    $wpdb = new DBTK_DB(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
} 