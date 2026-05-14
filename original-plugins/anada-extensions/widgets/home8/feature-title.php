<?php

/**
* Adds new shortcode "home8-feature1-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home8_feature1_section_start' ) ) {

    class home8_feature1_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home8-feature1-section-start-shortcode', array( 'home8_feature1_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home8-feature1-section-start-shortcode', array( 'home8_feature1_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Feature1 Section Start', 'anada' ),
                'description' => esc_html__( 'Home8 - Feature1 Section Start', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-8', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes
                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Animation Image', 'anada' ),
                        'param_name' => 'img',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Heading', 'anada' ),
                        'group' => 'General',
                        'admin_label' => true,
                        'type'          => 'textfield',
                        'param_name'    => 'title',
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Description', 'anada' ),
                        'group' => 'General',
                        'admin_label' => false,
                        'type'          => 'textarea',
                        'param_name'    => 'des',
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Button Text', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'button_t',
                        'value'         => esc_html__('Get Started ','anada' ),
                        'group' => 'Button',

                    ),

                    array(
                        'heading'       => esc_html__( 'Button Link', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'button_l',
                        'value'         => esc_html__('#','anada' ),
                        'group' => 'Button',
                    ),

                    array(
                        'heading'       => esc_html__( 'Button Icon Class', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'button_i',
                        'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                        'value'         => esc_html__('fas fa-angle-right','anada' ),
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
                        'img' => 'img',
                        'title' => '',
                        'des' => '',
                        'button_t' => '',
                        'button_l' => '',
                        'button_i' => '',
                    ),
                    $atts
                )
            );

        $animate_img = wp_get_attachment_image_src( $img, "full");
        

        // Fill $html var with data
        $html = '<!-- Start Services Area
============================================= -->
<div class="services-area default-padding-top bottom-less">

    <!-- Shape Fixed Rotation -->
    <div class="shape-fixed animation-rotation">
        <img src="'. $animate_img[0] .'" alt="Thumb">
    </div>
    <!-- Dhape Fixed Rotation -->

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
                    if (empty($button_t)) {}
            else {$html .='
                    <a class="btn circle btn-md btn-gradient wow fadeInUp" href="'. $button_l .'">'. $button_t .' <i class="'. $button_i .'"></i></a>'; }
               $html .= '
               </div>
            </div>
        </div>
        <div class="services-items">
            <div class="row">'; 
            
        return $html;

        }

    }

}
new home8_feature1_section_start;