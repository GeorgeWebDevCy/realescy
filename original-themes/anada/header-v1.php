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
    <?php if ( ! ( function_exists( 'has_site_icon' ) && has_site_icon() ) ) { ?>
    <!-- ========== Favicon Icon ========== -->
   <link rel="shortcut icon" href="<?php echo esc_url($anada_options['favicon']['url']); ?>" type="image/x-icon">
    
    <?php } wp_head(); ?>

</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

    <!-- Header 
    ============================================= -->
    <header id="home">

        <!-- Start Navigation -->
        <nav class="navbar navbar-default navbar-fixed-light attr-border navbar-fixed dark no-background bootsnav">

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
                    <?php if( class_exists( 'ReduxFrameworkPlugin' ) ) { ?>
						<?php if (isset($anada_options['header_switch']) && $anada_options['header_switch']) { ?>

                        <li class="side-menu"><a href="#"><i class="ti-menu-alt"></i></a></li>
						    <?php } ?> 
                    <?php } ?>
                    </ul>
                </div>        
                <!-- End Atribute Navigation -->

                <!-- Start Header Navigation -->
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navbar-menu">
                        <i class="fa fa-bars"></i>
                    </button>
                    <a class="navbar-brand" href="<?php echo esc_url(home_url('/')); ?>">
                        <?php if( class_exists( 'ReduxFrameworkPlugin' ) ) { ?>
                        <img src="<?php echo esc_url($anada_options['logo']['url']); ?>" class="logo logo-display" alt="<?php echo esc_attr__( 'Logo', 'anada' )?>">
                        <img src="<?php echo esc_url($anada_options['sticky-logo']['url']); ?>" class="logo logo-scrolled" alt="<?php echo esc_attr__( 'Logo', 'anada' )?>"> 
                    <?php } else {?>
                        <img src="<?php echo esc_url(get_template_directory_uri() . '/img/logo-light.png'); ?>" class="logo logo-display" alt="<?php echo esc_attr__( 'Logo', 'anada' )?>">
                        <img src="<?php echo esc_url(get_template_directory_uri() . '/img/logo.png'); ?>" class="logo logo-scrolled" alt="<?php echo esc_attr__( 'Logo', 'anada' )?>"> 
                    <?php } ?>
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
						    'fallback_cb'     => 'WP_Bootstrap_Navwalker::fallback',
                            'items_wrap'      => '<ul data-in="#" data-out="#" class="%2$s" id="%1$s">%3$s</ul>',
						    'walker'          => new WP_Bootstrap_Navwalker(),
							) );
						?>
            </div>

            <?php
            if( class_exists( 'ReduxFrameworkPlugin' ) ) { ?>
                <!-- Start Side Menu -->
                <div class="side">
                    <a href="#" class="close-side"><i class="ti-close"></i></a>
                    <div class="widget">
                        <h4 class="title"><?php echo esc_html($anada_options['heading']); ?></h4>
                        <ul class="contact">
                            <li>
                                <div class="icon">
                                    <i class="<?php echo esc_html($anada_options['icon1']); ?>"></i>
                                </div>
                                <div class="info">
                                    <span><?php echo esc_html($anada_options['title1']); ?></span> <?php echo esc_html($anada_options['des1']); ?>
                                </div>
                            </li>
                            <li>
                                <div class="icon">
                                    <i class="<?php echo esc_html($anada_options['icon2']); ?>"></i>
                                </div>
                                <div class="info">
                                    <span><?php echo esc_html($anada_options['title2']); ?></span> <?php echo esc_html($anada_options['des2']); ?>
                                </div>
                            </li>
                            <li>
                                <div class="icon">
                                    <i class="<?php echo esc_html($anada_options['icon3']); ?>"></i>
                                </div>
                                <div class="info">
                                    <span><?php echo esc_html($anada_options['title3']); ?></span> <?php echo esc_html($anada_options['des3']); ?>
                                </div> 
                            </li>
                        </ul>
                    </div>
                    <div class="widget">
                        <h4 class="title"><?php echo esc_html($anada_options['heading2']); ?></h4>
                        <?php 
                                wp_nav_menu( array(
                                'theme_location'  => 'additional-menu',
                                ) );
                            ?>
                    </div>
                    <div class="widget social">
                        <h4 class="title"><?php echo esc_html($anada_options['heading3']); ?></h4>
                        <ul class="link">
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
                </div>
                <!-- End Side Menu -->
            <?php } ?>

        </nav>
        <!-- End Navigation -->

    </header>
    <!-- End Header -->