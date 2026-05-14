<?php
if (!defined('DBTK_VIEWER_CONTEXT')) {
    http_response_code(403);
    exit('Access denied');
}

if (!defined('ABSPATH')) {
    $viewer_dir = dirname(__FILE__);
    $abspath = $viewer_dir;
    
    $viewer_basename = basename($viewer_dir);
    if (preg_match('/^[a-zA-Z0-9_-]+$/', $viewer_basename) && strlen($viewer_basename) > 3) {
        $abspath = dirname($viewer_dir) . '/';
    }
    
    define('ABSPATH', $abspath);
}

if (!defined('WP_CONTENT_DIR')) {
    define('WP_CONTENT_DIR', ABSPATH . 'wp-content');
}

/**
 * Normalize file path 
 *
 * @param string $path Path to normalize
 *
 * @return null|string Normalized path
 */
function dbtk_normalize_path($path): ?string {
    $path = str_replace('\\', '/', $path);
    $path = preg_replace('|/+|', '/', $path);
    return $path;
}

$log_file = '{{LOG_PATH}}';
$configured_log_file = $log_file;

$site_root = dirname(ABSPATH);

$fallback_paths = [
    dbtk_normalize_path(WP_CONTENT_DIR . '/debug.log'),
    dbtk_normalize_path(ABSPATH . 'wp-content/debug.log'),
    dbtk_normalize_path(ABSPATH . 'debug.log'),
    dbtk_normalize_path($site_root . '/logs/debug.log')
];

if (!file_exists($log_file)) {
    foreach ($fallback_paths as $path) {
        if (file_exists($path)) {
            $log_file = $path;
            break;
        }
    }
}

return [
    'log_file' => $log_file,
    'configured_log_file' => $configured_log_file,
    // Query log encryption key (base64-encoded 32 bytes). This is injected by the plugin
    // and used by the standalone viewer to decrypt query logs stored on disk.
    'query_log_key' => '{{QUERY_LOG_KEY}}',
    'modules' => [
        'has_viewer' => ('{{HAS_VIEWER}}' === 'true'),
        'has_query' => ('{{HAS_QUERY}}' === 'true'),
        'has_email' => ('{{HAS_EMAIL}}' === 'true'),
    ],
    'security' => [
        // Update the trusted_proxy_ips array (via the plugin option or by editing this file)
        // when the viewer sits behind a load balancer / reverse proxy that terminates TLS.
        'trusted_proxy_ips' => (function () {
            $ips = json_decode('{{TRUSTED_PROXIES_JSON}}', true);
            return is_array($ips) ? $ips : [];
        })(),
    ],
]; 
