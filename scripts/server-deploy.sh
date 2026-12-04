#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

upsert_env() {
    local key="$1"
    local val="$2"
    ENV_KEY="$key" ENV_VAL="$val" python3 -c '
import os, pathlib, re
key = os.environ["ENV_KEY"]
val = os.environ["ENV_VAL"]
p = pathlib.Path(".env")
txt = p.read_text()
pattern = re.compile(rf"^{re.escape(key)}=.*$", re.MULTILINE)
line = f"{key}={val}"
if pattern.search(txt):
    txt = pattern.sub(lambda _: line, txt, count=1)
else:
    if txt and not txt.endswith("\n"):
        txt += "\n"
    txt += line + "\n"
p.write_text(txt)
'
}

# Langkah 1: .env idempotent tanpa mencetak secret
if [ ! -f .env ]; then
    cp .env.example .env
fi

PG_USER=$(docker exec db-postgres printenv POSTGRES_USER || echo admin)
PG_PASS=$(docker exec db-postgres printenv POSTGRES_PASSWORD || true)
RD_PASS=$(docker exec db-redis printenv REDIS_PASSWORD 2>/dev/null || true)

upsert_env "DB_USERNAME" "$PG_USER"
if [ -n "$PG_PASS" ]; then
    upsert_env "DB_PASSWORD" "$PG_PASS"
fi
if [ -n "$RD_PASS" ]; then
    upsert_env "REDIS_PASSWORD" "$RD_PASS"
fi

if grep -qE '^APP_KEY=$' .env || ! grep -qE '^APP_KEY=' .env; then
    if command -v openssl >/dev/null 2>&1; then
        APP_KEY_VAL="base64:$(openssl rand -base64 32)"
    else
        APP_KEY_VAL="base64:$(python3 -c 'import base64, secrets; print(base64.b64encode(secrets.token_bytes(32)).decode())')"
    fi
    upsert_env "APP_KEY" "$APP_KEY_VAL"
fi

# Langkah 2: Database asset_lending idempotent
docker exec -e PG_USER="$PG_USER" db-postgres sh -c 'psql -U "$PG_USER" -d postgres -tc "SELECT 1 FROM pg_database WHERE datname = '\''asset_lending'\''" | grep -q 1 || psql -U "$PG_USER" -d postgres -c "CREATE DATABASE asset_lending;"'

# Langkah 3: Docker build & up
docker compose build
docker compose up -d --remove-orphans

# Langkah 4: Migrasi & Conditional Seed
docker compose exec -T app php artisan migrate --force
USER_COUNT=$(docker compose exec -T app php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();' | tr -d '[:space:]')
if [ "$USER_COUNT" = "0" ]; then
    docker compose exec -T app php artisan db:seed --force
fi

# Langkah 5: Optimize
docker compose exec -T app php artisan optimize

# Langkah 6: Nginx Gateway
cp docker/nginx/gateway-assetlending.conf /opt/production/nginx-gateway/conf.d/assetlending.conf
docker exec nginx-gateway nginx -t
docker exec nginx-gateway nginx -s reload
