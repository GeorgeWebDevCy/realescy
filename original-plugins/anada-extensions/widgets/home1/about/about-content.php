<?php

/**
* Adds new shortcode "home1-about-section-content-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'about_section_content' ) ) {

    class about_section_content {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home1-about-section-content-shortcode', array( 'about_section_content', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home1-about-section-content-shortcode', array( 'about_section_content', 'map' ) );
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
                'description' => esc_html__( 'Home1 - About Section Content', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-1', 'anada'),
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
                        'value'         => esc_html__('Data Visualization Research technique & Solution','anada' ),
                        'admin_label' => true,
                        'group' => 'General',

                    ),

                     array(
                        'heading'       => esc_html__( 'Description', 'anada' ),
                        'type'          => 'textfield',
                        'param_name'    => 'about_content_des',
                        'value'         => esc_html__('Delightful unreserved impossible few estimating men favourable see entreaties. She propriety immediate was improving. He or entrance humoured likewise moderate. Much nor game son say feel. Fat make met can must form into gate. Me we offending prevailed discovery.','anada' ),
                        'group' => 'General',

                    ),

                    array(
                        'type'       => 'attach_image',
                        'holder' => 'img',
                        'heading' => esc_html__( 'Content Image', 'anada' ),
                        'param_name' => 'cimg',
                        // 'value' => __( 'Default value', 'anada' ),
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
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

                     array(
                        'heading'       => esc_html__( 'Button Icon Class', 'anada' ),
                        'type'          => 'textfield',
                        'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                        'param_name'    => 'bti',
                        'value'         => esc_html__('fas fa-angle-right','anada' ),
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
                        'about_content_h' => 'Data Visualization Research technique & Solution',
                        'about_content_des' => 'Delightful unreserved impossible few estimating men favourable see entreaties. She propriety immediate was improving. He or entrance humoured likewise moderate. Much nor game son say feel. Fat make met can must form into gate. Me we offending prevailed discovery.',
                        'btt' => 'Read More',
                        'btl' => 'Read More',
                        'bti' => 'fas fa-angle-right',
                        'cimg' => 'cimg',
                        'active' => '',
                    ),
                    $atts
                )
            ); 

            $ctimage = wp_get_attachment_image_src( $cimg, "full");       

        // Fill $html var with data
        $html = '<div id="'. $about_content_id .'" class="tab-pane fade '.$active.'">
                                    <div class="row align-center">
                                        <div class="col-lg-7 col-md-12 info">
                                            <h3>'. $about_content_h .'</h3>
                                            <p>'. $about_content_des .'</p>';
                        if (empty($btt)) {}
            else { $html .= '<a class="btn-simple" href="'. $btl .'"><i class="'. $bti .'"></i> '. $btt .'</a>';
            $html .='</div>
                    <div class="col-lg-5 col-md-12 thumb">
                        <img src="'. $ctimage[0] .'" alt="Thumb">
                    </div>
                </div>
            </div>';}   
            
        return $html;

        }

    }

}
new about_section_content;