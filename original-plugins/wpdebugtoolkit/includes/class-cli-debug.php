<?php

namespace DebugToolkit;

use WP_CLI;

/**
 * Manage WordPress debug settings (WP_DEBUG, WP_DEBUG_LOG, etc).
 *
 * ## EXAMPLES
 *
 *     # Enable debugging
 *     $ wp dbtk debug on
 *     Success: Debugging enabled (WP_DEBUG + WP_DEBUG_LOG).
 *
 *     # Disable debugging
 *     $ wp dbtk debug off
 *     Success: Debugging disabled.
 *
 *     # Show current settings
 *     $ wp dbtk debug status
 */
class CLI_Debug {

	use Traits\CLI_Output;

	/**
	 * Enable WordPress debugging (WP_DEBUG + WP_DEBUG_LOG).
	 *
	 * ## OPTIONS
	 *
	 * [--display]
	 * : Also enable WP_DEBUG_DISPLAY (shows errors on screen).
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk debug on
	 *     $ wp dbtk debug on --display
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function on( $args, $assoc_args ) {
		try {
			/** @var Services\Debug_Manager $debug_manager */
			$debug_manager = Core::get_service( 'debug_manager' );

			$settings = [
				'debug_enabled' => true,
				'debug_log'     => true,
			];

			if ( isset( $assoc_args['display'] ) ) {
				$settings['debug_display'] = true;
			}

			$result = $debug_manager->update_settings( $settings );

			if ( $result ) {
				$msg = 'Debugging enabled (WP_DEBUG + WP_DEBUG_LOG).';
				if ( isset( $assoc_args['display'] ) ) {
					$msg = 'Debugging enabled (WP_DEBUG + WP_DEBUG_LOG + WP_DEBUG_DISPLAY).';
				}
				WP_CLI::success( $msg );
			} else {
				WP_CLI::error( 'Failed to enable debugging. Check wp-config.php permissions.' );
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to enable debugging: ' . $e->getMessage() );
		}
	}

	/**
	 * Disable WordPress debugging.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk debug off
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function off( $args, $assoc_args ) {
		try {
			/** @var Services\Debug_Manager $debug_manager */
			$debug_manager = Core::get_service( 'debug_manager' );

			$settings = [
				'debug_enabled' => false,
				'debug_log'     => false,
				'debug_display' => false,
			];

			$result = $debug_manager->update_settings( $settings );

			if ( $result ) {
				WP_CLI::success( 'Debugging disabled.' );
			} else {
				WP_CLI::error( 'Failed to disable debugging. Check wp-config.php permissions.' );
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to disable debugging: ' . $e->getMessage() );
		}
	}

	/**
	 * Show current debug settings.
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
	 *     $ wp dbtk debug status
	 *     $ wp dbtk debug status --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function status( $args, $assoc_args ) {
		try {
			/** @var Services\Debug_Manager $debug_manager */
			$debug_manager = Core::get_service( 'debug_manager' );

			$settings = $debug_manager->get_settings();

			$data = [
				[ 'Setting' => 'WP_DEBUG',          'Value' => ! empty( $settings['debug_enabled'] ) ? 'ON' : 'OFF' ],
				[ 'Setting' => 'WP_DEBUG_LOG',      'Value' => ! empty( $settings['debug_log'] ) ? 'ON' : 'OFF' ],
				[ 'Setting' => 'WP_DEBUG_DISPLAY',  'Value' => ! empty( $settings['debug_display'] ) ? 'ON' : 'OFF' ],
				[ 'Setting' => 'SAVEQUERIES',       'Value' => ! empty( $settings['savequeries'] ) ? 'ON' : 'OFF' ],
				[ 'Setting' => 'Enhanced logging',   'Value' => ! empty( $settings['enhanced_query_logging'] ) ? 'ON' : 'OFF' ],
				[ 'Setting' => 'Log path',           'Value' => $settings['log_path'] ?? 'N/A' ],
			];

			$this->format_output( $data, [ 'Setting', 'Value' ], $assoc_args );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to retrieve debug settings: ' . $e->getMessage() );
		}
	}
}
