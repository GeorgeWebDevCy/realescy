<?php

/**
* Adds new shortcode "case-case1-title-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'case_title_section_start' ) ) {

    class case_title_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'case-case1-title-section-shortcode', array( 'case_title_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'case-case1-title-section-shortcode', array( 'case_title_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Case 1 Title Section Start', 'anada' ),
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

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Class', 'anada' ),
                        'value' => esc_html__('projects-area bg-gray overflow-hidden default-padding' , 'anada'),
                        'param_name' => 'class',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Heading', 'anada' ),
                        'param_name' => 'title',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Sub Heading', 'anada' ),
                        'param_name' => 'sub',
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
                        'class' => 'projects-area bg-gray overflow-hidden default-padding',
                        'title' => '',
                        'sub' => '',
                    ),
                    $atts
                )
            );

        $bg_img = wp_get_attachment_image_src( $img, "full");
        

        // Fill $html var with data
        $html = '    <!-- Star Projects
    ============================================= -->
    <div class="'. $class .'">
        <!-- Fixed BG -->
        <div class="fixed-bg" style="background-image: url('. $bg_img[0] .');"></div>
        <!-- Fixed BG -->
        <div class="container">
        <div class="row">
                <div class="col-lg-8 offset-lg-2">
                    <div class="site-heading text-center">
                        <h4>'. $title .'</h4>
                        <h2>
                            '. $sub .'
                        </h2>
                    </div>
                </div>
            </div>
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
new case_title_section_start;