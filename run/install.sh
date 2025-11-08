#!/usr/bin/env bash
set -euo pipefail

################################################################################
# run/install.sh
# Runs inside Docker container and prepares Pest test environment exactly:
#
# 1. composer remove phpunit/phpunit
# 2. composer require pestphp/pest --dev --with-all-dependencies
# 3. ./vendor/bin/pest --init
# 4. ./vendor/bin/pest
#
################################################################################

echo "[install] Building container…"
docker compose build

echo "[install] Running install steps inside container…"
docker compose run --rm php bash -lc '
  set -euo pipefail

  echo "[1/4] Removing phpunit/phpunit if installed…"
  composer remove phpunit/phpunit --dev --no-interaction || true

  echo "[2/4] Installing Pest…"
  composer require pestphp/pest --dev --with-all-dependencies --no-interaction

  echo "[3/4] Running pest --init…"
  ./vendor/bin/pest --init || true

  echo "[4/4] Running Pest tests (initial run)…"
  ./vendor/bin/pest -q

  echo "[install] Done."
'

