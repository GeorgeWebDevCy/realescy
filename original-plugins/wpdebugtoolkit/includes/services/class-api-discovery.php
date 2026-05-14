<?php
/**
 * API Discovery service.
 *
 * Manages schema storage, route discovery, search, and annotations.
 *
 * @package DebugToolkit
 */

namespace DebugToolkit\Services;

use DebugToolkit\Error_Handler;

/**
 * API Discovery service.
 */
class Api_Discovery {

	/**
	 * Path to the api-schema directory.
	 *
	 * @var string
	 */
	private $schema_dir;

	/**
	 * Cached WPDT static schema.
	 *
	 * @var array|null
	 */
	private $wpdt_schema_cache = null;

	/**
	 * Annotation store instance.
	 *
	 * @var Annotation_Store
	 */
	private $annotation_store;

	/**
	 * Constructor.
	 *
	 * @param string|null $schema_dir Override schema directory (for testing).
	 */
	public function __construct( $schema_dir = null ) {
		if ( $schema_dir ) {
			$this->schema_dir = $schema_dir;
		} else {
			$upload_dir       = wp_upload_dir();
			$this->schema_dir = $upload_dir['basedir'] . '/debug-toolkit/api-schema';
		}
		$this->annotation_store = new Annotation_Store( $this->schema_dir );
	}

	/**
	 * Get the annotation store instance.
	 *
	 * @return Annotation_Store
	 */
	public function get_annotation_store() {
		return $this->annotation_store;
	}

	/**
	 * Get the hand-crafted WPDT schema.
	 *
	 * @return array
	 */
	public function get_wpdt_schema() {
		if ( $this->wpdt_schema_cache !== null ) {
			return $this->wpdt_schema_cache;
		}

		$static_path = defined( 'DBTK_DEBUG_TOOLKIT_PATH' )
			? DBTK_DEBUG_TOOLKIT_PATH . 'includes/data/wpdt-schema.json'
			: dirname( __DIR__ ) . '/data/wpdt-schema.json';

		if ( ! file_exists( $static_path ) ) {
			Error_Handler::log( 'WPDT static schema not found: ' . $static_path, 'Api_Discovery', 'warning' );
			return [];
		}

		$contents = file_get_contents( $static_path );
		$schema   = json_decode( $contents, true );

		if ( ! is_array( $schema ) ) {
			Error_Handler::log( 'WPDT static schema invalid JSON', 'Api_Discovery', 'error' );
			return [];
		}

		$this->wpdt_schema_cache = $schema;
		return $schema;
	}

	/**
	 * Get the complete merged schema (WPDT + discovered + annotations).
	 *
	 * Priority: WPDT static > annotations > discovered.
	 *
	 * @return array Keyed by source slug.
	 */
	public function get_schema() {
		$sources = [];

		// Layer 1: Discovered schema (lowest priority).
		$discovered = $this->read_json( 'discovered.json' );
		if ( ! empty( $discovered['sources'] ) ) {
			$sources = $discovered['sources'];
		}

		// Layer 2: Apply structured annotations via AnnotationStore.
		$sources = $this->annotation_store->apply_to_sources( $sources );

		// Layer 3: WPDT static schema (highest priority).
		$wpdt = $this->get_wpdt_schema();
		if ( ! empty( $wpdt ) ) {
			$sources['wpdebugtoolkit'] = $this->normalize_wpdt_source( $wpdt );
		}

		// Phase 2 hook: allow plugins to provide their own schema.
		if ( function_exists( 'apply_filters' ) ) {
			$sources = apply_filters( 'dbtk_api_schema', $sources );
		}

		return $sources;
	}

	/**
	 * Get full detail for a single route across all sources.
	 *
	 * @param string $route Route path.
	 * @return array|null
	 */
	public function get_route( $route ) {
		$schema = $this->get_schema();

		foreach ( $schema as $source ) {
			if ( empty( $source['endpoints'] ) ) {
				continue;
			}
			foreach ( $source['endpoints'] as $endpoint ) {
				if ( ( $endpoint['route'] ?? '' ) === $route ) {
					return $endpoint;
				}
			}
		}

		return null;
	}

