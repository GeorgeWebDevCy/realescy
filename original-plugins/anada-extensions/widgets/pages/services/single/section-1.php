<?php

/**
* Adds new shortcode "service-single-section1-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'service_single_section1' ) ) {

    class service_single_section1 {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'service-single-section1-shortcode', array( 'service_single_section1', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'service-single-section1-shortcode', array( 'service_single_section1', 'map' ) );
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
                'name'        => esc_html__( 'Service Single', 'anada' ),
                'description' => esc_html__( 'Pages - Service Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Service', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                            'heading'       => esc_html__( 'Title', 'anada' ),
                            'holder' => 'h1',
                            'type'          => 'textfield',
                            'param_name'    => 'title',
                            'group' => 'General',
                        ),


                    array(
                            'heading'       => esc_html__( 'List', 'anada' ),
                            'holder' => 'p',
                            'type'          => 'textarea',
                            'param_name'    => 'list',
                            'group' => 'General',
                        ),

                    array(
                            'heading'       => esc_html__( 'Description', 'anada' ),
                            'type'          => 'textarea',
                            'param_name'    => 'des',
                            'group' => 'General',
                        ),

                    array(
                            'heading'       => esc_html__( 'Button Text', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'bt_t',
                            'value'         => esc_html__('Get Started ','anada' ),
                            'group' => 'Button',

                        ),

                        array(
                            'heading'       => esc_html__( 'Button Link', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'bt_l',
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
                        'title' => '',
                        'list' => '',
                        'des' => '',
                        'bt_t' => '',
                        'bt_l' => '',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<h2>'. $title .'</h2>
        <p>'. $list .'</p>';
        if (empty($bt_t)) {}
            else {
        $html .= '<a class="btn circle btn-md btn-gradient" href="'. $bt_l .'">'. $bt_t .'</a>'; }
      $html .= '</div>
                        <div class="col-lg-6">
                            <p>
                               '. $des .' 
                            </p>
                        </div>
                        </div>'; 
            
        return $html;

        }

    }

}
new service_single_section1;