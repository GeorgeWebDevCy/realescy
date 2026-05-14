<?php
if (!class_exists('Redux'))
    {
    return;
    }
function newIconFont() 
    { 
        wp_enqueue_style( 'font-awesome', get_template_directory_uri() . '/css/fontawesome-all.css' );
    }

add_action( 'redux/page/anada_options/enqueue', 'newIconFont' );

$opt_name = "anada_options";
$theme    = wp_get_theme();
$args = array(
    'opt_name' => $opt_name,
    'display_name' => $theme->get('Name') ,
    'display_version' => $theme->get('Version') ,
    'menu_type' => 'menu',
    'allow_sub_menu' => true,
    'menu_title'        => esc_html__( 'Anada Options', 'anada' ),
    'google_api_key' => '',
    'google_update_weekly' => false,
    'async_typography' => true,
    'admin_bar' => false,
    'admin_bar_icon' => '',
    'admin_bar_priority' => 50,
    'global_variable' => $opt_name,
    'dev_mode' => false,
    'update_notice' => false,
    'customizer' => false,
    'page_priority' => 3,
    'page_parent' => 'themes.php',
    'page_permissions' => 'manage_options',
    'menu_icon' => '',
    'last_tab' => '',
    'page_icon' => 'icon-themes',
    'page_slug' => 'themeoptions',
    'save_defaults' => true,
    'default_show' => false,
    'default_mark' => '',
    'show_import_export' => true
);
Redux::setArgs( $opt_name, $args );

