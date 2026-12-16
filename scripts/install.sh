#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

URL="${SITE_URL:-http://localhost:${WP_PORT:-8090}}"
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-admin}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@example.com}"

docker compose up -d db wordpress
echo "Ожидание WordPress..."
for i in $(seq 1 60); do
  if docker compose run --rm cli wp core version >/dev/null 2>&1; then break; fi
  sleep 2
done

wp() { docker compose run --rm cli wp "$@"; }

if ! wp core is-installed >/dev/null 2>&1; then
  wp core install --url="$URL" --title="ДЕПО-ТВЕРЬ.РФ" --admin_user="$ADMIN_USER" --admin_password="$ADMIN_PASS" --admin_email="$ADMIN_EMAIL" --skip-email
fi

wp language core install ru_RU --activate || true
wp option update timezone_string "Europe/Moscow"
wp option update date_format "d.m.Y"
wp option update time_format "H:i"
wp option update blogdescription "Учебный центр: обучение рабочим профессиям в Твери"
wp option update default_comment_status closed

wp theme install hello-elementor || true
wp plugin install elementor --activate || true
wp theme activate depo-tver
wp plugin activate depo-core depo-sveden depo-cabinet
wp plugin delete hello akismet >/dev/null 2>&1 || true

wp depo seed
wp depo cabinet-seed
wp rewrite structure '/%postname%/' --hard
wp rewrite flush --hard

echo
echo "Готово: $URL  (админка: $URL/wp-admin, $ADMIN_USER / $ADMIN_PASS)"
