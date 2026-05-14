<?php

namespace DebugToolkit\Services;

use DebugToolkit\Core;
use DebugToolkit\Error_Handler;

/**
 * Handles shareable recording URLs for support workflows.
 *
 * Generates secure, time-limited URLs that external users (support techs)
 * can visit to trigger query recording on a site. Renders a standalone
 * HTML page with countdown timer and optional download.
 */
class Recording_URL_Handler {

    /** @var string Option key for storing recording tokens. */
    const TOKENS_OPTION = 'dbtk_recording_tokens';

    /**
     * Generate a cryptographically secure token.
     *
     * @return string 64-character hex token.
     */
    private function generate_token(): string {
        return bin2hex( random_bytes( 32 ) );
    }

    /**
     * Create a shareable recording configuration.
     *
     * @param array $args {
     *     @type int  $duration       Recording duration in seconds.
     *     @type int  $max_uses       Maximum number of triggers (1-100).
     *     @type int  $expires_in     Seconds until the URL expires.
     *     @type bool $allow_download Whether the guest can download the log.
     * }
     * @return array Token data with URL.
     */
    public function create_shareable_recording( array $args ): array {
        $duration       = max( 1, min( 3600, (int) ( $args['duration'] ?? 10 ) ) );
        $max_uses       = max( 1, min( 100, (int) ( $args['max_uses'] ?? 1 ) ) );
        $expires_in     = max( 60, (int) ( $args['expires_in'] ?? 3600 ) );
        $allow_download = ! empty( $args['allow_download'] );
        $tag            = sanitize_text_field( $args['tag'] ?? '' );

        $token      = $this->generate_token();
        $prefix     = substr( $token, 0, 8 );
        $expires_at = time() + $expires_in;

        $tokens = get_option( self::TOKENS_OPTION, [] );

        $tokens[ $prefix ] = [
            'token_hash'       => hash( 'sha256', $token ),
            'duration_seconds' => $duration,
            'max_uses'         => $max_uses,
            'uses'             => 0,
            'expires_at'       => $expires_at,
            'allow_download'   => $allow_download,
            'log_file'         => 'query-log-' . $prefix . '.log',
            'tag'              => $tag,
            'recordings'       => [],
        ];

        update_option( self::TOKENS_OPTION, $tokens, false );

        $url = add_query_arg(
            [
                'wpdt-record' => '1',
                'secret'      => $token,
            ],
            home_url( '/' )
        );

        return [
            'url'        => $url,
            'token'      => $token,
            'prefix'     => $prefix,
            'expires_at' => $expires_at,
            'max_uses'   => $max_uses,
            'duration'   => $duration,
        ];
    }

    /**
     * Validate a token without triggering a recording.
     *
     * Used for the pre-recording countdown page to confirm
     * the token is valid before showing the countdown.
     *
     * @param string $token The full token from the URL.
     * @return array Status with success flag and recording info.
     */
    public function validate_token( string $token ): array {
        if ( strlen( $token ) < 8 ) {
            return [ 'success' => false, 'error' => 'Invalid token.' ];
        }

        $prefix = substr( $token, 0, 8 );
        $tokens = get_option( self::TOKENS_OPTION, [] );

        if ( ! isset( $tokens[ $prefix ] ) ) {
            return [ 'success' => false, 'error' => 'Invalid token.' ];
        }

        $entry = $tokens[ $prefix ];

        if ( ! hash_equals( $entry['token_hash'], hash( 'sha256', $token ) ) ) {
            return [ 'success' => false, 'error' => 'Invalid token.' ];
        }

        if ( time() >= $entry['expires_at'] ) {
            return [ 'success' => false, 'error' => 'This recording link has expired.' ];
        }

        if ( $entry['uses'] >= $entry['max_uses'] ) {
            return [ 'success' => false, 'error' => 'This recording link has reached its usage limit.' ];
        }

        return [
            'success'        => true,
            'duration'       => $entry['duration_seconds'],
            'allow_download' => $entry['allow_download'],
        ];
    }

