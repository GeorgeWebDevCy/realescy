<?php

/**
* Adds new shortcode "home1-feature-section-end-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'feature_section_end' ) ) {

    class feature_section_end {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-feature-section-end-shortcode', array( 'feature_section_end', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-feature-section-end-shortcode', array( 'feature_section_end', 'map' ) );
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
                'name'        => esc_html__( 'Feature Section End', 'anada' ),
                'description' => esc_html__( 'Home1 - Feature Section End', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    // Hero Attributes

                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Wave Shape Image', 'anada' ),
                        'param_name' => 'featureimg1',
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
                        'featureimg1' => 'featureimg1',
                    ),
                    $atts
                )
            );

        $f_img1 = wp_get_attachment_image_src( $featureimg1, "full");
        

        // Fill $html var with data

        $html = '</div>
            </div>
        </div>
    </div>
    <div class="waveshape">
        <img src="'. $f_img1[0] .'" alt="Shape">
    </div>
</div>
<!-- End Features -->';

        return $html;

        }

    }

}
new feature_section_end;