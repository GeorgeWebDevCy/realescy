<?php

/**
* Adds new shortcode "home4-price-section-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home4_price_section' ) ) {

    class home4_price_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home4-price-section-shortcode', array( 'home4_price_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home4-price-section-shortcode', array( 'home4_price_section', 'map' ) );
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
                'name'        => esc_html__( 'Home 4 Price Section', 'anada' ),
                'description' => esc_html__( 'Home 4 - Price Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-4', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Icon Class', 'anada' ),
                        'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                        'param_name' => 'icon',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Heading', 'anada' ),
                        'type'          => 'textfield',
                        'holder' => 'h1',
                        'param_name'    => 'title',
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Price Symbol', 'anada' ),
                        'holder' => 'h1',
                        'type'          => 'textfield',
                        'param_name'    => 'sym',
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Price', 'anada' ),
                        'holder' => 'h1',
                        'type'          => 'textfield',
                        'param_name'    => 'price',
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'Per', 'anada' ),
                        'holder' => 'h1',
                        'type'          => 'textfield',
                        'param_name'    => 'day',
                        'group' => 'General',
                    ),

                    array(
                        'heading'       => esc_html__( 'List One Icon Class', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'icon1',
                        'value' => esc_html__( '', 'anada' ),
                        'group' => 'List',
                    ),

                    array(
                        'heading'       => esc_html__( 'List One Text', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'list1',
                        'value' => esc_html__( '', 'anada' ),
                        'group' => 'List',
                    ),

                    array(
                        'heading'       => esc_html__( 'List Two Icon Class', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'icon2',
                        'value' => esc_html__( '', 'anada' ),
                        'group' => 'List',
                    ),

                    array(
                        'heading'       => esc_html__( 'List Two Text', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'list2',
                        'value' => esc_html__( '', 'anada' ),
                        'group' => 'List',
                    ),

                    array(
                        'heading'       => esc_html__( 'List Three Icon Class', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'icon3',
                        'value' => esc_html__( '', 'anada' ),
                        'group' => 'List',
                    ),

                    array(
                        'heading'       => esc_html__( 'List Three Text', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'list3',
                        'value' => esc_html__( '', 'anada' ),
                        'group' => 'List',
                    ),

                    array(
                        'heading'       => esc_html__( 'List Four Icon Class', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'icon4',
                        'value' => esc_html__( '', 'anada' ),
                        'group' => 'List',
                    ),

                    array(
                        'heading'       => esc_html__( 'List Four Text', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'list4',
                        'value' => esc_html__( '', 'anada' ),
                        'group' => 'List',
                    ),

                    array(
                        'heading'       => esc_html__( 'List Five Icon Class', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'icon5',
                        'value' => esc_html__( '', 'anada' ),
                        'group' => 'List',
                    ),

                    array(
                        'heading'       => esc_html__( 'List Five Text', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'list5',
                        'value' => esc_html__( '', 'anada' ),
                        'group' => 'List',
                    ),

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'Button Class', 'anada' ),
                        'param_name' => 'class',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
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
                        'icon' => '',
                        'title' => '',
                        'sym' => '',
                        'price' => '',
                        'day' => '',
                        'class' => '',
                        'button_text' => '',
                        'button_link' => '',
                        'icon1' => '',
                        'list1' => '',
                        'icon2' => '',
                        'list2' => '',
                        'icon3' => '',
                        'list3' => '',
                        'icon4' => '',
                        'list4' => '',
                        'icon5' => '',
                        'list5' => '',
                    ),
                    $atts
                )
            );
        

        // Fill $html var with data
        $html = '<!-- Single Item -->
                    <div class="col-lg-4 col-md-6 single-item">
                        <div class="pricing-item wow fadeInUp" data-wow-delay="400ms">
                            <ul>
                                <li class="pricing-header">
                                    <div class="icon">
                                        <div class="shape-top">
                                            <div class="shape"></div>
                                            <div class="shape"></div>
                                            <div class="shape"></div>
                                        </div>
                                        <i class="'. $icon .'"></i>
                                        <div class="shape-bottom">
                                            <div class="shape"></div>
                                            <div class="shape"></div>
                                            <div class="shape"></div>
                                        </div>
                                    </div>
                                    <h5>'. $title .'</h5>
                                    <h2><sup>'. $sym .'</sup>'. $price .' <sub>'. $day .'</sub></h2>
                                </li>
                                <li><i class="'.$icon1.'"></i> '.$list1.'</li>
                                <li><i class="'.$icon2.'"></i> '.$list2.'</li>
                                <li><i class="'.$icon3.'"></i> '.$list3.'</li>
                                <li><i class="'.$icon4.'"></i> '.$list4.'</li>
                                <li><i class="'.$icon5.'"></i> '.$list5.'</li>
                                <li class="footer">';
            if (empty($button_text)) {}
            else {

            $html .= '<a class="'. $class .'" href="'. $button_link .'">'. $button_text .'</a>'; 
        }

            $html .= '</li>
                            </ul>
                        </div>
                    </div>
                    <!-- End Single Item -->'; 
            
        return $html;

        }

    }

}
new home4_price_section;