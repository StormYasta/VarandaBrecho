<?php
if (!defined('ABSPATH')) { exit; }
function varanda_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', array('height'=>450,'width'=>450,'flex-height'=>true,'flex-width'=>true));
    add_theme_support('woocommerce', array('product_grid'=>array('default_columns'=>3,'min_columns'=>2,'max_columns'=>4)));
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
    add_theme_support('automatic-feed-links');
    register_nav_menus(array('primary'=>__('Menu principal','varanda-brecho')));
}
add_action('after_setup_theme','varanda_setup');
function varanda_assets() {
    wp_enqueue_style('varanda-theme', get_stylesheet_uri(), array(), wp_get_theme()->get('Version'));
    wp_enqueue_style('varanda-store', get_template_directory_uri().'/assets/store.css', array('varanda-theme'), wp_get_theme()->get('Version'));
    wp_enqueue_style('varanda-topbar', get_template_directory_uri().'/assets/topbar.css', array('varanda-store'), wp_get_theme()->get('Version'));
    wp_enqueue_style('varanda-pages', get_template_directory_uri().'/assets/pages.css', array('varanda-topbar'), wp_get_theme()->get('Version'));
    wp_enqueue_script('varanda-topbar', get_template_directory_uri().'/assets/topbar.js', array(), wp_get_theme()->get('Version'), true);
}
add_action('wp_enqueue_scripts','varanda_assets');
function varanda_shop_url() { return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/#colecao'); }
function varanda_logo_url() { $id=get_theme_mod('custom_logo'); return $id ? wp_get_attachment_image_url($id,'full') : get_template_directory_uri().'/assets/logo-laranja.avif'; }
function varanda_cart_count() { return function_exists('WC') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0; }
function varanda_cart_fragment($fragments) { $fragments['span.varanda-count']='<span class="varanda-count">'.esc_html(varanda_cart_count()).'</span>'; return $fragments; }
add_filter('woocommerce_add_to_cart_fragments','varanda_cart_fragment');
// Keep WooCommerce templates and checkout native, without copying their internals.
function varanda_woo_wrappers() {
    remove_action('woocommerce_before_main_content','woocommerce_output_content_wrapper',10);
    remove_action('woocommerce_after_main_content','woocommerce_output_content_wrapper_end',10);
    add_action('woocommerce_before_main_content','varanda_woo_start',10);
    add_action('woocommerce_after_main_content','varanda_woo_end',10);
    remove_action('woocommerce_sidebar','woocommerce_get_sidebar',10);
}
add_action('after_setup_theme','varanda_woo_wrappers',20);
function varanda_woo_start() { echo '<main id="conteudo" class="wrap wp-content">'; }
function varanda_woo_end() { echo '</main>'; }

function varanda_page_url($slug) { $page=get_page_by_path($slug); return $page && $page->post_status==='publish' ? get_permalink($page) : home_url('/'.$slug.'/'); }
function varanda_product_help_link() { echo '<p class="text-link"><a href="'.esc_url(varanda_page_url('contato')).'">Precisa de ajuda? Fale conosco</a></p>'; }
add_action('woocommerce_single_product_summary','varanda_product_help_link',45);

require_once get_template_directory().'/inc/pieces.php';
require_once get_template_directory().'/inc/campaigns.php';
