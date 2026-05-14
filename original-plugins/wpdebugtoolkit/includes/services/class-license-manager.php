<?php

namespace DebugToolkit\Services;

use DebugToolkit\Error_Handler;
use DebugToolkit\Constants;
use DebugToolkit\Module_Registry;

require_once __DIR__ . '/../utils.php';

/**
 * Handles license management for EDD Software Licensing
 */
class License_Manager {

	/**
	 * Cache duration for license checks
	 */
	const CACHE_DURATION = 3600;

	/**
	 * Transient key for license cache
	 */
	const TRANSIENT_KEY = 'dbtk_license_cache';

    /**
     * Store license key
     *
     * @param string $license_key The license key to store
     * @return bool Success or failure
     */
    public function store_license_key($license_key) {
        if (empty($license_key)) {
            return false;
        }

        return update_option('dbtk_product_activation', $license_key);
    }

    /**
     * Get license key
     *
     * @return string License key or empty string if no key found
     */
    public function get_license_key() {
        return get_option('dbtk_product_activation', '');
    }

    /**
     * Delete stored license key
     * 
     * @return bool Success or failure
     */
    public function delete_license_key() {
        return delete_option('dbtk_product_activation');
    }

    /**
     * Check if license is active
     *
     * Uses cached license data to avoid external API calls on every request.
     *
     * @return bool True if license is active and valid
     */
    public function is_license_active() {
        $cached = $this->check_license_cached();
        return isset( $cached['status'] ) && $cached['status'] === 'valid';
    }

    /**
     * Get license status details
     *
     * Uses cached license data to avoid external API calls.
     *
     * @return array License status details
     */
    public function get_license_status() {
        try {
            $cached = $this->check_license_cached();
            $is_active = isset( $cached['status'] ) && $cached['status'] === 'valid';
            $status_info = [];

            if ( $is_active ) {
                $status_info = [
                    'status'     => $cached['status'] ?? 'unknown',
                    'expires'    => $cached['expires'] ?? 'never',
                    'price_id'   => $cached['price_id'] ?? '',
                    'plan_name'  => $this->get_plan_name( $cached['price_id'] ?? '' ),
                    'modules'    => $cached['modules'] ?? [],
                    'checked_at' => $cached['checked_at'] ?? null,
                ];
            }

            return [
                'success'     => true,
                'is_active'   => $is_active,
                'status_info' => $status_info,
            ];
        } catch ( \Exception $e ) {
            Error_Handler::log_exception( $e, 'Get License Status' );
            return [
                'success'   => false,
                'is_active' => false,
                'error'     => $e->getMessage(),
            ];
        }
    }

    /**
     * Get license details
     *
     * Uses cached license data to avoid external API calls.
     *
     * @return array License details array
     */
    public function get_license_details() {
        try {
            $cached = $this->check_license_cached();

            if ( empty( $cached ) || isset( $cached['error'] ) ) {
                return [
                    'success' => false,
                    'error'   => $cached['error'] ?? __( 'No license found.', 'wpdebugtoolkit' ),
                ];
            }

            // Convert cached array to object format for backwards compatibility
            $details = (object) [
                'license'    => $cached['status'] ?? 'invalid',
                'expires'    => $cached['expires'] ?? 'never',
                'price_id'   => $cached['price_id'] ?? 0,
                'item_id'    => $cached['item_id'] ?? Constants::DBTK_ITEM_ID,
                'modules'    => $cached['modules'] ?? [],
                'checked_at' => $cached['checked_at'] ?? null,
            ];

            return [
                'success' => true,
                'details' => $details,
            ];
        } catch ( \Exception $e ) {
            Error_Handler::log_exception( $e, 'Get License Details' );
            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Activate a license key
     * 
     * @param string $license_key The license key to activate
     * @return array Result of activation attempt
     */
    public function activate_license($license_key) {
        if (empty($license_key)) {
            return ['success' => false, 'error' => __('License key cannot be empty', 'wpdebugtoolkit')];
        }
        
        $api_url = Constants::DBTK_STORE_URL;
        
        $api_args = [
            'edd_action' => 'activate_license',
            'license' => $license_key,
            'item_id' => Constants::DBTK_ITEM_ID,
            'url' => home_url()
        ];
        
        $response = wp_remote_post($api_url, [
            'timeout' => 15,
            'body' => $api_args,
            'sslverify' => true,
            'user-agent' => 'Debug Toolkit/' . Constants::DBTK_VERSION . '; ' . get_bloginfo('url')
        ]);
        
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) >= 400) {
            $status_code = is_wp_error($response) ? 0 : wp_remote_retrieve_response_code($response);
            $message = is_wp_error($response) ? $response->get_error_message() : 'HTTP ' . $status_code;
            return ['success' => false, 'error' => __('License activation failed: ', 'wpdebugtoolkit') . $message];
        }
        
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            return ['success' => false, 'error' => __('License activation failed: ', 'wpdebugtoolkit') . $error_message];
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($status_code !== 200) {
            return ['success' => false, 'error' => __('License activation failed with code: ', 'wpdebugtoolkit') . $status_code];
        }
        
        $license_data = json_decode($body);
        
        if (!$license_data || isset($license_data->error) || $license_data->license !== 'valid') {
            $error = isset($license_data->error) ? $license_data->error : __('Unknown error', 'wpdebugtoolkit');
            return ['success' => false, 'error' => __('License activation failed: ', 'wpdebugtoolkit') . $error];
        }
        
        $this->store_license_key($license_key);
        update_option('debug_toolkit_license_status', $license_data->license);
        update_option('debug_toolkit_license_last_check', time());
        
        clear_caching_plugins_cache();
        
        return [
            'success' => true,
            'message' => __('License activated successfully', 'wpdebugtoolkit'),
            'license_data' => $license_data
        ];
    }

