#!/usr/bin/env bash
set -euo pipefail

docker compose run --rm php bash -lc '
  set -euo pipefail
  ./vendor/bin/pest -q
'
