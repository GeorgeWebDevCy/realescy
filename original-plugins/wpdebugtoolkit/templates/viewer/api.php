<?php
error_reporting(0);
ini_set('display_errors', 0);

// Security headers for API responses
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");

define('DBTK_VIEWER_CONTEXT', 'api');

if (!defined('DBTK_VIEWER_DIR_NAME')) {
    $viewer_dir_name = basename(__DIR__);
    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $viewer_dir_name)) {
        $viewer_dir_name = 'wpdebugtoolkit';
    }

    define('DBTK_VIEWER_DIR_NAME', $viewer_dir_name);
}

define('DBTK_ONE_HOUR', 3600);
define('DBTK_THIRTY_MINUTES', 1800);
define('DBTK_ONE_DAY', 86400);

if (!defined('DBTK_QUERY_LOG_LINE_PREFIX')) {
    define('DBTK_QUERY_LOG_LINE_PREFIX', 'DBTKQ1:');
}

// Load SQLite rate limiter
require_once __DIR__ . '/rate-limiter.php';

// Load SQLite settings manager
require_once __DIR__ . '/settings-manager.php';

/**
 * Component Cache 
 */
class Standalone_Query_Component_Cache {
    private static $plugin_names = [];
    private static $theme_names = [];
    private static $component_resolutions = [];
    private static $cache_file = null;
    private static $cache_loaded = false;
    
    /**
     * @return void
     */
    public static function init() {
        if (self::$cache_loaded) return;

        // Cache directory
        self::$cache_file = dbtk_viewer_cache_path('component-cache.php');
        self::load_cache();
        self::$cache_loaded = true;
    }
    
    public static function get_plugin_name(string $plugin_slug) {
        self::init();
        
        if (isset(self::$plugin_names[$plugin_slug])) {
            return self::$plugin_names[$plugin_slug];
        }
        
        $name = self::load_plugin_name($plugin_slug);
        self::$plugin_names[$plugin_slug] = $name;
        self::save_cache();
        return $name;
    }
    
    public static function get_theme_name(string $theme_slug) {
        self::init();
        
        if (isset(self::$theme_names[$theme_slug])) {
            return self::$theme_names[$theme_slug];
        }
        
        $name = self::load_theme_name($theme_slug);
        self::$theme_names[$theme_slug] = $name;
        self::save_cache();
        return $name;
    }
    
    public static function resolve_component(string $file_path) {
        self::init();
        
        $cache_key = md5($file_path);
        if (isset(self::$component_resolutions[$cache_key])) {
            return self::$component_resolutions[$cache_key];
        }
        
        $component = self::analyze_file_path($file_path);
        self::$component_resolutions[$cache_key] = $component;
        self::save_cache();
        return $component;
    }
    
    private static function load_plugin_name(string $plugin_slug): string {
        // Find WordPress content directory 
        $wp_content_dir = dirname(dirname(__DIR__));
        $plugins_path = $wp_content_dir . '/plugins/' . $plugin_slug;
        
        if (!is_dir($plugins_path)) {
            return ucwords(str_replace(['-', '_'], ' ', $plugin_slug));
        }
        
        $possible_files = [
            $plugin_slug . '.php',
            'plugin.php', 
            'index.php',
            basename($plugin_slug) . '.php'
        ];
        
        foreach ($possible_files as $file) {
            $file_path = $plugins_path . '/' . $file;
            if (file_exists($file_path)) {
                $content = @file_get_contents($file_path, false, null, 0, 8192);
                if ($content && preg_match('/Plugin Name:\s*(.+)/i', $content, $matches)) {
                    return trim($matches[1]);
                }
            }
        }
        
        return ucwords(str_replace(['-', '_'], ' ', $plugin_slug));
    }
    
    private static function load_theme_name(string $theme_slug): string {
        $wp_content_dir = dirname(dirname(__DIR__));
        $style_path = $wp_content_dir . '/themes/' . $theme_slug . '/style.css';
        
        if (file_exists($style_path)) {
            $content = @file_get_contents($style_path, false, null, 0, 8192);
            if ($content && preg_match('/Theme Name:\s*(.+)/i', $content, $matches)) {
                return trim($matches[1]);
            }
        }
        
        return ucwords(str_replace(['-', '_'], ' ', $theme_slug));
    }
    
    /**
     * @return (mixed|null|string)[]
     *
     * @psalm-return array{name: string, type: string, slug: null|string, display_name: mixed|string}
     */
    private static function analyze_file_path(string $file_path): array {
        // Standardize directory paths first
        $file_path = str_replace('\\', '/', $file_path);
        $file_path = rtrim($file_path, '/');
        
        $component = [
            'name' => 'Unknown',
            'type' => 'unknown', 
            'slug' => null,
            'display_name' => 'Unknown'
        ];
        
        // Define directory mappings
        $wp_content_dir = dirname(dirname(__DIR__));
        $file_dirs = [
            'plugin' => $wp_content_dir . '/plugins',
            'mu-plugin' => $wp_content_dir . '/mu-plugins', 
            'theme' => $wp_content_dir . '/themes'
        ];
        
        // Add WordPress core directories
        $wp_root = dirname($wp_content_dir);
        $file_dirs['core'] = $wp_root . '/wp-includes';
        $file_dirs['admin'] = $wp_root . '/wp-admin';
        
        // Check each directory type
        foreach ($file_dirs as $type => $dir) {
            if ($dir && strpos($file_path, self::trailingslashit($dir)) === 0) {
                $relative_path = substr($file_path, strlen(self::trailingslashit($dir)));
                
                switch ($type) {
                    case 'plugin':
                        if (preg_match('/^([^\/]+)\//', $relative_path, $matches)) {
                            $plugin_slug = $matches[1];
                            $component = [
                                'name' => $plugin_slug,
                                'type' => 'plugin',
                                'slug' => $plugin_slug,
                                'display_name' => self::get_plugin_name($plugin_slug)
                            ];
                        }
                        break;
                        
                    case 'mu-plugin':
                        $mu_plugin_file = explode('/', $relative_path)[0];
                        $component = [
                            'name' => $mu_plugin_file,
                            'type' => 'mu-plugin',
                            'slug' => $mu_plugin_file,
                            'display_name' => 'MU Plugin: ' . ucwords(str_replace(['-', '_'], ' ', $mu_plugin_file))
                        ];
                        break;
                        
                    case 'theme':
                        if (preg_match('/^([^\/]+)\//', $relative_path, $matches)) {
                            $theme_slug = $matches[1];
                            $component = [
                                'name' => $theme_slug,
                                'type' => 'theme',
                                'slug' => $theme_slug,
                                'display_name' => self::get_theme_name($theme_slug) . ' (Theme)'
                            ];
                        }
                        break;
                        
                    case 'admin':
                        $component = [
                            'name' => 'wp-admin',
                            'type' => 'core',
                            'slug' => 'wp-admin',
                            'display_name' => 'WordPress Admin'
                        ];
                        break;
                        
                    case 'core':
                        $component = [
                            'name' => 'wp-core', 
                            'type' => 'core',
                            'slug' => 'wp-core',
                            'display_name' => 'WordPress Core'
                        ];
                        break;
                }
                
                break; 
            }
        }
        
        return $component;
    }
    
    /**
     * Trailing slash helper
     */
    private static function trailingslashit(string $string): string {
        return rtrim($string, '/\\') . '/';
    }
    
    /**
     * @return void
     */
    private static function load_cache() {
        if (!self::$cache_file || !file_exists(self::$cache_file)) return;
        
        try {
            $cache_data = @include self::$cache_file;
            if (!is_array($cache_data)) return;
            
            // Check if cache is expired 
            $cache_time = $cache_data['cache_time'] ?? 0;
            if (time() - $cache_time > DBTK_ONE_HOUR) return;
            
            self::$plugin_names = $cache_data['plugin_names'] ?? [];
            self::$theme_names = $cache_data['theme_names'] ?? [];
            self::$component_resolutions = $cache_data['component_resolutions'] ?? [];
        } catch (Exception $e) {

        }
    }
    
    /**
     * @return void
     */
    private static function save_cache() {
        if (!self::$cache_file) return;
        
        try {
            $cache_data = [
                'cache_time' => time(),
                'plugin_names' => self::$plugin_names,
                'theme_names' => self::$theme_names, 
                'component_resolutions' => self::$component_resolutions
            ];
            
            $php_content = "<?php\n";
            $php_content .= "// Standalone Query Component Cache - Generated " . date('Y-m-d H:i:s') . "\n";
            $php_content .= "if (!defined('DBTK_VIEWER_CONTEXT')) { exit; }\n";
            $php_content .= "return " . var_export($cache_data, true) . ";\n";
            
            $temp_file = self::$cache_file . '.tmp.' . uniqid();
            if (@file_put_contents($temp_file, $php_content, LOCK_EX) !== false) {
                @chmod($temp_file, 0644);
                @rename($temp_file, self::$cache_file);
            }
        } catch (Exception $e) {
        }
    }
    
    /**
     * @return (bool|int)[]
     *
     * @psalm-return array{plugin_names_cached: int<0, max>, theme_names_cached: int<0, max>, component_resolutions_cached: int<0, max>, cache_file_exists: bool, cache_file_size: false|int}
     */
    public static function get_stats(): array {
        self::init();
        
        return [
            'plugin_names_cached' => count(self::$plugin_names),
            'theme_names_cached' => count(self::$theme_names),
            'component_resolutions_cached' => count(self::$component_resolutions),
            'cache_file_exists' => self::$cache_file && file_exists(self::$cache_file),
            'cache_file_size' => self::$cache_file && file_exists(self::$cache_file) ? filesize(self::$cache_file) : 0
        ];
    }
}

/**
 * Generate CSRF token
 * 
 * @return string 
 */
function dbtk_generate_csrf_token() {
    return bin2hex(random_bytes(32));
}

/**
 * Set a CSRF token cookie 
 * 
 * @return string 
 */
function dbtk_set_csrf_cookie() {
    dbtk_init_session();

    $token = dbtk_generate_csrf_token();
    $expires = time() + DBTK_ONE_HOUR;

    // Store in server-side session for validation
    $_SESSION['dbtk_csrf'] = $token;

    $secure = isSecure();

    // Cookie still needed so client JS can read and send the token back
    setcookie('dbtk_csrf', $token, [
        'expires' => $expires,
        'path' => '/',
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Strict'
    ]);

    return $token;
}

/**
 * Validate CSRF 
 * 
 * @return bool 
 */
function dbtk_validate_csrf_token() {
    dbtk_init_session();

    $session_token = isset($_SESSION['dbtk_csrf']) ? $_SESSION['dbtk_csrf'] : '';

    $header_token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    $post_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';

    $submitted_token = $header_token ?: $post_token;

    if (empty($session_token) || empty($submitted_token)) {
        return false;
    }

    return hash_equals($session_token, $submitted_token);
}

/**
 * Standarize error handling
 *
 * @param Exception 
 * @param string 
 *
 * @return never
 */
function dbtk_handle_error($e, $context = '') {
    error_log("Debug Toolkit Viewer Error" . ($context ? " [$context]" : '') . ": " . $e->getMessage() . PHP_EOL, 3, DBTK_VIEWER_LOG_FILE);
    
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'An internal error occurred.'
    ]);
    exit;
}

/**
 * Custom error handler
 * 
 * @param int $errno Error number
 * @param string $errstr Error message
 * @param string $errfile File where the error occurred
 * @param int $errline Line where the error occurred
 * @return bool 
 */
function dbtk_viewer_error_handler($errno, $errstr, $errfile, $errline) {
    $error_message = date('[Y-m-d H:i:s]') . " [$errno] $errstr in $errfile:$errline";
    error_log($error_message . PHP_EOL, 3, DBTK_VIEWER_LOG_FILE);
    return true; 
}

/**
 * Custom exception handler
 *
 * @param Exception 
 *
 * @return never
 */
function dbtk_viewer_exception_handler($e) {
    dbtk_handle_error($e, 'Uncaught Exception');
}

set_error_handler('dbtk_viewer_error_handler');
set_exception_handler('dbtk_viewer_exception_handler');

/**
 * Standard viewer API response format
 *
 * @param mixed 
 * @param bool 
 * @param int $status HTTP status code
 * @param string $error Optional error message
 *
 * @return never Outputs JSON response and exits
 */
/**
 * @return never
 */
function dbtk_viewer_api_response($data, $success = true, $status = 200, $error = '') {

    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-Accel-Expires: 0'); 
    header('Surrogate-Control: no-store'); 
    
    header('Content-Type: application/json');
    http_response_code($status);
    
    $response = [
        'success' => $success
    ];
    
    if ($success) {
        $response['data'] = $data;
    } else {
        $response['error'] = $error;
    }
    
    echo json_encode($response);
    exit;
}

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(dirname(__FILE__)) . '/');
}

if (!defined('WP_CONTENT_DIR')) {
    define('WP_CONTENT_DIR', ABSPATH . 'wp-content');
}

$config = require __DIR__ . '/config.php';

if (!defined('DBTK_VIEWER_LOG_FILE')) {
    $log_file = isset($config['log_file']) ? $config['log_file'] : sys_get_temp_dir() . '/dbtk_viewer.log';
    define('DBTK_VIEWER_LOG_FILE', $log_file);
}

/**
 * Normalize the list of trusted proxy IPs defined in config
 *
 * @param mixed $entries
 * @return array<int, string>
 */
function dbtk_normalize_trusted_proxy_list($entries): array {
    if (is_string($entries)) {
        $entries = preg_split('/[\s,]+/', $entries);
    }

    if (!is_array($entries)) {
        return [];
    }

    $normalized = [];
    foreach ($entries as $entry) {
        if (!is_string($entry)) {
            continue;
        }

        $ip = trim($entry);
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            $normalized[] = $ip;
        }
    }

    return array_values(array_unique($normalized));
}

/**
 * Check if a given IP belongs to a trusted proxy list.
 */
function dbtk_is_trusted_proxy_ip($ip): bool {
    global $dbtk_viewer_trusted_proxies;
    return $ip !== '' && in_array($ip, $dbtk_viewer_trusted_proxies, true);
}

/**
 * Log viewer security-related events.
 */
function dbtk_log_security_event($message): void {
    $formatted = sprintf('[%s] %s', date('Y-m-d H:i:s'), $message);
    error_log($formatted . PHP_EOL, 3, DBTK_VIEWER_LOG_FILE);
}

$dbtk_viewer_trusted_proxies = dbtk_normalize_trusted_proxy_list($config['security']['trusted_proxy_ips'] ?? []);

/**
 * Load auth settings
 *
 * @return (bool|mixed|string)[]
 *
 * @psalm-return array{password_protection_enabled: bool, password_hash: ''|mixed}
 */
function dbtk_load_auth_settings(): array {
    $auth_file_path = __DIR__ . '/auth.php';
    
    if (!file_exists($auth_file_path)) {
        return [
            'password_protection_enabled' => false,
            'password_hash' => ''
        ];
    }

    $auth_data = @include $auth_file_path;
    
    if (!is_array($auth_data)) {
        return [
            'password_protection_enabled' => false,
            'password_hash' => ''
        ];
    }
    
    return [
        'password_protection_enabled' => isset($auth_data['password_protection_enabled']) ? (bool)$auth_data['password_protection_enabled'] : false,
        'password_hash' => isset($auth_data['password_hash']) ? $auth_data['password_hash'] : ''
    ];
}

