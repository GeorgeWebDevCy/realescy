<?php

/**
* Adds new shortcode "case-case1-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'case_section_start' ) ) {

    class case_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'case-case1-section-start-shortcode', array( 'case_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'case-case1-section-start-shortcode', array( 'case_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Case 1 Section Start', 'anada' ),
                'description' => esc_html__( 'Pages - Case Section', 'anada' ),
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
        $html = '    <!-- Star Projects
    ============================================= -->
    <div class="projects-area overflow-hidden default-padding">
        <!-- Fixed BG -->
        <div class="fixed-bg" style="background-image: url('. $bg_img[0] .');"></div>
        <!-- Fixed BG -->
        <div class="container">
            <div class="project-items-area">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="gallery-content">
                            <div class="mix-item-menu text-center">
                            <button class="active" data-filter="*">All</button>'; 
            
        return $html;

        }

    }

}
new case_section_start;