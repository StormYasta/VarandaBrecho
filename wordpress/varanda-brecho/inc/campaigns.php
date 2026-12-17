<?php
if (!defined('ABSPATH')) exit;

define('VARANDA_CAMPAIGN_LIMIT', 6);
define('VARANDA_CAMPAIGN_OPTION', 'varanda_campaigns');

function varanda_campaign_defaults() {
    return array('active'=>0, 'image'=>0, 'mobile_image'=>0, 'title'=>'', 'text'=>'', 'alt'=>'', 'button'=>'', 'url'=>'');
}
function varanda_campaign_scalar($value) {
    return is_string($value) || is_numeric($value) ? (string)$value : '';
}
function varanda_campaign_image_id($value) {
    $id=absint(varanda_campaign_scalar($value));
    return $id && wp_attachment_is_image($id) && wp_get_attachment_image_url($id,'large') ? $id : 0;
}
function varanda_campaign_clean_text($value,$length,$multiline=false) {
    $value=varanda_campaign_scalar($value);
    $value=$multiline?sanitize_textarea_field($value):sanitize_text_field($value);
    return wp_html_excerpt($value,$length,'');
}
function varanda_campaign_url($value) {
    $url=trim(varanda_campaign_scalar($value));
    if ($url==='' || preg_match('/[\x00-\x20\x7f\\\\]/',$url)) return '';
    // A relative path must stay on this site; reject protocol-relative addresses.
    if ($url[0]==='/') return isset($url[1]) && $url[1]==='/' ? '' : esc_url_raw($url,array('http','https'));
    $parts=wp_parse_url($url);
    if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme']) ||
        !in_array(strtolower($parts['scheme']),array('http','https'),true) ||
        isset($parts['user']) || isset($parts['pass'])) return '';
    return esc_url_raw($url,array('http','https'));
}
function varanda_campaign_sanitize($input,$notify=true) {
    $out=array('enabled'=>0,'slides'=>array());
    if (!is_array($input)) return $out;
    $out['enabled']=empty($input['enabled'])?0:1;
    $slides=isset($input['slides']) && is_array($input['slides']) ? array_slice($input['slides'],0,VARANDA_CAMPAIGN_LIMIT) : array();
    foreach ($slides as $raw) {
        if (!is_array($raw)) continue;
        $s=varanda_campaign_defaults();
        $s['active']=empty($raw['active'])?0:1;
        $s['image']=varanda_campaign_image_id($raw['image']??0);
        $s['mobile_image']=varanda_campaign_image_id($raw['mobile_image']??0);
        $s['title']=varanda_campaign_clean_text($raw['title']??'',100);
        $s['text']=varanda_campaign_clean_text($raw['text']??'',320,true);
        $s['alt']=varanda_campaign_clean_text($raw['alt']??'',160);
        $s['button']=varanda_campaign_clean_text($raw['button']??'',45);
        $s['url']=varanda_campaign_url($raw['url']??'');
        $position=count($out['slides'])+1;
        if ($s['active'] && (!$s['image'] || $s['title']==='')) {
            $s['active']=0;
            if ($notify) add_settings_error(VARANDA_CAMPAIGN_OPTION,'varanda_campaign_incomplete_'.$position,
                sprintf('O banner %d ficou desativado: selecione uma imagem principal e informe um título.',$position),'warning');
        }
        if ($notify && varanda_campaign_scalar($raw['url']??'')!=='' && $s['url']==='') {
            add_settings_error(VARANDA_CAMPAIGN_OPTION,'varanda_campaign_url_'.$position,
                sprintf('O link do banner %d foi removido. Use um caminho do site ou um endereço http(s) válido.',$position),'warning');
        }
        $out['slides'][]=$s;
    }
    return $out;
}
function varanda_campaign_settings() {
    return varanda_campaign_sanitize(get_option(VARANDA_CAMPAIGN_OPTION,array()),false);
}
function varanda_campaign_public_slides($config=null) {
    $config=$config===null?varanda_campaign_settings():varanda_campaign_sanitize($config,false);
    if (!$config['enabled']) return array();
    return array_values(array_filter($config['slides'],function($slide){return $slide['active'] && $slide['image'] && $slide['title']!=='';}));
}

