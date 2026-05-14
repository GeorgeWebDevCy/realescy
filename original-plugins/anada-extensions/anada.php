<?php

/*
Plugin Name: Anada Extensions
Plugin URI: https://creativedigital.tech/anada
Description: Anada Extensions For Anada WordPress Theme
Author: WordPressRiver
Version: 1.2
Author URI: https://creativedigital.tech/anada
*/


// If this file is called directly, abort

if ( ! defined( 'ABSPATH' ) ) {
     die ('Silly human what are you doing here');
}

// Before VC Init

add_action( 'vc_before_init', 'anada_vc_before_init_actions' );

function anada_vc_before_init_actions() {

// Required Files

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/hero.php');

	// Features 
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/feature/feature-start.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/feature/feature.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/feature/feature-end.php');

	// About

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/about/about-start.php');

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/about/about-title-start.php');

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/about/about-content.php');

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/about/about-end.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/about/about-tabs.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/about/about-tab-before.php');

	// Counter

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/star-counter/counter-start.php');

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/star-counter/counter-start-2.php');

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/star-counter/counter.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/star-counter/counter-end.php');

	// Feature 1

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/feature1/start.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/feature1/section.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/feature1/end.php');

	// Work

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/work/start.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/work/section.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/work/end.php');

	// Skill

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/skill/start.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/skill/section.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/skill/end.php');

	// Testimonial

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/testimonial/start.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/testimonial/section.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/testimonial/image.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/testimonial/image-start.php');
	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/testimonial/end.php');

	// Blog

	include( plugin_dir_path( __FILE__ ) . '/widgets/home1/blog.php');

	include( plugin_dir_path( __FILE__ ) . '/widgets/home3/blog.php');

	include( plugin_dir_path( __FILE__ ) . '/widgets/home4/blog.php');

	// About Us

		// About Section

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/about-start.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/about.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/about-end.php');

		// Feature Section

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/feature-start.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/feature.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/feature-end.php');

		// Story Section

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/story-start.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/story.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/story-end.php');

		// Team Section

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/team-start.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/team-title.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/team.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/about/team-end.php');

	// Services

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/start-project.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/start.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/section-1.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/end.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/faq-start.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/faq.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/faq-end.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/sidebar-start.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/sidebar-end.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/sidebar-widget-start.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/sidebar-widget.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/single/sidebar-widget-end.php');



		// Service 1

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service1/start.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service1/section.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service1/end.php');

		// Service 2

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service2/start.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service2/section.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service2/end.php');

		// Service 3

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service3/start.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service3/start-title.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service3/section.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service3/end.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service3/end-title.php');

		// Service 4

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service4/start.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service4/start-title.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service4/section.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/services/service4/end.php');

	// Case Studies

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/start.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/slider.php');
		
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/slider-end.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/end.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/details-start.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/details.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/details-end.php');

		// Case 1

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/case1/start.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/case1/start-title.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/case1/section.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/case1/end.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/case1/category.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/case1/category-end.php');

		// Case 2

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/case2/category-end.php');

		// Case 4

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/case4/start.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/case4/start-title.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/case/case4/end.php');

	// Contact

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/contact/start.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/contact/section.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/contact/end.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/contact/form-start.php');
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/contact/form-end.php');

		// Home 2

		include( plugin_dir_path( __FILE__ ) . '/widgets/home2/hero.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/home2/about.php');

		// Home 3

		include( plugin_dir_path( __FILE__ ) . '/widgets/home3/hero.php');

		// Home 4

		include( plugin_dir_path( __FILE__ ) . '/widgets/home4/hero.php');

			// Service 

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/service/start.php');

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/service/section.php');

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/service/end.php');

			// Faq

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/faq/start.php');

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/faq/faq.php');

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/faq/end.php');

			// Faq

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/client/start.php');

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/client/section.php');

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/client/end.php');

			// List

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/steps/start.php');

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/steps/section.php');

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/steps/end.php');

			// Price

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/price/start.php');

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/price/section.php');

			include( plugin_dir_path( __FILE__ ) . '/widgets/home4/price/end.php');

		// Home 5

		include( plugin_dir_path( __FILE__ ) . '/widgets/home5/hero.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/home5/hero-end.php');

		// Team Single

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/team-single/start.php');
		
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/team-single/section1.php');
		
		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/team-single/section2.php');

		include( plugin_dir_path( __FILE__ ) . '/widgets/pages/team-single/end.php');
		
		// Home 6
		
		    // Hero
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home6/hero.php');
		    
		    // About
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home6/about/start.php');
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home6/about/about.php');
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home6/about/end.php');
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home6/about/start1.php');
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home6/about/about1.php');
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home6/about/end1.php');
		    
		    // Client
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home6/client/start.php');
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home6/client/client.php');
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home6/client/end.php');
		    
	    // Home 7
		
		    // Hero
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home7/hero.php');
		    
		    // About
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home7/about/about-start.php');
		    
		    include( plugin_dir_path( __FILE__ ) . '/widgets/home7/about/content.php');
		    
	    // Home 8
    		
    		    // Hero
    		    
    		    include( plugin_dir_path( __FILE__ ) . '/widgets/home8/hero.php');
    		    
    		    // Feature
    		    
    		    include( plugin_dir_path( __FILE__ ) . '/widgets/home8/feature-start.php');
    		    
    		    include( plugin_dir_path( __FILE__ ) . '/widgets/home8/feature-start1.php');
    		    
    		    include( plugin_dir_path( __FILE__ ) . '/widgets/home8/feature-end.php');
    		    
    		    // Faq
    		    include( plugin_dir_path( __FILE__ ) . '/widgets/home8/faq-start.php');
    		    
    		    // Title Left Border
    		    include( plugin_dir_path( __FILE__ ) . '/widgets/home8/feature-title.php');

    	// Home 9
    		
    		    // Hero
    		    
    		    include( plugin_dir_path( __FILE__ ) . '/widgets/home9/hero.php');
    		    
    		    // Service
    		    
    		    include( plugin_dir_path( __FILE__ ) . '/widgets/home9/service/start.php');
    		    
    		    include( plugin_dir_path( __FILE__ ) . '/widgets/home9/service/service.php');
    		    
    		    include( plugin_dir_path( __FILE__ ) . '/widgets/home9/service/end.php');
}