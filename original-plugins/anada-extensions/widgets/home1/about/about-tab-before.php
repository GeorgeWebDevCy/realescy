<?php

/**
* Adds new shortcode "home1-about-section-tab-before-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'about_section_tab_before' ) ) {

    class about_section_tab_before {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-about-section-tab-before-shortcode', array( 'about_section_tab_before', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-about-section-tab-before-shortcode', array( 'about_section_tab_before', 'map' ) );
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
                'name'        => esc_html__( 'About Section Tab Before', 'anada' ),
                'description' => esc_html__( 'Home1 - About Section Tab Before', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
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
        $html = '</ul><div id="tabsContent" class="tab-content wow fadeInUp" data-wow-delay="0.5s">';   
            
        return $html;

        }

    }

}
new about_section_tab_before;