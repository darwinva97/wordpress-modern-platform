#!/usr/bin/env sh
set -eu

docker compose run --rm wp-cli --allow-root db reset --yes
docker compose run --rm wp-cli --allow-root core install \
  --url="${WP_HOME:-http://localhost:8080}" \
  --title="${APP_NAME:-WordPress Modern Platform}" \
  --admin_user="${WP_ADMIN_USER:-admin}" \
  --admin_password="${WP_ADMIN_PASSWORD:-password}" \
  --admin_email="${WP_ADMIN_EMAIL:-admin@example.test}"
docker compose run --rm wp-cli --allow-root project import
docker compose run --rm wp-cli --allow-root project flush
