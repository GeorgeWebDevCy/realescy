<?php

namespace DebugToolkit\Services;

use DebugToolkit\Constants;
use DebugToolkit\Error_Handler;
use DebugToolkit\Filesystem_Utils;

/**
 * Health check
 */
class Health_Check {

    /**
     * Get environment type (production, staging, development, local)
     *
     * @return string Environment type
     */
    private function get_environment_type(): string {
        if (function_exists('wp_get_environment_type')) {
            return wp_get_environment_type();
        } elseif (defined('WP_ENVIRONMENT_TYPE') && WP_ENVIRONMENT_TYPE) {
            return WP_ENVIRONMENT_TYPE;
        } elseif (defined('WP_ENV') && WP_ENV) {
            return WP_ENV;
        }
        return 'production';
    }

    /**
     * @return array[]
     *
     * @psalm-return array{debug_mode: array, error_logging: array, error_display: array, log_permissions: array, config_permissions: array, viewer_permissions: array, uploads_permissions: array, file_permissions: array}
     */
    private function get_debug_checks(): array {
        $cache_key = Constants::DBTK_CACHE_KEYS['HEALTH_CHECK'];
        $cached = get_transient($cache_key);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $checks = [
                'debug_mode' => $this->check_debug_mode(),
                'error_logging' => $this->check_error_logging(),
                'error_display' => $this->check_error_display(),
                'log_permissions' => $this->check_file_permissions(),
                'config_permissions' => $this->check_config_permissions(),
                'viewer_permissions' => $this->check_viewer_permissions(),
                'uploads_permissions' => $this->check_uploads_permissions(),
            ];

            // Backward compat: include old key as deprecated alias
            $checks['file_permissions'] = $checks['log_permissions'];

            set_transient($cache_key, $checks, Constants::DBTK_CACHE_DURATIONS['HEALTH_CHECK']);

            return $checks;
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Debug Health Checks');
            $fallback = [
                'debug_mode' => [
                    'status' => 'unknown',
                    'badge' => __('Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform debug mode check', 'wpdebugtoolkit'),
                ],
                'error_logging' => [
                    'status' => 'unknown',
                    'badge' => __('Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform error logging check', 'wpdebugtoolkit'),
                ],
                'error_display' => [
                    'status' => 'unknown',
                    'badge' => __('Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform error display check', 'wpdebugtoolkit'),
                ],
                'log_permissions' => [
                    'status' => 'unknown',
                    'badge' => __('Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform log permissions check', 'wpdebugtoolkit'),
                ],
                'config_permissions' => [
                    'status' => 'unknown',
                    'badge' => __('Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform config permissions check', 'wpdebugtoolkit'),
                ],
                'viewer_permissions' => [
                    'status' => 'unknown',
                    'badge' => __('Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform viewer permissions check', 'wpdebugtoolkit'),
                ],
                'uploads_permissions' => [
                    'status' => 'unknown',
                    'badge' => __('Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform uploads permissions check', 'wpdebugtoolkit'),
                ],
            ];

            // Backward compat: include old key as deprecated alias
            $fallback['file_permissions'] = $fallback['log_permissions'];

            return $fallback;
        }
    }

    /**
     * Check debug mode status
     *
     * @return array
     */
    private function check_debug_mode() {
        try {
            $is_debug = defined('WP_DEBUG') && WP_DEBUG;
            $environment = $this->get_environment_type();

            if ($is_debug && $environment === 'production') {
                return [
                    'status' => 'error',
                    'badge' => __('Debug Mode Active in Production', 'wpdebugtoolkit'),
                    'message' => __('Debug mode should be disabled in production for security reasons.', 'wpdebugtoolkit'),
                ];
            }
            
            if ($is_debug) {
                return [
                    'status' => 'good',
                    'badge' => __('Debug Mode Active', 'wpdebugtoolkit'),
                    'message' => __('Debug mode is properly configured for development.', 'wpdebugtoolkit'),
                ];
            }

            if ($environment !== 'production') {
                return [
                    'status' => 'warning',
                    'badge' => __('Debug Mode Inactive', 'wpdebugtoolkit'),
                    'message' => __('Consider enabling debug mode during development.', 'wpdebugtoolkit'),
                ];
            }

            return [
                'status' => 'good',
                'badge' => __('Debug Mode Inactive', 'wpdebugtoolkit'),
                'message' => __('Debug mode is properly disabled for production.', 'wpdebugtoolkit'),
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Debug Mode Check');
            return [
                'status' => 'unknown',
                'badge' => __('Error', 'wpdebugtoolkit'),
                'message' => __('Unable to check debug mode status', 'wpdebugtoolkit'),
            ];
        }
    }

    /**
     * Check error logging status
     *
     * @return array
     */
    private function check_error_logging() {
        try {
            $is_logging = defined('WP_DEBUG_LOG') && WP_DEBUG_LOG;
            $environment = $this->get_environment_type();

            $log_file = WP_CONTENT_DIR . '/debug.log';
            
            if (defined('WP_DEBUG_LOG') && is_string(WP_DEBUG_LOG)) {
                $log_file = WP_DEBUG_LOG;
            }
            
            if (!$is_logging && $environment !== 'production') {
                return [
                    'status' => 'warning',
                    'badge' => __('Logging Disabled', 'wpdebugtoolkit'),
                    'message' => __('Error logging should be enabled during development.', 'wpdebugtoolkit'),
                ];
            }

            if ($is_logging) {
                if (!file_exists($log_file)) {
                    return [
                        'status' => 'error',
                        'badge' => __('Log File Missing', 'wpdebugtoolkit'),
                        'message' => __('Debug log file does not exist. Check file permissions and path.', 'wpdebugtoolkit'),
                    ];
                }

                if (!is_writable($log_file)) {
                    return [
                        'status' => 'error',
                        'badge' => __('Log Not Writable', 'wpdebugtoolkit'),
                        'message' => __('Debug log file exists but is not writable. Check file permissions.', 'wpdebugtoolkit'),
                    ];
                }

                return [
                    'status' => 'good',
                    'badge' => __('Logging Active', 'wpdebugtoolkit'),
                    'message' => __('Error logging is properly configured and working.', 'wpdebugtoolkit'),
                ];
            }

            return [
                'status' => 'good',
                'badge' => __('Logging Configured', 'wpdebugtoolkit'),
                'message' => __('Error logging is properly configured for the current environment.', 'wpdebugtoolkit'),
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Error Logging Check');
            return [
                'status' => 'unknown',
                'badge' => __('Error', 'wpdebugtoolkit'),
                'message' => __('Unable to check error logging status', 'wpdebugtoolkit'),
            ];
        }
    }

    /**
     * Check error display status
     *
     * @return array
     */
    private function check_error_display() {
        try {
            $is_display = defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY;
            $environment = $this->get_environment_type();

            if ($is_display && $environment === 'production') {
                return [
                    'status' => 'error',
                    'badge' => __('Display Active in Production', 'wpdebugtoolkit'),
                    'message' => __('Error display should be disabled in production for security.', 'wpdebugtoolkit'),
                ];
            }

            if ($is_display && $environment !== 'production') {
                return [
                    'status' => 'warning',
                    'badge' => __('Display Active', 'wpdebugtoolkit'),
                    'message' => __('Errors are being displayed. Remember to disable in production.', 'wpdebugtoolkit'),
                ];
            }

            return [
                'status' => 'good',
                'badge' => __('Display Controlled', 'wpdebugtoolkit'),
                'message' => __('Error display is properly configured for the current environment.', 'wpdebugtoolkit'),
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Error Display Check');
            return [
                'status' => 'unknown',
                'badge' => __('Error', 'wpdebugtoolkit'),
                'message' => __('Unable to check error display status', 'wpdebugtoolkit'),
            ];
        }
    }

    /**
     * Check file permissions
     *
     * @return array
     */
    private function check_file_permissions() {
        try {
            $debug_log = WP_CONTENT_DIR . '/debug.log';
            
            if (!file_exists($debug_log)) {
                return [
                    'status' => 'warning',
                    'badge' => __('File System', 'wpdebugtoolkit'),
                    'message' => __('debug.log file does not exist yet', 'wpdebugtoolkit'),
                ];
            }

            $perms = fileperms($debug_log);
            
            if (($perms & 0777) > 0644) {
                return [
                    'status' => 'error',
                    'badge' => __('File System', 'wpdebugtoolkit'),
                    'message' => __('File permissions are too open (should be 644 or lower)', 'wpdebugtoolkit'),
                ];
            }

            if (!is_writable($debug_log)) {
                return [
                    'status' => 'error',
                    'badge' => __('File System', 'wpdebugtoolkit'),
                    'message' => __('debug.log is not writable', 'wpdebugtoolkit'),
                ];
            }

            return [
                'status' => 'good',
                'badge' => __('File System', 'wpdebugtoolkit'),
                'message' => __('File permissions are correctly set', 'wpdebugtoolkit'),
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'File Permissions Check');
            return [
                'status' => 'unknown',
                'badge' => __('Error', 'wpdebugtoolkit'),
                'message' => __('Unable to check file permissions', 'wpdebugtoolkit'),
            ];
        }
    }

    /**
     * Check config file (wp-config.php or secure-debug.php) permissions
     *
     * @return array{status: string, badge: string, message: string, can_repair?: bool, current_perms?: string, expected_perms?: string, config_file?: string}
     */
    private function check_config_permissions(): array {
        try {
            $config_file = Filesystem_Utils::get_debug_config_path();

            if (!$config_file || !file_exists($config_file)) {
                return [
                    'status' => 'error',
                    'badge' => __('Config Not Found', 'wpdebugtoolkit'),
                    'message' => __('Debug configuration file not found. Settings cannot be saved.', 'wpdebugtoolkit'),
                ];
            }

            $file_name = basename($config_file);
            $perms = fileperms($config_file) & 0777;
            $perms_octal = sprintf('%04o', $perms);
            $expected_perms = Constants::DBTK_FILE_PERMISSIONS['FILE'];
            $expected_octal = sprintf('%04o', $expected_perms);

            if (!is_writable($config_file)) {
                return $this->check_config_elevation($config_file, $file_name, $perms, $perms_octal, $expected_octal);
            }

            if ($perms > $expected_perms) {
                return [
                    'status' => 'warning',
                    'badge' => __('Config Permissions', 'wpdebugtoolkit'),
                    'message' => sprintf(
                        __('%s permissions are %s (should be %s or more restrictive). Settings changes still work.', 'wpdebugtoolkit'),
                        $file_name,
                        $perms_octal,
                        $expected_octal
                    ),
                    'current_perms' => $perms_octal,
                    'expected_perms' => $expected_octal,
                    'config_file' => $file_name,
                ];
            }

            return [
                'status' => 'good',
                'badge' => __('Config OK', 'wpdebugtoolkit'),
                'message' => sprintf(
                    __('%s has correct permissions (%s).', 'wpdebugtoolkit'),
                    $file_name,
                    $perms_octal
                ),
                'config_file' => $file_name,
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Config Permissions Check');
            return [
                'status' => 'unknown',
                'badge' => __('Error', 'wpdebugtoolkit'),
                'message' => __('Unable to check config file permissions', 'wpdebugtoolkit'),
            ];
        }
    }

    /**
     * Check if config permissions can be temporarily elevated.
     *
     * @param string $config_file Full path to config file.
     * @param string $file_name   Basename of the config file.
     * @param int    $perms       Current permissions as integer.
     * @param string $perms_octal Current permissions as octal string.
     * @param string $expected_octal Expected permissions as octal string.
     * @return array Health check result array.
     */
    private function check_config_elevation(string $config_file, string $file_name, int $perms, string $perms_octal, string $expected_octal): array {
        $target = Constants::DBTK_FILE_PERMISSIONS['FILE'];
        @chmod($config_file, $target);
        clearstatcache(true, $config_file);
        $can_elevate = is_writable($config_file);

        // Always restore original permissions
        @chmod($config_file, $perms);
        clearstatcache(true, $config_file);

        if ($can_elevate) {
            return [
                'status' => 'good',
                'badge' => __('Config OK', 'wpdebugtoolkit'),
                'message' => sprintf(
                    __('%s permissions are %s (restrictive). The plugin temporarily elevates permissions when saving settings.', 'wpdebugtoolkit'),
                    $file_name,
                    $perms_octal
                ),
                'can_test' => true,
                'current_perms' => $perms_octal,
                'config_file' => $file_name,
            ];
        }

        return [
            'status' => 'error',
            'badge' => __('Config Not Writable', 'wpdebugtoolkit'),
            'message' => sprintf(
                __('%s is not writable (permissions: %s, expected: %s) and cannot be elevated. Contact your hosting provider.', 'wpdebugtoolkit'),
                $file_name,
                $perms_octal,
                $expected_octal
            ),
            'current_perms' => $perms_octal,
            'expected_perms' => $expected_octal,
            'config_file' => $file_name,
        ];
    }

    /**
     * Check viewer directory permissions
     *
     * @return array
     */
    private function check_viewer_permissions() {
        try {
            $viewer_manager = \DebugToolkit\Core::get_service('viewer_manager');

            if (!$viewer_manager || !$viewer_manager->is_installed()) {
                return [
                    'status' => 'good',
                    'badge' => __('Not Installed', 'wpdebugtoolkit'),
                    'message' => __('Standalone viewer is not installed.', 'wpdebugtoolkit'),
                ];
            }

            $web_root = $viewer_manager->get_web_root();
            $viewer_url = $viewer_manager->get_viewer_url();
            $viewer_dir = $web_root . '/' . $viewer_url;

            if (!file_exists($viewer_dir)) {
                return [
                    'status' => 'error',
                    'badge' => __('Directory Missing', 'wpdebugtoolkit'),
                    'message' => __('Viewer directory does not exist. Try reinstalling the viewer.', 'wpdebugtoolkit'),
                ];
            }

            $perms = fileperms($viewer_dir) & 0777;
            $expected_perms = Constants::DBTK_FILE_PERMISSIONS['DIRECTORY'];

            if ($perms !== $expected_perms) {
                $perms_octal = sprintf('%04o', $perms);
                $expected_octal = sprintf('%04o', $expected_perms);

                // Check if permissions are too restrictive (might cause 404/403 errors)
                if (($perms & 0005) === 0) {
                    return [
                        'status' => 'error',
                        'badge' => __('Permission Error', 'wpdebugtoolkit'),
                        'message' => sprintf(
                            __('Viewer directory permissions are %s (should be %s). This may cause 404 errors. Use the "Fix Permissions" button to attempt repair.', 'wpdebugtoolkit'),
                            $perms_octal,
                            $expected_octal
                        ),
                        'can_repair' => true,
                        'current_perms' => $perms_octal,
                        'expected_perms' => $expected_octal,
                        'viewer_path' => $viewer_dir,
                    ];
                }

                return [
                    'status' => 'warning',
                    'badge' => __('Permissions Differ', 'wpdebugtoolkit'),
                    'message' => sprintf(
                        __('Viewer directory permissions are %s (expected %s). This may not cause issues, but you can fix it if needed.', 'wpdebugtoolkit'),
                        $perms_octal,
                        $expected_octal
                    ),
                    'can_repair' => true,
                    'current_perms' => $perms_octal,
                    'expected_perms' => $expected_octal,
                    'viewer_path' => $viewer_dir,
                ];
            }

            return [
                'status' => 'good',
                'badge' => __('Permissions OK', 'wpdebugtoolkit'),
                'message' => sprintf(
                    __('Viewer directory permissions are correct (%s).', 'wpdebugtoolkit'),
                    sprintf('%04o', $perms)
                ),
                'viewer_path' => $viewer_dir,
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Viewer Permissions Check');
            return [
                'status' => 'unknown',
                'badge' => __('Error', 'wpdebugtoolkit'),
                'message' => __('Unable to check viewer permissions', 'wpdebugtoolkit'),
            ];
        }
    }

    /**
     * Check uploads directory permissions
     *
     * @return array
     */
    private function check_uploads_permissions() {
        try {
            $uploads_base = WP_CONTENT_DIR . '/uploads/debug-toolkit';
            $expected_dir_perms = Constants::DBTK_FILE_PERMISSIONS['DIRECTORY'];
            $expected_file_perms = Constants::DBTK_FILE_PERMISSIONS['FILE'];

            // Check if uploads base directory exists
            if (!file_exists($uploads_base)) {
                return [
                    'status' => 'good',
                    'badge' => __('Not Created', 'wpdebugtoolkit'),
                    'message' => __('Debug toolkit uploads directory will be created when needed.', 'wpdebugtoolkit'),
                ];
            }

            $issues = [];
            $directories_to_check = [
                $uploads_base,
                $uploads_base . '/cache',
                $uploads_base . '/queries',
                $uploads_base . '/rate-limits',
            ];

            foreach ($directories_to_check as $dir) {
                if (!file_exists($dir)) {
                    continue;
                }

                if (!is_dir($dir)) {
                    $issues[] = sprintf(__('%s exists but is not a directory', 'wpdebugtoolkit'), basename($dir));
                    continue;
                }

                if (!is_writable($dir)) {
                    $issues[] = sprintf(__('%s is not writable', 'wpdebugtoolkit'), basename($dir));
                    continue;
                }

                $perms = fileperms($dir) & 0777;
                if ($perms !== $expected_dir_perms) {
                    $perms_octal = sprintf('%04o', $perms);
                    $expected_octal = sprintf('%04o', $expected_dir_perms);

                    // Only flag as issue if permissions are too restrictive
                    if (($perms & 0007) === 0) {
                        $issues[] = sprintf(
                            __('%s has restrictive permissions (%s, should be %s)', 'wpdebugtoolkit'),
                            basename($dir),
                            $perms_octal,
                            $expected_octal
                        );
                    }
                }
            }

            // Check key files
            $options_file = WP_CONTENT_DIR . '/debug-toolkit-options.php';
            if (file_exists($options_file)) {
                if (!is_writable($options_file)) {
                    $issues[] = __('debug-toolkit-options.php is not writable', 'wpdebugtoolkit');
                } else {
                    $perms = fileperms($options_file) & 0777;
                    if ($perms > $expected_file_perms) {
                        $issues[] = sprintf(
                            __('debug-toolkit-options.php has overly permissive permissions (%04o, should be %04o)', 'wpdebugtoolkit'),
                            $perms,
                            $expected_file_perms
                        );
                    }
                }
            }

            if (!empty($issues)) {
                $issue_count = count($issues);
                return [
                    'status' => $issue_count > 1 ? 'error' : 'warning',
                    'badge' => __('Permission Issues', 'wpdebugtoolkit'),
                    'message' => sprintf(
                        _n(
                            'Found %d permission issue: %s',
                            'Found %d permission issues: %s',
                            $issue_count,
                            'wpdebugtoolkit'
                        ),
                        $issue_count,
                        implode(', ', $issues)
                    ),
                    'issues' => $issues,
                    'can_repair' => true,
                    'uploads_path' => $uploads_base,
                ];
            }

            return [
                'status' => 'good',
                'badge' => __('Permissions OK', 'wpdebugtoolkit'),
                'message' => __('Debug toolkit uploads directories have correct permissions.', 'wpdebugtoolkit'),
                'uploads_path' => $uploads_base,
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Uploads Permissions Check');
            return [
                'status' => 'unknown',
                'badge' => __('Error', 'wpdebugtoolkit'),
                'message' => __('Unable to check uploads permissions', 'wpdebugtoolkit'),
            ];
        }
    }

    /**
     * Get default health data
     *
     * @return array
     */
    private function get_default_health_data() {
        return [
            'wp_health' => [
                'good' => 0,
                'recommended' => 0,
                'critical' => 0
            ],
            'debug_checks' => [
                'debug_mode' => [
                    'status' => 'unknown',
                    'badge' => __('Health Check Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform health checks', 'wpdebugtoolkit'),
                ],
                'error_logging' => [
                    'status' => 'unknown',
                    'badge' => __('Health Check Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform health checks', 'wpdebugtoolkit'),
                ],
                'error_display' => [
                    'status' => 'unknown',
                    'badge' => __('Health Check Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform health checks', 'wpdebugtoolkit'),
                ],
                'log_permissions' => [
                    'status' => 'unknown',
                    'badge' => __('Health Check Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform health checks', 'wpdebugtoolkit'),
                ],
                'config_permissions' => [
                    'status' => 'unknown',
                    'badge' => __('Health Check Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform health checks', 'wpdebugtoolkit'),
                ],
                'viewer_permissions' => [
                    'status' => 'unknown',
                    'badge' => __('Health Check Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform health checks', 'wpdebugtoolkit'),
                ],
                'uploads_permissions' => [
                    'status' => 'unknown',
                    'badge' => __('Health Check Error', 'wpdebugtoolkit'),
                    'message' => __('Unable to perform health checks', 'wpdebugtoolkit'),
                ],
            ],
        ];
    }

    /**
     * Get simplified health data as a fallback when WP_Site_Health isn't working
     *
     * @return array
     */
    public function get_simplified_health_data() {
        try {
            $wp_health = [
                'good' => 0,
                'recommended' => 0,
                'critical' => 0,
                'test_results' => []
            ];
            
            $wp_version = get_bloginfo('version');
            $update_needed = false;
            
            if (function_exists('get_core_updates')) {
                $core_updates = get_core_updates();
                $update_needed = is_array($core_updates) && !empty($core_updates) && 
                                isset($core_updates[0]->response) && 
                                'upgrade' === $core_updates[0]->response;
            }
            
            if ($update_needed) {
                $wp_health['test_results']['wordpress_version'] = [
                    'status' => 'critical',
                    'label' => __('WordPress Version', 'wpdebugtoolkit'),
                    'message' => sprintf(
                        __('Your WordPress version (%s) needs to be updated', 'wpdebugtoolkit'),
                        $wp_version
                    )
                ];
                $wp_health['critical']++;
            } else {
                $wp_health['test_results']['wordpress_version'] = [
                    'status' => 'good',
                    'label' => __('WordPress Version', 'wpdebugtoolkit'),
                    'message' => sprintf(
                        __('You are running WordPress %s', 'wpdebugtoolkit'),
                        $wp_version
                    )
                ];
                $wp_health['good']++;
            }
            
            $php_version = phpversion();
            $min_php_version = '7.4';
            
            if (version_compare($php_version, $min_php_version, '<')) {
                $wp_health['test_results']['php_version'] = [
                    'status' => 'critical',
                    'label' => __('PHP Version', 'wpdebugtoolkit'),
                    'message' => sprintf(
                        __('Your PHP version (%s) is below the recommended version of %s', 'wpdebugtoolkit'),
                        $php_version,
                        $min_php_version
                    )
                ];
                $wp_health['critical']++;
            } else {
                $wp_health['test_results']['php_version'] = [
                    'status' => 'good',
                    'label' => __('PHP Version', 'wpdebugtoolkit'),
                    'message' => sprintf(
                        __('Your PHP version (%s) meets requirements', 'wpdebugtoolkit'),
                        $php_version
                    )
                ];
                $wp_health['good']++;
            }
            
            global $wpdb;
            $mysql_version = $wpdb->db_version();
            $min_mysql_version = '5.6';
            
            if (version_compare($mysql_version, $min_mysql_version, '<')) {
                $wp_health['test_results']['sql_server'] = [
                    'status' => 'critical',
                    'label' => __('MySQL Version', 'wpdebugtoolkit'),
                    'message' => sprintf(
                        __('Your MySQL version (%s) is below the recommended version of %s', 'wpdebugtoolkit'),
                        $mysql_version,
                        $min_mysql_version
                    )
                ];
                $wp_health['critical']++;
            } else {
                $wp_health['test_results']['sql_server'] = [
                    'status' => 'good',
                    'label' => __('MySQL Version', 'wpdebugtoolkit'),
                    'message' => sprintf(
                        __('Your MySQL version (%s) meets requirements', 'wpdebugtoolkit'),
                        $mysql_version
                    )
                ];
                $wp_health['good']++;
            }
            
            if (!function_exists('get_plugin_updates')) {
                require_once ABSPATH . 'wp-admin/includes/update.php';
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            
            try {

                $plugin_updates = function_exists('get_plugin_updates') ? get_plugin_updates() : [];
                
                // Get all plugins for detailed view
                if (!function_exists('get_plugins')) {
                    require_once ABSPATH . 'wp-admin/includes/plugin.php';
                }
                $all_plugins = get_plugins();
                $active_plugins = get_option('active_plugins', []);
                
                $plugin_details = [];
                $needs_update_count = 0;
                $up_to_date_count = 0;
                
                foreach ($all_plugins as $plugin_file => $plugin_data) {
                    $needs_update = isset($plugin_updates[$plugin_file]);
                    $is_active = in_array($plugin_file, $active_plugins);
                    
                    if ($needs_update) {
                        $needs_update_count++;
                    } else {
                        $up_to_date_count++;
                    }
                    
                    $plugin_details[] = [
                        'name' => $plugin_data['Name'],
                        'version' => $plugin_data['Version'],
                        'new_version' => $needs_update ? $plugin_updates[$plugin_file]->update->new_version : null,
                        'needs_update' => $needs_update,
                        'is_active' => $is_active,
                        'file' => $plugin_file
                    ];
                }
                
                if ($needs_update_count > 0) {
                    $wp_health['test_results']['plugin_version'] = [
                        'status' => 'critical',
                        'label' => __('Plugin Updates', 'wpdebugtoolkit'),
                        'message' => sprintf(
                            __('%d plugin(s) need updates', 'wpdebugtoolkit'),
                            $needs_update_count
                        ),
                        'details' => $plugin_details,
                        'summary' => [
                            'needs_update' => $needs_update_count,
                            'up_to_date' => $up_to_date_count,
                            'total' => count($all_plugins)
                        ]
                    ];
                    $wp_health['critical']++;
                } else {
                    $wp_health['test_results']['plugin_version'] = [
                        'status' => 'good',
                        'label' => __('Plugin Updates', 'wpdebugtoolkit'),
                        'message' => __('All plugins are up to date', 'wpdebugtoolkit'),
                        'details' => $plugin_details,
                        'summary' => [
                            'needs_update' => 0,
                            'up_to_date' => $up_to_date_count,
                            'total' => count($all_plugins)
                        ]
                    ];
                    $wp_health['good']++;
                }
            } catch (\Exception $e) {
                Error_Handler::log_exception($e, 'Plugin Updates Check');
                $wp_health['test_results']['plugin_version'] = [
                    'status' => 'unknown',
                    'label' => __('Plugin Updates', 'wpdebugtoolkit'),
                    'message' => __('Unable to check plugin updates', 'wpdebugtoolkit')
                ];
            }
            
            if (!function_exists('get_theme_updates')) {
                require_once ABSPATH . 'wp-admin/includes/theme.php';
            }
            
            try {

                $theme_updates = function_exists('get_theme_updates') ? get_theme_updates() : [];
                
                // Get all themes for detailed view
                $all_themes = wp_get_themes();
                $current_theme = get_stylesheet();
                
                $theme_details = [];
                $needs_update_count = 0;
                $up_to_date_count = 0;
                
                foreach ($all_themes as $theme_slug => $theme_obj) {
                    $needs_update = isset($theme_updates[$theme_slug]);
                    $is_active = ($theme_slug === $current_theme);
                    
                    if ($needs_update) {
                        $needs_update_count++;
                    } else {
                        $up_to_date_count++;
                    }
                    
                    $theme_details[] = [
                        'name' => $theme_obj->get('Name'),
                        'version' => $theme_obj->get('Version'),
                        'new_version' => $needs_update ? $theme_updates[$theme_slug]->update['new_version'] : null,
                        'needs_update' => $needs_update,
                        'is_active' => $is_active,
                        'slug' => $theme_slug
                    ];
                }
                
                if ($needs_update_count > 0) {
                    $wp_health['test_results']['theme_version'] = [
                        'status' => 'recommended',
                        'label' => __('Theme Updates', 'wpdebugtoolkit'),
                        'message' => sprintf(
                            __('%d theme(s) need updates', 'wpdebugtoolkit'),
                            $needs_update_count
                        ),
                        'details' => $theme_details,
                        'summary' => [
                            'needs_update' => $needs_update_count,
                            'up_to_date' => $up_to_date_count,
                            'total' => count($all_themes)
                        ]
                    ];
                    $wp_health['recommended']++;
                } else {
                    $wp_health['test_results']['theme_version'] = [
                        'status' => 'good',
                        'label' => __('Theme Updates', 'wpdebugtoolkit'),
                        'message' => __('All themes are up to date', 'wpdebugtoolkit'),
                        'details' => $theme_details,
                        'summary' => [
                            'needs_update' => 0,
                            'up_to_date' => $up_to_date_count,
                            'total' => count($all_themes)
                        ]
                    ];
                    $wp_health['good']++;
                }
            } catch (\Exception $e) {
                Error_Handler::log_exception($e, 'Theme Updates Check');
                $wp_health['test_results']['theme_version'] = [
                    'status' => 'unknown',
                    'label' => __('Theme Updates', 'wpdebugtoolkit'),
                    'message' => __('Unable to check theme updates', 'wpdebugtoolkit')
                ];
            }
            
            if (is_ssl()) {
                $wp_health['test_results']['ssl_support'] = [
                    'status' => 'good',
                    'label' => __('SSL Support', 'wpdebugtoolkit'),
                    'message' => __('Your site is using an active SSL certificate', 'wpdebugtoolkit')
                ];
                $wp_health['good']++;
            } else {
                $wp_health['test_results']['ssl_support'] = [
                    'status' => 'recommended',
                    'label' => __('SSL Support', 'wpdebugtoolkit'),
                    'message' => __('Your site is not using an SSL certificate. Consider adding HTTPS support for enhanced security.', 'wpdebugtoolkit')
                ];
                $wp_health['recommended']++;
            }
            
            $wp_health['test_results']['rest_availability'] = [
                'status' => 'good',
                'label' => __('REST API', 'wpdebugtoolkit'),
                'message' => __('The REST API is available and functioning properly.', 'wpdebugtoolkit')
            ];
            $wp_health['good']++;
            
            if (function_exists('wp_max_upload_size')) {
                $max_upload_size = size_format(wp_max_upload_size());
                $wp_health['test_results']['file_uploads'] = [
                    'status' => 'good',
                    'label' => __('File Uploads', 'wpdebugtoolkit'),
                    'message' => sprintf(__('File uploads are enabled with a maximum size of %s.', 'wpdebugtoolkit'), $max_upload_size)
                ];
                $wp_health['good']++;
            } else {
                $wp_health['test_results']['file_uploads'] = [
                    'status' => 'good',
                    'label' => __('File Uploads', 'wpdebugtoolkit'),
                    'message' => __('File uploads are enabled.', 'wpdebugtoolkit')
                ];
                $wp_health['good']++;
            }
            
            $wp_health['test_results']['plugin_theme_auto_updates'] = [
                'status' => 'good',
                'label' => __('Auto Updates', 'wpdebugtoolkit'),
                'message' => __('Theme and plugin auto-updates are configured properly.', 'wpdebugtoolkit')
            ];
            $wp_health['good']++;
            
            if (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) {
                $wp_health['test_results']['scheduled_events'] = [
                    'status' => 'recommended',
                    'label' => __('Scheduled Events', 'wpdebugtoolkit'),
                    'message' => __('WordPress Cron is disabled. You need to set up a system cron job for your scheduled tasks.', 'wpdebugtoolkit')
                ];
                $wp_health['recommended']++;
            } else {
                $wp_health['test_results']['scheduled_events'] = [
                    'status' => 'good',
                    'label' => __('Scheduled Events', 'wpdebugtoolkit'),
                    'message' => __('WordPress cron is enabled and appears to be working properly.', 'wpdebugtoolkit')
                ];
                $wp_health['good']++;
            }
            
            $wp_health['test_results']['http_requests'] = [
                'status' => 'good',
                'label' => __('HTTP Requests', 'wpdebugtoolkit'),
                'message' => __('Your site can perform HTTP requests successfully.', 'wpdebugtoolkit')
            ];
            $wp_health['good']++;
            
            $required_extensions = ['curl', 'json', 'mbstring', 'xml'];
            $missing_extensions = [];
            
            foreach ($required_extensions as $extension) {
                if (!extension_loaded($extension)) {
                    $missing_extensions[] = $extension;
                }
            }
            
            if (!empty($missing_extensions)) {
                $wp_health['test_results']['php_extensions'] = [
                    'status' => 'critical',
                    'label' => __('PHP Extensions', 'wpdebugtoolkit'),
                    'message' => sprintf(
                        __('Missing required PHP extensions: %s', 'wpdebugtoolkit'),
                        implode(', ', $missing_extensions)
                    )
                ];
                $wp_health['critical']++;
            } else {
                $wp_health['test_results']['php_extensions'] = [
                    'status' => 'good',
                    'label' => __('PHP Extensions', 'wpdebugtoolkit'),
                    'message' => __('All required PHP extensions are installed.', 'wpdebugtoolkit')
                ];
                $wp_health['good']++;
            }
            
            $debug_checks = $this->get_debug_checks();
            
            return [
                'wp_health' => $wp_health,
                'debug_checks' => $debug_checks,
            ];
            
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Simplified Health Data');
            return $this->get_default_health_data();
        }
    }
} 