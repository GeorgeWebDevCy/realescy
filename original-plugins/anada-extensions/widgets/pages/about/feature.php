<?php

/**
* Adds new shortcode "about-feature-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'about_feature_section' ) ) {

    class about_feature_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'about-feature-section-shortcode', array( 'about_feature_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'about-feature-section-shortcode', array( 'about_feature_section', 'map' ) );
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
                'name'        => esc_html__( 'About Feature Section', 'anada' ),
                'description' => esc_html__( 'About Us - About Feature Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Pages', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Icon Class', 'anada' ),
                        'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                        'param_name' => 'icon',
                        'admin_label' => false,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Heading', 'anada' ),
                        'param_name' => 'title',
                        'admin_label' => false,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'p',
                        'heading' => esc_html__( 'List One', 'anada' ),
                        'param_name' => 'l1',
                        'admin_label' => false,
                        'group' => 'List',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'p',
                        'heading' => esc_html__( 'List Two', 'anada' ),
                        'param_name' => 'l2',
                        'admin_label' => false,
                        'group' => 'List',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'p',
                        'heading' => esc_html__( 'List Three', 'anada' ),
                        'param_name' => 'l3',
                        'admin_label' => false,
                        'group' => 'List',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'p',
                        'heading' => esc_html__( 'List Four', 'anada' ),
                        'param_name' => 'l4',
                        'admin_label' => false,
                        'group' => 'List',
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
                        'icon'   => '',
                        'title'   => '',
                        'l1'   => '',
                        'l2'   => '',
                        'l3'   => '',
                        'l4'   => '',
                    ),
                    $atts
                )
            );        

        // Fill $html var with data
        $html = '<!-- Single Item -->
                <div class="single-item col-lg-4">
                    <div class="item wow fadeInUp" data-wow-delay="400ms">
                        <i class="'. $icon .'"></i>
                        <h4>'. $title .'</h4>
                        <ul>
                            <li>'. $l1 .'</li>
                            <li>'. $l2 .'</li>
                            <li>'. $l3 .'</li>
                            <li>'. $l4 .'</li>
                        </ul>
                    </div>
                </div>
                <!-- Single Item -->';

                return $html;

        }

    }

}
new about_feature_section;