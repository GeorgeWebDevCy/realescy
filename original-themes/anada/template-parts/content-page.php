<?php
/**
 * Template part for displaying page content in page.php
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package Anada
 */

?>

<div id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
<div class="item">
    <div class="blog-item-box">
        <!-- Start Post Thumb -->
        <div class="thumb">
            <a href="<?php the_permalink(); ?>">
                <?php the_post_thumbnail('anada-blog-sidebar'); ?>
                <div class="date">
                    <?php the_time('F j'); ?> <strong><?php the_time('Y'); ?></strong>
                </div>
            </a>
        </div>
        <!-- Start Post Thumb -->
        <div class="info">
            <div class="meta">
                <ul>
                    <li>
                        <i class="fas fa-folder-open"></i>
                    </li>
                    <?php anada_category();?>
                </ul>
        </div>
                
        <?php the_content(); ?>
        <?php wp_link_pages(); ?>

        <!-- Start Post Pagination -->
        <div class="post-pagi-area">
            <a href="<?php echo get_permalink( get_adjacent_post(false,'',true)->ID ); ?>"><i class="fas fa-angle-double-left"></i> <?php esc_html_e('Previous Post' , 'anada'); ?></a>
            <a href="<?php echo get_permalink( get_adjacent_post(false,'',false)->ID );  ?>"><?php esc_html_e('Next Post' , 'anada'); ?> <i class="fas fa-angle-double-right"></i></a>
        </div>
        <!-- End Post Pagination -->
        </div>
    </div>
</div>
</div>

<?php if(has_tag()) { ?>
    <!-- Start Post Tag s-->
<div class="post-tags share">
    <div class="tags">
        <?php the_tags('','',''); ?>
    </div>
</div>
<!-- End Post Tags -->
<?php } ?>
