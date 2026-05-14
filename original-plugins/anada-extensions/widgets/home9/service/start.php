<?php

/**
* Adds new shortcode "home9-service-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home9_service_section_start' ) ) {

    class home9_service_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home9-service-section-start-shortcode', array( 'home9_service_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home9-service-section-start-shortcode', array( 'home9_service_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Home9 Service Section Start', 'anada' ),
                'description' => esc_html__( 'Home9 - Feature1 Section Start', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-9', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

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

        $html = '<!-- Star Features
    ============================================= -->
    <div class="top-features default-padding text-center bottom-less">
        <div class="container">
            <div class="row">';

        return $html;

        }

    }

}
new home9_service_section_start;