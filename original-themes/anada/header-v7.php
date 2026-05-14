<?php
global $anada_options;
/**
 * Header file for the Anada theme.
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
    <?php if ( ! ( function_exists( 'has_site_icon' ) && has_site_icon() ) ) { ?>
    <!-- ========== Favicon Icon ========== -->
   <link rel="shortcut icon" href="<?php echo esc_url($anada_options['favicon']['url']); ?>" type="image/x-icon">
    
    <?php } wp_head(); ?>

</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

    <!-- Start Header Top 
    ============================================= -->
    <div class="top-bar-area inline inc-border">
        <div class="container">
            <div class="row align-center">
                <div class="col-lg-7 col-md-10 address-info text-left">
                    <div class="info box">
                        <ul>
                            <li>
                                <i class="<?php echo esc_html($anada_options['h1_icon1']); ?>"></i> 
                                <p>
                                    <?php echo esc_html($anada_options['h1_title1']); ?>
                                </p>
                            </li>
                            <li>
                                <i class="<?php echo esc_html($anada_options['h1_icon2']); ?>"></i>
                                <p>
                                    <?php echo esc_html($anada_options['h1_title2']); ?>
                                </p>
                            </li>
                            <li>
                                <i class="<?php echo esc_html($anada_options['h1_icon3']); ?>"></i>
                                <p>
                                    <?php echo esc_html($anada_options['h1_title3']); ?>
                                </p>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-5 col-md-2 info-right">
                    <div class="item-flex border-less">
                        <div class="social">
                            <ul>
                                <?php if (empty($anada_options['sicon1'])) {}
                            else { ?>
                            <li class="facebook"><a href="<?php echo esc_url($anada_options['sl1']); ?>"><i class="<?php echo esc_html($anada_options['sicon1']); ?>"></i></a></li> <?php }
                            if (empty($anada_options['sicon2'])) {}
                            else { ?>
                            <li class="twitter"><a href="<?php echo esc_url($anada_options['sl2']); ?>"><i class="<?php echo esc_html($anada_options['sicon2']); ?>"></i></a></li><?php }
                            if (empty($anada_options['sicon3'])) {}
                            else { ?>
                            <li class="pinterest"><a href="<?php echo esc_url($anada_options['sl3']); ?>"><i class="<?php echo esc_html($anada_options['sicon3']); ?>"></i></a></li> <?php }
                            if (empty($anada_options['sicon4'])) {}
                            else { ?>
                            <li class="dribbble"><a href="<?php echo esc_url($anada_options['sl4']); ?>"><i class="<?php echo esc_html($anada_options['sicon4']); ?>"></i></a></li> <?php } ?>
                            </ul>
                        </div>
                        <div class="language-switcher">
                            <div class="dropdown">
                                <button class="dropdown-toggle" type="button" data-toggle="dropdown">
                                    <img src="<?php echo esc_url($anada_options['lan_img']['url']); ?>" alt="<?php echo esc_attr__( 'Flag', 'anada' )?>">
                                </button>
                                <ul class="dropdown-menu">
                                    <?php echo '' . $anada_options['lan_list']; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End Header Top -->

    <!-- Header 
    ============================================= -->
    <header id="home">

        <!-- Start Navigation -->
        <nav class="navbar navbar-default inc-top-bar attr-border navbar-fixed dark no-background bootsnav">

            <!-- Start Top Search -->
            <div class="container">
                <div class="row">
                    <div class="top-search">
                         <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                            <input type='search' name="s" placeholder="<?php esc_attr_e( 'Search Here...', 'anada' )?>" class="form-control" id="search-box" value="<?php the_search_query(); ?>" >
                            <button type="submit"><i class="fas fa-search"></i></button>
                        </form>
                    </div>
                </div>
            </div>
            <!-- End Top Search -->

            <div class="container">

                <!-- Start Atribute Navigation -->
                <div class="attr-nav">
                    <ul>
                        <li class="search"><a href="#"><i class="ti-search"></i></a></li>
                    </ul>
                </div>        
                <!-- End Atribute Navigation -->

                <!-- Start Header Navigation -->
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navbar-menu">
                        <i class="fa fa-bars"></i>
                    </button>
                    <a class="navbar-brand" href="<?php echo esc_url(home_url('/')); ?>">
                        <img src="<?php echo esc_url($anada_options['sticky-logo']['url']); ?>" class="logo" alt="<?php echo esc_attr__( 'Logo', 'anada' )?>">
                    </a>
                </div>
                <!-- End Header Navigation -->

                <!-- Collect the nav links, forms, and other content for toggling -->
                <?php 
                            wp_nav_menu( array(
                            'theme_location'  => 'main-menu',
                            'depth'           => 2, // 1 = no dropdowns, 2 = with dropdowns.
                            'container'       => 'div',
                            'container_class' => 'collapse navbar-collapse',
                            'container_id'    => 'navbar-menu',
                            'menu_class'      => 'nav navbar-nav navbar-right',
                            'fallback_cb'     => 'WP_Bootstrap_Navwalker::fallback',
                            'items_wrap'      => '<ul data-in="#" data-out="#" class="%2$s" id="%1$s">%3$s</ul>',
                            'walker'          => new WP_Bootstrap_Navwalker(),
                            ) );
                        ?>
            </div>

        </nav>
        <!-- End Navigation -->

    </header>
    <!-- End Header -->