#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

RAW_VERSION="${1:-${RELEASE_VERSION:-$(git describe --tags --abbrev=0 2>/dev/null || printf 'dev')}}"
VERSION="${RAW_VERSION#v}"
ZIP_FILE="release-v${VERSION}.zip"

if [[ "${SKIP_COMPOSER:-0}" != "1" ]]; then
    if command -v docker >/dev/null 2>&1 && [[ -f docker-compose.yml ]]; then
        docker compose exec -T app composer install --no-dev --optimize-autoloader --no-interaction
    else
        composer install --no-dev --optimize-autoloader --no-interaction
    fi
fi

if [[ "${SKIP_ASSET_BUILD:-0}" != "1" ]]; then
    if command -v docker >/dev/null 2>&1 && [[ -f docker-compose.yml ]]; then
        docker compose exec -T node npm ci
        docker compose exec -T node npm run build
    elif command -v npm >/dev/null 2>&1; then
        npm ci
        npm run build
    elif [[ -f public/build/manifest.json ]]; then
        echo "npm tidak tersedia; memakai public/build yang sudah ada." >&2
    else
        echo "npm tidak tersedia dan public/build belum ada. Build aset lebih dulu." >&2
        exit 1
    fi
fi

if ! command -v zip >/dev/null 2>&1; then
    echo "Perintah zip tidak ditemukan. Pasang zip sebelum membuat arsip." >&2
    exit 1
fi

rm -f "$ZIP_FILE"

PATHS=(
    .env.example
    artisan
    composer.json
    composer.lock
    README.md
    app
    bootstrap
    config
    database
    docs
    lang
    public
    resources
    routes
    scripts
    storage
)

[[ -f package.json ]] && PATHS+=(package.json)
[[ -f vite.config.js ]] && PATHS+=(vite.config.js)

zip -rq "$ZIP_FILE" "${PATHS[@]}" \
    -x 'database/*.sqlite' \
    -x 'storage/app/backups/*.sql.gz' \
    -x 'storage/app/public/*' \
    -x 'storage/app/private/*' \
    -x 'storage/logs/*.log' \
    -x 'storage/framework/cache/data/*' \
    -x 'storage/framework/sessions/*' \
    -x 'storage/framework/views/*' \
    -x 'public/hot'

echo "Arsip dibuat: $ZIP_FILE"
