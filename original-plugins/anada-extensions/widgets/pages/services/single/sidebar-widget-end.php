<?php

/**
* Adds new shortcode "service-single-sidebar-widget-end-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'service_single_sidebar_widget_end' ) ) {

    class service_single_sidebar_widget_end {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'service-single-sidebar-widget-end-shortcode', array( 'service_single_sidebar_widget_end', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'service-single-sidebar-widget-end-shortcode', array( 'service_single_sidebar_widget_end', 'map' ) );
            }

        }


        /**
        * Map shortcode to VC
    *
    * This is an array of all your settings which become the shortcode attributes ($atts)
        * for the output.
        *
        */
        public static function map() {
            return array(
                'name'        => esc_html__( 'Service Single Sidebar Widget End', 'anada' ),
                'description' => esc_html__( 'Pages - Service Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Service', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(
                ),
            );
        }


        /**
        * Shortcode output
        *
        */
        public static function output( $atts = null ) {

            extract(
                shortcode_atts(
                    array(
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '</ul>
        </div>
        <!-- Sidebar Single -->'; 
            
        return $html;

        }

    }

}
new service_single_sidebar_widget_end;