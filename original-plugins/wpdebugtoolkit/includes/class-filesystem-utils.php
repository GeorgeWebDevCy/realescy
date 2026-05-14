<?php

namespace DebugToolkit;

use DebugToolkit\Traits\Path_Utils;

/**
 * File system utilities
 */
class Filesystem_Utils {
    use Path_Utils;

    /**
     * Check if a file exists and is writable
     *
     * @param string 
     * @param bool 
     * @return array|bool 
     * @throws \Exception 
     */
    public static function ensure_file_exists_and_writable(string $path, bool $throw = true) {
        return Error_Handler::execute_with_error_handling(
            function() use ($path, $throw) {
                $exists = file_exists($path);
                $writable = $exists && is_writable($path);
                
                if ($throw && !$exists) {
                    throw new \Exception("File not found: $path");
                }
                
                if ($throw && !$writable) {
                    throw new \Exception("File not writable: $path");
                }
                
                if ($throw) {
                    return true;
                }
                
                return [
                    'exists' => $exists,
                    'writable' => $writable,
                    'message' => !$exists ? "File does not exist" : 
                        (!$writable ? "File exists but is not writable" : "File exists and is writable")
                ];
            },
            'File Existence Check',
            null
        );
    }
    
    /**
     * Execute a callback with temporary write access to a file.
     *
     * If the file is already writable, runs the callback directly.
     * Otherwise, temporarily sets permissions to 0644, runs the callback,
     * then restores original permissions — even if the callback throws.
     *
     * @param string   $file_path Absolute path to the file.
     * @param callable $operation Callback that performs the write.
     * @return mixed Return value of the callback.
     * @throws \Exception If the file cannot be made writable.
     */
    public static function with_writable_file(string $file_path, callable $operation) {
        if (!file_exists($file_path)) {
            throw new \Exception(
                sprintf(__('File not found: %s', 'wpdebugtoolkit'), basename($file_path))
            );
        }

        if (is_writable($file_path)) {
            return $operation($file_path);
        }

        $original_perms = fileperms($file_path) & 0777;
        @chmod($file_path, Constants::DBTK_FILE_PERMISSIONS['FILE']);
        clearstatcache(true, $file_path);

        if (!is_writable($file_path)) {
            @chmod($file_path, $original_perms);
            clearstatcache(true, $file_path);
            throw new \Exception(
                sprintf(
                    __('%s is not writable (permissions: %04o) and cannot be temporarily elevated. Contact your hosting provider.', 'wpdebugtoolkit'),
                    basename($file_path),
                    $original_perms
                )
            );
        }

        try {
            return $operation($file_path);
        } finally {
            @chmod($file_path, $original_perms);
            clearstatcache(true, $file_path);
        }
    }

    /**
     * Ensure a directory exists and is writable
     *
     * @param string 
     * @param int 
     * @param bool 
     * @return bool 
     * @throws \Exception 
     */
    public static function ensure_directory(string $directory_path, $permissions = null, $recursive = true) {
        if ($permissions === null) {
            $permissions = Constants::DBTK_FILE_PERMISSIONS['DIRECTORY'];
        }

        if (file_exists($directory_path)) {
            if (!is_dir($directory_path)) {
                throw new \Exception("Path exists but is not a directory: $directory_path");
            }

            if (!is_writable($directory_path)) {
                throw new \Exception("Directory exists but is not writable: $directory_path");
            }

            // Fix permissions on existing directory if needed
            self::fix_directory_permissions($directory_path, $permissions);

            return true;
        }

        return Error_Handler::fs_operation(
            function() use ($directory_path, $permissions, $recursive) {
                // Temporarily disable umask to create with exact permissions
                $old_umask = umask(0);
                try {
                    $result = mkdir($directory_path, $permissions, $recursive);
                } finally {
                    umask($old_umask);
                }

                if ($result) {
                    // Aggressively fix permissions after creation
                    self::fix_directory_permissions($directory_path, $permissions);
                }

                return $result;
            },
            "Failed to create directory: $directory_path"
        );
    }

