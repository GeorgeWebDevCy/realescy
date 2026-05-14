<?php
/**
 * Plugin Name: WP Debug Toolkit Pro
 * Plugin URI: https://wpdebugtoolkit.com
 * Description: Advanced debugging toolkit for WordPress with log viewer and error management.
 * Version: 1.2.0
 * Author: WP Debug Toolkit
 * Author URI: https://wpdebugtoolkit.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wpdebugtoolkit
 */

namespace DebugToolkit;

if (!defined('WPINC')) {
    die;
}

define('DBTK_DEBUG_TOOLKIT_FILE', __FILE__);
define('DBTK_DEBUG_TOOLKIT_PATH', plugin_dir_path(__FILE__));
define('DBTK_DEBUG_TOOLKIT_URL', plugin_dir_url(__FILE__));
define('DBTK_DEBUG_TOOLKIT_BASENAME', plugin_basename(__FILE__));

require_once DBTK_DEBUG_TOOLKIT_PATH . 'includes/class-error-handler.php';

spl_autoload_register(function ($class) {

    if (strpos($class, __NAMESPACE__) !== 0) {
        return;
    }

    $relative_class = substr($class, strlen(__NAMESPACE__) + 1);
    
    if (strpos($relative_class, 'Traits\\') === 0) {
        $path = 'includes/traits/trait-';
        $relative_class = substr($relative_class, strlen('Traits\\'));
    } elseif (strpos($relative_class, 'Services\\') === 0) {
        $path = 'includes/services/class-';
        $relative_class = substr($relative_class, strlen('Services\\'));
    } else {
        $path = 'includes/class-';
    }
    
    $file_name = strtolower(str_replace('_', '-', $relative_class));
    
    $file = DBTK_DEBUG_TOOLKIT_PATH . $path . $file_name . '.php';
    
    if (file_exists($file)) {
        require_once $file;
    }
});

function load_textdomain(): void {
    load_plugin_textdomain(
        'wpdebugtoolkit',
        false,
        dirname(DBTK_DEBUG_TOOLKIT_BASENAME) . '/languages/'
    );
}

function init(): void {
    if (defined('REST_REQUEST') && REST_REQUEST) {
        error_reporting(0);
        ini_set('display_errors', 0);
    }

    Core::get_instance();

    if (is_admin()) {
        Admin::get_instance();
    }
}

/**
 * Apply PHP limit settings at runtime
 *
 * @return void
 */
function apply_php_limits(): void {
    // Memory limit (runtime change via ini_set)
    if (get_option('dbtk_enable_memory_limit', false)) {
        $memory = normalize_php_size_option(get_option('dbtk_memory_limit'), 64 * MB_IN_BYTES, 8 * GB_IN_BYTES);
        if ($memory !== null) {
            @ini_set('memory_limit', $memory['ini_value']);
        }
    }

    // Upload max filesize (via WordPress filter - persistent)
    if (get_option('dbtk_enable_upload_limit', false)) {
        $upload_limit = normalize_php_size_option(get_option('dbtk_upload_max_filesize'), 1 * MB_IN_BYTES, 2 * GB_IN_BYTES);
        if ($upload_limit !== null) {
            add_filter('upload_size_limit', function($size) use ($upload_limit) {
                return $upload_limit['bytes'] > 0 ? $upload_limit['bytes'] : $size;
            });
        }
    }

    // Max execution time (runtime change via set_time_limit)
    $max_time = normalize_execution_time_option(get_option('dbtk_max_execution_time'));
    if ($max_time !== null && function_exists('set_time_limit')) {
        @set_time_limit($max_time);
    }
}

/**
 * Convert arbitrary ini-style strings into sane byte values
 *
 * @param mixed $value
 * @param int $min_bytes
 * @param int $max_bytes
 * @return array{bytes:int, ini_value:string}|null
 */
