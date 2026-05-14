<?php

/**
* Adds new shortcode "home1-feature-section-start-shortcode" and registers it to
* the WPBakery Visual Composer plugin
*
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
    die ('Silly human what are you doing here');
}


if ( ! class_exists( 'home4_blog_section' ) ) {

    class home4_blog_section {


        /**
        * Main constructor
        *
        */
        public function __construct() {

            // Registers the shortcode in WordPress
            add_shortcode( 'home4-blog-section-shortcode', array( 'home4_blog_section', 'output' ) );

            // Map shortcode to Visual Composer
            if ( function_exists( 'vc_lean_map' ) ) {
                vc_lean_map( 'home4-blog-section-shortcode', array( 'home4_blog_section', 'map' ) );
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
                'name'        => esc_html__( 'Blog Section', 'anada' ),
                'description' => esc_html__( 'Home4 - Blog Section', 'anada' ),
                'base'        => 'vc_infobox',
                'category' => __('Home-4', 'anada'),
                'icon' => plugin_dir_path( __FILE__ ) . 'assets/img/note.png',
                'params'      => array(

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'Class', 'anada' ),
                        'value' => esc_html__( 'blog-area bg-gray left-border default-padding bottom-less', 'anada' ),
                        'param_name' => 'class',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Heading', 'anada' ),
                        'param_name' => 'title',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
                    ),

                    array(
                        'type' => 'textarea',
                        'holder' => 'p',
                        'heading' => esc_html__( 'Description', 'anada' ),
                        'param_name' => 'des',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'General',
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

                    array(
                        'type' => 'textfield',
                        'heading' => esc_html__( 'Button Icon Class', 'anada' ),
                        'description' => sprintf( esc_html__( 'To Choose Icons Class Visit %sFont Awesome Icons%s', 'anada' ), '<a href="https://fontawesome.com/icons?d=gallery" target="_blank">', '</a>' ),
                        'param_name' => 'button_icon',
                        'admin_label' => false,
                        'weight' => 0,
                        'group' => 'Button',
                    ),



                    array(
                        'type' => 'textfield',
                        'holder' => 'h1',
                        'heading' => esc_html__( 'Category Slug', 'anada' ),
                        'description' => esc_html__( 'Display Three Latest Post From Category or Leave empty to display three latest post', 'anada' ),
                        'param_name' => 'slug',
                        'admin_label' => false,
                        'group' => 'Posts',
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
                        'title'   => '',
                        'class'   => 'blog-area bg-gray left-border default-padding bottom-less',
                        'des'   => '',
                        'button_text'   => '',
                        'button_link'   => '',
                        'button_icon'   => '',
                        'slug' => '',
                    ),
                    $atts
                )
            ); ?>
       
<!-- Start Blog Area
============================================= -->
<div class="<?php echo $class; ?>">
    <div class="container">
        <div class="heading-left">
            <div class="row">
                <div class="col-lg-5">
                    <h2>
                        <?php echo $title; ?>
                    </h2>
                </div>
                <div class="col-lg-6 offset-lg-1">
                    <p>
                        <?php echo $des; ?> 
                    </p>
                    <?php if (empty($button_text)) {}
            else { ?>
                <a class="btn circle btn-md btn-gradient wow fadeInUp" href="<?php echo $button_link; ?>"><?php echo $button_text; ?> <i class="<?php echo $button_icon; ?>"></i></a> <?php } ?>
                </div>
            </div>
        </div>
        <div class="blog-items content-less">
            <div class="row">  

   <?php if (empty($slug)) {
        $qry_args = array(
        'posts_per_page' => 3,
        'ignore_sticky_posts' => 1,
      );
    }
            else {
        $qry_args = array(
        'posts_per_page' => 3,
        'ignore_sticky_posts' => 1,
        'category_name' => $slug,
    ); }

    $qry = new WP_Query( $qry_args );

    if( $qry->have_posts() ) {

                while ( $qry->have_posts() ) : $qry->the_post(); ?>

                    <!-- Single Item -->
<div class="col-lg-4 col-md-6 single-item">
    <div class="item">
        <div class="thumb">
            <a href="<?php the_permalink(); ?>">
                <?php the_post_thumbnail('anada-blog'); ?>
                <div class="date">
                    <?php the_time('F j'); ?> <strong><?php the_time('Y'); ?></strong>
                </div>
            </a>
        </div>
        <div class="info">
            <div class="meta">
                <ul>
                    <li>
                        <i class="fas fa-folder-open"></i>
                    </li>
                   <?php anada_category();?>
                </ul>
            </div>
            <h4>
                 <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
            </h4>
            <?php the_excerpt(); ?>
            <div class="footer-meta">
                <ul>
                    <li>
                        <a href="<?php echo get_author_posts_url( get_the_author_meta( 'ID' ) ); ?>"><i class="fas fa-user"></i> <?php echo get_the_author(); ?></a>
                    </li>
                    <li>
                        <a class="btn-simple" href="<?php the_permalink(); ?>"><i class="fas fa-angle-right"></i><?php esc_html_e ( 'Read More' , 'anada' ); ?></a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
<!-- End Single Item -->
<?php
                endwhile;
                
                //Reset Post Data
                wp_reset_postdata(); } ?>
    

</div>
            </div>
        </div>
    </div>
    <!-- End Blog Area -->

        <?php }

    }

}
new home4_blog_section;