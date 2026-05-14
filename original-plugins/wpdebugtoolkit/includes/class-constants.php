<?php

namespace DebugToolkit;

/**
 * Plugin Constants
 */
class Constants {
    /**
     * Plugin version
     */
    const DBTK_VERSION = '1.2.0';

    /**
     * Plugin path
     */
    const DBTK_PATH = DBTK_DEBUG_TOOLKIT_PATH;

    /**
     * Plugin URL
     */
    const DBTK_URL = DBTK_DEBUG_TOOLKIT_URL;

    /**
     * Plugin basename
     */
    const DBTK_BASENAME = DBTK_DEBUG_TOOLKIT_BASENAME;

    /**
     * Plugin file
     */
    const DBTK_FILE = DBTK_DEBUG_TOOLKIT_FILE;

    /**
     * Templates directory
     */
    const DBTK_TEMPLATES_DIR = self::DBTK_PATH . 'templates/';

    /**
     * Debug log default path
     */
    const DBTK_DEFAULT_LOG_PATH = WP_CONTENT_DIR . '/debug.log';

    /**
     * Viewer directory name
     */
    const DBTK_VIEWER_DIR = 'wpdebugtoolkit';

    /**
     * MU-plugin filename for error notifications
     */
    const DBTK_MU_PLUGIN_FILE = 'wpdebugtoolkit-notifications.php';

    /**
     * Email helpers filename for MU-plugin
     */
    const DBTK_MU_HELPER_FILE = 'email-helpers.php';

    /**
     * Fatal error handler drop-in filename
     */
    const DBTK_DROPIN_FILE = 'fatal-error-handler.php';

    /**
     * Cache keys
     */
    const DBTK_CACHE_KEYS = [
        'HEALTH_CHECK' => 'debug_toolkit_health_check',
    ];

    /**
     * Cache durations (in seconds)
     */
    const DBTK_CACHE_DURATIONS = [
        'HEALTH_CHECK' => 300, 
    ];

    /**
     * REST API namespace
     */
    const DBTK_REST_NAMESPACE = 'wpdebugtoolkit/v1';

    /**
     * EDD Product IDs
     */
    const DBTK_PRODUCT_ID_MODULAR = 1863;  // New Pricing
    const DBTK_PRODUCT_ID_LEGACY = 378;    // Early Supporters

    /**
     * EDD Item ID for licensing 
     */
    const DBTK_ITEM_ID = self::DBTK_PRODUCT_ID_MODULAR;

    /**
     * New EDD Price IDs 
     */
    const DBTK_PRICE_ID_VIEWER_ANNUAL = 1;
    const DBTK_PRICE_ID_QUERY_ANNUAL = 2;
    const DBTK_PRICE_ID_EMAIL_ANNUAL = 3;
    const DBTK_PRICE_ID_PRO_ANNUAL = 4;
    const DBTK_PRICE_ID_PRO_LIFETIME = 5;
    const DBTK_PRICE_ID_PRO_LIFETIME_PRO = 6;

    /**
     * Early Supporters Price IDs 
     */
    const DBTK_LEGACY_PRICE_ID_SINGLE = 3;
    const DBTK_LEGACY_PRICE_ID_UNLIMITED = 4;

    /**
     * EDD Store URL
     */
    const DBTK_STORE_URL = 'https://wpdebugtoolkit.com';

    /**
     * File permissions
     */
    const DBTK_FILE_PERMISSIONS = [
        'DIRECTORY' => 0755,
        'FILE' => 0644,    
    ];
} 
