<?php
/**
 * Annotation storage service.
 *
 * Manages reading/writing route annotations in v1 (legacy flat) and v2
 * (structured) formats, with automatic legacy detection and migration.
 *
 * @package DebugToolkit
 */

namespace DebugToolkit\Services;

use DebugToolkit\Error_Handler;

/**
 * Annotation Store service.
 */
class Annotation_Store {

	/**
	 * Path to the schema directory.
	 *
	 * @var string
	 */
	private $schema_dir;

	/**
	 * Valid safety level values.
	 *
	 * @var array
	 */
	const SAFETY_LEVELS = [ 'read-only', 'mutates-data', 'destructive', 'unknown' ];

	/**
	 * Valid verification state values.
	 *
	 * @var array
	 */
	const VERIFICATION_STATES = [ 'inferred', 'verified-source', 'verified-runtime', 'verified-docs' ];

	/**
	 * Maximum import file size in bytes (2MB).
	 *
	 * @var int
	 */
	const MAX_IMPORT_SIZE = 2097152;

	/**
	 * Constructor.
	 *
	 * @param string $schema_dir Path to the schema directory.
	 */
	public function __construct( $schema_dir ) {
		$this->schema_dir = rtrim( $schema_dir, '/' );
	}

	/**
	 * Get all annotations, migrating v1 format if needed.
	 *
	 * @return array V2-structured annotations.
	 */
	public function get_annotations() {
		$data = $this->read_json( 'annotations.json' );

		if ( empty( $data ) ) {
			return [
				'version' => 2,
				'routes'  => [],
			];
		}

		// V2 format has an explicit version key.
		if ( isset( $data['version'] ) && $data['version'] === 2 ) {
			return $data;
		}

		// Legacy v1 flat format — migrate.
		return $this->migrate_v1( $data );
	}

	/**
	 * Save annotations in v2 format.
	 *
	 * @param array $annotations V2-structured annotations.
	 * @return bool True on success, false on failure.
	 */
	public function save_annotations( $annotations ) {
		$annotations['version']    = 2;
		$annotations['updated_at'] = gmdate( 'c' );

		return $this->write_json( 'annotations.json', $annotations );
	}

	/**
	 * Migrate v1 flat format to v2 structured format.
	 *
	 * V1 format: { "/route": { "description": "...", ... } }
	 * V2 format: { "version": 2, "routes": { "/route": { "summary": "...", ... } } }
	 *
	 * @param array $v1 Legacy v1 annotations.
	 * @return array V2-structured annotations.
	 */
	private function migrate_v1( $v1 ) {
		$routes = [];

		foreach ( $v1 as $route => $meta ) {
			if ( ! is_array( $meta ) ) {
				continue;
			}

			$migrated = $meta;

			// Rename 'description' to 'summary' for v2.
			if ( isset( $migrated['description'] ) && ! isset( $migrated['summary'] ) ) {
				$migrated['summary'] = $migrated['description'];
				unset( $migrated['description'] );
			}

			$routes[ $route ] = $migrated;
		}

		return [
			'version' => 2,
			'routes'  => $routes,
		];
	}

	/**
	 * Update route-level or method-level annotation fields.
	 *
	 * @param string      $route  Route path (e.g. '/wc/v3/products').
	 * @param array       $data   Fields to set or delete (empty string deletes).
	 * @param string|null $method HTTP method (e.g. 'POST') or null for route-level.
	 * @return bool True on success, false on failure.
	 * @throws \InvalidArgumentException If enum values are invalid.
	 */
	public function update_route( $route, $data, $method = null ) {
		$this->validate_enums( $data );

		$annotations = $this->get_annotations();

		if ( ! isset( $annotations['routes'][ $route ] ) ) {
			$annotations['routes'][ $route ] = [];
		}

		if ( $method !== null ) {
			$method = strtoupper( $method );
			if ( ! isset( $annotations['routes'][ $route ]['methods'] ) ) {
				$annotations['routes'][ $route ]['methods'] = [];
			}
			if ( ! isset( $annotations['routes'][ $route ]['methods'][ $method ] ) ) {
				$annotations['routes'][ $route ]['methods'][ $method ] = [];
			}
			$annotations['routes'][ $route ]['methods'][ $method ] = $this->merge_fields(
				$annotations['routes'][ $route ]['methods'][ $method ],
				$data
			);
		} else {
			$existing_methods = isset( $annotations['routes'][ $route ]['methods'] )
				? $annotations['routes'][ $route ]['methods']
				: null;

			$annotations['routes'][ $route ] = $this->merge_fields(
				$annotations['routes'][ $route ],
				$data
			);

			if ( $existing_methods !== null ) {
				$annotations['routes'][ $route ]['methods'] = $existing_methods;
			}
		}

		return $this->save_annotations( $annotations );
	}

