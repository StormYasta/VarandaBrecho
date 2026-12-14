<?php
if (!defined('ABSPATH')) exit;
// Dados de segunda mão, preservando o cadastro nativo do WooCommerce.
function varanda_piece_fields() {
    return array(
        '_varanda_marca'=>array('Marca original','Marca da etiqueta, quando conhecida.'),
        '_varanda_composicao'=>array('Composição','Composição conforme etiqueta ou informação verificada.'),
        '_varanda_medidas'=>array('Medidas reais','Informe as medidas em centímetros, como busto, cintura, quadril e comprimento.'),
        '_varanda_sinais'=>array('Sinais de uso / defeitos','Descreva manchas, desgastes, reparos ou outros detalhes; não omita defeitos conhecidos.')
    );
}
add_action('woocommerce_product_options_general_product_data', function () {
    echo '<div class="options_group show_if_simple">';
    foreach (varanda_piece_fields() as $key=>$field) {
        woocommerce_wp_textarea_input(array('id'=>$key,'label'=>$field[0],'description'=>$field[1],'desc_tip'=>true));
    }
    echo '</div>';
});
add_action('woocommerce_admin_process_product_object', function ($product) {
    if (!current_user_can('edit_post',$product->get_id())) return;
    foreach (varanda_piece_fields() as $key=>$field) {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) continue;
        $value=sanitize_textarea_field(wp_unslash($_POST[$key]));
        if ($value==='') $product->delete_meta_data($key); else $product->update_meta_data($key,$value);
    }
});
add_filter('woocommerce_display_product_attributes', function ($attributes,$product) {
    foreach (varanda_piece_fields() as $key=>$field) {
        $value=$product->get_meta($key);
        if (is_string($value) && $value!=='') $attributes[$key]=array('label'=>$field[0],'value'=>nl2br(esc_html($value)));
    }
    return $attributes;
},10,2);
// A aba Informações adicionais só é exibida pelo WooCommerce quando há atributos/peso/dimensões.
// Garante a aba para peças que tenham nossos campos, mesmo sem os demais atributos.
add_filter('woocommerce_product_tabs', function ($tabs) {
    global $product;
    if (!($product instanceof WC_Product) || isset($tabs['additional_information'])) return $tabs;
    foreach (array_keys(varanda_piece_fields()) as $key) {
        if ($product->get_meta($key)!=='') {
            $tabs['additional_information']=array('title'=>'Informações adicionais','priority'=>20,'callback'=>'woocommerce_product_additional_information_tab');
            break;
        }
    }
    return $tabs;
},20);
function varanda_catalog_filters() {
    if (!function_exists('is_shop') || !(is_shop() || is_product_taxonomy() || is_search())) return;
    $term=isset($_GET['s'])&&is_string($_GET['s'])?sanitize_text_field(wp_unslash($_GET['s'])):'';
    $size=isset($_GET['filter_tamanho'])&&is_string($_GET['filter_tamanho'])?sanitize_title(wp_unslash($_GET['filter_tamanho'])):'';
    $sizes=taxonomy_exists('pa_tamanho')?get_terms(array('taxonomy'=>'pa_tamanho','hide_empty'=>true)):array();
    if (is_wp_error($sizes)) $sizes=array();
    $action=varanda_shop_url();
    if (is_product_taxonomy()) { $link=get_term_link(get_queried_object()); if (!is_wp_error($link)) $action=$link; }
    ?>
    <form class="varanda-catalog-filters" role="search" method="get" action="<?php echo esc_url($action); ?>">
      <?php if (!get_option('permalink_structure')) { $args=wp_parse_url($action,PHP_URL_QUERY); if ($args) { parse_str($args,$query); foreach ($query as $key=>$value) if (is_scalar($value)) echo '<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($value).'">'; } } ?>
      <label>Buscar peças<input type="search" name="s" value="<?php echo esc_attr($term); ?>" placeholder="Ex.: vestido"></label>
      <input type="hidden" name="post_type" value="product">
      <?php if ($sizes): ?><label>Tamanho<select name="filter_tamanho"><option value="">Todos os tamanhos</option><?php foreach ($sizes as $item): ?><option value="<?php echo esc_attr($item->slug); ?>" <?php selected($size,$item->slug); ?>><?php echo esc_html($item->name); ?></option><?php endforeach; ?></select></label><?php endif; ?>
      <button class="btn" type="submit">Filtrar</button><a class="text-link" href="<?php echo esc_url($action); ?>">Limpar</a>
    </form>
    <?php
}
add_action('woocommerce_before_shop_loop','varanda_catalog_filters',5);
add_action('woocommerce_no_products_found','varanda_catalog_filters',5);
