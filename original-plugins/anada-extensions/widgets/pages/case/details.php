<?php

/**
* Adds new shortcode "case-details-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'case_details_section' ) ) {

    class case_details_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'case-details-section-shortcode', array( 'case_details_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'case-details-section-shortcode', array( 'case_details_section', 'map' ) );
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
                'name'        => esc_html__( 'Case Details Section', 'anada' ),
                'description' => esc_html__( 'Pages - Case1 Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Case', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                            'heading'       => esc_html__( 'Icon Class', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'icon',
                            'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                            'group' => 'General', 
                        ),

                    array(
                            'heading'       => esc_html__( 'Title', 'anada' ),
                            'holder' => 'h1',
                            'type'          => 'textfield',
                            'param_name'    => 'title',
                            'group' => 'General', 
                        ),

                    array(
                            'heading'       => esc_html__( 'Sub Title', 'anada' ),
                            'type'          => 'textfield',
                            'holder' => 'h1',
                            'param_name'    => 'sub',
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
                        'icon' => '',
                        'title' => '',
                        'sub' => '',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<div class="col-lg-3 col-md-6">
                            <div class="item">
                                <i class="'. $icon .'"></i>
                                <h5>'. $title .'</h5>
                                <span>'. $sub .'</span>
                            </div></div>'; 
            
        return $html;

        }

    }

}
new case_details_section;