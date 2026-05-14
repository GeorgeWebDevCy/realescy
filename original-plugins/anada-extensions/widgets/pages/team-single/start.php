<?php

/**
* Adds new shortcode "team-single-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'team_single_section_start' ) ) {

    class team_single_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'team-single-section-start-shortcode', array( 'team_single_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'team-single-section-start-shortcode', array( 'team_single_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Team Single Section Start', 'anada' ),
                'description' => esc_html__( 'Pages - Team Single Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Team Single', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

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
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = ' <!-- Start Team Single 
    ============================================= -->
    <div class="team-single-area overflow-hidden default-padding">
        <div class="container">
            <div class="row">'; 
            
        return $html;

        }

    }

}
new team_single_section_start;