<?php

namespace DebugToolkit\Services;

use DebugToolkit\Constants;
use DebugToolkit\Error_Handler;
use DebugToolkit\Traits\Path_Utils;

/**
 * Auth Service 
 */
class Auth_Service {
    use Path_Utils;

    /**
     * Create or update auth file
     *
     * @param string $viewer_directory Path to viewer directory
     * @param bool $preserve_created_time preserve existing created_at whatever timestamp
     * @return bool
     */
    public function update_auth_file($viewer_directory, $preserve_created_time = true) {
        try {
            $auth_file_path = $viewer_directory . '/auth.php';
            
            if (!file_exists($viewer_directory)) {
                if (!wp_mkdir_p($viewer_directory)) {
                    throw new \Exception('Failed to create viewer directory');
                }
            }
            
            return $this->write_auth_file_with_locking($auth_file_path, $preserve_created_time);
            
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Auth Service - Update Auth File');
            return false;
        }
    }

    /**
     * Read auth file data
     *
     * @param string $viewer_directory Path 
     * @return array|null
     */
    public function read_auth_file($viewer_directory) {
        try {
            $auth_file_path = $viewer_directory . '/auth.php';
            
            if (!file_exists($auth_file_path)) {
                return null;
            }
            
            if (!defined('DBTK_VIEWER_CONTEXT')) {
                define('DBTK_VIEWER_CONTEXT', 'api');
            }
            $data = include $auth_file_path;
            
            if (!is_array($data)) {
                throw new \Exception('Auth file did not return an array');
            }
            
            return $data;
            
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Auth Service - Read Auth File');
            return null;
        }
    }

    /**
     * Write auth file 
     *
     * @param string $auth_file_path Full path to auth.php file
     * @param bool $preserve_created_time preserve existing created_at whatever timestamp
     * @return bool
     */
    private function write_auth_file_with_locking($auth_file_path, $preserve_created_time = true) {
        $lock_file = $auth_file_path . '.lock';
        
        $lock_handle = fopen($lock_file, 'c');
        if (!$lock_handle) {
            throw new \Exception('Could not create lock file for auth.php');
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
            fclose($lock_handle);
            @unlink($lock_file);
            throw new \Exception('Could not acquire lock for auth file update');
        }
        
        try {
            $auth_data = $this->build_auth_data($auth_file_path, $preserve_created_time);
            $php_content = $this->generate_auth_file_content($auth_data);
            
            return $this->write_auth_file_content($auth_file_path, $php_content);
            
        } finally {

            flock($lock_handle, LOCK_UN);
            fclose($lock_handle);
            @unlink($lock_file);
        }
    }

    /**
     * Build auth data array
     *
     * @param string $auth_file_path Path to auth file
     * @param bool $preserve_created_time 
     * @return array
     */
    private function build_auth_data($auth_file_path, $preserve_created_time) {
        $password_hash = get_option('debug_toolkit_viewer_password_hash', '');
        $is_password_protection_enabled = get_option('debug_toolkit_viewer_password_protection_enabled', false);
        
        $auth_data = [
            'password_protection_enabled' => (bool)$is_password_protection_enabled,
            'password_hash' => $password_hash,
            'created_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'updated_at' => gmdate('Y-m-d\TH:i:s\Z')
        ];
        
        if ($preserve_created_time && file_exists($auth_file_path)) {
            $existing_data = $this->read_existing_auth_data($auth_file_path);
            if ($existing_data && isset($existing_data['created_at'])) {
                $auth_data['created_at'] = $existing_data['created_at'];
            }
        }
        
        return $auth_data;
    }

    /**
     * Generate auth file content
     *
     * @param array $auth_data
     * @return string
     */
    private function generate_auth_file_content($auth_data) {
        $php_content = "<?php\n";
        $php_content .= "if (!defined('DBTK_VIEWER_CONTEXT') || DBTK_VIEWER_CONTEXT !== 'api') {\n";
        $php_content .= "    header('HTTP/1.1 403 Forbidden');\n";
        $php_content .= "    exit('Access denied');\n";
        $php_content .= "}\n\n";
        $php_content .= "return " . var_export($auth_data, true) . ";\n";
        
        return $php_content;
    }

    /**
     * Write auth file content
     *
     * @param string $auth_file_path Path to auth file
     * @param string $php_content Content to write
     * @return bool
     */
    private function write_auth_file_content($auth_file_path, $php_content) {
        Error_Handler::fs_operation(
            function() use ($auth_file_path, $php_content) {
                return file_put_contents($auth_file_path, $php_content, LOCK_EX);
            },
            'Failed to write auth file content'
        );
        
        if (!@chmod($auth_file_path, 0600)) {
            Error_Handler::log('Failed to set auth file permissions to 0600', 'Auth Service');
        }
        
        return true;
    }

    /**
     * Read existing auth data 
     *
     * @param string $auth_file_path Path to auth file
     * @return array|null
     */
    private function read_existing_auth_data($auth_file_path) {
        try {
            if (!defined('DBTK_VIEWER_CONTEXT')) {
                define('DBTK_VIEWER_CONTEXT', 'api');
            }
            
            $data = include $auth_file_path;
            return is_array($data) ? $data : null;
            
        } catch (\Exception $e) {
            return null; 
        }
    }

    /**
     * Get viewer directory path 
     *
     * @return string
     */
    public function get_viewer_directory_path() {
        try {
            $viewer_manager = \DebugToolkit\Core::get_service('viewer_manager');
            $viewer_url = $viewer_manager ? $viewer_manager->get_viewer_url() : Constants::DBTK_VIEWER_DIR;
            $web_root = $this->get_web_root();
            return $web_root . '/' . $viewer_url;
            
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Auth Service - Get Viewer Directory');

            $web_root = $this->get_web_root();
            return $web_root . '/' . Constants::DBTK_VIEWER_DIR;
        }
    }
}