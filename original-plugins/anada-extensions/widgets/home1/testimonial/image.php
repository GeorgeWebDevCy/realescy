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


if ( ! class_exists( 'testimonial_section_image' ) ) {

    class testimonial_section_image {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-testimonial-image-section-shortcode', array( 'testimonial_section_image', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-testimonial-image-section-shortcode', array( 'testimonial_section_image', 'map' ) );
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
                'name'        => esc_html__( 'Testimonial Section Image', 'anada' ),
                'description' => esc_html__( 'Home1 - Testimonial Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'Active Class', 'anada' ),
                        'param_name' => 'class',
                        'admin_label' => false,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'Slide To', 'anada' ),
                        'param_name' => 'slide',
                        'admin_label' => false,
                        'group' => 'General',
                    ),

                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Image', 'anada' ),
                        'param_name' => 'img',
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
                        'class' => '',
                        'slide' => '',
                        'img' => 'img',
                    ),
                    $atts
                )
            );

            $image = wp_get_attachment_image_src( $img, "full");
        

        // Fill $html var with data
        $html = '<li data-target="#testimonial-carousel" data-slide-to="'. $slide .'" class="'. $class .'">
                <img src="'. $image[0].'" alt="Thumb">
            </li>';   
            
        return $html;

        }

    }

}
new testimonial_section_image;