Redux::setSection($opt_name, array(
    'title' => esc_html__('Header', 'anada') ,
    'id' => esc_html__('header', 'anada') ,
    'icon' => 'far fa-arrow-alt-circle-up',
    'fields' => array(
		
		
        array(
            'id' => 'header_switch',
            'type' => 'switch',
            'title' => esc_html__('Enable/Disable Hamburger Menu', 'gymfito'),
            'default' => true,
            'on' => esc_html__('Enable', 'gymfito'),
            'off' => esc_html__('Disable', 'gymfito')
        ),
		
        array(
            'title'     => esc_html__( 'Logo', 'anada' ),
            'id'        => 'logo_start',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Favicon', 'anada' ),
            'id'        => 'favicon',
            'type'      => 'media',
            'default'  => array(
                'url'=> get_template_directory_uri() . '/img/favicon.png'
                ), 
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Logo', 'anada' ),
            'id'        => 'logo',
            'type'      => 'media',
            'default'  => array(
                'url'=> get_template_directory_uri() . '/img/logo-light.png'
                ), 
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Sticky Logo', 'anada' ),
            'id'        => 'sticky-logo',
            'type'      => 'media',
            'default'  => array(
                'url'=> get_template_directory_uri() . '/img/logo.png'
                ), 
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'h_icon1',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'flaticon-call-1', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Text', 'anada' ),
            'id'        => 'h_title1',
            'type'      => 'text',
            'default'   => esc_html__( '+123(456)123', 'anada' ),
            'indent'    => true
        ),
    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Button', 'anada') ,
    'id' => esc_html__('button', 'anada') ,
    'icon' => 'fas fa-bold',
    'subsection' => true,
    'fields' => array(

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'b_icon1',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fas fa-user', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Button Text', 'anada' ),
            'id'        => 'b_title1',
            'type'      => 'text',
            'default'   => esc_html__( 'Login', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Button Link', 'anada' ),
            'id'        => 'b_link1',
            'type'      => 'text',
            'default'   => esc_html__( '#', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Home9 Button Text', 'anada' ),
            'id'        => 'home9_text',
            'type'      => 'text',
            'default'   => esc_html__( 'Get in Touch', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Home9 Button Link', 'anada' ),
            'id'        => 'home9_link',
            'type'      => 'text',
            'default'   => esc_html__( '#', 'anada' ),
            'indent'    => true
        ),
    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Header Contact Info', 'anada') ,
    'id' => esc_html__('header_top', 'anada') ,
    'icon' => 'fas fa-id-card',
    'subsection' => true,
    'fields' => array(

        array(
            'title'     => esc_html__( 'Info Section One', 'anada' ),
            'id'        => 'h1_info1',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'h1_icon1',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fas fa-map-marker-alt', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Title', 'anada' ),
            'id'        => 'h1_title1',
            'type'      => 'text',
            'default'   => esc_html__( 'California, TX 70240', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Info Section Two', 'anada' ),
            'id'        => 'h1_info2',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'h1_icon2',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fas fa-envelope-open', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Title', 'anada' ),
            'id'        => 'h1_title2',
            'type'      => 'text',
            'default'   => esc_html__( 'info@gmail.com', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Info Section Three', 'anada' ),
            'id'        => 'h1_info3',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'h1_icon3',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fas fa-phone', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Title', 'anada' ),
            'id'        => 'h1_title3',
            'type'      => 'text',
            'default'   => esc_html__( '+123 456 7890', 'anada' ),
            'indent'    => true
        ),
    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Contact Info', 'anada') ,
    'id' => esc_html__('contact', 'anada') ,
    'icon' => 'fas fa-heading',
    'subsection' => true,
    'fields' => array(

        array(
            'title'     => esc_html__( 'Heading', 'anada' ),
            'id'        => 'heading',
            'type'      => 'text',
            'default'   => esc_html__( 'Contact Info', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Info Section One', 'anada' ),
            'id'        => 'info1',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'icon1',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'flaticon-email', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Title', 'anada' ),
            'id'        => 'title1',
            'type'      => 'text',
            'default'   => esc_html__( 'Email', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Description', 'anada' ),
            'id'        => 'des1',
            'type'      => 'textarea',
            'default'   => esc_html__( 'Info@gmail.com', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Info Section Two', 'anada' ),
            'id'        => 'info2',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'icon2',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'flaticon-call-1', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Title', 'anada' ),
            'id'        => 'title2',
            'type'      => 'text',
            'default'   => esc_html__( 'Phone', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Description', 'anada' ),
            'id'        => 'des2',
            'type'      => 'textarea',
            'default'   => esc_html__( '+123 456 7890', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Info Section Three', 'anada' ),
            'id'        => 'info3',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'icon3',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'flaticon-countdown', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Title', 'anada' ),
            'id'        => 'title3',
            'type'      => 'text',
            'default'   => esc_html__( 'Office Hours', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Description', 'anada' ),
            'id'        => 'des3',
            'type'      => 'textarea',
            'default'   => esc_html__( 'Sat - Wed : 8:00 - 4:00', 'anada' ),
            'indent'    => true
        ),

    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Additional Links', 'anada') ,
    'id' => esc_html__('h2', 'anada') ,
    'icon' => 'fas fa-heading',
    'subsection' => true,
    'fields' => array(

        array(
            'title'     => esc_html__( 'Heading', 'anada' ),
            'id'        => 'heading2',
            'type'      => 'text',
            'default'   => esc_html__( 'Additional Links', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Menu Location', 'anada' ),
            'id'        => 'addtional',
            'type'      => 'text',
            'default'   => esc_html__( 'Additional Links', 'anada' ),
            'readonly' => true,
            'indent'    => true
        ),
        
    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Connect With Us', 'anada') ,
    'id' => esc_html__('h3', 'anada') ,
    'icon' => 'fas fa-heading',
    'subsection' => true,
    'fields' => array(

        array(
            'title'     => esc_html__( 'Heading', 'anada' ),
            'id'        => 'heading3',
            'type'      => 'text',
            'default'   => esc_html__( 'Connect With Us', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Section One', 'anada' ),
            'id'        => 'se1',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'sicon1',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fab fa-facebook-f', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Link', 'anada' ),
            'id'        => 'sl1',
            'type'      => 'text',
            'default'   => esc_html__( '#', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Section Three', 'anada' ),
            'id'        => 'se2',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'sicon2',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fab fa-twitter', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Link', 'anada' ),
            'id'        => 'sl2',
            'type'      => 'text',
            'default'   => esc_html__( '#', 'anada' ),
            'indent'    => true
        ),

                array(
            'title'     => esc_html__( 'Section Three', 'anada' ),
            'id'        => 'se3',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'sicon3',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fab fa-pinterest', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Link', 'anada' ),
            'id'        => 'sl3',
            'type'      => 'text',
            'default'   => esc_html__( '#', 'anada' ),
            'indent'    => true
        ),

                array(
            'title'     => esc_html__( 'Section Four', 'anada' ),
            'id'        => 'se4',
            'type'      => 'section',
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'sicon4',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fab fa-dribbble', 'anada' ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Link', 'anada' ),
            'id'        => 'sl4',
            'type'      => 'text',
            'default'   => esc_html__( '#', 'anada' ),
            'indent'    => true
        ),


        
    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Language Switcher', 'anada') ,
    'id' => esc_html__('h4', 'anada') ,
    'icon' => 'fas fa-language',
    'subsection' => true,
    'fields' => array(

        array(
            'title'     => esc_html__( 'Image', 'anada' ),
            'id'        => 'lan_img',
            'type'      => 'media',
            'default'  => array(
                'url'=> get_template_directory_uri() . '/img/lan-eng.png'
                ), 
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Languages List', 'anada' ),
            'id'        => 'lan_list',
            'type'      => 'textarea',
            'default'   => '<li><a href="#">English</a></li><li><a href="#">Español</a></li><li><a href="#">Française</a></li>',
            'required'  => array( 'foot', 'equals', 1 ),
            'allowed_html' => array(
            'a' => array(
                'href' => array(),
                'title' => array()
            ),
            'br' => array(),
            'em' => array(),
            'strong' => array()
            ),
            'indent'    => true
        ),
    
    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Footer', 'anada') ,
    'id' => esc_html__('footer', 'anada') ,
    'icon' => 'far fa-arrow-alt-circle-down',
    'fields' => array(

        array(
            'title'     => esc_html__( 'Footer', 'anada' ),
            'subtitle'  => esc_html__( 'Enable to display Footer', 'anada' ),
            'id'        => 'foot',
            'type'      => 'switch',
            'on'        => esc_html__( 'Enabled', 'anada' ),
            'off'       => esc_html__( 'Disabled', 'anada' ),
            'default'   => 2,
        ),
	
    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Anada', 'anada') ,
    'id' => esc_html__('fs1', 'anada') ,
    'icon' => 'fas fa-link',
    'subsection' => true,
    'fields' => array(

        array(
            'title'     => esc_html__( 'Logo', 'anada' ),
            'id'        => 'footer_logo',
            'type'      => 'media',
            'default'  => array(
                'url'=> get_template_directory_uri() . '/img/logo.png'
                ), 
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Light Logo', 'anada' ),
            'id'        => 'footer_logo1',
            'type'      => 'media',
            'default'  => array(
                'url'=> get_template_directory_uri() . '/img/logo-light.png'
                ), 
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Footer Text', 'anada' ),
            'id'        => 'f_text',
            'type'      => 'textarea',
            'default'   => esc_html__( '&copy; Copyright 2024. Anada WordPres Theme By WordPressRiver', 'anada' ),
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Description', 'anada' ),
            'id'        => 'f_des',
            'type'      => 'textarea',
            'default'   => esc_html__( 'Required honoured trifling eat pleasure man relation. Assurance yet bed was improving furniture man. Distrusts delighted ', 'anada' ),
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Menu Location', 'anada' ),
            'id'        => 'footer_menu_id',
            'type'      => 'text',
            'default'   => esc_html__( 'Footer Menu', 'anada' ),
            'readonly' => true,
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Usefull Link', 'anada') ,
    'id' => esc_html__('fs2', 'anada') ,
    'icon' => 'fas fa-link',
    'subsection' => true,
    'fields' => array(

        array(
            'title'     => esc_html__( 'Heading', 'anada' ),
            'id'        => 'f_heading',
            'type'      => 'text',
            'default'   => esc_html__( 'Usefull Links', 'anada' ),
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Menu Location', 'anada' ),
            'id'        => 'usefull',
            'type'      => 'text',
            'default'   => esc_html__( 'Usefull Links', 'anada' ),
            'readonly' => true,
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Services', 'anada') ,
    'id' => esc_html__('fs3', 'anada') ,
    'icon' => 'fas fa-link',
    'subsection' => true,
    'fields' => array(

        array(
            'title'     => esc_html__( 'Heading', 'anada' ),
            'id'        => 'f_heading1',
            'type'      => 'text',
            'default'   => esc_html__( 'Services', 'anada' ),
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Menu Location', 'anada' ),
            'id'        => 'services',
            'type'      => 'text',
            'default'   => esc_html__( 'Services', 'anada' ),
            'readonly' => true,
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Contact Info', 'anada') ,
    'id' => esc_html__('fs4', 'anada') ,
    'icon' => 'fas fa-link',
    'subsection' => true,
    'fields' => array(

        array(
            'title'     => esc_html__( 'Heading', 'anada' ),
            'id'        => 'f_heading2',
            'type'      => 'text',
            'default'   => esc_html__( 'Contact Info', 'anada' ),
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Description', 'anada' ),
            'id'        => 'f_des1',
            'type'      => 'textarea',
            'default'   => esc_html__( 'Possible offering at contempt mr distance stronger an. Attachment excellence announcing', 'anada' ),
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Info One Title', 'anada' ),
            'id'        => 'f_info1',
            'type'      => 'text',
            'default'   => esc_html__( 'Email:', 'anada' ),
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Info One', 'anada' ),
            'id'        => 'f_info3',
            'type'      => 'text',
            'default'   => esc_html__( 'sales@creativedigital.tech', 'anada' ),
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),


        array(
            'title'     => esc_html__( 'Info Two Title', 'anada' ),
            'id'        => 'f_info2',
            'type'      => 'text',
            'default'   => esc_html__( 'Contact:', 'anada' ),
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Info Two', 'anada' ),
            'id'        => 'f_info4',
            'type'      => 'text',
            'default'   => esc_html__( '+44-20-7328-4499', 'anada' ),
            'required'  => array( 'foot', 'equals', 1 ),
            'indent'    => true
        ),

        array(
            'title'     => esc_html__( 'Section One', 'anada' ),
            'id'        => 'fse1',
            'type'      => 'section',
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'fsicon1',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fab fa-facebook-f', 'anada' ),
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

        array(
            'title'     => esc_html__( 'Link', 'anada' ),
            'id'        => 'fsl1',
            'type'      => 'text',
            'default'   => esc_html__( '#', 'anada' ),
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

        array(
            'title'     => esc_html__( 'Section Three', 'anada' ),
            'id'        => 'fse2',
            'type'      => 'section',
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'fsicon2',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fab fa-twitter', 'anada' ),
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

        array(
            'title'     => esc_html__( 'Link', 'anada' ),
            'id'        => 'fsl2',
            'type'      => 'text',
            'default'   => esc_html__( '#', 'anada' ),
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

                array(
            'title'     => esc_html__( 'Section Three', 'anada' ),
            'id'        => 'fse3',
            'type'      => 'section',
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'fsicon3',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fab fa-pinterest', 'anada' ),
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

        array(
            'title'     => esc_html__( 'Link', 'anada' ),
            'id'        => 'fsl3',
            'type'      => 'text',
            'default'   => esc_html__( '#', 'anada' ),
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

                array(
            'title'     => esc_html__( 'Section Four', 'anada' ),
            'id'        => 'fse4',
            'type'      => 'section',
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

        array(
            'title'     => esc_html__( 'Icon Class', 'anada' ),
            'id'        => 'fsicon4',
            'description' => esc_html__( 'Paste Font-Aweosme Icon Class', 'anada' ),
            'type'      => 'text',
            'default'   => esc_html__( 'fab fa-youtube', 'anada' ),
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

        array(
            'title'     => esc_html__( 'Link', 'anada' ),
            'id'        => 'fsl4',
            'type'      => 'text',
            'default'   => esc_html__( '#', 'anada' ),
            'indent'    => true,
            'required'  => array( 'foot', 'equals', 1 ),
        ),

    )
));

Redux::setSection($opt_name, array(
    'title' => esc_html__('Styling', 'anada') ,
    'id' => esc_html__('anada_color', 'anada') ,
    'icon' => 'fas fa-edit',
    'fields' => array(
    array(
            'id'        => 'main_color_anada',
            'title'     => esc_html__( 'Main Theme Color', 'anada' ),
            'subtitle'  => esc_html__( 'The main color of the site.', 'anada' ),
            'type'      => 'select',
            'options'   => array(
                '2'     => esc_html__( 'Sky Blue', 'anada' ),
                '1'     => esc_html__( 'Strong Blue', 'anada' ),
                '3'     => esc_html__( 'Orange', 'anada' ),
                '4'     => esc_html__( 'Pink', 'anada' ),
                '5'     => esc_html__( 'Green', 'anada' ),
                '6'     => esc_html__( 'Purple', 'anada' ),
                '7'     => esc_html__( 'Custom Colors', 'anada' ),
            ),
            'default'   => '1',
            'indent'    => true,
        ),

    array(
            'title'     => esc_html__( 'Custom Color Option', 'anada' ),
            'id'        => 'customcolors',
            'type'      => 'section',
            'indent'    => true,
            'required'  => array( 'main_color_anada', 'equals', '7' ),
        ),

    array(
            'title'     => esc_html__( 'Choose Main Theme Color', 'anada' ),
            'id'        => 'colorcode',
            'type'      => 'color',
            'default'  => '#086AD8',
            'validate' => 'color',
            'transparent' => false,
            'required'  => array( 'main_color_anada', 'equals', '7' ),
        ),

    array(
        'title'     => esc_html__( 'Choose Theme Gradient Color', 'anada' ),
        'id'       => 'color-gra',
        'type'     => 'color_gradient',
        'default'  => array(
            'from' => 'rgba(9,70,139,1)',
            'to'   => 'rgba(30,132,246,1)', 
        ),
    'transparent' => false,
    'required'  => array( 'main_color_anada', 'equals', '7' ),
    ),
)
));