add_action('admin_init',function(){
    register_setting('varanda_campaign_group',VARANDA_CAMPAIGN_OPTION,array(
        'type'=>'array','sanitize_callback'=>'varanda_campaign_sanitize','default'=>array('enabled'=>0,'slides'=>array())
    ));
});
add_action('admin_menu',function(){
    $hook=add_theme_page('Banners e campanhas','Banners e campanhas','manage_options','varanda-campaigns','varanda_campaign_admin_page');
    if ($hook) add_action('admin_enqueue_scripts',function($screen) use($hook){
        if ($hook!==$screen) return;
        wp_enqueue_media();
        $version=wp_get_theme()->get('Version');
        wp_enqueue_style('varanda-campaign-admin',get_template_directory_uri().'/assets/campaign-admin.css',array(),$version);
        wp_enqueue_script('varanda-campaign-admin',get_template_directory_uri().'/assets/campaign-admin.js',array('jquery'),$version,true);
    });
});

function varanda_campaign_admin_name($index,$field) {
    return VARANDA_CAMPAIGN_OPTION.'[slides]['.$index.']['.$field.']';
}
function varanda_campaign_admin_media($index,$field,$id,$label) {
    $preview=$id?wp_get_attachment_image_url($id,'medium'):'';
    ?>
    <div class="varanda-campaign-media" data-media>
      <strong><?php echo esc_html($label); ?></strong>
      <input type="hidden" name="<?php echo esc_attr(varanda_campaign_admin_name($index,$field)); ?>" data-field="<?php echo esc_attr($field); ?>" value="<?php echo esc_attr($id); ?>" data-media-id>
      <div class="varanda-campaign-media-preview">
        <img data-media-preview<?php if ($preview) echo ' src="'.esc_url($preview).'"'; ?> alt="" <?php if (!$preview) echo 'hidden'; ?>>
        <span data-media-empty<?php if ($preview) echo ' hidden'; ?>>Nenhuma imagem selecionada</span>
      </div>
      <p class="varanda-campaign-media-actions">
        <button type="button" class="button" data-media-select>Selecionar imagem</button>
        <button type="button" class="button-link-delete" data-media-remove<?php if (!$preview) echo ' hidden'; ?>>Remover imagem</button>
      </p>
    </div>
    <?php
}
function varanda_campaign_admin_row($index,$slide) {
    $s=array_merge(varanda_campaign_defaults(),$slide);
    $name=function($field) use($index) {return esc_attr(varanda_campaign_admin_name($index,$field));};
    ?>
    <section class="varanda-campaign-card" data-banner>
      <div class="varanda-campaign-card-head">
        <h2 data-banner-title>Banner <?php echo esc_html(is_numeric($index)?(string)((int)$index+1):''); ?></h2>
        <div class="varanda-campaign-card-actions">
          <button type="button" class="button" data-move-up>Subir</button>
          <button type="button" class="button" data-move-down>Descer</button>
          <button type="button" class="button-link-delete" data-remove-banner>Remover banner</button>
        </div>
      </div>
      <label class="varanda-campaign-active"><input type="hidden" name="<?php echo $name('active'); ?>" value="0" data-field="active"><input type="checkbox" name="<?php echo $name('active'); ?>" value="1" data-field="active" <?php checked($s['active'],1); ?>> Exibir este banner</label>
      <div class="varanda-campaign-admin-grid">
        <?php varanda_campaign_admin_media($index,'image',$s['image'],'Imagem principal'); ?>
        <?php varanda_campaign_admin_media($index,'mobile_image',$s['mobile_image'],'Imagem para celular (opcional)'); ?>
      </div>
      <div class="varanda-campaign-fields">
        <label>Título <input class="regular-text" type="text" data-field="title" name="<?php echo $name('title'); ?>" maxlength="100" value="<?php echo esc_attr($s['title']); ?>" placeholder="Ex.: Novos garimpos de verão"></label>
        <label>Descrição (opcional) <textarea data-field="text" name="<?php echo $name('text'); ?>" maxlength="320" rows="3"><?php echo esc_textarea($s['text']); ?></textarea></label>
        <label>Texto alternativo da imagem <input class="regular-text" type="text" data-field="alt" name="<?php echo $name('alt'); ?>" maxlength="160" value="<?php echo esc_attr($s['alt']); ?>" placeholder="Descreva o conteúdo visual para quem não vê a foto"></label>
        <div class="varanda-campaign-admin-grid">
          <label>Texto do botão (opcional) <input class="regular-text" type="text" data-field="button" name="<?php echo $name('button'); ?>" maxlength="45" value="<?php echo esc_attr($s['button']); ?>" placeholder="Ex.: Ver coleção"></label>
          <label>Link do botão (opcional) <input class="regular-text" type="text" inputmode="url" data-field="url" name="<?php echo $name('url'); ?>" value="<?php echo esc_attr($s['url']); ?>" placeholder="https://... ou /loja/"></label>
        </div>
      </div>
      <div class="varanda-campaign-copy-preview" aria-label="Prévia do conteúdo">
        <small>Prévia do conteúdo</small>
        <strong data-preview-title></strong>
        <span data-preview-text></span>
        <span class="varanda-campaign-preview-button" data-preview-button hidden></span>
      </div>
    </section>
    <?php
}
function varanda_campaign_admin_page() {
    if (!current_user_can('manage_options')) return;
    $settings=varanda_campaign_settings();
    ?>
    <div class="wrap varanda-campaign-admin" data-campaign-admin data-limit="<?php echo esc_attr(VARANDA_CAMPAIGN_LIMIT); ?>">
      <h1>Banners e campanhas</h1>
      <p>Personalize a abertura da página inicial. Os produtos e as demais seções da loja continuam iguais.</p>
      <?php settings_errors(); ?>
      <form method="post" action="options.php">
        <?php settings_fields('varanda_campaign_group'); ?>
        <div class="varanda-campaign-master">
          <label><input type="hidden" name="<?php echo esc_attr(VARANDA_CAMPAIGN_OPTION); ?>[enabled]" value="0"><input type="checkbox" name="<?php echo esc_attr(VARANDA_CAMPAIGN_OPTION); ?>[enabled]" value="1" <?php checked($settings['enabled'],1); ?>> <strong>Ativar carrossel da página inicial</strong></label>
          <p class="description">Se estiver desligado ou não houver banners ativos completos, a abertura original da Varanda será exibida. Os banners cadastrados são preservados ao desligar o carrossel.</p>
        </div>
        <p>Cadastre até <?php echo esc_html(VARANDA_CAMPAIGN_LIMIT); ?> banners. Para exibir um banner, informe o título, escolha uma imagem principal e marque a opção de exibição. Preferimos fotos próximas do formato quadrado, sem textos importantes nas bordas. A imagem de celular é opcional.</p>
        <div data-banner-list>
          <?php foreach ($settings['slides'] as $index=>$slide) varanda_campaign_admin_row($index,$slide); ?>
        </div>
        <template data-banner-template><?php varanda_campaign_admin_row('__INDEX__',varanda_campaign_defaults()); ?></template>
        <p><button type="button" class="button button-secondary" data-add-banner>Adicionar banner</button> <span data-banner-count role="status"></span></p>
        <p class="description">Use Subir/Descer para ordenar. Remover um banner só retira sua configuração desta página: não exclui a foto da Biblioteca de mídia. Salve para aplicar as alterações no site.</p>
        <?php submit_button('Salvar campanhas'); ?>
        <p><a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener">Abrir página inicial em outra aba</a></p>
      </form>
    </div>
    <?php
}

