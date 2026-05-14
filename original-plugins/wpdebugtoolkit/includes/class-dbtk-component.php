<?php
/**
 * Component representation for WPDT
 *
 * @package wpdebugtoolkit
 */

if (!defined('ABSPATH')) {
    exit;
}

class DBTK_Component {

    /**
     * Component type
     * @var string
     */
    public $type;

    /**
     * Component display name
     * @var string
     */
    public $name;

    /**
     * Component context (plugin folder, theme name, etc.)
     * @var string
     */
    public $context;

    /**
     * Constructor
     */
    public function __construct() {
        $this->type = 'unknown';
        $this->name = 'Unknown';
        $this->context = 'unknown';
    }
}