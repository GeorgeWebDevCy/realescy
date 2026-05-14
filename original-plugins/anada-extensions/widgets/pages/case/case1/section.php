<?php

/**
* Adds new shortcode "case-case1-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'case1_section' ) ) {

    class case1_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'case-case1-section-shortcode', array( 'case1_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'case-case1-section-shortcode', array( 'case1_section', 'map' ) );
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
                'name'        => esc_html__( 'Case 1 Section', 'anada' ),
                'description' => esc_html__( 'Case - Case1', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Case', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                            'heading'       => esc_html__( 'Class', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'class',
                            'group' => 'General',
                        ),

                    array(
                            'heading'       => esc_html__( 'Category Id', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'id',
                            'group' => 'General',
                        ),

                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Image', 'anada' ),
                        'param_name' => 'image',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                            'heading'       => esc_html__( 'Title', 'anada' ),
                            'holder' => 'h1',
                            'type'          => 'textfield',
                            'param_name'    => 'title',
                            'group' => 'General',
                        ),

                    array(
                            'heading'       => esc_html__( 'Title Link', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'title_link',
                            'group' => 'General',
                        ),


                    array(
                            'heading'       => esc_html__( 'Button Icon Class', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'bt_icon',
                            'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                            'group' => 'Options',
                        ),

                    array(
                            'heading'       => esc_html__( 'Button Class', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'bt_class',
                            'group' => 'Options',
                        ),

                    array(
                            'heading'       => esc_html__( 'Button Link', 'anada' ),
                            'type'          => 'textfield',
                            'param_name'    => 'bt_link',
                            'group' => 'Options',
                        ),

                    array(
                            'heading'       => esc_html__( 'Tags', 'anada' ),
                            'type'          => 'textarea',
                            'param_name'    => 'tag',
                            'group' => 'Options',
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
                        'class' => '',
                        'id'   => '',
                        'image'   => 'image',
                        'title'   => '',
                        'title_link' =>'',
                        'bt_icon'   => '',
                        'bt_class'   => '',
                        'bt_link'   => '',
                        'tag'   => '',
                    ),
                    $atts
                )
            );

            $img = wp_get_attachment_image_src( $image, "full");

        // Fill $html var with data
        $html = '<!-- Single Item -->
<div class="'. $class .' '. $id .'">
    <div class="single-item">
        <div class="thumb item-effect">
            <img src="'. $img[0] .'" alt="Thumb">
            <div class="effect-info">
                <a href="'. $bt_link .'" class="'. $bt_class .'">
                    <i class="'. $bt_icon .'"></i>
                </a>
            </div>
        </div>
        <div class="info">
            <h5>
                <a href="'. $title_link .'">'. $title .'</a>
            </h5>';
            $html .='<p>'. $tag .'</p>';
            $html .='</div>
    </div>
</div>
<!-- End Single Item -->'; 

        return $html;

        }

    }

}
new case1_section;