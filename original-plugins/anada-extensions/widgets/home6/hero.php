<?php

/**
* Adds new shortcode "home6-hero-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home6_hero_section' ) ) {

    class home6_hero_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home6-hero-section-shortcode', array( 'home6_hero_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home6-hero-section-shortcode', array( 'home6_hero_section', 'map' ) );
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
                'description' => esc_html__( 'Home6 - Hero Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-6', 'anada'),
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
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'class' => 'title-class',
                        'heading' => esc_html__( 'Heading', 'anada' ),
                        'param_name' => 'heading',
                        'value' => esc_html__( '<span>Applying Data Science</span> And Techniques with Systems', 'anada' ),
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
                        'value' => esc_html__( 'Contented continued any happiness instantly objection yet her allowance. Use correct day new brought tedious. Kept easy or sons my it done.', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Text', 'anada' ),
                        'param_name' => 'button_text',
                        'value' => esc_html__( 'Get Started ', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Link', 'anada' ),
                        'param_name' => 'button_link',
                        'value' => esc_html__( '#', 'anada' ),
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
                        'value' => esc_html__( 'fas fa-plus', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
                    ),


                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Link 1', 'anada' ),
                        'param_name' => 'button_link1',
                        'value' => esc_html__( '#', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Button Icon Class 1', 'anada' ),
                        'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                        'param_name' => 'button_icon1',
                        'value' => esc_html__( 'fas fa-plus', 'anada' ),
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
                        'heading'   => '<span>Applying Data Science</span> And Techniques with Systems',
                        'des'   => 'Contented continued any happiness instantly objection yet her allowance. Use correct day new brought tedious. Kept easy or sons my it done.',
                        'button_text'   => 'Get Started ',
                        'button_link'   => '#',
                        'button_icon'   => 'fas fa-plus',
                        'button_link1'   => '#',
                        'button_icon1'   => 'fas fa-plus',
                    ),
                    $atts
                )
            );

        $img_url = wp_get_attachment_image_src( $heroimg, "full");
        

        // Fill $html var with data
        $html = '
<!-- Start Banner 
    ============================================= -->
    <div class="banner-area btn-video shape-right top-pad-50 bg-gray text-combo">
        <div class="item">
            <div class="box-table">
                <div class="box-cell">
                    <div class="container">
                        <div class="row">
                            <div class="double-items">
                                <div class="col-lg-7 info">
                                    <h2 class="wow fadeInDown" data-wow-duration="1s">'. $heading .'</h2>
                                    <p class="wow fadeInUp" data-wow-duration="1.5s">
                                        '. $des .'
                                    </p>';
                                    if (empty($button_text)) {}
            else {
                $html .= '<div class="button wow fadeInLeft" data-wow-duration="1.7s">
                                        <a class="btn-simple md light" href="'. $button_link .'"><i class="'. $button_icon .'"></i> '. $button_text .'</a>
                                        <a href="'. $button_link1 .'" class="popup-youtube theme video-play-button inline item-center relative">
                                            <i class="'. $button_icon1 .'"></i>
                                        </a>
                                    </div>';
            }
                $html .= '</div>
                                <div class="col-lg-5 thumb max-right wow fadeInDown" data-wow-duration="1s">
                                    <img class="shape-animated" src="'. $img_url[0] .'" alt="Thumb">
                                </div>
                            </div>
                        </div>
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
new home6_hero_section;