<?php
/**
 * API Dispatcher service.
 *
 * Handles internal REST dispatch with automatic authentication and optional profiling.
 *
 * @package DebugToolkit
 */

namespace DebugToolkit\Services;

use DebugToolkit\Error_Handler;

/**
 * API Dispatcher service.
 */
class Api_Dispatcher {

	/**
	 * Default slow query threshold in seconds.
	 *
	 * @var float
	 */
	const SLOW_THRESHOLD = 0.05;

	/**
	 * Dispatch an internal REST request.
	 *
	 * @param string      $method  HTTP method (GET, POST, PUT, DELETE).
	 * @param string      $route   REST route path.
	 * @param array       $params  Request parameters.
	 * @param string|bool $profile Profiling mode: false, true/'full', 'queries', 'summary'.
	 * @return array Response with status, data, headers, and optional profile.
	 */
	public function dispatch( $method, $route, $params = [], $profile = false ) {
		$this->ensure_auth();

		$request = new \WP_REST_Request( strtoupper( $method ), $route );

		$nonce = wp_create_nonce( 'wp_rest' );
		$request->set_header( 'X-WP-Nonce', $nonce );

		if ( in_array( strtoupper( $method ), [ 'GET', 'DELETE' ], true ) ) {
			$request->set_query_params( $params );
		} else {
			$request->set_body_params( $params );
		}

		$profile_data = null;
		if ( $profile ) {
			$profile_data = $this->start_profiling( $profile );
		}

		$response = rest_do_request( $request );

		if ( null !== $profile_data ) {
			$profile_data = $this->finish_profiling( $profile_data, $profile );
		}

		$status  = $response->get_status();
		$data    = $response->get_data();
		$headers = $response->get_headers();

		if ( $response->is_error() ) {
			$error  = $response->as_error();
			$result = $this->format_error(
				$status,
				$error->get_error_code(),
				$error->get_error_message()
			);
		} else {
			$result = $this->format_response( $status, $data, $headers );
		}

		if ( null !== $profile_data ) {
			$result['profile'] = $profile_data;
		}

		return $result;
	}

	/**
	 * Format a successful response.
	 *
	 * @param int   $status  HTTP status code.
	 * @param mixed $data    Response data.
	 * @param array $headers Response headers.
	 * @return array
	 */
	public function format_response( $status, $data, $headers ) {
		return [
			'status'  => $status,
			'data'    => $data,
			'headers' => $headers,
		];
	}

	/**
	 * Format an error response.
	 *
	 * @param int    $status  HTTP status code.
	 * @param string $code    Error code.
	 * @param string $message Error message.
	 * @return array
	 */
	public function format_error( $status, $code, $message ) {
		return [
			'status' => $status,
			'error'  => [
				'code'    => $code,
				'message' => $message,
			],
		];
	}

