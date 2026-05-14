<?php
/**
 * SQLite-based Settings Manager for Viewer App
 *
 * @package DebugToolkit
 * @subpackage Viewer
 */

// Only allow access via api.php
/** @psalm-suppress ParadoxicalCondition */
if (!defined('DBTK_VIEWER_CONTEXT')) {
    http_response_code(403);
    exit('Access denied');
}

if (!function_exists('dbtk_get_viewer_cache_directory')) {
    function dbtk_get_viewer_cache_directory(): string {
        $candidates = [];

        if (defined('WP_CONTENT_DIR')) {
            $candidates[] = rtrim(WP_CONTENT_DIR, '/\\') . '/debug-toolkit-cache';
        }

        $candidates[] = __DIR__ . '/cache';
        $candidates[] = sys_get_temp_dir() . '/wpdebugtoolkit-cache';

        foreach ($candidates as $candidate) {
            if (!is_dir($candidate)) {
                if (!@mkdir($candidate, 0755, true)) {
                    continue;
                }
            }

            if (is_writable($candidate)) {
                return $candidate;
            }
        }

        return __DIR__ . '/cache';
    }
}

if (!function_exists('dbtk_viewer_cache_path')) {
    function dbtk_viewer_cache_path(string $filename): string {
        return rtrim(dbtk_get_viewer_cache_directory(), '/\\') . '/' . ltrim($filename, '/\\');
    }
}

class DBTK_Viewer_Settings {
    private $db;
    private $db_path;
    private static $instance = null;

    /**
     * Singleton instance
     */
    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize settings manager with SQLite database
     */
    private function __construct() {
        $this->db_path = dbtk_viewer_cache_path('viewer-settings.db');
        $this->init_database();
    }

    /**
     * Initialize SQLite database and create tables
     */
    private function init_database(): void {
        try {
            $this->db = new PDO('sqlite:' . $this->db_path);
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Create settings table
            $this->db->exec("
                CREATE TABLE IF NOT EXISTS settings (
                    key TEXT PRIMARY KEY NOT NULL,
                    value TEXT NOT NULL,
                    type TEXT DEFAULT 'string',
                    updated_at INTEGER NOT NULL
                );
            ");

            // Insert default settings if not exist
            $defaults = [
                ['dark_mode', 'true', 'bool'],
                ['auto_refresh_enabled', 'false', 'bool'],
                ['auto_refresh_interval', '5', 'int'],
                ['saved_filters', '{}', 'json'],
                ['query_threshold', '0.05', 'string'],
                // Query log reader performance/safety limits (used by Query Viewer)
                ['query_dashboard_limit', '500', 'int'], // number of requests to load in dashboard
                ['query_log_tail_scan_mb', '20', 'int'], // backwards scan budget
                ['query_log_max_entry_mb', '1', 'int'],  // max single log entry size to parse
                ['disable_ip_binding', 'false', 'bool'],
            ];

            $stmt = $this->db->prepare("
                INSERT OR IGNORE INTO settings (key, value, type, updated_at)
                VALUES (?, ?, ?, ?)
            ");

            foreach ($defaults as $default) {
                $stmt->execute([
                    $default[0],
                    $default[1],
                    $default[2],
                    time()
                ]);
            }

        } catch (PDOException $e) {
            // Log to fallback location
            $error_msg = "Viewer settings SQLite init failed: " . $e->getMessage();
            @error_log($error_msg, 3, __DIR__ . '/settings-error.log');

            $this->db = null;
        }
    }

    /**
     * Get setting value 
     *
     * @param string $key Setting key
     * @param mixed $default Default value if not found
     * @return mixed Typed value
     */
    public function get($key, $default = null) {
        if ($this->db === null) {
            return $default;
        }

        try {
            $stmt = $this->db->prepare("SELECT value, type FROM settings WHERE key = ?");
            $stmt->execute([$key]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return $default;
            }

            // Type cast based on stored type
            switch ($row['type']) {
                case 'bool':
                    return $row['value'] === 'true';
                case 'int':
                    return (int) $row['value'];
                case 'json':
                    return json_decode($row['value'], true) ?: $default;
                default:
                    return $row['value'];
            }
        } catch (PDOException $e) {
            @error_log("Viewer settings get error: " . $e->getMessage(), 3, __DIR__ . '/settings-error.log');
            return $default;
        }
    }

    /**
     * Set setting value 
     *
     * @param string $key Setting key
     * @param mixed $value Setting value
     * @return bool Success
     */
    public function set($key, $value) {
        if ($this->db === null) {
            return false;
        }

        try {
            // Auto-detect type
            $type = is_bool($value) ? 'bool' :
                    (is_int($value) ? 'int' :
                    (is_array($value) ? 'json' : 'string'));

            // Convert to storable format
            $store_value = is_bool($value) ? ($value ? 'true' : 'false') :
                          (is_array($value) ? json_encode($value) : (string) $value);

            $stmt = $this->db->prepare("
                INSERT OR REPLACE INTO settings (key, value, type, updated_at)
                VALUES (?, ?, ?, ?)
            ");

            $result = $stmt->execute([$key, $store_value, $type, time()]);
            return $result !== false;

        } catch (PDOException $e) {
            @error_log("Viewer settings set error: " . $e->getMessage(), 3, __DIR__ . '/settings-error.log');
            return false;
        }
    }

    /**
     * Get all settings 
     *
     * @return array All settings with typed values
     * @psalm-suppress PossiblyUnusedMethod Called from api.php
     */
    public function all() {
        if ($this->db === null) {
            return [];
        }

        try {
            $stmt = $this->db->query("SELECT key, value, type FROM settings");
            $settings = [];

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $key = $row['key'];
                $settings[$key] = $this->get($key);
            }

            return $settings;

        } catch (PDOException $e) {
            @error_log("Viewer settings all error: " . $e->getMessage(), 3, __DIR__ . '/settings-error.log');
            return [];
        }
    }

    /**
     * Delete a setting
     *
     * @param string $key Setting key
     * @return bool Success
     * @psalm-suppress PossiblyUnusedMethod Reserved for future use
     */
    public function delete($key) {
        if ($this->db === null) {
            return false;
        }

        try {
            $stmt = $this->db->prepare("DELETE FROM settings WHERE key = ?");
            return $stmt->execute([$key]);

        } catch (PDOException $e) {
            @error_log("Viewer settings delete error: " . $e->getMessage(), 3, __DIR__ . '/settings-error.log');
            return false;
        }
    }

    /**
     * Update multiple settings at once
     *
     * @param array $settings Associative array of key => value
     * @return array Results for each setting
     * @psalm-suppress PossiblyUnusedMethod Called from api.php
     */
    public function update_multiple($settings) {
        $results = [];

        foreach ($settings as $key => $value) {
            $results[$key] = $this->set($key, $value);
        }

        return $results;
    }

    /**
     * Check if database is operational
     *
     * @return bool Database status
     * @psalm-suppress PossiblyUnusedMethod Reserved for future use
     */
    public function is_available() {
        return $this->db !== null;
    }
}