function normalize_php_size_option($value, int $min_bytes, int $max_bytes) {
    if (!is_scalar($value)) {
        return null;
    }

    $raw = trim((string) $value);
    if ($raw === '' || $raw === '0') {
        return null;
    }

    if (!preg_match('/^\d+\s*(K|M|G)?$/i', $raw)) {
        return null;
    }

    $bytes = wp_convert_hr_to_bytes($raw);
    if ($bytes <= 0) {
        return null;
    }

    $bytes = max($min_bytes, $bytes);
    $bytes = min($max_bytes, $bytes);

    return [
        'bytes' => $bytes,
        'ini_value' => bytes_to_ini_notation($bytes),
    ];
}

/**
 * Convert bytes back into ini friendly notation.
 *
 * @param int $bytes
 * @return string
 */
function bytes_to_ini_notation(int $bytes): string {
    if ($bytes % GB_IN_BYTES === 0) {
        return ($bytes / GB_IN_BYTES) . 'G';
    }

    if ($bytes % MB_IN_BYTES === 0) {
        return ($bytes / MB_IN_BYTES) . 'M';
    }

    if ($bytes % KB_IN_BYTES === 0) {
        return ($bytes / KB_IN_BYTES) . 'K';
    }

    return (string) $bytes;
}

/**
 * Normalize execution time option (seconds).
 *
 * @param mixed $value
 * @return int|null
 */
function normalize_execution_time_option($value): ?int {
    if (!is_scalar($value)) {
        return null;
    }

    $time = (int) trim((string) $value);
    if ($time <= 0) {
        return null;
    }

    $time = max(10, $time); 
    $time = min(900, $time); 

    return $time;
}

/**
 * Run daily log cleanup task
 *
 * @return void
 */
function run_daily_cleanup(): void {
    $log_cleaner = Core::get_service('log_cleaner');
    if ($log_cleaner) {
        $log_cleaner->run_cleanup();
    }
}

/**
 * Fallback cleanup trigger for low-traffic sites.
 *
 * @return void
 */
function maybe_run_log_cleanup(): void {
    if (defined('DOING_CRON') && DOING_CRON) {
        return;
    }

    if (wp_installing()) {
        return;
    }

    $last_run = (int) get_option('dbtk_last_cleanup_timestamp', 0);
    $interval = DAY_IN_SECONDS;

    if ($last_run && (time() - $last_run) < $interval) {
        return;
    }

    if (get_transient('dbtk_cleanup_lock')) {
        return;
    }

    set_transient('dbtk_cleanup_lock', 1, 5 * MINUTE_IN_SECONDS);

    try {
        run_daily_cleanup();
        update_option('dbtk_last_cleanup_timestamp', time(), false);
    } finally {
        delete_transient('dbtk_cleanup_lock');
    }
}

add_action('init', __NAMESPACE__ . '\\load_textdomain', 0);
add_action('init', __NAMESPACE__ . '\\init', 1);
add_action('init', __NAMESPACE__ . '\\apply_php_limits', 2);
add_action('init', __NAMESPACE__ . '\\maybe_run_log_cleanup', 3);
add_action('dbtk_daily_log_cleanup', __NAMESPACE__ . '\\run_daily_cleanup');

// WP-CLI Commands.
// For environment setup help: https://wpdebugtoolkit.com/docs/cli-setup
// For LLM agent integration: npx skills add WP-Debug-Toolkit/wpdt-cli
if ( defined( 'WP_CLI' ) && WP_CLI ) {
    \WP_CLI::add_command( 'dbtk', CLI::class );
    \WP_CLI::add_command( 'dbtk license',   CLI_License::class );
    \WP_CLI::add_command( 'dbtk debug',     CLI_Debug::class );
    \WP_CLI::add_command( 'dbtk viewer',    CLI_Viewer::class );
    \WP_CLI::add_command( 'dbtk log',       CLI_Log::class );
    \WP_CLI::add_command( 'dbtk query-log', CLI_Query_Log::class );
    \WP_CLI::add_command( 'dbtk api',      CLI_Api::class );
}

register_activation_hook(DBTK_DEBUG_TOOLKIT_FILE, function() {
    Activator::activate();
});

register_deactivation_hook(DBTK_DEBUG_TOOLKIT_FILE, function() {
    Deactivator::deactivate();
});

register_uninstall_hook(DBTK_DEBUG_TOOLKIT_FILE, [__NAMESPACE__ . '\\Uninstaller', 'uninstall']); 
