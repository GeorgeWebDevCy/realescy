<?php

namespace DebugToolkit\Services;

use DebugToolkit\Constants;
use DebugToolkit\Error_Handler;
use DebugToolkit\Filesystem_Utils;
use DebugToolkit\Module_Registry;
use DebugToolkit\Traits\Path_Utils;

/**
 * Class Viewer_Manager
 * 
 * Handles all viewer-related functionality
 */
class Viewer_Manager {
    use Path_Utils;

    /**
     * Get the custom viewer URL directory name
     *
     * @return string
     */
    public function get_viewer_url() {
        $custom_url = get_option('debug_toolkit_viewer_custom_url', '');
        
        if (!empty($custom_url)) {
            $sanitized_url = $this->sanitize_url($custom_url);
            if ($sanitized_url) {
                return $sanitized_url;
            }
        }
        
        return Constants::DBTK_VIEWER_DIR;
    }

    /**
     * Update the custom viewer URL
     *
     * @param string $new_url
     * @return array
     */
    public function update_viewer_url($new_url) {
        try {

            if (!is_string($new_url)) {
                return [
                    'success' => false,
                    'message' => 'Invalid URL format'
                ];
            }
            
            $sanitized_url = $this->sanitize_url($new_url);
            
            if (!$sanitized_url) {
                return [
                    'success' => false,
                    'message' => 'Invalid URL: can only contain letters, numbers, hyphens, and underscores (max 50 characters). Reserved directory names are not allowed.'
                ];
            }
            
            $old_url = $this->get_viewer_url();
            $web_root = $this->get_web_root();
            $old_directory = $web_root . '/' . $old_url;
            $new_directory = $web_root . '/' . $sanitized_url;
            
            if ($this->is_installed() && $old_url !== $sanitized_url) {
                if (file_exists($new_directory)) {
                    return [
                        'success' => false,
                        'message' => 'A directory with that name already exists'
                    ];
                }
                
                if (!file_exists($old_directory) || !is_dir($old_directory)) {
                    return [
                        'success' => false,
                        'message' => 'Original viewer directory not found'
                    ];
                }
                
                $rename_result = Error_Handler::fs_operation(
                    function() use ($old_directory, $new_directory) {
                        return rename($old_directory, $new_directory);
                    },
                    'Failed to move viewer directory. Check file permissions.',
                    true 
                );

                if (!$rename_result) {
                    return [
                        'success' => false,
                        'message' => 'Failed to move viewer directory. Check file permissions.'
                    ];
                }
                
                // Verify the move was ok
                if (!file_exists($new_directory . '/index.php')) {
                    // Rollback attempt
                    Error_Handler::fs_operation(
                        function() use ($new_directory, $old_directory) {
                            return rename($new_directory, $old_directory);
                        },
                        'Failed to rollback directory move',
                        true 
                    );
                    return [
                        'success' => false,
                        'message' => 'Directory move failed verification. Operation rolled back.'
                    ];
                }
            }
            
            update_option('debug_toolkit_viewer_custom_url', $sanitized_url);

            // Attempt to fix permissions after directory move
            $this->repair_permissions();

            return [
                'success' => true,
                'message' => 'Viewer URL updated successfully',
                'url' => $sanitized_url
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Update Viewer URL');
            return [
                'success' => false,
                'message' => 'Failed to update viewer URL'
            ];
        }
    }

    /**
     * Check if viewer is installed
     *
     * @return bool
     */
    public function is_installed() {
        $web_root = $this->get_web_root();
        return file_exists($web_root . '/' . $this->get_viewer_url() . '/index.php');
    }

    /**
     * Setup the viewer
     *
     * @return bool
     * @throws \Exception
     */
    public function setup() {
        return Error_Handler::execute_with_error_handling(
            function() {
                $web_root = $this->get_web_root();
                $viewer_directory = $web_root . '/' . $this->get_viewer_url();

                $viewer_directory = Filesystem_Utils::validate_path($viewer_directory, [
                    'allowed_roots' => [realpath($web_root), realpath(ABSPATH)]
                ]);

                if ($this->is_installed()) {
                    // Ensure permissions are correct on existing installation
                    Filesystem_Utils::ensure_directory($viewer_directory);
                    return true;
                }

                if (!file_exists($viewer_directory)) {
                    Filesystem_Utils::ensure_directory($viewer_directory);
                }

                return Error_Handler::execute_with_error_handling(
                    function() use ($viewer_directory, $web_root) {
                        $source_directory = Constants::DBTK_PATH . 'viewer/dist/assets';

                        $source_directory = Filesystem_Utils::validate_path($source_directory, [
                            'must_exist' => true,
                            'must_be_dir' => true,
                            'allowed_roots' => [realpath(ABSPATH), realpath(Constants::DBTK_PATH)]
                        ]);

                        Filesystem_Utils::copy_directory(
                            $source_directory,
                            $viewer_directory . '/assets',
                            ['allowed_roots' => [realpath($web_root), realpath(ABSPATH), realpath(Constants::DBTK_PATH)]]
                        );

                        $this->create_viewer_files($viewer_directory, [realpath($web_root), realpath(ABSPATH)]);

                        update_option('debug_toolkit_viewer_installed', true);

                        // Attempt to fix permissions after all files are in place
                        $this->repair_permissions();

                        return true;
                    },
                    'Viewer Installation',
                    'Failed to complete viewer installation',
                    function() use ($viewer_directory) {
                        if (file_exists($viewer_directory)) {
                            Filesystem_Utils::recursively_delete_directory($viewer_directory, false);
                        }
                    }
                );
            },
            'Viewer Setup'
        );
    }

    /**
     * Reinstall the viewer
     *
     * Regenerates all templated viewer files and re-copies the React build.
     * Preserves rate-limiter.db (SQLite lockout state) and the password hash
     * (stored in the `debug_toolkit_viewer_password_hash` WP option).
     *
     * @return bool
     * @throws \Exception
     */
    public function reinstall() {
        return Error_Handler::execute_with_error_handling(
            function() {
                $web_root = $this->get_web_root();
                $viewer_directory = $web_root . '/' . $this->get_viewer_url();

                $viewer_directory = Filesystem_Utils::validate_path($viewer_directory, [
                    'allowed_roots' => [realpath($web_root), realpath(ABSPATH)]
                ]);

                if (!$this->is_installed()) {
                    throw new \Exception('Viewer is not installed. Install it first.');
                }

                $source_directory = Constants::DBTK_PATH . 'viewer/dist/assets';
                $source_directory = Filesystem_Utils::validate_path($source_directory, [
                    'must_exist' => true,
                    'must_be_dir' => true,
                    'allowed_roots' => [realpath(ABSPATH), realpath(Constants::DBTK_PATH)]
                ]);

                $assets_dir = $viewer_directory . '/assets';
                if (file_exists($assets_dir)) {
                    Filesystem_Utils::recursively_delete_directory(
                        $assets_dir,
                        false,
                        [realpath($web_root), realpath(ABSPATH)]
                    );
                }

                Filesystem_Utils::copy_directory(
                    $source_directory,
                    $assets_dir,
                    ['allowed_roots' => [realpath($web_root), realpath(ABSPATH), realpath(Constants::DBTK_PATH)]]
                );

                $this->create_viewer_files($viewer_directory, [realpath($web_root), realpath(ABSPATH)]);

                $this->repair_permissions();

                return true;
            },
            'Viewer Reinstall'
        );
    }

    /**
     * Remove the viewer
     *
     * @return bool
     * @throws \Exception
     */
    public function remove() {
        return Error_Handler::execute_with_error_handling(
            function() {
                $web_root = $this->get_web_root();
                $viewer_directory = $web_root . '/' . $this->get_viewer_url();
                
                $viewer_directory = Filesystem_Utils::validate_path($viewer_directory, [
                    'allowed_roots' => [realpath($web_root), realpath(ABSPATH)]
                ]);
                
                if (!$this->is_installed()) {
                    update_option('debug_toolkit_viewer_installed', false);
                    return true;
                }

                if (file_exists($viewer_directory)) {
                    Filesystem_Utils::recursively_delete_directory($viewer_directory, false, [realpath($web_root), realpath(ABSPATH)]);
                }

                update_option('debug_toolkit_viewer_installed', false);

                return true;
            },
            'Viewer Removal'
        );
    }

    /**
     * Create necessary viewer files
     *
     * @param string $directory_path Directory path
     * @param (false|string)[] $allowed_roots
     *
     * @throws \Exception
     *
     * @psalm-param list{0?: false|string, 1?: false|string} $allowed_roots
     */
    private function create_viewer_files($directory_path, array $allowed_roots = []): void {

        $directory_path = Filesystem_Utils::validate_path($directory_path, [
            'must_be_dir' => true,
            'must_be_writable' => true,
            'allowed_roots' => $allowed_roots
        ]);
        
        if (!file_exists($directory_path)) {
            Filesystem_Utils::ensure_directory($directory_path);
        }
        
        Error_Handler::fs_operation(
            function() use ($directory_path) {
                $template_content = $this->load_template('config.php');
                $log_path = Filesystem_Utils::get_debug_log_path();
                $template_content = str_replace('{{LOG_PATH}}', addslashes($log_path), $template_content);

                // Add module license status
                $has_viewer = Module_Registry::is_module_licensed(Module_Registry::MODULE_VIEWER) ? 'true' : 'false';
                $has_query = Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY) ? 'true' : 'false';
                $has_email = Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL) ? 'true' : 'false';

                $template_content = str_replace('{{HAS_VIEWER}}', $has_viewer, $template_content);
                $template_content = str_replace('{{HAS_QUERY}}', $has_query, $template_content);
                $template_content = str_replace('{{HAS_EMAIL}}', $has_email, $template_content);
                $template_content = str_replace('{{TRUSTED_PROXIES_JSON}}', $this->get_trusted_proxy_placeholder(), $template_content);
                $template_content = str_replace('{{QUERY_LOG_KEY}}', addslashes($this->get_or_create_query_log_key()), $template_content);

                return file_put_contents($directory_path . '/config.php', $template_content);
            },
            'Failed to create config file'
        );
        
