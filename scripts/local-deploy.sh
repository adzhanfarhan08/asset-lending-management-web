#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

DEPLOY_HOST="${DEPLOY_HOST:-163.61.58.247}"
DEPLOY_USER="${DEPLOY_USER:-overflowxyz}"
DEPLOY_PORT="${DEPLOY_PORT:-58287}"
DEPLOY_DIR="${DEPLOY_DIR:-/opt/production/asset-lending-management-web}"
DEPLOY_BRANCH="${DEPLOY_BRANCH:-main}"
DEPLOY_IMAGE="${DEPLOY_IMAGE:-asset-lending-management-web:latest}"

if [ -n "$(git status --porcelain)" ]; then
    echo "Error: working tree is not clean. Commit or stash changes before deploying." >&2
    exit 1
fi

ORIG_BRANCH="$(git rev-parse --abbrev-ref HEAD)"

cleanup() {
    local current_branch
    current_branch="$(git rev-parse --abbrev-ref HEAD 2>/dev/null || true)"
    if [ -n "$ORIG_BRANCH" ] && [ "$ORIG_BRANCH" != "HEAD" ] && [ "$current_branch" != "$ORIG_BRANCH" ]; then
        echo "Restoring local branch to ${ORIG_BRANCH}..."
        git checkout "$ORIG_BRANCH"
    fi
}
trap cleanup EXIT

git fetch origin "$DEPLOY_BRANCH"
git checkout "$DEPLOY_BRANCH"
git pull --ff-only origin "$DEPLOY_BRANCH"

docker compose build
docker save "$DEPLOY_IMAGE" | gzip | ssh -o BatchMode=yes -o ConnectTimeout=10 -p "$DEPLOY_PORT" "${DEPLOY_USER}@${DEPLOY_HOST}" 'gunzip | docker load'

ssh -o BatchMode=yes -o ConnectTimeout=10 -p "$DEPLOY_PORT" "${DEPLOY_USER}@${DEPLOY_HOST}" "mkdir -p '${DEPLOY_DIR}' && find '${DEPLOY_DIR}' -mindepth 1 -maxdepth 1 ! -name '.env' -exec rm -rf {} +"

scp -o BatchMode=yes -o ConnectTimeout=10 -P "$DEPLOY_PORT" docker-compose.prod.yml .env.example docker/nginx/gateway-assetlending.conf scripts/server-deploy.sh "${DEPLOY_USER}@${DEPLOY_HOST}:${DEPLOY_DIR}/"

ssh -o BatchMode=yes -o ConnectTimeout=10 -p "$DEPLOY_PORT" "${DEPLOY_USER}@${DEPLOY_HOST}" "cd '${DEPLOY_DIR}' && bash server-deploy.sh"
