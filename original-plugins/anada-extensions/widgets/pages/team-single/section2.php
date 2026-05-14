<?php

/**
* Adds new shortcode "team-single-section-section2-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'team_single_section_section2' ) ) {

    class team_single_section_section2 {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'team-single-section-section2-shortcode', array( 'team_single_section_section2', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'team-single-section-section2-shortcode', array( 'team_single_section_section2', 'map' ) );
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
                'name'        => esc_html__( 'Team Single Section2', 'anada' ),
                'description' => esc_html__( 'Pages - Team Single Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Team Single', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

    
                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Name', 'anada' ),
                            'param_name' => 'name',
                            'admin_label' => false,
                            'group' => 'Info',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Position', 'anada' ),
                            'param_name' => 'work',
                            'admin_label' => false,
                            'group' => 'Info',
                        ),

                        array(
                            'type' => 'textarea',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Description', 'anada' ),
                            'param_name' => 'des',
                            'admin_label' => false,
                            'weight' => 0,
                            'group' => 'Info',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Progress Title', 'anada' ),
                            'param_name' => 'head',
                            'admin_label' => false,
                            'group' => 'Progress',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Progress Heading', 'anada' ),
                            'param_name' => 't1',
                            'admin_label' => false,
                            'group' => 'Progress',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Progress Percentage', 'anada' ),
                            'param_name' => 'p1',
                            'admin_label' => false,
                            'group' => 'Progress',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Progress Heading', 'anada' ),
                            'param_name' => 't2',
                            'admin_label' => false,
                            'group' => 'Progress',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Progress Percentage', 'anada' ),
                            'param_name' => 'p2',
                            'admin_label' => false,
                            'group' => 'Progress',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Progress Heading', 'anada' ),
                            'param_name' => 't2',
                            'admin_label' => false,
                            'group' => 'Progress',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Progress Percentage', 'anada' ),
                            'param_name' => 'p2',
                            'admin_label' => false,
                            'group' => 'Progress',
                        ),

                        array(
                            'type' => 'textfield',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Heading', 'anada' ),
                            'param_name' => 'head2',
                            'admin_label' => false,
                            'group' => 'Progress',
                        ),

                        array(
                            'type' => 'textarea',
                            'holder' => 'h1',
                            'heading' => esc_html__( 'Description', 'anada' ),
                            'param_name' => 'des2',
                            'admin_label' => false,
                            'group' => 'Progress',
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
                        'name' => '',
                        'work' => '',
                        'des'   => '',
                        'des2'   => '',
                        'head'   => '',
                        'head2'   => '',
                        't1'   => '',
                        'p1'   => '',   
                        't2'   => '',
                        'p2'   => '',   
                        't3'   => '',
                        'p3'   => '',    
                    ),
                    $atts
                )
            );

        // Fill $html var with data
        $html = '<div class="col-lg-7 right-info">
                    <h2>'. $name .'</h2>
                    <span>'. $work .'</span>
                    <p>
                        '. $des .'
                    </p>
                    <div class="skill-items">
                        <h4>'. $head .'</h4>
                        <!-- Progress Bar Start -->
                        <div class="progress-box">
                            <h5>'. $t1 .' <span class="float-right">'. $p1 .'%</span></h5>
                            <div class="progress">
                                <div class="progress-bar" role="progressbar" data-width="'. $p1 .'"></div>
                            </div>
                        </div>
                        <div class="progress-box">
                            <h5>'. $t2 .' <span class="float-right">'. $p2 .'%</span></h5>
                            <div class="progress">
                                <div class="progress-bar" role="progressbar" data-width="'. $p2 .'"></div>
                            </div>
                        </div>
                        <div class="progress-box">
                            <h5>'. $t3 .' <span class="float-right">'. $p3 .'%</span></h5>
                            <div class="progress">
                                <div class="progress-bar" role="progressbar" data-width="'. $p3 .'"></div>
                            </div>
                        </div>
                        <!-- End Progressbar -->
                    </div>
                    <h4>'. $head2 .'</h4>
                    <p>
                        '. $des2 .'
                    </p>
                </div>';
            
        return $html;

        }

    }

}
new team_single_section_section2;