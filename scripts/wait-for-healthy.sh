#!/usr/bin/env sh
set -eu

SERVICE="${1:-}"
TIMEOUT="${2:-120}"

if [ -z "$SERVICE" ]; then
  echo "Usage: $0 <service> [timeout_seconds]"
  exit 1
fi

START="$(date +%s)"

echo "Waiting for service '$SERVICE' to become healthy (timeout: ${TIMEOUT}s)..."

while true; do
  STATUS="$(docker compose ps --format json "$SERVICE" 2>/dev/null | sed -n 's/.*"Health":"\([^"]*\)".*/\1/p' | head -n 1 || true)"

  if [ "$STATUS" = "healthy" ]; then
    echo "Service '$SERVICE' is healthy."
    exit 0
  fi

  NOW="$(date +%s)"
  ELAPSED="$((NOW - START))"
  if [ "$ELAPSED" -ge "$TIMEOUT" ]; then
    echo "Timed out waiting for '$SERVICE' (last status: ${STATUS:-unknown})."
    docker compose ps "$SERVICE" || true
    exit 1
  fi

  sleep 2
done
