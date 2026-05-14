<?php

/**
* Adds new shortcode "about-about-section-end-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'about_about_section_end' ) ) {

    class about_about_section_end {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'about-about-section-end-shortcode', array( 'about_about_section_end', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'about-about-section-end-shortcode', array( 'about_about_section_end', 'map' ) );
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
                'name'        => esc_html__( 'About Section End', 'anada' ),
                'description' => esc_html__( 'About Us - About Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Pages', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

                     array(
                        'type'       => 'attach_image',
                        'holder'    => 'img',
                        'heading' => esc_html__( 'Image', 'anada' ),
                        'param_name' => 'bg',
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
                        'bg'   => 'bg',
                    ),
                    $atts
                )
            );      

            $img = wp_get_attachment_image_src( $bg, "full");  

        // Fill $html var with data
        $html = '</ul>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="thumb wow fadeInUp" data-wow-delay="0.5s">
                        <img src="'. $img[0] .'" alt="Thumb">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Our About -->';

return $html;

        }

    }

}
new about_about_section_end;