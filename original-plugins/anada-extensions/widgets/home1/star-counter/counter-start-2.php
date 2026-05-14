<?php

/**
* Adds new shortcode "home1-feature-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'counter_section_start2' ) ) {

    class counter_section_start2 {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-counter-section-start2-shortcode', array( 'counter_section_start2', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-counter-section-start2-shortcode', array( 'counter_section_start2', 'map' ) );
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
                'name'        => esc_html__( 'Counter Section Start Style 2', 'anada' ),
                'description' => esc_html__( 'Home1 - Counter Section Start', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes
                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Background Image', 'anada' ),
                        'param_name' => 'bgimg',
                        // 'value' => __( 'Default value', 'anada' ),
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
                        'bgimg' => 'bgimg',
                    ),
                    $atts
                )
            );

        $img = wp_get_attachment_image_src( $bgimg, "full");
        

        // Fill $html var with data
        $html = '    <!-- Start Fun Factor Area
    ============================================= -->
    <div class="fun-factor-area default-padding">
        
        <div class="container">
            <div class="client-items text-center">
                <!-- Fixed BG -->
                <div class="fixed-bg contain" style="background-image: url('. $img[0] .');"></div>
                <!-- Fixed BG -->
                <div class="row">';   
            
        return $html;

        }

    }

}
new counter_section_start2;