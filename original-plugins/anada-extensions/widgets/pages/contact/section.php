<?php

/**
* Adds new shortcode "contact-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'contact_section' ) ) {

    class contact_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'contact-section-shortcode', array( 'contact_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'contact-section-shortcode', array( 'contact_section', 'map' ) );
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
                'name'        => esc_html__( 'Contact Section', 'anada' ),
                'description' => esc_html__( 'Contact - Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Pages', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                            'heading'       => esc_html__( 'Icon Class', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'icon',
                            'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                            'group' => 'General', 
                        ),
                                
                        array(
                            'heading'       => esc_html__( 'Title', 'anada' ),
                            'admin_label' => true,
                            'type'          => 'textfield',
                            'param_name'    => 'title',
                            'group' => 'General',
                        ),

                        array(
                            'heading'       => esc_html__( 'Description', 'anada' ),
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
                        'icon' => '',
                        'title'   => '',
                        'des'   => '',
                    ),
                    $atts
                )
            );

        // Fill $html var with data
        $html = '<!-- Single Item -->
                            <div class="item">
                                <div class="icon">
                                    <i class="'. $icon .'"></i>
                                </div>
                                <div class="info">
                                    <h5>'. $title .'</h5>
                                    <p>
                                        '. $des .'
                                    </p>
                                </div>
                            </div>
                            <!-- End Single Item -->';
        return $html;

        }

    }

}
new contact_section;