$auth_settings = dbtk_load_auth_settings();
$password_hash = $auth_settings['password_hash'];
$is_password_protection_enabled = $auth_settings['password_protection_enabled'];


$allowed_actions = [
    'get_logs',
    'clear_logs',
    'get_file_content',
    'get_config', 
    'get_modules_status',
    'disable_specific_plugins',
    'enable_specific_plugins',
    'disable_specific_themes',
    'enable_specific_themes',
    'get_csrf_token',
    'authenticate',
    'check_auth',
    'get_query_statistics',
    'get_query_settings',  
    'get_recent_queries',
    'get_query_dashboard',
    'get_query_stream',
    'get_recording_tags',
    'get_queries_by_tag',
    'check_query_updates', 
    'check_log_updates',   
    'clear_query_logs',    
    'enable_query_logging',
    'disable_query_logging',
    'get_debug_constants',
    'update_debug_constants',
    'get_viewer_settings',   
    'update_viewer_settings',
    'get_viewer_setting',    
    'update_viewer_setting', 
];

function isSecure(): bool {
    // Direct HTTPS
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }

    // Behind trusted reverse proxy (Cloudflare, ALB, nginx, etc.)
    global $dbtk_viewer_trusted_proxies;
    $remote_ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!empty($dbtk_viewer_trusted_proxies) && dbtk_is_trusted_proxy_ip($remote_ip)) {
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) &&
            strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        if (isset($_SERVER['HTTP_X_FORWARDED_SSL']) &&
            $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') {
            return true;
        }
    }

    return false;
}
/**
 * Get client IP address
 *
 * @return scalar|string[]
 *
 * @psalm-return non-empty-list<string>|scalar
 */
function dbtk_get_client_ip() {
    static $detected_ip = null;

    if ($detected_ip !== null) {
        return $detected_ip;
    }

    $remote_ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $trusted_proxy = $remote_ip && dbtk_is_trusted_proxy_ip($remote_ip);

    if ($trusted_proxy) {
        $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_TRUE_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP'];
        foreach ($ip_keys as $key) {
            if (empty($_SERVER[$key])) {
                continue;
            }

            $ip_value = $_SERVER[$key];
            $candidates = strpos($ip_value, ',') !== false ? explode(',', $ip_value) : [$ip_value];
            foreach ($candidates as $candidate) {
                $candidate = trim($candidate);
                if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP)) {
                    dbtk_log_security_event("Trusted proxy {$remote_ip} forwarded client IP {$candidate} via {$key}");
                    $detected_ip = $candidate;
                    return $detected_ip;
                }
            }
        }

        dbtk_log_security_event("Trusted proxy {$remote_ip} did not supply a valid forwarded client IP. Falling back to proxy address.");
    }
    // Note: Forwarded IP headers from untrusted sources are silently ignored

    if ($remote_ip !== '') {
        $detected_ip = $remote_ip;
        return $detected_ip;
    }

    $detected_ip = '127.0.0.1';
    return $detected_ip;
}

/**
 * Get rate limit data file path 
 * 
 * @return string
 */
function dbtk_get_rate_limit_file() {
    $viewer_hash = substr(md5(dirname(__FILE__)), 0, 8);
    return dirname(__FILE__) . '/rl_' . $viewer_hash . '.php';
}


/**
 * Load rate limit data 
 * 
 * @return array
 */
function dbtk_load_rate_limit_data() {
    $file = dbtk_get_rate_limit_file();
    
    if (!file_exists($file)) {
        return [];
    }
    
    $data = @include $file;
    if (!is_array($data)) {
        return [];
    }
    
    $now = time();
    $cleaned = [];
    foreach ($data as $ip => $attempts) {
        if (is_array($attempts) && !empty($attempts)) {

            $recent = array_filter($attempts, function($timestamp) use ($now) {
                return ($now - $timestamp) < DBTK_ONE_DAY;
            });
            if (!empty($recent)) {
                $cleaned[$ip] = array_values($recent);
            }
        }
    }
    
    return $cleaned;
}

/**
 * Save rate limit data 
 * 
 * @param array $data
 * @return bool
 */
function dbtk_save_rate_limit_data($data) {
    $file = dbtk_get_rate_limit_file();
    
    $php_content = "<?php\n";
    $php_content .= "// Rate limit data - secure from web access\n";
    $php_content .= "if (!defined('DBTK_VIEWER_CONTEXT') || basename(\$_SERVER['SCRIPT_NAME']) !== 'api.php') {\n";
    $php_content .= "    http_response_code(403);\n";
    $php_content .= "    exit('Access denied');\n";
    $php_content .= "}\n\n";
    $php_content .= "return " . var_export($data, true) . ";\n";
    
    $temp_file = $file . '.tmp.' . uniqid();
    $result = @file_put_contents($temp_file, $php_content, LOCK_EX);
    
    if ($result === false) {
        error_log("Failed to write rate limit file: $temp_file", 3, DBTK_VIEWER_LOG_FILE);
        @unlink($temp_file);
        return false;
    }
    
    @chmod($temp_file, 0600);

    if (!@rename($temp_file, $file)) {
        @unlink($temp_file);
        return false;
    }

    return true;
}

/**
 * Check if IP is rate limited 
 *
 * @param string $ip
 * @return array ['limited' => bool, 'wait_time' => int, 'attempts' => int, 'lockout' => bool]
 */
function dbtk_check_rate_limit($ip) {
    static $limiter = null;

    if ($limiter === null) {
        $limiter = new DBTK_Rate_Limiter();
    }

    return $limiter->check_rate_limit($ip);
}

/**
 * Record authentication attempt 
 *
 * @param string $ip
 * @param bool $success
 * @return void
 */
function dbtk_record_auth_attempt($ip, $success = false) {
    static $limiter = null;

    if ($limiter === null) {
        $limiter = new DBTK_Rate_Limiter();
    }

    $limiter->record_attempt($ip, $success);
}

/**
 * Initialize session
 */
function dbtk_init_session(): void {
    $secure = isSecure();
    
    $sessionSavePath = session_save_path();
    if (!empty($sessionSavePath) && !is_writable($sessionSavePath)) {
        error_log("Warning: Session save path is not writable: $sessionSavePath", 3, DBTK_VIEWER_LOG_FILE);
        
        $tempDir = sys_get_temp_dir();
        if (is_writable($tempDir)) {
            session_save_path($tempDir);
            error_log("Using alternate session save path: $tempDir", 3, DBTK_VIEWER_LOG_FILE);
        }
    }
    
    $currentSavePath = session_save_path();
    
    session_set_cookie_params([
        'lifetime' => DBTK_ONE_DAY,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    } 
}

/**
 * Check if user is authenticated 
 *
 * @return bool
 */
function dbtk_is_authenticated() {
    dbtk_init_session();

    // Check if session has authentication flag
    if (!isset($_SESSION['dbtk_authenticated']) || $_SESSION['dbtk_authenticated'] !== true) {
        return false;
    }

    // Check session timeout 
    $session_timeout = DBTK_THIRTY_MINUTES;
    if (isset($_SESSION['dbtk_auth_time'])) {
        $elapsed = time() - $_SESSION['dbtk_auth_time'];
        if ($elapsed > $session_timeout) {
            error_log("Session timeout for authenticated user (elapsed: {$elapsed}s)", 3, DBTK_VIEWER_LOG_FILE);
            dbtk_destroy_session();
            return false;
        }
    }

    // Check IP binding (can be disabled for proxied environments)
    require_once __DIR__ . '/settings-manager.php';
    $ip_binding_disabled = DBTK_Viewer_Settings::instance()->get('disable_ip_binding', false);

    if (!$ip_binding_disabled) {
        $current_ip = dbtk_get_client_ip();
        if (isset($_SESSION['dbtk_auth_ip'])) {
            if ($_SESSION['dbtk_auth_ip'] !== $current_ip) {
                error_log("IP mismatch for session. Expected: {$_SESSION['dbtk_auth_ip']}, Got: {$current_ip}", 3, DBTK_VIEWER_LOG_FILE);
                dbtk_destroy_session();
                return false;
            }
        }
    }

    // Refresh auth time on each request 
    $_SESSION['dbtk_auth_time'] = time();

    return true;
}

/**
 * Destroy session and clear authentication
 */
function dbtk_destroy_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        session_destroy();
    }
}

/**
 * Authenticate user
 * 
 * @param string 
 * @return bool|array 
 */
function dbtk_authenticate($password) {
    global $password_hash;
    
    if (empty($password_hash)) {
        error_log("Authentication failed: No password hash configured", 3, DBTK_VIEWER_LOG_FILE);
        return ['success' => false, 'error' => 'System configuration error'];
    }
    
    $client_ip = dbtk_get_client_ip();
    
    $rate_limit = dbtk_check_rate_limit($client_ip);
    
    if ($rate_limit['limited']) {
        error_log("Authentication blocked for IP $client_ip: " . ($rate_limit['lockout'] ? 'LOCKOUT' : 'RATE_LIMITED'), 3, DBTK_VIEWER_LOG_FILE);
        
        if ($rate_limit['lockout']) {
            return [
                'success' => false,
                'error' => 'Too many failed attempts. Access locked for 24 hours.',
                'lockout' => true,
                'wait_time' => $rate_limit['wait_time']
            ];
        }
        
        return [
            'success' => false,
            'error' => 'Too many failed attempts. Please wait before trying again.',
            'rate_limited' => true,
            'wait_time' => $rate_limit['wait_time'],
            'attempts' => $rate_limit['attempts']
        ];
    }

    $authenticated = password_verify($password, $password_hash);
    
    dbtk_record_auth_attempt($client_ip, $authenticated);
    
    if ($authenticated) {
        dbtk_init_session();
        
        session_regenerate_id(true);
        
        $_SESSION['dbtk_authenticated'] = true;
        $_SESSION['dbtk_auth_time'] = time();
        $_SESSION['dbtk_auth_ip'] = $client_ip;
        
        session_write_close();
        
        session_start();
        $verification = isset($_SESSION['dbtk_authenticated']) && $_SESSION['dbtk_authenticated'] === true;
        error_log("Authentication successful for IP $client_ip. Session verification: " . ($verification ? "Confirmed" : "Failed"), 3, DBTK_VIEWER_LOG_FILE);
        
        return true;
    } else {
        error_log("Authentication failed for IP $client_ip: Invalid password", 3, DBTK_VIEWER_LOG_FILE);
        
        $updated_limit = dbtk_check_rate_limit($client_ip);
        
        return [
            'success' => false,
            'error' => 'Invalid password',
            'attempts_remaining' => max(0, 10 - $updated_limit['attempts']),
            'next_delay' => $updated_limit['attempts'] < 10 ? $updated_limit['wait_time'] : null
        ];
    }
}

$action = isset($_GET['action']) ? preg_replace('/[^a-z0-9_-]/', '', strtolower(trim($_GET['action']))) : 
          (isset($_POST['action']) ? preg_replace('/[^a-z0-9_-]/', '', strtolower(trim($_POST['action']))) : '');

if (!in_array($action, $allowed_actions, true)) {
    dbtk_viewer_api_response(null, false, 400, 'Invalid action');
}

header('Content-Type: application/json');


// State-changing actions that require CSRF protection
$state_changing_actions = ['clear_logs', 'disable_plugins', 'enable_plugins', 'disable_themes', 'enable_themes','disable_specific_plugins', 'enable_specific_plugins', 'disable_specific_themes', 'enable_specific_themes','enable_query_logging', 'disable_query_logging', 'update_debug_constants'];

// Actions that don't require authentication (login flow)
$skip_auth_actions = ['authenticate', 'check_auth', 'get_csrf_token', 'get_config'];

// Password protection is always enabled - no optional auth since 1.1.0-beta-1
if (!in_array($action, $skip_auth_actions)) {
    // All actions require authentication
    if (!dbtk_is_authenticated()) {
        dbtk_viewer_api_response(null, false, 401, 'Authentication required');
        exit;
    }

    // State-changing actions also require CSRF token
    if (in_array($action, $state_changing_actions)) {
        if (!dbtk_validate_csrf_token()) {
            dbtk_viewer_api_response(null, false, 403, 'CSRF token validation failed');
            exit;
        }
    }
}

