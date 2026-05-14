<?php

/**
* Adds new shortcode "contact-form-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'contact_form_start' ) ) {

    class contact_form_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'contact-form-start-shortcode', array( 'contact_form_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'contact-form-start-shortcode', array( 'contact_form_start', 'map' ) );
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
                'name'        => esc_html__( 'Contact Form Start ', 'anada' ),
                'description' => esc_html__( 'Contact - Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Pages', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(
                                
                        array(
                            'heading'       => esc_html__( 'Title', 'anada' ),
                            'admin_label' => true,
                            'type'          => 'textfield',
                            'param_name'    => 'title',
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
                    ),
                    $atts
                )
            );

        // Fill $html var with data
        $html = '<div class="col-lg-8 right-item">
                        <h2>'. $title .'</h2>';
        return $html;

        }

    }

}
new contact_form_start;