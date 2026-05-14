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


if ( ! class_exists( 'counter_section' ) ) {

    class counter_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-counter-section-shortcode', array( 'counter_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-counter-section-shortcode', array( 'counter_section', 'map' ) );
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
                'name'        => esc_html__( 'Counter Section', 'anada' ),
                'description' => esc_html__( 'Home1 - Counter Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes
                    
                     array(
                            'heading'       => esc_html__( 'Counter Title', 'anada' ),
                            'group' => 'General',
                            'type'          => 'textfield',
                            'param_name'    => 'c_title',
                            'admin_label'   => true,
                            'group' => 'General',
                        ),

                     array(
                            'heading'       => esc_html__( 'Counter Number', 'anada' ),
                            'group' => 'General',
                            'type'          => 'textfield',
                            'param_name'    => 'c_num',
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
                        'c_title' => '',
                        'c_num' => '',
                    ),
                    $atts
                )
            );        

        // Fill $html var with data
        $html = '<div class="col-lg-3 col-md-6 item">
                    <div class="fun-fact">
                        <div class="timer" data-to="'. $c_num. '" data-speed="5000">'. $c_num .'</div>
                        <span class="medium">'. $c_title .'</span>
                    </div>
                </div>';   
            
        return $html;

        }

    }

}
new counter_section;