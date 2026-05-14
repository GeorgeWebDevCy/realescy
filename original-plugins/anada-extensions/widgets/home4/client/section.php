<?php

/**
* Adds new shortcode "home4-client-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home4_client_section' ) ) {

    class home4_client_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home4-client-section-shortcode', array( 'home4_client_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home4-client-section-shortcode', array( 'home4_client_section', 'map' ) );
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
                'name'        => esc_html__( 'Home4 Client Section', 'anada' ),
                'description' => esc_html__( 'Home4 - Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-4', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Company Image', 'anada' ),
                        'param_name' => 'img',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),


                    array(
                            'heading'       => esc_html__( 'Link', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'link',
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
                        'link' => '',
                        'img' => 'img',
                    ),
                    $atts
                )
            );
        
        $img_url = wp_get_attachment_image_src( $img, "full");

        // Fill $html var with data
        $html = ' <div class="item">
                                <a href="'. $link .'"><img src="'. $img_url[0] .'" alt="Thumb"></a>
                            </div>'; 
            
        return $html;

        }

    }

}
new home4_client_section;