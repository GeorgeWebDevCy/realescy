<?php

namespace DebugToolkit;

/**
 * Module Registry
 * Centralized module management for license checks
 */
class Module_Registry {

	/**
	 * Module IDs
	 */
	const MODULE_VIEWER = 'viewer';
	const MODULE_QUERY = 'query';
	const MODULE_EMAIL = 'email';
	const MODULE_FUTURE = '_future'; 

	/**
	 * Cache for licensed modules 
	 *
	 * @var array|null
	 */
	private static $licensed_modules_cache = null;

	/**
	 * Module definitions with metadata
	 *
	 * @var array
	 */
	const MODULES = [
		self::MODULE_VIEWER => [
			'name' => 'Error Log Viewer',
			'description' => 'Advanced standalone log viewer that works when WordPress is down',
			'icon' => 'dashicons-visibility',
			'services' => ['Viewer_Manager', 'Auth_Service'],
			'price_ids' => [1], 
		],
		self::MODULE_QUERY => [
			'name' => 'Database Queries',
			'description' => 'Database query logging and performance analysis',
			'icon' => 'dashicons-database',
			'services' => ['Query_Logger'],
			'price_ids' => [2], 
		],
		self::MODULE_EMAIL => [
			'name' => 'Email Notifier',
			'description' => 'Automatic error notifications via email',
			'icon' => 'dashicons-email',
			'services' => [
				'Error_Notifier',
				'Email_Customization',
				'Recovery_Mode_Enhancer',
				'MU_Plugin_Installer',
			],
			'price_ids' => [3], 
		],
	];

	/**
	 * Map Price ID to modules
	 *
	 * @param int $price_id EDD price variation ID
	 * @param int $product_id EDD product ID (default: modular product)
	 * @return array Array of module IDs
	 */
	public static function get_modules_for_price_id( int $price_id, int $product_id = Constants::DBTK_PRODUCT_ID_MODULAR ): array {
		// Early supporters <3
		if ( $product_id === Constants::DBTK_PRODUCT_ID_LEGACY ) {

			return [self::MODULE_VIEWER, self::MODULE_QUERY, self::MODULE_EMAIL, self::MODULE_FUTURE];
		}

		$price_module_map = [
			1 => [self::MODULE_VIEWER],
			2 => [self::MODULE_QUERY],
			3 => [self::MODULE_EMAIL],
			4 => [self::MODULE_VIEWER, self::MODULE_QUERY, self::MODULE_EMAIL], 
			5 => [self::MODULE_VIEWER, self::MODULE_QUERY, self::MODULE_EMAIL], 
			6 => [self::MODULE_VIEWER, self::MODULE_QUERY, self::MODULE_EMAIL, self::MODULE_FUTURE], 
		];

		return $price_module_map[ $price_id ] ?? [];
	}

	/**
	 * Get all licensed modules for current license
	 * @return array Array of licensed module IDs
	 */
	public static function get_licensed_modules(): array {

		if ( self::$licensed_modules_cache !== null ) {
			return self::$licensed_modules_cache;
		}

		$license = get_option( 'dbtk_license' );

		if ( empty( $license ) || ! is_array( $license ) ) {
			self::$licensed_modules_cache = [];
			return [];
		}

		if ( ! isset( $license['status'] ) || $license['status'] !== 'valid' ) {
			self::$licensed_modules_cache = [];
			return [];
		}

		if ( isset( $license['expires'] ) && $license['expires'] !== 'never' ) {
			$expiration = strtotime( $license['expires'] );
			if ( $expiration && $expiration < time() ) {
				self::$licensed_modules_cache = [];
				return [];
			}
		}

		// Get modules from license
		$modules = $license['modules'] ?? [];

		self::$licensed_modules_cache = $modules;

		return $modules;
	}

	/**
	 * Check if a specific module is licensed
	 *
	 * @param string $module_id Module constant (MODULE_VIEWER, MODULE_QUERY, MODULE_EMAIL)
	 * @return bool True if module is licensed and valid
	 */
	public static function is_module_licensed( string $module_id ): bool {
		$modules = self::get_licensed_modules();
		return in_array( $module_id, $modules, true );
	}

	/**
	 * Check if license supports future modules
	 * @return bool True if license includes future modules
	 */
	public static function supports_future_modules(): bool {
		$modules = self::get_licensed_modules();
		return in_array( self::MODULE_FUTURE, $modules, true );
	}

	/**
	 * Get module metadata
	 *
	 * @param string $module_id Module ID
	 * @return array|null Module info or null if module doesn't exist
	 */
	public static function get_module_info( string $module_id ): ?array {
		return self::MODULES[ $module_id ] ?? null;
	}

	/**
	 * Get all module definitions
	 *
	 * @return array All modules with metadata
	 */
	public static function get_all_modules(): array {
		return self::MODULES;
	}

	/**
	 * Get services for a specific module
	 *
	 * @param string $module_id Module ID
	 * @return array Array of service class names
	 */
	public static function get_module_services( string $module_id ): array {
		$module_info = self::get_module_info( $module_id );
		return $module_info['services'] ?? [];
	}

	/**
	 * Clear the module cache
	 */
	public static function clear_cache() {
		self::$licensed_modules_cache = null;
	}

	/**
	 * Check if any valid license exists
	 * @return bool True if user has any valid license
	 */
	public static function has_any_valid_license(): bool {
		$modules = self::get_licensed_modules();
		return ! empty( $modules );
	}

	/**
	 * Get license tier name
	 *
	 * @return string|null License tier name or null if no license
	 */
	public static function get_license_tier(): ?string {
		$license = get_option( 'dbtk_license' );

		if ( empty( $license ) || ! isset( $license['price_id'] ) ) {
			return null;
		}

		$price_id = $license['price_id'];
		$item_id  = $license['item_id'] ?? Constants::DBTK_ITEM_ID;

		if ( $item_id === Constants::DBTK_PRODUCT_ID_LEGACY ) {
			return 'Pro Lifetime (Early Supporter <3)';
		}

		$tiers = [
			1 => 'Log Viewer Module',
			2 => 'Database Queries Module',
			3 => 'Email Notifier Module',
			4 => 'Pro (Annual)',
			5 => 'Pro (Lifetime)',
			6 => 'Lifetime Pro',
		];

		return $tiers[ $price_id ] ?? 'Unknown';
	}
}
