<?php

/**
* Adds new shortcode "service-single-sidebar-widget-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'service_single_sidebar_widget_start' ) ) {

    class service_single_sidebar_widget_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'service-single-sidebar-widget-start-shortcode', array( 'service_single_sidebar_widget_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'service-single-sidebar-widget-start-shortcode', array( 'service_single_sidebar_widget_start', 'map' ) );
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
                'name'        => esc_html__( 'Service Single Sidebar Widget Start', 'anada' ),
                'description' => esc_html__( 'Pages - Service Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Service', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                            'heading'       => esc_html__( 'Title', 'anada' ),
                            'holder' => 'h1',
                            'type'          => 'textfield',
                            'param_name'    => 'title',
                            'group' => 'General',
                        ),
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
                        'title' => '',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<!-- Sidebar Single -->
        <div class="sidebar-item">
            <h4 class="sidebar-title">'. $title .'</h4>
            <ul class="contact">'; 
            
        return $html;

        }

    }

}
new service_single_sidebar_widget_start;