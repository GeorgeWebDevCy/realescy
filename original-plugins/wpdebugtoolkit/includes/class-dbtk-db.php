<?php
/**
 * Enhanced database class for WPDT
 *
 * @package wpdebugtoolkit
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-dbtk-backtrace.php';

class DBTK_DB extends wpdb {

    /**
     * @var float
     */
    public $time_start;

    /**
     * Performs a MySQL database query
     *
     * @see wpdb::query()
     *
     * @param string $query Database query
     * @return int|bool Boolean true for CREATE, ALTER, TRUNCATE and DROP queries. Number of rows
     *                  affected/selected for all other queries. Boolean false on error.
     */
    public function query($query) {
        // Capture backtrace and skip internal frames
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        $backtrace = new DBTK_Backtrace($trace);

        if ($this->show_errors) {
            $this->hide_errors();
        }

        $result = parent::query($query);
        $i = $this->num_queries - 1;

        if (!isset($this->queries[$i])) {
            return $result;
        }

        // Add the backtrace captured before query execution
        $this->queries[$i]['dbtk_trace'] = $backtrace;

        if (!isset($this->queries[$i][3])) {
            $this->queries[$i][3] = $this->time_start;
        }

        // Capture errors even if suppress_errors is on (we need them for logging)
        if ($this->last_error) {
            $code = 'dbtk_error';

            if ($this->dbh instanceof mysqli) {
                $code = mysqli_errno($this->dbh);
            }

            $this->queries[$i]['dbtk_result'] = new WP_Error($code, $this->last_error);
        } else {
            $this->queries[$i]['dbtk_result'] = (int) $result;
        }

        return $result;
    }
}