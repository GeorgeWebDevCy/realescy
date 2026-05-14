<?php

/**
* Adds new shortcode "service-single-sidebar-widget-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'service_single_sidebar_widget' ) ) {

    class service_single_sidebar_widget {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'service-single-sidebar-widget-shortcode', array( 'service_single_sidebar_widget', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'service-single-sidebar-widget-shortcode', array( 'service_single_sidebar_widget', 'map' ) );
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
                'name'        => esc_html__( 'Service Single Sidebar Widget', 'anada' ),
                'description' => esc_html__( 'Pages - Service Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Service', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                            'heading'       => esc_html__( 'Icon Class', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'icon',
                            'group' => 'General', 
                        ),

                    array(
                            'heading'       => esc_html__( 'Title', 'anada' ),
                            'type'          => 'textfield',
                            'holder' => 'h1',
                            'param_name'    => 'title',
                            'group' => 'General',
                        ),

                    array(
                            'heading'       => esc_html__( 'Sub Title', 'anada' ),
                            'type'          => 'textfield',
                            'holder' => 'h1',
                            'param_name'    => 'sub',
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
                        'icon' => '',
                        'title' => '',
                        'sub' => '',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<li>
                    <div class="icon">
                        <i class="'. $icon .'"></i>
                    </div>
                    <div class="info">
                        <span>'. $title .'</span> '. $sub .'
                    </div>
                </li>'; 
            
        return $html;

        }

    }

}
new service_single_sidebar_widget;