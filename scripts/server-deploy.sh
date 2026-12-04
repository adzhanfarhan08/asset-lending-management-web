#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
if [ -f "$SCRIPT_DIR/docker-compose.prod.yml" ]; then
    cd "$SCRIPT_DIR"
else
    cd "$SCRIPT_DIR/.."
fi

# Langkah 1: .env idempotent tanpa mencetak secret
[ -f .env ] || cp .env.example .env

PG_USER=$(docker exec db-postgres sh -c 'printf "%s" "${POSTGRES_USER:-postgres}"')
PG_PASS=$(docker exec db-postgres sh -c 'printf "%s" "${POSTGRES_PASSWORD:-}"')
RD_PASS=$(docker exec db-redis sh -c 'printf "%s" "${REDIS_PASSWORD:-}"' 2>/dev/null || true)

if [ -z "$RD_PASS" ]; then
    RD_PASS=$(docker exec db-redis sh -c '
        for f in /usr/local/etc/redis/redis.conf /etc/redis/redis.conf /data/redis.conf; do
            if [ -f "$f" ]; then
                val=$(awk "/^[[:space:]]*requirepass[[:space:]]+/ {print \$2; exit}" "$f" | tr -d "\"'\''\r")
                if [ -n "$val" ]; then
                    printf "%s" "$val"
                    exit 0
                fi
            fi
        done
    ' 2>/dev/null || true)
fi

if [ -n "$RD_PASS" ] && docker exec -e REDISCLI_AUTH="$RD_PASS" db-redis redis-cli ping 2>/dev/null | grep -q PONG; then
    REDIS_OK=1
elif docker exec db-redis redis-cli ping 2>/dev/null | grep -q PONG; then
    REDIS_OK=1
    RD_PASS=""
else
    REDIS_OK=0
fi

PG_USER="$PG_USER" PG_PASS="$PG_PASS" RD_PASS="$RD_PASS" REDIS_OK="$REDIS_OK" python3 -c '
import base64
import os
import pathlib
import re
import secrets

p = pathlib.Path(".env")
txt = p.read_text()

def upsert(content: str, key: str, val: str) -> str:
    pattern = re.compile(rf"^{re.escape(key)}=.*$", re.MULTILINE)
    line = f"{key}={val}"
    if pattern.search(content):
        return pattern.sub(lambda _: line, content, count=1)
    if content and not content.endswith("\n"):
        content += "\n"
    return content + line + "\n"

pg_user = os.environ["PG_USER"]
pg_pass = os.environ["PG_PASS"]
rd_pass = os.environ["RD_PASS"]
redis_ok = os.environ["REDIS_OK"]

txt = upsert(txt, "DB_USERNAME", pg_user)
if pg_pass:
    txt = upsert(txt, "DB_PASSWORD", pg_pass)

if redis_ok == "1":
    txt = upsert(txt, "CACHE_STORE", "redis")
    txt = upsert(txt, "SESSION_DRIVER", "redis")
    txt = upsert(txt, "REDIS_PASSWORD", rd_pass if rd_pass else "null")
else:
    m_rd = re.search(r"^REDIS_PASSWORD=(.*)$", txt, re.MULTILINE)
    cur_rd = m_rd.group(1).strip().strip("\"\x27") if m_rd else ""
    if cur_rd in ("", "null"):
        txt = upsert(txt, "CACHE_STORE", "database")
        txt = upsert(txt, "SESSION_DRIVER", "database")

m_key = re.search(r"^APP_KEY=(.*)$", txt, re.MULTILINE)
cur_key = m_key.group(1).strip() if m_key else ""
if not cur_key:
    app_key = "base64:" + base64.b64encode(secrets.token_bytes(32)).decode()
    txt = upsert(txt, "APP_KEY", app_key)

p.write_text(txt)
'

# Langkah 2: Database asset_lending idempotent
docker exec -e PG_USER="$PG_USER" db-postgres sh -c 'psql -U "$PG_USER" -d postgres -tc "SELECT 1 FROM pg_database WHERE datname = '\''asset_lending'\''" | grep -q 1 || psql -U "$PG_USER" -d postgres -c "CREATE DATABASE asset_lending;"'

# Langkah 3: Docker up (image-based, tanpa build di VPS)
docker compose -f docker-compose.prod.yml up -d --remove-orphans

# Langkah 4: Migrasi & Conditional Seed
docker compose -f docker-compose.prod.yml exec -T app php artisan migrate --force
USER_COUNT=$(docker compose -f docker-compose.prod.yml exec -T app php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();' | tr -d '[:space:]')
if [ "$USER_COUNT" = "0" ]; then
    docker compose -f docker-compose.prod.yml exec -T app php artisan db:seed --force
fi

# Langkah 5: Optimize
docker compose -f docker-compose.prod.yml exec -T app php artisan optimize

# Langkah 6: Nginx Gateway
if [ -f gateway-assetlending.conf ]; then
    cp gateway-assetlending.conf /opt/production/nginx-gateway/conf.d/assetlending.conf
else
    cp docker/nginx/gateway-assetlending.conf /opt/production/nginx-gateway/conf.d/assetlending.conf
fi
docker exec nginx-gateway nginx -t
docker exec nginx-gateway nginx -s reload
