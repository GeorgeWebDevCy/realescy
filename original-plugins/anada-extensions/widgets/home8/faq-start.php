<?php

/**
* Adds new shortcode "home8-faq-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home8_faq_section_start' ) ) {

    class home8_faq_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home8-faq-section-start-shortcode', array( 'home8_faq_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home8-faq-section-start-shortcode', array( 'home8_faq_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Home 8 Faq Section Start', 'anada' ),
                'description' => esc_html__( 'Pages - Faq Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-8', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'heading'       => esc_html__( 'Heading', 'anada' ),
                        'type'          => 'textfield',
                        'holder' => 'h1',
                        'param_name'    => 'title',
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
                        'title' => '',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<!-- Star Faq
    ============================================= -->
    <div class="faq-area overflow-hidden rectangular-shape left-border default-padding bg-gray">
        <div class="container">
            <div class="faq-items">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="faq-content">
                            <h2>'. $title .'</h2>
                            <div class="accordion" id="accordionExample">'; 
            
        return $html;

        }

    }

}
new home8_faq_section_start;