<?php
/**
 * Function call backtrace container for WPDT
 *
 * @package wpdebugtoolkit
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-dbtk-component.php';
require_once __DIR__ . '/class-dbtk-util.php';

class DBTK_Backtrace {

    /**
     * @var array<string, bool>
     */
    protected static $ignore_class = array(
        'wpdb' => true,
        'DBTK_DB' => true,
        'hyperdb' => true,
        'LudicrousDB' => true,
        'QueryMonitor' => true,
        'W3_Db' => true,
        'Debug_Bar_PHP' => true,
        'WP_Hook' => true,
    );

    /**
     * @var array<string, bool>
     */
    protected static $ignore_func = array(
        'include_once' => true,
        'require_once' => true,
        'include' => true,
        'require' => true,
        'call_user_func_array' => true,
        'call_user_func' => true,
        'trigger_error' => true,
        '_doing_it_wrong' => true,
        '_deprecated_argument' => true,
        '_deprecated_constructor' => true,
        '_deprecated_file' => true,
        '_deprecated_function' => true,
        '_deprecated_hook' => true,
    );

    /**
     * @var array<string, int>
     */
    protected static $show_args = array(
        'do_action' => 1,
        'apply_filters' => 1,
        'do_action_ref_array' => 1,
        'apply_filters_ref_array' => 1,
        'get_template_part' => 2,
        'load_template' => 1,
        'dynamic_sidebar' => 1,
        'get_header' => 1,
        'get_sidebar' => 1,
        'get_footer' => 1,
    );

    /**
     * @var mixed[]
     */
    protected $trace;

    /**
     * @var mixed[]|null
     */
    protected $filtered_trace = null;

    /**
     * @var int
     */
    protected $calling_line = 0;

    /**
     * @var string
     */
    protected $calling_file = '';

    /**
     * @var DBTK_Component|null
     */
    protected $component = null;

    /**
     * @param mixed[] $trace
     */
    public function __construct(?array $trace = null) {
        $this->trace = $trace ?? debug_backtrace(0);

        foreach ($this->trace as &$frame) {
            if (!isset($frame['args'])) {
                continue;
            }

            if (isset($frame['function'], self::$show_args[$frame['function']])) {
                $show = self::$show_args[$frame['function']];
                $frame['args'] = array_slice($frame['args'], 0, $show);
            } else {
                unset($frame['args']);
            }
        }
    }

    /**
     * @return DBTK_Component
     */
    public function get_component() {
        if (isset($this->component)) {
            return $this->component;
        }

        $components = array();
        $frames = $this->get_filtered_trace();

        foreach ($frames as $frame) {
            $component = self::get_frame_component($frame);

            if ($component) {
                if ('plugin' === $component->type) {
                    // If the component is a plugin then it can't be anything else,
                    // so short-circuit and return early ¯\_(ツ)_/¯ 
                    $this->component = $component;
                    return $this->component;
                }

                $components[$component->type] = $component;
            }
        }

        $file_dirs = DBTK_Util::get_file_dirs();

        foreach ($file_dirs as $type => $dir) {
            if (isset($components[$type])) {
                $this->component = $components[$type];
                return $this->component;
            }
        }

        $component = new DBTK_Component();
        $component->type = 'unknown';
        $component->name = 'Unknown';
        $component->context = 'unknown';

        $this->component = $component;
        return $this->component;
    }

    /**
     * @param mixed[] $frame
     * @return DBTK_Component|null
     */
    public static function get_frame_component(array $frame) {
        try {
            $file = null;

            // Skip reflection for DBTK classes
            $skip_reflection = isset($frame['class']) && (
                0 === strpos($frame['class'], 'DBTK_') ||
                $frame['class'] === 'wpdb' 
            );

            // Try reflection first (if class/function exists in memory)
            if (!$skip_reflection && isset($frame['class'], $frame['function'])) {
                if (class_exists($frame['class'], false) && method_exists($frame['class'], $frame['function'])) {
                    $ref = new ReflectionMethod($frame['class'], $frame['function']);
                    $file = $ref->getFileName();
                }
            } elseif (!$skip_reflection && isset($frame['function']) && function_exists($frame['function'])) {
                $ref = new ReflectionFunction($frame['function']);
                $file = $ref->getFileName();
            }

            // If reflection failed or didn't work, use the file from the frame
            if (!$file && isset($frame['file'])) {
                $file = $frame['file'];
            }

            if (!$file) {
                return null;
            }

            return DBTK_Util::get_file_component($file);

        } catch (ReflectionException $e) {
            // If reflection fails, try to use the file from the frame
            if (isset($frame['file'])) {
                return DBTK_Util::get_file_component($frame['file']);
            }
            return null;
        }
    }

    /**
     * @return mixed[]|false
     */
    public function get_caller() {
        $trace = $this->get_filtered_trace();
        return reset($trace);
    }

    /**
     * @return mixed[]
     */
    public function get_filtered_trace() {
        if (!isset($this->filtered_trace)) {
            $trace = array_map(array($this, 'filter_trace'), $this->trace);
            $trace = array_values(array_filter($trace));

            if (empty($trace) && !empty($this->trace)) {
                $lowest = $this->trace[0];
                $file = basename($lowest['file'] ?? '');
                $lowest['calling_file'] = $lowest['file'] ?? '';
                $lowest['calling_line'] = $lowest['line'] ?? 0;
                $lowest['function'] = $file;
                $lowest['display'] = $file;
                $lowest['id'] = $file;
                unset($lowest['class'], $lowest['args'], $lowest['type']);

                $trace[0] = $lowest;
            }

            $this->filtered_trace = $trace;
        }

        return $this->filtered_trace;
    }

    /**
     * @param mixed[] $frame
     * @return mixed[]|null
     */
    public function filter_trace(array $frame) {
        $return = $frame;

        if (!isset($frame['function'])) {
            $frame['function'] = '(unknown)';
        }

        if (isset($frame['class'])) {
            // Only filter if BOTH the class is ignored AND the call originates from that class's file
            $should_filter = false;

            if (isset(self::$ignore_class[$frame['class']])) {
                // Check if this frame originates from the ignored class's own file
                if (isset($frame['file']) && strpos($frame['file'], 'wp-db.php') !== false) {
                    $should_filter = true;
                }
            } elseif (0 === strpos($frame['class'], 'DBTK_')) {
                $should_filter = true;
            }

            if ($should_filter) {
                $return = null;
            } else {
                $return['id'] = $frame['class'] . $frame['type'] . $frame['function'] . '()';
                $return['display'] = $frame['class'] . $frame['type'] . $frame['function'] . '()';
            }
        } else {
            if (isset(self::$ignore_func[$frame['function']])) {
                $return = null;
            }

            if ($return && isset(self::$show_args[$frame['function']])) {
                $show = self::$show_args[$frame['function']];
                $args = array();
                
                for ($i = 0; $i < $show; $i++) {
                    if (isset($frame['args']) && array_key_exists($i, $frame['args'])) {
                        if (is_string($frame['args'][$i])) {
                            $args[] = "'" . $frame['args'][$i] . "'";
                        } else {
                            $args[] = gettype($frame['args'][$i]);
                        }
                    }
                }
                
                $return['id'] = $frame['function'] . '()';
                $return['display'] = $frame['function'] . '(' . implode(',', $args) . ')';
            } elseif ($return) {
                $return['id'] = $frame['function'] . '()';
                $return['display'] = $frame['function'] . '()';
            }
        }

        if ($return) {
            $return['calling_file'] = $this->calling_file;
            $return['calling_line'] = $this->calling_line;

            if (!isset($return['file'])) {
                $return['file'] = $this->calling_file;
            }

            if (isset($frame['line']) && $frame['line'] !== null && $frame['line'] !== 0) {
                $return['line'] = $frame['line'];
            } elseif ($this->calling_line !== null && $this->calling_line !== 0) {
                // Use the calling line from previous frame
                $return['line'] = $this->calling_line;
            } else {
                $return['line'] = null;
            }
        }

        if (isset($frame['line']) && $frame['line'] !== null && $frame['line'] !== 0) {
            $this->calling_line = $frame['line'];
        }
        if (isset($frame['file'])) {
            $this->calling_file = $frame['file'];
        }

        return $return;
    }
}