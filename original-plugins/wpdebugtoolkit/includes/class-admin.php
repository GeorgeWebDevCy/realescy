<?php

namespace DebugToolkit;

use DebugToolkit\Core;
use DebugToolkit\Error_Handler;
use DebugToolkit\Traits\Path_Utils;
use DebugToolkit\Module_Registry;

/**
 * Admin-specific functionality 
 */
class Admin {
    use Path_Utils;
    /**
     * The single instance of the class
     *
     * @var Admin
     */
    protected static $instance = null;

    /**
     * Main Admin Instance
     */
    public static function get_instance(): self {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Prevent cloning
     */
    private function __clone() {

    }

    /**
     * Prevent unserializing
     */
    public function __wakeup() {

    }

    /**
     * Constructor.
     */
    protected function __construct() {
        $this->define_admin_hooks();
    }

    /**
     * Register all of the hooks
     */
    private function define_admin_hooks(): void {

        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_bar_menu', [$this, 'add_admin_bar_menu'], 100);

        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    /**
     * Add menu items
     */
    public function add_admin_menu(): void {
        $menu_location = get_option('wpdebugtoolkit_menu_location', 'top-level');

        if ($menu_location === 'tools') {
            // Add as submenu under Tools
            add_submenu_page(
                'tools.php',
                __('Debug Toolkit', 'wpdebugtoolkit'),
                __('Debug Toolkit', 'wpdebugtoolkit'),
                'manage_options',
                'wpdebugtoolkit',
                [$this, 'render_admin_page']
            );
        } else {
            // Add as top-level menu (default)
            add_menu_page(
                __('Debug Toolkit', 'wpdebugtoolkit'),
                __('Debug Toolkit', 'wpdebugtoolkit'),
                'manage_options',
                'wpdebugtoolkit',
                [$this, 'render_admin_page'],
                'dashicons-admin-tools',
                100
            );
        }
    }

    /**
     * Add admin bar menu item
     *
     * @param \WP_Admin_Bar $admin_bar
     * @return void
     */
    public function add_admin_bar_menu($admin_bar): void {
        // Check if admin bar link is enabled
        $show_admin_bar = get_option('wpdebugtoolkit_show_admin_bar', false);

        if (!$show_admin_bar) {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        // Check if viewer is installed
        if (!$this->is_viewer_installed()) {
            return;
        }

        $viewer_url = $this->get_viewer_base_url();
        if (!$viewer_url) {
            return;
        }

        $admin_bar->add_node([
            'id'    => 'wpdebugtoolkit-viewer',
            'title' => __('Debug Viewer', 'wpdebugtoolkit'),
            'href'  => $viewer_url,
            'meta'  => [
                'target' => '_blank',
                'title'  => __('Open Debug Viewer', 'wpdebugtoolkit'),
            ],
        ]);
    }

    /**
     * Render the admin page
     */
    public function render_admin_page(): void {
        echo '<div id="wpdebugtoolkit-admin"></div>';
    }

    /**
     * Register js
     *
     * @return void
     */
    public function enqueue_admin_assets($hook) {
        if ('toplevel_page_wpdebugtoolkit' !== $hook && 'tools_page_wpdebugtoolkit' !== $hook) {
            return;
        }

        // Enqueue WordPress media library for logo picker
        wp_enqueue_media();

        wp_dequeue_script('svg-painter');

        $asset_version = Constants::DBTK_VERSION;
        if (defined('WP_DEBUG') && WP_DEBUG) {

            $js_file = Constants::DBTK_PATH . 'admin/react-build/static/js/main.js';
            if (file_exists($js_file)) {
                $asset_version .= '.' . filemtime($js_file);
            }
        }

        wp_enqueue_script(
            'wpdebugtoolkit-admin',
            Constants::DBTK_URL . 'admin/react-build/static/js/main.js',
            ['wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n'],
            $asset_version,
            true
        );

        wp_enqueue_style(
            'wpdebugtoolkit-admin',
            Constants::DBTK_URL . 'admin/react-build/static/css/main.css',
            [],
            $asset_version
        );

        wp_localize_script('wpdebugtoolkit-admin', 'debugToolkitSettings', array_merge(
            [
                'root' => esc_url_raw(rest_url()),
                'nonce' => wp_create_nonce('wp_rest'),
                'homeUrl' => home_url(),
                'pluginUrl' => Constants::DBTK_URL,
                'version' => Constants::DBTK_VERSION,
                'viewerUrl' => $this->get_viewer_base_url(),
                'viewerSlug' => $this->get_viewer_slug(),
                'isDebugEnabled' => defined('WP_DEBUG') && WP_DEBUG,
                'isDebugDisplayEnabled' => defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY,
                'isDebugLogEnabled' => defined('WP_DEBUG_LOG') && WP_DEBUG_LOG,
                'isUserLoggedIn' => is_user_logged_in(),
                'currentUserId' => get_current_user_id(),
                'viewer_installed' => $this->is_viewer_installed(),
            ],
            $this->get_initial_settings_data()
        ));

        add_filter('admin_body_class', function($classes) {
            return "$classes wpdebugtoolkit-admin";
        });
    }

    /**
     * Check if viewer is installed
     * 
     * @return bool 
     */
    private function is_viewer_installed() {
        try {
            $viewer_manager = Core::get_service('viewer_manager');
            if ($viewer_manager) {
                return $viewer_manager->is_installed();
            }
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Error checking viewer installation status');
        }

        return false;
    }

    /**
     * Get the current viewer slug.
     *
     * @return string
     */
    private function get_viewer_slug(): string {
        try {
            $viewer_manager = Core::get_service('viewer_manager');
            if ($viewer_manager) {
                return $viewer_manager->get_viewer_url();
            }
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Error retrieving viewer slug');
        }

        $slug = get_option('debug_toolkit_viewer_custom_url', Constants::DBTK_VIEWER_DIR);
        if (!is_string($slug)) {
            $slug = Constants::DBTK_VIEWER_DIR;
        }

        $slug = trim($slug);
        $slug = trim($slug, '/');

        if ($slug === '') {
            $slug = Constants::DBTK_VIEWER_DIR;
        }

        return preg_replace('/[^a-zA-Z0-9_-]/', '', $slug) ?: Constants::DBTK_VIEWER_DIR;
    }

    /**
     * Build the absolute viewer base URL.
     *
     * @return string
     */
    private function get_viewer_base_url(): string {
        $slug = $this->get_viewer_slug();
        return trailingslashit(home_url('/' . $slug));
    }

    /**
     * Get initial settings data to pass to React app
     *
     * @return array Initial settings data
     */
    private function get_initial_settings_data(): array {
        $data = [
            'initialDataLoaded' => true,
        ];

        // License status
        try {
            $license_manager = Core::get_service('license_manager');
            if ($license_manager) {
                $license_status = $license_manager->get_license_status();
                $is_active = $license_status['is_active'] ?? false;

                $data['license'] = [
                    'isActive' => $is_active,
                    'isChecking' => false,
                    'tier' => Module_Registry::get_license_tier(),
                    'modules' => Module_Registry::get_licensed_modules(),
                    'hasViewer' => Module_Registry::is_module_licensed('viewer'),
                    'hasQuery' => Module_Registry::is_module_licensed('query'),
                    'hasEmail' => Module_Registry::is_module_licensed('email'),
                    'supportsFuture' => Module_Registry::supports_future_modules(),
                ];

                // Add license details if active
                if ($is_active) {
                    $details = $license_manager->get_license_details();
                    if (!empty($details['success']) && !empty($details['details'])) {
                        $detail_obj = $details['details'];
                        $data['license']['details'] = [
                            'expires' => $detail_obj->expires ?? 'never',
                            'price_id' => $detail_obj->price_id ?? 0,
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Error getting license data for initial settings');
        }

        // Password status
        $data['password'] = [
            'hasPassword' => !empty(get_option('debug_toolkit_viewer_password_hash')),
            'isPasswordProtectionEnabled' => (bool) get_option('debug_toolkit_viewer_password_protection_enabled', false),
        ];

        // Viewer URL
        $data['viewerCustomUrl'] = get_option('debug_toolkit_viewer_custom_url', Constants::DBTK_VIEWER_DIR);

        // Log level
        $data['logLevel'] = [
            'currentLevel' => get_option('debug_toolkit_log_level', 'debug'),
            'availableLevels' => [
                'error' => 'Only errors (most restrictive)',
                'warning' => 'Errors and warnings',
                'info' => 'Errors, warnings, and info messages',
                'debug' => 'All messages including debug (default)',
            ],
        ];

        // Admin UI settings
        $data['adminUI'] = [
            'showPartnerDiscounts' => (bool) get_option('wpdebugtoolkit_show_partner_discounts', true),
            'menuLocation' => get_option('wpdebugtoolkit_menu_location', 'top-level'),
            'showAdminBar' => (bool) get_option('wpdebugtoolkit_show_admin_bar', false),
        ];

        // Notification settings (for Overview page)
        $data['notifications'] = [
            'enabled' => (bool) get_option('wpdebugtoolkit_notifications_enabled', false),
            'email' => get_option('wpdebugtoolkit_notification_email', ''),
            'levels' => get_option('wpdebugtoolkit_notification_levels', []),
        ];

        // Debug settings (file paths, debug constants)
        try {
            $debug_manager = Core::get_service('debug_manager');
            if ($debug_manager) {
                $data['debugSettings'] = $debug_manager->get_settings();
            }
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'Error getting debug settings for initial data');
        }

        return $data;
    }
} 