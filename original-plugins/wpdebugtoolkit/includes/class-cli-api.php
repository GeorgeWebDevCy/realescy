<?php

namespace DebugToolkit;

use WP_CLI;

/**
 * Discover, search, inspect, and call any WordPress REST API endpoint.
 *
 * ## EXAMPLES
 *
 *     # List all WPDT endpoints
 *     $ wp dbtk api list --source=wpdebugtoolkit
 *
 *     # Discover all REST routes on this site
 *     $ wp dbtk api discover
 *
 *     # Search for endpoints related to products
 *     $ wp dbtk api search "product"
 *
 *     # Show details for a specific route
 *     $ wp dbtk api show /wc/v3/products
 *
 *     # Call an endpoint
 *     $ wp dbtk api call GET /wp/v2/posts --params='{"per_page":5}'
 *
 *     # Call with profiling
 *     $ wp dbtk api call GET /wc/v3/products --profile
 *
 *     # Annotate an endpoint
 *     $ wp dbtk api edit /wc/v3/products --description="List WooCommerce products"
 */
class CLI_Api {

	use Traits\CLI_Output;

	/**
	 * List REST routes from the schema store.
	 *
	 * Shows WPDT endpoints by default. Run `wp dbtk api discover` first
	 * to include third-party and WordPress core routes.
	 *
	 * ## OPTIONS
	 *
	 * [--namespace=<namespace>]
	 * : Filter by REST namespace (e.g., wc/v3, wp/v2).
	 *
	 * [--method=<method>]
	 * : Filter by HTTP method (GET, POST, PUT, DELETE).
	 *
	 * [--source=<source>]
	 * : Filter by source plugin slug (e.g., wpdebugtoolkit, woocommerce).
	 *
	 * [--annotated-only]
	 * : Only show routes with annotations.
	 *
	 * [--tag=<tag>]
	 * : Filter by tag.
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
	 *     $ wp dbtk api list
	 *     $ wp dbtk api list --namespace=wc/v3 --method=GET
	 *     $ wp dbtk api list --source=wpdebugtoolkit --format=json
	 *
	 * @subcommand list
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function list_routes( $args, $assoc_args ) {
		try {
			/** @var Services\Api_Discovery $discovery */
			$discovery = Core::get_service( 'api_discovery' );

			$schema = $discovery->get_schema();
			$rows   = [];
			$has_discovered = count( $schema ) > 1;

			$filter_ns     = $assoc_args['namespace'] ?? null;
			$filter_method = isset( $assoc_args['method'] ) ? strtoupper( $assoc_args['method'] ) : null;
			$filter_source  = $assoc_args['source'] ?? null;
			$annotated_only = isset( $assoc_args['annotated-only'] );
			$filter_tag     = $assoc_args['tag'] ?? null;

			foreach ( $schema as $source_slug => $source ) {
				if ( $filter_source && $source_slug !== $filter_source ) {
					continue;
				}
				if ( $filter_ns && ( $source['namespace'] ?? '' ) !== $filter_ns ) {
					continue;
				}

				if ( empty( $source['endpoints'] ) ) {
					continue;
				}

				foreach ( $source['endpoints'] as $endpoint ) {
					$methods = $endpoint['methods'] ?? [];
					if ( $filter_method && ! in_array( $filter_method, $methods, true ) ) {
						continue;
					}

					if ( $annotated_only && ! $this->endpoint_has_annotations( $endpoint ) ) {
						continue;
					}

					if ( $filter_tag && ! $this->endpoint_has_tag( $endpoint, $filter_tag ) ) {
						continue;
					}

					$rows[] = [
						'Source'      => $source_slug,
						'Route'       => $endpoint['route'] ?? '',
						'Methods'     => implode( ', ', $methods ),
						'Description' => $endpoint['summary'] ?? $endpoint['description'] ?? '',
					];
				}
			}

			if ( empty( $rows ) ) {
				WP_CLI::warning( 'No routes found matching the filters.' );
				return;
			}

