<?php

/**
* Adds new shortcode "home1-feature1-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'feature1_section' ) ) {

    class feature1_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-feature1-section-shortcode', array( 'feature1_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-feature1-section-shortcode', array( 'feature1_section', 'map' ) );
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
                'name'        => esc_html__( 'Feature1 Section', 'anada' ),
                'description' => esc_html__( 'Home1 - Feature Section1', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Feature Image', 'anada' ),
                        'param_name' => 'icon_img',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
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
                        'icon_img' => 'icon_img',
                        'title'   => '',
                        'des'   => '',
                        'button_t'   => '',
                        'button_link'   => '',
                        'button_icon'   => '',
                    ),
                    $atts
                )
            );

            $icon_i = wp_get_attachment_image_src( $icon_img, "full");

        // Fill $html var with data
        $html = '<!-- Single Item -->
                <div class="single-item col-lg-4 col-md-6">
                    <div class="item">
                        <img src="' . $icon_i[0] . '" alt="Thumb">
                        <h4>' . $title . '</h4>
                        <p>
                            ' . $des . '
                        </p>';
                        if (empty($button_t)) {}
            else {
            $html .= '<div class="button">
                            <a class="btn-standard" href="' . $button_link . '"><i class="' . $button_icon . '"></i> ' . $button_t . '</a>
                        </div>';}
                   $html .= '</div>
                </div>
                <!-- Single Item -->'; 

        return $html;

        }

    }

}
new feature1_section;