<?php

/**
* Adds new shortcode "about-team-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'about_team_section' ) ) {

    class about_team_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'about-team-section-shortcode', array( 'about_team_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'about-team-section-shortcode', array( 'about_team_section', 'map' ) );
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
                'name'        => esc_html__( 'Team Section', 'anada' ),
                'description' => esc_html__( 'About Us - Team Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Pages', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

                    array(
                        'type'       => 'attach_image',
                        'holder'    => 'img',
                        'heading' => esc_html__( 'Image', 'anada' ),
                        'param_name' => 'image',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),  

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Name', 'anada' ),
                        'param_name' => 'name',
                        'admin_label' => false,
                        'group' => 'General',
                    ),
                    
                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Name Link', 'anada' ),
                        'value' => esc_html__( '#', 'anada' ),
                        'param_name' => 'name_link',
                        'admin_label' => false,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Role', 'anada' ),
                        'param_name' => 'role',
                        'admin_label' => false,
                        'group' => 'General',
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
                        'image'   => 'image',
                        'name'   => '',
                        'role'   => '',
                        'icon1'   => '',
                        'link1'   => '',
                        'icon2'   => '',
                        'link2'   => '',
                        'icon3'   => '',
                        'link3'   => '',
                        'name_link' => '#',
                    ),
                    $atts
                )
            );        

            $img_url = wp_get_attachment_image_src( $image, "full");

        // Fill $html var with data
        $html = '                    <!-- Single Item -->
                    <div class="single-item col-lg-4 col-md-6">
                        <div class="item">
                            <div class="thumb">
                                <img src="'. $img_url[0] .'" alt="Thumb">
                                <div class="social">
                                    <ul>
                                        <li>
                                            <a href="'. $link1 .'">
                                                <i class="'. $icon1 .'"></i>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="'. $link2 .'">
                                                <i class="'. $icon2 .'"></i>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="'. $link3 .'">
                                                <i class="'. $icon3 .'"></i>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="info">
                                <h4><a href="'. $name_link .'">'. $name .'</a></h4>
                                <span>'. $role .'</span>
                            </div>
                        </div>
                    </div>
                    <!-- End Single Item -->';
                

                        return $html;

        }

    }

}
new about_team_section;