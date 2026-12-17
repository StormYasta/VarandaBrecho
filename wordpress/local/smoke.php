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
// Check the campaign feature without changing saved options or media.
vb_assert(function_exists('varanda_campaign_public_slides') && function_exists('varanda_render_campaigns'),'funções de campanhas');
$demo=wc_get_product(wc_get_product_id_by_sku('VAR-DEMO-BLAZER'));
$image=$demo->get_image_id();
$campaign=array('active'=>1,'image'=>$image,'title'=>'Campanha de teste','text'=>'Novos garimpos','button'=>'Explorar','url'=>'/loja/');
$second=array_merge($campaign,array('title'=>'Segunda campanha'));
$bad=array_merge($campaign,array('image'=>0));
$config=array('enabled'=>1,'slides'=>array($second,$bad,array_merge($campaign,array('active'=>0)),$campaign));
$slides=varanda_campaign_public_slides($config);
vb_assert(count($slides)===2 && $slides[0]['title']==='Segunda campanha' && $slides[1]['title']==='Campanha de teste','campanhas ativas e ordem');
vb_assert(varanda_campaign_public_slides(array_merge($config,array('enabled'=>0)))===array(),'carrossel desligado mantém fallback');
vb_assert(varanda_campaign_public_slides(array('enabled'=>1,'slides'=>array($bad)))===array(),'campanha incompleta não aparece');
vb_assert(count(varanda_campaign_sanitize(array('enabled'=>1,'slides'=>array_fill(0,8,$campaign)),false)['slides'])===6,'limite de seis campanhas');
foreach (array('javascript:alert(1)','data:text/html,test','//example.org','https://user:pass@example.org') as $url) vb_assert(varanda_campaign_url($url)==='','link inseguro rejeitado');
vb_assert(varanda_campaign_url('/loja/')==='/loja/' && varanda_campaign_url('https://example.org/colecao')==='https://example.org/colecao','links de campanha válidos');
$override=function(){return array('enabled'=>0,'slides'=>array());};
add_filter('pre_option_varanda_campaigns',$override);
ob_start(); $rendered=varanda_render_campaigns(); $markup=ob_get_clean();
remove_filter('pre_option_varanda_campaigns',$override);
vb_assert($rendered===false && $markup==='','renderização desativada não interfere no hero original');
$override=function() use($config){return $config;};
add_filter('pre_option_varanda_campaigns',$override);
ob_start(); $rendered=varanda_render_campaigns(); $markup=ob_get_clean();
remove_filter('pre_option_varanda_campaigns',$override);
vb_assert($rendered===true && substr_count($markup,'data-campaign-slide aria-label=')===2 && strpos($markup,'data-campaign-controls')!==false,'renderização com dois banners');
WP_CLI::success('Smoke test de dados concluído.');
