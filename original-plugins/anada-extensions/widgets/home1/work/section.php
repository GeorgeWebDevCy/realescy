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


if ( ! class_exists( 'work_section' ) ) {

    class work_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-work-section-shortcode', array( 'work_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-work-section-shortcode', array( 'work_section', 'map' ) );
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
                'name'        => esc_html__( 'Work Section', 'anada' ),
                'description' => esc_html__( 'Home1 - Work Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Icon Class', 'anada' ),
                        'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                        'param_name' => 'icon',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Icon',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'class' => 'title-class',
                        'heading' => esc_html__( 'Work Process Number', 'anada' ),
                        'param_name' => 'num',
                        'admin_label' => true,
                        'weight' => 0,
                        'group' => 'Icon',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'class' => 'title-class',
                        'heading' => esc_html__( 'Heading', 'anada' ),
                        'param_name' => 'heading',
                        'admin_label' => true,
                        'weight' => 0,
                        'group' => 'Work Details',
                    ),

                    array(
                        'type' => 'textarea',
                        'holder' => 'h1',
                        'class' => 'title-class',
                        'heading' => esc_html__( 'Description', 'anada' ),
                        'param_name' => 'des',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Work Details',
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
                        'num' => '',
                        'heading' => '',
                        'des' => '',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<!-- Single Item -->
                <div class="col-lg-4 single-item">
                    <div class="item">
                        <div class="icon">
                            <i class="'. $icon .'"></i>
                            <span>'. $num .'</span>
                        </div>
                        <div class="info">
                            <h4>'. $heading .'</h4>
                            <p>
                                '. $des .'
                            </p>
                        </div>
                    </div>
                </div>
                <!-- End Single Item -->';   
            
        return $html;

        }

    }

}
new work_section;