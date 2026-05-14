<?php

namespace DebugToolkit;

use DebugToolkit\Traits\Rest_Controller;
use DebugToolkit\Traits\Path_Utils;
use DebugToolkit\Services;
use DebugToolkit\Constants;
use DebugToolkit\Service_Container;
use DebugToolkit\Module_Registry;

require_once __DIR__ . '/utils.php';

/**
 * The core plugin class
 */
class Core {
    use Rest_Controller, Path_Utils;

    /**
     * @var Core
     */
    private static $instance = null;

    /**
     * @var Services\Viewer_Manager|null
     */
    private $viewer_manager;

    /**
     * @var Updater
     */
    private $updater;

    /**
     * @var Services\Recovery_Mode_Enhancer|null
     */
    private $recovery_mode_enhancer;

    /**
     * @var Service_Container
     */
    private static $container = null;

    /**
     * Core instance management
     *
     * @return Core
     */
    public static function get_instance(): Core {
        if (is_null(self::$instance)) {

            self::init_container();
            
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Initialize the service container
     */
    private static function init_container(): void {
        if (is_null(self::$container)) {
            self::$container = new Service_Container();

            self::$container->register('health_check', function() {
                try {

                    if (!class_exists('WP_Site_Health') && !class_exists('\\WP_Site_Health')) {
                        error_log('Debug Toolkit - Core: WP_Site_Health class not found during service registration');
                    }

                    if (!function_exists('wp_convert_hr_to_bytes')) {
                        error_log('Debug Toolkit - Core: wp_convert_hr_to_bytes function not available during service registration');
                    }

                    if (defined('ABSPATH')) {
                        require_once ABSPATH . 'wp-admin/includes/misc.php';
                        require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
                    }

                    return new Services\Health_Check();
                } catch (\Throwable $e) {
                    error_log('Debug Toolkit - Core: Error creating Health_Check service: ' . $e->getMessage());
                    throw $e;
                }
            });

            self::$container->register('debug_manager', function() {
                return new Services\Debug_Manager();
            });

            self::$container->register('license_manager', function() {
                return new Services\License_Manager();
            });

            self::$container->register('settings_manager', function() {
                return new Services\Settings_Manager();
            });

            self::$container->register('log_cleaner', function() {
                return new Services\Log_Cleaner();
            });

            self::$container->register('viewer_manager', function() {
                return new Services\Viewer_Manager();
            });

            self::$container->register('auth_service', function() {
                return new Services\Auth_Service();
            });

            self::$container->register('api_discovery', function() {
                return new Services\Api_Discovery();
            });

            self::$container->register('api_dispatcher', function() {
                return new Services\Api_Dispatcher();
            });

            // MODULE_QUERY services
            if (Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY)) {
                self::$container->register('query_logger', function() {
                    return new Services\Query_Logger();
                });

                self::$container->register('recording_url_handler', function() {
                    return new Services\Recording_URL_Handler();
                });
            }

            // MODULE_EMAIL services 
            if (Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                self::$container->register('error_notifier', function() {
                    return new Services\Error_Notifier();
                });

                self::$container->register('mu_plugin_installer', function() {
                    return new Services\MU_Plugin_Installer();
                });

                self::$container->register('recovery_mode_enhancer', function() {
                    return new Services\Recovery_Mode_Enhancer();
                });

                self::$container->register('email_customization', function() {
                    return new Services\Email_Customization();
                });
            }
        }
    }
    
    /**
     * Get a service
     * 
     * @param string $id 
     * @return mixed 
     */
    public static function get_service($id) {
        if (is_null(self::$container)) {
            self::init_container();
        }
        
        return self::$container->get($id);
    }

    public function register_rest_routes(): void {
        if (defined('REST_REQUEST') && REST_REQUEST) {
            error_reporting(0);
            ini_set('display_errors', 0);
            
            while (ob_get_level()) {
                ob_end_clean();
            }
            ob_start();
        }

        add_filter('rest_pre_serve_request', [$this, 'maybe_override_rest_headers'], 20, 4);

        $this->register_core_routes(Constants::DBTK_REST_NAMESPACE);
    }

    /**
     * Apply custom REST headers
     *
     * @param bool              $served
     * @param \WP_REST_Response $result
     * @param \WP_REST_Request  $request
     * @param \WP_REST_Server   $server
     * @return bool
     */
    public function maybe_override_rest_headers($served, $result, $request, $server) {
        $namespace_prefix = '/' . ltrim(Constants::DBTK_REST_NAMESPACE, '/');
        $route = $request->get_route();

        if (strpos($route, $namespace_prefix) !== 0) {
            return $served;
        }

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Access-Control-Allow-Origin: ' . esc_url_raw(site_url()));
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization, X-WP-Nonce');
        }

        return $served;
    }
    
