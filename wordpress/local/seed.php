<?php
// Apenas dados de exemplo, executados por WP-CLI em ambiente local.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || !class_exists('WooCommerce')) {
    throw new RuntimeException('Seed permitido somente no WordPress local com WooCommerce.');
}
WC_Install::create_pages();
foreach (array('tamanho'=>'Tamanho','conservacao'=>'Conservação') as $slug=>$label) {
    $taxonomy=wc_attribute_taxonomy_name($slug);
    $attr_id=wc_attribute_taxonomy_id_by_name($taxonomy);
    if (!$attr_id) {
        $attr_id=wc_create_attribute(array('name'=>$label,'slug'=>$slug,'type'=>'select','order_by'=>'menu_order','has_archives'=>false));
        if (is_wp_error($attr_id)) throw new RuntimeException($attr_id->get_error_message());
    }
    if (!taxonomy_exists($taxonomy)) register_taxonomy($taxonomy, array('product'), array('hierarchical'=>false,'public'=>false));
}
function vb_seed_term($name,$taxonomy) {
    $term=term_exists($name,$taxonomy);
    if (!$term) $term=wp_insert_term($name,$taxonomy);
    if (is_wp_error($term)) throw new RuntimeException($term->get_error_message());
    return (int)(is_array($term)?$term['term_id']:$term);
}
function vb_seed_attribute($slug,$value) {
    $taxonomy=wc_attribute_taxonomy_name($slug);
    $attribute=new WC_Product_Attribute();
    $attribute->set_id(wc_attribute_taxonomy_id_by_name($taxonomy));
    $attribute->set_name($taxonomy);
    $attribute->set_options(array(vb_seed_term($value,$taxonomy)));
    $attribute->set_visible(true);
    $attribute->set_variation(false);
    return $attribute;
}
// SVGs são arquivos estáticos conhecidos do repositório. Não habilita upload de SVG pelo usuário.
function vb_seed_image($file,$name) {
    $source='/opt/varanda-demo-assets/'.$file.'.svg';
    if (!is_readable($source)) return 0;
    $uploads=wp_upload_dir();
    if ($uploads['error']) throw new RuntimeException($uploads['error']);
    $filename=wp_unique_filename($uploads['path'],'varanda-demo-'.$file.'.svg');
    $dest=trailingslashit($uploads['path']).$filename;
    if (!copy($source,$dest)) throw new RuntimeException('Falha ao copiar ilustração.');
    $id=wp_insert_attachment(array('post_mime_type'=>'image/svg+xml','post_title'=>$name.' — ilustração demonstrativa','post_status'=>'inherit','guid'=>trailingslashit($uploads['url']).$filename),$dest,0,true);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    update_attached_file($id,$dest);
    wp_update_attachment_metadata($id,array('width'=>400,'height'=>460,'file'=>_wp_relative_upload_path($dest),'sizes'=>array()));
    update_post_meta($id,'_wp_attachment_image_alt','Ilustração de '.$name);
    return $id;
}
$catalog=array(
 array('blazer','Blazer de alfaiataria','Blusas & casacos','M','89.90','Excelente','Blazer em tom areia, corte clássico e visual atemporal.'),
 array('vestido','Vestido verde oliva','Vestidos','P','69.90','Muito bom','Vestido leve, com cintura marcada e uma tonalidade natural.'),
 array('camisa','Camisa off-white','Blusas & casacos','G','49.90','Excelente','Camisa de visual delicado, ideal para composições versáteis.'),
 array('jeans','Jeans reto vintage','Calças & saias','38','79.90','Muito bom','Jeans de lavagem azul e modelagem reta.'),
 array('bolsa','Bolsa caramelo','Acessórios','Único','59.90','Excelente','Bolsa estruturada em tom caramelo, com alça curta.'),
 array('saia','Saia midi rosé','Calças & saias','M','45.90','Muito bom','Saia midi em tom rosé, com movimento suave.')
);
foreach ($catalog as [$file,$name,$cat,$size,$price,$condition,$description]) {
    $sku='VAR-DEMO-'.strtoupper($file);
    if (wc_get_product_id_by_sku($sku)) continue; // Não sobrescreve alterações de homologação.
    $p=new WC_Product_Simple();
    $p->set_name($name); $p->set_sku($sku); $p->set_status('publish');
    $p->set_regular_price($price); $p->set_manage_stock(true); $p->set_stock_quantity(1);
    $p->set_stock_status('instock'); $p->set_sold_individually(true); $p->set_backorders('no');
    $p->set_category_ids(array(vb_seed_term($cat,'product_cat')));
    $p->set_attributes(array(vb_seed_attribute('tamanho',$size),vb_seed_attribute('conservacao',$condition)));
    $p->set_short_description($description);
    $p->set_description($description.' Produto fictício de homologação; marca, composição, medidas e sinais de uso deverão ser confirmados.');
    $image=vb_seed_image($file,$name); if ($image) $p->set_image_id($image);
    $p->update_meta_data('_varanda_demo','yes');
    $p->save();
    WP_CLI::log('Criado: '.$name);
}
WP_CLI::success('Catálogo local preparado. Não importar este banco para produção.');