	/**
	 * Validate enum fields in annotation data.
	 *
	 * @param array $data Annotation data to validate.
	 * @throws \InvalidArgumentException If an enum value is invalid.
	 */
	private function validate_enums( $data ) {
		if ( isset( $data['safety'] ) && $data['safety'] !== '' ) {
			if ( ! in_array( $data['safety'], self::SAFETY_LEVELS, true ) ) {
				throw new \InvalidArgumentException(
					"Invalid safety level: '{$data['safety']}'"
				);
			}
		}

		if ( isset( $data['verification'] ) && $data['verification'] !== '' ) {
			if ( ! in_array( $data['verification'], self::VERIFICATION_STATES, true ) ) {
				throw new \InvalidArgumentException(
					"Invalid verification state: '{$data['verification']}'"
				);
			}
		}
	}

	/**
	 * Merge new fields into existing data, deleting fields with empty string values.
	 *
	 * @param array $existing Current field data.
	 * @param array $new      New field data (empty string means delete).
	 * @return array Merged result.
	 */
	private function merge_fields( $existing, $new ) {
		foreach ( $new as $key => $value ) {
			if ( $value === '' ) {
				unset( $existing[ $key ] );
			} else {
				$existing[ $key ] = $value;
			}
		}

		return $existing;
	}

	/**
	 * Apply annotations to discovered source data.
	 *
	 * Merges route-level and method-level annotations into the endpoint arrays
	 * of the provided sources structure.
	 *
	 * @param array $sources Discovered sources keyed by plugin slug.
	 * @return array Modified sources with annotations merged into endpoints.
	 */
	public function apply_to_sources( $sources ) {
		$annotations = $this->get_annotations();
		$routes      = isset( $annotations['routes'] ) ? $annotations['routes'] : [];

		foreach ( $sources as &$source ) {
			if ( empty( $source['endpoints'] ) || ! is_array( $source['endpoints'] ) ) {
				continue;
			}

			foreach ( $source['endpoints'] as &$endpoint ) {
				$route = isset( $endpoint['route'] ) ? $endpoint['route'] : '';

				if ( $route === '' || ! isset( $routes[ $route ] ) ) {
					continue;
				}

				$route_data = $routes[ $route ];

				// Separate method-level annotations from route-level fields.
				$method_annotations = isset( $route_data['methods'] ) ? $route_data['methods'] : [];
				unset( $route_data['methods'] );

				// Merge route-level fields directly into the endpoint.
				foreach ( $route_data as $key => $value ) {
					$endpoint[ $key ] = $value;
				}

				// Store method-level annotations under a separate key.
				if ( ! empty( $method_annotations ) ) {
					$endpoint['methods_annotations'] = $method_annotations;
				}
			}
			unset( $endpoint );
		}
		unset( $source );

		return $sources;
	}

	/**
	 * Export annotations for a specific source as a pack.
	 *
	 * @param array  $sources        Discovered sources keyed by plugin slug.
	 * @param string $source_slug    Source slug to export.
	 * @param bool   $template       If true, include empty semantic fields per method.
	 * @param bool   $annotated_only If true, skip routes with no annotations.
	 * @return array Pack-format array with schema_version, pack metadata, routes.
	 * @throws \InvalidArgumentException If source not found.
	 */
	public function export_source( $sources, $source_slug, $template = false, $annotated_only = false ) {
		if ( ! isset( $sources[ $source_slug ] ) ) {
			throw new \InvalidArgumentException( "Source not found: '{$source_slug}'" );
		}

		$source      = $sources[ $source_slug ];
		$namespace   = isset( $source['namespace'] ) ? $source['namespace'] : '';
		$annotations = $this->get_annotations();
		$routes_data = isset( $annotations['routes'] ) ? $annotations['routes'] : [];
		$export      = [];

		$endpoints = isset( $source['endpoints'] ) ? $source['endpoints'] : [];

		$empty_semantic = [
			'summary'          => '',
			'purpose'          => '',
			'safety'           => '',
			'auth_note'        => '',
			'returns_summary'  => '',
			'verification'     => '',
		];

		foreach ( $endpoints as $endpoint ) {
			$route   = isset( $endpoint['route'] ) ? $endpoint['route'] : '';
			$methods = isset( $endpoint['methods'] ) ? $endpoint['methods'] : [];

			if ( $route === '' ) {
				continue;
			}

			$has_annotation = isset( $routes_data[ $route ] );

			if ( $annotated_only && ! $has_annotation ) {
				continue;
			}

			$route_entry = [];

			// Route-level annotation fields (excluding 'methods').
			if ( $has_annotation ) {
				$route_ann = $routes_data[ $route ];
				$method_annotations = isset( $route_ann['methods'] ) ? $route_ann['methods'] : [];
				unset( $route_ann['methods'] );

				foreach ( $route_ann as $key => $value ) {
					$route_entry[ $key ] = $value;
				}
			}

			// Build methods.
			$methods_export = [];
			foreach ( $methods as $method ) {
				$method = strtoupper( $method );

				if ( $template ) {
					$methods_export[ $method ] = $empty_semantic;
				} elseif ( $has_annotation && isset( $method_annotations[ $method ] ) ) {
					$methods_export[ $method ] = $method_annotations[ $method ];
				}
			}

			if ( ! empty( $methods_export ) ) {
				$route_entry['methods'] = $methods_export;
			}

			$export[ $route ] = $route_entry;
		}

		return [
			'schema_version' => 2,
			'pack'           => [
				'source'    => $source_slug,
				'namespace' => $namespace,
				'name'      => isset( $source['name'] ) ? $source['name'] : $source_slug,
			],
			'routes'         => $export,
		];
	}

