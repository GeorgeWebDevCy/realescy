<?php

/**
* Adds new shortcode "team-single-section-section1-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'team_single_section_section1' ) ) {

    class team_single_section_section1 {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'team-single-section-section1-shortcode', array( 'team_single_section_section1', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'team-single-section-section1-shortcode', array( 'team_single_section_section1', 'map' ) );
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
                'name'        => esc_html__( 'Team Single Section', 'anada' ),
                'description' => esc_html__( 'Pages - Team Single Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Team Single', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type'       => 'attach_image',
                        'holder'    => 'img',
                        'heading' => esc_html__( 'Image', 'anada' ),
                        'param_name' => 'image',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Info',
                    ),  

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Heading', 'anada' ),
                            'param_name' => 'head',
                            'admin_label' => false,
                            'group' => 'Info',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Phone', 'anada' ),
                            'param_name' => 'phone',
                            'admin_label' => false,
                            'group' => 'Info',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Mail', 'anada' ),
                            'param_name' => 'mail',
                            'admin_label' => false,
                            'group' => 'Info',
                        ),
                            

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Icon Class', 'anada' ),
                            'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                            'param_name' => 'icon1',
                            'admin_label' => false,
                            'group' => 'Social Media',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Link', 'anada' ),
                            'param_name' => 'link1',
                            'admin_label' => false,
                            'group' => 'Social Media',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Icon Class', 'anada' ),
                            'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                            'param_name' => 'icon2',
                            'admin_label' => false,
                            'group' => 'Social Media',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Link', 'anada' ),
                            'param_name' => 'link2',
                            'admin_label' => false,
                            'group' => 'Social Media',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Icon Class', 'anada' ),
                            'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                            'param_name' => 'icon3',
                            'admin_label' => false,
                            'group' => 'Social Media',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Link', 'anada' ),
                            'param_name' => 'link3',
                            'admin_label' => false,
                            'group' => 'Social Media',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Icon Class', 'anada' ),
                            'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                            'param_name' => 'icon4',
                            'admin_label' => false,
                            'group' => 'Social Media',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Link', 'anada' ),
                            'param_name' => 'link4',
                            'admin_label' => false,
                            'group' => 'Social Media',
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
                        'image' => 'image',
                        'head' => '',
                        'phone'   => '',
                        'mail'   => '',
                        'icon1'   => '',
                        'link1'   => '',
                        'icon2'   => '',
                        'link2'   => '',
                        'icon3'   => '',
                        'link3'   => '',
                        'icon4'   => '',
                        'link4'   => '',    
                    ),
                    $atts
                )
            );

        $img1 = wp_get_attachment_image_src( $image, "full");

        // Fill $html var with data
        $html = '<div class="col-lg-5 left-info text-center">
                    <img src="'. $img1[0] .'" alt="Thumb">
                    <div class="content">
                        <div class="content-inner">
                            <h4>'. $head .'</h4>
                            <div class="contact">
                                <ul>
                                    <li>
                                        <span>'. $phone .'</span>
                                    </li>
                                    <li>
                                        <span>'. $mail .'</span>
                                    </li>
                                </ul>
                            </div>
                            <div class="social">
                                <ul>
                                    <li class="facebook">
                                        <a href="'. $link1 .'">
                                            <i class="'. $icon1 .'"></i>
                                        </a>
                                    </li>
                                    <li class="twitter">
                                        <a href="'. $link2 .'">
                                            <i class="'. $icon2 .'"></i>
                                        </a>
                                    </li>
                                    <li class="dribbble">
                                        <a href="'. $link3 .'">
                                            <i class="'. $icon3 .'"></i>
                                        </a>
                                    </li>
                                    <li class="youtube">
                                        <a href="'. $link4 .'">
                                            <i class="'. $icon4 .'"></i>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>';
            
        return $html;

        }

    }

}
new team_single_section_section1;