			$this->format_output( $rows, [ 'Source', 'Route', 'Methods', 'Description' ], $assoc_args );

			if ( ! $has_discovered && ! $filter_source ) {
				WP_CLI::log( 'Showing WPDT endpoints only. Run `wp dbtk api discover` to scan all site endpoints.' );
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to list routes: ' . $e->getMessage() );
		}
	}

	/**
	 * Discover all registered REST routes and save to schema store.
	 *
	 * Scans all active plugins, themes, and WordPress core for REST routes.
	 * Results are saved to the schema store for use by other api subcommands.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk api discover
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function discover( $args, $assoc_args ) {
		try {
			/** @var Services\Api_Discovery $discovery */
			$discovery = Core::get_service( 'api_discovery' );

			$result = $discovery->discover();

			WP_CLI::success( sprintf(
				'Discovered %d routes across %d sources.',
				$result['route_count'],
				$result['source_count']
			) );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Discovery failed: ' . $e->getMessage() );
		}
	}

	/**
	 * Show full detail for a specific REST route.
	 *
	 * Displays methods, parameters, auth requirements, semantic annotations.
	 *
	 * ## OPTIONS
	 *
	 * <route>
	 * : The REST route path (e.g., /wp/v2/posts).
	 *
	 * [--method=<method>]
	 * : Show details for a specific HTTP method only.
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
	 *     $ wp dbtk api show /wc/v3/products
	 *     $ wp dbtk api show /wc/v3/products --method=POST
	 *     $ wp dbtk api show /wpdebugtoolkit/v1/settings --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function show( $args, $assoc_args ) {
		try {
			if ( empty( $args[0] ) ) {
				WP_CLI::error( 'Usage: wp dbtk api show <route>' );
			}

			$route = $args[0];

			/** @var Services\Api_Discovery $discovery */
			$discovery = Core::get_service( 'api_discovery' );

			$endpoint = $discovery->get_route( $route );

			if ( ! $endpoint ) {
				WP_CLI::error( sprintf( 'Route "%s" not found in schema. Run `wp dbtk api discover` to scan routes.', $route ) );
			}

			$format        = $assoc_args['format'] ?? 'table';
			$filter_method = isset( $assoc_args['method'] ) ? strtoupper( $assoc_args['method'] ) : null;

			// If --method is specified, narrow to that method's detail.
			if ( $filter_method ) {
				if ( ! $this->endpoint_supports_method( $endpoint, $filter_method ) ) {
					WP_CLI::error( sprintf( 'Route "%s" does not support method %s.', $route, $filter_method ) );
				}

				$method_annot = $endpoint['methods_annotations'][ $filter_method ] ?? [];
				$handler      = $endpoint['handlers'][ $filter_method ] ?? [];

				$method_view = [
					'route'  => $endpoint['route'],
					'method' => $filter_method,
				];

				// Merge method annotation fields.
				foreach ( [ 'summary', 'purpose', 'safety', 'auth_note', 'returns_summary', 'verification' ] as $field ) {
					if ( isset( $method_annot[ $field ] ) ) {
						$method_view[ $field ] = $method_annot[ $field ];
					}
				}

				// Include handler params if available.
				if ( ! empty( $handler['params'] ) ) {
					$method_view['params'] = $handler['params'];
				} elseif ( ! empty( $endpoint['params'] ) ) {
					$method_view['params'] = $endpoint['params'];
				}

				if ( ! empty( $handler['permission_callback'] ) ) {
					$method_view['permission_callback'] = $handler['permission_callback'];
				}

				if ( ! empty( $method_annot['example_params'] ) ) {
					$method_view['example_params'] = $method_annot['example_params'];
				}

				if ( $format === 'json' ) {
					WP_CLI::line( wp_json_encode( $method_view ) );
					return;
				}

				$rows = [];
				foreach ( $method_view as $key => $value ) {
					if ( is_array( $value ) ) {
						$value = wp_json_encode( $value );
					}
					$rows[] = [ 'Field' => $key, 'Value' => (string) $value ];
				}
				$this->format_output( $rows, [ 'Field', 'Value' ], $assoc_args );
				return;
			}

			// Full endpoint view.
			if ( $format === 'json' ) {
				WP_CLI::line( wp_json_encode( $endpoint ) );
				return;
			}

			$rows = [
				[ 'Field' => 'Route',       'Value' => $endpoint['route'] ?? '' ],
				[ 'Field' => 'Methods',     'Value' => implode( ', ', $endpoint['methods'] ?? [] ) ],
			];

			// Show summary/description (prefer summary, fall back to description).
			$summary = $endpoint['summary'] ?? $endpoint['description'] ?? '';
			if ( $summary ) {
				$rows[] = [ 'Field' => 'Summary', 'Value' => $summary ];
			}

			foreach ( [ 'safety', 'verification' ] as $field ) {
				if ( ! empty( $endpoint[ $field ] ) ) {
					$rows[] = [ 'Field' => ucfirst( $field ), 'Value' => $endpoint[ $field ] ];
				}
			}

			$rows[] = [ 'Field' => 'Auth', 'Value' => $endpoint['auth'] ?? $endpoint['permission_callback'] ?? 'unknown' ];

			if ( ! empty( $endpoint['params'] ) ) {
				$rows[] = [ 'Field' => 'Parameters', 'Value' => '' ];
				foreach ( $endpoint['params'] as $name => $param ) {
					$type = $param['type'] ?? 'string';
					$type = is_array( $type ) ? implode( '|', $type ) : $type;
					$detail = sprintf(
						'%s (%s)%s%s',
						$name,
						$type,
						! empty( $param['required'] ) ? ' [required]' : '',
						! empty( $param['description'] ) ? ' - ' . $param['description'] : ''
					);
					$rows[] = [ 'Field' => '  ' . $name, 'Value' => $detail ];
				}
			}

			// Show method-level annotations if available.
			if ( ! empty( $endpoint['methods_annotations'] ) ) {
				$rows[] = [ 'Field' => 'Method Annotations', 'Value' => '' ];
				foreach ( $endpoint['methods_annotations'] as $method => $annot ) {
					$parts = [];
					if ( ! empty( $annot['summary'] ) ) {
						$parts[] = $annot['summary'];
					}
					if ( ! empty( $annot['safety'] ) ) {
						$parts[] = 'Safety: ' . $annot['safety'];
					}
					$rows[] = [ 'Field' => '  ' . $method, 'Value' => implode( ' | ', $parts ) ];
				}
			}

			$this->format_output( $rows, [ 'Field', 'Value' ], $assoc_args );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to show route: ' . $e->getMessage() );
		}
	}

	/**
	 * Search routes by keyword across paths, descriptions, and parameters.
	 *
	 * ## OPTIONS
	 *
	 * <keyword>
	 * : Search term.
	 *
	 * [--source=<source>]
	 * : Filter results by source plugin slug.
	 *
	 * [--annotated-only]
	 * : Only show results with annotations.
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
	 *     $ wp dbtk api search "product"
	 *     $ wp dbtk api search "debug" --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function search( $args, $assoc_args ) {
		try {
			if ( empty( $args[0] ) ) {
				WP_CLI::error( 'Usage: wp dbtk api search <keyword>' );
			}

			$keyword = $args[0];

			/** @var Services\Api_Discovery $discovery */
			$discovery = Core::get_service( 'api_discovery' );

			$results = $discovery->search( $keyword );

			$filter_source  = $assoc_args['source'] ?? null;
			$annotated_only = isset( $assoc_args['annotated-only'] );

			if ( $filter_source || $annotated_only ) {
				$results = array_filter( $results, function ( $endpoint ) use ( $filter_source, $annotated_only ) {
					if ( $filter_source && ( $endpoint['source'] ?? '' ) !== $filter_source ) {
						return false;
					}
					if ( $annotated_only && ! $this->endpoint_has_annotations( $endpoint ) ) {
						return false;
					}
					return true;
				} );
				$results = array_values( $results );
			}

			if ( empty( $results ) ) {
				WP_CLI::warning( sprintf( 'No routes found matching "%s".', $keyword ) );
				return;
			}

			$rows = [];
			foreach ( $results as $endpoint ) {
				$rows[] = [
					'Source'      => $endpoint['source'] ?? '',
					'Route'       => $endpoint['route'] ?? '',
					'Methods'     => implode( ', ', $endpoint['methods'] ?? [] ),
					'Description' => $endpoint['summary'] ?? $endpoint['description'] ?? '',
				];
			}

			$this->format_output( $rows, [ 'Source', 'Route', 'Methods', 'Description' ], $assoc_args );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Search failed: ' . $e->getMessage() );
		}
	}

	/**
	 * Annotate an endpoint with semantic metadata.
	 *
	 * ## OPTIONS
	 *
	 * <route>
	 * : The REST route path to annotate.
	 *
	 * [--method=<method>]
	 * : HTTP method for method-level annotation (e.g., POST, GET).
	 *
	 * [--description=<text>]
	 * : Summary description (maps to route or method summary).
	 *
	 * [--purpose=<text>]
	 * : When and why to use this endpoint.
	 *
	 * [--safety=<level>]
	 * : Safety level: read-only, mutates-data, destructive, unknown.
	 *
	 * [--auth-note=<text>]
	 * : Authentication/authorization notes.
	 *
	 * [--returns=<text>]
	 * : Summary of what the endpoint returns.
	 *
	 * [--example-params=<json>]
	 * : Example parameters as a JSON object.
	 *
	 * [--tag=<tags>]
	 * : Comma-separated tags.
	 *
	 * [--verification=<state>]
	 * : Verification state: inferred, verified-source, verified-runtime, verified-docs.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk api edit /wc/v3/products --description="List WooCommerce products"
	 *     $ wp dbtk api edit /wc/v3/products --method=POST --safety=mutates-data
	 *     $ wp dbtk api edit /wc/v3/products --description="" --safety=""
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function edit( $args, $assoc_args ) {
		try {
			if ( empty( $args[0] ) ) {
				WP_CLI::error( 'Usage: wp dbtk api edit <route> [--description="..."] [--method=POST] [--safety=read-only]' );
			}

			$route  = $args[0];
			$method = isset( $assoc_args['method'] ) ? strtoupper( $assoc_args['method'] ) : null;

			// Build annotation data from flags.
			$data = [];

			$field_map = [
				'description'  => 'summary',
				'purpose'      => 'purpose',
				'safety'       => 'safety',
				'auth-note'    => 'auth_note',
				'returns'      => 'returns_summary',
				'verification' => 'verification',
			];

			foreach ( $field_map as $flag => $field ) {
				if ( isset( $assoc_args[ $flag ] ) ) {
					$data[ $field ] = $assoc_args[ $flag ];
				}
			}

			if ( isset( $assoc_args['tag'] ) ) {
				$data['tags'] = array_map( 'trim', explode( ',', $assoc_args['tag'] ) );
			}

			if ( isset( $assoc_args['example-params'] ) ) {
				$example = json_decode( $assoc_args['example-params'], true );
				if ( ! is_array( $example ) ) {
					WP_CLI::error( 'Invalid JSON in --example-params. Provide a valid JSON object.' );
				}
				$data['example_params'] = $example;
			}

			if ( empty( $data ) ) {
				WP_CLI::error( 'Provide at least one annotation field (--description, --safety, --purpose, etc.).' );
			}

			/** @var Services\Api_Discovery $discovery */
			$discovery = Core::get_service( 'api_discovery' );

			$saved = $discovery->get_annotation_store()->update_route( $route, $data, $method );

			if ( ! $saved ) {
				WP_CLI::error( sprintf( 'Failed to save annotation for %s.', $route ) );
			}

			WP_CLI::success( sprintf( 'Annotation saved for %s.', $route ) );
		} catch ( \InvalidArgumentException $e ) {
			WP_CLI::error( $e->getMessage() );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Failed to save annotation: ' . $e->getMessage() );
		}
	}

	/**
	 * Export annotations for a source in pack format.
	 *
	 * ## OPTIONS
	 *
	 * [--source=<slug>]
	 * : Source plugin slug to export.
	 *
	 * [--namespace=<ns>]
	 * : REST namespace to identify the source.
	 *
	 * [--template]
	 * : Export empty semantic fields for AI/human completion.
	 *
	 * [--annotated-only]
	 * : Only include routes that have annotations.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: json
	 * options:
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk api export --source=rankmath --template > /tmp/rankmath-template.json
	 *     $ wp dbtk api export --source=woocommerce --annotated-only
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function export( $args, $assoc_args ) {
		try {
			$source_slug = $assoc_args['source'] ?? null;
			$namespace   = $assoc_args['namespace'] ?? null;

			if ( ! $source_slug && ! $namespace ) {
				WP_CLI::error( 'Provide --source=<slug> or --namespace=<ns> to identify which plugin to export.' );
			}

			/** @var Services\Api_Discovery $discovery */
			$discovery = Core::get_service( 'api_discovery' );
			$schema    = $discovery->get_schema();

			// Resolve source slug from namespace if needed.
			if ( ! $source_slug && $namespace ) {
				foreach ( $schema as $slug => $source ) {
					if ( ( $source['namespace'] ?? '' ) === $namespace ) {
						$source_slug = $slug;
						break;
					}
				}
			}

			if ( ! $source_slug || ! isset( $schema[ $source_slug ] ) ) {
				WP_CLI::error( sprintf( 'Source "%s" not found. Run `wp dbtk api discover` first.', $source_slug ?? $namespace ) );
			}

			$template       = isset( $assoc_args['template'] );
			$annotated_only = isset( $assoc_args['annotated-only'] );

			$store  = $discovery->get_annotation_store();
			$result = $store->export_source( $schema, $source_slug, $template, $annotated_only );

			WP_CLI::line( wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Export failed: ' . $e->getMessage() );
		}
	}

	/**
	 * Import annotations from a pack file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the JSON pack file to import.
	 *
	 * [--mode=<mode>]
	 * : Import mode.
	 * ---
	 * default: merge
	 * options:
	 *   - merge
	 *   - replace-source
	 * ---
	 *
	 * [--dry-run]
	 * : Validate and report what would change without writing.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk api import /tmp/rankmath-annotations.json
	 *     $ wp dbtk api import /tmp/rankmath-annotations.json --mode=replace-source
	 *     $ wp dbtk api import /tmp/rankmath-annotations.json --dry-run
	 *
	 * @subcommand import
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function import( $args, $assoc_args ) {
		try {
			if ( empty( $args[0] ) ) {
				WP_CLI::error( 'Usage: wp dbtk api import <file>' );
			}

			$file = $args[0];

			if ( ! file_exists( $file ) ) {
				WP_CLI::error( sprintf( 'File not found: %s', $file ) );
			}

			$max_size = Services\Annotation_Store::MAX_IMPORT_SIZE;
			if ( filesize( $file ) > $max_size ) {
				WP_CLI::error( sprintf(
					'File size exceeds %s limit. Reduce the file or split into smaller packs.',
					size_format( $max_size )
				) );
			}

			$contents = file_get_contents( $file );
			$pack     = json_decode( $contents, true );

			if ( ! is_array( $pack ) ) {
				WP_CLI::error( 'Invalid JSON in import file.' );
			}

			$mode    = $assoc_args['mode'] ?? 'merge';
			$dry_run = isset( $assoc_args['dry-run'] );

			/** @var Services\Api_Discovery $discovery */
			$discovery = Core::get_service( 'api_discovery' );
			$store     = $discovery->get_annotation_store();

			$result = $store->import_pack( $pack, $mode, $dry_run );

			if ( empty( $result['success'] ) ) {
				WP_CLI::error( 'Failed to save imported annotations.' );
			}

			if ( $dry_run ) {
				WP_CLI::success( sprintf(
					'Dry run: %d routes would be affected.',
					$result['routes_affected']
				) );
			} else {
				WP_CLI::success( sprintf(
					'Imported %d routes via %s mode.',
					$result['routes_affected'],
					$mode
				) );
			}
		} catch ( \InvalidArgumentException $e ) {
			WP_CLI::error( $e->getMessage() );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Import failed: ' . $e->getMessage() );
		}
	}

	/**
	 * Generate a compact API brief for a plugin source.
	 *
	 * Produces a summary optimized for new AI agent sessions or human review.
	 *
	 * ## OPTIONS
	 *
	 * [--source=<slug>]
	 * : Source plugin slug.
	 *
	 * [--namespace=<ns>]
	 * : REST namespace to identify the source.
	 *
	 * [--annotated-only]
	 * : Only include routes with annotations.
	 *
	 * [--max-routes=<n>]
	 * : Maximum number of routes to include.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: markdown
	 * options:
	 *   - markdown
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk api bootstrap --source=rankmath
	 *     $ wp dbtk api bootstrap --source=woocommerce --format=json
	 *     $ wp dbtk api bootstrap --source=rankmath --annotated-only --max-routes=20
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function bootstrap( $args, $assoc_args ) {
		try {
			$source_slug = $assoc_args['source'] ?? null;
			$namespace   = $assoc_args['namespace'] ?? null;

			if ( ! $source_slug && ! $namespace ) {
				WP_CLI::error( 'Provide --source=<slug> or --namespace=<ns> to identify which plugin to bootstrap.' );
			}

			/** @var Services\Api_Discovery $discovery */
			$discovery = Core::get_service( 'api_discovery' );
			$schema    = $discovery->get_schema();

			// Resolve source slug from namespace if needed.
			if ( ! $source_slug && $namespace ) {
				foreach ( $schema as $slug => $source ) {
					if ( ( $source['namespace'] ?? '' ) === $namespace ) {
						$source_slug = $slug;
						break;
					}
				}
			}

			if ( ! $source_slug || ! isset( $schema[ $source_slug ] ) ) {
				WP_CLI::error( sprintf( 'Source "%s" not found. Run `wp dbtk api discover` first.', $source_slug ?? $namespace ) );
			}

			$annotated_only = isset( $assoc_args['annotated-only'] );
			$max_routes     = isset( $assoc_args['max-routes'] ) ? (int) $assoc_args['max-routes'] : null;
			$format         = $assoc_args['format'] ?? 'markdown';

			$store     = $discovery->get_annotation_store();
			$bootstrap = $store->generate_bootstrap( $schema, $source_slug, $annotated_only, $max_routes );

			if ( $format === 'json' ) {
				WP_CLI::line( wp_json_encode( $bootstrap, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
			} else {
				WP_CLI::line( $store->format_bootstrap_markdown( $bootstrap ) );
			}
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'Bootstrap failed: ' . $e->getMessage() );
		}
	}

	/**
	 * Determine whether an endpoint has any meaningful semantic annotations.
	 *
	 * @param array $endpoint Endpoint data from discovery/schema.
	 * @return bool
	 */
	private function endpoint_has_annotations( $endpoint ) {
		foreach ( [ 'summary', 'description', 'purpose', 'safety', 'auth_note', 'returns_summary', 'verification', 'example_params', 'tags' ] as $field ) {
			if ( ! empty( $endpoint[ $field ] ) ) {
				return true;
			}
		}

		if ( empty( $endpoint['methods_annotations'] ) || ! is_array( $endpoint['methods_annotations'] ) ) {
			return false;
		}

		foreach ( $endpoint['methods_annotations'] as $annotation ) {
			if ( $this->annotation_data_has_content( $annotation ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Determine whether an endpoint has a specific tag at route or method level.
	 *
	 * @param array  $endpoint Endpoint data from discovery/schema.
	 * @param string $tag      Tag to match.
	 * @return bool
	 */
	private function endpoint_has_tag( $endpoint, $tag ) {
		$tags = isset( $endpoint['tags'] ) && is_array( $endpoint['tags'] )
			? $endpoint['tags']
			: [];

		if ( in_array( $tag, $tags, true ) ) {
			return true;
		}

		if ( empty( $endpoint['methods_annotations'] ) || ! is_array( $endpoint['methods_annotations'] ) ) {
			return false;
		}

		foreach ( $endpoint['methods_annotations'] as $annotation ) {
			$method_tags = isset( $annotation['tags'] ) && is_array( $annotation['tags'] )
				? $annotation['tags']
				: [];

			if ( in_array( $tag, $method_tags, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Determine whether a discovered endpoint supports a given HTTP method.
	 *
	 * @param array  $endpoint Endpoint data from discovery/schema.
	 * @param string $method   HTTP method to validate.
	 * @return bool
	 */
	private function endpoint_supports_method( $endpoint, $method ) {
		$method            = strtoupper( $method );
		$declared_methods  = isset( $endpoint['methods'] ) && is_array( $endpoint['methods'] ) ? $endpoint['methods'] : [];
		$handler_methods   = isset( $endpoint['handlers'] ) && is_array( $endpoint['handlers'] ) ? array_keys( $endpoint['handlers'] ) : [];
		$supported_methods = array_unique(
			array_map(
				'strtoupper',
				array_merge( $declared_methods, $handler_methods )
			)
		);

		return in_array( $method, $supported_methods, true );
	}

	/**
	 * Recursively detect whether annotation data contains any non-empty values.
	 *
	 * @param mixed $data Annotation data.
	 * @return bool
	 */
	private function annotation_data_has_content( $data ) {
		if ( is_array( $data ) ) {
			foreach ( $data as $value ) {
				if ( $this->annotation_data_has_content( $value ) ) {
					return true;
				}
			}

			return false;
		}

		return $data !== null && $data !== '';
	}

	/**
	 * Call any REST endpoint via internal dispatch.
	 *
	 * Dispatches through WordPress REST server internally (no HTTP round-trip).
	 * Authentication is handled automatically using the current WP-CLI user.
	 *
	 * ## OPTIONS
	 *
	 * <method>
	 * : HTTP method (GET, POST, PUT, DELETE).
	 *
	 * <route>
	 * : REST route path (e.g., /wp/v2/posts, /wc/v3/products/42).
	 *
	 * [--params=<json>]
	 * : JSON object of request parameters.
	 *
	 * [--profile[=<mode>]]
	 * : Enable profiling. Mode: full (default), queries, or summary.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: json
	 * options:
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp dbtk api call GET /wp/v2/posts --params='{"per_page":2}'
	 *     $ wp dbtk api call POST /wpdebugtoolkit/v1/query-logger/record --params='{"duration":60}'
	 *     $ wp dbtk api call GET /wc/v3/products --profile
	 *     $ wp dbtk api call GET /wc/v3/products --profile=queries
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 * @return void
	 */
	public function call( $args, $assoc_args ) {
		try {
			if ( empty( $args[0] ) || empty( $args[1] ) ) {
				WP_CLI::error( 'Usage: wp dbtk api call <method> <route>' );
			}

			$method = strtoupper( $args[0] );
			$route  = $args[1];

			$params = [];
			if ( ! empty( $assoc_args['params'] ) ) {
				$params = json_decode( $assoc_args['params'], true );
				if ( ! is_array( $params ) ) {
					WP_CLI::error( 'Invalid JSON in --params. Provide a valid JSON object.' );
				}
			}

			$profile = false;
			if ( isset( $assoc_args['profile'] ) ) {
				$profile = $assoc_args['profile'];
				if ( $profile === true || $profile === '' ) {
					$profile = 'full';
				}
			}

			/** @var Services\Api_Dispatcher $dispatcher */
			$dispatcher = Core::get_service( 'api_dispatcher' );

			$result = $dispatcher->dispatch( $method, $route, $params, $profile );

			WP_CLI::line( wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e, 'cli' );
			WP_CLI::error( 'API call failed: ' . $e->getMessage() );
		}
	}
}
