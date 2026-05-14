<?php 
if( class_exists( 'ReduxFrameworkPlugin' ) ) { 
// Output Customize CSS
function anada_customize_css() { 
    global $anada_options; if ($anada_options['main_color_anada'] == 7) {
?>
	<style>
    .color-customizer a.opener {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.color-customizer .text-theme {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

/*Bootsnav Css*/

.navbar .side .widget .contact li .icon i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar .quote-btn a {
  border: 2px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.attr-nav ul.cart-list li.total a {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0;
}

.attr-nav ul.cart-list li.total a:hover {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0 !important;
}

nav.navbar.bootsnav li.dropdown ul.dropdown-menu > li > a .badge {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.attr-nav > ul > li > a span.badge {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.navbar.bg-dark .top-search {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0;
}

.navbar .side .widget li a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.navbar .side .widget.social li a:hover {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0;
}

.navbar .side .address li .icon i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.side .widget ul.link li a {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.bootsnav .share.dark ul > li > a {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.bootsnav .share ul > li > a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.navbar-default.bootsnav.navbar-fixed-light::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.navbar-default.bootsnav.navbar-fixed-light a.navbar-brand::before {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.bootsnav ul.nav > li > a.active {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.bootsnav.active-bg ul.nav > li > a.active {
  background: <?php echo esc_html($anada_options['colorcode']); ?> !important;
}

nav.navbar.bootsnav.active-border ul.nav > li > a.active::before {
  border-bottom: 3px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.bootsnav ul.nav > li.active > a {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.bootsnav.active-full ul.nav > li > a.active,
nav.navbar.bootsnav.active-full ul.nav > li > a:hover {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0 !important;
}


nav.navbar.bootsnav ul.nav > li > a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.bootsnav ul.navbar-right li.dropdown ul.dropdown-menu li a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

 nav.navbar.bootsnav ul.navbar-left li.dropdown ul.dropdown-menu li a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.bootsnav ul.dropdown-menu.megamenu-content .content ul.menu-col li a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.bootsnav.navbar-sidebar ul.nav > li > a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

nav.navbar.bootsnav ul.nav li.dropdown > ul.dropdown-menu li:hover > a {
  background-color: transparent !important;
  color: <?php echo esc_html($anada_options['colorcode']); ?> !important;
}

.attr-nav > ul > li.contact i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.attr-nav.menu li:last-child a {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0;
}

.attr-nav.button li a i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

/*Responsive.css*/

@media only screen and (min-width: 768px) and (max-width: 991px) {
  .project-items-area .gallery-content .mix-item-menu button.active {
    color: <?php echo esc_html($anada_options['colorcode']); ?>;
  }
}


/*Style.Css*/

.bg-theme {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.gradient-bg {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.shadow.theme::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0;
}

.shadow.theme-hard::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0;
}

.btn-gray.border {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn-gray.border:hover {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
  border: 2px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn.btn-light.effect:hover, 
.btn.btn-light.effect:focus {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
  border: 2px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn-sanadard {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn-sanadard i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.bg-theme .btn-sanadard:hover,
.bg-dark .btn-sanadard:hover,
.bg-gradient .btn-sanadard:hover,
.shadow .btn-sanadard:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}


.bg-gradient {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn-theme {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
  border: 2px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn-theme.border {
  color: <?php echo esc_html($anada_options['colorcode']); ?> !important;
  border: 2px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn-theme.border:hover {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
  border: 2px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn-theme.effect:hover, 
.btn-theme.effect:focus {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0;
  border: 2px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn-gradient,
.btn-gradient:focus {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn-gradient:hover {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.btn-simple {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.attr-nav > a.btn-theme.effect:hover, 
.attr-nav > a.btn-theme.effect, 
.attr-nav > a.btn-theme.effect:focus {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0;
  border: 2px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.attr-nav.social li a {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.site-heading h4 {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.site-heading h4::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.site-heading.clean h2 span {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.site-heading h2 span {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.site-heading h2 span {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.rectangular-shape::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.circular-shape::after {
  border: 50px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.top-bar-area .info li i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.top-bar-area .button a {
  border: 2px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.banner-area h2 strong::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.video-play-button {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.video-play-button.theme:before,
.video-play-button.theme:after {
  background: <?php echo esc_html($anada_options['colorcode']); ?> repeat scroll 0 0;
}


.video-play-button i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.about-area .heading h4 {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.about-area .heading h4::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.about-area .items-box .info > h5 {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.about-area .items-box .info ul li h5::after {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.center-tabs .nav-tabs li a.active::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.center-tabs .nav-tabs li a.active::before {
  border: 2px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.center-tabs .tab-content {
  border-top: 3px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.about-area .items-box .about-tabs .nav-tabs li.nav-item a.active::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.about-area .items-box .about-tabs .nav-tabs li.nav-item a.active {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.choseus-items .info ul li i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.our-features-area .feature-items .item {
  border-bottom: 3px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.our-features-area .feature-items.feature-carousel.owl-carousel .owl-dot.active span::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.feature-box .item .bottom a {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}


.feature-box .feature-2-col-carousel.owl-carousel .owl-dot.active span::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.services-area .services-items.services-carousel.owl-carousel .owl-dot.active span::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.services-single-area .services-content .row ul li::after {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.services-single-area .services-sidebar .sidebar-item li a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.services-single-area .services-sidebar .sidebar-item li.active a {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.services-single-area .services-sidebar .sidebar-item ul.contact li .icon i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.services-list-area .services-list-items a i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.choseus-area .info h5 {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.works-process-items .item .info span {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.works-process-items .item .icon span {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.team-items .mail i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.our-team-area .team-items .thumb .social li a {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.team-single-area .right-info span {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.testimonials-area .testimonial-items .carousel-item i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.testimonial-items span {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.project-items-area .gallery-content .mix-item-menu button.active::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.projects-area .projects-items .info li {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.projects-area .projects-items .projects-carousel.owl-carousel .owl-dot.active span::after {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.case-details-area .case-basic {
  border-bottom: 3px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.case-details-area .case-basic .item i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.case-details-info ul li::after {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.case-details-area .case-single-carousel .owl-nav .owl-prev, 
.case-details-area .case-single-carousel .owl-nav .owl-next {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.our-story-area .story-items .item span {
  border: 4px solid <?php echo esc_html($anada_options['colorcode']); ?>;

}

.pricing-items .pricing-header .icon::before {
  border: 1px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.pricing-items .pricing-header .icon i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.pricing-items .pricing-header .icon .shape-top .shape {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.pricing-items .pricing-header .icon .shape-bottom .shape {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.pricing-items .pricing-header .icon .shape-bottom .shape {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.blog-area .blog-items .info .meta i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.blog-area .sidebar .title h4::after {
  border-bottom: 1px solid <?php echo esc_html($anada_options['colorcode']); ?>;
}

.blog-area .sidebar input[type="submit"]:hover {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0;
}

.blog-area .sidebar .sidebar-item li a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.sidebar-item.recent-post .meta-title i {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.sidebar-item.recent-post li a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.sidebar-item.tags ul li a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.blog-area.single .item .content-box span {
  background: <?php echo esc_html($anada_options['colorcode']); ?> none repeat scroll 0 0;
}

.blog-area .item blockquote::after {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.blog-area .blog-content .share li a {
  display: inline-block;
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.blog-area.single .post-pagi-area a {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.blog-area.single .post-pagi-area a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.comments-info a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.comments-form button:hover {
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.login-area .content .sign-up a {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

footer .f-items .f-item.link li a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

footer .footer-bottom ul li a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

footer .footer-bottom p a {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.tagcloud a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

#wp-calendar a, a:active, a:focus, a:hover {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.wp-calendar-nav-prev a,
.wp-calendar-nav-next a {
  color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

input[type="submit"],
.wp-block-search__button{
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.button-fix {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

body.dark-layout .contact-area .left-item .info-items::before {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

body.dark-layout .works-process-items .item .icon span {
  background: <?php echo esc_html($anada_options['colorcode']); ?>;
}

/*Gradient Colors*/

.features-list .item {
  background: linear-gradient(to bottom, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%,<?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.services-area .services-items .item::after {
  background: linear-gradient(to bottom,<?php echo esc_html($anada_options['color-gra']['from']); ?> 0%,<?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.pricing-area .pricing-item::after {
  background: linear-gradient(to bottom, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%,<?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.btn-gradient:hover {
  background-image: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.btn-simple:after {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.banner-area.rectangular-shape::after {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 47%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

body.dark-layout .btn-simple {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.btn-gradient,
.btn-gradient:focus {
  background-image: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.banner-area .content form button {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.center-tabs .nav-tabs li a.active {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.skill-items .progress-box .progress .progress-bar {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.services-single-area .services-sidebar .sidebar-item .sidebar-title {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.works-process-items .item .icon i {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.our-team-area .team-items .info .social ul {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.our-team-area .team-items .item .info > a {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.projects-area .projects-items .item-effect a {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.our-story-area .story-items .single-item:first-child .item span,
.our-story-area .story-items .single-item .item:hover span {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.blog-area .sidebar button[type="submit"] {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.comments-form button {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.contact-area .left-item .info-items .item .icon i {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
  -webkit-background-clip: text;
}

.contact-area form button i {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.login-area .content button {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.demo-area.demo-conten .single-item a span {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.gradient-bg {
  background-image: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.bg-gradient {
  background-image: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
  background-color: <?php echo esc_html($anada_options['colorcode']); ?>;
}

.about-area .video img {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.our-features-area .feature-items .item > i,
.our-features-area .feature-items .item .icon i {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
  -webkit-background-clip: text;
}

.feature-box .item .bottom > i {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
  -webkit-background-clip: text;
}

.services-area .services-items .item > i {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
}

.fun-factor-area .item .timer {
  background: linear-gradient(90deg, <?php echo esc_html($anada_options['color-gra']['from']); ?> 0%, <?php echo esc_html($anada_options['color-gra']['to']); ?> 100%);
  -webkit-background-clip: text;
}
 	</style>

<?php }
}

  
add_action('wp_head', 'anada_customize_css');
}
?>