#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

docker compose -f "$ROOT/docker-compose.yml" config >/dev/null
bash "$ROOT/scripts/package.sh" --check >/dev/null
entries="$(zipinfo -1 "$ROOT/dist/vedismm-typo3-1.1.0.zip")"
case "$entries" in
  *"vedismm/Classes/Service/VediSMMGateway.php"*) ;;
  *) printf 'TYPO3 smoke failed: archive misses gateway\n' >&2; exit 1 ;;
esac

printf 'TYPO3 smoke checks passed.\n'