	/**
	 * Analyze captured queries from $wpdb->queries.
	 *
	 * @param array $queries Raw query array from $wpdb->queries.
	 * @param float $threshold Slow query threshold in seconds.
	 * @return array Analysis results.
	 */
	public function analyze_captured_queries( $queries, $threshold = self::SLOW_THRESHOLD, $timings_available = true ) {
		if ( empty( $queries ) ) {
			return [
				'timings_available' => $timings_available,
				'total'         => 0,
				'slow'          => $timings_available ? 0 : null,
				'duplicates'    => 0,
				'by_type'       => [],
				'total_time_ms' => $timings_available ? 0 : null,
				'by_component'  => [],
				'slowest'       => [],
			];
		}

		$total_time   = 0;
		$slow_count   = 0;
		$by_type      = [];
		$by_component = [];
		$sql_hashes   = [];
		$slowest      = [];

		foreach ( $queries as $query ) {
			$sql    = $query[0] ?? '';
			$raw_time = $query[1] ?? null;
			$time   = is_numeric( $raw_time ) ? (float) $raw_time : null;
			$caller = $query[2] ?? '';

			if ( $time !== null ) {
				$total_time += $time;
			}

			$is_slow = $time !== null && $time >= $threshold;
			if ( $is_slow ) {
				$slow_count++;
				$slowest[] = [
					'sql'       => $sql,
					'time_ms'   => round( $time * 1000, 2 ),
					'component' => $this->extract_component( $caller ),
				];
			}

			$type = $this->classify_query_type( $sql );
			if ( ! isset( $by_type[ $type ] ) ) {
				$by_type[ $type ] = 0;
			}
			$by_type[ $type ]++;

			$component = $this->extract_component( $caller );
			if ( ! isset( $by_component[ $component ] ) ) {
				$by_component[ $component ] = 0;
			}
			$by_component[ $component ]++;

			$normalized = $this->normalize_sql( $sql );
			$hash       = md5( $normalized );
			if ( ! isset( $sql_hashes[ $hash ] ) ) {
				$sql_hashes[ $hash ] = 0;
			}
			$sql_hashes[ $hash ]++;
		}

		$duplicate_count = 0;
		foreach ( $sql_hashes as $count ) {
			if ( $count > 1 ) {
				$duplicate_count += $count - 1;
			}
		}

		usort( $slowest, function ( $a, $b ) {
			return $b['time_ms'] <=> $a['time_ms'];
		} );
		$slowest = array_slice( $slowest, 0, 5 );

		arsort( $by_component );

		return [
			'timings_available' => $timings_available,
			'total'         => count( $queries ),
			'slow'          => $timings_available ? $slow_count : null,
			'duplicates'    => $duplicate_count,
			'by_type'       => $by_type,
			'total_time_ms' => $timings_available ? round( $total_time * 1000, 2 ) : null,
			'by_component'  => $by_component,
			'slowest'       => $timings_available ? $slowest : [],
		];
	}

	// =========================================================================
	// Profiling
	// =========================================================================

	/**
	 * Start profiling before dispatch.
	 *
	 * Uses WordPress's native query logging when available so per-query timing
	 * reflects actual execution time. If SAVEQUERIES is already disabled and
	 * cannot be enabled for this request, the profiler falls back to structural
	 * query capture without per-query timing details.
	 *
	 * @param string|bool $mode Profiling mode.
	 * @return array Profiling state.
	 */
	private function start_profiling( $mode ) {
		global $wpdb;

		$state = [
			'start_time'               => microtime( true ),
			'memory_before'            => memory_get_usage(),
			'php_errors'               => [],
			'captured_queries'         => [],
			'query_filter'             => null,
			'log_query_filter'         => null,
			'query_count_before'       => 0,
			'can_capture_query_timings' => false,
		];

		if ( $mode !== 'summary' ) {
			if ( ! defined( 'SAVEQUERIES' ) ) {
				define( 'SAVEQUERIES', true );
			}

			if ( defined( 'SAVEQUERIES' ) && SAVEQUERIES ) {
				$state['can_capture_query_timings'] = true;
				$state['query_count_before']        = is_array( $wpdb->queries ) ? count( $wpdb->queries ) : 0;

				$state['log_query_filter'] = function ( $query_data ) {
					if ( ! is_array( $query_data ) ) {
						$query_data = [];
					}

					$query_data['dbtk_caller'] = $this->get_query_caller();
					return $query_data;
				};

				add_filter( 'log_query_custom_data', $state['log_query_filter'], PHP_INT_MAX, 5 );
			} else {
				$state['query_count_before'] = $wpdb->num_queries;
				$captured                    = &$state['captured_queries'];

				$state['query_filter'] = function ( $query ) use ( &$captured ) {
					$captured[] = [ $query, null, $this->get_query_caller(), microtime( true ) ];
					return $query;
				};

				add_filter( 'query', $state['query_filter'], PHP_INT_MAX );
			}
		}

		// Capture PHP errors during dispatch (full mode only).
		if ( $mode === true || $mode === 'full' ) {
			set_error_handler( function ( $severity, $message, $file, $line ) use ( &$state ) {
				$state['php_errors'][] = [
					'level'   => $this->error_level_name( $severity ),
					'message' => $message,
					'file'    => $file,
					'line'    => $line,
				];
				return false;
			} );
		}

		// For summary mode, just track query count.
		if ( $mode === 'summary' ) {
			$state['query_count_before'] = $wpdb->num_queries;
		}

		return $state;
	}

