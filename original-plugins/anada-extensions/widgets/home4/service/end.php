<?php

/**
* Adds new shortcode "home4-service-section-end-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home4_service_section_end' ) ) {

    class home4_service_section_end {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home4-service-section-end-shortcode', array( 'home4_service_section_end', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home4-service-section-end-shortcode', array( 'home4_service_section_end', 'map' ) );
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
                'name'        => esc_html__( 'Service Section End', 'anada' ),
                'description' => esc_html__( 'Home 4 - Service Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-4', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type'       => 'attach_image',
                        'heading' => esc_html__( 'Backgroud Image', 'anada' ),
                        'param_name' => 'img1',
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
                        'img1' => 'img1',
                    ),
                    $atts
                )
            );

            $image1 = wp_get_attachment_image_src( $img1, "full");

        // Fill $html var with data
        $html = '</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="waveshape">
            <img src="'. $image1[0] .'" alt="Shape">
        </div>
    </div>
    <!-- End About -->'; 

        return $html;

        }

    }

}
new home4_service_section_end;