<?php

/**
* Adds new shortcode "home9-service-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home9_service_section' ) ) {

    class home9_service_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home9-service-section-shortcode', array( 'home9_service_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home9-service-section-shortcode', array( 'home9_service_section', 'map' ) );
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
                'name'        => esc_html__( 'Home9 Service Section', 'anada' ),
                'description' => esc_html__( 'Home9 - Service Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-9', 'anada'),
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
                            'group' => 'General',
                            'admin_label' => true,
                            'type'          => 'textfield',
                            'param_name'    => 'title',
                            'group' => 'General',
                        ),

                        array(
                            'heading'       => esc_html__( 'Description', 'anada' ),
                            'group' => 'General',
                            'type'          => 'textarea',
                            'param_name'    => 'des',
                            'group' => 'General',
                        ),

                        array(
                            'heading'       => esc_html__( 'Link', 'anada' ),
                            'value'       => esc_html__( 'https://creativedigital.tech/anada/services-single/', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'link1',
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
                        'icon'   => '',
                        'title'   => '',
                        'des'   => '',
                        'link1'   => 'https://creativedigital.tech/anada/services-single/',
                    ),
                    $atts
                )
            );

        // Fill $html var with data
        $html = '<!-- Single Item -->
                <div class="single-item col-lg-3 col-md-6">
                    <div class="item wow fadeInUp" data-wow-delay="400ms">
                        <i class="'. $icon .'"></i>
                        <h4><a href="'. $link1 .'">'. $title .'</a></h4>
                        <p>
                           '. $des .'
                        </p>
                    </div>
                </div>
                <!-- Single Item -->'; 

        return $html;

        }

    }

}

new home9_service_section;