<?php

/**
* Adds new shortcode "home4-hero-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home4_hero_section' ) ) {

    class home4_hero_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home4-hero-section-shortcode', array( 'home4_hero_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home4-hero-section-shortcode', array( 'home4_hero_section', 'map' ) );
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
                'name'        => esc_html__( 'Hero Section', 'anada' ),
                'description' => esc_html__( 'Home4 - Hero Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-4', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes
                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Hero Image', 'anada' ),
                        'param_name' => 'heroimg',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Background Image', 'anada' ),
                        'param_name' => 'bg',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'class' => 'title-class',
                        'heading' => esc_html__( 'Heading', 'anada' ),
                        'param_name' => 'heading',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Sub Heading', 'anada' ),
                        'param_name' => 'sub',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textarea',
                        'holder' => 'p',
                        'class' => 'sub-title-class',
                        'heading' => esc_html__( 'Description', 'anada' ),
                        'param_name' => 'des',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Text', 'anada' ),
                        'param_name' => 'button_text',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Link', 'anada' ),
                        'param_name' => 'button_link',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Icon Class', 'anada' ),
                        'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                        'param_name' => 'button_icon',
                        'admin_label' => false,
                        'weight' => 0,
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
                        'heroimg' => 'heroimg',
                        'bg' => 'bg',
                        'heading'   => '',
                        'sub'   => '',
                        'des'   => '',
                        'button_text'   => '',
                        'button_link'   => '',
                        'button_icon'   => '',
                    ),
                    $atts
                )
            );

        $img_url = wp_get_attachment_image_src( $heroimg, "full");
        $img_url1 = wp_get_attachment_image_src( $bg, "full");
        

        // Fill $html var with data
        $html = '<!-- Start Banner 
    ============================================= -->
    <div class="banner-area text-combo multi-heading bottom-shape top-pad-90 top-pad-35-mobile gradient-bg text-light">
        <div class="item">
            <div class="box-table">
                <div class="box-cell">
                    <div class="container">
                        <div class="row">
                            <div class="double-items">
                                <div class="col-lg-7 info">
                                    <h2 class="wow fadeInDown" data-wow-duration="1s">'. $heading .' <span>'. $sub .'</span></h2>
                                    <p class="wow fadeInLeft" data-wow-duration="1.5s">
                                        '. $des .'
                                    </p>';
            if (empty($button_text)) {}
            else {
                $html .= '<a class="btn circle btn-md btn-transparent border inc-icon wow fadeInUp" data-wow-duration="1.8s" href="'. $button_link .'">'. $button_text .' <i class="'. $button_icon .'"></i></a>';
            }
                            $html .= '</div>
                                <div class="col-lg-5 thumb wow fadeInDown" data-wow-duration="1s">
                                    <img src="'. $img_url[0] .'" alt="Thumb">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="wavesshape">
                        <img src="'. $img_url1[0] .'" alt="Shape">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End Banner -->';

        return $html;

        }

    }

}
new home4_hero_section;