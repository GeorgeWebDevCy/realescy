<?php

namespace DebugToolkit\Services;

use DebugToolkit\Constants;
use DebugToolkit\Core;
use DebugToolkit\Error_Handler;
use DebugToolkit\Filesystem_Utils;
use DebugToolkit\Traits\Config_Utils;

require_once __DIR__ . '/../utils.php';

/**
 * Class Debug_Manager -- debugging operations
 */
class Debug_Manager {
    use Config_Utils;

    /**
     * Cache for wp-config.php content
     */
    private static $config_cache = null;

    /**
     * Cache timestamp
     */
    private static $config_cache_time = 0;

    /**
     * Cache duration 
     */
    private const CONFIG_CACHE_DURATION = 300;

    /**
     * Maximum attempts for lock acquisition
     */
    private const LOCK_MAX_ATTEMPTS = 10;

    /**
     * Lock retry delay 
     */
    private const LOCK_RETRY_DELAY_MICROSECONDS = 500000;

    /**
     * Cached options to reduce database queries
     */
    private static $options_cache = [];

    /**
     * Warning from the last update_settings() call when wp-config.php was not writable
     *
     * @var string|null
     */
    private ?string $last_config_warning = null;

    /**
     * Get cached config content with optional cache bypass
     *
     * @param bool $bypass_cache Whether to bypass the cache
     * @return string
     */
    private function get_cached_config_content(bool $bypass_cache = false): string {
        $config_file = Filesystem_Utils::get_debug_config_path();

        if (!$config_file) {
            return '';
        }

        // Check if we need to refresh cache
        $now = time();
        $cache_expired = ($now - self::$config_cache_time) > self::CONFIG_CACHE_DURATION;

        if ($bypass_cache || self::$config_cache === null || $cache_expired) {
            self::$config_cache = file_exists($config_file) ? file_get_contents($config_file) : '';
            self::$config_cache_time = $now;
        }

        return self::$config_cache ?: '';
    }

    /**
     * Clear config cache 
     */
    private function clear_config_cache(): void {
        self::$config_cache = null;
        self::$config_cache_time = 0;
    }

    /**
     * Get multiple options with caching 
     *
     * @param array $option_names Array of option names (without prefix)
     * @param string $prefix Option prefix (default: 'debug_toolkit_')
     * @return array
     */
    private function get_cached_options(array $option_names, string $prefix = 'debug_toolkit_'): array {
        $cache_key = md5($prefix . implode(',', $option_names));

        if (!isset(self::$options_cache[$cache_key])) {
            $options = [];
            foreach ($option_names as $name) {
                $full_name = $prefix . $name;
                $options[$name] = get_option($full_name, false);
            }
            self::$options_cache[$cache_key] = $options;
        }

        return self::$options_cache[$cache_key];
    }

    /**
     * Clear options cache
     */
    private function clear_options_cache(): void {
        self::$options_cache = [];
    }

    /**
     * Get the warning from the last update_settings() call, if any
     *
     * @return string|null Warning message, or null if no warning
     */
    public function get_last_config_warning(): ?string {
        return $this->last_config_warning;
    }

    /**
     * Get current debug settings
     *
     * @return array
     */
    public function get_settings(): array {
        return Error_Handler::execute_with_error_handling(
            function() {

                $original_error_reporting = error_reporting();
                $original_display_errors = ini_get('display_errors');
                error_reporting(0);
                ini_set('display_errors', 0);

                // Read from actual wp-config.php file using cached content
                $config_content = $this->get_cached_config_content();

                // Batch option reads 
                $option_names = ['enhanced_query_logging', 'custom_config_path', 'custom_log_path', 'custom_config_path_override', 'custom_log_path_override', 'use_custom_paths'];
                $cached_options = $this->get_cached_options($option_names);

                $data = [
                    'debug_enabled' => $this->is_constant_explicitly_defined('WP_DEBUG', $config_content),
                    'debug_display' => $this->is_constant_explicitly_defined('WP_DEBUG_DISPLAY', $config_content),
                    'debug_log' => $this->is_constant_explicitly_defined('WP_DEBUG_LOG', $config_content),
                    'savequeries' => $this->is_constant_explicitly_defined('SAVEQUERIES', $config_content),
                    'enhanced_query_logging' => (bool) $cached_options['enhanced_query_logging'],
                    'config_path' => ($config_file = Filesystem_Utils::get_debug_config_path()),
                    'config_writable' => $config_file ? is_writable($config_file) : false,
                    'log_path' => Filesystem_Utils::get_debug_log_path(),
                    'config_source' => defined('DBTK_CONFIG_PATH') ? 'constant' : (Filesystem_Utils::is_gridpane() ? 'gridpane' : 'auto'),
                    'log_source' => defined('DBTK_LOG_PATH') ? 'constant' : (Filesystem_Utils::is_gridpane() ? 'gridpane' : 'auto'),
                    'custom_config_path' => $cached_options['custom_config_path'] ?: '',
                    'custom_log_path' => $cached_options['custom_log_path'] ?: '',
                    'custom_config_path_override' => (bool) $cached_options['custom_config_path_override'],
                    'custom_log_path_override' => (bool) $cached_options['custom_log_path_override'],
                    'use_custom_paths' => (bool) $cached_options['use_custom_paths'],
                ];

                error_reporting($original_error_reporting);
                ini_set('display_errors', $original_display_errors);

                // Add db.php deployment status
                $data['db_dropin_status'] = $this->get_db_dropin_status();

                return $data;
            },
            'Get Debug Settings'
        );
    }

