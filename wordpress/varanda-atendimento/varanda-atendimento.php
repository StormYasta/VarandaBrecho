<?php
/**
 * Plugin Name: Varanda Atendimento
 * Description: Atendimento privado e perguntas moderadas dos produtos WooCommerce.
 * Version: 0.3.1
 * Requires PHP: 8.0
 */
if (!defined('ABSPATH')) exit;

function va_register_types() {
    $caps = array();
    foreach (array('edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts') as $cap) $caps[$cap]='manage_options';
    foreach (array('va_ticket'=>'Atendimentos','va_question'=>'Perguntas de produtos') as $type=>$label) {
        register_post_type($type,array('label'=>$label,'public'=>false,'show_ui'=>true,'show_in_rest'=>false,'supports'=>array('title','editor'),'capabilities'=>$caps,'map_meta_cap'=>false,'menu_icon'=>$type==='va_ticket'?'dashicons-email':'dashicons-format-chat'));
    }
}
add_action('init','va_register_types');
function va_activate() {
    foreach (array('sobre'=>array('Sobre nós','[varanda_sobre]'),'contato'=>array('Fale conosco','[varanda_contato]')) as $slug=>$data) {
        if (!get_page_by_path($slug)) wp_insert_post(array('post_type'=>'page','post_status'=>'publish','post_name'=>$slug,'post_title'=>$data[0],'post_content'=>$data[1]));
    }
}
register_activation_hook(__FILE__,'va_activate');
function va_settings_fields() { return array('name'=>'Nome empresarial / fornecedor','document'=>'CPF ou CNPJ, quando aplicável','address'=>'Endereço físico','email'=>'E-mail de atendimento','phone'=>'Telefone / WhatsApp'); }
function va_sanitize_settings($input) {
    $out=array();
    foreach (va_settings_fields() as $key=>$label) {
        $v=is_array($input)&&isset($input[$key])&&is_string($input[$key])?$input[$key]:'';
        $out[$key]=$key==='email'?sanitize_email($v):sanitize_text_field($v);
    }
    return $out;
}
add_action('admin_init',function(){register_setting('va_settings','va_details',array('type'=>'array','sanitize_callback'=>'va_sanitize_settings','default'=>array()));});
add_action('admin_menu',function(){add_options_page('Varanda Atendimento','Varanda Atendimento','manage_options','varanda-atendimento','va_settings_page');});
function va_settings_page() {
    if (!current_user_can('manage_options')) return;
    $o=get_option('va_details',array());
    echo '<div class="wrap"><h1>Varanda Atendimento</h1><p>Preencha os dados reais antes de iniciar vendas. O e-mail recebe notificações dos protocolos; os registros ficam no painel.</p><form method="post" action="options.php">';
    settings_fields('va_settings');
    foreach (va_settings_fields() as $key=>$label) {
        echo '<p><label>'.esc_html($label).'<br><input class="regular-text" type="'.($key==='email'?'email':'text').'" name="va_details['.esc_attr($key).']" value="'.esc_attr($o[$key]??'').'"></label></p>';
    }
    submit_button(); echo '</form></div>';
}
function va_url($slug) {
    $page=get_page_by_path($slug);
    return $page && $page->post_status==='publish' ? get_permalink($page) : home_url('/'.$slug.'/');
}
function va_value($key) { return isset($_POST[$key]) && is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : ''; }
function va_result($anchor,$status,$id=0) {
    $url=$id?get_permalink($id):va_url('contato');
    wp_safe_redirect(add_query_arg('va_status',$status,$url).'#'.$anchor,303); exit;
}
function va_rate_limit($kind) {
    $ip=isset($_SERVER['REMOTE_ADDR'])&&is_string($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'unknown';
    $key='va_rate_'.substr(hash_hmac('sha256',$kind.'|'.$ip,wp_salt('nonce')),0,40);
    if (get_transient($key)) return false;
    set_transient($key,1,MINUTE_IN_SECONDS); return true;
}
function va_form_fields($kind,$product_id=0) {
    wp_nonce_field('va_'.$kind,'va_nonce',false);
    echo '<input type="hidden" name="action" value="va_'.$kind.'"><input type="hidden" name="product_id" value="'.esc_attr($product_id).'"><div class="varanda-hp" aria-hidden="true"><label>Deixe em branco<input name="website" tabindex="-1" autocomplete="off"></label></div>';
}
function va_notice() {
    $status=isset($_GET['va_status'])&&is_string($_GET['va_status'])?sanitize_key(wp_unslash($_GET['va_status'])):'';
    $messages=array('sent'=>'Solicitação registrada. A loja poderá consultá-la no painel. Se você informou um e-mail no atendimento, a confirmação será enviada quando o serviço de e-mail estiver configurado.','invalid'=>'Não foi possível validar os dados. Confira os campos e tente novamente.','rate'=>'Aguarde um minuto antes de tentar novamente.','error'=>'Não foi possível registrar a solicitação. Tente novamente ou utilize outro canal de atendimento.');
    if (isset($messages[$status])) echo '<p class="notice" role="status">'.esc_html($messages[$status]).'</p>';
}
function va_subjects(){return array('Dúvidas sobre produtos','Pedido e entrega','Troca, devolução ou cancelamento','Reclamação','Outros');}
function va_contact_shortcode() {
    $o=get_option('va_details',array()); ob_start(); ?>
    <div class="contact-grid" id="atendimento"><section class="editorial"><p>Dúvidas, pedidos, reclamações, trocas, devoluções ou cancelamentos? Envie uma mensagem.</p>
    <?php va_notice(); ?>
    <form class="store-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php va_form_fields('contact'); ?>
    <div class="form-grid"><label>Nome<input name="name" required maxlength="100" autocomplete="name"></label><label>E-mail<input name="email" type="email" required maxlength="150" autocomplete="email"></label></div>
    <label>Assunto<select name="subject" required><option value="">Selecione</option><?php foreach(va_subjects() as $s) echo '<option>'.esc_html($s).'</option>'; ?></select></label>
    <label>Número do pedido (opcional)<input name="order" maxlength="40"></label>
    <label>Mensagem<textarea name="message" required minlength="5" maxlength="2000" rows="5"></textarea></label>
    <p>Os dados informados serão usados para tratar sua solicitação. Não informe senhas ou dados de cartão. <?php if(get_privacy_policy_url()) echo '<a href="'.esc_url(get_privacy_policy_url()).'">Política de privacidade</a>'; ?></p>
    <button class="btn" type="submit">Enviar mensagem</button></form></section>
    <aside class="contact-card"><h2>Identificação e contato</h2><a href="https://www.instagram.com/varanda_brechomais/" rel="noopener" target="_blank">Instagram · @varanda_brechomais ↗</a><dl>
    <?php foreach(va_settings_fields() as $key=>$label){$v=$o[$key]??'';echo '<dt>'.esc_html($label).'</dt><dd>'.($v?esc_html($v):'A confirmar antes da operação comercial').'</dd>';} ?>
    </dl></aside></div>
    <?php return ob_get_clean();
}
add_shortcode('varanda_contato','va_contact_shortcode');
add_shortcode('varanda_sobre',function(){ob_start(); ?><section class="editorial about-manifesto"><h2>O encanto do garimpo.</h2><p>A Varanda nasce da ideia de que uma roupa não precisa ser nova para ter valor, nem acompanhar as tendências do momento para expressar personalidade.</p>
<p>Acreditamos na possibilidade de atribuir novos sentidos às coisas, prolongar histórias e construir outras formas de se relacionar com a moda e o consumo.</p>
<p>Em uma sociedade marcada pela produção acelerada, pelo consumo excessivo e pela obsolescência programada, escolher a moda circular também é uma forma de questionar essa lógica. É se contrapor à ideia de que tudo precisa ser constantemente substituído para continuar tendo valor.</p>
<p>Mas nossa escolha não é apenas ambiental. É também social. Reconhecemos que a indústria da moda está inserida em relações de produção marcadas por desigualdades, exploração do trabalho e concentração de riqueza. Por isso, acreditamos que consumir de maneira mais consciente envolve olhar para além das vitrines: compreender de onde vêm as coisas, como são produzidas e quais relações sustentam esse mercado.</p>
<p>Na Varanda, cada peça é uma oportunidade de fazer diferente. De encontrar beleza no que já existe, valorizar a diversidade de estilos e democratizar o acesso a roupas e acessórios, sem abrir mão da qualidade, da personalidade e da expressão individual. Porque sustentabilidade também é prolongar a vida das coisas, questionar a lógica do descarte e reconhecer que um mundo mais justo passa, necessariamente, pela maneira como produzimos, consumimos e compartilhamos.</p>
<p class="about-signature">Varanda Brechó — novas histórias para peças que ainda têm muito a contar.</p><div class="about-actions"><a class="btn secondary" href="<?php echo esc_url(va_url('contato')); ?>">Fale conosco</a></div></section><?php return ob_get_clean();});
function va_submit_contact() {
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST') va_result('atendimento','invalid');
    $name=sanitize_text_field(va_value('name')); $email=sanitize_email(va_value('email')); $subject=sanitize_text_field(va_value('subject')); $order=sanitize_text_field(va_value('order')); $message=sanitize_textarea_field(va_value('message'));
    if (!wp_verify_nonce(va_value('va_nonce'),'va_contact') || va_value('website')!=='' || !$name || !is_email($email) || !in_array($subject,va_subjects(),true) || strlen($name)>400 || strlen($email)>150 || strlen($order)>160 || strlen($message)<5 || strlen($message)>8000) va_result('atendimento','invalid');
    if (!va_rate_limit('contact')) va_result('atendimento','rate');
    $id=wp_insert_post(array('post_type'=>'va_ticket','post_status'=>'private','post_title'=>wp_slash($subject),'post_content'=>wp_slash("Nome: ".$name."\nE-mail: ".$email."\nPedido: ".$order."\n\n".$message)),true);
    if (is_wp_error($id)||!$id) va_result('atendimento','error');
    $protocol='VA-'.$id; $o=get_option('va_details',array()); $to=$o['email']??'';
    if (is_email($to)) {
        wp_mail($to,'Novo atendimento '.$protocol,'Uma solicitação foi registrada. Consulte o painel administrativo: '.admin_url('post.php?post='.$id.'&action=edit'));
        wp_mail($email,'Varanda Brechó — confirmação '.$protocol,'Recebemos sua solicitação. Guarde o protocolo '.$protocol.' para acompanhar o atendimento.');
    }
    va_result('atendimento','sent');
}
add_action('admin_post_va_contact','va_submit_contact'); add_action('admin_post_nopriv_va_contact','va_submit_contact');
function va_questions() {
    if (!function_exists('is_product')||!is_product()) return;
    $id=get_the_ID();
    $questions=get_posts(array('post_type'=>'va_question','post_status'=>'publish','numberposts'=>30,'meta_key'=>'va_product','meta_value'=>$id,'orderby'=>'date','order'=>'DESC'));
    echo '<section class="varanda-questions" id="perguntas"><h2>Perguntas sobre o produto</h2><p>Tire dúvidas sobre medidas, conservação e outros detalhes da peça.</p>';
    va_notice();
    $shown=0;
    foreach ($questions as $q) {
        if (trim(wp_strip_all_tags($q->post_content))==='') continue;
        echo '<article><h3>'.esc_html($q->post_title).'</h3><div><strong>Resposta da loja:</strong> '.wp_kses_post(wpautop($q->post_content)).'</div></article>'; $shown++;
    }
    if (!$shown) echo '<p class="qa-empty">Ainda não há perguntas respondidas.</p>';
    ?><form class="store-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php va_form_fields('question',$id); ?>
    <label>Sua pergunta<textarea name="message" required minlength="5" maxlength="240" rows="4"></textarea></label>
    <p>Não inclua dados pessoais. A pergunta será publicada somente após moderação e resposta da loja. Para assuntos de pedidos, utilize o <a href="<?php echo esc_url(va_url('contato')); ?>">atendimento privado</a>.</p>
    <button class="btn" type="submit">Enviar pergunta</button></form></section><?php
}
add_action('woocommerce_after_single_product_summary','va_questions',15);
function va_submit_question(){
    $id=absint(va_value('product_id'));
    if (!$id||get_post_type($id)!=='product'||get_post_status($id)!=='publish') va_result('atendimento','invalid');
    $message=sanitize_textarea_field(va_value('message'));
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST'||!wp_verify_nonce(va_value('va_nonce'),'va_question')||va_value('website')!==''||strlen($message)<5||strlen($message)>960) va_result('perguntas','invalid',$id);
    if(!va_rate_limit('question')) va_result('perguntas','rate',$id);
    $q=wp_insert_post(array('post_type'=>'va_question','post_status'=>'pending','post_title'=>wp_slash($message),'post_content'=>'','meta_input'=>array('va_product'=>$id)),true);
    if(is_wp_error($q)||!$q) va_result('perguntas','error',$id);
    va_result('perguntas','sent',$id);
}
add_action('admin_post_va_question','va_submit_question'); add_action('admin_post_nopriv_va_question','va_submit_question');
add_action('add_meta_boxes_va_question',function(){add_meta_box('va_product_ref','Produto e moderação',function($post){$id=absint(get_post_meta($post->ID,'va_product',true)); echo '<p>Produto: '.esc_html(get_the_title($id)).' (#'.esc_html($id).')</p><p>O título é a pergunta. Revise e remova dados pessoais. Escreva a resposta no editor e publique somente quando estiver pronta.</p>';},'va_question','side');});
