<?php
global $anada_options;
/**
 * Header file for the Twenty Twenty WordPress default theme.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package Anada
 */

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <!-- ========== Meta Tags ========== -->
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- ========== Favicon Icon ========== -->
    <link rel="shortcut icon" href="<?php echo get_template_directory_uri() . '/img/favicon.png'?>" type="image/x-icon">

    <?php wp_head(); ?>
    <link href="#" data-style="styles" rel="stylesheet">
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

     <!-- Header 
    ============================================= -->
    <header id="home">

        <!-- Start Navigation -->
        <nav class="navbar navbar-default attr-border navbar-fixed dark no-background bootsnav">

            <!-- Start Top Search -->
            <div class="container-full">
                <div class="row">
                    <div class="top-search">
                        <div class="input-group">
                            <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                            <input type='search' name="s" placeholder="<?php esc_attr_e( 'Search Here...', 'anada' )?>" class="form-control" id="search-box" value="<?php the_search_query(); ?>" >
                            <button type="submit"><i class="ti-search"></i></button>
                        </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End Top Search -->

            <div class="container-full">

                <!-- Start Atribute Navigation -->
                <div class="attr-nav">
                    <ul>
                        <li class="button"><a href="<?php echo esc_url($anada_options['home9_link']); ?>"><?php echo esc_html($anada_options['home9_text']); ?></a></li>
                    </ul>
                </div>        
                <!-- End Atribute Navigation -->

                <!-- Start Header Navigation -->
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navbar-menu">
                        <i class="fa fa-bars"></i>
                    </button>
                    <a class="navbar-brand" href="<?php echo esc_url(home_url('/')); ?>">
                        <img src="<?php echo esc_url($anada_options['sticky-logo']['url']); ?>" class="logo" alt="Logo">
                    </a>
                </div>
                <!-- End Header Navigation -->

                 <!-- Collect the nav links, forms, and other content for toggling -->
                <?php 
                            wp_nav_menu( array(
                            'theme_location'  => 'main-menu',
                            'depth'           => 8, // 1 = no dropdowns, 2 = with dropdowns.
                            'container'       => 'div',
                            'container_class' => 'collapse navbar-collapse',
                            'container_id'    => 'navbar-menu',
                            'menu_class'      => 'nav navbar-nav navbar-right',
                            'fallback_cb'     => 'anada_Bootstrap_Navwalker::fallback',
                            'walker'          => new WP_Bootstrap_Navwalker(),
                            ) );
                        ?>
            
            </div>

        </nav>
        <!-- End Navigation -->

    </header>
    <!-- End Header -->