try {
    switch ($action) {

        case 'authenticate':
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            if (empty($password)) {
                dbtk_viewer_api_response(null, false, 400, 'Password is required');
            }
            
            $result = dbtk_authenticate($password);

            if ($result === true) {
                dbtk_viewer_api_response([
                    'authenticated' => true
                ]);
            } else {
                $response = ['authenticated' => false];
                $status_code = 401;
                $message = $result['error'] ?? 'Authentication failed';
                
                if (!empty($result['rate_limited'])) {
                    $response['rate_limited'] = true;
                    $response['wait_time'] = $result['wait_time'];
                    $status_code = 429; 
                }
                
                if (!empty($result['lockout'])) {
                    $response['lockout'] = true;
                    $response['wait_time'] = $result['wait_time'];
                    $status_code = 429;
                }
                
                if (isset($result['attempts_remaining'])) {
                    $response['attempts_remaining'] = $result['attempts_remaining'];
                }
                
                dbtk_viewer_api_response($response, false, $status_code, $message);
            }
            break;
            
        case 'check_auth':
            $requires_auth = $is_password_protection_enabled;
            $is_authenticated = $requires_auth ? dbtk_is_authenticated() : true;

            dbtk_viewer_api_response([
                'requires_auth' => $requires_auth,
                'authenticated' => $is_authenticated
            ]);
            break;

        case 'get_config':
            // Return module license configuration
            $modules = isset($config['modules']) ? $config['modules'] : [
                'has_viewer' => false,
                'has_query' => false,
                'has_email' => false,
            ];

            dbtk_viewer_api_response([
                'modules' => $modules
            ]);
            break;

        case 'logout':
            dbtk_destroy_session();
            dbtk_viewer_api_response([
                'success' => true,
                'message' => 'Logged out successfully'
            ]);
            break;

        case 'get_csrf_token':
            $token = dbtk_set_csrf_cookie();
            dbtk_viewer_api_response([
                'token' => $token
            ]);
            break;
            
        case 'get_logs':
            $configured_log = isset($config['configured_log_file']) ? $config['configured_log_file'] : $config['log_file'];
            $logs = dbtk_get_logs($config['log_file'], $configured_log);
            if ($logs['success']) {
                $payload = $logs['data'];
                if (isset($logs['meta'])) {
                    $payload['meta'] = $logs['meta'];
                }
                header('Content-Type: application/json');
                echo json_encode($payload);
                exit;
            } else {
                $error_response = ['error' => $logs['error']];
                if (isset($logs['meta'])) {
                    $error_response['meta'] = $logs['meta'];
                }
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode($error_response);
                exit;
            }
            break;
            
        case 'clear_logs':

            if (!dbtk_validate_csrf_token()) {
                dbtk_viewer_api_response(null, false, 403, 'Invalid or missing CSRF token');
            }
            
            $result = dbtk_clear_logs($config['log_file']);
            if ($result['success']) {
                dbtk_viewer_api_response($result);
            } else {
                dbtk_viewer_api_response(null, false, 400, $result['error']);
            }
            break;
            
        case 'get_file_content':
            if (!isset($_GET['file']) || !isset($_GET['line'])) {
                dbtk_viewer_api_response(null, false, 400, 'Missing file or line parameter');
            }
            
            $file = isset($_GET['file']) ? strip_tags(trim($_GET['file'])) : '';
            $line = (int)$_GET['line'];
            $original_log_entry = isset($_GET['log_entry']) ? strip_tags(trim(urldecode($_GET['log_entry']))) : null;
            
            if (!dbtk_validate_file_path($file)) {

                dbtk_viewer_api_response([
                    'content' => ['Invalid file path'],
                    'start_line' => 1,
                    'error_line' => $line,
                    'file' => $file,
                    'total_lines' => 1,
                    'original_log_entry' => $original_log_entry,
                    'logEntry' => $original_log_entry
                ], false, 403, 'Invalid file path');
                exit;
            }
            
            $content = dbtk_get_file_content($file, $line, $original_log_entry);
            
            if (!$content['success']) {
                echo json_encode($content);
                exit;
            } else {
                echo json_encode($content);
                exit;
            }
            
        case 'get_modules_status':
            $status = dbtk_get_modules_status();
            dbtk_viewer_api_response($status);
            break;
            
        case 'disable_specific_plugins':
            if (!dbtk_validate_csrf_token()) {
                dbtk_viewer_api_response(null, false, 403, 'Invalid or missing CSRF token');
            }
            
            $request_data = dbtk_get_request_data();
            $plugins = $request_data['plugins'] ?? [];
            if (!is_array($plugins) || empty($plugins)) {
                dbtk_viewer_api_response(null, false, 400, 'No plugins specified');
            }
            
            $result = dbtk_toggle_specific_plugins($plugins, false);
            dbtk_viewer_api_response(['results' => $result]);
            break;
            
        case 'enable_specific_plugins':
            if (!dbtk_validate_csrf_token()) {
                dbtk_viewer_api_response(null, false, 403, 'Invalid or missing CSRF token');
            }
            
            $request_data = dbtk_get_request_data();
            $plugins = $request_data['plugins'] ?? [];
            if (!is_array($plugins) || empty($plugins)) {
                dbtk_viewer_api_response(null, false, 400, 'No plugins specified');
            }
            
            $result = dbtk_toggle_specific_plugins($plugins, true);
            dbtk_viewer_api_response(['results' => $result]);
            break;
            
        case 'disable_specific_themes':
            if (!dbtk_validate_csrf_token()) {
                dbtk_viewer_api_response(null, false, 403, 'Invalid or missing CSRF token');
            }
            
            $request_data = dbtk_get_request_data();
            $themes = $request_data['themes'] ?? [];
            if (!is_array($themes) || empty($themes)) {
                dbtk_viewer_api_response(null, false, 400, 'No themes specified');
            }
            
            $result = dbtk_toggle_specific_themes($themes, false);
            dbtk_viewer_api_response(['results' => $result]);
            break;
            
        case 'enable_specific_themes':
            if (!dbtk_validate_csrf_token()) {
                dbtk_viewer_api_response(null, false, 403, 'Invalid or missing CSRF token');
            }
            
            $request_data = dbtk_get_request_data();
            $themes = $request_data['themes'] ?? [];
            if (!is_array($themes) || empty($themes)) {
                dbtk_viewer_api_response(null, false, 400, 'No themes specified');
            }
            
            $result = dbtk_toggle_specific_themes($themes, true);
            dbtk_viewer_api_response(['results' => $result]);
            break;
            
        case 'get_query_statistics':
            // Prevent caching - this data must always be fresh
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');

            $statistics = dbtk_get_query_statistics();
            if ($statistics['success']) {
                dbtk_viewer_api_response($statistics['data']);
            } else {
                dbtk_viewer_api_response(null, false, 400, $statistics['error']);
            }
            break;
            
        case 'get_recent_queries':
            $limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 10;
            $queries = dbtk_get_recent_queries($limit);
            if ($queries['success']) {
                dbtk_viewer_api_response($queries['data']);
            } else {
                dbtk_viewer_api_response(null, false, 400, $queries['error']);
            }
            break;
            
        case 'get_query_dashboard':
            // Prevent caching - this data must always be fresh
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');

            $default_limit = 500;
            if (class_exists('DBTK_Viewer_Settings')) {
                $default_limit = (int) DBTK_Viewer_Settings::instance()->get('query_dashboard_limit', 500);
            }
            $default_limit = max(1, min(500, $default_limit));

            $limit = isset($_GET['limit']) ? max(1, min(500, (int)$_GET['limit'])) : $default_limit;
            $dashboard_data = dbtk_get_query_dashboard($limit);
            if ($dashboard_data['success']) {
                dbtk_viewer_api_response($dashboard_data['data']);
            } else {
                dbtk_viewer_api_response(null, false, 400, $dashboard_data['error']);
            }
            break;

        case 'get_recording_tags':
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');

            $tags_result = dbtk_get_all_recording_tags();
            if ($tags_result['success']) {
                dbtk_viewer_api_response($tags_result['data']);
            } else {
                dbtk_viewer_api_response(null, false, 400, $tags_result['error']);
            }
            break;

        case 'get_queries_by_tag':
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');

            $tag_param = isset($_GET['tag']) ? trim($_GET['tag']) : '';
            if ($tag_param === '') {
                dbtk_viewer_api_response(null, false, 400, 'Missing tag parameter');
                break;
            }
            $tags_to_find = array_map('trim', explode(',', $tag_param));
            $tag_limit = isset($_GET['limit']) ? max(1, min(500, (int)$_GET['limit'])) : 500;
            $tag_result = dbtk_get_queries_by_tag($tags_to_find, $tag_limit);
            if ($tag_result['success']) {
                dbtk_viewer_api_response($tag_result['data']);
            } else {
                dbtk_viewer_api_response(null, false, 400, $tag_result['error']);
            }
            break;

        case 'check_query_updates':
            // Only returns file modification time
            $last_check = isset($_GET['last_check']) ? (int)$_GET['last_check'] : 0;
            $update_check = dbtk_check_query_log_updates($last_check);
            if ($update_check['success']) {
                dbtk_viewer_api_response($update_check['data']);
            } else {
                dbtk_viewer_api_response(null, false, 400, $update_check['error']);
            }
            break;

        case 'check_log_updates':
            // Only returns file modification time
            $last_check = isset($_GET['last_check']) ? (int)$_GET['last_check'] : 0;
            $log_file = $config['log_file'] ?? ''; 

            if (empty($log_file) || !file_exists($log_file)) {
                dbtk_viewer_api_response([
                    'has_updates' => false,
                    'last_modified' => 0
                ]);
                break;
            }

            $current_mtime = filemtime($log_file);
            $has_updates = $current_mtime > $last_check;

            dbtk_viewer_api_response([
                'has_updates' => $has_updates,
                'last_modified' => $current_mtime
            ]);
            break;

        case 'get_query_settings':
            $settings = dbtk_get_query_statistics();
            if ($settings['success']) {
                dbtk_viewer_api_response($settings['data']);
            } else {
                dbtk_viewer_api_response(null, false, 400, $settings['error']);
            }
            break;
            
        case 'enable_query_logging':
        case 'disable_query_logging':
            if (!dbtk_validate_csrf_token()) {
                dbtk_viewer_api_response(null, false, 403, 'Invalid or missing CSRF token');
            }

            $enable = ($action === 'enable_query_logging');
            $result = dbtk_toggle_enhanced_query_logging($enable);

            if ($result['success']) {
                dbtk_viewer_api_response([
                    'success' => true,
                    'message' => $enable ? 'Enhanced query logging enabled' : 'Enhanced query logging disabled'
                ]);
            } else {
                dbtk_viewer_api_response(null, false, 500, $result['error']);
            }
            break;
            
        case 'clear_query_logs':
            // Clear query log files
            if (!dbtk_validate_csrf_token()) {
                dbtk_viewer_api_response(null, false, 403, 'Invalid or missing CSRF token');
            }
            
            $result = dbtk_clear_query_logs();
            if ($result['success']) {
                dbtk_viewer_api_response(['message' => 'Query logs cleared']);
            } else {
                dbtk_viewer_api_response(null, false, 400, $result['error']);
            }
            break;
            
        case 'get_query_stream':
            $since = isset($_GET['since']) ? (int)$_GET['since'] : 0;
            $limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 25;
            
            $stream_data = dbtk_get_query_stream($since, $limit);
            if ($stream_data['success']) {
                dbtk_viewer_api_response($stream_data['data']);
            } else {
                dbtk_viewer_api_response(null, false, 400, $stream_data['error']);
            }

        case 'get_debug_constants':
            $constants = dbtk_get_debug_constants();
            if ($constants['success']) {
                dbtk_viewer_api_response($constants['data']);
            } else {
                dbtk_viewer_api_response(null, false, 400, $constants['error']);
            }

        case 'update_debug_constants':
            if (!dbtk_validate_csrf_token()) {
                dbtk_viewer_api_response(null, false, 403, 'Invalid or missing CSRF token');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $constants = isset($data['constants']) ? $data['constants'] : [];
            
            if (empty($constants) || !is_array($constants)) {
                dbtk_viewer_api_response(null, false, 400, 'No constants specified');
            }
            
            $result = dbtk_update_debug_constants($constants);
            if ($result['success']) {
                dbtk_viewer_api_response(['message' => 'Constants updated successfully']);
            } else {
                $error_response = [
                    'success' => false,
                    'error' => $result['error']
                ];
                
                if (isset($result['debug'])) {
                    $error_response['debug'] = $result['debug'];
                }
                if (isset($result['modifications'])) {
                    $error_response['modifications'] = $result['modifications'];
                }
                
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode($error_response);
                exit;
            }

        case 'get_viewer_settings':
            // Get all viewer settings
            require_once __DIR__ . '/settings-manager.php';
            $settings = DBTK_Viewer_Settings::instance()->all();
            dbtk_viewer_api_response(['settings' => $settings]);

        case 'update_viewer_settings':
            if (!dbtk_validate_csrf_token()) {
                dbtk_viewer_api_response(null, false, 403, 'Invalid or missing CSRF token');
            }

            require_once __DIR__ . '/settings-manager.php';
            $data = json_decode(file_get_contents('php://input'), true);
            $settings = isset($data['settings']) ? $data['settings'] : [];

            if (empty($settings) || !is_array($settings)) {
                dbtk_viewer_api_response(null, false, 400, 'No settings specified');
            }

            $results = DBTK_Viewer_Settings::instance()->update_multiple($settings);
            $success = !in_array(false, $results, true);

            if ($success) {
                dbtk_viewer_api_response([
                    'message' => 'Settings updated successfully',
                    'settings' => DBTK_Viewer_Settings::instance()->all()
                ]);
            } else {
                dbtk_viewer_api_response(null, false, 500, 'Failed to update some settings');
            }

        case 'get_viewer_setting':
            // Get single setting
            require_once __DIR__ . '/settings-manager.php';
            $data = json_decode(file_get_contents('php://input'), true);
            $key = isset($data['key']) ? $data['key'] : null;

            if (!$key) {
                dbtk_viewer_api_response(null, false, 400, 'Setting key is required');
            }

            $value = DBTK_Viewer_Settings::instance()->get($key);
            dbtk_viewer_api_response([
                'key' => $key,
                'value' => $value
            ]);

        case 'update_viewer_setting':
            // Require CSRF token for write operation
            if (!dbtk_validate_csrf_token()) {
                dbtk_viewer_api_response(null, false, 403, 'Invalid or missing CSRF token');
            }

            require_once __DIR__ . '/settings-manager.php';
            $data = json_decode(file_get_contents('php://input'), true);
            $key = isset($data['key']) ? $data['key'] : null;
            $value = isset($data['value']) ? $data['value'] : null;

            if (!$key) {
                dbtk_viewer_api_response(null, false, 400, 'Setting key is required');
            }

            $success = DBTK_Viewer_Settings::instance()->set($key, $value);

            if ($success) {
                dbtk_viewer_api_response([
                    'message' => 'Setting updated successfully',
                    'key' => $key,
                    'value' => DBTK_Viewer_Settings::instance()->get($key)
                ]);
            } else {
                dbtk_viewer_api_response(null, false, 500, 'Failed to update setting');
            }
    }
} catch (Exception $e) {
    dbtk_handle_error($e, 'API Action: ' . $action);
}


/**
 * Validates a file path
 * 
 * @param string 
 * @return bool|string 
 */
function dbtk_validate_file_path($file_path) {
    if (empty($file_path) || !is_string($file_path)) {
        return false;
    }

    // Check for null bytes (path traversal attempt)
    if (strpos($file_path, "\0") !== false) {
        error_log("Path validation failed: Null byte detected in path: $file_path", 3, DBTK_VIEWER_LOG_FILE);
        return false;
    }

    // Normalize path separators
    $file_path = str_replace('\\', '/', $file_path);

    // Block path traversal sequences before any other processing
    if (preg_match('#\.\./#', $file_path) || preg_match('#\.\.$#', $file_path)) {
        error_log("Path validation failed: Path traversal detected in: $file_path", 3, DBTK_VIEWER_LOG_FILE);
        return false;
    }

    // Block obviously dangerous filenames
    $filename = strtolower(basename($file_path));
    $blocked_files = [
        'wp-config.php',
        'secure-debug.php',
        '.htaccess',
        '.htpasswd',
        '.env',
        'id_rsa',
        'id_dsa',
        '.ssh',
        'config.php',
        'auth.php',
        'rate-limiter.db',
        // if you're a developer and can think of something else, please email me at support+security@wpdebugtoolkit.com!
    ];

    if (in_array($filename, $blocked_files, true)) {
        error_log("Path validation failed: Blocked filename: $filename", 3, DBTK_VIEWER_LOG_FILE);
        return false;
    }

    // Block .git directories and SQLite database files
    if (strpos($file_path, '.git') !== false || preg_match('/\.sqlite$/i', $filename)) {
        error_log("Path validation failed: Blocked path pattern: $file_path", 3, DBTK_VIEWER_LOG_FILE);
        return false;
    }

    // Get real path - try relative to ABSPATH if not absolute
    $real_path = realpath($file_path);

    // If path doesn't resolve, try prepending ABSPATH for relative paths
    if (!$real_path && !empty($file_path) && $file_path[0] !== '/') {
        $real_path = realpath(ABSPATH . $file_path);
    }

    if (!$real_path || !file_exists($real_path)) {
        error_log("Path validation failed: File does not exist: $file_path", 3, DBTK_VIEWER_LOG_FILE);
        return false;
    }

    // Define allowed root directories 
    $allowed_roots = [
        realpath(ABSPATH),
        realpath(WP_CONTENT_DIR),
    ];

    // Allow parent logs directory if exists
    $parent_logs = realpath(dirname(ABSPATH) . '/logs');
    if ($parent_logs) {
        $allowed_roots[] = $parent_logs;
    }

    // Check if file is within allowed roots
    $within_allowed_root = false;
    foreach ($allowed_roots as $root) {
        if ($root && strpos($real_path, $root . '/') === 0) {
            $within_allowed_root = true;
            break;
        }
    }

    if (!$within_allowed_root) {
        error_log("Path validation failed: Path outside allowed roots: $real_path", 3, DBTK_VIEWER_LOG_FILE);
        return false;
    }

    return $real_path;
}

function dbtk_get_logs($file, $configured_file = null): array {
    if (empty($file)) {
        return ['success' => false, 'error' => 'Log file path is empty'];
    }
    
    $normalize_path = function($path) {
        return $path ? str_replace('\\', '/', $path) : '';
    };
    
    $configured_path = $configured_file ?: $file;
    $normalized_configured = $normalize_path($configured_path);
    $normalized_resolved = $normalize_path($file);
    
    $meta = [
        'configured_log_file' => $normalized_configured,
        'resolved_log_file' => $normalized_resolved,
        'fallback_used' => $normalized_configured !== $normalized_resolved,
        'file_exists' => file_exists($file),
        'is_readable' => is_readable($file),
        'filesize' => null,
        'filesize_human' => null,
        'last_modified' => null,
        'last_modified_human' => null,
    ];
    
    if (!$meta['file_exists']) {
        @touch($file);
        clearstatcache(true, $file);
        $meta['file_exists'] = file_exists($file);
        if (!$meta['file_exists']) {
            return [
                'success' => false,
                'error' => 'Log file does not exist: ' . $file,
                'meta' => $meta
            ];
        }
    }
    
    clearstatcache(true, $file);
    $meta['is_readable'] = is_readable($file);
    if (!$meta['is_readable']) {
        return [
            'success' => false,
            'error' => 'Log file is not readable: ' . $file,
            'meta' => $meta
        ];
    }
    
    $filesize = filesize($file);
    if ($filesize !== false) {
        $meta['filesize'] = $filesize;
        $meta['filesize_human'] = dbtk_format_bytes($filesize);
    }
    
    $last_modified = filemtime($file);
    if ($last_modified) {
        $meta['last_modified'] = $last_modified;
        $meta['last_modified_human'] = date('c', $last_modified);
    }
    
    if ($filesize === 0) {
        return ['success' => true, 'data' => ['logs' => []], 'meta' => $meta];
    }
    
    $lock_file = $file . '.read.lock';
    $lock_handle = @fopen($lock_file, 'c');
    
    $attach_meta = function($result) use ($meta) {
        if (!is_array($result)) {
            $result = ['success' => false, 'error' => 'Unknown log read error'];
        }
        $result['meta'] = $meta;
        return $result;
    };
    
    if (!$lock_handle) {
        error_log('Debug Toolkit - Viewer: Could not create read lock file for: ' . $file);

        return $attach_meta(dbtk_read_log_file_content($file));
    }
    
    $lock_acquired = false;
    $attempts = 0;
    $max_attempts = 10; 
    
    while (!$lock_acquired && $attempts < $max_attempts) {
        if (flock($lock_handle, LOCK_SH | LOCK_NB)) {
            $lock_acquired = true;
        } else {
            $attempts++;
            usleep(500000); 
        }
    }
    
    if (!$lock_acquired) {
        @fclose($lock_handle);
        @unlink($lock_file);
        error_log('Debug Toolkit - Viewer: Could not acquire read lock for: ' . $file);
        return $attach_meta(dbtk_read_log_file_content($file));
    }
    
    try {
        return $attach_meta(dbtk_read_log_file_content($file));
    } finally {

        flock($lock_handle, LOCK_UN);
        @fclose($lock_handle);
        @unlink($lock_file);
    }
}

/**
 * Read log file content 
 *
 * @param string $file
 * @return array
 */
function dbtk_read_log_file_content($file) {
    $handle = fopen($file, 'r');
    if ($handle === false) {
        return ['success' => false, 'error' => 'Failed to open log file'];
    }
    
    $max_lines = 50000; 
    $lines = [];
    $filesize = filesize($file);
    
    if ($filesize < 10 * 1024 * 1024) { 
        while (($line = fgets($handle)) !== false) {
            $lines[] = rtrim($line, "\r\n");
        }
        fclose($handle);
        
        if (count($lines) > $max_lines) {
            $lines = array_slice($lines, -$max_lines);
        }
        
        return ['success' => true, 'data' => ['logs' => $lines]];
    }
    
    $avg_line_length = 150; 
    $estimated_start = max(0, $filesize - ($max_lines * $avg_line_length));
    
    fseek($handle, $estimated_start);
    
    if ($estimated_start > 0) {
        fgets($handle);
    }
    
    while (($line = fgets($handle)) !== false) {
        $lines[] = rtrim($line, "\r\n");
    }
    
    fclose($handle);
    
    if (count($lines) > $max_lines) {
        $lines = array_slice($lines, -$max_lines);
    }
    
    return ['success' => true, 'data' => ['logs' => $lines]];
}

function dbtk_clear_logs($file): array {
    if (empty($file)) {
        return ['success' => false, 'error' => 'Empty file path'];
    }
    
    if (!file_exists($file)) {
        return ['success' => false, 'error' => 'Log file does not exist'];
    }
    
    if (!is_writable($file)) {
        return ['success' => false, 'error' => 'Log file is not writable'];
    }
    
    $lock_file = $file . '.clear.lock';
    $lock_handle = @fopen($lock_file, 'c');
    
    if (!$lock_handle) {
        error_log('Debug Toolkit - Viewer: Could not create clear lock file for: ' . $file);
        return dbtk_clear_log_file_content($file);
    }
    
    $lock_acquired = false;
    $attempts = 0;
    $max_attempts = 10;
    
    while (!$lock_acquired && $attempts < $max_attempts) {
        if (flock($lock_handle, LOCK_EX | LOCK_NB)) {
            $lock_acquired = true;
        } else {
            $attempts++;
            usleep(500000); 
        }
    }
    
    if (!$lock_acquired) {
        @fclose($lock_handle);
        @unlink($lock_file);
        error_log('Debug Toolkit - Viewer: Could not acquire clear lock for: ' . $file);

        return dbtk_clear_log_file_content($file);
    }
    
    try {
        return dbtk_clear_log_file_content($file);
    } finally {

        flock($lock_handle, LOCK_UN);
        @fclose($lock_handle);
        @unlink($lock_file);
    }
}

/**
 * Clear log file content
 *
 * @param string $file
 * @return array
 */
function dbtk_clear_log_file_content($file) {
    if (!dbtk_is_allowed_log_file($file)) {
        return ['success' => false, 'error' => 'Access to this file is not permitted'];
    }

    if (!file_exists($file)) {
        return ['success' => false, 'error' => 'Log file does not exist'];
    }

    if (!is_writable($file)) {
        return ['success' => false, 'error' => 'Log file is not writable'];
    }

    $result = @file_put_contents($file, '');
    if ($result !== false) {
        return ['success' => true];
    }

    return ['success' => false, 'error' => 'Failed to clear log file'];
}

/**
 * @return ((((mixed|string)[]|mixed|string)[]|int|mixed|string)[]|bool|string)[]
 *
 * @psalm-return array{success: bool, data: array{content: list<string>, start_line: 1, error_line: int<1, max>|mixed, file: mixed|string, total_lines: int<0, max>, original_log_entry: mixed, logEntry?: mixed, debug: array{original_path?: mixed, abspath?: string, wp_content_dir?: string, possible_paths?: list{0: mixed, 1: string, 2: string, 3: string, 4?: string}, found_path?: mixed|string}}, error?: 'Failed to read file'|'File does not exist or is outside allowed directories'|'File is not readable'}
 */
function dbtk_get_file_content($file_path, $line_number, $original_log_entry = null): array {

    
    $debug_info = [];
    if (defined('WP_DEBUG') && WP_DEBUG) {
        $debug_info = [
            'original_path' => $file_path,
            'abspath' => ABSPATH,
            'wp_content_dir' => WP_CONTENT_DIR
        ];
    }
    
    $possible_paths = [
        $file_path,                                
        ABSPATH . $file_path,                      
        WP_CONTENT_DIR . '/' . $file_path,    
        ABSPATH . 'wp-content/plugins/' . $file_path 
    ];
    
    if (strpos($file_path, 'wp-content/') === 0) {
        $possible_paths[] = ABSPATH . $file_path;
    }
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        $debug_info['possible_paths'] = $possible_paths;
    }
    
    $file_found = false;
    $file_path = '';
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            if (!dbtk_is_path_allowed($path)) {
                continue; 
            }
            
            $file_path = $path;
            $file_found = true;
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $debug_info['found_path'] = $path;
            }
            break;
        }
    }
    
    if (!$file_found || empty($file_path)) {
        return [
            'success' => false,
            'error' => 'File does not exist or is outside allowed directories',
            'data' => [
                'content' => ['File not found or inaccessible'],
                'start_line' => 1,
                'error_line' => $line_number ? $line_number : 1,
                'file' => $file_path ? $file_path : 'File not found',
                'total_lines' => 1,
                'original_log_entry' => $original_log_entry,
                'debug' => $debug_info
            ]
        ];
    }
    if (!is_readable($file_path)) {
        return [
            'success' => false,
            'error' => 'File is not readable',
            'data' => [
                'content' => ['File is not readable'],
                'start_line' => 1,
                'error_line' => $line_number ? $line_number : 1,
                'file' => $file_path,
                'total_lines' => 1,
                'original_log_entry' => $original_log_entry,
                'debug' => $debug_info
            ]
        ];
    }
    
    $lines = @file($file_path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return [
            'success' => false,
            'error' => 'Failed to read file',
            'data' => [
                'content' => ['Failed to read file'],
                'start_line' => 1,
                'error_line' => $line_number ? $line_number : 1,
                'file' => $file_path,
                'total_lines' => 1,
                'original_log_entry' => $original_log_entry,
                'debug' => $debug_info
            ]
        ];
    }
    
    $total_lines = count($lines);
    $line_number = (int) $line_number;
    $safe_error_line = $line_number > 0 ? $line_number : 1;
    $safe_error_line = max(1, min($total_lines, $safe_error_line));
    
    $context = 40;
    $start_line = max(1, $safe_error_line - $context);
    $end_line = min($total_lines, $safe_error_line + $context);
    $length = $end_line - $start_line + 1;
    $content_slice = array_slice($lines, $start_line - 1, $length);
    $content_slice = dbtk_redact_sensitive_tokens($content_slice);
    
    return [
        'success' => true,
        'data' => [
            'content' => $content_slice,
            'start_line' => $start_line, 
            'error_line' => $safe_error_line,
            'file' => $file_path,
            'total_lines' => $total_lines,
            'original_log_entry' => $original_log_entry,
            'logEntry' => $original_log_entry, 
            'debug' => $debug_info
        ]
    ];
}

