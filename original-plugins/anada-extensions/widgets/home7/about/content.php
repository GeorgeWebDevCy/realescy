<?php

/**
* Adds new shortcode "home7-about-section-content-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home7_about_section_content' ) ) {

    class home7_about_section_content {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home7-about-section-content-shortcode', array( 'home7_about_section_content', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home7-about-section-content-shortcode', array( 'home7_about_section_content', 'map' ) );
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
                'name'        => esc_html__( 'About Section Content', 'anada' ),
                'description' => esc_html__( 'Home7 - About Section Content', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-7', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes
                    array(
                        'heading'       => esc_html__( 'Active Class', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'active',
                        'value'         => esc_html__('','anada' ),
                        'group' => 'General',

                    ),

                    array(
                        'heading'       => esc_html__( 'Content Id', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'about_content_id',
                        'value'         => esc_html__('tab1','anada' ),
                        'group' => 'General',

                    ),

                    array(
                        'heading'       => esc_html__( 'Heading', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'about_content_h',
                        'value'         => esc_html__('We provide big data analytics Techniques & Data Solutions
','anada' ),
                        'admin_label' => true,
                        'group' => 'General',

                    ),

                 array(
                    'heading'       => esc_html__( 'Description', 'anada' ),
                    'type'          => 'textfield',
                    'param_name'    => 'about_content_des',
                    'value'         => esc_html__('Bringing unlocked me an striking ye perceive. Mr by wound hours oh happy. Me in resolution pianoforte continuing we. Most my no spot felt by no. He he in forfeited furniture sweetness he arranging. Me tedious so to behaved written account ferrars moments.','anada' ),
                    'group' => 'General',

                ),

                 array(
                    'heading'       => esc_html__( 'List Item Title', 'anada' ),
                    'type'          => 'textfield',
                    'param_name'    => 'title1',
                    'value'         => esc_html__('Various Options','anada' ),
                    'admin_label' => true,
                    'group' => 'List',

                ),

                array(
                    'heading'       => esc_html__( 'List Item Description', 'anada' ),
                    'type'          => 'textfield',
                    'param_name'    => 'content1',
                    'value'         => esc_html__('Tedious so to behaved written account ferrars moments.

','anada' ),
                    'group' => 'List',

                ),

                array(
                    'heading'       => esc_html__( 'List Item Title', 'anada' ),
                    'type'          => 'textfield',
                    'param_name'    => 'title2',
                    'value'         => esc_html__('Professional Services','anada' ),
                    'admin_label' => true,
                    'group' => 'List',

                ),

                array(
                    'heading'       => esc_html__( 'List Item Description', 'anada' ),
                    'type'          => 'textfield',
                    'param_name'    => 'content2',
                    'value'         => esc_html__('Tedious so to behaved written account ferrars moments.

','anada' ),
                    'group' => 'List',

                ),


                     array(
                        'heading'       => esc_html__( 'Button Text', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'bt',
                        'value'         => esc_html__('Read More','anada' ),
                        'group' => 'Button',

                    ),

                     array(
                        'heading'       => esc_html__( 'Button Link', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'btl',
                        'value'         => esc_html__('#','anada' ),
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
                        'about_content_id' => 'tab1',
                        'about_content_h' => 'We provide big data analytics Techniques & Data Solutions',
                        'about_content_des' => 'Bringing unlocked me an striking ye perceive. Mr by wound hours oh happy. Me in resolution pianoforte continuing we. Most my no spot felt by no. He he in forfeited furniture sweetness he arranging. Me tedious so to behaved written account ferrars moments.',
                        'title1' => 'Various Options',
                        'content1' => 'Tedious so to behaved written account ferrars moments.',
                        'title2' => 'Professional Services',
                        'content2' => 'Tedious so to behaved written account ferrars moments.',
                        'btt' => 'Read More',
                        'btl' => '#',
                        'active' => '',
                    ),
                    $atts
                )
            ); 

            $ctimage = wp_get_attachment_image_src( $cimg, "full");       

        // Fill $html var with data
        $html = '<div id="'. $about_content_id .'" class="tab-pane fade '.$active.'">
                <h2>'. $about_content_h .'</h2>
                <p>
                    '. $about_content_des .'
                </p>
                <ul>
                    <li>
                        <h5>'. $title1 .'</h5>
                        <p>
                            '. $content1 .'
                        </p>
                    </li>
                    <li>
                        <h5>'. $title2 .' </h5>
                        <p>
                            '. $content2 .'
                        </p>
                    </li>
                </ul>';
                if (empty($btt)) {}
            else {
                $html.= '<a class="btn circle btn-md btn-gradient icon-left" href="'. $btl .'">'. $btt .'</a>'; }
            $html.= '</div>';   
            
        return $html;

        }

    }

}
new home7_about_section_content;