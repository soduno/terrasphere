#!/usr/bin/env bash
set -euo pipefail

cd /srv/apps/terrasphere
exec 9>.git/terrasphere-deploy.lock
flock -n 9 || { echo "Another deployment is running" >&2; exit 1; }

echo "==> Updating main"
if [[ "$(git branch --show-current)" != main || -n "$(git status --porcelain)" ]]; then
  echo "Expected a clean checkout of main in $PWD" >&2
  exit 1
fi
git pull --ff-only origin main
if [[ "$(git rev-parse HEAD)" != "$(git rev-parse FETCH_HEAD)" ]]; then
  echo "Server has local commits ahead of origin/main" >&2
  exit 1
fi

compose=(docker compose -f compose.yaml -f compose.prod.yml)
echo "==> Building production assets"
"${compose[@]}" run --rm -T frontend sh -c 'npm ci && npm run build'

echo "==> Starting TerraSphere"
"${compose[@]}" up -d --wait --wait-timeout 120 mysql
# The app entrypoint installs Composer dependencies before starting PHP-FPM.
"${compose[@]}" up -d --build --no-deps --force-recreate app caddy
timeout 120 "${compose[@]}" exec -T app sh -c '
  until grep -q "^php-fpm" /proc/1/comm; do sleep 1; done
'

echo "==> Running migrations"
"${compose[@]}" exec -T app php artisan migrate --force --no-interaction

address=$("${compose[@]}" port caddy 80)
for path in / /admin/login; do
  echo "==> Checking $path"
  curl -fsS --retry 15 --retry-all-errors --retry-delay 2 --max-time 5 \
    -o /dev/null "http://$address$path"
done
echo "==> Deployed $(git rev-parse --short HEAD)"
