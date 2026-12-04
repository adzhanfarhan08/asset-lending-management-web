NVM_NODE_BIN := $(shell ls -d $(HOME)/.nvm/versions/node/*/bin 2>/dev/null | sort -V | tail -n 1)
ifneq ($(NVM_NODE_BIN),)
export PATH := $(NVM_NODE_BIN):$(PATH)
endif

.DEFAULT_GOAL := help

DEPLOY_HOST ?= 163.61.58.247
DEPLOY_USER ?= overflowxyz
DEPLOY_PORT ?= 58287
DEPLOY_DIR ?= /opt/production/asset-lending-management-web
DEPLOY_BRANCH ?= main
DEPLOY_REPO ?= $(shell git remote get-url origin 2>/dev/null)

.PHONY: help setup install dev serve vite build migrate seed fresh test lint lint-check clear deploy server-deploy docker-down docker-logs

help: ## Tampilkan daftar target yang tersedia
	@awk 'BEGIN {FS = ":.*##"; printf "Usage: make <target>\n\nTargets:\n"} /^[a-zA-Z0-9_-]+:.*?##/ { printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2 }' $(MAKEFILE_LIST)

setup: ## Setup awal projek (install, .env, key:generate, migrate --seed)
	composer install
	npm install
	@if [ ! -f .env ]; then cp .env.example .env; fi
	php artisan key:generate
	php artisan migrate --seed

install: ## Install dependensi PHP dan Node.js
	composer install
	npm install

dev: ## Jalankan development server (composer dev)
	composer dev

serve: ## Jalankan PHP built-in server
	php artisan serve

vite: ## Jalankan Vite dev server
	npm run dev

build: ## Build aset frontend untuk production
	npm run build

migrate: ## Jalankan database migration
	php artisan migrate

seed: ## Jalankan database seeder
	php artisan db:seed

fresh: ## Reset dan jalankan ulang migration beserta seeder
	php artisan migrate:fresh --seed

test: ## Jalankan test suite (composer test)
	composer test

lint: ## Format kode PHP menggunakan Laravel Pint
	./vendor/bin/pint

lint-check: ## Cek formatting kode PHP tanpa mengubah file
	./vendor/bin/pint --test

clear: ## Bersihkan seluruh cache aplikasi Laravel
	php artisan optimize:clear

deploy: ## Deploy one-command dari branch main ke VPS (idempotent)
	ssh -o BatchMode=yes -o ConnectTimeout=10 -p $(DEPLOY_PORT) $(DEPLOY_USER)@$(DEPLOY_HOST) 'if [ ! -d "$(DEPLOY_DIR)/.git" ]; then git clone -b $(DEPLOY_BRANCH) "$(DEPLOY_REPO)" "$(DEPLOY_DIR)"; else cd "$(DEPLOY_DIR)" && git fetch origin && git checkout $(DEPLOY_BRANCH) && git pull --ff-only origin $(DEPLOY_BRANCH); fi && cd "$(DEPLOY_DIR)" && make server-deploy'

server-deploy: ## Eksekusi build, env, migrasi, seed awal, dan reload Nginx di VPS
	@if [ ! -f .env ]; then \
		cp .env.example .env; \
		python3 -c 'import subprocess, re, pathlib; pg_env = subprocess.check_output(["docker", "inspect", "-f", "{{range .Config.Env}}{{println .}}{{end}}", "db-postgres"], text=True); rd_env = subprocess.check_output(["docker", "inspect", "-f", "{{range .Config.Env}}{{println .}}{{end}}", "db-redis"], text=True); get = lambda s, k: next((l.split("=", 1)[1] for l in s.splitlines() if l.startswith(k + "=")), ""); pg_user = get(pg_env, "POSTGRES_USER") or "admin"; pg_pass = get(pg_env, "POSTGRES_PASSWORD"); rd_pass = get(rd_env, "REDIS_PASSWORD") or "null"; p = pathlib.Path(".env"); txt = p.read_text(); txt = re.sub(r"^DB_USERNAME=.*", f"DB_USERNAME={pg_user}", txt, flags=re.M); txt = re.sub(r"^DB_PASSWORD=.*", f"DB_PASSWORD={pg_pass}", txt, flags=re.M); txt = re.sub(r"^REDIS_PASSWORD=.*", f"REDIS_PASSWORD={rd_pass}", txt, flags=re.M); p.write_text(txt)'; \
	fi
	@PG_USER=$$(grep '^DB_USERNAME=' .env | cut -d= -f2-); \
	docker exec db-postgres sh -c "psql -U \"$$PG_USER\" -d postgres -tc \"SELECT 1 FROM pg_database WHERE datname = 'asset_lending'\" | grep -q 1 || psql -U \"$$PG_USER\" -d postgres -c \"CREATE DATABASE asset_lending;\""
	docker compose build && docker compose up -d --remove-orphans
	@if grep -q '^APP_KEY=$$' .env; then \
		docker compose exec -T app php artisan key:generate --force; \
	fi
	docker compose exec -T app php artisan migrate --force
	@if [ "$$(docker compose exec -T app php artisan tinker --execute='echo \App\Models\User::count();' | tr -d '[:space:]')" = "0" ]; then \
		docker compose exec -T app php artisan db:seed --force; \
	fi
	docker compose exec -T app php artisan optimize
	cp docker/nginx/gateway-assetlending.conf /opt/production/nginx-gateway/conf.d/assetlending.conf
	docker exec nginx-gateway nginx -t
	docker exec nginx-gateway nginx -s reload

docker-down: ## Hentikan container Docker
	docker compose down

docker-logs: ## Lihat log container Docker
	docker compose logs -f --tail=100