	/**
	 * Import a pack of annotations.
	 *
	 * @param array  $pack    Pack-format array.
	 * @param string $mode    Import mode: 'merge' or 'replace-source'.
	 * @param bool   $dry_run If true, validate and return result without writing.
	 * @return array Result with success, routes_affected, dry_run keys.
	 * @throws \InvalidArgumentException If pack structure or content is invalid.
	 */
	public function import_pack( $pack, $mode = 'merge', $dry_run = false ) {
		$this->validate_pack_structure( $pack );
		$this->validate_pack_content( $pack );

		$annotations   = $this->get_annotations();
		$import_routes = $pack['routes'];
		$namespace     = $pack['pack']['namespace'];

		if ( $mode === 'replace-source' ) {
			/** @var array<string, mixed> $existing_routes */
			$existing_routes = $annotations['routes'];
			foreach ( $existing_routes as $existing_route => $_ ) {
				if ( $this->route_matches_namespace( $existing_route, $namespace ) ) {
					unset( $annotations['routes'][ $existing_route ] );
				}
			}
		}

		$affected = 0;

		foreach ( $import_routes as $route => $route_data ) {
			if ( ! isset( $annotations['routes'][ $route ] ) ) {
				$annotations['routes'][ $route ] = [];
			}

			// Separate methods from route-level data.
			$method_data = isset( $route_data['methods'] ) ? $route_data['methods'] : [];
			unset( $route_data['methods'] );

			// Merge route-level fields.
			$annotations['routes'][ $route ] = $this->merge_fields(
				$annotations['routes'][ $route ],
				$route_data
			);

			// Merge method-level fields.
			if ( ! empty( $method_data ) ) {
				if ( ! isset( $annotations['routes'][ $route ]['methods'] ) ) {
					$annotations['routes'][ $route ]['methods'] = [];
				}
				foreach ( $method_data as $method => $fields ) {
					if ( ! isset( $annotations['routes'][ $route ]['methods'][ $method ] ) ) {
						$annotations['routes'][ $route ]['methods'][ $method ] = [];
					}
					$annotations['routes'][ $route ]['methods'][ $method ] = $this->merge_fields(
						$annotations['routes'][ $route ]['methods'][ $method ],
						$fields
					);
				}
			}

			$affected++;
		}

		if ( ! $dry_run ) {
			if ( ! $this->save_annotations( $annotations ) ) {
				throw new \RuntimeException( 'Failed to save imported annotations.' );
			}
		}

		return [
			'success'         => true,
			'routes_affected' => $affected,
			'dry_run'         => $dry_run,
		];
	}

	/**
	 * Validate pack structure has required keys.
	 *
	 * @param array $pack Pack data to validate.
	 * @throws \InvalidArgumentException If required keys are missing.
	 */
	private function validate_pack_structure( $pack ) {
		if ( ! isset( $pack['pack'] ) || ! is_array( $pack['pack'] ) ) {
			throw new \InvalidArgumentException( 'Invalid pack: missing "pack" key' );
		}

		if ( ! isset( $pack['pack']['source'] ) ) {
			throw new \InvalidArgumentException( 'Invalid pack: missing "pack.source" key' );
		}

		if ( ! isset( $pack['pack']['namespace'] ) ) {
			throw new \InvalidArgumentException( 'Invalid pack: missing "pack.namespace" key' );
		}

		if ( ! isset( $pack['routes'] ) || ! is_array( $pack['routes'] ) ) {
			throw new \InvalidArgumentException( 'Invalid pack: missing "routes" key' );
		}
	}