/**
 * Retrieve request data supporting both form-encoded and JSON payloads
 *
 * @return array
 */
function dbtk_get_request_data(): array {
    static $cached_request = null;
    
    if (is_array($cached_request)) {
        return $cached_request;
    }
    
    $cached_request = $_POST ?? [];
    if (!is_array($cached_request)) {
        $cached_request = [];
    }
    
    $content_type = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
    $should_try_json = empty($cached_request) || stripos($content_type, 'application/json') !== false;
    
    if ($should_try_json) {
        $raw_body = file_get_contents('php://input');
        if (!empty($raw_body)) {
            $decoded = json_decode($raw_body, true);
            if (is_array($decoded)) {
                $cached_request = array_merge($cached_request, $decoded);
            }
        }
    }
    
    return $cached_request;
}

/**
 * Get plugin name from main file 
 * 
 * @param string $plugin_dir
 * @return string
 */
function dbtk_get_plugin_name($plugin_dir) {
    $plugins_path = WP_CONTENT_DIR . '/plugins/' . $plugin_dir;
    $disabled_suffix = '-dbtk-disabled';
    $suffix_length = strlen($disabled_suffix);
    $base_plugin_dir = ($suffix_length > 0 && strlen($plugin_dir) > $suffix_length && substr($plugin_dir, -$suffix_length) === $disabled_suffix)
        ? substr($plugin_dir, 0, -$suffix_length)
        : $plugin_dir;
    
    $possible_files = [
        $plugin_dir . '.php',
        $base_plugin_dir . '.php',
        'plugin.php',
        'index.php',
        basename($base_plugin_dir) . '.php'
    ];
    
    $possible_files = array_unique(array_filter($possible_files));
    
    foreach ($possible_files as $file) {
        $file_path = $plugins_path . '/' . $file;
        if (file_exists($file_path)) {

            $content = @file_get_contents($file_path, false, null, 0, 8192);
            if ($content && preg_match('/Plugin Name:\s*(.+)/i', $content, $matches)) {
                return trim($matches[1]);
            }
        }
    }
    
    return ucwords(str_replace(['-', '_'], ' ', $plugin_dir));
}

/**
 * Get theme name from style.css
 * 
 * @param string $theme_dir
 * @return string
 */
function dbtk_get_theme_name($theme_dir) {
    $style_path = WP_CONTENT_DIR . '/themes/' . $theme_dir . '/style.css';
    
    if (file_exists($style_path)) {
        $content = @file_get_contents($style_path, false, null, 0, 8192);
        if ($content && preg_match('/Theme Name:\s*(.+)/i', $content, $matches)) {
            return trim($matches[1]);
        }
    }
    
    return ucwords(str_replace(['-', '_'], ' ', $theme_dir));
}

/**
 * Get list of all plugins with their status
 * 
 * @return array
 */
function dbtk_get_plugins_list() {
    $plugins = [];
    $plugins_dir = WP_CONTENT_DIR . '/plugins';
    $disabled_suffix = '-dbtk-disabled';
    $suffix_length = strlen($disabled_suffix);
    
    if (!file_exists($plugins_dir) || !is_dir($plugins_dir)) {
        return $plugins;
    }
    
    $items = scandir($plugins_dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || $item === 'index.php') {
            continue;
        }
        
        $full_path = $plugins_dir . '/' . $item;
        if (!is_dir($full_path)) {
            continue;
        }
        
        $is_disabled = $suffix_length > 0 && strlen($item) > $suffix_length && substr($item, -$suffix_length) === $disabled_suffix;
        $slug = $is_disabled ? substr($item, 0, -$suffix_length) : $item;
        
        $plugins[] = [
            'slug' => $slug,
            'name' => dbtk_get_plugin_name($item),
            'status' => $is_disabled ? 'disabled' : 'active',
            'path' => $full_path
        ];
    }
    
    return $plugins;
}

/**
 * Get list of all themes with their status
 * 
 * @return array
 */
function dbtk_get_themes_list() {
    $themes = [];
    $themes_dir = WP_CONTENT_DIR . '/themes';
    $disabled_suffix = '-dbtk-disabled';
    $suffix_length = strlen($disabled_suffix);
    
    if (!file_exists($themes_dir) || !is_dir($themes_dir)) {
        return $themes;
    }
    
    $items = scandir($themes_dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || $item === 'index.php') {
            continue;
        }
        
        $full_path = $themes_dir . '/' . $item;
        if (!is_dir($full_path)) {
            continue;
        }
        
        $is_disabled = $suffix_length > 0 && strlen($item) > $suffix_length && substr($item, -$suffix_length) === $disabled_suffix;
        $slug = $is_disabled ? substr($item, 0, -$suffix_length) : $item;
        
        $themes[] = [
            'slug' => $slug,
            'name' => dbtk_get_theme_name($item),
            'status' => $is_disabled ? 'disabled' : 'active',
            'path' => $full_path
        ];
    }
    
    return $themes;
}