    /**
     * Validate a token and trigger a recording session.
     *
     * @param string $token The full token from the URL.
     * @return array Status with success flag and message.
     */
    public function validate_and_trigger( string $token ): array {
        if ( strlen( $token ) < 8 ) {
            return [ 'success' => false, 'error' => 'Invalid token.' ];
        }

        $prefix = substr( $token, 0, 8 );
        $tokens = get_option( self::TOKENS_OPTION, [] );

        if ( ! isset( $tokens[ $prefix ] ) ) {
            return [ 'success' => false, 'error' => 'Invalid token.' ];
        }

        $entry = $tokens[ $prefix ];

        // Verify hash
        if ( ! hash_equals( $entry['token_hash'], hash( 'sha256', $token ) ) ) {
            return [ 'success' => false, 'error' => 'Invalid token.' ];
        }

        // Check expiry
        if ( time() >= $entry['expires_at'] ) {
            unset( $tokens[ $prefix ] );
            update_option( self::TOKENS_OPTION, $tokens, false );
            return [ 'success' => false, 'error' => 'This recording link has expired.' ];
        }

        // Check max uses
        if ( $entry['uses'] >= $entry['max_uses'] ) {
            return [ 'success' => false, 'error' => 'This recording link has reached its usage limit.' ];
        }

        // Start recording
        try {
            $query_logger = Core::get_service( 'query_logger' );
            if ( ! $query_logger ) {
                return [ 'success' => false, 'error' => 'Query logging service unavailable.' ];
            }

            $query_logger->start_recording( $entry['duration_seconds'], $entry['log_file'], $entry['tag'] ?? '' );

            // Ensure the token-specific log file exists. The triggering request
            // itself won't log queries (SAVEQUERIES wasn't active when it loaded),
            // so we create the file now to prevent "file not found" on download.
            $upload_base = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR . '/uploads' : ABSPATH . 'wp-content/uploads';
            $log_path    = $upload_base . '/debug-toolkit/queries/' . $entry['log_file'];
            if ( ! file_exists( $log_path ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch
                touch( $log_path );
            }

            // Increment usage
            $tokens[ $prefix ]['uses']++;
            $tokens[ $prefix ]['recordings'][] = time();
            update_option( self::TOKENS_OPTION, $tokens, false );

            return [
                'success'        => true,
                'duration'       => $entry['duration_seconds'],
                'allow_download' => $entry['allow_download'],
                'log_file'       => $entry['log_file'],
            ];
        } catch ( \Exception $e ) {
            Error_Handler::log_exception( $e, 'Recording URL Trigger' );
            return [ 'success' => false, 'error' => 'Failed to start recording.' ];
        }
    }

    /**
     * Handle a public recording URL request.
     *
     * Renders a standalone HTML page with countdown timer.
     * Called from template_redirect hook.
     */
    public function handle_public_request(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! isset( $_GET['wpdt-record'] ) || ! isset( $_GET['secret'] ) ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput
        $token = sanitize_text_field( wp_unslash( $_GET['secret'] ) );

        // Handle download request
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_GET['download'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput
            $format = isset( $_GET['format'] ) ? sanitize_text_field( wp_unslash( $_GET['format'] ) ) : 'json';
            $this->serve_download( $token, $format );
            return;
        }

        // Phase 1: Pre-recording countdown (no &go param)
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! isset( $_GET['go'] ) ) {
            $valid = $this->validate_token( $token );
            if ( ! $valid['success'] ) {
                $this->render_status_page( $valid['error'], 0, false, '' );
                return;
            }
            $this->render_pre_recording_page( $valid['duration'], $token );
            return;
        }

        // Phase 2: Start recording (&go=1)
        $result = $this->validate_and_trigger( $token );

        if ( ! $result['success'] ) {
            $this->render_status_page( $result['error'], 0, false, '' );
            return;
        }

        $this->render_status_page(
            '',
            $result['duration'],
            $result['allow_download'],
            $token
        );
    }

