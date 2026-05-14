<?php
/**
 * Template part for displaying posts
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package anada
 */

?>
<div id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
<!-- Single Item -->
<?php if ( has_post_thumbnail() ) { ?>
    <div class="blog-single-item">
<?php }
else { ?>
    <div class="single-item-noimage">
<?php } ?>
    <div class="item">
        <div class="thumb">
            <a href="<?php the_permalink(); ?>">
                <?php the_post_thumbnail('anada-blog-sidebar'); ?>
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
            <a class="btn-simple" href="<?php the_permalink(); ?>"><?php esc_html_e ( 'Read More' , 'anada' ); ?> <i class="fas fa-angle-double-right"></i></a>
        </div>
    </div>
</div>
<!-- End Single Item -->
</div>