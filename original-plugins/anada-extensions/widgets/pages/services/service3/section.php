<?php

/**
* Adds new shortcode "service-service3-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'service3_section' ) ) {

    class service3_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'service-service3-section-shortcode', array( 'service3_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'service-service3-section-shortcode', array( 'service3_section', 'map' ) );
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
                'name'        => esc_html__( 'Service3 Section', 'anada' ),
                'description' => esc_html__( 'Service - Section3', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Service', 'anada'),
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

                        array(
                            'heading'       => esc_html__( 'Button Text', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'button_t',
                            'value'         => esc_html__('Get Started ','anada' ),
                            'group' => 'Button',

                        ),

                        array(
                            'heading'       => esc_html__( 'Button Link', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'button_link',
                            'group' => 'Button',
                        ),

                        array(
                            'heading'       => esc_html__( 'Button Icon Class', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'button_icon',
                            'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                            'group' => 'Button', 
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
                        'button_t'   => '',
                        'button_link'   => '',
                        'button_icon'   => '',
                    ),
                    $atts
                )
            );

        // Fill $html var with data
        $html = '<!-- Single Item -->
                        <div class="item">
                            <h4>' . $title . '</h4>
                            <i class="'. $icon .'"></i>
                            <p>
                                ' . $des . '
                            </p>';
        if (empty($button_t)) {}
            else {
        $html .= '<div class="button">
                                <a class="btn-standard" href="' . $button_link . '"><i class="' . $button_icon . '"></i> ' . $button_t . '</a>
                            </div>';
    }
                    $html .= '</div>
                        <!-- Single Item -->
                '; 

        return $html;

        }

    }

}
new service3_section;