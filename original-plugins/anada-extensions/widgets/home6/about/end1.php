<?php

/**
* Adds new shortcode "home6-about1-section-end-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home6_about1_section_start_end' ) ) {

    class home6_about1_section_start_end {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home6-about1-section-end-shortcode', array( 'home6_about1_section_start_end', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home6-about1-section-end-shortcode', array( 'home6_about1_section_start_end', 'map' ) );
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
                'name'        => esc_html__( 'Service Section End', 'anada' ),
                'description' => esc_html__( 'Home6 - About Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-6', 'anada'),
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
        $html = '</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End Services List -->';

        return $html;

        }

    }

}
new home6_about1_section_start_end;