	/**
	 * Search routes by keyword across paths, descriptions, and param names.
	 *
	 * @param string $keyword Search term.
	 * @return array Matching endpoints with source info.
	 */
	public function search( $keyword ) {
		$keyword = strtolower( $keyword );
		$results = [];
		$schema  = $this->get_schema();

		foreach ( $schema as $source_slug => $source ) {
			if ( empty( $source['endpoints'] ) ) {
				continue;
			}
			foreach ( $source['endpoints'] as $endpoint ) {
				if ( $this->endpoint_matches( $endpoint, $keyword ) ) {
					$endpoint['source'] = $source_slug;
					$results[]          = $endpoint;
				}
			}
		}

		return $results;
	}

	/**
	 * Save a user-provided annotation for a route.
	 *
	 * @param string $route Route path.
	 * @param array  $data  Annotation data (e.g., ['description' => '...']).
	 * @return bool
	 */
	public function update_route( $route, $data ) {
		return $this->annotation_store->update_route( $route, $data );
	}

	/**
	 * Discover all registered REST routes and save to discovered.json.
	 *
	 * @return array Discovery result with route count.
	 */
	public function discover() {
		$server = rest_get_server();
		$routes = $server->get_routes();

		$sources    = [];
		$namespaces = $server->get_namespaces();

		foreach ( $routes as $route_pattern => $handlers ) {
			if ( $route_pattern === '/' ) {
				continue;
			}

			$namespace = $this->extract_namespace( $route_pattern, $namespaces );
			if ( ! $namespace ) {
				continue;
			}

			$source_slug = $this->namespace_to_slug( $namespace );

			if ( ! isset( $sources[ $source_slug ] ) ) {
				$sources[ $source_slug ] = [
					'name'        => $this->resolve_source_name( $namespace ),
					'namespace'   => $namespace,
					'plugin_file' => $this->resolve_plugin_file( $namespace ),
					'route_count' => 0,
					'endpoints'   => [],
				];
			}

			$endpoint = $this->extract_endpoint( $route_pattern, $handlers );
			if ( $endpoint ) {
				$sources[ $source_slug ]['endpoints'][] = $endpoint;
			}
		}

		foreach ( $sources as $slug => $source ) {
			$sources[ $slug ]['route_count'] = count( $source['endpoints'] );
		}

		// Preserve annotations via AnnotationStore.
		$sources = $this->annotation_store->apply_to_sources( $sources );

		$data = [
			'generated_at' => gmdate( 'c' ),
			'version'      => 2,
			'sources'      => $sources,
		];

		$this->ensure_schema_dir();
		$this->write_json( 'discovered.json', $data );

		$total_routes = 0;
		foreach ( $sources as $source ) {
			$total_routes += $source['route_count'];
		}

		return [
			'success'       => true,
			'source_count'  => count( $sources ),
			'route_count'   => $total_routes,
		];
	}

	// =========================================================================
	// Private helpers
	// =========================================================================

	/**
	 * Check if an endpoint matches a search keyword.
	 *
	 * @param array  $endpoint Endpoint data.
	 * @param string $keyword  Lowercased search term.
	 * @return bool
	 */
	private function endpoint_matches( $endpoint, $keyword ) {
		if ( stripos( $endpoint['route'] ?? '', $keyword ) !== false ) {
			return true;
		}

		// Search description and summary.
		foreach ( [ 'description', 'summary', 'purpose', 'auth_note', 'returns_summary' ] as $field ) {
			if ( stripos( $endpoint[ $field ] ?? '', $keyword ) !== false ) {
				return true;
			}
		}

		// Search tags.
		if ( ! empty( $endpoint['tags'] ) ) {
			foreach ( $endpoint['tags'] as $tag ) {
				if ( stripos( $tag, $keyword ) !== false ) {
					return true;
				}
			}
		}

		// Search params.
		if ( ! empty( $endpoint['params'] ) ) {
			foreach ( $endpoint['params'] as $param_name => $param_data ) {
				if ( stripos( $param_name, $keyword ) !== false ) {
					return true;
				}
				if ( stripos( $param_data['description'] ?? '', $keyword ) !== false ) {
					return true;
				}
			}
		}

		// Search method-level annotations.
		if ( ! empty( $endpoint['methods_annotations'] ) ) {
			foreach ( $endpoint['methods_annotations'] as $method_annot ) {
				foreach ( [ 'summary', 'purpose', 'returns_summary' ] as $field ) {
					if ( stripos( $method_annot[ $field ] ?? '', $keyword ) !== false ) {
						return true;
					}
				}
				if ( ! empty( $method_annot['tags'] ) ) {
					foreach ( $method_annot['tags'] as $tag ) {
						if ( stripos( $tag, $keyword ) !== false ) {
							return true;
						}
					}
				}
			}
		}

		return false;
	}

