#!/usr/bin/env bash
set -euo pipefail

# Pintasan dev Docker dari root repo: ./scripts/dev.sh (nyalakan) atau ./scripts/dev.sh stop (matikan).
cd "$(dirname "$0")/.."

COMPOSE="docker compose --env-file .env.dev -f docker-compose.yml -f docker-compose.dev.yml"

case "${1:-up}" in
  up) exec $COMPOSE up -d --build ;;
  stop) exec $COMPOSE down ;;
  *) echo "Pakai: ./scripts/dev.sh (nyalakan) atau ./scripts/dev.sh stop (matikan)" >&2; exit 1 ;;
esac
