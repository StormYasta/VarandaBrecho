#!/usr/bin/env sh
set -eu
cd "$(dirname "$0")/../.."
test -f .env || { echo 'Crie .env a partir de .env.example e configure as senhas.' >&2; exit 1; }
docker compose up -d --build
docker compose exec -T --user www-data wordpress sh -eu -s <<'IN_CONTAINER'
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
wp theme activate varanda-brecho
wp plugin activate varanda-atendimento
wp option update blog_public 0
wp option update timezone_string America/Sao_Paulo
wp option update woocommerce_currency BRL
wp option update woocommerce_default_country BR
wp option update woocommerce_manage_stock yes
wp option update woocommerce_hide_out_of_stock_items yes
wp option update woocommerce_coming_soon no
wp option update woocommerce_calc_taxes no
wp eval-file /opt/varanda-local/seed.php
wp rewrite structure '/%postname%/' --hard
wp rewrite flush --hard
wp core version
wp plugin list --fields=name,status,version
IN_CONTAINER
printf '\nLoja: http://127.0.0.1:%s/\nPainel: http://127.0.0.1:%s/wp-admin/\n' "$(docker compose port wordpress 80 | awk -F: '{print $NF}')" "$(docker compose port wordpress 80 | awk -F: '{print $NF}')"