	/**
	 * Finish profiling after dispatch.
	 *
	 * @param array       $state Profiling state from start_profiling().
	 * @param string|bool $mode  Profiling mode.
	 * @return array Profile data.
	 */
	private function finish_profiling( $state, $mode ) {
		global $wpdb;

		// Remove the query filter.
		if ( null !== $state['query_filter'] ) {
			remove_filter( 'query', $state['query_filter'], PHP_INT_MAX );
		}
		if ( null !== $state['log_query_filter'] ) {
			remove_filter( 'log_query_custom_data', $state['log_query_filter'], PHP_INT_MAX );
		}

		// Restore error handler.
		if ( $mode === true || $mode === 'full' ) {
			restore_error_handler();
		}

		$now            = microtime( true );
		$execution_time = $now - $state['start_time'];
		$memory_after   = memory_get_usage();
		$memory_peak    = memory_get_peak_usage();

		$profile = [
			'execution_time_ms' => round( $execution_time * 1000, 2 ),
			'memory'            => [
				'delta_mb' => round( ( $memory_after - $state['memory_before'] ) / 1024 / 1024, 2 ),
				'peak_mb'  => round( $memory_peak / 1024 / 1024, 2 ),
			],
		];

		if ( $mode !== 'summary' ) {
			if ( ! empty( $state['can_capture_query_timings'] ) ) {
				$captured_queries   = $this->get_logged_queries_since( $wpdb, $state['query_count_before'] );
				$profile['queries'] = $this->analyze_captured_queries( $captured_queries );
			} else {
				$profile['queries'] = $this->analyze_captured_queries(
					$state['captured_queries'],
					self::SLOW_THRESHOLD,
					false
				);
				$profile['queries']['capture_warning'] = 'Per-query timing unavailable because SAVEQUERIES is disabled for this request.';
			}
		} elseif ( $mode === 'summary' ) {
			$count = $wpdb->num_queries - ( $state['query_count_before'] ?? $wpdb->num_queries );
			$profile['queries'] = [ 'total' => max( 0, $count ) ];
		}

		if ( $mode === true || $mode === 'full' ) {
			$profile['php_errors'] = $state['php_errors'];
		}

		return $profile;
	}

	// =========================================================================
	// Private helpers
	// =========================================================================

	/**
	 * Ensure user globals are initialized for REST dispatch.
	 *
	 * WP-CLI sets the current user via --user flag. This method ensures
	 * the user globals are properly initialized before REST dispatch.
	 * If no user is set, permission callbacks will fail naturally.
	 *
	 * @return void
	 */
	private function ensure_auth() {
		if ( function_exists( 'wp_get_current_user' ) ) {
			wp_get_current_user();
		}
	}

	/**
	 * Classify query type from SQL string.
	 *
	 * @param string $sql SQL query.
	 * @return string Query type (SELECT, INSERT, UPDATE, DELETE, OTHER).
	 */
	private function classify_query_type( $sql ) {
		$sql = ltrim( $sql );
		if ( preg_match( '/^\s*(SELECT|INSERT|UPDATE|DELETE|REPLACE|CREATE|ALTER|DROP|SHOW|DESCRIBE|EXPLAIN|SET|START|COMMIT|ROLLBACK)\b/i', $sql, $matches ) ) {
			return strtoupper( $matches[1] );
		}
		return 'OTHER';
	}