        Error_Handler::fs_operation(
            function() use ($directory_path) {
                $template_content = $this->load_template('index.php');
                $version_definition = "<?php\nif (!defined('DBTK_VERSION')) {\n    define('DBTK_VERSION', '" . Constants::DBTK_VERSION . "');\n}\n?" . ">\n";
                $template_content = str_replace('<?php', $version_definition . '<?php', $template_content);
                return file_put_contents($directory_path . '/index.php', $template_content);
            },
            'Failed to create index file'
        );
        
        Error_Handler::fs_operation(
            function() use ($directory_path) {
                $template_content = $this->load_template('api.php');
                return file_put_contents($directory_path . '/api.php', $template_content);
            },
            'Failed to create API file'
        );

        Error_Handler::fs_operation(
            function() use ($directory_path) {
                $template_content = $this->load_template('rate-limiter.php');
                return file_put_contents($directory_path . '/rate-limiter.php', $template_content);
            },
            'Failed to create rate limiter file'
        );

        Error_Handler::fs_operation(
            function() use ($directory_path) {
                $template_content = $this->load_template('settings-manager.php');
                return file_put_contents($directory_path . '/settings-manager.php', $template_content);
            },
            'Failed to create settings manager file'
        );

        // Create auth file
        $this->create_auth_file_via_service($directory_path);
  
    }

    /**
     * Load template file
     *
     * @param string $template_name 
     * @return string 
     * @throws \Exception 
     */
    private function load_template($template_name) {
        $template_path = Constants::DBTK_TEMPLATES_DIR . 'viewer/' . $template_name;
        
        if (!file_exists($template_path)) {
            throw new \Exception('Template file not found: ' . $template_path);
        }
        
        $content = file_get_contents($template_path);
        if ($content === false) {
            throw new \Exception('Failed to read template file: ' . $template_path);
        }
        
        return $content;
    }

    /**
     * Create auth file
     *
     * @param string $directory_path 
     *
     * @throws \Exception
     */
    private function create_auth_file_via_service($directory_path): void {
        Error_Handler::fs_operation(
            function() use ($directory_path) {
                $auth_service = \DebugToolkit\Core::get_service('auth_service');
                
                $result = $auth_service->update_auth_file($directory_path, false);
                
                if (!$result) {
                    throw new \Exception('Auth service failed to create auth file');
                }
                
                return true;
            },
            'Failed to create auth file via Auth_Service'
        );
    }

    /**
     * Regenerate viewer configuration 
     *
     * @return bool
     * @throws \Exception
     */
    public function regenerate_config() {
        return Error_Handler::execute_with_error_handling(
            function() {
                $web_root = $this->get_web_root();
                $viewer_directory = $web_root . '/' . $this->get_viewer_url();
                
                if (!$this->is_installed()) {
                    return false; 
                }

                $template_content = $this->load_template('config.php');
                $log_path = Filesystem_Utils::get_debug_log_path();
                $template_content = str_replace('{{LOG_PATH}}', addslashes($log_path), $template_content);

                // Add module license status
                $has_viewer = Module_Registry::is_module_licensed(Module_Registry::MODULE_VIEWER) ? 'true' : 'false';
                $has_query = Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY) ? 'true' : 'false';
                $has_email = Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL) ? 'true' : 'false';

                $template_content = str_replace('{{HAS_VIEWER}}', $has_viewer, $template_content);
                $template_content = str_replace('{{HAS_QUERY}}', $has_query, $template_content);
                $template_content = str_replace('{{HAS_EMAIL}}', $has_email, $template_content);
                $template_content = str_replace('{{TRUSTED_PROXIES_JSON}}', $this->get_trusted_proxy_placeholder(), $template_content);
                $template_content = str_replace('{{QUERY_LOG_KEY}}', addslashes($this->get_or_create_query_log_key()), $template_content);

                $config_file_path = $viewer_directory . '/config.php';
                return Error_Handler::fs_operation(
                    function() use ($config_file_path, $template_content) {
                        return file_put_contents($config_file_path, $template_content) !== false;
                    },
                    "Failed to regenerate viewer config file"
                );
            },
            'Viewer Config Regeneration'
        );
    }

    /**
     * Get or create the query log encryption key (base64-encoded 32 bytes).
     *
     * Stored as a WP option so both WP context and the standalone viewer can share it
     * (the viewer gets it injected into its generated `config.php`).
     *
     * @return string Base64-encoded key
     */
    private function get_or_create_query_log_key(): string {
        $existing = get_option('dbtk_query_log_key', '');
        if (is_string($existing) && $existing !== '') {
            $decoded = base64_decode($existing, true);
            if ($decoded !== false && strlen($decoded) === 32) {
                return $existing;
            }
        }

        try {
            $key = base64_encode(random_bytes(32));
        } catch (\Exception $e) {
            // Crypto unavailable — skip encryption rather than use a weak key
            return '';
        }

        update_option('dbtk_query_log_key', $key, false);
        return $key;
    }

    /**
     * Repair viewer installation
     *
     * Fixes permission issues and missing files caused by OPcache or deployment problems.
     *
     * @return array{success: bool, message: string, repairs: array}
     */
    public function repair_permissions(): array {
        try {
            if (!$this->is_installed()) {
                return [
                    'success' => false,
                    'message' => 'Viewer is not installed'
                ];
            }

            $web_root = $this->get_web_root();
            $viewer_directory = $web_root . '/' . $this->get_viewer_url();

            if (!file_exists($viewer_directory)) {
                return [
                    'success' => false,
                    'message' => 'Viewer directory not found'
                ];
            }

            $repairs = [];

            // Fix directory permissions
            $current_perms = fileperms($viewer_directory) & 0777;
            $target_perms = Constants::DBTK_FILE_PERMISSIONS['DIRECTORY'];

            if ($current_perms !== $target_perms) {
                $result = chmod($viewer_directory, $target_perms);
                $new_perms = fileperms($viewer_directory) & 0777;
                $repairs['permissions'] = [
                    'fixed' => $result,
                    'before' => sprintf('%04o', $current_perms),
                    'after' => sprintf('%04o', $new_perms)
                ];
            } else {
                $repairs['permissions'] = [
                    'fixed' => false,
                    'message' => 'Already correct',
                    'current' => sprintf('%04o', $current_perms)
                ];
            }

            // Check and report file status
            $files_status = [];
            $required_files = ['index.php', 'api.php', 'config.php', 'auth.php', 'rate-limiter.php'];
            foreach ($required_files as $file) {
                $file_path = $viewer_directory . '/' . $file;
                $files_status[$file] = [
                    'exists' => file_exists($file_path),
                    'readable' => file_exists($file_path) && is_readable($file_path),
                    'size' => file_exists($file_path) ? filesize($file_path) : 0
                ];
            }
            $repairs['files'] = $files_status;

            // Check assets directory
            $assets_dir = $viewer_directory . '/assets';
            $repairs['assets'] = [
                'exists' => is_dir($assets_dir),
                'files_count' => is_dir($assets_dir) ? count(glob($assets_dir . '/*')) : 0
            ];

            return [
                'success' => true,
                'message' => 'Viewer repair completed',
                'repairs' => $repairs,
                'viewer_url' => $this->get_viewer_url(),
                'viewer_path' => $viewer_directory
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Viewer Repair');
            return [
                'success' => false,
                'message' => 'Error repairing viewer: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get the path to the viewer settings SQLite database.
     *
     * @return string
     */
    private function get_viewer_settings_db_path(): string {
        $cache_dir = rtrim(WP_CONTENT_DIR, '/\\') . '/debug-toolkit-cache';

        if (!is_dir($cache_dir)) {
            wp_mkdir_p($cache_dir);
        }

        return $cache_dir . '/viewer-settings.db';
    }

    /**
     * Get the current IP binding status from the viewer settings database.
     *
     * @return array{success: bool, disabled: bool, message?: string}
     */
    public function get_ip_binding_status(): array {
        try {
            $db_path = $this->get_viewer_settings_db_path();

            if (!file_exists($db_path)) {
                return [
                    'success' => true,
                    'disabled' => false,
                ];
            }

            $db = new \PDO('sqlite:' . $db_path);
            $db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            $stmt = $db->prepare("SELECT value FROM settings WHERE key = ?");
            $stmt->execute(['disable_ip_binding']);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);

            $disabled = $row ? ($row['value'] === 'true' || $row['value'] === '1') : false;

            return [
                'success' => true,
                'disabled' => $disabled,
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Viewer Manager - Get IP Binding Status');
            return [
                'success' => false,
                'disabled' => false,
                'message' => 'Failed to read IP binding status: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Set the IP binding status in the viewer settings database.
     *
     * @param bool $disabled Whether IP binding should be disabled.
     * @return array{success: bool, disabled: bool, message?: string}
     */
    public function set_ip_binding_status(bool $disabled): array {
        try {
            $db_path = $this->get_viewer_settings_db_path();

            if (!file_exists($db_path)) {
                return [
                    'success' => false,
                    'disabled' => false,
                    'message' => 'Viewer settings database not found. Is the viewer installed?',
                ];
            }

            $db = new \PDO('sqlite:' . $db_path);
            $db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            $value = $disabled ? 'true' : 'false';
            $stmt = $db->prepare("UPDATE settings SET value = ?, updated_at = ? WHERE key = ?");
            $stmt->execute([$value, time(), 'disable_ip_binding']);

            if ($stmt->rowCount() === 0) {
                $insert = $db->prepare("INSERT INTO settings (key, value, type, updated_at) VALUES (?, ?, 'bool', ?)");
                $insert->execute(['disable_ip_binding', $value, time()]);
            }

            return [
                'success' => true,
                'disabled' => $disabled,
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Viewer Manager - Set IP Binding Status');
            return [
                'success' => false,
                'disabled' => !$disabled,
                'message' => 'Failed to update IP binding status: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Find the cache directory containing the rate-limit database.
     *
     * Searches the same candidate directories as the standalone viewer's
     * dbtk_get_viewer_cache_directory() function.
     *
     * @return string|null Path to the cache directory, or null if not found.
     */
    private function get_rate_limit_cache_dir(): ?string {
        $candidates = [
            rtrim(WP_CONTENT_DIR, '/\\') . '/debug-toolkit-cache',
        ];

        $web_root = $this->get_web_root();
        $viewer_url = $this->get_viewer_url();
        if ($web_root && $viewer_url) {
            $candidates[] = $web_root . '/' . $viewer_url . '/cache';
        }

        $candidates[] = sys_get_temp_dir() . '/wpdebugtoolkit-cache';

        foreach ($candidates as $candidate) {
            if (is_dir($candidate) && (file_exists($candidate . '/rate-limit.db') || file_exists($candidate . '/rate-limit.json'))) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Get all IPs with failed authentication attempts in the last 24 hours.
     *
     * @return array{success: bool, ips: array, storage_type: string, admin_ip: string, message?: string}
     */
    public function get_rate_limited_ips(): array {
        $one_day = 86400;
        $one_hour = 3600;
        $thirty_minutes = 1800;

        $delays = [
            1 => 0,
            2 => 5,
            3 => 30,
            4 => 300,
            5 => $thirty_minutes,
            6 => $one_hour,
        ];

        $admin_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';

        try {
            $cache_dir = $this->get_rate_limit_cache_dir();

            if (!$cache_dir) {
                return [
                    'success' => true,
                    'ips' => [],
                    'storage_type' => 'none',
                    'admin_ip' => $admin_ip,
                ];
            }

            $now = time();
            $cutoff = $now - $one_day;
            $ips = [];

            $db_path = $cache_dir . '/rate-limit.db';
            $json_path = $cache_dir . '/rate-limit.json';

            if (file_exists($db_path) && class_exists('PDO') && in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
                // SQLite storage
                $db = new \PDO('sqlite:' . $db_path);
                $db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

                $stmt = $db->prepare("
                    SELECT ip, COUNT(*) as failed_attempts, MAX(timestamp) as last_attempt, MIN(timestamp) as first_attempt
                    FROM auth_attempts
                    WHERE success = 0
                    AND timestamp > :cutoff
                    GROUP BY ip
                    ORDER BY last_attempt DESC
                ");
                $stmt->execute([':cutoff' => $cutoff]);
                $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

                foreach ($rows as $row) {
                    $attempt_count = (int) $row['failed_attempts'];
                    $last_attempt = (int) $row['last_attempt'];
                    $first_attempt = (int) $row['first_attempt'];

                    $is_locked_out = $attempt_count >= 10;
                    $wait_time = 0;

                    if ($is_locked_out) {
                        $time_passed = $now - $first_attempt;
                        if ($time_passed < $one_day) {
                            $wait_time = $one_day - $time_passed;
                        } else {
                            $is_locked_out = false;
                        }
                    } else {
                        $delay_idx = max(1, min($attempt_count, 6));
                        $delay = $delays[$delay_idx] ?? $one_hour;
                        $time_passed = $now - $last_attempt;
                        if ($time_passed < $delay) {
                            $wait_time = $delay - $time_passed;
                        }
                    }

                    $ips[] = [
                        'ip' => $row['ip'],
                        'failed_attempts' => $attempt_count,
                        'last_attempt' => $last_attempt,
                        'wait_time' => max(0, $wait_time),
                        'is_locked_out' => $is_locked_out,
                    ];
                }

                return [
                    'success' => true,
                    'ips' => $ips,
                    'storage_type' => 'sqlite',
                    'admin_ip' => $admin_ip,
                ];
            } elseif (file_exists($json_path)) {
                // JSON fallback storage
                $content = file_get_contents($json_path);
                $data = $content ? json_decode($content, true) : [];

                if (!is_array($data)) {
                    $data = [];
                }

                foreach ($data as $ip => $attempts) {
                    if (!is_array($attempts)) {
                        continue;
                    }

                    $failed = [];
                    foreach ($attempts as $a) {
                        if (!is_array($a)) {
                            continue;
                        }
                        $t = (int) ($a['t'] ?? 0);
                        $s = (int) ($a['s'] ?? 0);
                        if ($t > $cutoff && $s === 0) {
                            $failed[] = $t;
                        }
                    }

                    if (empty($failed)) {
                        continue;
                    }

                    $attempt_count = count($failed);
                    $last_attempt = max($failed);
                    $first_attempt = min($failed);
                    $is_locked_out = $attempt_count >= 10;
                    $wait_time = 0;

                    if ($is_locked_out) {
                        $time_passed = $now - $first_attempt;
                        if ($time_passed < $one_day) {
                            $wait_time = $one_day - $time_passed;
                        } else {
                            $is_locked_out = false;
                        }
                    } else {
                        $delay_idx = max(1, min($attempt_count, 6));
                        $delay = $delays[$delay_idx] ?? $one_hour;
                        $time_passed = $now - $last_attempt;
                        if ($time_passed < $delay) {
                            $wait_time = $delay - $time_passed;
                        }
                    }

                    $ips[] = [
                        'ip' => $ip,
                        'failed_attempts' => $attempt_count,
                        'last_attempt' => $last_attempt,
                        'wait_time' => max(0, $wait_time),
                        'is_locked_out' => $is_locked_out,
                    ];
                }

                usort($ips, function ($a, $b) {
                    return $b['last_attempt'] - $a['last_attempt'];
                });

                return [
                    'success' => true,
                    'ips' => $ips,
                    'storage_type' => 'json',
                    'admin_ip' => $admin_ip,
                ];
            }

            return [
                'success' => true,
                'ips' => [],
                'storage_type' => 'none',
                'admin_ip' => $admin_ip,
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Viewer Manager - Get Rate Limited IPs');
            return [
                'success' => false,
                'ips' => [],
                'storage_type' => 'none',
                'admin_ip' => $admin_ip,
                'message' => 'Failed to read rate limit data: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Clear rate limiting for a specific IP or all IPs.
     *
     * @param string $ip IP address to clear, or empty string for all.
     * @return array{success: bool, message: string}
     */
    public function clear_rate_limits(string $ip = ''): array {
        try {
            if ($ip !== '' && !filter_var($ip, FILTER_VALIDATE_IP)) {
                return [
                    'success' => false,
                    'message' => 'Invalid IP address.',
                ];
            }

            $cache_dir = $this->get_rate_limit_cache_dir();

            if (!$cache_dir) {
                return [
                    'success' => false,
                    'message' => 'Rate limit database not found.',
                ];
            }

            $db_path = $cache_dir . '/rate-limit.db';
            $json_path = $cache_dir . '/rate-limit.json';

            if (file_exists($db_path) && class_exists('PDO') && in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
                $db = new \PDO('sqlite:' . $db_path);
                $db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

                if ($ip !== '') {
                    $stmt = $db->prepare("DELETE FROM auth_attempts WHERE ip = :ip AND success = 0");
                    $stmt->execute([':ip' => $ip]);
                } else {
                    $db->exec("DELETE FROM auth_attempts WHERE success = 0");
                }

                $message = $ip !== ''
                    ? 'Rate limits cleared for ' . $ip
                    : 'All rate limits cleared';

                return [
                    'success' => true,
                    'message' => $message,
                ];
            } elseif (file_exists($json_path)) {
                $content = file_get_contents($json_path);
                $data = $content ? json_decode($content, true) : [];

                if (!is_array($data)) {
                    $data = [];
                }

                if ($ip !== '') {
                    if (isset($data[$ip])) {
                        $data[$ip] = array_values(array_filter($data[$ip], function ($a) {
                            return is_array($a) && ((int) ($a['s'] ?? 0)) === 1;
                        }));
                        if (empty($data[$ip])) {
                            unset($data[$ip]);
                        }
                    }
                } else {
                    foreach ($data as $key => &$attempts) {
                        if (!is_array($attempts)) {
                            unset($data[$key]);
                            continue;
                        }
                        $attempts = array_values(array_filter($attempts, function ($a) {
                            return is_array($a) && ((int) ($a['s'] ?? 0)) === 1;
                        }));
                        if (empty($attempts)) {
                            unset($data[$key]);
                        }
                    }
                    unset($attempts);
                }

                $tmp_path = $json_path . '.tmp';
                file_put_contents($tmp_path, json_encode($data, JSON_PRETTY_PRINT));
                rename($tmp_path, $json_path);

                $message = $ip !== ''
                    ? 'Rate limits cleared for ' . $ip
                    : 'All rate limits cleared';

                return [
                    'success' => true,
                    'message' => $message,
                ];
            }

            return [
                'success' => false,
                'message' => 'Rate limit database not found.',
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Viewer Manager - Clear Rate Limits');
            return [
                'success' => false,
                'message' => 'Failed to clear rate limits: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Sanitize and validate URLs
     *
     * @param string
     * @return string|false
     */
    private function sanitize_url(string $url) {
        if (!is_string($url)) {
            return false;
        }
        
        $sanitized = sanitize_title($url);
        
        if (empty($sanitized) || strlen($sanitized) > 50) {
            return false;
        }
        
        return $sanitized;
    }

    /**
     * Build placeholder string for trusted proxy IPs in config template.
     *
     * @return string
     */
    private function get_trusted_proxy_placeholder(): string {
        $proxies = [];
        $option_value = get_option('debug_toolkit_trusted_proxy_ips', '');

        if (is_string($option_value)) {
            $parts = preg_split('/[\s,]+/', $option_value);
            if (is_array($parts)) {
                foreach ($parts as $part) {
                    $part = trim($part);
                    if ($part !== '' && filter_var($part, FILTER_VALIDATE_IP)) {
                        $proxies[] = $part;
                    }
                }
            }
        } elseif (is_array($option_value)) {
            foreach ($option_value as $value) {
                if (is_string($value) && filter_var($value, FILTER_VALIDATE_IP)) {
                    $proxies[] = trim($value);
                }
            }
        }

        if (defined('DBTK_TRUSTED_PROXY_IPS')) {
            $constant_value = DBTK_TRUSTED_PROXY_IPS;
            if (is_string($constant_value)) {
                $parts = preg_split('/[\s,]+/', $constant_value);
                if (is_array($parts)) {
                    foreach ($parts as $part) {
                        $part = trim($part);
                        if ($part !== '' && filter_var($part, FILTER_VALIDATE_IP)) {
                            $proxies[] = $part;
                        }
                    }
                }
            } elseif (is_array($constant_value)) {
                foreach ($constant_value as $value) {
                    if (is_string($value) && filter_var($value, FILTER_VALIDATE_IP)) {
                        $proxies[] = trim($value);
                    }
                }
            }
        }

        $proxies = array_values(array_unique(array_filter($proxies)));

        if (empty($proxies)) {
            return '[]';
        }

        // Use JSON (safer placeholders in the template, avoids invalid PHP before replacement)
        $json = wp_json_encode($proxies);
        return is_string($json) ? $json : '[]';
    }
} 
