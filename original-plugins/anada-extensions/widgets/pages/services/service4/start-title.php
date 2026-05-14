<?php

/**
* Adds new shortcode "service-service4-section-title-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'service4_section_title_start' ) ) {

    class service4_section_title_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'service-service4-section-title-start-shortcode', array( 'service4_section_title_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'service-service4-section-title-start-shortcode', array( 'service4_section_title_start', 'map' ) );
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
                'name'        => esc_html__( 'Service 4 Section Title Start', 'anada' ),
                'description' => esc_html__( 'Pages - Service4 Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Service', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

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
                        'heading' => esc_html__( 'Description', 'anada' ),
                        'param_name' => 'des',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Text', 'anada' ),
                        'param_name' => 'button_text',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Link', 'anada' ),
                        'param_name' => 'button_link',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Icon Class', 'anada' ),
                        'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                        'param_name' => 'button_icon',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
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
                        'des' => '',
                        'button_text'   => '',
                        'button_link'   => '',
                        'button_icon'   => '',
                    ),
                    $atts
                )
            );

        // Fill $html var with data
        $html = '<!-- Start Services Area
    ============================================= -->
    <div class="services-area carousel-shadow default-padding bg-gray left-border">
        <div class="container">
            <div class="heading-left">
                <div class="row">
                    <div class="col-lg-5">
                        <h2>
                            '. $title .'
                        </h2>
                    </div>
                    <div class="col-lg-6 offset-lg-1">
                        <p>
                            '. $des .' 
                        </p>';
        if (empty($button_text)) {}
            else {
        $html .= '<a class="btn circle btn-md btn-gradient wow fadeInUp" href="'.$button_link.'" style="visibility: visible; animation-name: fadeInUp;">'. $button_text .' <i class="'.$button_icon.'"></i></a>';
    }
        $html .= '</div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="services-items big-thumb text-center services-carousel owl-carousel owl-theme">'; 
            
        return $html;

        }

    }

}
new service4_section_title_start;