add_action('wp_enqueue_scripts',function(){
    if (!is_front_page() || !varanda_campaign_public_slides()) return;
    $version=wp_get_theme()->get('Version');
    wp_enqueue_style('varanda-campaign',get_template_directory_uri().'/assets/campaign.css',array('varanda-pages'),$version);
    wp_enqueue_script('varanda-campaign',get_template_directory_uri().'/assets/campaign.js',array(),$version,true);
},20);

function varanda_render_campaigns() {
    $slides=varanda_campaign_public_slides();
    if (!$slides) return false;
    $count=count($slides);
    ?>
    <section class="varanda-campaign-carousel" data-campaign-carousel aria-label="Campanhas da Varanda Brechó">
      <h1 class="varanda-campaign-sr">Campanhas da Varanda Brechó</h1>
      <div class="varanda-campaign-slides">
        <?php foreach ($slides as $i=>$slide):
          $alt=$slide['alt']!==''?$slide['alt']:get_post_meta($slide['image'],'_wp_attachment_image_alt',true);
          $mobile_src=$slide['mobile_image']?wp_get_attachment_image_url($slide['mobile_image'],'large'):'';
          $mobile_srcset=$slide['mobile_image']?wp_get_attachment_image_srcset($slide['mobile_image'],'large'):'';
          $label=$slide['button']!==''?$slide['button']:'Ver campanha';
          ?>
          <article class="varanda-campaign-slide" data-campaign-slide aria-label="<?php echo esc_attr(sprintf('Campanha %d de %d',$i+1,$count)); ?>">
            <div class="varanda-campaign-copy">
              <h2><?php echo esc_html($slide['title']); ?></h2>
              <?php if ($slide['text']!==''): ?><p><?php echo esc_html($slide['text']); ?></p><?php endif; ?>
              <?php if ($slide['url']!==''): ?><a class="btn" href="<?php echo esc_url($slide['url'],array('http','https')); ?>"><?php echo esc_html($label); ?></a><?php endif; ?>
            </div>
            <picture class="varanda-campaign-photo">
              <?php if ($mobile_src): ?><source media="(max-width: 750px)" srcset="<?php echo esc_attr($mobile_srcset?:$mobile_src); ?>" sizes="calc(100vw - 28px)"><?php endif; ?>
              <?php echo wp_get_attachment_image($slide['image'],'large',false,array(
                  'alt'=>$alt,'class'=>'varanda-campaign-image','loading'=>$i===0?'eager':'lazy',
                  'decoding'=>'async','fetchpriority'=>$i===0?'high':'auto','sizes'=>'(max-width: 750px) calc(100vw - 28px), (max-width: 1208px) 48vw, 530px'
              )); ?>
            </picture>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if ($count>1): ?>
      <div class="varanda-campaign-controls" data-campaign-controls hidden aria-label="Navegação das campanhas">
        <button class="varanda-campaign-arrow" type="button" data-campaign-prev aria-label="Campanha anterior">‹</button>
        <div class="varanda-campaign-dots" aria-label="Selecionar campanha">
          <?php foreach ($slides as $i=>$slide): ?><button type="button" class="varanda-campaign-dot" data-campaign-dot="<?php echo esc_attr($i); ?>" aria-label="<?php echo esc_attr('Ir para campanha '.($i+1).': '.$slide['title']); ?>"><span aria-hidden="true"></span></button><?php endforeach; ?>
        </div>
        <button class="varanda-campaign-arrow" type="button" data-campaign-next aria-label="Próxima campanha">›</button>
        <span class="varanda-campaign-sr" data-campaign-status aria-live="polite" aria-atomic="true"></span>
      </div>
      <?php endif; ?>
    </section>
    <?php
    return true;
}
