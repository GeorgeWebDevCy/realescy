<?php
/**
 * Rate Limiter for Viewer App
 *
 * @package DebugToolkit
 * @subpackage Viewer
 */

if (!defined('DBTK_VIEWER_CONTEXT')) {
    http_response_code(403);
    exit('Access denied');
}

if (!function_exists('dbtk_get_viewer_cache_directory')) {
    /**
     * Resolve a secure cache directory outside the viewer web root 
     *
     * @return string
     */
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

        // As an absolute fallback, use the current directory 
        return __DIR__ . '/cache';
    }
}

if (!function_exists('dbtk_viewer_cache_path')) {
    /**
     * Build the full path to a cache file.
     *
     * @param string $filename
     * @return string
     */
    function dbtk_viewer_cache_path(string $filename): string {
        return rtrim(dbtk_get_viewer_cache_directory(), '/\\') . '/' . ltrim($filename, '/\\');
    }
}

class DBTK_Rate_Limiter {
    private $db;
    private $db_path;
    private $fallback_path;

    /**
     * Initialize rate limiter 
     */
    public function __construct() {
        $this->db_path = dbtk_viewer_cache_path('rate-limit.db');
        $this->fallback_path = dbtk_viewer_cache_path('rate-limit.json');

        $this->init_database();
    }

