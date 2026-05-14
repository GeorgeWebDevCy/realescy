
<?php

/**
* Adds new shortcode "home1-feature-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'testimonial_section' ) ) {

    class testimonial_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-testimonial-section-shortcode', array( 'testimonial_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-testimonial-section-shortcode', array( 'testimonial_section', 'map' ) );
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
                'name'        => esc_html__( 'Testimonial Section', 'anada' ),
                'description' => esc_html__( 'Home1 - Testimonial Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'Class', 'anada' ),
                        'param_name' => 'class',
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Name', 'anada' ),
                        'param_name' => 'name',
                        'weight' => 0,
                        'group' => 'General',
                    ),
                    
                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Name Link', 'anada' ),
                        'value' => esc_html__( '#', 'anada' ),
                        'param_name' => 'name_link',
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Role', 'anada' ),
                        'param_name' => 'role',
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textarea',
                        'holder' => 'p',
                        'class' => 'title-class',
                        'heading' => esc_html__( 'Message', 'anada' ),
                        'param_name' => 'des',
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
                        'class' => '',
                        'name' => '',
                        'role' => '',
                        'des' => '',
                        'name_link' => '#',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<div class="'. $class .'">
                    <i class="ti-quote-left"></i>
                    <p>
                        '. $des .'
                    </p>
                    <h4><a href="'. $name_link .'">'. $name .'</a></h4>
                    <span>'. $role .'</span>
                                </div>';   
            
        return $html;

        }

    }

}
new testimonial_section;