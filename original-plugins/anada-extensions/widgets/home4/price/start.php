<?php

/**
* Adds new shortcode "home4-price-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home4_price_section_start' ) ) {

    class home4_price_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home4-price-section-start-shortcode', array( 'home4_price_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home4-price-section-start-shortcode', array( 'home4_price_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Home 4 Price Section Start', 'anada' ),
                'description' => esc_html__( 'Home 4 - Price Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-4', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(
                    
                    array(
                        'heading'       => esc_html__( 'Class', 'anada' ),
                        'type'          => 'textfield',
                        'value' => esc_html__( 'pricing-area overflow-hidden rectangular-shape shape-margin-right default-padding-bottom bottom-less', 'anada' ),
                        'holder' => 'h1',
                        'param_name'    => 'class',
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Heading', 'anada' ),
                        'type'          => 'textfield',
                        'holder' => 'h1',
                        'param_name'    => 'title',
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Sub Heading', 'anada' ),
                        'holder' => 'h1',
                        'type'          => 'textfield',
                        'param_name'    => 'sub',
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
                        'class' => 'pricing-area overflow-hidden rectangular-shape shape-margin-right default-padding-bottom bottom-less',
                        'title' => '',
                        'sub' => '',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<!-- Start Pricing Area
    ============================================= -->
    <div class="'. $class .'">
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
            <div class="pricing-items text-center">
                <div class="row">'; 
            
        return $html;

        }

    }

}
new home4_price_section_start;