    /**
     * Update debug settings in wp-config.php
     *
     * @param array $settings Settings to update
     * @return bool
     * @throws \Exception
     */
    public function update_settings(array $settings): bool {
        return Error_Handler::execute_with_error_handling(
            function() use ($settings) {
                if (!is_array($settings)) {
                    throw new \Exception(__('Settings must be provided as an array.', 'wpdebugtoolkit'));
                }

                if (empty($settings)) {
                    throw new \Exception(__('No settings provided.', 'wpdebugtoolkit'));
                }

                $validation_rules = [
                    'debug_enabled' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('WP_DEBUG setting', 'wpdebugtoolkit')
                    ],
                    'debug_display' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('WP_DEBUG_DISPLAY setting', 'wpdebugtoolkit')
                    ],
                    'debug_log' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('WP_DEBUG_LOG setting', 'wpdebugtoolkit')
                    ],
                    'savequeries' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('SAVEQUERIES setting', 'wpdebugtoolkit')
                    ],
                    'enhanced_query_logging' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Enhanced query logging with db.php drop-in (provides detailed component detection)', 'wpdebugtoolkit')
                    ],
                    'custom_config_path' => [
                        'type' => 'string',
                        'required' => false,
                        'description' => __('Custom wp-config.php file path', 'wpdebugtoolkit')
                    ],
                    'custom_log_path' => [
                        'type' => 'string',
                        'required' => false,
                        'description' => __('Custom debug.log file path', 'wpdebugtoolkit')
                    ],
                    'custom_config_path_override' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Confirm custom config path override', 'wpdebugtoolkit')
                    ],
                    'custom_log_path_override' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Confirm custom log path override', 'wpdebugtoolkit')
                    ],
                    'use_custom_paths' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Whether to use custom paths', 'wpdebugtoolkit')
                    ]
                ];

                $allowed_settings = array_keys($validation_rules);
                $invalid_settings = array_diff(array_keys($settings), $allowed_settings);
                if (!empty($invalid_settings)) {
                    throw new \Exception(
                        sprintf(
                            __('Invalid settings provided: %s. Allowed settings are: %s', 'wpdebugtoolkit'),
                            implode(', ', $invalid_settings),
                            implode(', ', $allowed_settings)
                        )
                    );
                }

                $validated_settings = [];
                foreach ($settings as $key => $value) {
                    $rule = $validation_rules[$key];
                    
                    if ($rule['type'] === 'boolean') {
                        $validated_settings[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                    } else {
                        $validated_settings[$key] = $value;
                    }
                }

                $custom_log_override_requested = isset($validated_settings['custom_log_path_override']) ? (bool) $validated_settings['custom_log_path_override'] : false;
                $custom_config_override_requested = isset($validated_settings['custom_config_path_override']) ? (bool) $validated_settings['custom_config_path_override'] : false;

                if (!empty($validated_settings['custom_log_path'])) {
                    $normalized_log_path = Filesystem_Utils::normalize_path($validated_settings['custom_log_path']);
                    $strict_allowed = Filesystem_Utils::is_allowed_log_path($normalized_log_path, false);

                    if (!$strict_allowed && !$custom_log_override_requested) {
                        throw new \Exception(__('Custom log path is outside allowed directories. Confirm the override to continue.', 'wpdebugtoolkit'));
                    }

                    $validated_settings['custom_log_path'] = $normalized_log_path;
                    $validated_settings['custom_log_path_override'] = $strict_allowed ? false : $custom_log_override_requested;
                } else {
                    $validated_settings['custom_log_path_override'] = false;
                }

                if (!empty($validated_settings['custom_config_path'])) {
                    $validated_settings['custom_config_path'] = Filesystem_Utils::normalize_path($validated_settings['custom_config_path']);
                    $validated_settings['custom_config_path_override'] = $custom_config_override_requested;
                } else {
                    $validated_settings['custom_config_path_override'] = false;
                }

                if (isset($validated_settings['debug_enabled']) && $validated_settings['debug_enabled'] === false) {
                    if ((isset($validated_settings['debug_display']) && $validated_settings['debug_display'] === true) ||
                        (isset($validated_settings['debug_log']) && $validated_settings['debug_log'] === true)) {
                        Error_Handler::log(
                            __('Warning: Enabling debug display or logging while WP_DEBUG is disabled may not work as expected.', 'wpdebugtoolkit'),
                            'Debug Settings Validation'
                        );
                    }
                }

                // Option-based settings (always succeed, use database)
                $option_settings = [
                    'custom_config_path',
                    'custom_log_path',
                    'custom_config_path_override',
                    'custom_log_path_override',
                    'use_custom_paths',
                    'enhanced_query_logging'
                ];
                $option_changed = false;
                foreach ($option_settings as $setting) {
                    if (isset($validated_settings[$setting])) {
                        $option_name = 'debug_toolkit_' . $setting;
                        update_option($option_name, $validated_settings[$setting]);
                        $option_changed = true;
                    }
                }

                if ($option_changed) {
                    $this->clear_options_cache();
                }

                // Regenerate viewer config if options changed and viewer is installed
                if ($option_changed) {
                    $viewer_manager = Core::get_service('viewer_manager');
                    if ($viewer_manager && $viewer_manager->is_installed()) {
                        try {
                            $viewer_manager->regenerate_config();
                        } catch (\Exception $e) {
                            Error_Handler::log_exception($e, 'Viewer Config Regeneration');
                        }
                    }
                }

                // Handle db.php deployment based on enhanced_query_logging setting
                if (isset($validated_settings['enhanced_query_logging'])) {
                    if ($validated_settings['enhanced_query_logging']) {
                        $this->deploy_db_dropin();
                    } else {
                        $this->remove_db_dropin();
                    }

                    $this->sync_enhanced_query_logging_to_file($validated_settings['enhanced_query_logging']);
                }

                // Config-dependent settings (may be skipped if not writable) 
                $constant_map = [
                    'debug_enabled' => 'WP_DEBUG',
                    'debug_display' => 'WP_DEBUG_DISPLAY',
                    'debug_log' => 'WP_DEBUG_LOG',
                    'savequeries' => 'SAVEQUERIES'
                ];

                $config_settings_requested = array_intersect_key($validated_settings, $constant_map);

                if (empty($config_settings_requested)) {
                    $this->clear_config_cache();
                    return true;
                }

                $config_file = Filesystem_Utils::get_debug_config_path();
                $this->last_config_warning = null;

                if (!$config_file || !file_exists($config_file)) {
                    $this->last_config_warning = __('Configuration file not found. Database settings were saved, but wp-config.php constants were not updated.', 'wpdebugtoolkit');
                    Error_Handler::log($this->last_config_warning, 'Update Debug Settings', 'warning');
                    $this->clear_config_cache();
                    return true;
                }

                // Temporarily elevate permissions if needed, restore in finally block
                $needs_perm_restore = false;
                $original_perms = null;

                if (!is_writable($config_file)) {
                    $original_perms = fileperms($config_file) & 0777;
                    @chmod($config_file, Constants::DBTK_FILE_PERMISSIONS['FILE']);
                    clearstatcache(true, $config_file);

                    if (!is_writable($config_file)) {
                        @chmod($config_file, $original_perms);
                        clearstatcache(true, $config_file);
                        $file_name = basename($config_file);
                        $perms = substr(sprintf('%o', $original_perms), -4);
                        $this->last_config_warning = sprintf(
                            /* translators: 1: file name, 2: file permissions */
                            __('%1$s is not writable (permissions: %2$s) and cannot be temporarily elevated. Database settings were saved, but wp-config.php constants were not updated. You may need to configure debug constants manually through your hosting control panel.', 'wpdebugtoolkit'),
                            $file_name,
                            $perms
                        );
                        Error_Handler::log($this->last_config_warning, 'Update Debug Settings', 'warning');
                        $this->clear_config_cache();
                        return true;
                    }

                    $needs_perm_restore = true;
                }

                // Config IS writable — proceed with backup + atomic write
                try {
                $backup_file = Filesystem_Utils::get_config_backup_path( $config_file );
                if (!file_exists($backup_file)) {
                    Error_Handler::fs_operation(
                        function() use ($config_file, $backup_file) {
                            if (!is_readable($config_file)) {
                                return false;
                            }
                            return copy($config_file, $backup_file);
                        },
                        sprintf(__('Failed to create backup of %s before modifying debug settings.', 'wpdebugtoolkit'), basename($config_file)),
                        true
                    );
                }

                $config_content = Error_Handler::fs_operation(
                    function() use ($config_file) {
                        return file_get_contents($config_file);
                    },
                    __('Failed to read wp-config.php file content.', 'wpdebugtoolkit')
                );

                foreach ($config_settings_requested as $setting => $value) {
                    $constant = $constant_map[$setting];
                    $config_content = $this->update_config_constant(
                        $constant,
                        $value,
                        $config_content
                    );
                }

                try {
                    $result = Error_Handler::fs_operation(
                        function() use ($config_file, $config_content) {
                            $lock_file = $config_file . '.lock';
                            $lock_handle = fopen($lock_file, 'c');

                            if (!$lock_handle) {
                                throw new \Exception(__('Could not create lock file for wp-config.php.', 'wpdebugtoolkit'));
                            }

                            $lock_acquired = false;
                            $attempts = 0;

                            while (!$lock_acquired && $attempts < self::LOCK_MAX_ATTEMPTS) {
                                if (flock($lock_handle, LOCK_EX | LOCK_NB)) {
                                    $lock_acquired = true;
                                } else {
                                    $attempts++;
                                    usleep(self::LOCK_RETRY_DELAY_MICROSECONDS);
                                }
                            }

                            if (!$lock_acquired) {
                                fclose($lock_handle);
                                @unlink($lock_file);
                                throw new \Exception(__('Could not acquire lock for wp-config.php. Another process may be modifying it.', 'wpdebugtoolkit'));
                            }

                            try {
                                $temp_file = $config_file . '.tmp';
                                $write_result = file_put_contents($temp_file, $config_content, LOCK_EX);

                                if ($write_result === false) {
                                    throw new \Exception(__('Failed to write temporary config file.', 'wpdebugtoolkit'));
                                }

                                $written_content = file_get_contents($temp_file);
                                if ($written_content !== $config_content) {
                                    @unlink($temp_file);
                                    throw new \Exception(__('Written config file content does not match expected content.', 'wpdebugtoolkit'));
                                }

                                try {
                                    $content = file_get_contents($temp_file);
                                    if ($content !== false) {
                                        $tokens = @token_get_all($content);
                                        $syntax_valid = ($tokens !== false && !empty($tokens));

                                        if ($syntax_valid) {
                                            $php_open_count = 0;
                                            foreach ($tokens as $token) {
                                                if (is_array($token) && $token[0] === T_OPEN_TAG) {
                                                    $php_open_count++;
                                                }
                                            }
                                            $syntax_valid = ($php_open_count > 0);
                                        }

                                        if (!$syntax_valid) {
                                            @unlink($temp_file);
                                            throw new \Exception(__('Generated wp-config.php appears to have syntax issues. Changes not applied.', 'wpdebugtoolkit'));
                                        }
                                    }
                                } catch (\Exception $e) {
                                    Error_Handler::log('PHP syntax validation error: ' . $e->getMessage(), 'Config Update');
                                }

                                if (!rename($temp_file, $config_file)) {
                                    @unlink($temp_file);
                                    throw new \Exception(__('Failed to apply changes to wp-config.php.', 'wpdebugtoolkit'));
                                }

                                return true;

                            } finally {

                                flock($lock_handle, LOCK_UN);
                                fclose($lock_handle);
                                @unlink($lock_file);
                            }
                        },
                        __('Failed to write to wp-config.php. Please check file permissions.', 'wpdebugtoolkit')
                    );

                    if ($result) {
                        $this->clear_config_cache();
                        delete_transient(Constants::DBTK_CACHE_KEYS['HEALTH_CHECK']);
                        return true;
                    }

                    throw new \Exception(__('Failed to update wp-config.php with atomic write operation.', 'wpdebugtoolkit'));
                }
                catch (\Exception $atomic_error) {
                    Error_Handler::log_exception($atomic_error, 'Atomic Write Operation');

                    Error_Handler::log('Attempting direct write fallback for wp-config.php...', 'Config Update');

                    $direct_result = Error_Handler::fs_operation(
                        function() use ($config_file, $config_content) {
                            return file_put_contents($config_file, $config_content, LOCK_EX);
                        },
                        __('Failed to write directly to wp-config.php. Please check file permissions.', 'wpdebugtoolkit')
                    );

                    if ($direct_result !== false) {
                        $this->clear_config_cache();
                        delete_transient(Constants::DBTK_CACHE_KEYS['HEALTH_CHECK']);
                        Error_Handler::log('Direct write fallback succeeded', 'Config Update');
                        return true;
                    }

                    throw new \Exception(__('All attempts to write to wp-config.php failed.', 'wpdebugtoolkit'));
                }

                } finally {
                    // Restore original permissions if we elevated them
                    if ($needs_perm_restore && $original_perms !== null) {
                        @chmod($config_file, $original_perms);
                        clearstatcache(true, $config_file);
                    }
                }
            },
            'Update Debug Settings'
        );
    }

    /**
     * Non-destructive test of config file writability.
     *
     * Tests whether the config file is writable directly or via temporary
     * permission elevation. Does NOT permanently change any permissions.
     *
     * @return array{success: bool, message: string, result?: array}
     */
    public function test_config_writability(): array {
        try {
            $config_file = Filesystem_Utils::get_debug_config_path();

            if (!$config_file || !file_exists($config_file)) {
                return [
                    'success' => false,
                    'message' => __('Configuration file not found', 'wpdebugtoolkit'),
                ];
            }

            $current_perms = fileperms($config_file) & 0777;
            $file_name = basename($config_file);

            if (is_writable($config_file)) {
                return [
                    'success' => true,
                    'message' => sprintf(
                        __('%s is writable (%04o). Settings changes will work.', 'wpdebugtoolkit'),
                        $file_name,
                        $current_perms
                    ),
                    'result' => [
                        'file' => $file_name,
                        'permissions' => sprintf('%04o', $current_perms),
                        'writable' => true,
                        'elevation_needed' => false,
                    ],
                ];
            }

            // Test temporary elevation — always restore afterward
            @chmod($config_file, Constants::DBTK_FILE_PERMISSIONS['FILE']);
            clearstatcache(true, $config_file);
            $can_elevate = is_writable($config_file);

            @chmod($config_file, $current_perms);
            clearstatcache(true, $config_file);

            if ($can_elevate) {
                return [
                    'success' => true,
                    'message' => sprintf(
                        __('%s can be temporarily elevated for writes. Settings changes will work.', 'wpdebugtoolkit'),
                        $file_name
                    ),
                    'result' => [
                        'file' => $file_name,
                        'permissions' => sprintf('%04o', $current_perms),
                        'writable' => false,
                        'elevation_needed' => true,
                    ],
                ];
            }

            return [
                'success' => false,
                'message' => sprintf(
                    __('Cannot make %s writable (permissions: %04o). The file may be owned by a different user. Contact your hosting provider.', 'wpdebugtoolkit'),
                    $file_name,
                    $current_perms
                ),
                'result' => [
                    'file' => $file_name,
                    'permissions' => sprintf('%04o', $current_perms),
                    'writable' => false,
                    'elevation_needed' => true,
                ],
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Config Writability Test');
            return [
                'success' => false,
                'message' => __('Error testing config writability', 'wpdebugtoolkit'),
            ];
        }
    }

    /**
     * Update memory limit in wp-config.php
     *
     * @param string $memory_limit Memory limit value (e.g., '256M', '512M', '1G')
     * @return bool True on success
     * @throws \Exception
     */
    public function update_memory_limit(string $memory_limit): bool {
        return Error_Handler::execute_with_error_handling(
            function() use ($memory_limit) {
                // Validate format
                if (!preg_match('/^\d+(M|G|K)$/i', $memory_limit)) {
                    throw new \Exception(__('Invalid memory limit format. Use format like "256M" or "1G".', 'wpdebugtoolkit'));
                }

                $config_file = Filesystem_Utils::get_debug_config_path();

                if (!$config_file || !file_exists($config_file)) {
                    throw new \Exception(__('Configuration file not found.', 'wpdebugtoolkit'));
                }

                // Temporarily elevate permissions if needed, restore in finally block
                $needs_perm_restore = false;
                $original_perms = null;

                if (!is_writable($config_file)) {
                    $original_perms = fileperms($config_file) & 0777;
                    @chmod($config_file, Constants::DBTK_FILE_PERMISSIONS['FILE']);
                    clearstatcache(true, $config_file);

                    if (!is_writable($config_file)) {
                        @chmod($config_file, $original_perms);
                        clearstatcache(true, $config_file);
                        throw new \Exception(
                            sprintf(
                                __('%s is not writable (permissions: %04o) and cannot be temporarily elevated. Contact your hosting provider.', 'wpdebugtoolkit'),
                                basename($config_file),
                                $original_perms
                            )
                        );
                    }

                    $needs_perm_restore = true;
                }

                try {

                // Create backup before making changes
                $backup_file = Filesystem_Utils::get_config_backup_path( $config_file );
                if (!file_exists($backup_file)) {
                    Error_Handler::fs_operation(
                        function() use ($config_file, $backup_file) {
                            if (!is_readable($config_file)) {
                                return false;
                            }
                            return copy($config_file, $backup_file);
                        },
                        sprintf(__('Failed to create backup of %s before modifying memory limit.', 'wpdebugtoolkit'), basename($config_file)),
                        true
                    );
                }

                $config_content = file_get_contents($config_file);

                // Update WP_MEMORY_LIMIT constant
                $config_content = $this->update_config_constant('WP_MEMORY_LIMIT', $memory_limit, $config_content);

                // Write back to file
                $result = Error_Handler::fs_operation(
                    function() use ($config_file, $config_content) {
                        $lock_file = $config_file . '.lock';
                        $lock_handle = fopen($lock_file, 'c');

                        if (!$lock_handle) {
                            throw new \Exception(__('Could not create lock file.', 'wpdebugtoolkit'));
                        }

                        $lock_acquired = false;
                        $attempts = 0;

                        while (!$lock_acquired && $attempts < self::LOCK_MAX_ATTEMPTS) {
                            if (flock($lock_handle, LOCK_EX | LOCK_NB)) {
                                $lock_acquired = true;
                            } else {
                                $attempts++;
                                usleep(self::LOCK_RETRY_DELAY_MICROSECONDS);
                            }
                        }

                        if (!$lock_acquired) {
                            fclose($lock_handle);
                            @unlink($lock_file);
                            throw new \Exception(__('Could not acquire lock for wp-config.php.', 'wpdebugtoolkit'));
                        }

                        try {
                            $temp_file = $config_file . '.tmp';

                            // Verify write succeeded
                            $write_result = file_put_contents($temp_file, $config_content, LOCK_EX);
                            if ($write_result === false) {
                                throw new \Exception(__('Failed to write temporary config file.', 'wpdebugtoolkit'));
                            }

                            // Verify written content matches expected
                            $written_content = file_get_contents($temp_file);
                            if ($written_content !== $config_content) {
                                @unlink($temp_file);
                                throw new \Exception(__('Written config file content does not match expected content.', 'wpdebugtoolkit'));
                            }

                            // Validate PHP syntax
                            try {
                                $content = file_get_contents($temp_file);
                                if ($content !== false) {
                                    $tokens = @token_get_all($content);
                                    $syntax_valid = ($tokens !== false && !empty($tokens));

                                    if ($syntax_valid) {
                                        $php_open_count = 0;
                                        foreach ($tokens as $token) {
                                            if (is_array($token) && $token[0] === T_OPEN_TAG) {
                                                $php_open_count++;
                                            }
                                        }
                                        $syntax_valid = ($php_open_count > 0);
                                    }

                                    if (!$syntax_valid) {
                                        @unlink($temp_file);
                                        throw new \Exception(__('Generated wp-config.php appears to have syntax issues. Changes not applied.', 'wpdebugtoolkit'));
                                    }
                                }
                            } catch (\Exception $e) {
                                @unlink($temp_file);
                                throw $e;
                            }

                            // Atomic rename
                            if (!rename($temp_file, $config_file)) {
                                @unlink($temp_file);
                                throw new \Exception(__('Failed to update wp-config.php.', 'wpdebugtoolkit'));
                            }

                            flock($lock_handle, LOCK_UN);
                            fclose($lock_handle);
                            @unlink($lock_file);

                            $this->clear_config_cache();

                            return true;
                        } catch (\Exception $e) {
                            flock($lock_handle, LOCK_UN);
                            fclose($lock_handle);
                            @unlink($lock_file);
                            throw $e;
                        }
                    },
                    'Update Memory Limit'
                );

                return $result;

                } finally {
                    // Restore original permissions if we elevated them
                    if ($needs_perm_restore && $original_perms !== null) {
                        @chmod($config_file, $original_perms);
                        clearstatcache(true, $config_file);
                    }
                }
            },
            'Update Memory Limit'
        );
    }

    /**
     * Update wp-config.php constants
     *
     * @param string $constant
     * @param mixed $value Boolean for debug constants, string for memory limits
     * @param string $content
     *
     * @return null|string
     *
     * @throws \Exception
     */
    private function update_config_constant(string $constant, $value, string $content): ?string {
        $allowed_constants = ['WP_DEBUG', 'WP_DEBUG_DISPLAY', 'WP_DEBUG_LOG', 'SAVEQUERIES', 'WP_MEMORY_LIMIT', 'WP_MAX_MEMORY_LIMIT'];
        if (!in_array($constant, $allowed_constants, true)) {
            throw new \Exception(sprintf(
                __('Invalid constant name: %s. Allowed constants are: %s', 'wpdebugtoolkit'),
                $constant,
                implode(', ', $allowed_constants)
            ));
        }

        // Memory constants accept string values
        $memory_constants = ['WP_MEMORY_LIMIT', 'WP_MAX_MEMORY_LIMIT'];
        if (in_array($constant, $memory_constants, true)) {
            // Validate memory limit format (e.g., '256M', '1G')
            if (!is_string($value) || !preg_match('/^\d+(M|G|K)$/i', $value)) {
                throw new \Exception(sprintf(
                    __('Invalid value for %s. Must be a string like "256M" or "1G".', 'wpdebugtoolkit'),
                    $constant
                ));
            }
            $value_string = $value; // Will be quoted by sanitize_constant_value
        } else {
            // Debug constants are boolean
            $is_boolean_value = is_bool($value);
            if (!$is_boolean_value) {
                if ($value === 'true' || $value === '1' || $value === 1) {
                    $value = true;
                } elseif ($value === 'false' || $value === '0' || $value === 0) {
                    $value = false;
                } else {
                    throw new \Exception(sprintf(
                        __('Invalid value for constant %s. Only boolean values are supported.', 'wpdebugtoolkit'),
                        $constant
                    ));
                }
            }
            $value_string = $value ? 'true' : 'false';
        }

        $this->store_constant_original_value($constant);
        $this->track_constant_change($constant, $value);

        $updated_content = $this->replace_existing_constant($constant, $value_string, $content);
        if ($updated_content !== $content) {
            return $updated_content;
        }

        return $this->add_new_constant($constant, $value_string, $content);
    }

    /**
     * Store original value of a constant
     *
     * @param string $constant
     */
    private function store_constant_original_value(string $constant): void {
        if (!get_option('debug_toolkit_' . strtolower($constant) . '_original', false)) {
            if (defined($constant)) {
                update_option('debug_toolkit_' . strtolower($constant) . '_original', constant($constant));
            }
        }
    }

    /**
     * Track constant change
     *
     * @param string $constant
     * @param mixed $value
     */
    private function track_constant_change(string $constant, $value): void {
        update_option('debug_toolkit_' . str_replace('wp_', '', strtolower($constant)), $value);
    }

    /**
     * Try to find and replace an existing constant
     *
     * @param string $constant
     * @param string $value_string
     * @param string $content
     *
     * @return null|string
     */
    private function replace_existing_constant(string $constant, string $value_string, string $content): ?string {
        $patterns = $this->get_constant_patterns($constant);

        $sanitized_constant = $this->sanitize_constant_name($constant);
        $sanitized_value = $this->sanitize_constant_value($value_string);

        $replacement = sprintf("define('%s', %s);", $sanitized_constant, $sanitized_value);
        $found_and_replaced = false;
        $updated_content = $content;

        // First, replace the first occurrence we find (prioritize wrapped, then active, then commented)
        if (preg_match($patterns['wrapped'], $updated_content)) {
            $wrapped_replacement = sprintf(
                "if ( ! defined( '%s' ) ) {\n    define( '%s', %s );\n}",
                $sanitized_constant,
                $sanitized_constant,
                $sanitized_value
            );

            $updated_content = preg_replace(
                $patterns['wrapped'],
                $wrapped_replacement,
                $updated_content,
                1
            );
            $found_and_replaced = true;
        } elseif (preg_match($patterns['active'], $updated_content, $matches)) {
            $full_match = $matches[0];

            $whitespace = '';
            if (preg_match('/^(\s+)/', $full_match, $ws_match)) {
                $whitespace = $ws_match[1];
            }

            $formatted_replacement = $whitespace . $replacement;

            $updated_content = preg_replace(
                $patterns['active'],
                $formatted_replacement,
                $updated_content,
                1
            );
            $found_and_replaced = true;
        } else {
            foreach (['commented_double', 'commented_hash'] as $type) {
                if (preg_match($patterns[$type], $updated_content, $matches)) {
                    $full_match = $matches[0];

                    $whitespace = '';
                    if (preg_match('/^(\s+)/', $full_match, $ws_match)) {
                        $whitespace = $ws_match[1];
                    }

                    $formatted_replacement = $whitespace . $replacement;

                    $updated_content = preg_replace(
                        $patterns[$type],
                        $formatted_replacement,
                        $updated_content,
                        1
                    );
                    $found_and_replaced = true;
                    break;
                }
            }
        }

        // Now remove ALL remaining duplicate occurrences (wrapped, active, or commented)
        if ($found_and_replaced) {
            $updated_content = $this->remove_duplicate_constants($constant, $updated_content);
        }

        return $found_and_replaced ? $updated_content : $content;
    }

    /**
     * Remove all duplicate occurrences of a constant, keeping only the first one
     *
     * @param string $constant
     * @param string $content
     * @return string
     */
    private function remove_duplicate_constants(string $constant, string $content): string {
        $patterns = $this->get_constant_patterns($constant);
        $first_found = false;

        // Process wrapped patterns - remove all after the first
        $content = preg_replace_callback(
            $patterns['wrapped'],
            function($match) use (&$first_found) {
                if (!$first_found) {
                    $first_found = true;
                    return $match[0]; // Keep the first one
                }
                return ''; // Remove subsequent ones
            },
            $content
        );

        // Also remove any empty wrapped blocks (if ( ! defined(...) ) { } with no define inside)
        $empty_wrapped_pattern = "/if\s*\(\s*!\s*defined\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*\)\s*\)\s*{\s*}/s";
        $content = preg_replace($empty_wrapped_pattern, '', $content);

        // Pattern for standalone defines (not indented, i.e., at column 0)
        $standalone_active_pattern = "/^define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*(.*?)\s*\)\s*;/m";

        if ($first_found) {
            $content = preg_replace($standalone_active_pattern, '', $content);
        } else {
            // No wrapped patterns found
            // Keep only the first one
            $active_first_found = false;
            $content = preg_replace_callback(
                $patterns['active'],
                function($match) use (&$active_first_found) {
                    if (!$active_first_found) {
                        $active_first_found = true;
                        return $match[0];
                    }
                    return '';
                },
                $content
            );
        }

        // Remove ALL commented versions (they shouldn't coexist with active ones)
        $content = preg_replace($patterns['commented_double'], '', $content);
        $content = preg_replace($patterns['commented_hash'], '', $content);

        // Clean up extra blank lines that might result from removals
        $content = preg_replace("/\n{3,}/", "\n\n", $content);

        return $content;
    }

    /**
     * Get regex patterns
     *
     * @param string $constant
     * @return array
     */
    private function get_constant_patterns(string $constant): array {
        return [
            'active' => "/^(\s*)define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*(.*?)\s*\)\s*;/m",
            'commented_double' => "/^(\s*)\/\/\s*define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*(.*?)\s*\)\s*;/m",
            'commented_hash' => "/^(\s*)#\s*define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*(.*?)\s*\)\s*;/m",
            'wrapped' => "/if\s*\(\s*!\s*defined\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*\)\s*\)\s*{\s*define\s*\(\s*['\"]" . preg_quote($constant, '/') . "['\"]\s*,\s*(.*?)\s*\)\s*;\s*}/s"
        ];
    }

    /**
     * Add new constant (if it doesn't exist)
     *
     * @param string $constant
     * @param string $value_string
     * @param string $content
     * @return string
     */
    private function add_new_constant(string $constant, string $value_string, string $content): string {
        $insertion_markers = [
            "/* That's all",
            "/* That's It. Pencils down",
            "require_once(ABSPATH . 'wp-settings.php');",
            "require_once ABSPATH . 'wp-settings.php';",
            "?>"
        ];
        
        $sanitized_constant = $this->sanitize_constant_name($constant);
        $sanitized_value = $this->sanitize_constant_value($value_string);
        
        $uses_wrapped_format = false;
        if (preg_match('/if\s*\(\s*!\s*defined\s*\(\s*[\'"]WP_DEBUG[\'"]|[\'"]WP_DEBUG_LOG[\'"]|[\'"]WP_DEBUG_DISPLAY[\'"]|[\'"]SAVEQUERIES[\'"]\s*\)\s*\)/s', $content)) {
            $uses_wrapped_format = true;
        }
        
        if (Filesystem_Utils::is_gridpane() || $uses_wrapped_format) {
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
     *
     * @param string $constant
     * @return string
     */
    private function sanitize_constant_name(string $constant): string {
        $sanitized = preg_replace('/[^a-zA-Z0-9_]/', '', $constant);
        
        $allowed_constants = ['WP_DEBUG', 'WP_DEBUG_DISPLAY', 'WP_DEBUG_LOG', 'SAVEQUERIES', 'WP_MEMORY_LIMIT', 'WP_MAX_MEMORY_LIMIT'];
        if (!in_array($sanitized, $allowed_constants, true)) {
            $sanitized = 'WP_DEBUG';
            Error_Handler::log(
                sprintf(__('Invalid constant name sanitized: %s', 'wpdebugtoolkit'), $constant),
                'Config Sanitization'
            );
        }
        
        return $sanitized;
    }
    
    /**
     * Sanitize constant value
     *
     * @param string $value
     * @return string
     */
    private function sanitize_constant_value(string $value): string {
        $trimmed = trim($value);
        $lower_value = strtolower($trimmed);

        // Handle booleans
        if ($lower_value === 'true') {
            return 'true';
        } else if ($lower_value === 'false') {
            return 'false';
        }

        // Handle quoted strings (e.g., '256M', "512M")
        // Already quoted - return as-is
        if ((substr($trimmed, 0, 1) === "'" && substr($trimmed, -1) === "'") ||
            (substr($trimmed, 0, 1) === '"' && substr($trimmed, -1) === '"')) {
            return $trimmed;
        }

        // Unquoted string - add single quotes and sanitize
        // For memory limits: validate format (number + M/G/K)
        if (preg_match('/^\d+(M|G|K)$/i', $trimmed)) {
            return "'" . $trimmed . "'";
        }

        Error_Handler::log(
            sprintf(__('Invalid constant value sanitized: %s', 'wpdebugtoolkit'), $value),
            'Config Sanitization'
        );

        return 'false';
    }

    /**
     * Check if a constant is explicitly defined in wp-config.php file
     *
     * @param string $constant Constant name
     * @param string $config_content wp-config.php content
     * @return bool True if explicitly defined with true value
     */
    private function is_constant_explicitly_defined(string $constant, string $config_content): bool {
        if (empty($config_content)) {
            return false;
        }
        
        $patterns = $this->get_constant_patterns($constant);
        
        // Check active pattern first
        if (preg_match($patterns['active'], $config_content, $matches)) {
            $value = isset($matches[2]) ? trim($matches[2]) : '';
            return in_array(strtolower($value), ['true', '1'], true);
        }
        
        // Check wrapped pattern
        if (preg_match($patterns['wrapped'], $config_content, $matches)) {
            $value = isset($matches[1]) ? trim($matches[1]) : '';
            return in_array(strtolower($value), ['true', '1'], true);
        }
        
        return false;
    }

    /**
     * Get debug log path
     *
     * @return null|string
     */
    public function get_log_path(): ?string {
        return Filesystem_Utils::get_debug_log_path();
    }

    /**
     * Check if debug log exists and is writable
     *
     * @return array
     */
    public function check_log_file(): array {
        $log_status = Filesystem_Utils::check_debug_log_file(false);
        
        return [
            'exists' => $log_status['exists'],
            'writable' => $log_status['writable'],
            'message' => $log_status['exists'] 
                ? ($log_status['writable'] 
                    ? __('Debug log file is writable.', 'wpdebugtoolkit')
                    : __('Debug log file exists but is not writable.', 'wpdebugtoolkit'))
                : __('Debug log file does not exist.', 'wpdebugtoolkit'),
        ];
    }

    /**
     * Clear debug log file
     *
     * @return bool
     * @throws \Exception
     */
    public function clear_log(): bool {
        $log_path = $this->get_log_path();

        Filesystem_Utils::ensure_file_exists_and_writable($log_path);

        $result = Error_Handler::fs_operation(
            function() use ($log_path) {
                return file_put_contents($log_path, '');
            },
            __('Failed to clear debug log file.', 'wpdebugtoolkit')
        );

        return $result !== false;
    }

    /**
     * Deploy our super awesome db.php drop-in for enhanced query logging
     *
     * @return bool
     * @throws \Exception
     */
    private function deploy_db_dropin(): bool {
        return Error_Handler::execute_with_error_handling(
            function() {
                $db_file = WP_CONTENT_DIR . '/db.php';
                $template_file = __DIR__ . '/../../templates/db.php';
                
                // Check if template exists
                if (!file_exists($template_file)) {
                    throw new \Exception(__('WP Debug Toolkit db.php template not found.', 'wpdebugtoolkit'));
                }
                
                // Check if db.php already exists and is not ours
                if (file_exists($db_file)) {
                    $existing_content = file_get_contents($db_file);
                    if ($existing_content && strpos($existing_content, 'WP Debug Toolkit Database Drop-in') === false) {
                        // Existing db.php from another plugin - don't overwrite
                        Error_Handler::log(
                            sprintf(__('db.php already exists and appears to be from another plugin. Skipping deployment.', 'wpdebugtoolkit')),
                            'DB Drop-in Deployment'
                        );
                        return false;
                    }
                }
                
                // Copy our template to wp-content/db.php
                $result = Error_Handler::fs_operation(
                    function() use ($template_file, $db_file) {
                        return copy($template_file, $db_file);
                    },
                    __('Failed to deploy db.php drop-in file.', 'wpdebugtoolkit')
                );
                
                if ($result) {
                    Error_Handler::log(
                        __('WP Debug Toolkit db.php drop-in deployed successfully.', 'wpdebugtoolkit'),
                        'DB Drop-in Deployment'
                    );
                }
                
                return $result;
            },
            'Deploy DB Drop-in'
        );
    }

    /**
     * Sync enhanced query logging setting to file-based options 
     *
     * @param bool $enabled Whether enhanced query logging is enabled
     * @return void
     */
    private function sync_enhanced_query_logging_to_file(bool $enabled): void {
        try {
            $wp_content_dir = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : ABSPATH . 'wp-content';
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
            $options['debug_toolkit_enhanced_query_logging'] = $enabled;
            
            // Save options back to file
            $content = "<?php\n// Debug Toolkit Options\nreturn " . var_export($options, true) . ";\n";
            
            Error_Handler::fs_operation(
                function() use ($options_file, $content) {
                    return file_put_contents($options_file, $content, LOCK_EX);
                },
                'Failed to sync enhanced query logging to file'
            );
            
            Error_Handler::log(
                'Enhanced query logging synced to file: ' . ($enabled ? 'enabled' : 'disabled'),
                'Debug Manager - Sync to File'
            );
            
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Debug Manager - Sync Enhanced Query Logging to File');
        }
    }

    /**
     * Remove our db.php drop-in
     *
     * @return bool
     * @throws \Exception
     */
    private function remove_db_dropin(): bool {
        return Error_Handler::execute_with_error_handling(
            function() {
                $db_file = WP_CONTENT_DIR . '/db.php';
                
                // Check if db.php exists and is ours
                if (!file_exists($db_file)) {
                    return true; 
                }
                
                $existing_content = file_get_contents($db_file);
                if ($existing_content && strpos($existing_content, 'WP Debug Toolkit Database Drop-in') === false) {
                    // Not our db.php file, so we don't remove it
                    Error_Handler::log(
                        __('db.php exists but is not from WP Debug Toolkit. Skipping removal.', 'wpdebugtoolkit'),
                        'DB Drop-in Removal'
                    );
                    return false;
                }
                
                // Remove our db.php file
                $result = Error_Handler::fs_operation(
                    function() use ($db_file) {
                        return unlink($db_file);
                    },
                    __('Failed to remove db.php drop-in file.', 'wpdebugtoolkit')
                );
                
                if ($result) {
                    Error_Handler::log(
                        __('WP Debug Toolkit db.php drop-in removed successfully.', 'wpdebugtoolkit'),
                        'DB Drop-in Removal'
                    );
                }
                
                return $result;
            },
            'Remove DB Drop-in'
        );
    }

    /**
     * Get the current status of db.php drop-in deployment
     *
     * @return array Status information
     */
    private function get_db_dropin_status(): array {
        return Error_Handler::execute_with_error_handling(
            function() {
                $db_file = WP_CONTENT_DIR . '/db.php';

                if (!file_exists($db_file)) {
                    return [
                        'installed' => false,
                        'is_ours' => false,
                        'status' => 'not_installed',
                        'message' => __('db.php drop-in not installed', 'wpdebugtoolkit')
                    ];
                }

                $existing_content = file_get_contents($db_file);
                $is_ours = $existing_content && strpos($existing_content, 'WP Debug Toolkit Database Drop-in') !== false;

                if ($is_ours) {
                    return [
                        'installed' => true,
                        'is_ours' => true,
                        'status' => 'active',
                        'message' => __('WP Debug Toolkit db.php drop-in is active', 'wpdebugtoolkit')
                    ];
                } else {
                    return [
                        'installed' => true,
                        'is_ours' => false,
                        'status' => 'conflict',
                        'message' => __('db.php exists but belongs to another plugin', 'wpdebugtoolkit')
                    ];
                }
            },
            'Get DB Drop-in Status'
        );
    }
} 
