<?php

/**
* Adds new shortcode "home1-skill-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'skill_section' ) ) {

    class skill_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-skill-section-shortcode', array( 'skill_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-skill-section-shortcode', array( 'skill_section', 'map' ) );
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
                'name'        => esc_html__( 'Skill Section', 'anada' ),
                'description' => esc_html__( 'Home1 - Skill Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Title', 'anada' ),
                        'param_name' => 'title',
                        'admin_label' => true,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Percentage', 'anada' ),
                        'param_name' => 'percentage',
                        'admin_label' => true,
                        'weight' => 0,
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
                        'percentage'   => '',
                    ),
                    $atts
                )
            );        

        // Fill $html var with data
        $html = '<div class="progress-box">
                                <h5>'. $title .'<span class="float-right">'. $percentage .'%</span></h5>
                                <div class="progress">
                                    <div class="progress-bar" role="progressbar" data-width="'. $percentage .'"></div>
                                </div>
                            </div>';

        return $html;

        }

    }

}
new skill_section;