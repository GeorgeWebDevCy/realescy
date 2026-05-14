<?php

/**
* Adds new shortcode "case-case1-category-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'case1_category_section' ) ) {

    class case1_category_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'case-case1-category-shortcode', array( 'case1_category_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'case-case1-category-shortcode', array( 'case1_category_section', 'map' ) );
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
                'name'        => esc_html__( 'Case1 Category Section', 'anada' ),
                'description' => esc_html__( 'Category Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Case', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                                
                        array(
                            'heading'       => esc_html__( 'Category Name', 'anada' ),
                            'admin_label' => true,
                            'type'          => 'textfield',
                            'param_name'    => 'title',
                            'group' => 'General',
                        ),

                        array(
                            'heading'       => esc_html__( 'Category Id', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'id',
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
                        'id'   => '',
                    ),
                    $atts
                )
            );

        // Fill $html var with data
        $html = '<button data-filter=".'. $id .'">'. $title .'</button>'; 

        return $html;

        }

    }

}
new case1_category_section;