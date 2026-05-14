<?php

/**
* Adds new shortcode "about-feature-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'about_feature_section_start' ) ) {

    class about_feature_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'about-feature-section-start-shortcode', array( 'about_feature_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'about-feature-section-start-shortcode', array( 'about_feature_section_start', 'map' ) );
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
                'name'        => esc_html__( 'About Feature Section Start', 'anada' ),
                'description' => esc_html__( 'About Us - About Feature Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Pages', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'Class', 'anada' ),
                        'value' => esc_html__( 'features-list bottom-less text-light bg-gray', 'anada' ),
                        'param_name' => 'class',
                        'admin_label' => false,
                        'weight' => 0,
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
                        'class' => 'features-list bottom-less text-light bg-gray'
                    ),
                    $atts
                )
            );        

        // Fill $html var with data
        $html = '<!-- Star Features
    ============================================= -->
    <div class="'. $class .'">
        <div class="container">
            <div class="row">';

                return $html;

        }

    }

}
new about_feature_section_start;