    /**
     * Aggressively fix directory permissions using multiple methods
     *
     * @param string $directory_path
     * @param int $permissions
     * @return bool
     */
    private static function fix_directory_permissions(string $directory_path, int $permissions): bool {
        // Clear stat cache to get fresh permission info
        clearstatcache(true, $directory_path);

        $current_perms = fileperms($directory_path) & 0777;
        if ($current_perms === $permissions) {
            return true; // Already correct
        }

        // Method 1: Direct chmod
        @chmod($directory_path, $permissions);
        clearstatcache(true, $directory_path);

        if ((fileperms($directory_path) & 0777) === $permissions) {
            return true;
        }

        // Method 2: Try WordPress filesystem if available
        if (function_exists('WP_Filesystem') && function_exists('get_filesystem_method')) {
            global $wp_filesystem;
            if (empty($wp_filesystem)) {
                WP_Filesystem();
            }
            if ($wp_filesystem && method_exists($wp_filesystem, 'chmod')) {
                $wp_filesystem->chmod($directory_path, $permissions);
                clearstatcache(true, $directory_path);

                if ((fileperms($directory_path) & 0777) === $permissions) {
                    return true;
                }
            }
        }

        // Permissions couldn't be fixed - log but don't fail
        Error_Handler::log(
            sprintf('Could not fix directory permissions: %s (wanted %04o, got %04o)',
                $directory_path, $permissions, fileperms($directory_path) & 0777),
            'Filesystem',
            'warning'
        );

        return false;
    }
    
    /**
     * Verify path
     *
     * @param string 
     * @param array 
     * @return bool 
     * @throws \Exception 
     */
    public static function verify_path_safety(string $path, $allowed_roots = []) {
        return Error_Handler::execute_with_error_handling(
            function() use ($path, $allowed_roots) {
                if (empty($path)) {
                    throw new \Exception('Empty path provided');
                }
                
                $real_path = realpath($path);
                
                if (!$real_path) {
                    $parent = dirname($path);
                    $real_parent = realpath($parent);
                    
                    if (!$real_parent) {
                        throw new \Exception("Cannot determine real path for: $path");
                    }
                    
                    $real_path = $real_parent . '/' . basename($path);
                }
                
                if (empty($allowed_roots)) {
                    $allowed_roots = [realpath(ABSPATH)];
                }
                
                foreach ($allowed_roots as $root) {
                    $real_root = realpath($root);
                    if ($real_root && strpos($real_path, $real_root) === 0) {
                        return true;
                    }
                }
                
                throw new \Exception("Path is outside allowed boundaries: $path");
            },
            'Path Safety Verification',
            null
        );
    }
    
    /**
     * Check if a path is a critical WP directory
     *
     * @param string 
     * @return bool 
     */
    public static function is_critical_wp_directory(string $path) {
        $real_path = realpath($path);
        
        if (!$real_path) {
            return false;
        }
        
        $critical_dirs = [
            realpath(ABSPATH),
            realpath(ABSPATH . 'wp-admin'),
            realpath(ABSPATH . 'wp-includes'),
            realpath(WP_CONTENT_DIR),
            realpath(WP_PLUGIN_DIR),
        ];
        
        return in_array($real_path, $critical_dirs);
    }
    