    /**
     * Initialize SQLite database and create tables
     */
    private function init_database(): void {
        try {
            // If PDO SQLite driver isn't available, skip SQLite and use file fallback
            if (!class_exists('PDO') || !in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
                $this->db = null;
                return;
            }

            $this->db = new PDO('sqlite:' . $this->db_path);
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Create attempts table if not exists
            $this->db->exec("
                CREATE TABLE IF NOT EXISTS auth_attempts (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    ip TEXT NOT NULL,
                    timestamp INTEGER NOT NULL,
                    success INTEGER DEFAULT 0
                );

                CREATE INDEX IF NOT EXISTS idx_ip_timestamp ON auth_attempts(ip, timestamp);
                CREATE INDEX IF NOT EXISTS idx_timestamp ON auth_attempts(timestamp);
            ");

            // Clean old attempts on initialization
            $this->cleanup_old_attempts();

        } catch (PDOException $e) {
            // Log to a fallback location
            $error_msg = "Rate limiter SQLite init failed: " . $e->getMessage();
            @error_log($error_msg, 3, __DIR__ . '/rate-limiter-error.log');

            $this->db = null;
        }
    }

    /**
     * Load file-based attempt data (fallback when SQLite unavailable)
     *
     * @return array<string, array<int, array{t:int,s:int}>>
     */
    private function load_fallback(): array {
        if (empty($this->fallback_path)) {
            return [];
        }

        if (!file_exists($this->fallback_path)) {
            return [];
        }

        $raw = @file_get_contents($this->fallback_path);
        if (!is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Save file-based attempt data (fallback when SQLite unavailable)
     *
     * @param array $data
     * @return bool
     */
    private function save_fallback(array $data): bool {
        if (empty($this->fallback_path)) {
            return false;
        }

        $dir = dirname($this->fallback_path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $json = json_encode($data);
        if (!is_string($json)) {
            return false;
        }

        $tmp = $this->fallback_path . '.tmp';
        $ok = @file_put_contents($tmp, $json, LOCK_EX);
        if ($ok === false) {
            @unlink($tmp);
            return false;
        }
        @chmod($tmp, 0600);
        if (!@rename($tmp, $this->fallback_path)) {
            @unlink($tmp);
            return false;
        }

        @chmod($this->fallback_path, 0600);
        return true;
    }

    /**
     * Clean old attempts in fallback store (older than 24 hours)
     *
     * @param array $data
     * @return array
     */
    private function cleanup_fallback(array $data): array {
        $cutoff = time() - DBTK_ONE_DAY;
        foreach ($data as $ip => $attempts) {
            if (!is_array($attempts)) {
                unset($data[$ip]);
                continue;
            }
            $filtered = array_values(array_filter($attempts, function ($a) use ($cutoff) {
                return is_array($a) && isset($a['t']) && (int) $a['t'] >= $cutoff;
            }));
            if (empty($filtered)) {
                unset($data[$ip]);
            } else {
                $data[$ip] = $filtered;
            }
        }
        return $data;
    }

    /**
     * Check rate limit using fallback store
     *
     * @param string $ip
     * @return array
     */
    private function check_rate_limit_fallback(string $ip): array {
        $now = time();
        $data = $this->cleanup_fallback($this->load_fallback());
        $attempts = $data[$ip] ?? [];

        $failed = [];
        foreach ($attempts as $a) {
            if (!is_array($a)) continue;
            $t = (int) ($a['t'] ?? 0);
            $s = (int) ($a['s'] ?? 0);
            if ($t <= 0) continue;
            if ($s === 0) $failed[] = $t;
        }

        sort($failed);
        $attempt_count = count($failed);

        // 10+ failed attempts = 24-hour lockout
        if ($attempt_count >= 10) {
            $first_attempt = min($failed);
            $lockout_duration = DBTK_ONE_DAY;
            $time_passed = $now - $first_attempt;
            if ($time_passed < $lockout_duration) {
                return [
                    'limited' => true,
                    'wait_time' => $lockout_duration - $time_passed,
                    'attempts' => $attempt_count,
                    'lockout' => true,
                ];
            }
        }

        // Progressive delays
        $delays = [
            1 => 0,
            2 => 5,
            3 => 30,
            4 => 300,
            5 => DBTK_THIRTY_MINUTES,
            6 => DBTK_ONE_HOUR,
        ];
        $delay_idx = max(1, min($attempt_count, 6));
        $delay = $delays[$delay_idx] ?? DBTK_ONE_HOUR;

        if ($attempt_count > 0) {
            $last_attempt = max($failed);
            $time_passed = $now - $last_attempt;
            if ($time_passed < $delay) {
                return [
                    'limited' => true,
                    'wait_time' => $delay - $time_passed,
                    'attempts' => $attempt_count,
                    'lockout' => false,
                ];
            }
        }

        return [
            'limited' => false,
            'wait_time' => 0,
            'attempts' => $attempt_count,
            'lockout' => false,
        ];
    }

    /**
     * Record attempt using fallback store
     *
     * @param string $ip
     * @param bool $success
     * @return void
     */
    private function record_attempt_fallback(string $ip, bool $success): void {
        $data = $this->cleanup_fallback($this->load_fallback());
        $attempts = $data[$ip] ?? [];
        if (!is_array($attempts)) $attempts = [];

        if ($success) {
            // Clear failures on success
            $attempts = array_values(array_filter($attempts, function ($a) {
                return is_array($a) && ((int) ($a['s'] ?? 0)) === 1;
            }));
            $attempts[] = ['t' => time(), 's' => 1];
        } else {
            $attempts[] = ['t' => time(), 's' => 0];
        }

        // Bound per-IP history to avoid unbounded growth
        if (count($attempts) > 200) {
            $attempts = array_slice($attempts, -200);
        }

        $data[$ip] = $attempts;
        if (!$this->save_fallback($data)) {
            @error_log("Failed to write rate limit fallback file", 3, __DIR__ . '/rate-limiter-error.log');
        }
    }

    /**
     * Check if IP is rate limited
     *
     * @param string $ip Client IP address
     * @return array ['limited' => bool, 'wait_time' => int, 'attempts' => int, 'lockout' => bool]
     */
    public function check_rate_limit($ip) {
        // If SQLite is unavailable, fall back to file-based limiter.
        // If fallback also fails, do NOT lock out users permanently.
        if ($this->db === null) {
            try {
                return $this->check_rate_limit_fallback((string) $ip);
            } catch (\Throwable $e) {
                @error_log("Rate limiter fallback failed: " . $e->getMessage(), 3, __DIR__ . '/rate-limiter-error.log');
                return [
                    'limited' => false,
                    'wait_time' => 0,
                    'attempts' => 0,
                    'lockout' => false,
                    'warning' => 'Rate limiting unavailable',
                ];
            }
        }

        $now = time();

        // Get failed attempts in last 24 hours
        $stmt = $this->db->prepare("
            SELECT timestamp
            FROM auth_attempts
            WHERE ip = :ip
            AND success = 0
            AND timestamp > :cutoff
            ORDER BY timestamp ASC
        ");

        $stmt->execute([
            ':ip' => $ip,
            ':cutoff' => $now - DBTK_ONE_DAY 
        ]);

        $attempts = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $attempt_count = count($attempts);

        // 10+ failed attempts = 24-hour lockout
        if ($attempt_count >= 10) {
            $first_attempt = min($attempts);
            $lockout_duration = DBTK_ONE_DAY; 
            $time_passed = $now - $first_attempt;

            if ($time_passed < $lockout_duration) {
                return [
                    'limited' => true,
                    'wait_time' => $lockout_duration - $time_passed,
                    'attempts' => $attempt_count,
                    'lockout' => true
                ];
            }
        }

        // Progressive delays 
        $delays = [
            1 => 0, // First attempt: no delay
            2 => 5, // 5 seconds
            3 => 30, // 30 seconds
            4 => 300, // 5 minutes
            5 => DBTK_THIRTY_MINUTES, // 30 minutes
            6 => DBTK_ONE_HOUR, // 1 hour
        ];

        $delay_idx = max(1, min($attempt_count, 6));
        $delay = $delays[$delay_idx] ?? DBTK_ONE_HOUR;

        // Check if still in delay period
        if ($attempt_count > 0) {
            $last_attempt = max($attempts);
            $time_passed = $now - $last_attempt;

            if ($time_passed < $delay) {
                return [
                    'limited' => true,
                    'wait_time' => $delay - $time_passed,
                    'attempts' => $attempt_count,
                    'lockout' => false
                ];
            }
        }

        return [
            'limited' => false,
            'wait_time' => 0,
            'attempts' => $attempt_count,
            'lockout' => false
        ];
    }

    /**
     * Record authentication attempt
     *
     * @param string $ip Client IP address
     * @param bool $success Whether authentication succeeded
     *
     * @return void
     */
    public function record_attempt($ip, $success = false) {
        // If SQLite is unavailable, fall back to file-based limiter.
        if ($this->db === null) {
            try {
                $this->record_attempt_fallback((string) $ip, (bool) $success);
            } catch (\Throwable $e) {
                @error_log("Rate limiter fallback record failed: " . $e->getMessage(), 3, __DIR__ . '/rate-limiter-error.log');
            }
            return;
        }

        $now = time();

        // Begin transaction 
        $this->db->beginTransaction();

        try {
            if ($success) {
                // Clear all failed attempts for this IP on successful auth
                $stmt = $this->db->prepare("
                    DELETE FROM auth_attempts
                    WHERE ip = :ip AND success = 0
                ");
                $stmt->execute([':ip' => $ip]);

                // Record successful attempt
                $stmt = $this->db->prepare("
                    INSERT INTO auth_attempts (ip, timestamp, success)
                    VALUES (:ip, :timestamp, 1)
                ");
                $stmt->execute([
                    ':ip' => $ip,
                    ':timestamp' => $now
                ]);

            } else {
                // Record failed attempt
                $stmt = $this->db->prepare("
                    INSERT INTO auth_attempts (ip, timestamp, success)
                    VALUES (:ip, :timestamp, 0)
                ");
                $stmt->execute([
                    ':ip' => $ip,
                    ':timestamp' => $now
                ]);

            }

            $this->db->commit();

        } catch (PDOException $e) {
            $this->db->rollBack();
        }
    }

    /**
     * Clean up attempts older than 24 hours
     */
    private function cleanup_old_attempts(): void {
        if ($this->db === null) {
            return;
        }

        $cutoff = time() - DBTK_ONE_DAY; 

        try {
            $stmt = $this->db->prepare("
                DELETE FROM auth_attempts
                WHERE timestamp < :cutoff
            ");
            $stmt->execute([':cutoff' => $cutoff]);

        } catch (PDOException $e) {
        }
    }

    /**
     * Get attempt statistics for an IP
     *
     * @param string $ip Client IP address
     * @return array Statistics about attempts
     */
    public function get_stats($ip) {
        if ($this->db === null) {
            return [
                'total' => 0,
                'failed' => 0,
                'successful' => 0,
                'first_attempt' => null,
                'last_attempt' => null
            ];
        }

        $now = time();

        $stmt = $this->db->prepare("
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) as failed,
                SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as successful,
                MIN(timestamp) as first_attempt,
                MAX(timestamp) as last_attempt
            FROM auth_attempts
            WHERE ip = :ip
            AND timestamp > :cutoff
        ");

        $stmt->execute([
            ':ip' => $ip,
            ':cutoff' => $now - DBTK_ONE_DAY
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Close database connection
     */
    public function __destruct() {
        $this->db = null;
    }
}
