<?php

/**
* Adds new shortcode "home1-skill-section-end-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'skill_section_end' ) ) {

    class skill_section_end {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-skill-section-end-shortcode', array( 'skill_section_end', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-skill-section-end-shortcode', array( 'skill_section_end', 'map' ) );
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
                'name'        => esc_html__( 'Skill Section End', 'anada' ),
                'description' => esc_html__( 'Home1 - Skill Section End', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

                   array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Image One', 'anada' ),
                        'param_name' => 'img1',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Image 2', 'anada' ),
                        'param_name' => 'img2',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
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
                        'img1'   => 'img1',
                        'img2'   => 'img2',
                    ),
                    $atts
                )
            ); 

            $img_url1 = wp_get_attachment_image_src( $img1, "full"); 
            $img_url2 = wp_get_attachment_image_src( $img2, "full");       

        // Fill $html var with data
        $html = '</div>
                    </div>
                    <div class="col-lg-6 thumb">
                        <div class="image-box">
                            <img class="wow fadeInRight" data-wow-delay="0.6s" src="'. $img_url1[0] .'" alt="Thumb">
                            <img class="wow fadeInLeft" data-wow-delay="0.8s"  src="'. $img_url2[0] .'" alt="Thumb">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End Skill Area -->';

        return $html;

        }

    }

}
new skill_section_end;