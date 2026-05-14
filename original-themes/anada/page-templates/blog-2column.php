<?php
/*
 * Template Name: Blog Grid 2 Column
 */
get_header(); ?>

<!-- Start Breadcrumb 
============================================= -->
<div class="breadcrumb-area gradient-bg text-light text-center">
    <!-- Fixed BG -->
    <div class="fixed-bg" style="background-image: url(<?php echo get_template_directory_uri() . '/img/shape/1.png' ?>);"></div>
    <!-- Fixed BG -->
    <div class="container">
        <div class="row">
            <div class="col-lg-8 offset-lg-2">
                <h1><?php the_title(); ?></h1>
                <ul class="breadcrumb">
                    <li><a href="<?php echo esc_url(home_url('/')); ?>"><i class="fas fa-home"></i> <?php esc_html_e( 'Home', 'anada' )?></a></li>
                    <li class="active"><?php esc_html_e( 'Blog', 'anada' )?></li>
                </ul>
            </div>
        </div>
    </div>
</div>
<!-- End Breadcrumb -->

    <!-- Start Blog
    ============================================= -->
    <div class="blog-area full-blog blog-standard full-blog default-padding">
        <div class="container">
            <div class="blog-items">
                <div class="blog-content">
                    <div class="blog-item-box">
                        <div class="row">
        <?php $args = array(    
            'paged' => $paged,
            'post_type' => 'post',
            );
        $wp_query = new WP_Query($args);
        while (have_posts()): the_post(); ?> 

<!-- Single Item -->
<?php if ( has_post_thumbnail() ) { ?>
    <div class="col-lg-6 col-md-6 blog-single-item">
<?php }
else { ?>
    <div class="col-lg-6 col-md-6 single-item-noimage">
<?php } ?>
<div id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
    <div class="item">
        <div class="thumb">
            <a href="<?php the_permalink(); ?>">
                <?php the_post_thumbnail('anada-blog-2colum'); ?>
                <div class="date">
                    <?php the_time('F j'); ?> <strong><?php the_time('Y'); ?></strong>
                </div>
                <?php 
                if ( is_sticky() ) :
                echo '<div class="date sticky"><strong>';
                esc_attr_e('STICKY POST' , 'anada');
                echo '</strong>
                </div>'; 
            endif;?>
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
            <a class="btn-simple" href="<?php the_permalink(); ?>"><i class="fas fa-angle-right"></i><?php esc_html_e ( 'Read More' , 'anada' ); ?></a>
        </div>
    </div>
    </div>
</div>
<!-- End Single Item -->


        <?php endwhile; 
        ?>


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
    </div>
    <!-- End Blog -->

<?php
get_footer();