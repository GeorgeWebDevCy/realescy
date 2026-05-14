<?php

/**
* Adds new shortcode "home1-about-section-tabs-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'about_section_tabs' ) ) {

    class about_section_tabs {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-about-section-tabs-shortcode', array( 'about_section_tabs', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-about-section-tabs-shortcode', array( 'about_section_tabs', 'map' ) );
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
                'name'        => esc_html__( 'About Section Tabs', 'anada' ),
                'description' => esc_html__( 'Home1 - About Section Tabs', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'heading'       => esc_html__( 'Tab Active Class', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'active',
                        'value'         => esc_html__('','anada' ),
                        'group' => 'General',

                    ),

                    array(
                        'heading'       => esc_html__( 'Tab Content Id', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'about_id',
                        'value'         => esc_html__('tab1','anada' ),
                        'group' => 'General',

                    ),

                    array(
                        'heading'       => esc_html__( 'Heading', 'anada' ),
                        'type'          => 'textfield',
                        'admin_label' => true,
                        'param_name'    => 'about_tab_heading',
                        'value'         => esc_html__('Research & Solution','anada' ),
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
                        'about_id' => 'tab1',
                        'about_tab_heading' => 'Research & Solution',
                        'active' => '',
                    ),
                    $atts
                )
            );        

        // Fill $html var with data
        $html = '<li class="nav-item">
                                    <a href="" data-target="#'. $about_id .'" data-toggle="tab" class="'. $active .'">'. $about_tab_heading .'</a>
                                </li>';   
            
        return $html;

        }

    }

}
new about_section_tabs;