	/**
	 * Extract namespace from a route pattern.
	 *
	 * @param string $route_pattern Route pattern.
	 * @param array  $namespaces   Registered namespaces.
	 * @return string|null
	 */
	private function extract_namespace( $route_pattern, $namespaces ) {
		$trimmed = ltrim( $route_pattern, '/' );
		foreach ( $namespaces as $ns ) {
			if ( strpos( $trimmed, $ns . '/' ) === 0 || $trimmed === $ns ) {
				return $ns;
			}
		}
		return null;
	}

	/**
	 * Convert a REST namespace to a slug.
	 *
	 * @param string $namespace REST namespace.
	 * @return string
	 */
	private function namespace_to_slug( $namespace ) {
		$map = [
			'wp/v2'               => 'wordpress-core',
			'wpdebugtoolkit/v1'   => 'wpdebugtoolkit',
		];

		if ( isset( $map[ $namespace ] ) ) {
			return $map[ $namespace ];
		}

		$slug = preg_replace( '/\/v\d+$/', '', $namespace );
		return sanitize_title( $slug );
	}

	/**
	 * Resolve a human-readable source name from namespace.
	 *
	 * @param string $namespace REST namespace.
	 * @return string
	 */
	private function resolve_source_name( $namespace ) {
		$known = [
			'wp/v2'             => 'WordPress Core',
			'wpdebugtoolkit/v1' => 'WP Debug Toolkit Pro',
			'wc/v3'             => 'WooCommerce',
			'jetpack/v4'        => 'Jetpack',
			'wp-site-health/v1' => 'WordPress Site Health',
		];

		if ( isset( $known[ $namespace ] ) ) {
			return $known[ $namespace ];
		}

		$slug = preg_replace( '/\/v\d+$/', '', $namespace );
		return ucwords( str_replace( [ '-', '_' ], ' ', $slug ) );
	}

	/**
	 * Try to resolve which plugin file owns a namespace.
	 *
	 * @param string $namespace REST namespace.
	 * @return string
	 */
	private function resolve_plugin_file( $namespace ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			return '';
		}

		$slug = preg_replace( '/\/v\d+$/', '', $namespace );

		$plugins = get_plugins();
		foreach ( $plugins as $file => $data ) {
			$plugin_slug = dirname( $file );
			if ( $plugin_slug === $slug ) {
				return $file;
			}
		}

