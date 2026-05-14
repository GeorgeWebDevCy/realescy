<?php
/*
 * Template Name: Home Dark Verison 6 
 */
get_header('d6'); ?>

 <?php if ( have_posts() ) : while ( have_posts() ) : the_post();       
  the_content(); // displays whatever you wrote in the wordpress editor
  endwhile; endif; //ends the loop
 ?>

<?php get_footer('d1'); ?>