/**
 * Toggle specific plugins
 * 
 * @param array $plugin_slugs
 * @param bool $enable
 * @return array
 */
function dbtk_toggle_specific_plugins($plugin_slugs, $enable) {
    $results = [];
    $plugins_dir = WP_CONTENT_DIR . '/plugins';
    $disabled_suffix = '-dbtk-disabled';
    
    foreach ($plugin_slugs as $slug) {
        $source = $enable
            ? $plugins_dir . '/' . $slug . $disabled_suffix
            : $plugins_dir . '/' . $slug;
        $target = $enable
            ? $plugins_dir . '/' . $slug
            : $plugins_dir . '/' . $slug . $disabled_suffix;
        
        if (!dbtk_is_path_allowed($source) || !dbtk_is_path_allowed(dirname($target))) {
            $results[$slug] = ['success' => false, 'error' => 'Invalid path'];
            continue;
        }
        
        if (!file_exists($source) || !is_dir($source)) {
            $results[$slug] = ['success' => false, 'error' => 'Source not found'];
            continue;
        }
        
        if (file_exists($target)) {
            $results[$slug] = ['success' => false, 'error' => 'Target already exists'];
            continue;
        }
        
        $success = @rename($source, $target);
        $results[$slug] = ['success' => $success];
    }
    
    return $results;
}

/**
 * Toggle specific themes
 * 
 * @param array $theme_slugs
 * @param bool $enable
 * @return array
 */
function dbtk_toggle_specific_themes($theme_slugs, $enable) {
    $results = [];
    $themes_dir = WP_CONTENT_DIR . '/themes';
    $disabled_suffix = '-dbtk-disabled';
    
    foreach ($theme_slugs as $slug) {
        $source = $enable
            ? $themes_dir . '/' . $slug . $disabled_suffix
            : $themes_dir . '/' . $slug;
        $target = $enable
            ? $themes_dir . '/' . $slug
            : $themes_dir . '/' . $slug . $disabled_suffix;
        
        if (!dbtk_is_path_allowed($source) || !dbtk_is_path_allowed(dirname($target))) {
            $results[$slug] = ['success' => false, 'error' => 'Invalid path'];
            continue;
        }
        
        if (!file_exists($source) || !is_dir($source)) {
            $results[$slug] = ['success' => false, 'error' => 'Source not found'];
            continue;
        }
        
        if (file_exists($target)) {
            $results[$slug] = ['success' => false, 'error' => 'Target already exists'];
            continue;
        }
        
        $success = @rename($source, $target);
        $results[$slug] = ['success' => $success];
    }
    
    return $results;
}

/**
 * Get status of plugins and themes
 * 
 * @return array 
 */
function dbtk_get_modules_status() {
    $plugins_list = dbtk_get_plugins_list();
    $themes_list = dbtk_get_themes_list();
    
    $plugins_exist = !empty($plugins_list);
    $themes_exist = !empty($themes_list);
    
    $plugins_disabled = count(array_filter($plugins_list, fn($plugin) => $plugin['status'] === 'disabled')) > 0;
    $themes_disabled = count(array_filter($themes_list, fn($theme) => $theme['status'] === 'disabled')) > 0;
    
    $root_url = dbtk_get_wp_root_url();
    if (substr($root_url, -1) !== '/') {
        $root_url .= '/';
    }
    $admin_url = $root_url . 'wp-admin';
    
    return [
        'plugins' => [
            'enabled' => $plugins_exist,
            'disabled' => $plugins_disabled,
            'count' => count($plugins_list),
            'admin_url' => $admin_url . '/plugins.php',
            'list' => $plugins_list
        ],
        'themes' => [
            'enabled' => $themes_exist,
            'disabled' => $themes_disabled,
            'count' => count($themes_list),
            'admin_url' => $admin_url . '/themes.php',
            'list' => $themes_list
        ],
        'wp_admin_url' => $admin_url . '/',
        'capabilities' => [
            'can_toggle' => true, // If you're a developer and are curious about why this is, it's because I plan on adding direct SQL plugin and theme isolation in the future, and this is planning ahead for that while I work on my feature branch. 
            'reason' => 'Viewer-based isolation is disabled for safety. Use WP Admin to activate/deactivate plugins or themes.'
        ]
    ];
}


/**
 * Get WordPress root URL 
 * 
 * @return string 
 */
/**
 * Check if a path is allowed 
 * 
 * @param string $path
 * @return bool
 */
function dbtk_is_path_allowed($path) {
    if (empty($path)) {
        return false;
    }
    
    $real_path = realpath($path);
    if (!$real_path) {
        return false;
    }
    
    $allowed_roots = [
        realpath(ABSPATH),
        realpath(WP_CONTENT_DIR),
    ];
    
    foreach ($allowed_roots as $root) {
        if ($root && strpos($real_path, $root) === 0) {
            return true;
        }
    }
    
    return false;
}

/**
 * Determine whether a file is an allowed log file 
 *
 * @param string $path
 * @return bool
 */
function dbtk_is_allowed_log_file($path) {
    if (empty($path)) {
        return false;
    }

    $normalized = str_replace('\\', '/', $path);
    $real_path = realpath($normalized);

    if ($real_path === false) {
        $parent = realpath(dirname($normalized));
        if ($parent === false) {
            return false;
        }
        $real_path = $parent . '/' . basename($normalized);
    }

    $configured_log = defined('DBTK_VIEWER_LOG_FILE') ? DBTK_VIEWER_LOG_FILE : null;
    if (!empty($configured_log)) {
        $configured_normalized = str_replace('\\', '/', $configured_log);
        $configured_real = file_exists($configured_log) ? realpath($configured_log) : false;

        if ($normalized === $configured_normalized) {
            return true;
        }

        if ($configured_real && $real_path === $configured_real) {
            return true;
        }
    }

    $allowed_roots = array_filter([
        realpath(ABSPATH),
        realpath(WP_CONTENT_DIR),
        realpath(WP_CONTENT_DIR . '/uploads'),
        realpath(WP_CONTENT_DIR . '/uploads/debug-toolkit'),
        realpath(dirname(ABSPATH)),
    ]);

    $allowed = false;
    $candidate = rtrim($real_path, '/\\') . '/';
    foreach ($allowed_roots as $root) {
        $root_normalized = rtrim($root, '/\\') . '/';
        if ($real_path === $root || strpos($candidate, $root_normalized) === 0) {
            $allowed = true;
            break;
        }
    }

    if (!$allowed) {
        return false;
    }

    $lower = strtolower($normalized);
    $extension = strtolower(pathinfo($lower, PATHINFO_EXTENSION));
    $allowed_extensions = ['log', 'txt', 'json', 'csv'];
    $allowed_suffixes = ['.log', '.log.gz', '.log.zip', '.log.bz2'];

    if (in_array($extension, $allowed_extensions, true)) {
        return true;
    }

    foreach ($allowed_suffixes as $suffix) {
        if (substr($lower, -strlen($suffix)) === $suffix) {
            return true;
        }
    }

    return false;
}

/**
 * Redact secrets (salts, database credentials) from log content before display.
 *
 * @param array $lines
 * @return array
 */
function dbtk_redact_sensitive_tokens(array $lines): array {
    $sensitive_constants = [
        'AUTH_KEY',
        'SECURE_AUTH_KEY',
        'LOGGED_IN_KEY',
        'NONCE_KEY',
        'AUTH_SALT',
        'SECURE_AUTH_SALT',
        'LOGGED_IN_SALT',
        'NONCE_SALT',
        'DB_PASSWORD',
        'DB_USER',
        'DB_NAME',
        'DB_HOST',
    ];

    foreach ($lines as $index => $line) {
        foreach ($sensitive_constants as $constant) {
            $pattern = "/(define\\s*\\(\\s*['\\\"]" . preg_quote($constant, '/') . "['\\\"]\\s*,\\s*)['\\\"][^'\\\"]+['\\\"](\\s*\\))/i";
            $line = preg_replace($pattern, "$1'[redacted]'$2", $line);
        }

        $lines[$index] = $line;
    }

    return $lines;
}

function dbtk_get_wp_root_url(): string {
    if (function_exists('home_url')) {
        return home_url();
    }
    
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (empty($host)) {
        $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
    }
    
    $path = dirname(__FILE__);
    $root_path = '';
    
    while (!file_exists($path . '/wp-config.php') && dirname($path) !== $path) {
        $path = dirname($path);
    }
    
    if (file_exists($path . '/wp-config.php')) {
        $root_path = $path;
    }
    
    if ($root_path) {
        $document_root = $_SERVER['DOCUMENT_ROOT'] ?? '';
        if ($document_root && strpos($root_path, $document_root) === 0) {
            $relative_path = substr($root_path, strlen($document_root));
            return $protocol . '://' . $host . str_replace('\\', '/', $relative_path);
        }
    }
    
    $current_path = $_SERVER['REQUEST_URI'] ?? '';
    $current_path = strtok($current_path, '?');
    
    $viewer_segment = '/' . DBTK_VIEWER_DIR_NAME;
    if (strpos($current_path, $viewer_segment) !== false) {
        $pattern = '#(' . preg_quote($viewer_segment, '#') . ')(?:/.*)?$#';
        $current_path = preg_replace($pattern, '', $current_path);
    }
    
    if (preg_match('#(.*?)(?:/wp-content|/wp-admin|/wp-includes)(?:/.*)?$#', $current_path, $matches)) {
        return $protocol . '://' . $host . $matches[1];
    }
    
    return $protocol . '://' . $host;
}

/**
 * Format bytes 
 * 
 * @param int $bytes
 * @return string
 */
function dbtk_format_bytes($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' B';
    }
}

/**
 * Clear query log files
 * 
 * @return array
 */