    /**
     * Serve a recorded query log file for download.
     *
     * Decrypts log entries and serves in the requested format (json, csv, tsv).
     *
     * @param string $token  The full token.
     * @param string $format Download format: json, csv, or tsv.
     */
    private function serve_download( string $token, string $format = 'json' ): void {
        $prefix = substr( $token, 0, 8 );
        $tokens = get_option( self::TOKENS_OPTION, [] );

        if ( ! isset( $tokens[ $prefix ] ) ) {
            wp_die( 'Invalid token.', 'Download Error', [ 'response' => 403 ] );
        }

        $entry = $tokens[ $prefix ];

        if ( ! hash_equals( $entry['token_hash'], hash( 'sha256', $token ) ) ) {
            wp_die( 'Invalid token.', 'Download Error', [ 'response' => 403 ] );
        }

        if ( ! $entry['allow_download'] ) {
            wp_die( 'Download not enabled for this recording.', 'Download Error', [ 'response' => 403 ] );
        }

        // Check token expiration with a 24-hour grace period for downloads.
        if ( isset( $entry['expires_at'] ) && time() > $entry['expires_at'] + DAY_IN_SECONDS ) {
            wp_die( 'This download link has expired.', 'Link Expired', [ 'response' => 403 ] );
        }

        $upload_base = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR . '/uploads' : ABSPATH . 'wp-content/uploads';
        $log_path    = $upload_base . '/debug-toolkit/queries/' . $entry['log_file'];

        if ( ! file_exists( $log_path ) ) {
            wp_die( 'Recording file not found. The recording may still be in progress.', 'Download Error', [ 'response' => 404 ] );
        }

        // Decrypt log entries
        $query_logger = Core::get_service( 'query_logger' );
        if ( ! $query_logger ) {
            wp_die( 'Query logging service unavailable.', 'Download Error', [ 'response' => 500 ] );
        }

        $entries = $query_logger->decrypt_log_file( $log_path );

        // Flatten all queries from all log entries
        $all_queries = $this->flatten_queries( $entries );

        $allowed_formats = [ 'json', 'csv', 'tsv' ];
        if ( ! in_array( $format, $allowed_formats, true ) ) {
            $format = 'json';
        }

        $filename_base = pathinfo( $entry['log_file'], PATHINFO_FILENAME );

        nocache_headers();
        header( 'X-Robots-Tag: noindex, nofollow', true );

        switch ( $format ) {
            case 'csv':
                header( 'Content-Type: text/csv; charset=utf-8' );
                header( 'Content-Disposition: attachment; filename="' . $filename_base . '.csv"' );
                echo $this->generate_csv( $all_queries ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                break;

            case 'tsv':
                header( 'Content-Type: text/tab-separated-values; charset=utf-8' );
                header( 'Content-Disposition: attachment; filename="' . $filename_base . '.tsv"' );
                echo $this->generate_tsv( $all_queries ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                break;

            default:
                header( 'Content-Type: application/json; charset=utf-8' );
                header( 'Content-Disposition: attachment; filename="' . $filename_base . '.json"' );
                $json_data = [
                    'exported_at'   => gmdate( 'c' ),
                    'total_queries' => count( $all_queries ),
                    'queries'       => $all_queries,
                ];
                if ( empty( $all_queries ) ) {
                    $json_data['note'] = 'No queries were captured during this recording. Navigate the site while recording is active to capture queries.';
                }
                // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
                echo json_encode( $json_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
                break;
        }

        exit;
    }

    /**
     * Flatten queries from log entries into a flat array of query rows.
     *
     * Each log entry may contain multiple queries. This extracts them
     * with relevant metadata for export.
     *
     * @param array $entries Decoded log entries.
     * @return array Flat array of query data.
     */
    private function flatten_queries( array $entries ): array {
        $all = [];

        foreach ( $entries as $entry ) {
            $queries       = $entry['queries'] ?? [];
            $recording_tag = $entry['recording_tag'] ?? '';
            $url           = $entry['url'] ?? '';
            $timestamp     = $entry['timestamp'] ?? '';

            foreach ( $queries as $query ) {
                $all[] = [
                    'sql'           => $query['sql'] ?? '',
                    'type'          => $query['type'] ?? '',
                    'component'     => $query['component'] ?? 'Unknown',
                    'caller'        => $query['caller'] ?? 'Unknown',
                    'file_path'     => $query['file_path'] ?? '',
                    'time'          => $query['time'] ?? 0,
                    'time_formatted' => $this->format_query_time( $query['time'] ?? 0 ),
                    'affected_rows' => $query['affected_rows'] ?? '',
                    'error'         => $query['error'] ?? '',
                    'is_slow'       => ! empty( $query['is_slow'] ),
                    'url'           => $url,
                    'timestamp'     => $timestamp,
                    'recording_tag' => $recording_tag,
                ];
            }
        }

        return $all;
    }

    /**
     * Format query execution time for human readability.
     *
     * @param float $time Time in seconds.
     * @return string Formatted time.
     */
    private function format_query_time( float $time ): string {
        if ( $time < 0.001 ) {
            return round( $time * 1000000 ) . "\xC2\xB5s";
        }
        if ( $time < 1 ) {
            return round( $time * 1000, 2 ) . 'ms';
        }
        return round( $time, 3 ) . 's';
    }

    /**
     * Generate CSV content from query data.
     *
     * @param array $queries Flat query array.
     * @return string CSV content.
     */
    private function generate_csv( array $queries ): string {
        $headers = [
            'SQL Query', 'Type', 'Component', 'Caller', 'File Path',
            'Time (s)', 'Time (formatted)', 'Affected Rows', 'Error',
            'Is Slow', 'URL', 'Timestamp', 'Recording Tag',
        ];

        $output = implode( ',', array_map( [ $this, 'escape_csv_field' ], $headers ) ) . "\n";

        foreach ( $queries as $row ) {
            $fields = [
                $row['sql'], $row['type'], $row['component'], $row['caller'],
                $row['file_path'], $row['time'], $row['time_formatted'],
                $row['affected_rows'], $row['error'], $row['is_slow'] ? 'true' : 'false',
                $row['url'], $row['timestamp'], $row['recording_tag'],
            ];
            $output .= implode( ',', array_map( [ $this, 'escape_csv_field' ], $fields ) ) . "\n";
        }

        return $output;
    }

    /**
     * Generate TSV content from query data.
     *
     * @param array $queries Flat query array.
     * @return string TSV content.
     */
    private function generate_tsv( array $queries ): string {
        $headers = [
            'SQL Query', 'Type', 'Component', 'Caller', 'File Path',
            'Time (s)', 'Time (formatted)', 'Affected Rows', 'Error',
            'Is Slow', 'URL', 'Timestamp', 'Recording Tag',
        ];

        $output = implode( "\t", $headers ) . "\n";

        foreach ( $queries as $row ) {
            $fields = [
                $row['sql'], $row['type'], $row['component'], $row['caller'],
                $row['file_path'], $row['time'], $row['time_formatted'],
                $row['affected_rows'], $row['error'],
                $row['is_slow'] ? 'true' : 'false',
                $row['url'], $row['timestamp'], $row['recording_tag'],
            ];
            // Replace tabs in all string fields to prevent TSV corruption
            $fields = array_map( function ( $v ) {
                return is_string( $v ) ? str_replace( "\t", ' ', $v ) : $v;
            }, $fields );
            $output .= implode( "\t", $fields ) . "\n";
        }

        return $output;
    }

    /**
     * Escape a value for CSV output (RFC 4180).
     *
     * @param mixed $value The value to escape.
     * @return string Escaped CSV field.
     */
    private function escape_csv_field( $value ): string {
        $str = (string) $value;
        if ( strpos( $str, ',' ) !== false || strpos( $str, '"' ) !== false || strpos( $str, "\n" ) !== false ) {
            return '"' . str_replace( '"', '""', $str ) . '"';
        }
        return $str;
    }

    /**
     * Render the standalone recording status page.
     *
     * @param string $error          Error message (empty if no error).
     * @param int    $duration       Recording duration in seconds.
     * @param bool   $allow_download Whether to show download button.
     * @param string $token          Token for download URL.
     *
     * @psalm-suppress UnusedParam -- params are used inside the included template file
     */
    private function render_status_page( string $error, int $duration, bool $allow_download, string $token ): void {
        $template = dirname( __DIR__, 2 ) . '/templates/recording-status.php';

        if ( file_exists( $template ) ) {
            include $template;
        } else {
            wp_die( 'Recording status template not found.', 'Error', [ 'response' => 500 ] );
        }

        exit;
    }

    /**
     * Render the pre-recording countdown page (3-2-1).
     *
     * Shows a brief countdown before redirecting to start the actual recording.
     *
     * @param int    $duration Recording duration in seconds.
     * @param string $token    Token for building the redirect URL.
     *
     * @psalm-suppress UnusedParam -- params are used inside the included template file
     */
    private function render_pre_recording_page( int $duration, string $token ): void {
        $template = dirname( __DIR__, 2 ) . '/templates/recording-pre-countdown.php';

        if ( file_exists( $template ) ) {
            include $template;
        } else {
            wp_die( 'Pre-recording template not found.', 'Error', [ 'response' => 500 ] );
        }

        exit;
    }

    /**
     * Clean up expired tokens.
     */
    public function cleanup_expired_tokens(): void {
        $tokens  = get_option( self::TOKENS_OPTION, [] );
        $now     = time();
        $changed = false;

        foreach ( $tokens as $prefix => $entry ) {
            if ( $now >= $entry['expires_at'] ) {
                unset( $tokens[ $prefix ] );
                $changed = true;
            }
        }

        if ( $changed ) {
            update_option( self::TOKENS_OPTION, $tokens, false );
        }
    }
}
