<?php

/**
* Adds new shortcode "case4-case4-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'case4_section_start' ) ) {

    class case4_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'case4-case4-section-start-shortcode', array( 'case4_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'case4-case4-section-start-shortcode', array( 'case4_section_start', 'map' ) );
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
                'name'        => esc_html__( 'case4 Section Start', 'anada' ),
                'description' => esc_html__( 'Pages - case4 Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Case', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes
                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Background Image', 'anada' ),
                        'param_name' => 'img',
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
                        'img' => 'img',
                    ),
                    $atts
                )
            );

        $bg_img = wp_get_attachment_image_src( $img, "full");
        

        // Fill $html var with data
        $html = '<!-- Start Projects Area
    ============================================= -->
    <div class="projects-area overflow-hidden carousel-shadow default-padding">
        <!-- Fixed BG -->
        <div class="fixed-bg" style="background-image: url('. $bg_img[0] .');"></div>
        <!-- Fixed BG -->
        <div class="container">
            <div class="projects-items col-lg-12 wow fadeInUp" data-wow-delay="0.2s">
                <div class="row">
                    <div class="projects-carousel owl-carousel owl-theme">'; 
            
        return $html;

        }

    }

}
new case4_section_start;