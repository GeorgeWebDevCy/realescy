<?php

/**
* Adds new shortcode "service-single-sidebar-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'service_single_sidebar_section_start' ) ) {

    class service_single_sidebar_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'service-single-sidebar-section-start-shortcode', array( 'service_single_sidebar_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'service-single-sidebar-section-start-shortcode', array( 'service_single_sidebar_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Service Single Sidebar Section Start', 'anada' ),
                'description' => esc_html__( 'Pages - Service Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Service', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                            'heading'       => esc_html__( 'Title', 'anada' ),
                            'type'          => 'textfield',
                            'holder' => 'h1',
                            'param_name'    => 'title',
                            'group' => 'General',
                        ),

                    array(
                            'heading'       => esc_html__( 'Description', 'anada' ),
                            'type'          => 'textarea',
                            'param_name'    => 'des',
                            'group' => 'General',
                        ),

                    array(
                            'heading'       => esc_html__( 'Button Icon Class', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'button_icon',
                            'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                            'group' => 'Button', 
                        ),

                    array(
                            'heading'       => esc_html__( 'Button Text', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'button_text',
                            'value'         => esc_html__('Get Started ','anada' ),
                            'group' => 'Button',

                        ),

                        array(
                            'heading'       => esc_html__( 'Button Link', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'button_link',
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
                        'des' => '',
                        'button_text' => '',
                        'button_link' => '',
                        'button_icon' => '',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<!-- Services Sidebar -->
<div class="col-lg-4 services-sidebar">
    <aside>
        <!-- Sidebar Single -->
        <div class="sidebar-item">
            <h4 class="sidebar-title">'. $title .'</h4>
            <p>
                '. $des .'
            </p>';
        if (empty($button_text)) {}
            else {
        $html .= '
            <a class="btn-simple" href="'. $button_link .'"><i class="'. $button_icon .'"></i> '. $button_text .'</a>'; }
        $html .= '</div>
        <!-- Sidebar Single -->'; 
            
        return $html;

        }

    }

}
new service_single_sidebar_section_start;