function dbtk_clear_query_logs() {
    try {
        $upload_base = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/uploads' : dirname(dirname(__FILE__)) . '/wp-content/uploads';
        $log_dir = $upload_base . '/debug-toolkit/queries';
        
        if (!is_dir($log_dir)) {
            return ['success' => true];
        }
        
        // Remove all query log files
        $files = glob($log_dir . '/queries-*.log*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        
        return ['success' => true];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get query statistics
 * 
 * @return array
 */
function dbtk_get_query_statistics() {
    try {
        // Read query log files 
        $upload_base = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/uploads' : dirname(dirname(__FILE__)) . '/wp-content/uploads';
        $log_dir = $upload_base . '/debug-toolkit/queries';
        
        if (!file_exists($log_dir)) {
            // Check if enhanced query logging is enabled even if no logs exist yet
            $wp_content_dir = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : dirname(dirname(__FILE__)) . '/wp-content';
            $options_file = $wp_content_dir . '/debug-toolkit-options.php';
            $enhanced_enabled = false;
            if (file_exists($options_file)) {
                $options = @include $options_file;
                if (is_array($options)) {
                    $enhanced_enabled = !empty($options['debug_toolkit_enhanced_query_logging']);
                }
            }

            // Load query threshold from settings
            $query_threshold = 0.05; 
            if (class_exists('DBTK_Viewer_Settings')) {
                $settings_instance = DBTK_Viewer_Settings::instance();
                $threshold_value = $settings_instance->get('query_threshold', '0.05');
                $query_threshold = floatval($threshold_value);
            }

            return [
                'success' => true,
                'data' => [
                    'enabled' => $enhanced_enabled,
                    'total_entries' => 0,
                    'file_size' => 0,
                    'file_size_human' => '0 B',
                    'last_modified' => null,
                    'last_modified_human' => null,
                    'threshold' => $query_threshold
                ]
            ];
        }
        
        // Get current month's log file
        $current_log = $log_dir . '/queries-' . date('Y-m') . '.log';
        
        // Check if enhanced query logging is enabled from our options file
        $wp_content_dir = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : dirname(dirname(__FILE__)) . '/wp-content';
        $options_file = $wp_content_dir . '/debug-toolkit-options.php';
        $enhanced_enabled = false;
        if (file_exists($options_file)) {
            $options = @include $options_file;
            if (is_array($options)) {
                $enhanced_enabled = !empty($options['debug_toolkit_enhanced_query_logging']);
            }
        }
        
        // Load query threshold 
        $query_threshold = 0.05; 
        if (class_exists('DBTK_Viewer_Settings')) {
            $settings_instance = DBTK_Viewer_Settings::instance();
            $threshold_value = $settings_instance->get('query_threshold', '0.05');
            $query_threshold = floatval($threshold_value);
        }

        $stats = [
            'enabled' => $enhanced_enabled, 
            'total_entries' => 0,
            'file_size' => 0,
            'file_size_human' => '0 B',
            'last_modified' => null,
            'last_modified_human' => null,
            'threshold' => $query_threshold
        ];
        
        if (file_exists($current_log)) {
            $stats['file_size'] = filesize($current_log);
            $stats['file_size_human'] = dbtk_format_bytes($stats['file_size']);
            $stats['last_modified'] = filemtime($current_log);
            $stats['last_modified_human'] = date('F j, Y g:i a', $stats['last_modified']);
            
            // Count entries 
            $line_count = 0;
            $handle = fopen($current_log, 'r');
            if ($handle) {
                while (!feof($handle)) {
                    if (fgets($handle) !== false) {
                        $line_count++;
                    }
                }
                fclose($handle);
            }
            $stats['total_entries'] = $line_count;
        }
        
        return [
            'success' => true,
            'data' => $stats
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Error reading query statistics: ' . $e->getMessage()
        ];
    }
}

/**
 * Get recent queries
 * 
 * @param int $limit
 * @return array
 */
function dbtk_get_recent_queries($limit = 10, &$read_meta = null) {
    try {
        // Read query log files 
        $upload_base = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/uploads' : dirname(dirname(__FILE__)) . '/wp-content/uploads';
        $log_dir = $upload_base . '/debug-toolkit/queries';
        $current_log = $log_dir . '/queries-' . date('Y-m') . '.log';
        
        if (!file_exists($current_log)) {
            return [
                'success' => true,
                'data' => []
            ];
        }
        
        $entries = dbtk_read_log_entries_efficiently($current_log, $limit, $read_meta);
        
        return [
            'success' => true,
            'data' => array_reverse($entries) 
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Error reading recent queries: ' . $e->getMessage()
        ];
    }
}

/**
 * Scan the current month's query log for all unique recording tags.
 *
 * Uses regex extraction instead of full JSON decode for efficiency.
 * Reads the file line-by-line to avoid loading the entire file into memory.
 *
 * @return array{success: bool, data?: array, error?: string}
 */
function dbtk_get_all_recording_tags() {
    try {
        $upload_base = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/uploads' : dirname(dirname(__FILE__)) . '/wp-content/uploads';
        $log_dir = $upload_base . '/debug-toolkit/queries';
        $current_log = $log_dir . '/queries-' . date('Y-m') . '.log';

        if (!file_exists($current_log)) {
            return [
                'success' => true,
                'data'    => ['tags' => []],
            ];
        }

        $tags = [];
        $handle = fopen($current_log, 'r');
        if (!$handle) {
            return [
                'success' => false,
                'error'   => 'Unable to open query log.',
            ];
        }

        while (($line = fgets($handle)) !== false) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // Decrypt if encrypted (DBTKQ1:...)
            $line = dbtk_decrypt_query_log_line($line);
            if ($line === null) {
                continue;
            }
            if (preg_match('/"recording_tag"\s*:\s*"([^"]+)"/', $line, $m)) {
                $tag = $m[1];
                if (!isset($tags[$tag])) {
                    $tags[$tag] = 0;
                }
                $tags[$tag]++;
            }
        }
        fclose($handle);

        $result = [];
        foreach ($tags as $tag => $count) {
            $result[] = ['tag' => $tag, 'count' => $count];
        }

        usort($result, function ($a, $b) {
            return $b['count'] - $a['count'];
        });

        return [
            'success' => true,
            'data'    => ['tags' => $result],
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error'   => 'Error reading recording tags: ' . $e->getMessage(),
        ];
    }
}

/**
 * Fetch queries filtered by one or more recording tags.
 *
 * Streams through the full log file, only JSON-decoding lines that match
 * one of the requested tags.  Returns flattened queries in the same format
 * as dbtk_get_query_dashboard().
 *
 * @param array $tags  Array of recording tag strings to match.
 * @param int   $limit Max request entries to return (default 500).
 * @return array{success: bool, data?: array, error?: string}
 */
function dbtk_get_queries_by_tag(array $tags, int $limit = 500) {
    try {
        $upload_base = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/uploads' : dirname(dirname(__FILE__)) . '/wp-content/uploads';
        $log_dir  = $upload_base . '/debug-toolkit/queries';
        $current_log = $log_dir . '/queries-' . date('Y-m') . '.log';

        if (!file_exists($current_log)) {
            return ['success' => true, 'data' => ['queries' => []]];
        }

        // Load query threshold
        $query_threshold = 0.05;
        if (class_exists('DBTK_Viewer_Settings')) {
            $settings_instance = DBTK_Viewer_Settings::instance();
            $threshold_value = $settings_instance->get('query_threshold', '0.05');
            $query_threshold = floatval($threshold_value);
        }

        // Build regex alternation for requested tags
        $escaped = array_map(function ($t) { return preg_quote($t, '/'); }, $tags);
        $pattern = '/"recording_tag"\s*:\s*"(' . implode('|', $escaped) . ')"/';

        $matching_entries = [];
        $handle = fopen($current_log, 'r');
        if (!$handle) {
            return ['success' => false, 'error' => 'Unable to open query log.'];
        }

        while (($line = fgets($handle)) !== false) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // Decrypt if encrypted (DBTKQ1:...)
            $line = dbtk_decrypt_query_log_line($line);
            if ($line === null || !preg_match($pattern, $line)) {
                continue;
            }
            $entry = json_decode($line, true);
            if ($entry !== null) {
                $matching_entries[] = $entry;
                if (count($matching_entries) >= $limit) {
                    break;
                }
            }
        }
        fclose($handle);

        // Flatten entries into individual queries (same logic as dbtk_get_query_dashboard)
        $all_queries = [];
        foreach ($matching_entries as $entry) {
            if (isset($entry['queries']) && is_array($entry['queries'])) {
                foreach ($entry['queries'] as $query) {
                    $query['request_url']       = $entry['url'] ?? '';
                    $query['request_method']    = $entry['method'] ?? 'GET';
                    $query['request_timestamp'] = $entry['timestamp'] ?? '';
                    if (isset($entry['recording_tag'])) {
                        $query['recording_tag'] = $entry['recording_tag'];
                    }
                    if (isset($entry['memory'])) {
                        $query['memory'] = $entry['memory'];
                    }
                    if (isset($entry['page_generation_time'])) {
                        $query['page_generation_time'] = $entry['page_generation_time'];
                    }

                    $enhanced_query = dbtk_enhance_query_component_info($query);
                    $query = array_merge($query, $enhanced_query);

                    $query_time = $query['time'] ?? 0;
                    $query['is_slow'] = ($query_time > $query_threshold);

                    $all_queries[] = $query;
                }
            }
        }

        $all_queries = dbtk_recalculate_n_plus_1_patterns($all_queries);

        return [
            'success' => true,
            'data'    => ['queries' => $all_queries],
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error'   => 'Error fetching queries by tag: ' . $e->getMessage(),
        ];
    }
}

/**
 * Recalculate N+1 patterns on aggregated query data
 * Groups queries by request and detects N+1 patterns within each request only
 *
 * @param array $queries Flat array of queries from multiple requests
 * @return array Queries with accurate N+1 flags
 */
function dbtk_recalculate_n_plus_1_patterns($queries) {
    // Remove all existing N+1 flags from per-request analysis
    foreach ($queries as $idx => $_query) {
        unset($queries[$idx]['potential_n_plus_1']);
        unset($queries[$idx]['n_plus_1_count']);
    }

    // Group queries by request timestamp to isolate per-request patterns
    $queries_by_request = [];
    foreach ($queries as $idx => $query) {
        $request_key = $query['request_timestamp'] ?? 'unknown';
        if (!isset($queries_by_request[$request_key])) {
            $queries_by_request[$request_key] = [];
        }
        $queries_by_request[$request_key][] = ['idx' => $idx, 'query' => $query];
    }

    // Detect N+1 patterns within each request
    $n_plus_1_threshold = 5;
    foreach ($queries_by_request as $request_queries) {
        // Group within this request
        $pattern_groups = [];
        foreach ($request_queries as $item) {
            $actual_sql = $item['query']['sql'];  // Use actual SQL, not normalized
            if (!isset($pattern_groups[$actual_sql])) {
                $pattern_groups[$actual_sql] = [];
            }
            $pattern_groups[$actual_sql][] = $item['idx'];
        }

        // Flag patterns that appear 5+ times within this single request
        foreach ($pattern_groups as $indices) {
            if (count($indices) >= $n_plus_1_threshold) {
                foreach ($indices as $idx) {
                    $queries[$idx]['potential_n_plus_1'] = true;
                    $queries[$idx]['n_plus_1_count'] = count($indices);
                }
            }
        }
    }

    return $queries;
}

/**
 * Single endpoint with everything
 *
 * @param int $limit Number of recent page requests to load (default: 500)
 * @return array
 */
function dbtk_get_query_dashboard($limit = 500) {
    try {
        // Load query threshold from settings
        $query_threshold = 0.05; 
        if (class_exists('DBTK_Viewer_Settings')) {
            $settings_instance = DBTK_Viewer_Settings::instance();
            $threshold_value = $settings_instance->get('query_threshold', '0.05');
            $query_threshold = floatval($threshold_value);
        }

        // Get statistics and recent queries 
        $statistics_result = dbtk_get_query_statistics();
        $query_log_reader = null;
        $queries_result = dbtk_get_recent_queries($limit, $query_log_reader);

        if (!$statistics_result['success']) {
            return $statistics_result;
        }

        if (!$queries_result['success']) {
            return $queries_result;
        }

        $statistics = $statistics_result['data'];
        $recent_entries = $queries_result['data'];

        // Update statistics threshold
        $statistics['threshold'] = $query_threshold;

        // Flatten all queries 
        $all_queries = [];
        $total_requests = count($recent_entries);
        $total_slow_queries = 0;

        foreach ($recent_entries as $entry) {
            if (isset($entry['queries']) && is_array($entry['queries'])) {
                foreach ($entry['queries'] as $query) {
                    // Add request context to each query
                    $query['request_url'] = $entry['url'] ?? '';
                    $query['request_method'] = $entry['method'] ?? 'GET';
                    $query['request_timestamp'] = $entry['timestamp'] ?? '';
                    if ( isset( $entry['recording_tag'] ) ) {
                        $query['recording_tag'] = $entry['recording_tag'];
                    }

                    // Add memory and performance data from request
                    if (isset($entry['memory'])) {
                        $query['memory'] = $entry['memory'];
                    }
                    if (isset($entry['page_generation_time'])) {
                        $query['page_generation_time'] = $entry['page_generation_time'];
                    }

                    $enhanced_query = dbtk_enhance_query_component_info($query);
                    $query = array_merge($query, $enhanced_query);

                    // Recalculate is_slow based on current threshold setting
                    $query_time = $query['time'] ?? 0;
                    $query['is_slow'] = ($query_time > $query_threshold);

                    if ($query['is_slow']) {
                        $total_slow_queries++;
                    }

                    $all_queries[] = $query;
                }
            }
        }

        // Recalculate N+1 patterns 
        $all_queries = dbtk_recalculate_n_plus_1_patterns($all_queries);

        // Detect if enhanced mode is active
        $enhanced_mode = false;
        if (!empty($all_queries)) {
            $total_count = count($all_queries);

            // First, check the newest entries (from the end of the array)
            $sample_size = min(10, $total_count);
            for ($i = $total_count - 1; $i >= $total_count - $sample_size; $i--) {
                $query = $all_queries[$i];
                if (isset($query['affected_rows']) || isset($query['error'])) {
                    $enhanced_mode = true;
                    break;
                }
            }

            // If no enhanced data in newest entries, check if ANY query has it
            if (!$enhanced_mode) {
                foreach ($all_queries as $query) {
                    if (isset($query['affected_rows']) || isset($query['error'])) {
                        $enhanced_mode = true;
                        break;
                    }
                }
            }
        }

        // Enhanced statistics with actual query data
        $enhanced_statistics = array_merge($statistics, [
            'total_requests' => $total_requests,
            'total_queries_actual' => count($all_queries),
            'total_slow_queries_actual' => $total_slow_queries,
            'requests_with_queries' => count(array_filter($recent_entries, function($e) {
                return !empty($e['queries']);
            }))
        ]);

        // Check db.php drop-in status
        $db_dropin_status = 'none';
        $wp_content_dir = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : dirname(dirname(__FILE__)) . '/wp-content';
        $db_php_path = $wp_content_dir . '/db.php';
        if (file_exists($db_php_path)) {
            $db_content = @file_get_contents($db_php_path, false, null, 0, 1024);
            $db_dropin_status = (strpos($db_content, 'wpdebugtoolkit') !== false) ? 'ours' : 'other';
        }

        return [
            'success' => true,
            'data' => [
                'statistics' => $enhanced_statistics,
                'recent_queries' => $all_queries,
                'recent_entries' => $recent_entries,
                'cache_stats' => Standalone_Query_Component_Cache::get_stats(),
                'enhanced_mode' => $enhanced_mode,
                'db_dropin_status' => $db_dropin_status,
                'query_log_reader' => $query_log_reader,
                'query_log_warnings' => [
                    'skipped_oversize_entries' => (int) ($query_log_reader['skipped_oversize_entries'] ?? 0),
                    'limits' => $query_log_reader['limits'] ?? null,
                ],
            ]
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Error reading query dashboard: ' . $e->getMessage()
        ];
    }
}

/**
 * Check for query log updates
 *
 * @param int $last_check Last check timestamp
 * @return array Response with has_updates flag
 */
function dbtk_check_query_log_updates($last_check = 0) {
    try {
        // Find query log path 
        $query_log_dir = WP_CONTENT_DIR . '/uploads/debug-toolkit/queries';
        $current_month = date('Y-m');
        $query_log_path = $query_log_dir . '/queries-' . $current_month . '.log';

        if (!file_exists($query_log_path)) {
            return [
                'success' => true,
                'data' => [
                    'has_updates' => false,
                    'last_modified' => 0,
                    'file_exists' => false
                ]
            ];
        }

        $last_modified = filemtime($query_log_path);

        return [
            'success' => true,
            'data' => [
                'has_updates' => $last_modified > $last_check,
                'last_modified' => $last_modified,
                'file_exists' => true,
                'file_size' => filesize($query_log_path)
            ]
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Error checking for updates: ' . $e->getMessage()
        ];
    }
}

/**
 * Read log entries without loading entire file into memory
 * 
 * @param string $file_path
 * @param int $limit
 * @return array
 */
function dbtk_read_log_entries_efficiently($file_path, $limit, &$meta = null) {
    $entries = [];
    $file_size = filesize($file_path);

    // Read viewer settings (SQLite) for tunable limits (used primarily for large files)
    $scan_mb = 20;
    $max_entry_mb = 1;
    if (class_exists('DBTK_Viewer_Settings')) {
        $settings_instance = DBTK_Viewer_Settings::instance();
        $scan_mb = (int) $settings_instance->get('query_log_tail_scan_mb', 20);
        $max_entry_mb = (int) $settings_instance->get('query_log_max_entry_mb', 1);
    }

    // Conservative bounds to protect shared hosting
    $scan_mb = max(1, min(256, $scan_mb));          // 1MB - 256MB
    $max_entry_mb = max(1, min(50, $max_entry_mb)); // 1MB - 50MB

    // Capture read metadata for caller (e.g., to show warnings in UI)
    $read_meta = [
        'skipped_oversize_entries' => 0,
        'skipped_oversize_sizes_bytes' => [],
        'limits' => [
            'query_log_tail_scan_mb' => $scan_mb,
            'query_log_max_entry_mb' => $max_entry_mb,
        ],
    ];
    
    // For small files, read normally
    if ($file_size < 1048576) { // 1MB or so
        $handle = fopen($file_path, 'r');
        if (!$handle) {
            $meta = $read_meta;
            return [];
        }
        
        $lines = [];
        while (($line = fgets($handle)) !== false) {
            $line = trim($line);
            if (!empty($line)) {
                $lines[] = $line;
            }
        }
        fclose($handle);
        
        // Get last N lines
        $recent_lines = array_slice($lines, -$limit);
        
        foreach ($recent_lines as $line) {
            $json = dbtk_decrypt_query_log_line($line);
            if ($json === null) {
                continue;
            }

            $entry = json_decode($json, true);
            if ($entry && is_array($entry)) {
                $entries[] = $entry;
            }
        }
        
        $meta = $read_meta;
        return $entries;
    }
    
    // For large files, use tail-like approach (with guardrails)
    $handle = fopen($file_path, 'rb');
    if (!$handle) {
        $meta = $read_meta;
        return [];
    }
    
    $chunk_size = 65536; // 64KB scan chunks
    $max_scan_bytes = $scan_mb * 1024 * 1024; // maximum backwards scan
    $max_line_bytes = $max_entry_mb * 1024 * 1024; // maximum line size to attempt to parse

    $newline_target = max(1, (int) $limit); 
    $newlines_seen = 0;
    $bytes_scanned = 0;
    $pos = $file_size;
    $buffer = '';
    $start_pos = 0;

    while ($pos > 0 && $bytes_scanned < $max_scan_bytes && $newlines_seen < ($newline_target + 1)) {
        $remaining = $max_scan_bytes - $bytes_scanned;
        $read = min($chunk_size, $pos, $remaining);
        $pos -= $read;
        fseek($handle, $pos);

        $data = fread($handle, $read);
        if ($data === false || $data === '') {
            break;
        }

        $bytes_scanned += $read;
        $buffer = $data . $buffer;
        $newlines_seen += substr_count($data, "\n");
    
        // If we have enough newlines in buffer, locate the (limit+1)th newline from the end.
        if ($newlines_seen >= ($newline_target + 1)) {
            $idx = strlen($buffer);
            $needed = $newline_target + 1;
            while ($needed > 0) {
                $idx = strrpos(substr($buffer, 0, $idx), "\n");
                if ($idx === false) {
                    break;
                }
                $needed--;
            }

            if (is_int($idx)) {
                $start_pos = $pos + $idx + 1;
            }
            break;
        }

        if (strlen($buffer) > (2 * $chunk_size)) {
            $buffer = substr($buffer, - (2 * $chunk_size));
        }
    }

    // Read forward from start_pos and keep the last $limit complete lines
    fseek($handle, $start_pos);
    $lines = [];
    while (!feof($handle)) {
        // Read at most max_line_bytes+1 so we can detect oversize lines
        $line = fgets($handle, $max_line_bytes + 2);
        if ($line === false) {
            break;
        }

        $has_newline = (substr($line, -1) === "\n");
        if (!$has_newline) {
            // Entry too large to safely parse. Discard remainder of this line.
            $oversize_bytes = strlen($line);
            while (!feof($handle)) {
                $discard = fgets($handle, 8192);
                if ($discard === false) {
                    break;
                }
                $oversize_bytes += strlen($discard);
                if (substr($discard, -1) === "\n") {
                    break;
                }
            }

            $read_meta['skipped_oversize_entries']++;
            if (count($read_meta['skipped_oversize_sizes_bytes']) < 20) {
                $read_meta['skipped_oversize_sizes_bytes'][] = $oversize_bytes;
            }
            continue;
        }

        $line = trim($line);
        if ($line === '') {
            continue;
        }

            $lines[] = $line;
        if (count($lines) > $limit) {
            array_shift($lines);
        }
    }

    fclose($handle);
    
    $recent_lines = $lines;
    
    foreach ($recent_lines as $line) {
        $json = dbtk_decrypt_query_log_line($line);
        if ($json === null) {
            continue;
        }

        $entry = json_decode($json, true);
        if ($entry && is_array($entry)) {
            $entries[] = $entry;
        }
    }
    
    $meta = $read_meta;
    return $entries;
}

/**
 * Get the raw (binary) 32-byte query log encryption key from config.php.
 *
 * @return string|null
 */
function dbtk_get_query_log_key_raw(): ?string {
    global $config;
    $b64 = is_array($config) ? ($config['query_log_key'] ?? '') : '';
    if (!is_string($b64) || $b64 === '') {
        return null;
    }

    $raw = base64_decode($b64, true);
    if ($raw === false || strlen($raw) !== 32) {
        return null;
    }

    return $raw;
}

/**
 * Decrypt a stored query log line back into JSON.
 * Supports both encrypted (DBTKQ1:...) and legacy plaintext JSON.
 *
 * @param string $line
 * @return string|null
 */
function dbtk_decrypt_query_log_line(string $line): ?string {
    $line = trim($line);
    if ($line === '') {
        return null;
    }

    // Legacy plaintext
    if (strpos($line, DBTK_QUERY_LOG_LINE_PREFIX) !== 0) {
        return $line;
    }

    $key = dbtk_get_query_log_key_raw();
    if ($key === null) {
        return null;
    }

    $b64 = substr($line, strlen(DBTK_QUERY_LOG_LINE_PREFIX));
    $blob = base64_decode($b64, true);
    if ($blob === false || $blob === '') {
        return null;
    }

    $alg_id = ord($blob[0]);

    // alg 1: libsodium secretbox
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
        } catch (Throwable $e) {
            return null;
        }
    }

    // alg 2: AES-256-GCM via OpenSSL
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
 * Enhanced query component information extraction
 * Processes stack traces and raw stack data to properly identify components
 *
 * @param array $query Query data with potential stack trace
 * @return array Enhanced component information
 */