	/**
	 * Validate pack content for valid enum values.
	 *
	 * @param array $pack Pack data to validate.
	 * @throws \InvalidArgumentException If enum values are invalid.
	 */
	private function validate_pack_content( $pack ) {
		$namespace = $pack['pack']['namespace'];

		foreach ( $pack['routes'] as $route => $route_data ) {
			if ( ! $this->route_matches_namespace( $route, $namespace ) ) {
				throw new \InvalidArgumentException(
					sprintf(
						'Route "%s" does not belong to namespace "%s".',
						$route,
						$namespace
					)
				);
			}

			// Check route-level enums.
			$this->validate_enums( $route_data );

			// Check method-level enums.
			if ( isset( $route_data['methods'] ) && is_array( $route_data['methods'] ) ) {
				foreach ( $route_data['methods'] as $method_data ) {
					$this->validate_enums( $method_data );
				}
			}
		}
	}

	/**
	 * Check whether a route belongs to a namespace, including the namespace root route.
	 *
	 * @param string $route     REST route path.
	 * @param string $namespace REST namespace (without leading slash).
	 * @return bool True if the route belongs to the namespace.
	 */
	private function route_matches_namespace( $route, $namespace ) {
		$namespace_root = '/' . ltrim( $namespace, '/' );

		return $route === $namespace_root || strpos( $route, $namespace_root . '/' ) === 0;
	}

	/**
	 * Generate a compact bootstrap data structure for a source.
	 *
	 * @param array       $sources        Discovered sources keyed by plugin slug.
	 * @param string      $source_slug    Source slug.
	 * @param bool        $annotated_only If true, only include annotated routes.
	 * @param int|null    $max_routes     Maximum number of routes to include.
	 * @return array Bootstrap data structure.
	 * @throws \InvalidArgumentException If source not found.
	 */
	public function generate_bootstrap( $sources, $source_slug, $annotated_only = false, $max_routes = null ) {
		if ( ! isset( $sources[ $source_slug ] ) ) {
			throw new \InvalidArgumentException( "Source not found: '{$source_slug}'" );
		}

		$source      = $sources[ $source_slug ];
		$namespace   = isset( $source['namespace'] ) ? $source['namespace'] : '';
		$name        = isset( $source['name'] ) ? $source['name'] : $source_slug;
		$endpoints   = isset( $source['endpoints'] ) ? $source['endpoints'] : [];
		$annotations = $this->get_annotations();
		$routes_data = isset( $annotations['routes'] ) ? $annotations['routes'] : [];

		$route_count          = count( $endpoints );
		$annotated_route_count = 0;
		$safety_counts        = [];
		$annotated_routes     = [];
		$unannotated_routes   = [];

		foreach ( $endpoints as $endpoint ) {
			$route   = isset( $endpoint['route'] ) ? $endpoint['route'] : '';
			$methods = isset( $endpoint['methods'] ) ? $endpoint['methods'] : [];

			if ( $route === '' ) {
				continue;
			}

			$has_annotation = isset( $routes_data[ $route ] );
			$route_ann      = $has_annotation ? $routes_data[ $route ] : [];
			$method_anns    = isset( $route_ann['methods'] ) ? $route_ann['methods'] : [];

			if ( $has_annotation ) {
				$annotated_route_count++;
			}

			// Count safety levels from method annotations.
			foreach ( $method_anns as $mdata ) {
				if ( ! empty( $mdata['safety'] ) ) {
					$level = $mdata['safety'];
					if ( ! isset( $safety_counts[ $level ] ) ) {
						$safety_counts[ $level ] = 0;
					}
					$safety_counts[ $level ]++;
				}
			}

			// Build route entry.
			$route_entry = [
				'route'   => $route,
				'summary' => isset( $route_ann['summary'] ) ? $route_ann['summary'] : '',
				'methods' => [],
			];

			foreach ( $methods as $method ) {
				$method = strtoupper( $method );
				$mdata  = isset( $method_anns[ $method ] ) ? $method_anns[ $method ] : [];

				$method_entry = [];
				if ( ! empty( $mdata['summary'] ) ) {
					$method_entry['summary'] = $mdata['summary'];
				}
				if ( ! empty( $mdata['safety'] ) ) {
					$method_entry['safety'] = $mdata['safety'];
				}
				if ( ! empty( $mdata['verification'] ) ) {
					$method_entry['verification'] = $mdata['verification'];
				}

				if ( ! empty( $method_entry ) ) {
					$route_entry['methods'][ $method ] = $method_entry;
				}
			}

			if ( $has_annotation ) {
				$annotated_routes[] = $route_entry;
			} else {
				$unannotated_routes[] = $route_entry;
			}
		}

		// Sort: annotated first, then by path within each group.
		usort( $annotated_routes, function ( $a, $b ) {
			return strcmp( $a['route'], $b['route'] );
		} );
		usort( $unannotated_routes, function ( $a, $b ) {
			return strcmp( $a['route'], $b['route'] );
		} );

		if ( $annotated_only ) {
			$all_routes = $annotated_routes;
		} else {
			$all_routes = array_merge( $annotated_routes, $unannotated_routes );
		}

		if ( $max_routes !== null && count( $all_routes ) > $max_routes ) {
			$all_routes = array_slice( $all_routes, 0, $max_routes );
		}

		return [
			'source'               => $source_slug,
			'name'                 => $name,
			'namespace'            => $namespace,
			'route_count'          => $route_count,
			'annotated_route_count' => $annotated_route_count,
			'safety_counts'        => $safety_counts,
			'routes'               => $all_routes,
		];
	}

