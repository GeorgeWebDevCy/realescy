<?php

/**
* Adds new shortcode "home6-about1-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home6_about1_section_start' ) ) {

    class home6_about1_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home6-about1-section-start-shortcode', array( 'home6_about1_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home6-about1-section-start-shortcode', array( 'home6_about1_section_start', 'map' ) );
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
                'name'        => esc_html__( 'About1 Service Section Start', 'anada' ),
                'description' => esc_html__( 'Home6 - About Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-6', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Hero Image', 'anada' ),
                        'param_name' => 'heroimg',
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
                        'heroimg' => 'heroimg',
                    ),
                    $atts
                )
            );

            $img_url = wp_get_attachment_image_src( $heroimg, "full");
        

        // Fill $html var with data
        $html = '<!-- Start Services List
    ============================================= -->
    <div class="services-list-area default-padding-bottom pt-5">
        <div class="container">
            <div class="services-list-items">
                <div class="row align-center">
                    <div class="col-lg-5 thumb">
                        <img src="'. $img_url[0] .'" alt="Thumb">
                    </div>
                    <div class="col-lg-7">
                        <div class="row">';

        return $html;

        }

    }

}
new home6_about1_section_start;