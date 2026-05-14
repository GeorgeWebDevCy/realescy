<?php
/**
 * CLI output utilities trait.
 *
 * @package DebugToolkit
 */

namespace DebugToolkit\Traits;

use WP_CLI;

/**
 * Shared formatting logic for WP-CLI command classes.
 */
trait CLI_Output {

	/**
	 * Format and output data in the requested format.
	 *
	 * @param array  $data       Array of associative arrays (rows).
	 * @param array  $fields     Column names to display.
	 * @param array  $assoc_args Associative arguments from WP-CLI (expects 'format' key).
	 * @return void
	 */
	protected function format_output( $data, $fields, $assoc_args ) {
		$format = $assoc_args['format'] ?? 'table';

		if ( $format === 'json' ) {
			WP_CLI::line( wp_json_encode( $data ) );
			return;
		}

		\WP_CLI\Utils\format_items( $format, $data, $fields );
	}
}