	/**
	 * Extract newly logged queries from wpdb when SAVEQUERIES is enabled.
	 *
	 * @param \wpdb $wpdb         WordPress database object.
	 * @param int   $query_offset Number of queries already present before profiling began.
	 * @return array Captured queries normalized to [sql, time, caller, start_time].
	 */
	private function get_logged_queries_since( $wpdb, $query_offset ) {
		if ( ! is_array( $wpdb->queries ) ) {
			return [];
		}

		$recent = array_slice( $wpdb->queries, (int) $query_offset );

		return array_map( function ( $query ) {
			$query_data = $query[4] ?? [];

			if ( is_array( $query_data ) && ! empty( $query_data['dbtk_caller'] ) ) {
				$caller = $query_data['dbtk_caller'];
			} else {
				$caller = $query[2] ?? '';
			}

			return [
				$query[0] ?? '',
				(float) ( $query[1] ?? 0 ),
				$caller,
				$query[3] ?? 0,
			];
		}, $recent );
	}

	/**
	 * Walk the debug backtrace to find the originating file path for a query.
	 *
	 * Skips internal frames (wpdb, WP_Hook, this class) and returns the file
	 * path of the first frame that belongs to a plugin, theme, or WordPress core.
	 *
	 * @return string File path of the originating caller, or empty string.
	 */
	private function get_query_caller() {
		$trace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS );

		// Skip frames: this class, wpdb, WP_Hook, apply_filters.
		$skip_classes = [ self::class, 'wpdb', 'WP_Hook', 'DBTK_DB' ];
		$skip_functions = [ 'apply_filters', 'call_user_func', 'call_user_func_array' ];

		foreach ( $trace as $frame ) {
			$class    = $frame['class'] ?? '';
			$function = $frame['function'] ?? '';
			$file     = $frame['file'] ?? '';

			// Skip internal frames.
			if ( in_array( $class, $skip_classes, true ) ) {
				continue;
			}
			if ( in_array( $function, $skip_functions, true ) ) {
				continue;
			}
			if ( empty( $file ) ) {
				continue;
			}

			// Found a meaningful frame with a file path.
			return $file;
		}

		return '';
	}

	/**
	 * Extract component name from a file path or caller string.
	 *
	 * Identifies which plugin, theme, or WordPress core component triggered
	 * a query based on the file path from the backtrace.
	 *
	 * @param string $caller File path or caller trace string.
	 * @return string Component name (plugin slug, "theme:<name>", or "wordpress-core").
	 */
	private function extract_component( $caller ) {
		if ( empty( $caller ) ) {
			return 'unknown';
		}

		// Check for plugin paths: .../plugins/<plugin-slug>/...
		if ( preg_match( '/plugins\/([^\/]+)\//', $caller, $matches ) ) {
			return $matches[1];
		}

		// Check for theme paths: .../themes/<theme-name>/...
		if ( preg_match( '/themes\/([^\/]+)\//', $caller, $matches ) ) {
			return 'theme:' . $matches[1];
		}

		// Check for WordPress core paths.
		if ( strpos( $caller, 'wp-includes' ) !== false || strpos( $caller, 'wp-admin' ) !== false ) {
			return 'wordpress-core';
		}

		return 'unknown';
	}

	/**
	 * Normalize SQL for duplicate detection.
	 *
	 * @param string $sql SQL query.
	 * @return string Normalized SQL.
	 */
	private function normalize_sql( $sql ) {
		$sql = preg_replace( "/'[^']*'/", "'?'", $sql );
		$sql = preg_replace( '/"[^"]*"/', '"?"', $sql );
		$sql = preg_replace( '/\b\d+\b/', '?', $sql );
		$sql = preg_replace( '/IN\s*\([^)]+\)/i', 'IN (?)', $sql );
		$sql = preg_replace( '/\s+/', ' ', trim( $sql ) );

		return $sql;
	}

	/**
	 * Map PHP error severity constant to readable name.
	 *
	 * @param int $severity PHP error constant.
	 * @return string
	 */
	private function error_level_name( $severity ) {
		$map = [
			E_WARNING      => 'warning',
			E_NOTICE       => 'notice',
			E_DEPRECATED   => 'deprecated',
			E_USER_ERROR   => 'error',
			E_USER_WARNING => 'warning',
			E_USER_NOTICE  => 'notice',
		];

		return $map[ $severity ] ?? 'unknown';
	}
}
