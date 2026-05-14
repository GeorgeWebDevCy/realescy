<?php

/**
* Adds new shortcode "home2-about-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home2_about_section' ) ) {

    class home2_about_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home2-about-section-shortcode', array( 'home2_about_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home2-about-section-shortcode', array( 'home2_about_section', 'map' ) );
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
                'name'        => esc_html__( 'About Section', 'anada' ),
                'description' => esc_html__( 'Home2 - About Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-2', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'Class', 'anada' ),
                        'value' => esc_html__( 'about-area overflow-hidden', 'anada' ),
                        'param_name' => 'class',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    // Hero Attributes
                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Image', 'anada' ),
                        'param_name' => 'heroimg',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Heading', 'anada' ),
                        'param_name' => 'heading',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Title', 'anada' ),
                        'param_name' => 'title',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textarea',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Description', 'anada' ),
                        'param_name' => 'des',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'List One Title', 'anada' ),
                        'param_name' => 'l1t',
                        'admin_label' => true,
                        'weight' => 0,
                        'group' => 'List',
                    ),

                    array(
                        'type' => 'textarea',
                        'heading' => esc_html__( 'List One Info', 'anada' ),
                        'param_name' => 'l1i',
                        'weight' => 0,
                        'group' => 'List',
                    ),

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'List Two Title', 'anada' ),
                        'param_name' => 'l2t',
                        'admin_label' => true,
                        'weight' => 0,
                        'group' => 'List',
                    ),

                    array(
                        'type' => 'textarea',
                        'heading' => esc_html__( 'List Two Info', 'anada' ),
                        'param_name' => 'l2i',
                        'weight' => 0,
                        'group' => 'List',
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
                        'class' => 'about-area overflow-hidden',
                        'title'   => '',
                        'heading'   => '',
                        'des'   => '',
                        'l1t'   => '',
                        'l1i'   => '',
                        'l2t'   => '',
                        'l2i'   => '',
                        'button_text'   => '',
                        'button_link'   => '',
                    ),
                    $atts
                )
            );

        $img_url = wp_get_attachment_image_src( $heroimg, "full");

        // Fill $html var with data
        $html = ' <!-- Star About Area
    ============================================= -->
    <div class="' .$class.'">
        <div class="container">
            <div class="items-box">
                <div class="row">
                    <div class="col-lg-6 thumb">
                        <img src="'. $img_url[0] .'" alt="Thumb">
                    </div>
                    <div class="col-lg-6 info">
                       <h5>'. $heading .'</h5> 
                       <h2>'. $title .'</h2>
                       <p>
                           '. $des .'
                       </p>
                       <ul>
                           <li>
                               <h5>'. $l1t .'</h5>
                               <p>
                                  '. $l1i .'
                               </p>
                           </li>
                           <li>
                               <h5>'. $l2t .'</h5>
                               <p>
                                  '. $l2i .'
                               </p>
                           </li>
                       </ul>';
                if (empty($button_text)) {}
            else {
                       $html .='
                       <a class="btn circle btn-md btn-gradient icon-left" href="'. $button_link.'">'. $button_text .'</a>'; }
                   $html .='</div>
                </div>
            </div>
        </div>
    </div>
    <!-- End About Area -->';

        return $html;

        }

    }

}
new home2_about_section;