		return '';
	}

	/**
	 * Extract endpoint metadata from route handlers.
	 *
	 * @param string $route_pattern Route pattern.
	 * @param array  $handlers      Route handler registrations.
	 * @return array|null
	 */
	private function extract_endpoint( $route_pattern, $handlers ) {
		$methods             = [];
		$params              = [];
		$permission_callback = '';
		$handler_details     = [];

		foreach ( $handlers as $handler ) {
			if ( ! is_array( $handler ) ) {
				continue;
			}

			$handler_methods = [];
			if ( ! empty( $handler['methods'] ) ) {
				if ( is_array( $handler['methods'] ) ) {
					$handler_methods = array_keys( array_filter( $handler['methods'] ) );
					$methods         = array_merge( $methods, $handler_methods );
				}
			}

			$handler_params = [];
			if ( ! empty( $handler['args'] ) && is_array( $handler['args'] ) ) {
				foreach ( $handler['args'] as $arg_name => $arg_data ) {
					$param_info = [
						'type'        => $arg_data['type'] ?? 'string',
						'required'    => ! empty( $arg_data['required'] ),
						'default'     => $arg_data['default'] ?? null,
						'description' => $arg_data['description'] ?? '',
					];
					if ( ! empty( $arg_data['enum'] ) ) {
						$param_info['enum'] = $arg_data['enum'];
					}

					if ( ! isset( $params[ $arg_name ] ) ) {
						$params[ $arg_name ] = $param_info;
					}
					$handler_params[ $arg_name ] = $param_info;
				}
			}

			$handler_perm = '';
			if ( ! empty( $handler['permission_callback'] ) ) {
				$handler_perm = $this->stringify_callback( $handler['permission_callback'] );
				if ( ! $permission_callback ) {
					$permission_callback = $handler_perm;
				}
			}

			// Build per-method handler detail.
			foreach ( $handler_methods as $m ) {
				$detail = [];
				if ( $handler_perm ) {
					$detail['permission_callback'] = $handler_perm;
				}
				if ( ! empty( $handler_params ) ) {
					$detail['params'] = $handler_params;
				}
				$handler_details[ $m ] = $detail;
			}
		}

		if ( empty( $methods ) ) {
			return null;
		}

		$endpoint = [
			'route'   => $route_pattern,
			'methods' => array_unique( $methods ),
			'params'  => $params,
		];

		if ( $permission_callback ) {
			$endpoint['permission_callback'] = $permission_callback;
		}

		if ( ! empty( $handler_details ) ) {
			$endpoint['handlers'] = $handler_details;
		}

		return $endpoint;
	}

	/**
	 * Convert a callback to a string representation.
	 *
	 * @param mixed $callback The callback to stringify.
	 * @return string
	 */
	private function stringify_callback( $callback ) {
		if ( is_array( $callback ) ) {
			if ( is_object( $callback[0] ) ) {
				return get_class( $callback[0] ) . '::' . $callback[1];
			} elseif ( is_string( $callback[0] ) ) {
				return $callback[0] . '::' . $callback[1];
			}
		} elseif ( is_string( $callback ) ) {
			return $callback;
		}
		return '';
	}

	/**
	 * Normalize the WPDT static schema into the source format used by get_schema().
	 *
	 * @param array $wpdt Raw WPDT schema from JSON file.
	 * @return array
	 */
	private function normalize_wpdt_source( $wpdt ) {
		$endpoints = [];

		if ( ! empty( $wpdt['endpoint_groups'] ) ) {
			foreach ( $wpdt['endpoint_groups'] as $group ) {
				if ( ! empty( $group['routes'] ) ) {
					foreach ( $group['routes'] as $route ) {
						$endpoints[] = $route;
					}
				}
			}
		}

		return [
			'name'         => $wpdt['plugin']['name'] ?? 'WP Debug Toolkit Pro',
			'namespace'    => $wpdt['plugin']['namespace'] ?? 'wpdebugtoolkit/v1',
			'route_count'  => count( $endpoints ),
			'endpoints'    => $endpoints,
			'cli_commands' => $wpdt['cli_commands'] ?? [],
		];
	}

	/**
	 * Read a JSON file from the schema directory.
	 *
	 * @param string $filename File name.
	 * @return array
	 */
	private function read_json( $filename ) {
		$path = $this->schema_dir . '/' . $filename;
		if ( ! file_exists( $path ) ) {
			return [];
		}

		$contents = file_get_contents( $path );
		$data     = json_decode( $contents, true );

		return is_array( $data ) ? $data : [];
	}

	/**
	 * Write a JSON file to the schema directory.
	 *
	 * @param string $filename File name.
	 * @param array  $data     Data to encode.
	 * @return bool
	 */
	private function write_json( $filename, $data ) {
		$this->ensure_schema_dir();
		$path = $this->schema_dir . '/' . $filename;

		$json = json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		return file_put_contents( $path, $json, LOCK_EX ) !== false;
	}

	/**
	 * Ensure the schema directory exists.
	 *
	 * @return void
	 */
	private function ensure_schema_dir() {
		if ( ! is_dir( $this->schema_dir ) ) {
			mkdir( $this->schema_dir, 0755, true );
		}
	}
}
