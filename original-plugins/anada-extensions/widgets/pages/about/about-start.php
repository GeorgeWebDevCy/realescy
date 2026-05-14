<?php

/**
* Adds new shortcode "about-about-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'about_about_section_start' ) ) {

    class about_about_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'about-about-section-start-shortcode', array( 'about_about_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'about-about-section-start-shortcode', array( 'about_about_section_start', 'map' ) );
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
                'name'        => esc_html__( 'About Section Start', 'anada' ),
                'description' => esc_html__( 'About Us - About Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Pages', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Title', 'anada' ),
                        'param_name' => 'title',
                        'admin_label' => false,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textarea',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Description', 'anada' ),
                        'param_name' => 'des',
                        'admin_label' => false,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Heading', 'anada' ),
                        'param_name' => 'heading',
                        'admin_label' => false,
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
                        'title'   => '',
                        'des'   => '',
                        'heading'   => '',
                    ),
                    $atts
                )
            );        

        // Fill $html var with data
        $html = '<!-- Start Our About
============================================= -->
<div class="about-area bg-gray overflow-hidden rectangular-shape default-padding">
    <div class="container">
        <div class="about-items choseus-items right-thumb">
            <div class="row align-center">
                <div class="col-lg-6">
                    <div class="info wow fadeInLeft">
                        <h2>'. $title .'</h2>
                        <p>
                            '. $des .' 
                        </p>
                        <h4>'. $heading .'</h4>
                        <ul>';

                        return $html;

        }

    }

}
new about_about_section_start;