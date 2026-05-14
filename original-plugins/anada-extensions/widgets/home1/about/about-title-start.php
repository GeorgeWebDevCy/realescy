<?php

/**
* Adds new shortcode "home1-about-title-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'about_section_title_start' ) ) {

    class about_section_title_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-about-title-section-start-shortcode', array( 'about_section_title_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-about-title-section-start-shortcode', array( 'about_section_title_start', 'map' ) );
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
                'name'        => esc_html__( 'About Title Section Start', 'anada' ),
                'description' => esc_html__( 'Home1 - About Section Start', 'anada' ),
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
        $html = '<!-- Start Our About
============================================= -->
<div class="tabs-area default-padding-bottom text-center bg-gray">
    <div class="container">
        <div class="about-items">
            <div class="row">
                    <div class="col-lg-10 offset-lg-1">
                        <div class="content">
                            <p>'. $about_d .'</p>
                        </div>
                        <div class="center-tabs">
                        <ul id="tabs" class="nav nav-tabs">';   
            
        return $html;

        }

    }

}
new about_section_title_start;