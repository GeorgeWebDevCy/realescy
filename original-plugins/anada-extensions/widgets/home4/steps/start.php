<?php

/**
* Adds new shortcode "home4-list-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home4_list_section_start' ) ) {

    class home4_list_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home4-list-section-start-shortcode', array( 'home4_list_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home4-list-section-start-shortcode', array( 'home4_list_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Home4 List Section Start', 'anada' ),
                'description' => esc_html__( 'Home4 Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-4', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

                    array(
                        'type'       => 'attach_image',
                        'holder'    => 'img',
                        'heading' => esc_html__( 'Image', 'anada' ),
                        'param_name' => 'bg',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),  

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
                        'bg' => 'bg',
                    ),
                    $atts
                )
            );        

            $img = wp_get_attachment_image_src( $bg, "full");  

        // Fill $html var with data
        $html = '<!-- Start Chose Us Area
    ============================================= -->
    <div class="choseus-area default-padding-top">
        <div class="container">
            <div class="choseus-items">
                <div class="row align-center">
                    <div class="col-lg-6">
                        <div class="thumb wow fadeInLeft" data-wow-delay="0.5s">
                            <img src="'. $img[0] .'" alt="Thumb">
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="info wow fadeInUp">
                            <h2>'. $title .'</h2>
                            <p>
                               '. $des .' 
                            </p>
                            <h4>'. $heading.'</h4>
                            <ul>';

                        return $html;

        }

    }

}
new home4_list_section_start;