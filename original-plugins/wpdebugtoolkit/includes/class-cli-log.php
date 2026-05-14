<?php

namespace DebugToolkit;

use WP_CLI;

/**
 * Manage the WordPress debug log (debug.log).
 *
 * ## EXAMPLES
 *
 *     # Clear the debug log
 *     $ wp dbtk log clear
 *     Success: Debug log cleared.
 *
 *     # Show log file stats
 *     $ wp dbtk log stats
 */
class CLI_Log {

	use Traits\CLI_Output;

	/**
	 * Clear the debug.log file.
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Skip confirmation prompt.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk log clear
	 *     $ wp dbtk log clear --yes
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function clear( $args, $assoc_args ) {
		try {
			WP_CLI::confirm( 'Are you sure you want to clear the debug log?', $assoc_args );

			/** @var Services\Debug_Manager $debug_manager */
			$debug_manager = Core::get_service( 'debug_manager' );

			$result = $debug_manager->clear_log();

			if ( $result ) {
				WP_CLI::success( 'Debug log cleared.' );
			} else {
				WP_CLI::error( 'Failed to clear debug log.' );
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to clear debug log: ' . $e->getMessage() );
		}
	}

	/**
	 * Show debug log file statistics.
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
	 *     $ wp dbtk log stats
	 *     $ wp dbtk log stats --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function stats( $args, $assoc_args ) {
		try {
			$log_path = Filesystem_Utils::get_debug_log_path();

			$data = [
				[ 'Field' => 'Path',   'Value' => $log_path ?? 'Not configured' ],
				[ 'Field' => 'Exists', 'Value' => ( $log_path && file_exists( $log_path ) ) ? 'Yes' : 'No' ],
			];

			if ( $log_path && file_exists( $log_path ) ) {
				$size     = filesize( $log_path );
				$modified = filemtime( $log_path );

				$data[] = [ 'Field' => 'Size',     'Value' => size_format( $size ) ];
				$data[] = [ 'Field' => 'Modified',  'Value' => $modified ? wp_date( 'Y-m-d H:i:s', $modified ) : 'Unknown' ];
			}

			$this->format_output( $data, [ 'Field', 'Value' ], $assoc_args );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to retrieve log statistics: ' . $e->getMessage() );
		}
	}

	/**
	 * Read and filter debug log entries.
	 *
	 * ## OPTIONS
	 *
	 * [--level=<levels>]
	 * : Comma-separated log levels: fatal, error, warning, notice, parse, deprecated.
	 *
	 * [--source=<source>]
	 * : Filter by source: core, plugin, theme, custom.
	 *
	 * [--plugin=<name>]
	 * : Filter by specific plugin name.
	 *
	 * [--theme=<name>]
	 * : Filter by specific theme name.
	 *
	 * [--since=<timerange>]
	 * : Time range: 1m, 5m, 15m, 30m, 1h, 6h, 24h, 7d.
	 *
	 * [--search=<terms>]
	 * : Search log messages. Prefix with + to include, - to exclude.
	 *
	 * [--limit=<n>]
	 * : Max entries to return.
	 * ---
	 * default: 100
	 * ---
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk log read --level=error,fatal --plugin=woocommerce
	 *     $ wp dbtk log read --since=5m --format=json
	 *     $ wp dbtk log read --search="+undefined -deprecated"
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function read( $args, $assoc_args ) {
		try {
			$log_path = Filesystem_Utils::get_debug_log_path();

			if ( ! $log_path || ! file_exists( $log_path ) ) {
				WP_CLI::warning( 'Debug log file not found.' );
				return;
			}

			$limit   = (int) ( $assoc_args['limit'] ?? 100 );
			$lines   = $this->read_log_lines( $log_path, $limit * 5 );
			$entries = $this->parse_log_entries( $lines );

			if ( ! empty( $assoc_args['level'] ) ) {
				$levels  = array_map( 'strtolower', array_map( 'trim', explode( ',', $assoc_args['level'] ) ) );
				$entries = array_filter( $entries, function ( $entry ) use ( $levels ) {
					return in_array( strtolower( $entry['level'] ), $levels, true );
				} );
			}

			if ( ! empty( $assoc_args['plugin'] ) ) {
				$plugin  = strtolower( $assoc_args['plugin'] );
				$entries = array_filter( $entries, function ( $entry ) use ( $plugin ) {
					return strpos( strtolower( $entry['source'] ), $plugin ) !== false;
				} );
			}

			if ( ! empty( $assoc_args['theme'] ) ) {
				$theme   = strtolower( $assoc_args['theme'] );
				$entries = array_filter( $entries, function ( $entry ) use ( $theme ) {
					return strpos( strtolower( $entry['source'] ), 'themes/' . $theme ) !== false;
				} );
			}

			if ( ! empty( $assoc_args['source'] ) ) {
				$source  = strtolower( $assoc_args['source'] );
				$entries = array_filter( $entries, function ( $entry ) use ( $source ) {
					return strtolower( $entry['source_type'] ) === $source;
				} );
			}

			if ( ! empty( $assoc_args['since'] ) ) {
				$since_seconds = $this->parse_time_range( $assoc_args['since'] );
				if ( $since_seconds > 0 ) {
					$cutoff  = time() - $since_seconds;
					$entries = array_filter( $entries, function ( $entry ) use ( $cutoff ) {
						return ( $entry['timestamp'] ?? 0 ) >= $cutoff;
					} );
				}
			}

			if ( ! empty( $assoc_args['search'] ) ) {
				$entries = $this->apply_search_filter( $entries, $assoc_args['search'] );
			}

			$entries = array_values( array_slice( $entries, 0, $limit ) );

			if ( empty( $entries ) ) {
				WP_CLI::warning( 'No log entries found matching filters.' );
				return;
			}

			$format = $assoc_args['format'] ?? 'table';

			if ( $format === 'json' ) {
				WP_CLI::line( wp_json_encode( $entries ) );
			} else {
				$table_data = array_map( function ( $entry ) {
					return [
						'timestamp' => $entry['time'] ?? '',
						'level'     => $entry['level'] ?? '',
						'message'   => mb_substr( $entry['message'] ?? '', 0, 80 ),
						'source'    => $entry['source'] ?? '',
					];
				}, $entries );

				$this->format_output( $table_data, [ 'timestamp', 'level', 'message', 'source' ], $assoc_args );
			}

			$counts = [];
			foreach ( $entries as $entry ) {
				$level = strtolower( $entry['level'] ?? 'unknown' );
				$counts[ $level ] = ( $counts[ $level ] ?? 0 ) + 1;
			}

			$parts = [];
			foreach ( $counts as $level => $count ) {
				$parts[] = "{$count} {$level}";
			}

			WP_CLI::log( sprintf( 'Summary: %d entries — %s', count( $entries ), implode( ', ', $parts ) ) );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to read debug log: ' . $e->getMessage() );
		}
	}

	/**
	 * Read the last N lines from a log file.
	 *
	 * @param string $path  File path.
	 * @param int    $lines Max lines to read.
	 * @return array Lines from end of file.
	 */
	private function read_log_lines( $path, $lines ) {
		$file  = new \SplFileObject( $path, 'r' );
		$file->seek( PHP_INT_MAX );
		$total = $file->key();

		$start  = max( 0, $total - $lines );
		$result = [];

		$file->seek( $start );
		while ( ! $file->eof() ) {
			$line = $file->fgets();
			if ( trim( $line ) !== '' ) {
				$result[] = $line;
			}
		}

		return $result;
	}

	/**
	 * Parse WordPress debug.log lines into structured entries.
	 *
	 * @param array $lines Raw log lines.
	 * @return array Parsed entries with keys: time, timestamp, level, message, source, source_type.
	 */
	private function parse_log_entries( $lines ) {
		$entries = [];
		$pattern = '/^\[(\d{2}-\w{3}-\d{4}\s+\d{2}:\d{2}:\d{2}\s+\w+)\]\s+PHP\s+(\w+(?:\s+\w+)?)\s*:\s*(.+)$/i';

		foreach ( $lines as $line ) {
			if ( preg_match( $pattern, trim( $line ), $matches ) ) {
				$time        = $matches[1];
				$level       = strtolower( str_replace( ' error', '', strtolower( $matches[2] ) ) );
				$message     = $matches[3];
				$source      = '';
				$source_type = 'custom';

				if ( preg_match( '/in\s+(\S+)\s+on\s+line\s+\d+/', $message, $src ) ) {
					$source = $src[1];
				}

				if ( strpos( $source, '/plugins/' ) !== false ) {
					$source_type = 'plugin';
				} elseif ( strpos( $source, '/themes/' ) !== false ) {
					$source_type = 'theme';
				} elseif ( strpos( $source, '/wp-includes/' ) !== false || strpos( $source, '/wp-admin/' ) !== false ) {
					$source_type = 'core';
				}

				$entries[] = [
					'time'        => $time,
					'timestamp'   => strtotime( $time ) ?: 0,
					'level'       => $level,
					'message'     => $message,
					'source'      => $source,
					'source_type' => $source_type,
				];
			}
		}

		return $entries;
	}

	/**
	 * Parse a time range string to seconds.
	 *
	 * @param string $range Time range like 1m, 5m, 1h, 24h, 7d.
	 * @return int Seconds.
	 */
	private function parse_time_range( $range ) {
		$range = strtolower( trim( $range ) );
		if ( preg_match( '/^(\d+)(m|h|d)$/', $range, $matches ) ) {
			$value = (int) $matches[1];
			switch ( $matches[2] ) {
				case 'm':
					return $value * 60;
				case 'h':
					return $value * 3600;
				case 'd':
					return $value * 86400;
			}
		}
		return 0;
	}

	/**
	 * Filter entries by search terms.
	 *
	 * @param array  $entries Log entries.
	 * @param string $search  Search string.
	 * @return array Filtered entries.
	 */
	private function apply_search_filter( $entries, $search ) {
		$terms    = preg_split( '/\s+/', trim( $search ) );
		$includes = [];
		$excludes = [];

		foreach ( $terms as $term ) {
			if ( strpos( $term, '-' ) === 0 ) {
				$excludes[] = strtolower( substr( $term, 1 ) );
			} else {
				$includes[] = strtolower( ltrim( $term, '+' ) );
			}
		}

		return array_filter( $entries, function ( $entry ) use ( $includes, $excludes ) {
			$text = strtolower( $entry['message'] ?? '' );

			foreach ( $excludes as $term ) {
				if ( strpos( $text, $term ) !== false ) {
					return false;
				}
			}

			foreach ( $includes as $term ) {
				if ( strpos( $text, $term ) === false ) {
					return false;
				}
			}

			return true;
		} );
	}
}
