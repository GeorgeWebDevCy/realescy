<?php

namespace DebugToolkit\Traits;

use DebugToolkit\Core;
use DebugToolkit\Error_Handler;

/**
 * Query Recording trait for time-limited query logging sessions.
 *
 * Provides start/stop recording with automatic expiration,
 * replacing always-on query logging that can devastate production sites.
 */
trait Query_Recording {

    /**
     * Start a time-limited recording session.
     *
     * @param int    $duration_seconds Duration in seconds (1-3600).
     * @param string $log_file         Optional custom log file path for token-specific recordings.
     * @return array Recording status.
     */
    public function start_recording( int $duration_seconds, string $log_file = '', string $tag = '' ): array {
        // Auto-generate tag if not provided
        if ( empty( $tag ) ) {
            $tag = 'rec-' . gmdate( 'Y-m-d-His' );
        }

        if ( $duration_seconds < 1 || $duration_seconds > 3600 ) {
            throw new \Exception( __( 'Recording duration must be between 1 and 3600 seconds.', 'wpdebugtoolkit' ) );
        }

        $expires_at = time() + $duration_seconds;

        // Snapshot global logging state so stop_recording can restore it cleanly.
        $pre_enabled = method_exists( $this, 'is_query_logging_enabled' )
            ? (bool) $this->is_query_logging_enabled()
            : (bool) get_option( 'debug_toolkit_enhanced_query_logging', false );

        set_transient( 'dbtk_recording_until', $expires_at, $duration_seconds + 60 );

        $meta = [
            'start_time'           => time(),
            'duration'             => $duration_seconds,
            'expires_at'           => $expires_at,
            'log_file'             => $log_file,
            'tag'                  => $tag,
            'pre_recording_enabled' => $pre_enabled,
        ];
        update_option( 'dbtk_recording_meta', $meta, false );

        // Enable SAVEQUERIES + enhanced logging via Debug_Manager (no-op if already on).
        try {
            $debug_manager = Core::get_service( 'debug_manager' );
            if ( $debug_manager ) {
                $debug_manager->update_settings( [
                    'savequeries'            => true,
                    'enhanced_query_logging'  => true,
                ] );
            }
        } catch ( \Exception $e ) {
            Error_Handler::log_exception( $e, 'Start Recording - Enable Settings' );
        }

        // Initialize logging hooks if not already active
        if ( method_exists( $this, 'init' ) && ! $this->enabled ) {
            $this->init();
        }

        Error_Handler::log( "Query recording started for {$duration_seconds}s", 'Query Recording' );

        return [
            'recording'   => true,
            'expires_at'  => $expires_at,
            'duration'    => $duration_seconds,
            'remaining'   => $duration_seconds,
            'tag'         => $tag,
        ];
    }

    /**
     * Stop an active recording session.
     *
     * @return bool True if recording was stopped.
     */
    public function stop_recording(): bool {
        $meta = get_option( 'dbtk_recording_meta', [] );
        $pre_enabled = ! empty( $meta['pre_recording_enabled'] );

        delete_transient( 'dbtk_recording_until' );
        delete_option( 'dbtk_recording_meta' );

        // Only tear down global logging if it wasn't on before this recording started.
        if ( ! $pre_enabled ) {
            try {
                $debug_manager = Core::get_service( 'debug_manager' );
                if ( $debug_manager ) {
                    $debug_manager->update_settings( [
                        'savequeries'            => false,
                        'enhanced_query_logging'  => false,
                    ] );
                }
            } catch ( \Exception $e ) {
                Error_Handler::log_exception( $e, 'Stop Recording - Disable Settings' );
            }

            if ( method_exists( $this, 'disable' ) ) {
                $this->disable();
            }
        }

        Error_Handler::log( 'Query recording stopped', 'Query Recording' );

        return true;
    }

    /**
     * Check if a recording session is currently active.
     *
     * Pure check with no side effects — does not auto-stop expired sessions.
     * Cleanup of expired recordings happens via transient expiry or explicit stop.
     *
     * @return bool True if recording is active.
     */
    public function is_recording_active(): bool {
        $expires_at = get_transient( 'dbtk_recording_until' );

        if ( ! $expires_at ) {
            return false;
        }

        if ( time() >= (int) $expires_at ) {
            return false;
        }

        return true;
    }

    /**
     * Get the current recording status.
     *
     * Cleans up expired recordings when checked explicitly via status command.
     *
     * @return array Status with active flag, expiration, and remaining time.
     */
    public function get_recording_status(): array {
        $expires_at = get_transient( 'dbtk_recording_until' );

        if ( ! $expires_at || time() >= (int) $expires_at ) {
            // Clean up stale recording state if transient value exists but is expired.
            if ( $expires_at && time() >= (int) $expires_at ) {
                $this->stop_recording();
            }

            return [
                'active'            => false,
                'expires_at'        => null,
                'remaining_seconds' => null,
            ];
        }

        $meta = get_option( 'dbtk_recording_meta', [] );

        return [
            'active'            => true,
            'expires_at'        => (int) $expires_at,
            'remaining_seconds' => max( 0, (int) $expires_at - time() ),
            'duration'          => $meta['duration'] ?? null,
            'start_time'        => $meta['start_time'] ?? null,
        ];
    }
}
