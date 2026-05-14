<?php

/**
* Adds new shortcode "home1-skill-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'skill_section_start' ) ) {

    class skill_section_start {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-skill-section-start-shortcode', array( 'skill_section_start', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-skill-section-start-shortcode', array( 'skill_section_start', 'map' ) );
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
                'name'        => esc_html__( 'Skill Section Start', 'anada' ),
                'description' => esc_html__( 'Home1 - Skill Section Start', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'Class', 'anada' ),
                        'param_name' => 'class',
                        'admin_label' => false,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Title', 'anada' ),
                        'param_name' => 'title',
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Sub Title', 'anada' ),
                        'param_name' => 'sub',
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textarea',
                        'heading' => esc_html__( 'Description', 'anada' ),
                        'param_name' => 'des',
                        'admin_label' => false,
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
                        'class' => '',
                        'title'   => '',
                        'sub'   => '',
                        'des'   => '',
                    ),
                    $atts
                )
            );        

        // Fill $html var with data
        $html = '<!-- Start Skill Area
============================================= -->
<div class="' . $class . '">
    <div class="container">
        <div class="skill-items">
            <div class="row">
                <div class="col-lg-6 info">
                    <h2>' . $title . '</h2>
                    <h3>' . $sub . '</h3>
                    <p>
                        ' . $des . '
                    </p>
                    <div class="skill-items">';

        return $html;

        }

    }

}
new skill_section_start;