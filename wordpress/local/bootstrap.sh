#!/usr/bin/env sh
set -eu
cd "$(dirname "$0")/../.."
test -f .env || { echo 'Crie .env a partir de .env.example e configure as senhas.' >&2; exit 1; }
docker compose up -d --build
docker compose exec -T --user www-data wordpress sh /opt/varanda-local/install.sh
printf '\nLoja: http://127.0.0.1:%s/\nPainel: http://127.0.0.1:%s/wp-admin/\n' "$(docker compose port wordpress 80 | awk -F: '{print $NF}')" "$(docker compose port wordpress 80 | awk -F: '{print $NF}')"
