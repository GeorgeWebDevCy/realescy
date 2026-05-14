<?php
/**
 * The main template file
 *
 * This is the most generic template file in a WordPress theme
 * and one of the two required files for a theme (the other being style.css).
 * It is used to display a page when nothing more specific matches a query.
 * E.g., it puts together the home page when no home.php file exists.
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package Anada
 */

get_header();
?>

<!-- Start Breadcrumb 
============================================= -->
<div class="breadcrumb-area gradient-bg text-light text-center">
    <!-- Fixed BG -->
    <div class="fixed-bg" style="background-image: url(<?php echo get_template_directory_uri() . '/img/shape/1.png' ?>);"></div>
    <!-- Fixed BG -->
    <div class="container">
        <div class="row">
            <div class="col-lg-8 offset-lg-2">
                <h1><?php esc_html_e('Blog' , 'anada' ); ?></h1>
                <ul class="breadcrumb">
                    <li><a href="<?php echo esc_url(home_url('/')); ?>"><i class="fas fa-home"></i> <?php esc_html_e( 'Home', 'anada' )?></a></li>
                    <li class="active"><?php esc_html_e( 'Blog', 'anada' )?></li>
                </ul>
            </div>
        </div>
    </div>
</div>
<!-- End Breadcrumb -->
<?php if ( is_active_sidebar( 'main-sidebar' ) ) : { ?>

<!-- Start Blog
============================================= -->
<div class="blog-area full-blog right-sidebar full-blog default-padding">
    <div class="container">
        <div class="blog-items">
            <div class="row">
                <div class="blog-content col-lg-8 col-md-12">
                    <div class="blog-item-box">
        <?php 
        if ( have_posts() ) : 
            while ( have_posts() ) : the_post();

                get_template_part( 'template-parts/content', 'single' );

        endwhile; 
        endif; 
        ?>

</div>

<!-- Pagination -->
<div class="row">
    <div class="col-md-12 pagi-area text-center">
       <?php echo anada_pagination(); ?>
    </div>
</div>
</div>
<!-- Start Sidebar -->
                <div class="sidebar col-lg-4 col-md-12">
                    <aside>
                        <?php get_sidebar(); ?>
                    </aside>
                </div>
                <!-- End Start Sidebar -->
            </div>
        </div>
    </div>
</div>
    <!-- End Blog -->
    <?php } else : ?>
    
    <!-- Start Blog
============================================= -->
<div class="blog-area full-blog blog-standard full-blog default-padding">
    <div class="container">
        <div class="blog-items">
            <div class="row">
                <div class="blog-content col-lg-10 offset-lg-1 col-md-12">
                    <div class="blog-item-box">
<?php 
if ( have_posts() ) : 
    while ( have_posts() ) : the_post();

        get_template_part( 'template-parts/content', 'single' );

endwhile; 
endif; 
?>

</div>
                        
<!-- Pagination -->
<div class="row">
<div class="col-md-12 pagi-area text-center">
    <?php echo anada_pagination(); ?>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
<!-- End Blog -->

<?php endif; ?>


<?php
get_footer();