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


if ( ! class_exists( 'feature_section_start' ) ) {

    class feature_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-feature-section-start-shortcode', array( 'feature_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-feature-section-start-shortcode', array( 'feature_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Feature Section Start', 'anada' ),
                'description' => esc_html__( 'Home1 - Feature Section Start', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes
                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Feature Image', 'anada' ),
                        'param_name' => 'featureimg',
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
                        'featureimg' => 'featureimg',
                    ),
                    $atts
                )
            );

        $f_img = wp_get_attachment_image_src( $featureimg, "full");
        

        // Fill $html var with data
        $html = '<!-- Start Our Features
============================================= -->
<div class="our-features-area wavesshape-bottom carousel-shadow default-padding">
    <div class="container">
        <div class="row">
            <div class="col-lg-5">
                <div class="thumb wow fadeInRight">
                    <img src="'. $f_img[0] .'" alt="Thumb">
                </div>
            </div>
            <div class="col-lg-7 info">
                <div class="feature-items feature-carousel owl-carousel owl-theme">';   
            
        return $html;

        }

    }

}
new feature_section_start;