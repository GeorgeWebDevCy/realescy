<?php

/**
* Adds new shortcode "about-team-title-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'about_team_title_section_start' ) ) {

    class about_team_title_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'about-team-title-section-start-shortcode', array( 'about_team_title_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'about-team-title-section-start-shortcode', array( 'about_team_title_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Team Section Title Start', 'anada' ),
                'description' => esc_html__( 'About Us - Team Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Pages', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Padding Class', 'anada' ),
                        'param_name' => 'padding',
                        'value' => esc_html__( 'default-padding bottom-less' , 'anada'),
                        'admin_label' => false,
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
                        'padding' => 'default-padding-bottom bottom-less',
                        'title' => '',
                        'heading' => '',
                    ),
                    $atts
                )
            );        

        // Fill $html var with data
        $html = '<!-- Start Our Team 
    ============================================= -->
    <div class="our-team-area '.$padding.'">
        <div class="container">
            <div class="team-items text-center">
                <div class="row">
                <div class="col-lg-8 offset-lg-2">
                    <div class="site-heading text-center">
                        <h4>'. $title .'s</h4>
                        <h2>
                            '. $heading .'
                        </h2>
                    </div>
                </div>';

                        return $html;

        }

    }

}
new about_team_title_section_start;