<?php

namespace DebugToolkit;

use WP_CLI;

require_once __DIR__ . '/utils.php';

/**
 * Manage the standalone log viewer.
 *
 * ## EXAMPLES
 *
 *     # Install viewer with password protection
 *     $ wp dbtk viewer setup --password=MySecurePass123
 *     Success: Viewer installed at: https://example.com/wpdebugtoolkit/
 *
 *     # Remove the viewer
 *     $ wp dbtk viewer remove
 *     Success: Viewer removed.
 *
 *     # Check viewer status
 *     $ wp dbtk viewer status
 */
class CLI_Viewer {

	use Traits\CLI_Output;

	/**
	 * Install the standalone log viewer.
	 *
	 * Requires a valid license with the Viewer or Database Queries module.
	 *
	 * ## OPTIONS
	 *
	 * --password=<password>
	 * : Password for viewer authentication (minimum 8 characters).
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk viewer setup --password=MySecurePass123
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function setup( $args, $assoc_args ) {
		$password = $assoc_args['password'] ?? '';

		if ( strlen( $password ) < 8 ) {
			WP_CLI::error( 'Password must be at least 8 characters. Usage: wp dbtk viewer setup --password=<pass>' );
		}

		// Check module licensing.
		$has_viewer = Module_Registry::is_module_licensed( Module_Registry::MODULE_VIEWER );
		$has_query  = Module_Registry::is_module_licensed( Module_Registry::MODULE_QUERY );

		if ( ! $has_viewer && ! $has_query ) {
			WP_CLI::error( 'No viewer module licensed. Activate a license first: wp dbtk license activate <key>' );
		}

		try {
			WP_CLI::log( 'Setting up viewer...' );

			// Hash and store password (same flow as Core::setup_viewer_with_password).
			$password_hash = password_hash( $password, PASSWORD_DEFAULT );
			update_option( 'debug_toolkit_viewer_password_hash', $password_hash );
			update_option( 'debug_toolkit_viewer_password_protection_enabled', true );

			// Update auth file before setup.
			/** @var Services\Auth_Service $auth_service */
			$auth_service = Core::get_service( 'auth_service' );
			$viewer_dir   = $auth_service->get_viewer_directory_path();
			$auth_service->update_auth_file( $viewer_dir, true );

			// Run viewer setup.
			/** @var Services\Viewer_Manager $viewer_manager */
			$viewer_manager = Core::get_service( 'viewer_manager' );
			$result         = $viewer_manager->setup();

			// Update auth file again after setup.
			$auth_service->update_auth_file( $viewer_dir, true );

			clear_caching_plugins_cache();

			if ( $result ) {
				$viewer_url = $viewer_manager->get_viewer_url();
				WP_CLI::success( sprintf(
					'Viewer installed at: %s/%s/',
					untrailingslashit( site_url() ),
					$viewer_url
				) );
			} else {
				WP_CLI::error( 'Viewer setup failed. Check file permissions.' );
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Viewer setup failed: ' . $e->getMessage() );
		}
	}

	/**
	 * Remove the standalone log viewer.
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Skip confirmation prompt.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk viewer remove
	 *     $ wp dbtk viewer remove --yes
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function remove( $args, $assoc_args ) {
		try {
			/** @var Services\Viewer_Manager $viewer_manager */
			$viewer_manager = Core::get_service( 'viewer_manager' );

			if ( ! $viewer_manager->is_installed() ) {
				WP_CLI::warning( 'Viewer is not currently installed.' );
				return;
			}

			WP_CLI::confirm( 'Are you sure you want to remove the standalone viewer?', $assoc_args );

			WP_CLI::log( 'Removing viewer...' );

			$result = $viewer_manager->remove();

			clear_caching_plugins_cache();

			if ( $result ) {
				WP_CLI::success( 'Viewer removed.' );
			} else {
				WP_CLI::error( 'Failed to remove viewer. Check file permissions.' );
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to remove viewer: ' . $e->getMessage() );
		}
	}

	/**
	 * Show viewer installation status.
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
	 *     $ wp dbtk viewer status
	 *     $ wp dbtk viewer status --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function status( $args, $assoc_args ) {
		try {
			/** @var Services\Viewer_Manager $viewer_manager */
			$viewer_manager = Core::get_service( 'viewer_manager' );

			$is_installed = $viewer_manager->is_installed();
			$viewer_url   = $viewer_manager->get_viewer_url();
			$password_on  = (bool) get_option( 'debug_toolkit_viewer_password_protection_enabled', false );

			$data = [
				[ 'Field' => 'Installed',          'Value' => $is_installed ? 'Yes' : 'No' ],
				[ 'Field' => 'URL directory',       'Value' => $viewer_url ],
				[ 'Field' => 'Password protection', 'Value' => $password_on ? 'Enabled' : 'Disabled' ],
			];

			if ( $is_installed ) {
				$data[] = [
					'Field' => 'Full URL',
					'Value' => untrailingslashit( site_url() ) . '/' . $viewer_url . '/',
				];
			}

			$this->format_output( $data, [ 'Field', 'Value' ], $assoc_args );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to retrieve viewer status: ' . $e->getMessage() );
		}
	}
}
