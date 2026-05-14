<?php

/**
* Adds new shortcode "case-case2-category-section-end-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'case2_category_section_end' ) ) {

    class case2_category_section_end {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'case-case2-category-section-end-shortcode', array( 'case2_category_section_end', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'case-case2-category-section-end-shortcode', array( 'case2_category_section_end', 'map' ) );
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
                'name'        => esc_html__( 'Case 2 Category Section End', 'anada' ),
                'description' => esc_html__( 'Pages - case2 Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Case', 'anada'),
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
                            <!-- End Mixitup Nav-->

                            <div class="magnific-mix-gallery masonary">
                                <div id="portfolio-grid" class="gallery-items projects-items colums-2">'; 
            
        return $html;

        }

    }

}
new case2_category_section_end;