    /**
     * Determine if a path points to an allowed log file.
     *
     * @param string $path
     * @return bool
     */
    public static function is_allowed_log_path(string $path, bool $allow_confirmed = true): bool {
        if (empty($path)) {
            return false;
        }

        $normalized = self::normalize_path($path);
        $parent_real = realpath(dirname($normalized));

        if (!$parent_real) {
            return false;
        }

        $real_path = $parent_real . DIRECTORY_SEPARATOR . basename($normalized);

        $allowed_roots = array_filter([
            realpath(WP_CONTENT_DIR),
            realpath(WP_CONTENT_DIR . '/uploads'),
            realpath(WP_CONTENT_DIR . '/uploads/debug-toolkit'),
            realpath(ABSPATH),
            realpath(dirname(ABSPATH)),
        ]);

        $is_under_root = false;
        foreach ($allowed_roots as $root) {
            $normalized_root = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            $candidate = rtrim($real_path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

            if ($real_path === $root || strpos($candidate, $normalized_root) === 0) {
                $is_under_root = true;
                break;
            }
        }

        if (!$is_under_root) {
            return $allow_confirmed && self::is_confirmed_custom_log_path($real_path);
        }

        $lower_path = strtolower($normalized);
        $extension = strtolower(pathinfo($lower_path, PATHINFO_EXTENSION));
        $allowed_extensions = ['log', 'txt', 'json', 'csv'];
        $allowed_suffixes = ['.log', '.log.gz', '.log.zip', '.log.bz2'];

        if (in_array($extension, $allowed_extensions, true)) {
            return true;
        }

        foreach ($allowed_suffixes as $suffix) {
            if (substr($lower_path, -strlen($suffix)) === $suffix) {
                return true;
            }
        }

        return $allow_confirmed && self::is_confirmed_custom_log_path($real_path);
    }

    /**
     * Determine if the supplied path matches the admin-confirmed custom log path.
     */
    public static function is_confirmed_custom_log_path(string $path): bool {
        $custom_path = get_option('debug_toolkit_custom_log_path', '');
        $override_allowed = (bool) get_option('debug_toolkit_custom_log_path_override', false);

        if (!$custom_path || !$override_allowed) {
            return false;
        }

        return self::normalize_path($custom_path) === self::normalize_path($path);
    }

    /**
     * Get the path to the debug log file
     *
     * @return null|string
     */
    public static function get_debug_log_path(): ?string {
        // Check custom path setting 
        if (get_option('debug_toolkit_use_custom_paths', false)) {
            $custom_path = get_option('debug_toolkit_custom_log_path', '');
            if (!empty($custom_path)) {
                $custom_path = self::normalize_path($custom_path);
                if (self::is_allowed_log_path($custom_path)) {
                    return $custom_path;
                }
            }
        }

        if (defined('DBTK_LOG_PATH') && !empty(DBTK_LOG_PATH)) {
            $constant_path = self::normalize_path(DBTK_LOG_PATH);
            if (self::is_allowed_log_path($constant_path)) {
                return $constant_path;
            }
        }
        
        // Check if WP_DEBUG_LOG specifies a custom path
        if (defined('WP_DEBUG_LOG') && is_string(WP_DEBUG_LOG)) {
            $wp_debug_log = self::normalize_path(WP_DEBUG_LOG);
            if (self::is_allowed_log_path($wp_debug_log)) {
                return $wp_debug_log;
            }
        }
        
        // For Gridpane, check their standard location first
        if (self::is_gridpane()) {
            $gridpane_path = dirname(ABSPATH) . '/logs/debug.log';
            if (file_exists($gridpane_path)) {
                return self::normalize_path($gridpane_path);
            }
        }
        
        $fallback_paths = [
            WP_CONTENT_DIR . '/debug.log',
            ABSPATH . 'debug.log',
            dirname(ABSPATH) . '/logs/debug.log'
        ];
        
        foreach ($fallback_paths as $path) {
            $normalized_path = self::normalize_path($path);
            if (file_exists($normalized_path) && self::is_allowed_log_path($normalized_path)) {
                return $normalized_path;
            }
        }
        
        $default = self::is_gridpane()
            ? self::normalize_path(dirname(ABSPATH) . '/logs/debug.log')
            : self::normalize_path(WP_CONTENT_DIR . '/debug.log');

        return $default;
    }
    
    /**
     * Check debug log file status
     *
     * @param bool 
     * @param false $throw
     *
     * @return array|bool
     *
     * @throws \Exception 
     */
    public static function check_debug_log_file(bool $throw = false) {
        $log_path = self::get_debug_log_path();
        return self::ensure_file_exists_and_writable($log_path, $throw);
    }
    
    /**
     * Get the path to wp-config.php file
     *
     * @return false|string
     */
    public static function get_wp_config_path() {

        $standard_path = ABSPATH . 'wp-config.php';
        if (file_exists($standard_path)) {
            return $standard_path;
        }
        
        $parent_path = dirname(ABSPATH) . '/wp-config.php';
        if (file_exists($parent_path)) {
            return $parent_path;
        }
        
        return false;
    }
    
    /**
     * Get the path to the debug config file
     */
    public static function get_debug_config_path() {
        if (get_option('debug_toolkit_use_custom_paths', false)) {
            $custom_path = get_option('debug_toolkit_custom_config_path', '');
            if (!empty($custom_path) && file_exists($custom_path) && self::is_valid_config_path($custom_path)) {
                return $custom_path;
            }
        }

        if (defined('DBTK_CONFIG_PATH') && file_exists(DBTK_CONFIG_PATH)) {
            return DBTK_CONFIG_PATH;
        }

        $wp_config_path = self::get_wp_config_path();
        
        if ($wp_config_path) {

            if (self::is_gridpane()) {
                return $wp_config_path;
            }
            
            $wp_config_dir = dirname($wp_config_path);
            $secure_debug_path = $wp_config_dir . '/secure-debug.php';
            
            if (file_exists($secure_debug_path) && is_writable($secure_debug_path)) {
                return $secure_debug_path;
            }
        }
        
        // Fall back to wp-config.php for all cases
        return $wp_config_path;
    }

    /**
     * Validate that a custom config path targets an allowed filename
     * within an allowed directory.
     *
     * @param string $path Absolute path to validate.
     * @return bool True if the path is safe to use as a config file.
     */
    private static function is_valid_config_path( string $path ): bool {
        $allowed_filenames = [ 'wp-config.php', 'secure-debug.php' ];
        if ( ! in_array( basename( $path ), $allowed_filenames, true ) ) {
            return false;
        }

        $real_path = realpath( $path );
        if ( $real_path === false ) {
            return false;
        }

        $real_dir = dirname( $real_path );

        $candidates = [
            rtrim( ABSPATH, '/' ),
            dirname( rtrim( ABSPATH, '/' ) ),
        ];

        foreach ( $candidates as $candidate ) {
            $resolved = realpath( $candidate );
            if ( $resolved !== false && strpos( $real_dir, $resolved ) === 0 ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the path to the config backup file.
     *
     * Stores backups inside WP_CONTENT_DIR/debug-toolkit/ with a .php
     * extension so servers never serve the contents as plain text.
     *
     * @param string $config_file Absolute path to the config file being backed up.
     * @return string Absolute path for the backup file.
     */
    public static function get_config_backup_path( string $config_file ): string {
        $dir = WP_CONTENT_DIR . '/debug-toolkit/';
        if ( ! is_dir( $dir ) ) {
            self::ensure_directory( $dir );
            $index_file = $dir . 'index.php';
            if ( ! file_exists( $index_file ) ) {
                @file_put_contents( $index_file, "<?php\n// Silence is golden.\n" );
            }
        }
        return $dir . 'config-backup-' . md5( $config_file ) . '.php';
    }

    /**
     * Check if this is a GridPane installation
     */
    public static function is_gridpane(): bool {
        if (defined('GRIDPANE') && GRIDPANE === true) {
            return true;
        }
        
        // Check if secure-debug.php exists 
        $wp_config_path = self::get_wp_config_path();
        if ($wp_config_path) {
            $secure_debug_path = dirname($wp_config_path) . '/secure-debug.php';
            if (file_exists($secure_debug_path)) {
                return true;
            }
            
            $config_content = @file_get_contents($wp_config_path);
            if ($config_content && strpos($config_content, 'secure-debug.php') !== false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if this is a Flywheel hosting installation
     *
     * Flywheel uses a unique symlink structure:
     * - /www/ is the writable web root
     * - /www/.wordpress -> /wordpress (symlink to WP core)
     * - /wordpress/wp-config.php -> /www/wp-config.php (symlink back)
     * - wp-config.php is root:root 0644 (not writable by PHP)
     *
     * @return bool
     */
    public static function is_flywheel(): bool {
        if (is_dir('/www/flywheel-config')) {
            return true;
        }

        if (file_exists('/www/fw-flush-cache.php') || file_exists('/www/fw-status-check.php')) {
            return true;
        }

        if (is_link('/www/.wordpress') && realpath('/www/.wordpress') === '/wordpress') {
            return true;
        }

        return false;
    }

    /**
     * Copy a file with appropriate permissions
     *
     * @param string|SplFileInfo $source_file Source file path or SplFileInfo object
     * @param string $destination_file Destination file path
     *
     * @return bool
     *
     * @throws \Exception
     */
    public static function copy_file($source_file, string $destination_file) {
        return Error_Handler::fs_operation(
            function() use ($source_file, $destination_file) {
                if (copy($source_file, $destination_file)) {
                    chmod($destination_file, Constants::DBTK_FILE_PERMISSIONS['FILE']);
                    return true;
                }
                return false;
            },
            "Failed to copy file: $source_file to $destination_file"
        );
    }

    /**
     * Delete a file safely 
     *
     * @param string $file_path Path to file to delete
     * @return bool True on success (or if file doesn't exist)
     * @throws \Exception If deletion fails
     */
    public static function delete_file(string $file_path) {
        return Error_Handler::fs_operation(
            function() use ($file_path) {

                if (!file_exists($file_path)) {
                    return true;
                }

                if (is_dir($file_path)) {
                    throw new \Exception("Path is a directory, not a file: {$file_path}. Use recursively_delete_directory() instead.");
                }

                // Check if file is writable before attempting deletion
                if (!is_writable($file_path)) {
                    throw new \Exception("File is not writable: {$file_path}");
                }

                // Attempt deletion
                if (!unlink($file_path)) {
                    $error = error_get_last();
                    throw new \Exception("Failed to delete file: {$file_path}. Error: " . ($error['message'] ?? 'Unknown'));
                }

                return true;
            },
            "Failed to delete file: {$file_path}"
        );
    }

    /**
     * Recursively delete a directory and all its contents
     *
     * @param string $directory_path Directory path to delete
     * @param bool $silent Whether to silently log errors instead of throwing exceptions
     * @param (false|string)[] $allowed_roots
     *
     * @return bool True on success
     *
     * @throws \Exception If deletion fails and not in silent mode
     *
     * @psalm-param list{0?: false|string, 1?: false|string} $allowed_roots
     */
    public static function recursively_delete_directory($directory_path, $silent = false, array $allowed_roots = []) {
        return Error_Handler::execute_with_error_handling(
            function() use ($directory_path, $silent, $allowed_roots) {
                $validation_options = [
                    'must_be_dir' => true,
                    'check_critical' => true,
                ];
                
                if (!empty($allowed_roots)) {
                    $validation_options['allowed_roots'] = $allowed_roots;
                }
                
                $directory_path = self::validate_path($directory_path, $validation_options);

                if (!file_exists($directory_path)) {
                    return true; // Nothing to delete :)
                }
                
                return Error_Handler::fs_operation(
                    function() use ($directory_path) {
                        $items_to_delete = [];
                        
                        foreach (
                            $iterator = new \RecursiveIteratorIterator(
                                new \RecursiveDirectoryIterator($directory_path, \RecursiveDirectoryIterator::SKIP_DOTS),
                                \RecursiveIteratorIterator::CHILD_FIRST
                            ) as $item
                        ) {
                            $real_path = $item->getRealPath();
                            
                            $subpath = $iterator->getSubPathname();
                            if (strpos($subpath, '..') !== false) {
                                Error_Handler::log('Skipping suspicious path: ' . $subpath, 'Directory Deletion');
                                continue;
                            }
                            
                            $full_path = $directory_path . DIRECTORY_SEPARATOR . $subpath;
                            
                            try {
                                self::validate_path($full_path, [
                                    'must_exist' => true,
                                    'check_critical' => true,
                                    'allowed_roots' => [realpath(dirname($directory_path))]
                                ]);
                                
                                $items_to_delete[] = [
                                    'path' => $real_path,
                                    'is_dir' => $item->isDir()
                                ];
                            } catch (\Exception $e) {
                                Error_Handler::log_exception($e, 'Path Validation');

                                continue;
                            }
                        }
                        
                        foreach ($items_to_delete as $item) {
                            if ($item['is_dir']) {
                                if (!rmdir($item['path'])) {
                                    Error_Handler::log('Failed to remove directory: ' . $item['path'], 'Directory Deletion', 'error');
                                }
                            } else {
                                if (!unlink($item['path'])) {
                                    Error_Handler::log('Failed to remove file: ' . $item['path'], 'Directory Deletion', 'error');
                                }
                            }
                        }
                        
                        return rmdir($directory_path);
                    },
                    "Failed to recursively delete directory: $directory_path",
                    $silent
                );
            },
            'Directory Deletion',
            "Failed to recursively delete directory: $directory_path",
            null
        );
    }
    
    /**
     * Super duper mega awesome path validation
     * 
     * @param string 
     * @param array $options {
     *     @type bool        $must_exist      
     *     @type bool        $must_be_dir     
     *     @type bool        $must_be_file    
     *     @type bool        $must_be_writable
     *     @type array       $allowed_roots   
     *     @type bool        $check_critical  
     * }
     * @return string 
     * @throws \Exception 
     */
    public static function validate_path(string $path, $options = []) {
        return Error_Handler::execute_with_error_handling(
            function() use ($path, $options) {
                $defaults = [
                    'must_exist' => false,
                    'must_be_dir' => false,
                    'must_be_file' => false,
                    'must_be_writable' => false,
                    'allowed_roots' => [],
                    'check_critical' => true,
                ];
                
                $options = array_merge($defaults, $options);
                
                if (empty($path) || !is_string($path)) {
                    throw new \Exception('Invalid path provided');
                }
                
                $path = self::normalize_path($path);
                
                if ($options['must_exist'] && !file_exists($path)) {
                    throw new \Exception("Path does not exist: $path");
                }
                
                if ($options['must_be_dir'] && file_exists($path) && !is_dir($path)) {
                    throw new \Exception("Path is not a directory: $path");
                }
                
                if ($options['must_be_file'] && file_exists($path) && !is_file($path)) {
                    throw new \Exception("Path is not a file: $path");
                }
                
                if ($options['must_be_writable'] && file_exists($path) && !is_writable($path)) {
                    throw new \Exception("Path is not writable: $path");
                }
                
                if ($options['check_critical'] && self::is_critical_wp_directory($path)) {
                    throw new \Exception("Cannot operate on WordPress system directory: $path");
                }
                
                self::verify_path_safety($path, $options['allowed_roots']);
                
                return $path;
            },
            'Path Validation',
            null
        );
    }
    
    /**
     * Copy a directory recursively
     *
     * @param string 
     * @param string 
     * @param array 
     * @param (false|string)[][] $options
     *
     * @return bool 
     *
     * @throws \Exception 
     *
     * @psalm-param array{allowed_roots?: list{false|string, false|string, false|string}} $options
     */
    public static function copy_directory(string $source_directory, string $destination_directory, array $options = []) {
        $defaults = [
            'allowed_roots' => [realpath(ABSPATH), realpath(Constants::DBTK_PATH)],
            'skip_invalid_paths' => true
        ];
        
        $options = array_merge($defaults, $options);
        
        $source_directory = self::validate_path($source_directory, [
            'must_exist' => true,
            'must_be_dir' => true,
            'allowed_roots' => $options['allowed_roots']
        ]);
        
        $destination_directory = self::validate_path($destination_directory, [
            'allowed_roots' => $options['allowed_roots']
        ]);
        
        if (!file_exists($destination_directory)) {
            self::ensure_directory($destination_directory);
        }
        
        return Error_Handler::execute_with_error_handling(
            function() use ($source_directory, $destination_directory, $options) {
                foreach (
                    $iterator = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($source_directory, \RecursiveDirectoryIterator::SKIP_DOTS),
                        \RecursiveIteratorIterator::SELF_FIRST
                    ) as $item
                ) {
                    $target = $destination_directory . DIRECTORY_SEPARATOR . $iterator->getSubPathname();
                    
                    if (strpos($iterator->getSubPathname(), '..') !== false) {
                        continue;
                    }
                    
                    try {
                        self::validate_path($target, [
                            'allowed_roots' => $options['allowed_roots']
                        ]);
                        
                        if ($item->isDir()) {
                            if (!file_exists($target)) {
                                self::ensure_directory($target);
                            }
                        } else {
                            self::copy_file($item, $target);
                        }
                    } catch (\Exception $e) {
                        if (!$options['skip_invalid_paths']) {
                            throw $e;
                        }
                        continue;
                    }
                }
                
                return true;
            },
            'Directory Copy',
            'Failed to copy directory: ' . $source_directory . ' to ' . $destination_directory,
            function() use ($destination_directory) {
                if (file_exists($destination_directory)) {
                    self::recursively_delete_directory($destination_directory, true);
                }
            }
        );
    }
} 