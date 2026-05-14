<?php

/**
* Adds new shortcode "home8-feature-section-start1-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home8_feature_section_start1' ) ) {

    class home8_feature_section_start1 {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home8-feature-section-start1-shortcode', array( 'home8_feature_section_start1', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home8-feature-section-start1-shortcode', array( 'home8_feature_section_start1', 'map' ) );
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
                'name'        => esc_html__( 'Feature Section start 1', 'anada' ),
                'description' => esc_html__( 'Home8 - Feature Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-8', 'anada'),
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

        $html = '<!-- End Progressbar -->
                    </div>
                </div>
                <div class="col-lg-7 info">
                    <div class="feature-items feature-carousel owl-carousel owl-theme">';

        return $html;

        }

    }

}
new home8_feature_section_start1;