function dbtk_enhance_query_component_info($query) {
    $enhanced = [
        'component' => $query['component'] ?? 'Unknown',
        'caller' => $query['caller'] ?? 'Unknown', 
        'component_type' => $query['component_type'] ?? 'unknown',
        'component_slug' => $query['component_slug'] ?? null,
        'file_path' => $query['file_path'] ?? null
    ];
    
    // If we have stack_trace data, use it directly
    if (!empty($query['stack_trace']) && is_array($query['stack_trace'])) {

        foreach ($query['stack_trace'] as $frame) {
            if (!empty($frame['component']) && $frame['component'] !== 'Unknown' && 
                !empty($frame['component_type']) && $frame['component_type'] !== 'other') {
                
                // Found a good component - we'll use it!
                $enhanced['component'] = $frame['component'];
                $enhanced['component_type'] = $frame['component_type'];
                
                // Build a better caller 
                if (!empty($frame['file']) && !empty($frame['line'])) {
                    $enhanced['caller'] = $frame['file'] . ':' . $frame['line'];
                } else if (!empty($frame['file'])) {
                    $enhanced['caller'] = $frame['file'];
                } else if (!empty($frame['full_path'])) {
                    $enhanced['caller'] = basename($frame['full_path']);
                }
                
                $enhanced['file_path'] = $frame['full_path'] ?? null;
                
                // If it's a plugin or theme, we're done
                if ($frame['component_type'] === 'plugin' || $frame['component_type'] === 'theme') {
                    break;
                }
            }
        }
    }
    
    // If still unknown, try the old logic as fallback
    if ($enhanced['component'] === 'Unknown') {
        $best_component = null;
        $best_caller = null;
        $best_file_path = null;
        
        // Process stack trace if available
        if (!empty($query['stack_trace']) && is_array($query['stack_trace'])) {
            foreach ($query['stack_trace'] as $frame) {
                if (!empty($frame['full_path']) && $frame['full_path'] !== 'Unknown') {
                    $component_info = Standalone_Query_Component_Cache::resolve_component($frame['full_path']);
                    
                    // Prefer non-core components 
                    if ($component_info['type'] !== 'unknown' && ($best_component === null || $component_info['type'] !== 'core')) {
                        $best_component = $component_info;
                        $best_file_path = $frame['full_path'];
                        
                        if (!empty($frame['file']) && !empty($frame['line'])) {
                            $best_caller = $frame['file'] . ':' . $frame['line'];
                        } else {
                            $best_caller = $frame['file'] ?? basename($frame['full_path'] ?? '');
                        }
                        
                        // Stop at first plugin/theme 
                        if ($component_info['type'] === 'plugin' || $component_info['type'] === 'theme') {
                            break;
                        }
                    }
                }
            }
        }
        // Apply the best information found from fallback logic
        if ($best_component) {
            $enhanced['component'] = $best_component['display_name'];
            $enhanced['component_type'] = $best_component['type'];
            $enhanced['component_slug'] = $best_component['slug'];
        }
        
        if ($best_caller) {
            $enhanced['caller'] = $best_caller;
        }
        
        if ($best_file_path) {
            $enhanced['file_path'] = $best_file_path;
        }
    }
    
    return $enhanced;
}

/**
 * Parse raw stack string to extract component information
 *
 * @param string $raw_stack Raw stack trace string
 * @return array Component information
 */
function dbtk_parse_raw_stack_for_component($raw_stack) {
    $result = [
        'component' => null,
        'caller' => null,
        'file_path' => null
    ];
    
    if (empty($raw_stack)) {
        return $result;
    }
    
    // Define ignore lists 
    $ignore_functions = [
        'wpdb::query',
        'wpdb::get_results', 
        'wpdb::get_row',
        'wpdb::get_var',
        'wpdb::get_col',
        'wpdb::prepare',
        'QM_DB::query', 
        'do_action',
        'do_action_ref_array',
        'apply_filters',
        'apply_filters_ref_array',
        'call_user_func_array',
        'call_user_func'
    ];
    
    $ignore_classes = [
        'wpdb',
        'QM_DB',
        'hyperdb',
        'ezSQL_mysql'
    ];
    
    $stack_parts = explode(',', $raw_stack);
    
    foreach ($stack_parts as $part) {
        $part = trim($part);
        
        // Skip framework and debugging classes
        $should_skip = false;
        foreach ($ignore_classes as $ignore_class) {
            if (strpos($part, $ignore_class) !== false) {
                $should_skip = true;
                break;
            }
        }
        
        foreach ($ignore_functions as $ignore_func) {
            if (strpos($part, $ignore_func) !== false) {
                $should_skip = true;
                break;
            }
        }
        
        if (strpos($part, 'wpdebugtoolkit') !== false || strpos($part, 'debug-toolkit') !== false) {
            $should_skip = true;
        }
        
        if ($should_skip) {
            continue;
        }
        
        // Extract file path 
        $file_path = null;
        $line_number = null;
        
        if (preg_match('/([^,\(]+\.php)(?:\((\d+)\))?/', $part, $matches)) {
            $file_path = trim($matches[1], '\'"');
            $line_number = isset($matches[2]) ? $matches[2] : null;
        }
        elseif (preg_match('/([^,]+\.php):(\d+)/', $part, $matches)) {
            $file_path = trim($matches[1], '\'"');
            $line_number = $matches[2];
        }
        elseif (preg_match('/\b([a-zA-Z_][a-zA-Z0-9_]*)\([\'"]([^\'")]*\.php)[\'"]/', $part, $matches)) {
            $file_path = trim($matches[2], '\'"');
            if (basename($file_path) === $file_path) {
                $common_paths = [
                    '/wp-load.php',
                    '/wp-config.php', 
                    '/wp-includes/' . $file_path,
                    '/wp-admin/' . $file_path
                ];
                
                foreach ($common_paths as $test_path) {
                    $full_test_path = dirname(dirname(dirname(__DIR__))) . $test_path;
                    if (file_exists($full_test_path)) {
                        $file_path = $full_test_path;
                        break;
                    }
                }
            }
        }
        // Handle simple filename references
        elseif (preg_match('/\b([a-zA-Z0-9_-]+\.php)\b/', $part, $matches)) {
            $simple_filename = $matches[1];
            if (!in_array($simple_filename, ['wp-load.php', 'wp-config.php', 'wp-settings.php'])) {
                $file_path = $simple_filename;
            }
        }
        
        if ($file_path) {
            // Resolve component from file path
            $component_info = Standalone_Query_Component_Cache::resolve_component($file_path);
            
            // Prefer plugin/theme over core
            if ($component_info['type'] !== 'unknown' && 
                ($result['component'] === null || $component_info['type'] !== 'core')) {
                
                $result['component'] = $component_info;
                $result['file_path'] = $file_path;
                
                // Build caller string
                $filename = basename($file_path);
                $result['caller'] = $line_number ? "$filename:$line_number" : $filename;
                
                // Stop at first plugin/theme
                if ($component_info['type'] === 'plugin' || $component_info['type'] === 'theme') {
                    break;
                }
            }
        }
    }
    
    return $result;
}

/**
 * Streaming incremental updates
 * Returns only new queries since a given timestamp
 * 
 * @param int $since Unix timestamp
 * @param int $limit Maximum entries to return
 * @return array
 */
function dbtk_get_query_stream($since = 0, $limit = 25) {
    try {
        $upload_base = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/uploads' : dirname(dirname(__FILE__)) . '/wp-content/uploads';
        $log_dir = $upload_base . '/debug-toolkit/queries';
        $current_log = $log_dir . '/queries-' . date('Y-m') . '.log';
        
        if (!file_exists($current_log)) {
            return [
                'success' => true,
                'data' => [
                    'entries' => [],
                    'has_more' => false,
                    'last_timestamp' => $since,
                    'total_new' => 0
                ]
            ];
        }
        
        $new_entries = [];
        $last_timestamp = $since;
        $total_new = 0;
        
        // Use reverse file reading for recent entries
        $lines = dbtk_read_log_lines_since($current_log, $since, $limit * 2); 
        
        foreach ($lines as $line) {
            $entry = json_decode($line, true);
            if (!$entry || !is_array($entry)) continue;
            
            $entry_timestamp = isset($entry['timestamp']) ? strtotime($entry['timestamp']) : 0;
            
            // Only include entries newer than the 'since' timestamp
            if ($entry_timestamp > $since) {
                $new_entries[] = $entry;
                $last_timestamp = max($last_timestamp, $entry_timestamp);
                $total_new++;
                
                if (count($new_entries) >= $limit) {
                    break;
                }
            }
        }
        
        // Sort by timestamp 
        usort($new_entries, function($a, $b) {
            $aTime = strtotime($a['timestamp'] ?? 0);
            $bTime = strtotime($b['timestamp'] ?? 0);
            return $bTime - $aTime;
        });
        
        return [
            'success' => true,
            'data' => [
                'entries' => $new_entries,
                'has_more' => count($lines) > count($new_entries),
                'last_timestamp' => $last_timestamp,
                'total_new' => $total_new,
                'server_time' => time()
            ]
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Error reading query stream: ' . $e->getMessage()
        ];
    }
}

/**
 * Read log lines since a given timestamp 
 * 
 * @param string $file_path
 * @param int $since_timestamp
 * @param int $max_lines
 * @return array
 */
function dbtk_read_log_lines_since($file_path, $since_timestamp, $max_lines = 50) {
    $file_size = filesize($file_path);
    
    if ($file_size === 0) {
        return [];
    }
    
    $handle = fopen($file_path, 'r');
    if (!$handle) {
        return [];
    }
    
    // For small files, read normally
    if ($file_size < 2097152) { // 2MB
        $all_lines = [];
        while (($line = fgets($handle)) !== false) {
            $line = trim($line);
            if (!empty($line)) {
                $all_lines[] = $line;
            }
        }
        fclose($handle);
        
        // Filter by timestamp and return recent lines
        $filtered_lines = [];
        foreach (array_reverse($all_lines) as $line) {
            $entry = json_decode($line, true);
            if ($entry && isset($entry['timestamp'])) {
                $entry_timestamp = strtotime($entry['timestamp']);
                if ($entry_timestamp > $since_timestamp) {
                    $filtered_lines[] = $line;
                    if (count($filtered_lines) >= $max_lines) {
                        break;
                    }
                }
            }
        }
        
        return array_reverse($filtered_lines);
    }
    
    // For large files, use tail-like approach with timestamp filtering
    $chunk_size = 8192;
    $buffer = '';
    $lines_found = [];
    $position = $file_size;
    
    while ($position > 0 && count($lines_found) < $max_lines) {
        $read_size = min($chunk_size, $position);
        $position -= $read_size;
        
        fseek($handle, $position);
        $chunk = fread($handle, $read_size);
        $buffer = $chunk . $buffer;
        
        // Split into lines
        $chunk_lines = explode("\n", $buffer);
        $buffer = array_shift($chunk_lines); // Keep incomplete line for next iteration
        
        // Process lines 
        foreach (array_reverse($chunk_lines) as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            $entry = json_decode($line, true);
            if ($entry && isset($entry['timestamp'])) {
                $entry_timestamp = strtotime($entry['timestamp']);
                if ($entry_timestamp > $since_timestamp) {
                    array_unshift($lines_found, $line);
                    if (count($lines_found) >= $max_lines) {
                        break 2;
                    }
                } elseif ($entry_timestamp <= $since_timestamp) {
                    break 2;
                }
            }
        }
    }
    
    fclose($handle);
    return $lines_found;
} 

/**
 * Update config constant
 */
function dbtk_update_config_constant($constant, $value_string, $content) {
    $updated_content = dbtk_replace_existing_constant($constant, $value_string, $content);
    
    if ($updated_content !== $content) {
        return $updated_content;
    }
    
    return dbtk_add_new_constant($constant, $value_string, $content);
}

