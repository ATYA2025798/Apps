#!/bin/sh
# DevHub on Linux/macOS: http://127.0.0.1:7777
cd "$(dirname "$0")" || exit 1
PHP="${DEVHUB_PHP:-php}"
( sleep 1; command -v xdg-open >/dev/null && xdg-open http://127.0.0.1:7777 || command -v open >/dev/null && open http://127.0.0.1:7777 ) >/dev/null 2>&1 &
exec "$PHP" -S 127.0.0.1:7777 -t public
