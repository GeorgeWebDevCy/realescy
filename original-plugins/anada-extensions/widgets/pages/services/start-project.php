<?php

/**
* Adds new shortcode "service-service1-project-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'service_project_section' ) ) {

    class service_project_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'service-service1-project-section-shortcode', array( 'service_project_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'service-service1-project-section-shortcode', array( 'service_project_section', 'map' ) );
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
                'name'        => esc_html__( 'Project Section', 'anada' ),
                'description' => esc_html__( 'Service1 - Project Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Service', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type'       => 'attach_image',
                        'heading' => esc_html__( 'Backgroud Image', 'anada' ),
                        'param_name' => 'img1',
                        'group' => 'General',
                    ),

                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Image', 'anada' ),
                        'param_name' => 'img2',
                        'group' => 'General',
                    ),
                                
                        array(
                            'heading'       => esc_html__( 'Title', 'anada' ),
                            'group' => 'General',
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
                        'img1' => 'img1',
                        'img2' => 'img2',
                        'title'   => '',
                        'des'   => '',
                        'button_t'   => '',
                        'button_link'   => '',
                        'button_icon'   => '',
                    ),
                    $atts
                )
            );

            $image1 = wp_get_attachment_image_src( $img1, "full");
            $image2 = wp_get_attachment_image_src( $img2, "full");

        // Fill $html var with data
        $html = '<!-- Start Start With Us Area
    ============================================= -->
    <div class="start-us-area overflow-hidden bg-gradient text-light default-padding">
        <!-- Fixed BG -->
        <div class="fixed-bg" style="background-image: url('. $image1[0] .');"></div>
        <!-- Fixed BG -->
        <div class="container">
            <div class="row align-center">
                <div class="col-lg-7">
                    <div class="info wow fadeInLeft">
                        <h2>'. $title .'</h2>
                        <p>
                            '. $des .'
                        </p>';
        if (empty($button_t)) {}
        else {
            $html .= '<a class="btn-standard md" href="#"><i class="fas fa-angle-right"></i> Read More</a>';
            }
        $html .= '</div>
                </div>
                <div class="col-lg-5">
                    <div class="thumb wow fadeInUp" data-wow-delay="400ms">
                        <img src="'. $image2[0] .'" alt="Thumb">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End Start With Us Area -->'; 

        return $html;

        }

    }

}
new service_project_section;