/**
 * Replace existing constant
 */
function dbtk_replace_existing_constant($constant, $value_string, $content) {
    $patterns = dbtk_get_constant_patterns($constant);
    
    $sanitized_constant = dbtk_sanitize_constant_name($constant);
    $sanitized_value = dbtk_sanitize_constant_value($value_string);
    
    $replacement = sprintf("define('%s', %s);", $sanitized_constant, $sanitized_value);
    
    if (preg_match($patterns['wrapped'], $content)) {
        $wrapped_replacement = sprintf(
            "if ( ! defined( '%s' ) ) {\n    define( '%s', %s );\n}",
            $sanitized_constant,
            $sanitized_constant,
            $sanitized_value
        );
        
        return preg_replace(
            $patterns['wrapped'],
            $wrapped_replacement,
            $content,
            1
        );
    }
    
    if (preg_match($patterns['active'], $content, $matches)) {
        $full_match = $matches[0]; 
        
        $whitespace = '';
        if (preg_match('/^(\s+)/', $full_match, $ws_match)) {
            $whitespace = $ws_match[1];
        }
        
        $formatted_replacement = $whitespace . $replacement;
        
        return preg_replace(
            $patterns['active'],
            $formatted_replacement,
            $content,
            1 
        );
    }
    
    foreach (['commented_double', 'commented_hash'] as $type) {
        if (preg_match($patterns[$type], $content, $matches)) {
            $full_match = $matches[0]; 
            
            $whitespace = '';
            if (preg_match('/^(\s+)/', $full_match, $ws_match)) {
                $whitespace = $ws_match[1];
            }
            
            $formatted_replacement = $whitespace . $replacement;
            
            return preg_replace(
                $patterns[$type],
                $formatted_replacement,
                $content,
                1 
            );
        }
    }
    
    return $content;
}

/**
 * Get constant patterns 
 *
 * @return string[]
 *
 * @psalm-return array{active: string, commented_double: string, commented_hash: string, wrapped: string}
 */
function dbtk_get_constant_patterns($constant): array {
    return [
        'active' => "/^(\s*)define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*(.*?)\s*\)\s*;/m",
        'commented_double' => "/^(\s*)\/\/\s*define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*(.*?)\s*\)\s*;/m",
        'commented_hash' => "/^(\s*)#\s*define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*(.*?)\s*\)\s*;/m",
        'wrapped' => "/if\s*\(\s*!\s*defined\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*\)\s*\)\s*{\s*define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*(.*?)\s*\)\s*;\s*}/s"
    ];
}

/**
 * Add new constant 
 *
 * @return string|string[]
 *
 * @psalm-return array<string>|string
 */
function dbtk_add_new_constant($constant, $value_string, $content) {
    $insertion_markers = [
        "/* That's all",
        "/* That's It. Pencils down",
        "require_once(ABSPATH . 'wp-settings.php');",
        "require_once ABSPATH . 'wp-settings.php';",
        "?>"
    ];
    
    $sanitized_constant = dbtk_sanitize_constant_name($constant);
    $sanitized_value = dbtk_sanitize_constant_value($value_string);
    
    $uses_wrapped_format = false;
    if (preg_match('/if\s*\(\s*!\s*defined\s*\(\s*[\'"]WP_DEBUG[\'"]|[\'"]WP_DEBUG_LOG[\'"]|[\'"]WP_DEBUG_DISPLAY[\'"]|[\'"]SAVEQUERIES[\'"]\s*\)\s*\)/s', $content)) {
        $uses_wrapped_format = true;
    }
    
    if ($uses_wrapped_format) {
        $definition = sprintf(
            "\nif ( ! defined( '%s' ) ) {\n    define( '%s', %s );\n}\n",
            $sanitized_constant,
            $sanitized_constant,
            $sanitized_value
        );
    } else {
        $definition = sprintf("\ndefine('%s', %s);\n", $sanitized_constant, $sanitized_value);
    }
    
    foreach ($insertion_markers as $marker) {
        $pos = strpos($content, $marker);
        if ($pos !== false) {
            return substr_replace(
                $content,
                $definition,
                $pos,
                0
            );
        }
    }
    
    if (substr($content, -1) !== "\n") {
        $content .= "\n"; 
    }
    
    return $content . $definition;
}

/**
 * Sanitize constant name 
 */
function dbtk_sanitize_constant_name($constant): string {
    $sanitized = preg_replace('/[^a-zA-Z0-9_]/', '', $constant);
    
    $allowed_constants = ['WP_DEBUG', 'WP_DEBUG_DISPLAY', 'WP_DEBUG_LOG', 'SAVEQUERIES', 'SCRIPT_DEBUG'];
    if (!in_array($sanitized, $allowed_constants, true)) {
        $sanitized = 'WP_DEBUG'; 
    }
    
    return $sanitized;
}

/**
 * Sanitize constant value 
 *
 * @psalm-return 'false'|'true'
 */
function dbtk_sanitize_constant_value($value): string {
    $lower_value = strtolower(trim($value));
    if ($lower_value === 'true') {
        return 'true';
    } else if ($lower_value === 'false') {
        return 'false';
    }
    
    return 'false';
}

/**
 * Get debug constants from wp-config.php
 * 
 * @return array
 */
function dbtk_get_debug_constants() {
    try {
        // Define allowed constants that can be read
        $allowed_constants = [
            'WP_DEBUG',
            'WP_DEBUG_LOG', 
            'WP_DEBUG_DISPLAY',
            'SAVEQUERIES',
            'SCRIPT_DEBUG'
        ];
        
        $wp_config_path = ABSPATH . 'wp-config.php';
        
        // Check if wp-config.php exists
        if (!file_exists($wp_config_path)) {
            // Try one level up
            $wp_config_path = dirname(ABSPATH) . '/wp-config.php';
            if (!file_exists($wp_config_path)) {
                return ['success' => false, 'error' => 'wp-config.php not found'];
            }
        }
        
        // Read file content
        $config_content = @file_get_contents($wp_config_path);
        if ($config_content === false) {
            return ['success' => false, 'error' => 'Cannot read wp-config.php'];
        }
        
        $constants = [];

        // Parse each allowed constant using proper patterns that exclude commented lines
        foreach ($allowed_constants as $constant) {
            $patterns = dbtk_get_constant_patterns($constant);
            $found = false;
            $value = false;

            // Check active pattern first (anchored to line start, excludes comments)
            if (preg_match($patterns['active'], $config_content, $matches)) {
                $value_str = isset($matches[2]) ? trim($matches[2]) : '';
                $value = in_array(strtolower($value_str), ['true', '1'], true);
                $found = true;
            }

            // Check wrapped pattern (if !defined blocks)
            if (!$found && preg_match($patterns['wrapped'], $config_content, $matches)) {
                $value_str = isset($matches[1]) ? trim($matches[1]) : '';
                $value = in_array(strtolower($value_str), ['true', '1'], true);
                $found = true;
            }

            $constants[$constant] = $value;
        }
        
        return ['success' => true, 'data' => $constants];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Error reading constants: ' . $e->getMessage()];
    }
}

/**
 * Toggle enhanced query logging 
 * 
 * @param bool $enable Whether to enable enhanced query logging
 * @return array Result with success status
 */
function dbtk_toggle_enhanced_query_logging($enable) {
    try {
        // Path to WordPress options 
        $wp_content_dir = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : dirname(dirname(__FILE__)) . '/wp-content';
        $options_file = $wp_content_dir . '/debug-toolkit-options.php';
        
        // Load existing options
        $options = [];
        if (file_exists($options_file)) {
            $options = @include $options_file;
            if (!is_array($options)) {
                $options = [];
            }
        }
        
        // Update the enhanced query logging option
        $options['debug_toolkit_enhanced_query_logging'] = $enable;
        
        // Save options back to file
        $content = "<?php\n// Debug Toolkit Options\nreturn " . var_export($options, true) . ";\n";

        if (!file_put_contents($options_file, $content, LOCK_EX)) {
            return ['success' => false, 'error' => 'Failed to save settings'];
        }

        // Handle db.php drop-in deployment/removal
        $db_file = $wp_content_dir . '/db.php';
        $db_template = dirname(__DIR__) . '/plugins/wpdebugtoolkit/templates/db.php';
        
        if ($enable) {
            // Deploy our super awesome db.php drop-in
            if (file_exists($db_template)) {
                if (!copy($db_template, $db_file)) {
                    return ['success' => false, 'error' => 'Failed to deploy db.php drop-in'];
                }
            }
            
            // Enable SAVEQUERIES in wp-config.php
            $constants_result = dbtk_update_debug_constants(['SAVEQUERIES' => true]);
            if (!$constants_result['success']) {
                return ['success' => false, 'error' => 'Failed to enable SAVEQUERIES: ' . $constants_result['error']];
            }
        } else {
            // Remove db.php drop-in if it's ours
            if (file_exists($db_file)) {
                $content = @file_get_contents($db_file);
                if ($content && strpos($content, 'WP Debug Toolkit Database Drop-in') !== false) {
                    @unlink($db_file);
                }
            }
            
            // Disable SAVEQUERIES in wp-config.php
            $constants_result = dbtk_update_debug_constants(['SAVEQUERIES' => false]);
            if (!$constants_result['success']) {
                return ['success' => false, 'error' => 'Failed to disable SAVEQUERIES: ' . $constants_result['error']];
            }
        }
        
        return ['success' => true];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Exception: ' . $e->getMessage()];
    }
}

/**
 * Update debug constants in wp-config.php
 * Uses file locking and creates backup
 * Adapted from Debug_Manager
 * 
 * @param array $constants
 * @return array
 */
function dbtk_update_debug_constants($constants) {
    try {
        // Only allow specific constants
        $allowed_constants = [
            'WP_DEBUG',
            'WP_DEBUG_LOG',
            'WP_DEBUG_DISPLAY', 
            'SAVEQUERIES',
            'SCRIPT_DEBUG'
        ];
        
        foreach ($constants as $name => $value) {
            if (!in_array($name, $allowed_constants, true)) {
                return ['success' => false, 'error' => 'Invalid constant: ' . $name];
            }
            
            if (!is_bool($value)) {
                return ['success' => false, 'error' => 'Invalid value for ' . $name . '. Boolean expected.'];
            }
        }
        
        $wp_config_path = ABSPATH . 'wp-config.php';
        
        // Check if wp-config.php exists
        if (!file_exists($wp_config_path)) {
            // Try one level up
            $wp_config_path = dirname(ABSPATH) . '/wp-config.php';
            if (!file_exists($wp_config_path)) {
                return ['success' => false, 'error' => 'wp-config.php not found'];
            }
        }
        
        // Read current content
        $fp = @fopen($wp_config_path, 'r+');
        if (!$fp) {
            return ['success' => false, 'error' => 'Cannot open wp-config.php for writing'];
        }
        
        if (!flock($fp, LOCK_EX)) {
            fclose($fp);
            return ['success' => false, 'error' => 'Cannot acquire file lock'];
        }
        
        // Read content
        $config_content = '';
        while (!feof($fp)) {
            $config_content .= fread($fp, 8192);
        }
        
        // Get current constants first 
        $current_constants = [];
        foreach ($allowed_constants as $constant) {
            $pattern = "/define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*(.+?)\s*\)/i";
            if (preg_match($pattern, $config_content, $matches)) {
                $value_str = trim($matches[1]);
                $value_str = preg_replace('/\/\*.*?\*\//', '', $value_str);
                $value_str = preg_replace('/\/\/.*$/', '', $value_str);
                $value_str = trim($value_str);
                $current_constants[$constant] = (strtolower($value_str) === 'true');
            } else {
                $current_constants[$constant] = false;
            }
        }
        
        // Only process constants that have actually changed
        $debug_modifications = [];
        $changes_made = false;
        foreach ($constants as $constant => $new_value) {
            if (!in_array($constant, $allowed_constants, true)) {
                continue;
            }
            
            $current_value = $current_constants[$constant] ?? false;
            
            // Skip if value hasn't changed
            if ($current_value === $new_value) {
                $debug_modifications[] = [
                    'constant' => $constant,
                    'value' => $new_value ? 'true' : 'false',
                    'content_changed' => false,
                    'skipped' => 'value unchanged',
                    'current_value' => $current_value,
                    'new_value' => $new_value
                ];
                continue;
            }
            
            $value_str = $new_value ? 'true' : 'false';
            $before_length = strlen($config_content);
            $config_content = dbtk_update_config_constant($constant, $value_str, $config_content);
            $after_length = strlen($config_content);
            $changes_made = true;
            
            $debug_modifications[] = [
                'constant' => $constant,
                'value' => $value_str,
                'content_changed' => $before_length !== $after_length,
                'length_before' => $before_length,
                'length_after' => $after_length,
                'current_value' => $current_value,
                'new_value' => $new_value
            ];
        }
        
        // If no changes needed, return early
        if (!$changes_made) {
            flock($fp, LOCK_UN);
            fclose($fp);
            return [
                'success' => true,
                'debug_info' => [
                    'file_path' => $wp_config_path,
                    'file_size' => filesize($wp_config_path),
                    'modifications' => $debug_modifications,
                    'message' => 'No changes needed - all constants already have the requested values'
                ]
            ];
        }
        
        // Add debug info about modifications
        $modification_debug = [
            'total_constants_processed' => count($constants),
            'modifications' => $debug_modifications,
            'final_content_length' => strlen($config_content),
            'final_content_preview' => substr($config_content, 0, 200) . '...'
        ];
        
        ftruncate($fp, 0);
        rewind($fp);
        $written = fwrite($fp, $config_content);
        fflush($fp);
        
        flock($fp, LOCK_UN);
        fclose($fp);
        
        if ($written === false) {
            return ['success' => false, 'error' => 'Failed to write changes'];
        }
        
        $syntax_valid = false;
        $syntax_error = null;

        // Validate syntax 
        set_error_handler(function($errno, $errstr) use (&$syntax_error) {
            $syntax_error = $errstr;
        }, E_ALL);

        $tokens = @token_get_all($config_content);
        restore_error_handler();

        if ($tokens !== false && $syntax_error === null) {
            $syntax_valid = true;
        }

        if (!$syntax_valid) {
            // Add debugging info 
            $debug_info = [
                'file_path' => $wp_config_path,
                'file_exists' => file_exists($wp_config_path),
                'file_size' => file_exists($wp_config_path) ? filesize($wp_config_path) : 0,
                'syntax_error' => $syntax_error ?? 'Unknown syntax error',
                'validation_method' => 'token_get_all()',
                'first_100_chars' => file_exists($wp_config_path) ? substr(file_get_contents($wp_config_path), 0, 100) : 'FILE_NOT_FOUND'
            ];

            return [
                'success' => false,
                'error' => 'Syntax error in modified file: ' . ($syntax_error ?? 'Invalid PHP syntax'),
                'debug' => $debug_info,
                'modifications' => $modification_debug
            ];
        }
        
        return [
            'success' => true,
            'debug_info' => [
                'file_path' => $wp_config_path,
                'file_size' => filesize($wp_config_path),
                'modifications' => $modification_debug
            ]
        ];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Error updating constants: ' . $e->getMessage()];
    }
}
