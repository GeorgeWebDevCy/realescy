<?php

namespace DebugToolkit;

use WP_CLI;

/**
 * Manage database query logging.
 *
 * ## EXAMPLES
 *
 *     # Enable query logging
 *     $ wp dbtk query-log on
 *     Success: Query logging enabled.
 *
 *     # Disable query logging
 *     $ wp dbtk query-log off
 *     Success: Query logging disabled.
 *
 *     # Show statistics
 *     $ wp dbtk query-log stats
 */
class CLI_Query_Log {

	use Traits\CLI_Output;

	/**
	 * Enable query logging.
	 *
	 * Enables SAVEQUERIES and enhanced query logging.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk query-log on
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function on( $args, $assoc_args ) {
		try {
			/** @var Services\Query_Logger $query_logger */
			$query_logger = Core::get_service( 'query_logger' );

			$result = $query_logger->enable();

			if ( $result ) {
				WP_CLI::success( 'Query logging enabled.' );
			} else {
				WP_CLI::warning( 'Query logging was enabled but could not fully initialize for this request.' );
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to enable query logging: ' . $e->getMessage() );
		}
	}

	/**
	 * Start a query recording session.
	 *
	 * Recordings capture all database queries across page loads until stopped
	 * or the duration expires. If no duration is specified, the recording runs
	 * until explicitly stopped (auto-stops after 1 hour as a safety limit).
	 *
	 * ## OPTIONS
	 *
	 * [--duration=<seconds>]
	 * : Recording duration in seconds (1-3600). Omit to record until stopped (max 1 hour).
	 * ---
	 * default: 0
	 * ---
	 *
	 * [--tag=<label>]
	 * : Custom label for this recording session.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk query-log start
	 *     $ wp dbtk query-log start --duration=120 --tag=checkout-test
	 *     $ wp dbtk query-log start --tag=my-plugin-audit
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function start( $args, $assoc_args ) {
		try {
			/** @var Services\Query_Logger $query_logger */
			$query_logger = Core::get_service( 'query_logger' );

			$duration   = (int) ( $assoc_args['duration'] ?? 0 );
			$tag        = $assoc_args['tag'] ?? '';
			$indefinite = $duration === 0;

			// When no duration specified, use 1 hour safety ceiling.
			if ( $indefinite ) {
				$duration = 3600;
			}

			$result = $query_logger->start_recording( $duration, '', $tag );

			if ( empty( $result['recording'] ) ) {
				WP_CLI::error( 'Failed to start recording.' );
			}

			$tag_used   = $result['tag'] ?? $tag ?: date( 'rec-Y-m-d-His' );
			$expires_at = date( 'Y-m-d H:i:s', $result['expires_at'] );

			if ( $indefinite ) {
				WP_CLI::success( "Recording started. Tag: {$tag_used} | Until stopped (max 1h) | Expires: {$expires_at}" );
			} else {
				WP_CLI::success( "Recording started. Tag: {$tag_used} | Duration: {$duration}s | Expires: {$expires_at}" );
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to start recording: ' . $e->getMessage() );
		}
	}

	/**
	 * Stop the active recording session.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk query-log stop
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function stop( $args, $assoc_args ) {
		try {
			/** @var Services\Query_Logger $query_logger */
			$query_logger = Core::get_service( 'query_logger' );

			$result = $query_logger->stop_recording();

			if ( $result ) {
				WP_CLI::success( 'Recording stopped.' );
			} else {
				WP_CLI::warning( 'No active recording to stop.' );
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to stop recording: ' . $e->getMessage() );
		}
	}

	/**
	 * Show current recording session status.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk query-log status
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function status( $args, $assoc_args ) {
		try {
			/** @var Services\Query_Logger $query_logger */
			$query_logger = Core::get_service( 'query_logger' );

			$status = $query_logger->get_recording_status();

			if ( empty( $status['active'] ) ) {
				WP_CLI::log( 'No active recording.' );
				return;
			}

			$remaining = $status['remaining_seconds'] ?? 0;
			$duration  = $status['duration'] ?? 0;

			WP_CLI::log( 'Recording active.' );
			WP_CLI::log( "  Remaining: {$remaining}s (of {$duration}s)" );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to get recording status: ' . $e->getMessage() );
		}
	}

	/**
	 * Read and filter query log entries.
	 *
	 * ## OPTIONS
	 *
	 * [--tag=<label>]
	 * : Filter by recording tag.
	 *
	 * [--component=<name>]
	 * : Filter by plugin/theme/core attribution.
	 *
	 * [--type=<type>]
	 * : Filter by SQL type (SELECT, INSERT, UPDATE, DELETE, REPLACE).
	 *
	 * [--slow]
	 * : Only show slow queries.
	 *
	 * [--duplicates]
	 * : Only show duplicate/N+1 queries.
	 *
	 * [--errors]
	 * : Only show queries with errors.
	 *
	 * [--summary]
	 * : Show per-page summary (URL, queries, memory, timing, score) instead of individual queries.
	 *
	 * [--memory]
	 * : Show only memory usage per page load.
	 *
	 * [--since=<timerange>]
	 * : Time range: 1m, 5m, 15m, 30m, 1h, 6h, 24h, 7d.
	 *
	 * [--search=<terms>]
	 * : Search SQL text. Prefix with + to include, - to exclude.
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
	 *     $ wp dbtk query-log read --tag=my-recording --slow
	 *     $ wp dbtk query-log read --component=woocommerce --type=SELECT --format=json
	 *     $ wp dbtk query-log read --search="+wp_posts -wp_options" --since=5m
	 *     $ wp dbtk query-log read --tag=my-recording --summary
	 *     $ wp dbtk query-log read --tag=my-recording --memory
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function read( $args, $assoc_args ) {
		try {
			/** @var Services\Query_Logger $query_logger */
			$query_logger = Core::get_service( 'query_logger' );

			$limit   = (int) ( $assoc_args['limit'] ?? 100 );
			$entries = $query_logger->get_recent_queries( $limit );

			if ( empty( $entries['success'] ) || empty( $entries['data'] ) ) {
				WP_CLI::warning( 'No queries found.' );
				return;
			}

			$page_entries = $entries['data'];

			// Filter page-level entries by tag and time range.
			if ( ! empty( $assoc_args['tag'] ) ) {
				$tag          = $assoc_args['tag'];
				$page_entries = array_filter( $page_entries, function ( $entry ) use ( $tag ) {
					return ( $entry['recording_tag'] ?? '' ) === $tag;
				} );
			}

			if ( ! empty( $assoc_args['since'] ) ) {
				$since_seconds = $this->parse_time_range( $assoc_args['since'] );
				if ( $since_seconds > 0 ) {
					// Timestamps are stored via current_time('mysql') in WP local timezone,
					// so compute the cutoff in the same timezone for consistent comparison.
					$cutoff       = current_time( 'timestamp' ) - $since_seconds;
					$page_entries = array_filter( $page_entries, function ( $entry ) use ( $cutoff ) {
						$ts = $entry['timestamp'] ?? '';
						$ts = is_numeric( $ts ) ? (int) $ts : ( strtotime( $ts ) ?: 0 );
						return $ts >= $cutoff;
					} );
				}
			}

			// Page-level views: --summary or --memory.
			if ( ! empty( $assoc_args['summary'] ) || ! empty( $assoc_args['memory'] ) ) {
				$page_entries = array_values( $page_entries );

				if ( empty( $page_entries ) ) {
					WP_CLI::warning( 'No entries found matching filters.' );
					return;
				}

				$format    = $assoc_args['format'] ?? 'table';
				$is_memory = ! empty( $assoc_args['memory'] );

				if ( $is_memory ) {
					$this->render_memory_view( $page_entries, $format, $assoc_args );
				} else {
					$this->render_summary_view( $page_entries, $format, $assoc_args );
				}
				return;
			}

			// Flatten: extract individual queries from page-level entries.
			$data = [];
			foreach ( $page_entries as $page ) {
				$queries = $page['queries'] ?? [];
				foreach ( $queries as $query ) {
					$data[] = $query;
				}
			}

			if ( empty( $data ) ) {
				WP_CLI::warning( 'No queries found matching filters.' );
				return;
			}

			// Filter individual queries.
			if ( ! empty( $assoc_args['component'] ) ) {
				$component = strtolower( $assoc_args['component'] );
				$data      = array_filter( $data, function ( $entry ) use ( $component ) {
					return strtolower( $entry['component'] ?? '' ) === $component
						|| strtolower( $entry['component_slug'] ?? '' ) === $component;
				} );
			}

			if ( ! empty( $assoc_args['type'] ) ) {
				$type = strtoupper( $assoc_args['type'] );
				$data = array_filter( $data, function ( $entry ) use ( $type ) {
					return strtoupper( $entry['type'] ?? '' ) === $type;
				} );
			}

			if ( ! empty( $assoc_args['slow'] ) ) {
				$data = array_filter( $data, function ( $entry ) {
					return ! empty( $entry['is_slow'] );
				} );
			}

			if ( ! empty( $assoc_args['duplicates'] ) ) {
				$data = array_filter( $data, function ( $entry ) {
					return ! empty( $entry['is_duplicate'] );
				} );
			}

			if ( ! empty( $assoc_args['errors'] ) ) {
				$data = array_filter( $data, function ( $entry ) {
					return ! empty( $entry['error'] );
				} );
			}

			if ( ! empty( $assoc_args['search'] ) ) {
				$data = $this->apply_search_filter( $data, $assoc_args['search'] );
			}

			$data = array_values( $data );

			if ( empty( $data ) ) {
				WP_CLI::warning( 'No queries found matching filters.' );
				return;
			}

			$format = $assoc_args['format'] ?? 'table';

			if ( $format === 'json' ) {
				WP_CLI::line( wp_json_encode( $data ) );
			} else {
				$table_data = array_map( function ( $entry ) {
					return [
						'timing_ms'  => round( ( $entry['time'] ?? 0 ) * 1000, 1 ),
						'component'  => $entry['component'] ?? '',
						'type'       => $entry['type'] ?? '',
						'sql'        => mb_substr( trim( $entry['sql'] ?? '' ), 0, 80 ),
					];
				}, $data );

				$this->format_output( $table_data, [ 'timing_ms', 'component', 'type', 'sql' ], $assoc_args );
			}

			$total      = count( $data );
			$slow       = count( array_filter( $data, function ( $e ) { return ! empty( $e['is_slow'] ); } ) );
			$duplicates = count( array_filter( $data, function ( $e ) { return ! empty( $e['is_duplicate'] ); } ) );
			$total_time = array_sum( array_column( $data, 'time' ) );
			$avg_time   = $total > 0 ? $total_time / $total : 0;

			WP_CLI::log( sprintf(
				'Summary: %d queries, %d slow, %d duplicates, %.2fs total, %.1fms avg',
				$total,
				$slow,
				$duplicates,
				$total_time,
				$avg_time * 1000
			) );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to read query log: ' . $e->getMessage() );
		}
	}

	/**
	 * Disable query logging.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk query-log off
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function off( $args, $assoc_args ) {
		try {
			/** @var Services\Query_Logger $query_logger */
			$query_logger = Core::get_service( 'query_logger' );

			$query_logger->disable();

			WP_CLI::success( 'Query logging disabled.' );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to disable query logging: ' . $e->getMessage() );
		}
	}

	/**
	 * Clear query log files.
	 *
	 * ## OPTIONS
	 *
	 * [--all]
	 * : Clear all rotated query log files, not just the current one.
	 *
	 * [--yes]
	 * : Skip confirmation prompt.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk query-log clear
	 *     $ wp dbtk query-log clear --all
	 *     $ wp dbtk query-log clear --yes
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function clear( $args, $assoc_args ) {
		try {
			if ( isset( $assoc_args['all'] ) ) {
				WP_CLI::confirm( 'Are you sure you want to clear ALL query log files including rotated logs?', $assoc_args );
			} else {
				WP_CLI::confirm( 'Are you sure you want to clear the query log?', $assoc_args );
			}

			/** @var Services\Query_Logger $query_logger */
			$query_logger = Core::get_service( 'query_logger' );

			if ( isset( $assoc_args['all'] ) ) {
				$result = $query_logger->clear_all_logs();
			} else {
				$result = $query_logger->clear_log();
			}

			if ( empty( $result['success'] ) ) {
				WP_CLI::error( $result['error'] ?? $result['message'] ?? 'Failed to clear query log.' );
			}

			WP_CLI::success( $result['message'] ?? 'Query log cleared.' );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to clear query log: ' . $e->getMessage() );
		}
	}

	/**
	 * Show query logging statistics.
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
	 *     $ wp dbtk query-log stats
	 *     $ wp dbtk query-log stats --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function stats( $args, $assoc_args ) {
		try {
			/** @var Services\Query_Logger $query_logger */
			$query_logger = Core::get_service( 'query_logger' );

			$stats      = $query_logger->get_statistics();
			$stats_data = $stats['data'] ?? $stats;

			$data = [
				[ 'Field' => 'Enabled',        'Value' => ! empty( $stats_data['enabled'] ) ? 'Yes' : 'No' ],
				[ 'Field' => 'Threshold',       'Value' => ( $stats_data['threshold'] ?? 0.05 ) . 's' ],
				[ 'Field' => 'Log file exists', 'Value' => ! empty( $stats_data['log_file_exists'] ) ? 'Yes' : 'No' ],
				[ 'Field' => 'Log path',        'Value' => $stats_data['log_file_path'] ?? 'N/A' ],
			];

			if ( ! empty( $stats_data['log_file_exists'] ) ) {
				$batches = (int) ( $stats_data['request_batches'] ?? $stats_data['total_entries'] ?? 0 );
				$queries = (int) ( $stats_data['total_queries'] ?? 0 );

				$data[] = [ 'Field' => 'Log size',        'Value' => $stats_data['file_size_human'] ?? 'N/A' ];
				$data[] = [ 'Field' => 'Request batches', 'Value' => (string) $batches ];
				$data[] = [ 'Field' => 'Total queries',   'Value' => (string) $queries ];
			}

			$this->format_output( $data, [ 'Field', 'Value' ], $assoc_args );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to retrieve query log statistics: ' . $e->getMessage() );
		}
	}

	/**
	 * Render page-level summary view.
	 *
	 * @param array  $pages       Page-level entries.
	 * @param string $format      Output format.
	 * @param array  $assoc_args  WP-CLI args.
	 */
	private function render_summary_view( $pages, $format, $assoc_args ) {
		if ( $format === 'json' ) {
			$json_data = array_map( function ( $page ) {
				return [
					'url'              => $page['url'] ?? '',
					'method'           => $page['method'] ?? '',
					'timestamp'        => $page['timestamp'] ?? '',
					'generation_time'  => $page['page_generation_time'] ?? null,
					'queries'          => $page['stats']['total_queries'] ?? count( $page['queries'] ?? [] ),
					'slow_queries'     => $page['stats']['slow_queries'] ?? 0,
					'duplicate_groups' => $page['stats']['duplicate_groups'] ?? 0,
					'memory'           => $page['memory'] ?? [],
					'score'            => $page['stats']['performance_score'] ?? null,
					'recommendations'  => $page['stats']['recommendations'] ?? [],
					'recording_tag'    => $page['recording_tag'] ?? '',
				];
			}, $pages );
			WP_CLI::line( wp_json_encode( $json_data ) );
		} else {
			$table_data = array_map( function ( $page ) {
				$mem    = $page['memory'] ?? [];
				$stats  = $page['stats'] ?? [];
				$qcount = $stats['total_queries'] ?? count( $page['queries'] ?? [] );

				return [
					'url'        => mb_substr( $page['url'] ?? '', 0, 50 ),
					'queries'    => $qcount,
					'slow'       => $stats['slow_queries'] ?? 0,
					'dupes'      => $stats['duplicate_groups'] ?? 0,
					'time_ms'    => round( ( $page['page_generation_time'] ?? 0 ) * 1000, 1 ),
					'memory_mb'  => $mem['peak_mb'] ?? '?',
					'mem_%'      => $mem['percent_used'] ?? '?',
					'score'      => $stats['performance_score'] ?? '?',
				];
			}, $pages );

			$this->format_output( $table_data, [ 'url', 'queries', 'slow', 'dupes', 'time_ms', 'memory_mb', 'mem_%', 'score' ], $assoc_args );
		}

		$total_queries = array_sum( array_map( function ( $p ) {
			return $p['stats']['total_queries'] ?? count( $p['queries'] ?? [] );
		}, $pages ) );
		$total_slow = array_sum( array_map( function ( $p ) {
			return $p['stats']['slow_queries'] ?? 0;
		}, $pages ) );
		$avg_mem = count( $pages ) > 0
			? round( array_sum( array_map( function ( $p ) { return $p['memory']['peak_mb'] ?? 0; }, $pages ) ) / count( $pages ), 1 )
			: 0;

		WP_CLI::log( sprintf(
			'Summary: %d page loads, %d total queries, %d slow, %.1f MB avg peak memory',
			count( $pages ),
			$total_queries,
			$total_slow,
			$avg_mem
		) );
	}

	/**
	 * Render memory-only view.
	 *
	 * @param array  $pages       Page-level entries.
	 * @param string $format      Output format.
	 * @param array  $assoc_args  WP-CLI args.
	 */
	private function render_memory_view( $pages, $format, $assoc_args ) {
		if ( $format === 'json' ) {
			$json_data = array_map( function ( $page ) {
				return [
					'url'       => $page['url'] ?? '',
					'timestamp' => $page['timestamp'] ?? '',
					'memory'    => $page['memory'] ?? [],
				];
			}, $pages );
			WP_CLI::line( wp_json_encode( $json_data ) );
		} else {
			$table_data = array_map( function ( $page ) {
				$mem = $page['memory'] ?? [];
				return [
					'url'       => mb_substr( $page['url'] ?? '', 0, 60 ),
					'peak_mb'   => $mem['peak_mb'] ?? '?',
					'current_mb' => $mem['current_mb'] ?? '?',
					'limit_mb'  => $mem['limit_mb'] ?? '?',
					'used_%'    => $mem['percent_used'] ?? '?',
					'high'      => ! empty( $mem['is_high'] ) ? 'YES' : '',
				];
			}, $pages );

			$this->format_output( $table_data, [ 'url', 'peak_mb', 'current_mb', 'limit_mb', 'used_%', 'high' ], $assoc_args );
		}

		$peaks = array_map( function ( $p ) { return $p['memory']['peak_mb'] ?? 0; }, $pages );
		$max   = count( $peaks ) > 0 ? max( $peaks ) : 0;
		$avg   = count( $peaks ) > 0 ? round( array_sum( $peaks ) / count( $peaks ), 1 ) : 0;
		$high  = count( array_filter( $pages, function ( $p ) { return ! empty( $p['memory']['is_high'] ); } ) );

		WP_CLI::log( sprintf(
			'Summary: %d page loads, %.1f MB avg peak, %.1f MB max peak, %d high-memory requests',
			count( $pages ),
			$avg,
			$max,
			$high
		) );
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
				case 'm': return $value * 60;
				case 'h': return $value * 3600;
				case 'd': return $value * 86400;
			}
		}
		return 0;
	}

	/**
	 * Filter entries by search terms.
	 *
	 * Terms prefixed with - are excluded. All others are included.
	 * All include terms must match. Any exclude term rejects the entry.
	 *
	 * @param array  $data    Query entries.
	 * @param string $search  Search string.
	 * @return array Filtered entries.
	 */
	private function apply_search_filter( $data, $search ) {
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

		return array_filter( $data, function ( $entry ) use ( $includes, $excludes ) {
			$sql = strtolower( $entry['sql'] ?? '' );

			foreach ( $excludes as $term ) {
				if ( strpos( $sql, $term ) !== false ) {
					return false;
				}
			}

			foreach ( $includes as $term ) {
				if ( strpos( $sql, $term ) === false ) {
					return false;
				}
			}

			return true;
		} );
	}
}