	/**
	 * Format bootstrap data as markdown.
	 *
	 * @param array $bootstrap Bootstrap data from generate_bootstrap().
	 * @return string Formatted markdown string.
	 */
	public function format_bootstrap_markdown( $bootstrap ) {
		$lines = [];

		$lines[] = "# {$bootstrap['name']} API Brief";
		$lines[] = '';
		$lines[] = "Source: {$bootstrap['source']}";
		$lines[] = "Namespace: {$bootstrap['namespace']}";
		$lines[] = "Discovered routes: {$bootstrap['route_count']}";
		$lines[] = "Annotated routes: {$bootstrap['annotated_route_count']}";

		if ( ! empty( $bootstrap['safety_counts'] ) ) {
			$lines[] = '';
			$lines[] = '## Safety Overview';
			foreach ( $bootstrap['safety_counts'] as $level => $count ) {
				$lines[] = "- {$level}: {$count}";
			}
		}

		if ( ! empty( $bootstrap['routes'] ) ) {
			$lines[] = '';
			$lines[] = '## Routes';

			foreach ( $bootstrap['routes'] as $route_entry ) {
				$lines[] = '';
				$lines[] = "### {$route_entry['route']}";
				if ( ! empty( $route_entry['summary'] ) ) {
					$lines[] = $route_entry['summary'];
				}

				if ( ! empty( $route_entry['methods'] ) ) {
					foreach ( $route_entry['methods'] as $method => $mdata ) {
						$lines[] = "- {$method}";
						if ( ! empty( $mdata['summary'] ) ) {
							$lines[] = "  Summary: {$mdata['summary']}";
						}
						if ( ! empty( $mdata['safety'] ) ) {
							$lines[] = "  Safety: {$mdata['safety']}";
						}
						if ( ! empty( $mdata['verification'] ) ) {
							$lines[] = "  Verification: {$mdata['verification']}";
						}
					}
				}
			}
		}

		$lines[] = '';

		return implode( "\n", $lines );
	}

	/**
	 * Read a JSON file from the schema directory.
	 *
	 * @param string $filename File name (relative to schema dir).
	 * @return array Decoded data or empty array on failure.
	 */
	private function read_json( $filename ) {
		$path = $this->schema_dir . '/' . $filename;

		if ( ! file_exists( $path ) || ! is_readable( $path ) ) {
			return [];
		}

		$contents = file_get_contents( $path );
		if ( $contents === false ) {
			return [];
		}

		$data = json_decode( $contents, true );
		if ( ! is_array( $data ) ) {
			return [];
		}

		return $data;
	}

	/**
	 * Write data as JSON to the schema directory.
	 *
	 * @param string $filename File name (relative to schema dir).
	 * @param array  $data     Data to encode.
	 * @return bool True on success, false on failure.
	 */
	private function write_json( $filename, $data ) {
		$path = $this->schema_dir . '/' . $filename;

		if ( ! is_dir( $this->schema_dir ) ) {
			if ( ! mkdir( $this->schema_dir, 0755, true ) ) {
				return false;
			}
		}

		$json = json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		if ( $json === false ) {
			return false;
		}

		return file_put_contents( $path, $json ) !== false;
	}
}
