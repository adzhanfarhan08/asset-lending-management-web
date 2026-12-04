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
DEPLOY_IMAGE ?= asset-lending-management-web:latest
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

deploy: ## Deploy image-based (Opsi A, zero source code di VPS) dari branch main
	DEPLOY_HOST="$(DEPLOY_HOST)" DEPLOY_USER="$(DEPLOY_USER)" DEPLOY_PORT="$(DEPLOY_PORT)" DEPLOY_DIR="$(DEPLOY_DIR)" DEPLOY_BRANCH="$(DEPLOY_BRANCH)" DEPLOY_IMAGE="$(DEPLOY_IMAGE)" bash scripts/local-deploy.sh

server-deploy: ## Eksekusi build, env, migrasi, seed awal, dan reload Nginx di VPS
	bash scripts/server-deploy.sh

docker-down: ## Hentikan container Docker
	docker compose down

docker-logs: ## Lihat log container Docker
	docker compose logs -f --tail=100