    /**
     * Register core API routes
     *
     * @param string $namespace 
     */
    private function register_core_routes($namespace): void {
        register_rest_route($namespace, '/settings', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_settings'],
                'permission_callback' => [$this, 'check_admin_permissions'],
            ],
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'update_settings'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'debug_enabled' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Whether to enable WP_DEBUG', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_bool($param) || in_array($param, [0, 1, '0', '1'], true);
                        },
                        'sanitize_callback' => function($param) {
                            return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                        }
                    ],
                    'debug_display' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Whether to display errors on the screen (WP_DEBUG_DISPLAY)', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_bool($param) || in_array($param, [0, 1, '0', '1'], true);
                        },
                        'sanitize_callback' => function($param) {
                            return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                        }
                    ],
                    'debug_log' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Whether to log errors to debug.log (WP_DEBUG_LOG)', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_bool($param) || in_array($param, [0, 1, '0', '1'], true);
                        },
                        'sanitize_callback' => function($param) {
                            return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                        }
                    ],
                    'enhanced_query_logging' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Whether to enable enhanced query logging with db.php drop-in', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_bool($param) || in_array($param, [0, 1, '0', '1'], true);
                        },
                        'sanitize_callback' => function($param) {
                            return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                        }
                    ]
                ],
            ],
        ]);

        // Settings System > Log Retention
        register_rest_route($namespace, '/settings/log-retention', [
            'methods' => \WP_REST_Server::EDITABLE,
            'callback' => [$this, 'update_log_retention'],
            'permission_callback' => [$this, 'check_admin_permissions'],
            'args' => [
                'query_log_retention_days' => [
                    'type' => 'integer',
                    'required' => false,
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param >= 0 && $param <= 365;
                    },
                    'sanitize_callback' => 'absint',
                ],
                'error_log_retention_days' => [
                    'type' => 'integer',
                    'required' => false,
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param >= 0 && $param <= 365;
                    },
                    'sanitize_callback' => 'absint',
                ],
                'auto_cleanup_enabled' => [
                    'type' => 'boolean',
                    'required' => false,
                    'sanitize_callback' => function($param) {
                        return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                    },
                ],
                'error_log_max_size_mb' => [
                    'type' => 'integer',
                    'required' => false,
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param >= 1 && $param <= 1000;
                    },
                    'sanitize_callback' => 'absint',
                ],
                'query_log_max_size_mb' => [
                    'type' => 'integer',
                    'required' => false,
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param >= 1 && $param <= 5000;
                    },
                    'sanitize_callback' => 'absint',
                ],
                'error_log_cleanup_method' => [
                    'type' => 'string',
                    'required' => false,
                    'validate_callback' => function($param) {
                        return in_array($param, ['delete', 'archive', 'truncate']);
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'archived_log_retention_days' => [
                    'type' => 'integer',
                    'required' => false,
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param >= 0 && $param <= 365;
                    },
                    'sanitize_callback' => 'absint',
                ],
                'error_log_truncate_keep_mb' => [
                    'type' => 'integer',
                    'required' => false,
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param >= 1 && $param <= 100;
                    },
                    'sanitize_callback' => 'absint',
                ],
            ],
        ]);

        // Settings System > Memory Limit
        register_rest_route($namespace, '/settings/memory-limit', [
            'methods' => \WP_REST_Server::EDITABLE,
            'callback' => [$this, 'update_memory_limit'],
            'permission_callback' => [$this, 'check_admin_permissions'],
            'args' => [
                'enabled' => [
                    'type' => 'boolean',
                    'required' => true,
                    'sanitize_callback' => function($param) {
                        return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                    },
                ],
                'memory_limit' => [
                    'type' => 'string',
                    'required' => false,
                    'validate_callback' => function($param) {

                        if (!empty($param)) {
                            return preg_match('/^\d+(M|G|K)$/i', $param);
                        }
                        return true;
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);

        // Settings System > Upload Limit
        register_rest_route($namespace, '/settings/upload-limit', [
            'methods' => \WP_REST_Server::EDITABLE,
            'callback' => [$this, 'update_upload_limit'],
            'permission_callback' => [$this, 'check_admin_permissions'],
            'args' => [
                'enabled' => [
                    'type' => 'boolean',
                    'required' => true,
                    'sanitize_callback' => function($param) {
                        return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                    },
                ],
                'upload_max_filesize' => [
                    'type' => 'string',
                    'required' => false,
                    'validate_callback' => function($param) {

                        if (!empty($param)) {
                            return preg_match('/^\d+(M|G|K)$/i', $param);
                        }
                        return true;
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);

        // Settings System > Get All Settings
        register_rest_route($namespace, '/settings/all', [
            'methods' => \WP_REST_Server::READABLE,
            'callback' => [$this, 'get_all_settings'],
            'permission_callback' => [$this, 'check_admin_permissions'],
        ]);

        // Settings System > Manual Cleanup
        register_rest_route($namespace, '/settings/manual-cleanup', [
            'methods' => \WP_REST_Server::CREATABLE,
            'callback' => [$this, 'trigger_manual_cleanup'],
            'permission_callback' => [$this, 'check_admin_permissions'],
        ]);

        register_rest_route($namespace, '/setup-viewer', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'setup_viewer'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [],
            ],
        ]);

        register_rest_route($namespace, '/remove-viewer', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'remove_viewer'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [],
            ],
        ]);

        register_rest_route($namespace, '/reinstall-viewer', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'reinstall_viewer'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [],
            ],
        ]);

        register_rest_route($namespace, '/health-check', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_health_check'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [],
            ],
        ]);

        register_rest_route($namespace, '/license-status', [
            [
                'methods' => 'GET',
                'callback' => [$this, 'get_license_status'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [],
            ],
        ]);

        register_rest_route($namespace, '/activate-license', [
            [
                'methods' => 'POST',
                'callback' => [$this, 'activate_license'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'license_key' => [
                        'type' => 'string',
                        'required' => true,
                        'description' => __('License key to activate', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_string($param) && !empty(trim($param));
                        },
                        'sanitize_callback' => 'sanitize_text_field'
                    ]
                ],
            ],
        ]);

        register_rest_route($namespace, '/license-details', [
            [
                'methods' => 'GET',
                'callback' => [$this, 'get_license_details'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [],
            ],
        ]);

        register_rest_route($namespace, '/deactivate-license', [
            [
                'methods' => 'POST',
                'callback' => [$this, 'deactivate_license'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [],
            ],
        ]);

        register_rest_route($namespace, '/validate-path', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'validate_file_path'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'path' => [
                        'type' => 'string',
                        'required' => true,
                        'description' => __('File path to validate', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'sanitize_text_field'
                    ],
                    'type' => [
                        'type' => 'string',
                        'required' => true,
                        'enum' => ['config', 'log'],
                        'description' => __('Type of path (config or log)', 'wpdebugtoolkit'),
                    ]
                ],
            ],
        ]);
        
        register_rest_route($namespace, '/viewer-password', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_viewer_password_status'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [],
            ],
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'set_viewer_password'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'password' => [
                        'type' => 'string',
                        'required' => false,
                        'description' => __('Password for the viewer app', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_string($param);
                        },
                        'sanitize_callback' => 'sanitize_text_field'
                    ],
                    'is_password_protection_enabled' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Whether password protection is enabled', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_bool($param) || in_array($param, [0, 1, '0', '1'], true);
                        },
                        'sanitize_callback' => function($param) {
                            return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                        }
                    ]
                ],
            ],
        ]);
        
        register_rest_route($namespace, '/setup-viewer-with-password', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'setup_viewer_with_password'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'password' => [
                        'type' => 'string',
                        'required' => true,
                        'description' => __('Password for the viewer app (minimum 8 characters - MANDATORY)', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            if (!is_string($param)) {
                                return new \WP_Error('invalid_type', 'Password must be a string');
                            }
                            if (strlen($param) < 8) {
                                return new \WP_Error('password_too_short', 'Password must be at least 8 characters long');
                            }
                            return true;
                        },
                        'sanitize_callback' => function( $value ) {
                            // Only strip null bytes and control characters.
                            // Preserve all printable characters including < > & etc.
                            return preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value );
                        }
                    ]
                ],
            ],
        ]);

        register_rest_route($namespace, '/viewer-url', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_viewer_url'],
                'permission_callback' => [$this, 'check_admin_permissions'],
            ],
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'update_viewer_url'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'custom_url' => [
                        'type' => 'string',
                        'required' => true,
                        'description' => __('Custom URL for the viewer app', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            if (!is_string($param)) {
                                return false;
                            }
                            $sanitized = strtolower(trim($param));
                            $sanitized = preg_replace('/[^a-z0-9_-]/', '', $sanitized);
                            return !empty($sanitized) && strlen($sanitized) <= 50 && preg_match('/^[a-z0-9_-]+$/', $sanitized);
                        },
                        'sanitize_callback' => function($param) {
                            $sanitized = strtolower(trim($param));
                            return preg_replace('/[^a-z0-9_-]/', '', $sanitized);
                        }
                    ]
                ],
            ],
        ]);

        register_rest_route($namespace, '/repair-viewer', [
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'repair_viewer_permissions'],
                'permission_callback' => [$this, 'check_admin_permissions'],
            ],
        ]);

        register_rest_route($namespace, '/viewer-ip-binding', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_viewer_ip_binding'],
                'permission_callback' => [$this, 'check_admin_permissions'],
            ],
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'update_viewer_ip_binding'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'disabled' => [
                        'type' => 'boolean',
                        'required' => true,
                        'description' => __('Whether IP binding should be disabled', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_bool($param) || in_array($param, [0, 1, '0', '1'], true);
                        },
                        'sanitize_callback' => function($param) {
                            return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                        }
                    ]
                ],
            ],
        ]);

        register_rest_route($namespace, '/viewer-rate-limits', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_viewer_rate_limits'],
                'permission_callback' => [$this, 'check_admin_permissions'],
            ],
            [
                'methods' => \WP_REST_Server::DELETABLE,
                'callback' => [$this, 'clear_viewer_rate_limits'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'ip' => [
                        'type' => 'string',
                        'required' => false,
                        'default' => '',
                        'description' => __('IP address to clear rate limits for. Empty to clear all.', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                ],
            ],
        ]);

        register_rest_route($namespace, '/test-config', [
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'test_config_writability'],
                'permission_callback' => [$this, 'check_admin_permissions'],
            ],
        ]);

        register_rest_route($namespace, '/log-level', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_log_level'],
                'permission_callback' => [$this, 'check_admin_permissions'],
            ],
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'update_log_level'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'level' => [
                        'type' => 'string',
                        'required' => true,
                        'description' => __('Log level (debug, info, warning, error)', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            $valid_levels = ['debug', 'info', 'warning', 'error'];
                            return in_array(strtolower($param), $valid_levels);
                        },
                        'sanitize_callback' => 'sanitize_text_field'
                    ]
                ],
            ],
        ]);

        // Admin UI Settings
        register_rest_route($namespace, '/admin-ui-settings', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_admin_ui_settings'],
                'permission_callback' => [$this, 'check_admin_permissions'],
            ],
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'update_admin_ui_settings'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'menu_location' => [
                        'type' => 'string',
                        'required' => false,
                        'description' => __('Menu location: top-level or tools', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return in_array($param, ['top-level', 'tools'], true);
                        },
                        'sanitize_callback' => 'sanitize_text_field'
                    ],
                    'show_admin_bar' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Show viewer link in admin bar', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_bool($param) || in_array($param, [0, 1, '0', '1'], true);
                        },
                        'sanitize_callback' => function($param) {
                            return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                        }
                    ],
                    'show_partner_discounts' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Show partner discounts section', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_bool($param) || in_array($param, [0, 1, '0', '1'], true);
                        },
                        'sanitize_callback' => function($param) {
                            return filter_var($param, FILTER_VALIDATE_BOOLEAN);
                        }
                    ]
                ],
            ],
        ]);

        // Query Logger endpoints
        register_rest_route($namespace, '/query-logger/status', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_query_logger_status'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);
        
        register_rest_route($namespace, '/query-logger/enable', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'enable_query_logger'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);
        
        register_rest_route($namespace, '/query-logger/disable', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'disable_query_logger'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);
        
        register_rest_route($namespace, '/query-logger/statistics', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_query_statistics'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);
        
        register_rest_route($namespace, '/query-logger/recent', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_recent_queries'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'limit' => [
                        'type' => 'integer',
                        'required' => false,
                        'default' => 10,
                        'description' => __('Number of recent queries to return', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_numeric($param) && $param > 0 && $param <= 100;
                        },
                        'sanitize_callback' => function($param) {
                            return max(1, min(100, intval($param)));
                        }
                    ]
                ]
            ]
        ]);
        
        register_rest_route($namespace, '/query-logger/clear', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'clear_query_log'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        register_rest_route($namespace, '/query-logger/clear-all-logs', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'clear_all_query_logs'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        // Query recording endpoints
        register_rest_route($namespace, '/query-logger/record', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'start_query_recording'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'duration' => [
                        'type' => 'integer',
                        'required' => false,
                        'default' => 3600,
                        'minimum' => 1,
                        'maximum' => 3600,
                    ],
                    'shareable' => [
                        'type' => 'boolean',
                        'default' => false,
                    ],
                    'max_uses' => [
                        'type' => 'integer',
                        'default' => 1,
                        'minimum' => 1,
                        'maximum' => 100,
                    ],
                    'expires_in' => [
                        'type' => 'integer',
                        'default' => 3600,
                    ],
                    'allow_download' => [
                        'type' => 'boolean',
                        'default' => false,
                    ],
                    'tag' => [
                        'type' => 'string',
                        'default' => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                ],
            ]
        ]);

        register_rest_route($namespace, '/query-logger/stop-recording', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'stop_query_recording'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        register_rest_route($namespace, '/query-logger/recording-status', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_query_recording_status'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        // Always-log-queries developer override
        register_rest_route($namespace, '/query-logger/always-log', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_always_log_queries_status'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ],
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'set_always_log_queries'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'enabled' => [
                        'type' => 'boolean',
                        'required' => true,
                    ],
                ],
            ]
        ]);

        // Debug log stats endpoint
        register_rest_route($namespace, '/debug-log/stats', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_debug_log_stats'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        // Debug log clear endpoint
        register_rest_route($namespace, '/debug-log/clear', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'clear_debug_log'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        // Error Notification endpoints
        register_rest_route($namespace, '/notifications/settings', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_notification_settings'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ],
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'update_notification_settings'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'enabled' => [
                        'type' => 'boolean',
                        'required' => false,
                        'description' => __('Enable error notifications', 'wpdebugtoolkit')
                    ],
                    'email' => [
                        'type' => 'string',
                        'required' => false,
                        'description' => __('Email address for notifications', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return empty($param) || is_email($param);
                        },
                        'sanitize_callback' => 'sanitize_email'
                    ],
                    'levels' => [
                        'type' => 'object',
                        'required' => false,
                        'description' => __('Error levels to monitor', 'wpdebugtoolkit')
                    ],
                    'rate_limit' => [
                        'type' => 'integer',
                        'required' => false,
                        'description' => __('Rate limit in seconds', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_numeric($param) && $param > 0;
                        },
                        'sanitize_callback' => 'absint'
                    ],
                    'global_limit' => [
                        'type' => 'integer',
                        'required' => false,
                        'description' => __('Maximum emails per hour', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_numeric($param) && $param > 0 && $param <= 100;
                        },
                        'sanitize_callback' => 'absint'
                    ]
                ]
            ]
        ]);

        register_rest_route($namespace, '/notifications/history', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_notification_history'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'limit' => [
                        'type' => 'integer',
                        'required' => false,
                        'default' => 100,
                        'description' => __('Number of history entries to return', 'wpdebugtoolkit'),
                        'validate_callback' => function($param) {
                            return is_numeric($param) && $param > 0 && $param <= 1000;
                        },
                        'sanitize_callback' => function($param) {
                            return max(1, min(1000, intval($param)));
                        }
                    ]
                ]
            ]
        ]);

        register_rest_route($namespace, '/notifications/test', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'send_test_notification'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        // MU-Plugin endpoints
        register_rest_route($namespace, '/mu-plugin/status', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_mu_plugin_status'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        register_rest_route($namespace, '/mu-plugin/install', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'install_mu_plugin'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        register_rest_route($namespace, '/mu-plugin/remove', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'remove_mu_plugin'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        // Email Customization Routes
        register_rest_route($namespace, '/email-customization', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_email_customization'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ],
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'save_email_customization'],
                'permission_callback' => [$this, 'check_admin_permissions'],
                'args' => [
                    'company_name' => [
                        'type' => 'string',
                        'description' => __('Company name for email branding', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function($param, $_request, $_key) {
                            return strlen($param) <= 100;
                        }
                    ],
                    'from_name' => [
                        'type' => 'string',
                        'description' => __('From name for emails', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function($param, $_request, $_key) {
                            return strlen($param) <= 100;
                        }
                    ],
                    'logo_url' => [
                        'type' => 'string',
                        'format' => 'uri',
                        'description' => __('Logo URL for email header', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'esc_url_raw',
                        'validate_callback' => function($param, $_request, $_key) {
                            return empty($param) || filter_var($param, FILTER_VALIDATE_URL);
                        }
                    ],
                    'logo_height' => [
                        'type' => 'integer',
                        'description' => __('Logo height in pixels', 'wpdebugtoolkit'),
                        'minimum' => 20,
                        'maximum' => 200
                    ],
                    'brand_color' => [
                        'type' => 'string',
                        'description' => __('Brand color (hex)', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'sanitize_hex_color',
                        'validate_callback' => function($param, $_request, $_key) {
                            return empty($param) || preg_match('/^#[a-f0-9]{6}$/i', $param);
                        }
                    ],
                    'support_email' => [
                        'type' => 'string',
                        'format' => 'email',
                        'description' => __('Support email address', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'sanitize_email',
                        'validate_callback' => function($param, $_request, $_key) {
                            return empty($param) || is_email($param);
                        }
                    ],
                    'support_url' => [
                        'type' => 'string',
                        'format' => 'uri',
                        'description' => __('Support URL', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'esc_url_raw',
                        'validate_callback' => function($param, $_request, $_key) {
                            return empty($param) || filter_var($param, FILTER_VALIDATE_URL);
                        }
                    ],
                    'email_intro' => [
                        'type' => 'string',
                        'description' => __('Custom email introduction text', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'sanitize_textarea_field',
                        'validate_callback' => function($param, $_request, $_key) {
                            return strlen($param) <= 500;
                        }
                    ],
                    'recovery_button_text' => [
                        'type' => 'string',
                        'description' => __('Recovery button text', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function($param, $_request, $_key) {
                            return strlen($param) <= 50;
                        }
                    ],
                    'recovery_description' => [
                        'type' => 'string',
                        'description' => __('Recovery section description', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'sanitize_textarea_field',
                        'validate_callback' => function($param, $_request, $_key) {
                            return strlen($param) <= 300;
                        }
                    ],
                    'footer_text' => [
                        'type' => 'string',
                        'description' => __('Custom footer text', 'wpdebugtoolkit'),
                        'sanitize_callback' => 'sanitize_textarea_field',
                        'validate_callback' => function($param, $_request, $_key) {
                            return strlen($param) <= 500;
                        }
                    ],
                    'button_style' => [
                        'type' => 'string',
                        'description' => __('Button style', 'wpdebugtoolkit'),
                        'enum' => ['gradient', 'solid', 'outlined']
                    ],
                    'email_width' => [
                        'type' => 'string',
                        'description' => __('Email width', 'wpdebugtoolkit'),
                        'enum' => ['narrow', 'standard', 'wide']
                    ],
                    'font_family' => [
                        'type' => 'string',
                        'description' => __('Font family', 'wpdebugtoolkit'),
                        'enum' => ['system', 'arial', 'helvetica', 'georgia', 'verdana']
                    ],
                    'white_label_mode' => [
                        'type' => 'boolean',
                        'description' => __('Hide plugin attribution', 'wpdebugtoolkit')
                    ],
                    'include_recovery' => [
                        'type' => 'boolean',
                        'description' => __('Include recovery mode section', 'wpdebugtoolkit')
                    ]
                ]
            ]
        ]);

        register_rest_route($namespace, '/email-customization/reset', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'reset_email_customization'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        register_rest_route($namespace, '/email-customization/preview', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'preview_email_customization'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);

        register_rest_route($namespace, '/email-customization/test', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'test_email_customization'],
                'permission_callback' => [$this, 'check_admin_permissions']
            ]
        ]);
    }

    /**
     * Get debug settings
     */
    public function get_settings(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $debug_manager = self::get_service('debug_manager');
            if ($debug_manager) {
                $data = $debug_manager->get_settings();
            } else {
                $data = [
                    'debug_enabled' => false,
                    'debug_display' => false,
                    'debug_log' => false,
                    'savequeries' => false
                ];
                Error_Handler::log('Debug manager not available in get_settings', 'Core', 'warning');
            }

            $viewer_manager = self::get_service('viewer_manager');
            if ($viewer_manager) {
                $data['viewer_installed'] = $viewer_manager->is_installed();
            } else {
                $data['viewer_installed'] = false;
            }

            return $this->handle_response(['data' => $data]);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core');
            return $this->handle_error($e, 'Failed to get settings');
        }
    }

    /**
     * Update debug settings
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function update_settings(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $debug_manager = self::get_service('debug_manager');
            $debug_manager->update_settings($request->get_params());

            $data = [
                'message' => __('Settings updated successfully', 'wpdebugtoolkit'),
                'settings' => $debug_manager->get_settings()
            ];

            $config_warning = $debug_manager->get_last_config_warning();
            if ($config_warning) {
                $data['config_warning'] = $config_warning;
            }

            return $this->handle_response($data);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to update settings', 400);
        }
    }

    public function setup_viewer(\WP_REST_Request $request): \WP_REST_Response {
        try {
            if (ob_get_level()) {
                ob_clean();
            }

            // Check if at least one viewer module is licensed (viewer OR query atm)
            $has_viewer = Module_Registry::is_module_licensed(Module_Registry::MODULE_VIEWER);
            $has_query = Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY);

            if (!$has_viewer && !$has_query) {
                return $this->handle_error(new \Exception('You need at least one viewer module (Error Log Viewer or Database Queries) to install the viewer app.'), 'Setup Viewer', 402);
            }

            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $result = $this->viewer_manager->setup();

            clear_caching_plugins_cache();

            return $this->handle_response([
                'message' => __('Viewer setup successfully', 'wpdebugtoolkit'),
                'success' => $result
            ]);
        } catch (\Exception $e) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }

            return $this->handle_error($e, 'Failed to setup viewer', 500);
        }
    }

    /**
     * Remove viewer
     * @param \WP_REST_Request $request The REST request
     * @return \WP_REST_Response|\WP_Error
     */
    public function remove_viewer($request = null) {
        try {
            if (ob_get_level()) {
                ob_clean();
            }

            // Check if at least one viewer module is licensed 
            $has_viewer = Module_Registry::is_module_licensed(Module_Registry::MODULE_VIEWER);
            $has_query = Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY);

            if (!$has_viewer && !$has_query) {
                return $this->handle_error(new \Exception('You need at least one viewer module (Error Log Viewer or Database Queries) to manage the viewer app.'), 'Remove Viewer', 402);
            }

            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $result = $this->viewer_manager->remove();

            $debug_manager = self::get_service('debug_manager');
            if ($result && $debug_manager) {
                $debug_manager->update_settings([
                    'debug_enabled' => false,
                    'debug_log' => false
                ]);
            }

            clear_caching_plugins_cache();

            return $this->handle_response([
                'message' => __('Viewer removed successfully', 'wpdebugtoolkit'),
                'success' => $result
            ]);
        } catch (\Exception $e) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }

            return $this->handle_error($e, 'Failed to remove viewer', 500);
        }
    }

    /**
     * Reinstall viewer (overwrite files without prompting for password).
     *
     * @param \WP_REST_Request $request The REST request
     * @return \WP_REST_Response|\WP_Error
     */
    public function reinstall_viewer(\WP_REST_Request $request) {
        try {
            if (ob_get_level()) {
                ob_clean();
            }

            $has_viewer = Module_Registry::is_module_licensed(Module_Registry::MODULE_VIEWER);
            $has_query = Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY);

            if (!$has_viewer && !$has_query) {
                return $this->handle_error(new \Exception('You need at least one viewer module (Error Log Viewer or Database Queries) to manage the viewer app.'), 'Reinstall Viewer', 402);
            }

            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $result = $this->viewer_manager->reinstall();

            clear_caching_plugins_cache();

            return $this->handle_response([
                'message' => __('Viewer reinstalled successfully', 'wpdebugtoolkit'),
                'success' => $result
            ]);
        } catch (\Exception $e) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }

            return $this->handle_error($e, 'Failed to reinstall viewer', 500);
        }
    }

    /**
     * Setup viewer
     *
     * @param \WP_REST_Request
     */
    public function setup_viewer_with_password(\WP_REST_Request $request): \WP_REST_Response {
        try {
            if (ob_get_level()) {
                ob_clean();
            }

            // Check if at least one viewer module is licensed 
            $has_viewer = Module_Registry::is_module_licensed(Module_Registry::MODULE_VIEWER);
            $has_query = Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY);

            if (!$has_viewer && !$has_query) {
                return $this->handle_error(new \Exception('You need at least one viewer module (Error Log Viewer or Database Queries) to install the viewer app.'), 'Setup Viewer with Password', 402);
            }

            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $password = $request->get_param('password');

            // Hash and store password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            update_option('debug_toolkit_viewer_password_hash', $password_hash);

            update_option('debug_toolkit_viewer_password_protection_enabled', true);

            $this->update_auth_file();

            $result = $this->viewer_manager->setup();

            $this->update_auth_file();

            clear_caching_plugins_cache();

            return $this->handle_response([
                'message' => __('Viewer setup with password completed successfully', 'wpdebugtoolkit'),
                'success' => $result
            ]);
        } catch (\Exception $e) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }

            return $this->handle_error($e, 'Failed to setup viewer with password', 500);
        }
    }

    public function get_health_check(): \WP_REST_Response {
        try {
            $health_check = self::get_service('health_check');
            if (!$health_check) {
                return $this->handle_response($this->create_basic_health_data());
            }

            delete_transient(Constants::DBTK_CACHE_KEYS['HEALTH_CHECK']);

            try {
                $data = $health_check->get_simplified_health_data();
                
                $response_data = [
                    'success' => true,
                    'wp_health' => $data['wp_health'] ?? [
                        'good' => 0,
                        'recommended' => 0,
                        'critical' => 0,
                        'test_results' => []
                    ],
                    'debug_checks' => $data['debug_checks'] ?? [],
                    'test_results' => $data['wp_health']['test_results'] ?? []
                ];
                
                return new \WP_REST_Response($response_data, 200);
            } catch (\Throwable $e) {
                return $this->handle_response($this->create_basic_health_data());
            }
        } catch (\Throwable $e) {
            return $this->handle_response($this->create_basic_health_data());
        }
    }
    
    /**
     * Create basic health data 
     *
     * @return array
     */
    private function create_basic_health_data() {
        return [
            'wp_health' => [
                'good' => 0,
                'recommended' => 0,
                'critical' => 0,
                'test_results' => [
                    'basic_check' => [
                        'status' => 'warning',
                        'label' => __('Health Check', 'wpdebugtoolkit'),
                        'message' => __('Basic health check - limited functionality', 'wpdebugtoolkit')
                    ]
                ]
            ],
            'debug_checks' => [
                'debug_mode' => [
                    'status' => defined('WP_DEBUG') && WP_DEBUG ? 'good' : 'warning',
                    'badge' => __('Debug Mode', 'wpdebugtoolkit'),
                    'message' => defined('WP_DEBUG') && WP_DEBUG 
                        ? __('Debug mode is enabled', 'wpdebugtoolkit')
                        : __('Debug mode is disabled', 'wpdebugtoolkit'),
                ],
                'error_logging' => [
                    'status' => defined('WP_DEBUG_LOG') && WP_DEBUG_LOG ? 'good' : 'warning',
                    'badge' => __('Error Logging', 'wpdebugtoolkit'),
                    'message' => defined('WP_DEBUG_LOG') && WP_DEBUG_LOG
                        ? __('Error logging is enabled', 'wpdebugtoolkit')
                        : __('Error logging is disabled', 'wpdebugtoolkit'),
                ]
            ]
        ];
    }

    /**
     * Get license status
     */
    public function get_license_status(\WP_REST_Request $request): \WP_REST_Response {
        try {

            $result = self::get_service('license_manager')->get_license_status();

            // Add modular licensing information
            $licensed_modules = Module_Registry::get_licensed_modules();
            $license_tier = Module_Registry::get_license_tier();

            // Merge modular info with legacy response
            $result['modules'] = $licensed_modules;
            $result['tier'] = $license_tier;
            $result['has_viewer'] = Module_Registry::is_module_licensed(Module_Registry::MODULE_VIEWER);
            $result['has_query'] = Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY);
            $result['has_email'] = Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL);
            $result['supports_future'] = Module_Registry::supports_future_modules();

            return $this->handle_response($result);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Get License Status');
        }
    }

    /**
     * Activate license
     *
     * @param \WP_REST_Request $request The request
     * @return \WP_REST_Response The response
     */
    public function activate_license(\WP_REST_Request $request): \WP_REST_Response {
        try {

            $license_key = $request->get_param('license_key');

            // Use new modular licensing activation
            $result = self::get_service('license_manager')->activate_license_modular($license_key);

            if (!$result['success']) {
                return new \WP_REST_Response($result, 400);
            }

            Module_Registry::clear_cache();

            return $this->handle_response($result);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'License Activation');
        }
    }

    /**
     * Get license details
     */
    public function get_license_details(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $result = self::get_service('license_manager')->get_license_details();
            
            if (!$result['success']) {
                return $this->handle_error(
                    new \Exception($result['error'] ?? __('Failed to retrieve license details', 'wpdebugtoolkit')),
                    'Get License Details',
                    404
                );
            }

            return $this->handle_response([
                'details' => $result['details']
            ]);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Get License Details');
        }
    }

    /**
     * Deactivate license
     */
    public function deactivate_license(): \WP_REST_Response {
        try {

            $result = self::get_service('license_manager')->deactivate_license_modular();

            if (!$result['success']) {
                return $this->handle_error(
                    new \Exception($result['error'] ?? __('License deactivation failed', 'wpdebugtoolkit')),
                    'License Deactivation',
                    400
                );
            }

            Module_Registry::clear_cache();

            return $this->handle_response([
                'message' => $result['message']
            ]);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'License Deactivation', 400);
        }
    }

    /**
     * Validate file path
     */
    public function validate_file_path(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $path = $request->get_param('path');
            $type = $request->get_param('type');
            
            if (empty($path)) {
                return $this->handle_response([
                    'valid' => false,
                    'message' => __('Path cannot be empty', 'wpdebugtoolkit'),
                    'exists' => false,
                    'writable' => false
                ]);
            }
            
            $normalized_path = str_replace('\\', '/', $path);
            
            $requires_override = false;

            // Enhanced security validation
            $security_check = $this->validate_path_security($normalized_path);
            if (!$security_check['valid']) {
                if ($type === 'log' && ($security_check['code'] ?? '') === 'outside_allowed_dirs') {
                    $requires_override = true;
                } else {
                    return $this->handle_response([
                        'valid' => false,
                        'message' => $security_check['message'],
                        'exists' => false,
                        'writable' => false
                    ]);
                }
            }
            
            $file_exists = file_exists($normalized_path);
            $is_writable = false;
            $parent_writable = false;
            
            if ($file_exists) {
                $is_writable = is_writable($normalized_path);
            } else {
                $parent_dir = dirname($normalized_path);
                $parent_writable = is_dir($parent_dir) && is_writable($parent_dir);
            }
            
            $is_valid = false;
            
            if ($type === 'config') {
                if ($file_exists && is_readable($normalized_path)) {
                    $content = @file_get_contents($normalized_path);
                    if ($content !== false && strpos($content, 'wp-settings.php') !== false) {
                        $is_valid = true;
                        $message = __('Valid WordPress configuration file', 'wpdebugtoolkit');
                    } else {
                        $message = __('File exists but does not appear to be a valid WordPress config file', 'wpdebugtoolkit');
                    }
                } else {
                    $message = $file_exists ? __('Config file exists but is not readable', 'wpdebugtoolkit') : __('Config file not found', 'wpdebugtoolkit');
                }
            } else {
                $is_allowed = Filesystem_Utils::is_allowed_log_path($normalized_path, false);

                if ($requires_override) {
                    $is_valid = false;
                    $message = __('This path is outside standard WordPress directories. Confirm the override to continue.', 'wpdebugtoolkit');
                } elseif ($is_allowed) {
                    if ($file_exists && $is_writable) {
                        $is_valid = true;
                        $message = __('Log file exists and is writable', 'wpdebugtoolkit');
                    } elseif (!$file_exists && $parent_writable) {
                        $is_valid = true;
                        $message = __('Log file does not exist but can be created', 'wpdebugtoolkit');
                    } else {
                        $message = $file_exists ? __('Log file exists but is not writable', 'wpdebugtoolkit') : __('Log file path is not writable', 'wpdebugtoolkit');
                    }
                } else {
                    $requires_override = true;
                    $is_valid = false;
                    $message = __('This path is outside standard WordPress directories. Confirm the override to continue.', 'wpdebugtoolkit');
                }
            }
            
            return $this->handle_response([
                'valid' => $is_valid,
                'message' => $message,
                'exists' => $file_exists,
                'writable' => $is_writable || $parent_writable,
                'normalized_path' => $normalized_path,
                'requires_override' => $requires_override,
            ]);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Path Validation');
        }
    }

    /**
     * Enhanced path security validation
     *
     * @param string $path The path to validate
     * @return array Validation result with 'valid' boolean and 'message' string
     */
    private function validate_path_security(string $path): array {

        if (strpos($path, "\0") !== false) {
                return [
                    'valid' => false,
                    'message' => __('Path contains null bytes', 'wpdebugtoolkit'),
                    'code' => 'null_bytes'
                ];
        }

        // Check for excessive directory traversal patterns
            if (preg_match('#(\.\./).*\.\./|/\.\./.*\.\./|^\.\./.*/\.\./#', $path)) {
                return [
                    'valid' => false,
                    'message' => __('Excessive directory traversal detected', 'wpdebugtoolkit'),
                    'code' => 'traversal'
                ];
        }

        // Resolve ALL paths (relative or absolute) to absolute paths
        $real_path = realpath($path);

        // If file doesn't exist yet, try resolving parent directory
        if ($real_path === false) {
            $parent_dir = dirname($path);
            $filename = basename($path);
            $real_parent = realpath($parent_dir);

            if ($real_parent !== false) {
                // Reconstruct path with real parent directory
                $real_path = $real_parent . DIRECTORY_SEPARATOR . $filename;
            } else {
                return [
                    'valid' => false,
                    'message' => __('Invalid path structure', 'wpdebugtoolkit'),
                    'code' => 'invalid_structure'
                ];
            }
        }

        // Define allowed directory prefixes
        $wp_dir = ABSPATH;
        $wp_content_dir = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : $wp_dir . 'wp-content';

        $allowed_prefixes = [
            realpath($wp_dir),
            realpath($wp_content_dir),
            realpath(dirname($wp_dir)), 
        ];

        // Remove any null entries from realpath failures
        $allowed_prefixes = array_filter($allowed_prefixes);

        // Validate that resolved path is within allowed directories
        $path_allowed = false;
        $normalized_path = rtrim($real_path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        foreach ($allowed_prefixes as $prefix) {
            $normalized_prefix = rtrim($prefix, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

            // Check for exact match or prefix match with directory separator
            if ($real_path === $prefix || strpos($normalized_path, $normalized_prefix) === 0) {
                $path_allowed = true;
                break;
            }
        }

        if (!$path_allowed) {
            return [
                'valid' => false,
                'message' => __('Path is outside allowed directories', 'wpdebugtoolkit'),
                'code' => 'outside_allowed_dirs'
            ];
        }

        // Check for weird characters/patterns
        if (preg_match('#[<>"|*?]#', $path)) {
            return [
                'valid' => false,
                'message' => __('Path contains invalid characters', 'wpdebugtoolkit'),
                'code' => 'invalid_chars'
            ];
        }

        // Check for control characters
        if (preg_match('#[\x00-\x1F\x7F]#', $path)) {
            return [
                'valid' => false,
                'message' => __('Path contains control characters', 'wpdebugtoolkit'),
                'code' => 'control_chars'
            ];
        }

        // Check for excessively long paths
        if (strlen($path) > 4096) {
            return [
                'valid' => false,
                'message' => __('Path is too long', 'wpdebugtoolkit'),
                'code' => 'path_too_long'
            ];
        }

        return [
            'valid' => true,
            'message' => __('Path is valid', 'wpdebugtoolkit'),
            'code' => null
        ];
    }

    /**
     * Register Site Health tests
     */
    public function register_site_health_tests($tests) {
        $health_check = self::get_service('health_check');
        if (!$health_check) {
            return $tests;
        }

        $tests['direct']['debug_toolkit_debug_mode'] = [
            'label' => __('Debug Mode', 'wpdebugtoolkit'),
            'test'  => [$health_check, 'check_debug_mode'],
        ];

        $tests['direct']['debug_toolkit_error_logging'] = [
            'label' => __('Error Logging', 'wpdebugtoolkit'),
            'test'  => [$health_check, 'check_error_logging'],
        ];

        $tests['direct']['debug_toolkit_error_display'] = [
            'label' => __('Error Display', 'wpdebugtoolkit'),
            'test'  => [$health_check, 'check_error_display'],
        ];

        $tests['direct']['debug_toolkit_log_permissions'] = [
            'label' => __('Debug Log Permissions', 'wpdebugtoolkit'),
            'test'  => [$health_check, 'check_file_permissions'],
        ];

        return $tests;
    }

    // -------------------------------------------------------------------------
    // PROTECTED METHODS
    // -------------------------------------------------------------------------

    /**
     * Constructor.
     */
    protected function __construct() {
        // Initialize Error Handler
        Error_Handler::init_cache_hooks();
        Error_Handler::register_error_handler();

        $this->updater = new Updater(Constants::DBTK_FILE);

        add_action('rest_api_init', [$this, 'register_rest_routes']);

        // Health checks only needed on admin pages
        if (is_admin()) {
            add_filter('site_health_tests', [$this, 'register_site_health_tests']);
        }

        // Query Logger: only init if actively recording or developer override enabled
        try {
            if (Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY)) {
                $recording_active   = get_transient('dbtk_recording_until');
                $developer_override = get_option('dbtk_always_log_queries', false);
                if ($recording_active || $developer_override) {
                    $query_logger = self::get_service('query_logger');
                    $query_logger->init();
                }

                // Clean up legacy option from pre-recording model
                if (get_option('dbtk_query_logging_enabled', false) !== false) {
                    delete_option('dbtk_query_logging_enabled');
                }
            }

            // Recovery Mode Enhancer must register filters early
            if (Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                $this->recovery_mode_enhancer = self::get_service('recovery_mode_enhancer');
            }
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Failed to initialize services in Core constructor');
        }

        // Shareable recording URL handler (lightweight check, no service loading)
        add_action('template_redirect', [$this, 'maybe_handle_recording_url']);
    }

    // -------------------------------------------------------------------------
    // PRIVATE METHODS
    // -------------------------------------------------------------------------

    /**
     * Prevent cloning
     */
    private function __clone() {
        throw new \Exception('Cloning is not allowed');
    }

    /**
     * Prevent unserializing
     */
    public function __wakeup() {
        throw new \Exception('Unserializing is not allowed');
    }
   
    /**
     * Get viewer password status
     *   
     * @return \WP_REST_Response 
     */
    public function get_viewer_password_status(): \WP_REST_Response {
        try {
            $has_password = get_option('debug_toolkit_viewer_password_hash') ? true : false;
            $is_password_protection_enabled = get_option('debug_toolkit_viewer_password_protection_enabled', false);
            
            return $this->handle_response([
                'has_password' => $has_password,
                'is_password_protection_enabled' => $is_password_protection_enabled
            ]);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to get viewer password status');
        }
    }
    
    /**
     * Set viewer password
     *
     * @param \WP_REST_Request $request 
     * @return \WP_REST_Response 
     */
    public function set_viewer_password(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $password = $request->get_param('password');
            $is_password_protection_enabled = $request->get_param('is_password_protection_enabled');
            
            // Preserve existing hash
            if (empty($password) && $is_password_protection_enabled !== null) {

                update_option('debug_toolkit_viewer_password_protection_enabled', (bool)$is_password_protection_enabled);
                
                $this->update_auth_file();
                
                return $this->handle_response([
                    'message' => __('Password protection settings updated successfully', 'wpdebugtoolkit'),
                    'success' => true
                ]);
            }
            
            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                update_option('debug_toolkit_viewer_password_hash', $password_hash);
                
                if ($is_password_protection_enabled !== null) {
                    update_option('debug_toolkit_viewer_password_protection_enabled', (bool)$is_password_protection_enabled);
                }
                
                $this->update_auth_file();
                
                return $this->handle_response([
                    'message' => __('Viewer password set successfully', 'wpdebugtoolkit'),
                    'success' => true
                ]);
            }
            
            return $this->handle_error(
                new \Exception(__('No password or protection status provided', 'wpdebugtoolkit')),
                'Set Viewer Password',
                400
            );
            
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to set viewer password', 400);
        }
    }

    /**
     * Get viewer URL
     *
     * @return \WP_REST_Response
     */
    public function get_viewer_url(): \WP_REST_Response {
        try {
            // Check if at least one viewer module is licensed 
            $has_viewer = Module_Registry::is_module_licensed(Module_Registry::MODULE_VIEWER);
            $has_query = Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY);

            if (!$has_viewer && !$has_query) {
                return $this->handle_error(new \Exception('You need at least one viewer module (Error Log Viewer or Database Queries) to access the viewer app.'), 'Get Viewer URL', 402);
            }

            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $viewer_url = $this->viewer_manager->get_viewer_url();

            return $this->handle_response([
                'custom_url' => $viewer_url,
                'default_url' => Constants::DBTK_VIEWER_DIR,
            ]);

        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to get viewer URL');
        }
    }

    /**
     * Update viewer URL
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function update_viewer_url(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if at least one viewer module is licensed 
            $has_viewer = Module_Registry::is_module_licensed(Module_Registry::MODULE_VIEWER);
            $has_query = Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY);

            if (!$has_viewer && !$has_query) {
                return $this->handle_error(new \Exception('You need at least one viewer module (Error Log Viewer or Database Queries) to manage the viewer app.'), 'Update Viewer URL', 402);
            }

            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $custom_url = $request->get_param('custom_url');
            $result = $this->viewer_manager->update_viewer_url($custom_url);

            if (!$result['success']) {
                return $this->handle_error(new \Exception($result['message']), 'Update Viewer URL', 400);
            }

            return $this->handle_response([
                'message' => $result['message'],
                'custom_url' => $result['url']
            ]);

        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to update viewer URL');
        }
    }

    /**
     * Repair viewer directory permissions
     *
     * Fixes permission issues caused by OPcache or deployment problems.
     *
     * @return \WP_REST_Response
     */
    public function repair_viewer_permissions(): \WP_REST_Response {
        try {
            // Check if at least one viewer module is licensed
            $has_viewer = Module_Registry::is_module_licensed(Module_Registry::MODULE_VIEWER);
            $has_query = Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY);

            if (!$has_viewer && !$has_query) {
                return $this->handle_error(new \Exception('You need at least one viewer module (Error Log Viewer or Database Queries) to repair the viewer.'), 'Repair Viewer', 402);
            }

            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $result = $this->viewer_manager->repair_permissions();

            if (!$result['success']) {
                return $this->handle_error(new \Exception($result['message']), 'Repair Viewer Permissions', 400);
            }

            return $this->handle_response($result);

        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to repair viewer permissions');
        }
    }

    /**
     * Get viewer IP binding status
     *
     * @return \WP_REST_Response
     */
    public function get_viewer_ip_binding(): \WP_REST_Response {
        try {
            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $result = $this->viewer_manager->get_ip_binding_status();

            if (!$result['success']) {
                return $this->handle_error(new \Exception($result['message'] ?? 'Unknown error'), 'Get IP Binding Status', 400);
            }

            return $this->handle_response($result);

        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to get IP binding status');
        }
    }

    /**
     * Update viewer IP binding status
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function update_viewer_ip_binding(\WP_REST_Request $request): \WP_REST_Response {
        try {
            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $disabled = $request->get_param('disabled');
            $result = $this->viewer_manager->set_ip_binding_status($disabled);

            if (!$result['success']) {
                return $this->handle_error(new \Exception($result['message'] ?? 'Unknown error'), 'Update IP Binding Status', 400);
            }

            return $this->handle_response($result);

        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to update IP binding status');
        }
    }

    /**
     * Get viewer rate-limited IPs.
     *
     * @return \WP_REST_Response
     */
    public function get_viewer_rate_limits(): \WP_REST_Response {
        try {
            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $result = $this->viewer_manager->get_rate_limited_ips();

            if (!$result['success']) {
                return $this->handle_error(new \Exception($result['message'] ?? 'Unknown error'), 'Get Rate Limits', 400);
            }

            return $this->handle_response($result);

        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to get rate limits');
        }
    }

    /**
     * Clear viewer rate limits for a specific IP or all IPs.
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function clear_viewer_rate_limits(\WP_REST_Request $request): \WP_REST_Response {
        try {
            if (!$this->viewer_manager) {
                $this->viewer_manager = self::get_service('viewer_manager');

                if (!$this->viewer_manager) {
                    $this->viewer_manager = new Services\Viewer_Manager();
                }
            }

            $ip = $request->get_param('ip') ?? '';
            $result = $this->viewer_manager->clear_rate_limits($ip);

            if (!$result['success']) {
                return $this->handle_error(new \Exception($result['message'] ?? 'Unknown error'), 'Clear Rate Limits', 400);
            }

            return $this->handle_response($result);

        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to clear rate limits');
        }
    }

    /**
     * Test config file writability (non-destructive)
     *
     * @return \WP_REST_Response
     */
    public function test_config_writability(): \WP_REST_Response {
        try {
            $debug_manager = self::get_service('debug_manager');
            $result = $debug_manager->test_config_writability();

            if (!$result['success']) {
                return $this->handle_error(new \Exception($result['message']), 'Test Config Writability', 400);
            }

            return $this->handle_response($result);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to test config writability');
        }
    }

    /**
     * Get current log level and available levels
     *
     * @return \WP_REST_Response
     */
    public function get_log_level(): \WP_REST_Response {
        try {
            $current_level = Error_Handler::get_current_log_level();
            $available_levels = Error_Handler::get_available_log_levels();
            
            return $this->handle_response([
                'current_level' => $current_level,
                'available_levels' => $available_levels
            ]);
            
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to get log level');
        }
    }

    /**
     * Update log level
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function update_log_level(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $level = $request->get_param('level');
            $result = Error_Handler::set_log_level(strtolower($level));
            
            if (!$result) {
                return $this->handle_error(new \Exception('Failed to update log level'), 'Update Log Level', 400);
            }
            
            return $this->handle_response([
                'message' => 'Log level updated successfully',
                'current_level' => $level
            ]);
            
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to update log level');
        }
    }

    /**
     * Get admin UI settings
     *
     * @return \WP_REST_Response
     */
    public function get_admin_ui_settings(): \WP_REST_Response {
        try {
            $settings = [
                'menu_location' => get_option('wpdebugtoolkit_menu_location', 'top-level'),
                'show_admin_bar' => (bool) get_option('wpdebugtoolkit_show_admin_bar', false),
                'show_partner_discounts' => (bool) get_option('wpdebugtoolkit_show_partner_discounts', true),
            ];

            return $this->handle_response(['data' => $settings]);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to get admin UI settings');
        }
    }

    /**
     * Update admin UI settings
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function update_admin_ui_settings(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $params = $request->get_params();
            $updated = [];

            if (isset($params['menu_location'])) {
                update_option('wpdebugtoolkit_menu_location', $params['menu_location']);
                $updated['menu_location'] = $params['menu_location'];
            }

            if (isset($params['show_admin_bar'])) {
                update_option('wpdebugtoolkit_show_admin_bar', $params['show_admin_bar']);
                $updated['show_admin_bar'] = $params['show_admin_bar'];
            }

            if (isset($params['show_partner_discounts'])) {
                update_option('wpdebugtoolkit_show_partner_discounts', $params['show_partner_discounts']);
                $updated['show_partner_discounts'] = $params['show_partner_discounts'];
            }

            return $this->handle_response([
                'message' => __('Admin UI settings updated successfully', 'wpdebugtoolkit'),
                'data' => $updated
            ]);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Failed to update admin UI settings', 400);
        }
    }

    /**
     * Create or update auth file
     *
     * @return bool
     */
    private function update_auth_file() {
        try {
            $auth_service = self::get_service('auth_service');
            $viewer_directory = $auth_service->get_viewer_directory_path();
            
            return $auth_service->update_auth_file($viewer_directory, true);
            
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Update Auth File');
            return false;
        }
    }

    /**
     * Read auth file data 
     *
     * @return array|null
     */
    private function read_auth_file() {
        try {
            $auth_service = self::get_service('auth_service');
            $viewer_directory = $auth_service->get_viewer_directory_path();
            
            return $auth_service->read_auth_file($viewer_directory);
            
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Read Auth File');
            return null;
        }
    }

    /**
     * Get query logger status
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_Error|\WP_REST_Response
     */
    public function get_query_logger_status(\WP_REST_Request $request) {
        try {
            // Check if query module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY)) {
                return new \WP_Error(
                    'module_not_licensed',
                    'Database Queries module is not licensed. Please activate a license with the query module.',
                    ['status' => 402]
                );
            }

            $query_logger = self::get_service('query_logger');
            $statistics = $query_logger->get_statistics();

            if (!$statistics['success']) {
                return new \WP_Error(
                    'query_logger_error',
                    $statistics['error'] ?? 'Failed to get query logger status',
                    ['status' => 500]
                );
            }

            return new \WP_REST_Response($statistics, 200);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Get Query Logger Status');
            return new \WP_Error(
                'query_logger_error',
                'Failed to get query logger status: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Enable query logger
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_Error|\WP_REST_Response
     */
    public function enable_query_logger(\WP_REST_Request $request) {
        try {
            // Check if query module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY)) {
                return new \WP_Error(
                    'module_not_licensed',
                    'Database Queries module is not licensed. Please activate a license with the query module.',
                    ['status' => 402]
                );
            }

            $query_logger = self::get_service('query_logger');
            $result = $query_logger->enable();

            if (!$result) {
                return new \WP_Error(
                    'query_logger_error',
                    'Failed to enable query logger',
                    ['status' => 500]
                );
            }

            return new \WP_REST_Response([
                'success' => true,
                'message' => 'Query logger enabled successfully'
            ], 200);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Enable Query Logger');
            return new \WP_Error(
                'query_logger_error',
                'Failed to enable query logger: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Disable query logger
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_Error|\WP_REST_Response
     */
    public function disable_query_logger(\WP_REST_Request $request) {
        try {
            // Check if query module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY)) {
                return new \WP_Error(
                    'module_not_licensed',
                    'Database Queries module is not licensed. Please activate a license with the query module.',
                    ['status' => 402]
                );
            }

            $query_logger = self::get_service('query_logger');
            $result = $query_logger->disable();

            if (!$result) {
                return new \WP_Error(
                    'query_logger_error',
                    'Failed to disable query logger',
                    ['status' => 500]
                );
            }

            return new \WP_REST_Response([
                'success' => true,
                'message' => 'Query logger disabled successfully'
            ], 200);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Disable Query Logger');
            return new \WP_Error(
                'query_logger_error',
                'Failed to disable query logger: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Get query statistics
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_Error|\WP_REST_Response
     */
    public function get_query_statistics(\WP_REST_Request $request) {
        try {
            // Check if query module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY)) {
                return new \WP_Error(
                    'module_not_licensed',
                    'Database Queries module is not licensed. Please activate a license with the query module.',
                    ['status' => 402]
                );
            }

            $query_logger = self::get_service('query_logger');
            $statistics = $query_logger->get_statistics();

            if (!$statistics['success']) {
                return new \WP_Error(
                    'query_logger_error',
                    $statistics['error'] ?? 'Failed to get query statistics',
                    ['status' => 500]
                );
            }

            return new \WP_REST_Response($statistics, 200);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Get Query Statistics');
            return new \WP_Error(
                'query_logger_error',
                'Failed to get query statistics: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Get recent queries
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_Error|\WP_REST_Response
     */
    public function get_recent_queries(\WP_REST_Request $request) {
        try {
            $limit = $request->get_param('limit') ?: 10;
            $query_logger = self::get_service('query_logger');
            $result = $query_logger->get_recent_queries($limit);
            
            if (!$result['success']) {
                return new \WP_Error(
                    'query_logger_error',
                    $result['error'] ?? 'Failed to get recent queries',
                    ['status' => 500]
                );
            }
            
            return new \WP_REST_Response($result, 200);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Get Recent Queries');
            return new \WP_Error(
                'query_logger_error',
                'Failed to get recent queries: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Clear query log
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_Error|\WP_REST_Response
     */
    public function clear_query_log(\WP_REST_Request $request) {
        try {
            // Check if query module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY)) {
                return new \WP_Error(
                    'module_not_licensed',
                    'Database Queries module is not licensed. Please activate a license with the query module.',
                    ['status' => 402]
                );
            }

            $query_logger = self::get_service('query_logger');
            $result = $query_logger->clear_log();

            if (!$result['success']) {
                return new \WP_Error(
                    'query_logger_error',
                    $result['error'] ?? 'Failed to clear query log',
                    ['status' => 500]
                );
            }

            return new \WP_REST_Response($result, 200);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Clear Query Log');
            return new \WP_Error(
                'query_logger_error',
                'Failed to clear query log: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Clear all query logs
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_Error|\WP_REST_Response
     */
    public function clear_all_query_logs(\WP_REST_Request $request) {
        try {
            // Check if query module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY)) {
                return new \WP_Error(
                    'module_not_licensed',
                    'Database Queries module is not licensed. Please activate a license with the query module.',
                    ['status' => 402]
                );
            }

            $query_logger = self::get_service('query_logger');
            $result = $query_logger->clear_all_logs();

            if (!$result['success']) {
                return new \WP_Error(
                    'query_logger_error',
                    $result['error'] ?? 'Failed to clear query logs',
                    ['status' => 500]
                );
            }

            return new \WP_REST_Response($result, 200);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Clear All Query Logs');
            return new \WP_Error(
                'query_logger_error',
                'Failed to clear query logs: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Start a time-limited query recording session.
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function start_query_recording(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $duration = (int) $request->get_param('duration');
            $shareable = (bool) $request->get_param('shareable');
            $tag = (string) $request->get_param('tag');

            $query_logger = self::get_service('query_logger');
            if (!$query_logger) {
                return $this->handle_error(new \Exception('Query logger not available'), 'Start Recording', 500);
            }

            if ($shareable) {
                // Don't start recording now — it starts when the shareable URL is triggered
                $handler = self::get_service('recording_url_handler');
                if (!$handler) {
                    return $this->handle_error(new \Exception('Recording URL handler not available'), 'Start Recording', 500);
                }
                $shareable_data = $handler->create_shareable_recording([
                    'duration'       => $duration,
                    'max_uses'       => (int) $request->get_param('max_uses'),
                    'expires_in'     => (int) $request->get_param('expires_in'),
                    'allow_download' => (bool) $request->get_param('allow_download'),
                    'tag'            => $tag,
                ]);
                $result = [
                    'recording' => [
                        'recording'           => false,
                        'waiting_for_trigger' => true,
                        'duration'            => $duration,
                    ],
                    'shareable' => $shareable_data,
                ];
            } else {
                $result = ['recording' => $query_logger->start_recording($duration, '', $tag)];
            }

            return $this->handle_response($result);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Start Recording', 400);
        }
    }

    /**
     * Stop an active recording session.
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function stop_query_recording(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $query_logger = self::get_service('query_logger');
            if (!$query_logger) {
                return $this->handle_error(new \Exception('Query logger not available'), 'Stop Recording', 500);
            }

            $query_logger->stop_recording();

            return $this->handle_response(['message' => __('Recording stopped', 'wpdebugtoolkit')]);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Stop Recording', 500);
        }
    }

    /**
     * Get the current recording status.
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function get_query_recording_status(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $query_logger = self::get_service('query_logger');
            if (!$query_logger) {
                return $this->handle_response([
                    'active' => false,
                    'expires_at' => null,
                    'remaining_seconds' => null,
                ]);
            }

            return $this->handle_response($query_logger->get_recording_status());
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Recording Status', 500);
        }
    }

    /**
     * Get always-log-queries developer override status.
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function get_always_log_queries_status(\WP_REST_Request $request): \WP_REST_Response {
        return $this->handle_response([
            'enabled' => (bool) get_option('dbtk_always_log_queries', false),
        ]);
    }

    /**
     * Set always-log-queries developer override.
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function set_always_log_queries(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $enabled = (bool) $request->get_param('enabled');
            update_option('dbtk_always_log_queries', $enabled);

            $debug_manager = self::get_service('debug_manager');
            if ($debug_manager) {
                if ($enabled) {
                    $debug_manager->update_settings([
                        'savequeries'           => true,
                        'enhanced_query_logging' => true,
                    ]);
                } else {
                    // Only disable if no active recording
                    $recording_active = get_transient('dbtk_recording_until');
                    if (!$recording_active) {
                        $debug_manager->update_settings([
                            'savequeries'           => false,
                            'enhanced_query_logging' => false,
                        ]);
                    }
                }
            }

            return $this->handle_response(['enabled' => $enabled]);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Always Log Queries', 500);
        }
    }

    /**
     * Handle public recording URL requests.
     *
     * Lightweight check for ?wpdt-record parameter before loading the service.
     */
    public function maybe_handle_recording_url(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!isset($_GET['wpdt-record']) || !isset($_GET['secret'])) {
            return;
        }

        if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_QUERY)) {
            return;
        }

        $handler = self::get_service('recording_url_handler');
        if ($handler) {
            $handler->handle_public_request();
        }
    }

    /**
     * Get debug log file statistics
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_Error|\WP_REST_Response
     */
    public function get_debug_log_stats(\WP_REST_Request $request) {
        try {
            $debug_log_path = Filesystem_Utils::get_debug_log_path();
            $stats = [
                'file_exists' => file_exists($debug_log_path),
                'file_path' => $debug_log_path,
                'file_size' => 0,
                'file_size_human' => size_format(0),
                'last_modified' => null,
                'last_modified_human' => null
            ];
            
            if (file_exists($debug_log_path)) {
                $file_size = filesize($debug_log_path);
                $last_modified = filemtime($debug_log_path);
                
                $stats['file_size'] = $file_size;
                $stats['file_size_human'] = size_format($file_size);
                $stats['last_modified'] = $last_modified;
                $stats['last_modified_human'] = $last_modified ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), $last_modified) : null;
            }
            
            return new \WP_REST_Response([
                'success' => true,
                'data' => $stats
            ], 200);
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Get Debug Log Stats');
            return new \WP_Error(
                'debug_log_error',
                'Failed to get debug log stats: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Clear debug log
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_Error|\WP_REST_Response
     */
    public function clear_debug_log(\WP_REST_Request $request) {
        try {
            $debug_manager = self::get_service('debug_manager');
            $result = $debug_manager->clear_log();

            if ($result !== false) {
                return new \WP_REST_Response([
                    'success' => true,
                    'message' => 'Debug log cleared successfully'
                ], 200);
            } else {
                return new \WP_Error(
                    'debug_log_error',
                    'Failed to clear debug log',
                    ['status' => 500]
                );
            }
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Core - Clear Debug Log');
            return new \WP_Error(
                'debug_log_error',
                'Failed to clear debug log: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Get all settings from Settings_Manager
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function get_all_settings(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $settings_manager = self::get_service('settings_manager');
            $settings = $settings_manager->get_all_settings();

            return $this->handle_response([
                'success' => true,
                'settings' => $settings,
            ]);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Get All Settings');
        }
    }

    /**
     * Update log retention settings
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function update_log_retention(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $settings_manager = self::get_service('settings_manager');

            $params = [];
            if ($request->has_param('query_log_retention_days')) {
                $params['query_log_retention_days'] = $request->get_param('query_log_retention_days');
            }
            if ($request->has_param('error_log_retention_days')) {
                $params['error_log_retention_days'] = $request->get_param('error_log_retention_days');
            }
            if ($request->has_param('auto_cleanup_enabled')) {
                $params['auto_cleanup_enabled'] = $request->get_param('auto_cleanup_enabled');
            }
            if ($request->has_param('error_log_max_size_mb')) {
                $params['error_log_max_size_mb'] = $request->get_param('error_log_max_size_mb');
            }
            if ($request->has_param('query_log_max_size_mb')) {
                $params['query_log_max_size_mb'] = $request->get_param('query_log_max_size_mb');
            }
            if ($request->has_param('error_log_cleanup_method')) {
                $params['error_log_cleanup_method'] = $request->get_param('error_log_cleanup_method');
            }
            if ($request->has_param('archived_log_retention_days')) {
                $params['archived_log_retention_days'] = $request->get_param('archived_log_retention_days');
            }
            if ($request->has_param('error_log_truncate_keep_mb')) {
                $params['error_log_truncate_keep_mb'] = $request->get_param('error_log_truncate_keep_mb');
            }

            $result = $settings_manager->update_log_retention($params);

            return $this->handle_response($result);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Update Log Retention');
        }
    }

    /**
     * Update PHP limits settings
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    /**
     * Update memory limit setting
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function update_memory_limit(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $settings_manager = self::get_service('settings_manager');

            $params = [
                'enabled' => $request->get_param('enabled'),
                'memory_limit' => $request->get_param('memory_limit'),
            ];

            $result = $settings_manager->update_memory_limit($params);

            return $this->handle_response($result);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Update Memory Limit');
        }
    }

    /**
     * Update upload limit setting
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function update_upload_limit(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $settings_manager = self::get_service('settings_manager');

            $params = [
                'enabled' => $request->get_param('enabled'),
                'upload_max_filesize' => $request->get_param('upload_max_filesize'),
            ];

            $result = $settings_manager->update_upload_limit($params);

            return $this->handle_response($result);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Update Upload Limit');
        }
    }

    /**
     * Trigger manual log cleanup
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function trigger_manual_cleanup(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $settings_manager = self::get_service('settings_manager');
            $result = $settings_manager->trigger_manual_cleanup();

            return $this->handle_response($result);
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Manual Cleanup');
        }
    }

    /**
     * Get notification settings
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function get_notification_settings(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Get Notification Settings',
                    402
                );
            }

            $error_notifier = self::get_service('error_notifier');
            $settings = $error_notifier->get_settings();

            // Convert levels from associative array to array of enabled level names
            $settings['levels'] = $this->convert_levels_to_array($settings['levels']);

            return $this->handle_response(['settings' => $settings]);
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to get notification settings', 500);
        }
    }

    /**
     * Update notification settings
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function update_notification_settings(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Update Notification Settings',
                    402
                );
            }

            $error_notifier = self::get_service('error_notifier');
            $current_settings = $error_notifier->get_settings();

            // Get incoming levels array and convert to associative array
            $levels_param = $request->has_param('levels') ? $request->get_param('levels') : null;
            if ($levels_param !== null) {
                $levels_param = $this->convert_levels_to_associative($levels_param);
            }

            // Merge new settings
            $new_settings = array_merge($current_settings, array_filter([
                'enabled' => $request->has_param('enabled') ? $request->get_param('enabled') : null,
                'email' => $request->has_param('email') ? $request->get_param('email') : null,
                'levels' => $levels_param,
                'rate_limit' => $request->has_param('rate_limit') ? $request->get_param('rate_limit') : null,
                'global_limit' => $request->has_param('global_limit') ? $request->get_param('global_limit') : null,
            ], function($value) {
                return $value !== null;
            }));

            $success = $error_notifier->update_settings($new_settings);

            if ($success) {
                // Convert levels back to array format for response
                $response_settings = $new_settings;
                $response_settings['levels'] = $this->convert_levels_to_array($new_settings['levels']);

                return $this->handle_response([
                    'success' => true,
                    'message' => __('Notification settings updated successfully', 'wpdebugtoolkit'),
                    'settings' => $response_settings
                ]);
            } else {
                return $this->handle_error(
                    new \Exception('Failed to update settings'),
                    'Failed to update notification settings',
                    500
                );
            }
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to update notification settings', 500);
        }
    }

    /**
     * Get notification history
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function get_notification_history(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Get Notification History',
                    402
                );
            }

            $error_notifier = self::get_service('error_notifier');
            $limit = $request->get_param('limit') ?: 100;
            $history = $error_notifier->get_history($limit);

            return $this->handle_response(['history' => $history]);
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to get notification history', 500);
        }
    }

    /**
     * Send test notification
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function send_test_notification(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Send Test Notification',
                    402
                );
            }

            $user_id = get_current_user_id();
            $user_rate_key = 'wpdt_test_notification_user_' . $user_id;

            if (get_transient($user_rate_key)) {
                $time_remaining = get_option('_transient_timeout_' . $user_rate_key) - time();
                return new \WP_REST_Response([
                    'success' => false,
                    'message' => sprintf(
                        __('Please wait %d seconds before sending another test notification', 'wpdebugtoolkit'),
                        $time_remaining
                    )
                ], 429);
            }

            // Global rate limit
            $global_rate_key = 'wpdt_test_notification_global';
            $global_count = (int) get_transient($global_rate_key);
            if ($global_count >= 10) {
                return new \WP_REST_Response([
                    'success' => false,
                    'error' => __('Too many test notifications being sent. Please try again in a minute.', 'wpdebugtoolkit')
                ], 429);
            }

            $error_notifier = self::get_service('error_notifier');
            $success = $error_notifier->send_test_notification();

            if ($success) {
                // Set rate limit transients on success
                set_transient($user_rate_key, true, 60);
                set_transient($global_rate_key, $global_count + 1, 60);

                return $this->handle_response([
                    'success' => true,
                    'message' => __('Test notification sent successfully', 'wpdebugtoolkit')
                ]);
            } else {
                return $this->handle_error(
                    new \Exception('Failed to send test email'),
                    'Failed to send test notification. Check your email settings.',
                    500
                );
            }
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to send test notification', 500);
        }
    }

    /**
     * Convert error levels from associative array to array of enabled level names
     *
     * @param array $levels_assoc Associative array like {E_ERROR: true, E_WARNING: false}
     * @return array Array of enabled level names like ["E_ERROR", "E_USER_ERROR"]
     */
    private function convert_levels_to_array($levels_assoc) {
        if (!is_array($levels_assoc)) {
            return [];
        }

        $error_constant_map = [
            E_ERROR             => 'E_ERROR',
            E_WARNING           => 'E_WARNING',
            E_PARSE             => 'E_PARSE',
            E_NOTICE            => 'E_NOTICE',
            E_CORE_ERROR        => 'E_CORE_ERROR',
            E_CORE_WARNING      => 'E_CORE_WARNING',
            E_COMPILE_ERROR     => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING   => 'E_COMPILE_WARNING',
            E_USER_ERROR        => 'E_USER_ERROR',
            E_USER_WARNING      => 'E_USER_WARNING',
            E_USER_NOTICE       => 'E_USER_NOTICE',
            2048                => 'E_STRICT', // E_STRICT (deprecated in PHP 8.4)
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED        => 'E_DEPRECATED',
            E_USER_DEPRECATED   => 'E_USER_DEPRECATED',
        ];

        $result = [];
        foreach ($levels_assoc as $constant => $enabled) {
            if ($enabled && isset($error_constant_map[$constant])) {
                $result[] = $error_constant_map[$constant];
            }
        }

        return $result;
    }

    /**
     * Convert error levels from array of level names to associative array
     *
     * @param array $levels_array Array of level names like ["E_ERROR", "E_WARNING"]
     * @return array Associative array like {E_ERROR: true, E_WARNING: true, E_NOTICE: false}
     */
    private function convert_levels_to_associative($levels_array) {
        if (!is_array($levels_array)) {
            return [];
        }

        // Start with all levels disabled
        $result = [
            E_ERROR             => false,
            E_WARNING           => false,
            E_PARSE             => false,
            E_NOTICE            => false,
            E_CORE_ERROR        => false,
            E_CORE_WARNING      => false,
            E_COMPILE_ERROR     => false,
            E_COMPILE_WARNING   => false,
            E_USER_ERROR        => false,
            E_USER_WARNING      => false,
            E_USER_NOTICE       => false,
            2048                => false, // E_STRICT (deprecated in PHP 8.4)
            E_RECOVERABLE_ERROR => false,
            E_DEPRECATED        => false,
            E_USER_DEPRECATED   => false,
        ];

        // Enable the ones that are in the array
        foreach ($levels_array as $level_name) {
            if (defined($level_name)) {
                $result[constant($level_name)] = true;
            }
        }

        return $result;
    }

    /**
     * Get MU-plugin status
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function get_mu_plugin_status(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $installer = self::get_service('mu_plugin_installer');
            $status = $installer->get_status();

            return $this->handle_response(['status' => $status]);
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to get MU-plugin status', 500);
        }
    }

    /**
     * Install MU-plugin
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function install_mu_plugin(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Install MU Plugin',
                    402
                );
            }

            $installer = self::get_service('mu_plugin_installer');
            $result = $installer->install();

            if ($result['success']) {
                return $this->handle_response($result);
            } else {
                return $this->handle_response($result, 400);
            }
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to install MU-plugin', 500);
        }
    }

    /**
     * Remove MU-plugin
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function remove_mu_plugin(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Remove MU Plugin',
                    402
                );
            }

            $installer = self::get_service('mu_plugin_installer');
            $result = $installer->remove();

            if ($result['success']) {
                return $this->handle_response($result);
            } else {
                return $this->handle_response($result, 400);
            }
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to remove MU-plugin', 500);
        }
    }

    /**
     * Get email customization settings
     */
    public function get_email_customization(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Get Email Customization',
                    402
                );
            }

            $customization = self::get_service('email_customization');
            $settings = $customization->get_settings();

            return $this->handle_response([
                'success' => true,
                'settings' => $settings
            ]);
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to get email customization settings', 500);
        }
    }

    /**
     * Save email customization settings
     */
    public function save_email_customization(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Save Email Customization',
                    402
                );
            }

            $customization = self::get_service('email_customization');
            $params = $request->get_json_params();

            if (empty($params)) {
                return $this->handle_response([
                    'success' => false,
                    'error' => 'No settings provided'
                ], 400);
            }

            $result = $customization->save_settings($params);

            if (is_wp_error($result)) {
                return $this->handle_response([
                    'success' => false,
                    'error' => $result->get_error_message(),
                    'errors' => $result->get_error_data()
                ], 400);
            }

            return $this->handle_response([
                'success' => true,
                'settings' => $result,
                'message' => 'Email customization settings saved successfully'
            ]);
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to save email customization settings', 500);
        }
    }

    /**
     * Reset email customization settings to defaults
     */
    public function reset_email_customization(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Reset Email Customization',
                    402
                );
            }

            $customization = self::get_service('email_customization');
            $settings = $customization->reset_settings();

            return $this->handle_response([
                'success' => true,
                'settings' => $settings,
                'message' => 'Email customization settings reset to defaults'
            ]);
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to reset email customization settings', 500);
        }
    }

    /**
     * Generate email preview with customization
     */
    public function preview_email_customization(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Preview Email Customization',
                    402
                );
            }

            $customization = self::get_service('email_customization');

            $params = $request->get_json_params();

            // Use provided settings or fall back to saved settings
            $settings = !empty($params) ? $params : null;

            $html = $customization->generate_preview($settings);

            if (empty($html)) {
                return $this->handle_response([
                    'success' => false,
                    'error' => 'Failed to generate preview HTML'
                ], 500);
            }

            return $this->handle_response([
                'success' => true,
                'preview' => $html
            ]);
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to generate email preview', 500);
        }
    }

    /**
     * Send test email with customization
     */
    public function test_email_customization(\WP_REST_Request $request): \WP_REST_Response {
        try {
            // Check if email module is licensed
            if (!Module_Registry::is_module_licensed(Module_Registry::MODULE_EMAIL)) {
                return $this->handle_error(
                    new \Exception('Email Notifier module is not licensed. Please activate a license with the email module.'),
                    'Test Email Customization',
                    402
                );
            }

            $user_id = get_current_user_id();
            $user_rate_key = 'wpdt_test_email_user_' . $user_id;

            $last_sent = get_transient($user_rate_key);
            if (false !== $last_sent) {
                $time_remaining = 60 - (time() - $last_sent);
                return $this->handle_response([
                    'success' => false,
                    'error' => sprintf(
                        'Please wait %d seconds before sending another test email',
                        $time_remaining
                    )
                ], 429);
            }

            $global_rate_key = 'wpdt_test_email_global';
            $global_count = get_transient($global_rate_key);

            if (false === $global_count) {
                set_transient($global_rate_key, 1, 60);
            } else {
                if ($global_count >= 10) {
                    return $this->handle_response([
                        'success' => false,
                        'error' => 'Too many test emails being sent. Please try again in a minute.'
                    ], 429);
                }
                set_transient($global_rate_key, $global_count + 1, 60);
            }

            $customization = self::get_service('email_customization');
            $params = $request->get_json_params();

            // Use provided settings or fall back to saved settings
            $settings = !empty($params) ? $params : null;

            $result = $customization->send_test_email($settings);

            if (is_wp_error($result)) {
                return $this->handle_response([
                    'success' => false,
                    'error' => $result->get_error_message()
                ], 500);
            }

            set_transient($user_rate_key, time(), 60);

            return $this->handle_response([
                'success' => true,
                'message' => 'Test email sent successfully to ' . get_option('admin_email')
            ]);
        } catch (\Throwable $e) {
            return $this->handle_error($e, 'Failed to send test email', 500);
        }
    }

}