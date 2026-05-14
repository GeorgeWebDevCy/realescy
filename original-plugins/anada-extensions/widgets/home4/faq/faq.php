<?php

/**
* Adds new shortcode "home4-faq-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home4_faq_section' ) ) {

    class home4_faq_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home4-faq-section-shortcode', array( 'home4_faq_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home4-faq-section-shortcode', array( 'home4_faq_section', 'map' ) );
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
                'name'        => esc_html__( 'Home4 Faq Section', 'anada' ),
                'description' => esc_html__( 'Home4 - Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-4', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                            'heading'       => esc_html__( 'Id', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'id',
                            'group' => 'General',
                        ),

                    array(
                            'heading'       => esc_html__( 'Class', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'class',
                            'group' => 'General',
                        ),

                    array(
                            'heading'       => esc_html__( 'Title', 'anada' ),
                            'holder' => 'h1',
                            'type'          => 'textfield',
                            'param_name'    => 'title',
                            'group' => 'General',
                        ),

                    array(
                            'heading'       => esc_html__( 'Description', 'anada' ),
                            'holder' => 'p',
                            'type'          => 'textarea',
                            'param_name'    => 'des',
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
                        'id' => '',
                        'title' => '',
                        'des' => '',
                        'class' => '',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<div class="card">
                                <div class="card-header" id="headingOne">
                                    <h4 class="mb-0" data-toggle="collapse" data-target="#'. $id .'" aria-expanded="true" aria-controls="collapseOne">
                                          '. $title .'
                                    </h4>
                                </div>

                                <div id="'. $id .'" class="'. $class .'" aria-labelledby="headingOne" data-parent="#accordionExample">
                                    <div class="card-body">
                                        <p>
                                            '. $des .'
                                        </p>
                                    </div>
                                </div>
                            </div>'; 
            
        return $html;

        }

    }

}
new home4_faq_section;