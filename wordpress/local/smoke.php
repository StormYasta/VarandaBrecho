<?php
if (!defined('WP_CLI') || !WP_CLI) exit;
function vb_assert($ok,$label) {
    if (!$ok) WP_CLI::error($label);
    WP_CLI::log('OK: '.$label);
}
vb_assert(wp_get_environment_type()==='local','ambiente local');
vb_assert(get_stylesheet()==='varanda-brecho','tema ativo');
vb_assert(class_exists('WooCommerce'),'WooCommerce ativo');
vb_assert(shortcode_exists('varanda_contato') && shortcode_exists('varanda_sobre'),'shortcodes de atendimento e institucional');
vb_assert(post_type_exists('va_ticket') && post_type_exists('va_question'),'registros administrativos');
foreach (array('shop','cart','checkout','myaccount') as $page) vb_assert(wc_get_page_id($page)>0 && get_post_status(wc_get_page_id($page))==='publish','página '.$page);
foreach (array('sobre','contato') as $slug) vb_assert((bool)get_page_by_path($slug),'página '.$slug);
foreach (array('BLAZER','VESTIDO','CAMISA','JEANS','BOLSA','SAIA') as $sku) {
    $p=wc_get_product(wc_get_product_id_by_sku('VAR-DEMO-'.$sku));
    vb_assert($p && $p->get_manage_stock() && $p->get_stock_quantity()===1 && $p->get_sold_individually() && $p->get_backorders()==='no','estoque único '.$sku);
    vb_assert($p->get_image_id()>0 && $p->get_attribute('pa_tamanho')!=='','imagem e tamanho '.$sku);
}
WP_CLI::success('Smoke test de dados concluído.');
