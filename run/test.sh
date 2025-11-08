#!/usr/bin/env bash
set -euo pipefail

# Use -T to avoid allocating a TTY that may hide buffered output,
# and force colors for clear visibility.
docker compose run --rm -T php bash -lc '
  set -euo pipefail
  if [ -f "vendor/bin/pest" ]; then
    vendor/bin/pest --colors=always
  else
    ./vendor/bin/pest --colors=always
  fi
'
