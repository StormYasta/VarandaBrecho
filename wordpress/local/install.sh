#!/usr/bin/env sh
set -eu
cd /var/www/html
i=0
until test -f wp-config.php && wp core version >/dev/null 2>&1; do
  i=$((i+1)); test "$i" -lt 90 || { echo 'WordPress não ficou pronto.' >&2; exit 1; }; sleep 2
done
if ! wp core is-installed; then
  wp core install --url="$WP_LOCAL_URL" --title="Varanda Brechó" --admin_user="$WP_ADMIN_USER" --admin_password="$WP_ADMIN_PASSWORD" --admin_email="$WP_ADMIN_EMAIL" --skip-email
fi
wp language core install pt_BR --activate
if ! wp plugin is-installed woocommerce; then
  if [ -n "${WC_VERSION:-}" ]; then wp plugin install woocommerce --version="$WC_VERSION"; else wp plugin install woocommerce; fi
fi
wp plugin activate woocommerce
wp option update blog_public 0
wp option update timezone_string America/Sao_Paulo
wp option update woocommerce_currency BRL
wp option update woocommerce_default_country BR
wp option update woocommerce_manage_stock yes
wp option update woocommerce_hide_out_of_stock_items yes
wp option update woocommerce_coming_soon no
wp option update woocommerce_calc_taxes no
wp eval-file /opt/varanda-local/seed.php
# WooCommerce não precisa ser carregado neste comando administrativo de troca de tema.
wp --skip-plugins theme activate varanda-brecho
wp theme list --fields=name,status,version
if [ "$(wp option get stylesheet)" != "varanda-brecho" ] || [ "$(wp option get template)" != "varanda-brecho" ]; then
  echo 'Falha ao ativar o tema Varanda; confira a listagem acima.' >&2
  exit 1
fi
# Activate the custom plugin after switching the theme and running WooCommerce setup.
wp --skip-plugins=woocommerce plugin activate varanda-atendimento
wp plugin is-active varanda-atendimento || { echo 'Varanda Atendimento não está ativo.' >&2; exit 1; }
wp eval 'if (!shortcode_exists("varanda_sobre") || !shortcode_exists("varanda_contato")) { WP_CLI::error("Shortcodes do atendimento indisponíveis."); }'
wp rewrite structure '/%postname%/' 
wp rewrite flush
# Standard local Apache rules; do not overwrite an existing .htaccess.
if [ ! -f .htaccess ] || [ ! -s .htaccess ]; then
  cat > .htaccess <<'HTACCESS'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
HTACCESS
fi
wp core version
wp plugin list --fields=name,status,version
