<?php

/**
* Adds new shortcode "home1-feature-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'feature_section' ) ) {

    class feature_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-feature-section-shortcode', array( 'feature_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-feature-section-shortcode', array( 'feature_section', 'map' ) );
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
                'name'        => esc_html__( 'Feature Section', 'anada' ),
                'description' => esc_html__( 'Home1 - Feature Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                                    'heading'       => esc_html__( 'Icon Class', 'anada' ),
                                    'group' => 'General',
                                    'type'          => 'textfield',
                                    'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                                    'param_name'    => 'f_icon',
                                    'admin_label'   => false,
                                    'value'         => esc_html__('flaticon-target','anada' ),
                                    'group' => 'General',
                                ),
                                
                                array(
                                    'heading'       => esc_html__( 'Title', 'anada' ),
                                    'group' => 'General',
                                    'admin_label' => true,
                                    'type'          => 'textfield',
                                    'param_name'    => 'f_title',
                                    'value'         => esc_html__('Traget your audience','anada' ),
                                    'group' => 'General',
                                ),

                                array(
                                    'heading'       => esc_html__( 'Description', 'anada' ),
                                    'group' => 'General',
                                    'type'          => 'textarea',
                                    'param_name'    => 'f_des',
                                    'value'         => esc_html__('Especially of dissimilar up attachment themselves by interested boisterous. Linen mrs seems men table. Jennings dashwood to quitting marriage bachelor in. On as conviction in of appearance apartments boisterous.','anada' ),
                                    'group' => 'General',
                                ),

                                array(
                                    'heading'       => esc_html__( 'Button Text', 'anada' ),
                                    'type'          => 'textfield',
                                    'param_name'    => 'f_buttont',
                                    'value'         => esc_html__('Get Started ','anada' ),
                                    'group' => 'Button',

                                ),

                                array(
                                    'heading'       => esc_html__( 'Button Link', 'anada' ),
                                    'type'          => 'textfield',
                                    'param_name'    => 'f_buttonl',
                                    'value'         => esc_html__('#','anada' ),
                                    'group' => 'Button',
                                ),

                                array(
                                    'heading'       => esc_html__( 'Button Icon Class', 'anada' ),
                                    'type'          => 'textfield',
                                    'param_name'    => 'f_buttoni',
                                    'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                                    'value'         => esc_html__('fas fa-angle-right','anada' ),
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
                        'f_icon' => 'flaticon-target',
                        'f_title'   => 'Traget your audience',
                        'f_des'   => 'Especially of dissimilar up attachment themselves by interested boisterous. Linen mrs seems men table. Jennings dashwood to quitting marriage bachelor in. On as conviction in of appearance apartments boisterous.',
                        'f_buttont'   => 'Get Started ',
                        'f_buttonl'   => '#',
                        'f_buttoni'   => 'fas fa-angle-right',
                    ),
                    $atts
                )
            );

        // Fill $html var with data
        $html = '<!-- Single Item -->
                        <div class="item">
                            <div class="icon">
                                <i class="'. $f_icon .'"></i>
                            </div>
                            <h3>'. $f_title .'</h3>
                            <p>'. $f_des .'</p>';
                            if (empty($f_buttont)) {}
            else { $html .='<div class="bottom">
                                <a class="btn-simple" href="'. $f_buttonl .'"><i class="'. $f_buttoni .'"></i> '. $f_buttont .'</a>
                            </div>'; }

                        $html .= '</div>
                        <!-- End Single Item -->';

        return $html;

        }

    }

}
new feature_section;