    /**
     * Deactivate the license
     *
     * @return array Result of deactivation attempt
     */
    public function deactivate_license() {
        try {
            $license_key = $this->get_license_key();
            if (empty($license_key)) {
                return [
                    'success' => false,
                    'error' => __('No active license found.', 'wpdebugtoolkit')
                ];
            }

            // Get the stored item_id for this license
            $license_data = get_option('dbtk_license');
            $item_id = $license_data['item_id'] ?? Constants::DBTK_ITEM_ID;

            $response = wp_remote_post(
                Constants::DBTK_STORE_URL,
                [
                    'timeout' => 15,
                    'sslverify' => true,
                    'body' => [
                        'edd_action' => 'deactivate_license',
                        'license' => $license_key,
                        'item_id' => $item_id,
                        'url' => home_url()
                    ]
                ]
            );

            if (is_wp_error($response)) {
                return [
                    'success' => false,
                    'error' => $response->get_error_message()
                ];
            }

            $license_data = json_decode(wp_remote_retrieve_body($response));
            
            if (isset($license_data->success) && $license_data->success === false) {
                return [
                    'success' => false,
                    'error' => isset($license_data->error) ? $license_data->error : __('License deactivation failed.', 'wpdebugtoolkit')
                ];
            }

            $this->delete_license_key();
            delete_option('debug_toolkit_license_status');
            delete_option('debug_toolkit_license_last_check');

            clear_caching_plugins_cache();

            return [
                'success' => true,
                'message' => __('License deactivated successfully.', 'wpdebugtoolkit')
            ];
        } catch (\Exception $e) {
            Error_Handler::log_exception($e, 'License Deactivation');
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Map price ID 
     *
     * @param string|int $price_id The price ID from EDD
     * @return string Plan Name
     */
    private function get_plan_name($price_id) {
        $plans = [
            '1' => __('Basic', 'wpdebugtoolkit'),
            '2' => __('Pro', 'wpdebugtoolkit'),
            '3' => __('Basic Lifetime', 'wpdebugtoolkit'),
            '4' => __('Pro Lifetime', 'wpdebugtoolkit')
        ];

        return isset($plans[$price_id]) ? $plans[$price_id] : __('Pro', 'wpdebugtoolkit');
    }

	/**
	 * Check license 
	 *
	 * @return array License data
	 */
	public function check_license_cached(): array {
		$cached = get_transient( self::TRANSIENT_KEY );
		if ( $cached !== false && is_array( $cached ) ) {
			return $cached;
		}

		$license_data = get_option( 'dbtk_license' );

		if ( empty( $license_data ) || ! is_array( $license_data ) ) {
			return [
				'valid' => false,
				'error' => 'No license found',
			];
		}

		// Check if cache is still fresh
		if ( isset( $license_data['checked_at'] ) ) {
			$age = time() - $license_data['checked_at'];
			if ( $age < self::CACHE_DURATION ) {
				// Cache still fresh, trust it
				$remaining = self::CACHE_DURATION - $age;
				set_transient( self::TRANSIENT_KEY, $license_data, $remaining );
				return $license_data;
			}
		}

		// Only when cache expired
		if ( empty( $license_data['key'] ) ) {
			return [
				'valid' => false,
				'error' => 'No license key',
			];
		}

		$fresh_data = $this->check_license_with_edd( $license_data['key'] );

		if ( ! $fresh_data || ! isset( $fresh_data['status'] ) ) {

			if ( isset( $license_data['status'] ) ) {
				return $license_data;
			}

			return [
				'valid' => false,
				'error' => 'License check failed',
			];
		}

		// Update WordPress option with fresh data
		$item_id = $license_data['item_id'] ?? Constants::DBTK_ITEM_ID;

		$updated_license = array_merge(
			$fresh_data,
			[
				'checked_at' => time(),
				'item_id'    => $item_id,
				'modules'    => Module_Registry::get_modules_for_price_id(
					$fresh_data['price_id'] ?? 0,
					$item_id
				),
			]
		);

		update_option( 'dbtk_license', $updated_license );

		set_transient( self::TRANSIENT_KEY, $updated_license, self::CACHE_DURATION );

		// Clear module registry cache 
		Module_Registry::clear_cache();

		return $updated_license;
	}

	/**
	 * Check license with EDD API
	 *
	 * @param string $license_key License key
	 * @return array|null License data or null on failure
	 */
	private function check_license_with_edd( string $license_key ): ?array {
		$license_data_option = get_option( 'dbtk_license' );
		$item_id = $license_data_option['item_id'] ?? Constants::DBTK_ITEM_ID;

		$response = wp_remote_post(
			Constants::DBTK_STORE_URL,
			[
				'timeout'   => 15,
				'sslverify' => true,
				'body'      => [
					'edd_action' => 'check_license',
					'license'    => $license_key,
					'item_id'    => $item_id,
					'url'        => home_url(),
				],
			]
		);

		if ( is_wp_error( $response ) ) {
			Error_Handler::log(
				'License check failed: ' . $response->get_error_message(),
				'warning'
			);
			return null;
		}

		$body         = wp_remote_retrieve_body( $response );
		$license_data = json_decode( $body, true );

		if ( ! $license_data ) {
			return null;
		}

		return [
			'key'      => $license_key,
			'item_id'  => $license_data['item_id'] ?? Constants::DBTK_ITEM_ID,
			'price_id' => $license_data['price_id'] ?? 0,
			'status'   => $license_data['license'] ?? 'invalid',
			'expires'  => $license_data['expires'] ?? 'never',
		];
	}

	/**
	 * Invalidate license cache
	 *
	 * Call after license activation/deactivation or manual refresh
	 */
	public function invalidate_cache() {
		delete_transient( self::TRANSIENT_KEY );
		Module_Registry::clear_cache();
	}

	/**
	 * Check if any valid license exists
	 *
	 * @return bool True if any valid license exists
	 */
	public function has_any_valid_license(): bool {
		$license = $this->check_license_cached();
		return isset( $license['status'] ) && $license['status'] === 'valid';
	}

	/**
	 * Get current license tier name
	 *
	 * @return string|null License tier or null if no license
	 */
	public function get_license_tier(): ?string {
		return Module_Registry::get_license_tier();
	}

	/**
	 * Activate license in new modular format
	 *
	 * @param string $license_key License key to activate
	 * @return array Result with success/error
	 */
	public function activate_license_modular( string $license_key ): array {
		if ( empty( $license_key ) ) {
			return [
				'success' => false,
				'error'   => __( 'License key cannot be empty', 'wpdebugtoolkit' ),
			];
		}

		$api_url = Constants::DBTK_STORE_URL;

		$product_ids = [
			Constants::DBTK_PRODUCT_ID_MODULAR, 
			Constants::DBTK_PRODUCT_ID_LEGACY,  
		];

		$license_data = null;
		$last_error   = '';
		$successful_product_id = null;

		foreach ( $product_ids as $product_id ) {
			$api_args = [
				'edd_action' => 'activate_license',
				'license'    => $license_key,
				'item_id'    => $product_id,
				'url'        => home_url(),
			];

			$response = wp_remote_post(
				$api_url,
				[
					'timeout'    => 15,
					'body'       => $api_args,
					'sslverify'  => true,
					'user-agent' => 'Debug Toolkit/' . Constants::DBTK_VERSION . '; ' . get_bloginfo( 'url' ),
				]
			);

			if ( is_wp_error( $response ) ) {
				$last_error = $response->get_error_message();
				continue; 
			}

			$status_code = wp_remote_retrieve_response_code( $response );
			if ( $status_code !== 200 ) {
				$last_error = "HTTP $status_code";
				continue; 
			}

			$body         = wp_remote_retrieve_body( $response );
			$license_data = json_decode( $body );

			if ( $license_data && ! isset( $license_data->error ) && $license_data->license === 'valid' ) {
				$successful_product_id = $product_id;
				break;
			} else {
				if ( $license_data && isset( $license_data->license ) ) {
					$license_status = $license_data->license;

					// Check if license is expired
					if ( $license_status === 'expired' ||
					     ( $license_status === 'invalid' && isset( $license_data->expires ) && $license_data->expires !== 'lifetime' ) ) {
						$expiration = strtotime( $license_data->expires );
						if ( $expiration && $expiration < time() ) {
							$last_error = 'expired';
							$license_data = null;
							continue;
						}
					}

					// Check for other statuses
					switch ( $license_status ) {
						case 'disabled':
							$last_error = 'disabled';
							break;
						case 'invalid':
							$last_error = 'invalid';
							break;
						case 'inactive':
							$last_error = 'inactive';
							break;
						case 'site_inactive':
							$last_error = 'site_inactive';
							break;
						default:
							$last_error = $license_status;
					}
				} else {
					$last_error = isset( $license_data->error ) ? $license_data->error : 'invalid';
				}

				$license_data = null; 
			}
		}

		if ( ! $license_data || $license_data->license !== 'valid' || ! $successful_product_id ) {
			$error_messages = [
				'expired'        => __( 'This license has expired. Please renew your license to continue using WP Debug Toolkit.', 'wpdebugtoolkit' ),
				'disabled'       => __( 'This license has been disabled. Please contact support for assistance.', 'wpdebugtoolkit' ),
				'invalid'        => __( 'This license key is not valid. Please check your license key and try again.', 'wpdebugtoolkit' ),
				'inactive'       => __( 'This license is inactive. Please activate your license first.', 'wpdebugtoolkit' ),
				'site_inactive'  => __( 'This license is not active for this site. Please activate it or use a different license.', 'wpdebugtoolkit' ),
			];

			$error_msg = $error_messages[ $last_error ] ?? __( 'License activation failed: ', 'wpdebugtoolkit' ) . $last_error;

			return [
				'success'        => false,
				'error'          => $error_msg,
				'license_status' => $last_error,
			];
		}

		// Store license 
		$price_id = $license_data->price_id ?? 0;
		$item_id  = $successful_product_id; 
		$modules  = Module_Registry::get_modules_for_price_id( $price_id, $item_id );

		$license_record = [
			'key'        => $license_key,
			'item_id'    => $item_id,
			'price_id'   => $price_id,
			'status'     => 'valid',
			'expires'    => $license_data->expires ?? 'never',
			'checked_at' => time(),
			'modules'    => $modules,
		];

		update_option( 'dbtk_license', $license_record );

		$this->store_license_key( $license_key );
		update_option( 'debug_toolkit_license_status', 'valid' );
		update_option( 'debug_toolkit_license_last_check', time() );

		$this->invalidate_cache();
		clear_caching_plugins_cache();

		return [
			'success'      => true,
			'message'      => __( 'License activated successfully', 'wpdebugtoolkit' ),
			'modules'      => $modules,
			'tier'         => Module_Registry::get_license_tier(),
			'license_data' => $license_data,
		];
	}

	/**
	 * Deactivate license (modular format)
	 *
	 * @return array Result with success/error
	 */
	public function deactivate_license_modular(): array {
		$license = get_option( 'dbtk_license' );

		if ( empty( $license ) || ! isset( $license['key'] ) ) {

			$license_key = $this->get_license_key();
			if ( empty( $license_key ) ) {
				return [
					'success' => false,
					'error'   => __( 'No active license found.', 'wpdebugtoolkit' ),
				];
			}
			$item_id = Constants::DBTK_ITEM_ID; 
		} else {
			$license_key = $license['key'];
			$item_id = $license['item_id'] ?? Constants::DBTK_ITEM_ID; 
		}

		$response = wp_remote_post(
			Constants::DBTK_STORE_URL,
			[
				'timeout'   => 15,
				'sslverify' => true,
				'body'      => [
					'edd_action' => 'deactivate_license',
					'license'    => $license_key,
					'item_id'    => $item_id,
					'url'        => home_url(),
				],
			]
		);

		if ( is_wp_error( $response ) ) {
			return [
				'success' => false,
				'error'   => $response->get_error_message(),
			];
		}

		$license_data = json_decode( wp_remote_retrieve_body( $response ) );

		if ( isset( $license_data->success ) && $license_data->success === false ) {
			return [
				'success' => false,
				'error'   => isset( $license_data->error ) ? $license_data->error : __( 'License deactivation failed.', 'wpdebugtoolkit' ),
			];
		}

		delete_option( 'dbtk_license' );
		$this->delete_license_key();
		delete_option( 'debug_toolkit_license_status' );
		delete_option( 'debug_toolkit_license_last_check' );

		$this->invalidate_cache();
		clear_caching_plugins_cache();

		return [
			'success' => true,
			'message' => __( 'License deactivated successfully.', 'wpdebugtoolkit' ),
		];
	}
}