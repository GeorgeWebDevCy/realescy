<?php

/**
* Adds new shortcode "home4-service-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home4_service_section_start' ) ) {

    class home4_service_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home4-service-section-start-shortcode', array( 'home4_service_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home4-service-section-start-shortcode', array( 'home4_service_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Service Section Start', 'anada' ),
                'description' => esc_html__( 'Home4 - Service Section Start', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-4', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes
                    array(
                        'heading'       => esc_html__( 'Title', 'anada' ),
                        'type'          => 'textfield',
                        'holder' => 'h1',
                        'param_name'    => 'about_t',
                        'value'         => esc_html__('About Us ','anada' ),
                        'group' => 'General',

                    ),

                    array(
                        'heading'       => esc_html__( 'Heading', 'anada' ),
                        'type'          => 'textfield',
                        'holder' => 'h1',
                        'param_name'    => 'about_h',
                        'value'         => esc_html__(' We provide big data analytics Techniques & realtime data Solutions ','anada' ),
                        'group' => 'General',

                    ),

                     array(
                        'heading'       => esc_html__( 'Description', 'anada' ),
                        'type'          => 'textfield',
                        'holder' => 'p',
                        'param_name'    => 'about_d',
                        'value'         => esc_html__('Whole front do of plate heard oh ought. His defective nor convinced residence own. Connection has put impossible own apartments boisterous. At jointure ladyship an insisted so humanity he. Friendly bachelor entrance to on by. Extremity as if breakfast agreement. Off now mistress provided out horrible opinions. Prevailed mr tolerably discourse assurance estimable applauded to so. Him everything melancholy uncommonly but solicitude inhabiting projection.','anada' ),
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
                        'about_t' => 'About Us',
                        'about_h' => 'We provide big data analytics Techniques & realtime data Solutions',
                        'about_d' => 'Whole front do of plate heard oh ought. His defective nor convinced residence own. Connection has put impossible own apartments boisterous. At jointure ladyship an insisted so humanity he. Friendly bachelor entrance to on by. Extremity as if breakfast agreement. Off now mistress provided out horrible opinions. Prevailed mr tolerably discourse assurance estimable applauded to so. Him everything melancholy uncommonly but solicitude inhabiting projection.'
                    ),
                    $atts
                )
            );        

        // Fill $html var with data
        $html = '<!-- Start About
    ============================================= -->
    <div class="about-area text-center carousel-shadow wavesshape-bottom default-padding-top">
        <div class="container">
            <div class="about-items">
                <div class="row">
                    <div class="col-lg-8 offset-lg-2">
                        <div class="heading">
                            <h4>'. $about_t .'</h4>
                            <h2>
                                '. $about_h .'
                            </h2>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-10 offset-lg-1">
                        <div class="content">
                            <p>
                                '. $about_d .'
                            </p>
                        </div>
                    </div>
                    <div class="feature-box text-left col-lg-12">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="feature-2-col-carousel owl-carousel owl-theme">';   
            
        return $html;

        }

    }

}
new home4_service_section_start;