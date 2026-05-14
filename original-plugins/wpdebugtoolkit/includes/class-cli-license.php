<?php

namespace DebugToolkit;

use WP_CLI;

/**
 * Manage WP Debug Toolkit Pro license.
 *
 * ## EXAMPLES
 *
 *     # Activate a license key
 *     $ wp dbtk license activate abc123def456
 *     Success: License activated. Tier: Pro. Modules: viewer, query, email.
 *
 *     # Check license status
 *     $ wp dbtk license status
 *
 *     # Deactivate the current license
 *     $ wp dbtk license deactivate
 *     Success: License deactivated successfully.
 */
class CLI_License {

	use Traits\CLI_Output;

	/**
	 * Activate a license key.
	 *
	 * ## OPTIONS
	 *
	 * <key>
	 * : The license key to activate.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk license activate XXXX-XXXX-XXXX-XXXX
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function activate( $args, $assoc_args ) {
		$license_key = trim( $args[0] );

		if ( empty( $license_key ) ) {
			WP_CLI::error( 'License key cannot be empty.' );
		}

		try {
			/** @var Services\License_Manager $license_manager */
			$license_manager = Core::get_service( 'license_manager' );

			WP_CLI::log( 'Activating license...' );

			$result = $license_manager->activate_license_modular( $license_key );

			if ( empty( $result['success'] ) ) {
				WP_CLI::error( $result['error'] ?? 'License activation failed.' );
			}

			Module_Registry::clear_cache();

			$tier    = $result['tier'] ?? 'Unknown';
			$modules = $result['modules'] ?? [];

			WP_CLI::success( sprintf(
				'License activated. Tier: %s. Modules: %s.',
				$tier,
				! empty( $modules ) ? implode( ', ', $modules ) : 'none'
			) );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'License activation failed: ' . $e->getMessage() );
		}
	}

	/**
	 * Deactivate the current license.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk license deactivate
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function deactivate( $args, $assoc_args ) {
		try {
			/** @var Services\License_Manager $license_manager */
			$license_manager = Core::get_service( 'license_manager' );

			$license_key = $license_manager->get_license_key();
			if ( empty( $license_key ) ) {
				WP_CLI::error( 'No active license found.' );
			}

			WP_CLI::log( 'Deactivating license...' );

			$result = $license_manager->deactivate_license_modular();

			if ( empty( $result['success'] ) ) {
				WP_CLI::error( $result['error'] ?? 'License deactivation failed.' );
			}

			Module_Registry::clear_cache();

			WP_CLI::success( $result['message'] ?? 'License deactivated.' );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'License deactivation failed: ' . $e->getMessage() );
		}
	}

	/**
	 * Show current license status.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk license status
	 *     $ wp dbtk license status --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function status( $args, $assoc_args ) {
		try {
			/** @var Services\License_Manager $license_manager */
			$license_manager = Core::get_service( 'license_manager' );

			$result = $license_manager->get_license_status();

			$is_active = ! empty( $result['is_active'] );
			$tier      = Module_Registry::get_license_tier();

			$data = [
				[
					'Field' => 'Status',
					'Value' => $is_active ? 'Active' : 'Inactive',
				],
				[
					'Field' => 'Tier',
					'Value' => $tier ?: 'N/A',
				],
			];

			if ( $is_active && ! empty( $result['status_info'] ) ) {
				$info = $result['status_info'];
				$data[] = [
					'Field' => 'Plan',
					'Value' => $info['plan_name'] ?? 'N/A',
				];
				$data[] = [
					'Field' => 'Expires',
					'Value' => $info['expires'] ?? 'Never',
				];
				$data[] = [
					'Field' => 'Modules',
					'Value' => ! empty( $info['modules'] ) ? implode( ', ', $info['modules'] ) : 'None',
				];
			}

			$this->format_output( $data, [ 'Field', 'Value' ], $assoc_args );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to retrieve license status: ' . $e->getMessage() );
		}
	}
}
