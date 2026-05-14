<?php

/**
* Adds new shortcode "home8-feature-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home8_feature_section_start' ) ) {

    class home8_feature_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home8-feature-section-start-shortcode', array( 'home8_feature_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home8-feature-section-start-shortcode', array( 'home8_feature_section_start', 'map' ) );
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
                'description' => esc_html__( 'Home8 - Feature Section Start', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-8', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes
                    array(
                        'heading'       => esc_html__( 'Title', 'anada' ),
                        'admin_label' => true,
                        'type'          => 'textfield',
                        'param_name'    => 'title',
                        'value'         => esc_html__('Why Chose Us?','anada' ),
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Heading', 'anada' ),
                        'admin_label' => true,
                        'type'          => 'textfield',
                        'param_name'    => 'heading',
                        'value'         => esc_html__('We are master in data science & big data analysis','anada' ),
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Description', 'anada' ),
                        'type'          => 'textarea',
                        'param_name'    => 'des',
                        'value'         => esc_html__('Humoured likewise moderate. Much nor game son say feel. Fat make met can must form into gate.','anada' ),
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
                        'title' => 'Why Chose Us?',
                        'heading' => 'We are master in data science & big data analysis',
                        'des' => 'Humoured likewise moderate. Much nor game son say feel. Fat make met can must form into gate.',
                    ),
                    $atts
                )
            );

        // Fill $html var with data
        $html = '<!-- Start Our Features
    ============================================= -->
    <div class="our-features-area choseus-area wavesshape-bottom carousel-shadow default-padding">
        <div class="container">
            <div class="row">
                <div class="col-lg-5 left-info">
                    <div class="info">
                        <h5>'. $title .'</h5>
                        <h2>'. $heading .'</h2>
                        <p>
                            '. $des .'
                        </p>
                    </div>
                    <div class="skill-items">
                        <!-- Progress Bar Start -->';   
            
        return $html;

        }

    }

}
new home8_feature_section_start;