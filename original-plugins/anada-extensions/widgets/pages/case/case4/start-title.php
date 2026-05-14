<?php

/**
* Adds new shortcode "case4-case4-section-title-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'case4_section_title_start' ) ) {

    class case4_section_title_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'case4-case4-section-title-start-shortcode', array( 'case4_section_title_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'case4-case4-section-title-start-shortcode', array( 'case4_section_title_start', 'map' ) );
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
                'name'        => esc_html__( 'case4 Title Section Start', 'anada' ),
                'description' => esc_html__( 'Pages - case4 Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Case', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes
                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Background Image', 'anada' ),
                        'param_name' => 'img',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'value' => esc_html__('projects-area overflow-hidden carousel-shadow default-padding' , 'anada'),
                        'heading' => esc_html__( 'Class', 'anada' ),
                        'param_name' => 'class',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Heading', 'anada' ),
                        'param_name' => 'heading',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textarea',
                        'holder' => 'p',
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
                        'heading' => esc_html__( 'Button Link', 'anada' ),
                        'param_name' => 'button_link',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
                    ),

                    array(
                        'type' => 'textfield',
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
                        'img' => 'img',
                        'class' => 'projects-area overflow-hidden carousel-shadow default-padding',
                        'heading'   => '',
                        'des'   => '',
                        'button_text'   => '',
                        'button_link'   => '',
                        'button_icon'   => '',
                    ),
                    $atts
                )
            );

        $bg_img = wp_get_attachment_image_src( $img, "full");
        

        // Fill $html var with data
        $html = '<!-- Start Projects Area
    ============================================= -->
    <div class="'. $class .'">
        <!-- Fixed BG -->
        <div class="fixed-bg" style="background-image: url('. $bg_img[0] .');"></div>
        <!-- Fixed BG -->
        <div class="container">
        <div class="heading-left">
                <div class="row">
                    <div class="col-lg-5">
                        <h2>
                            '. $heading .'
                        </h2>
                    </div>
                    <div class="col-lg-6 offset-lg-1">
                        <p>
                            '. $des .' 
                        </p>';
                if (empty($button_text)) {}
                else {
                $html .= '<a class="btn circle btn-md btn-gradient wow fadeInUp" href="'. $button_link .'">'. $button_text.' <i class="'. $button_icon .'"></i></a>'; }
                $html .= '</div>
                </div>
            </div>
            <div class="projects-items col-lg-12 wow fadeInUp" data-wow-delay="0.2s">
                <div class="row">
                    <div class="projects-carousel owl-carousel owl-theme">'; 
            
        return $html;

        }

    }

}
new case4_section_title_start;