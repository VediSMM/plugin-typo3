#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_DIR="$(mktemp -d "${TMPDIR:-/tmp}/vedismm-typo3-package.XXXXXX")"
DIST_DIR="$ROOT/dist"
ZIPBALL="$DIST_DIR/vedismm-typo3-1.3.0.zip"
trap 'rm -rf "$BUILD_DIR"' EXIT

required_files=(
  "composer.json"
  "Resources/Public/Icons/Extension.png"
  "ext_emconf.php"
  "Configuration/Services.yaml"
  "Configuration/Backend/Modules.php"
  "Configuration/Backend/Routes.php"
  "Configuration/JavaScriptModules.php"
  "Classes/Service/SubmissionService.php"
  "Classes/Service/Typo3Transport.php"
  "Classes/Service/VediSMMServiceFactory.php"
  "Resources/Private/Templates/Submission/TrackingOptions.html"
  "Resources/Public/JavaScript/TrackingOptions.js"
  "Resources/Private/Language/ru.locallang.xlf"
  "docs/en/guide.md"
  "docs/ru/guide.md"
  "marketplace/en/listing.md"
  "marketplace/ru/listing.md"
  "docker-compose.yml"
  "tests/fake-api/router.php"
  "tests/smoke.sh"
  ".github/workflows/ci.yml"
)

fail() {
  printf 'package check failed: %s\n' "$1" >&2
  exit 1
}

command -v zip >/dev/null 2>&1 || fail "zip command is required"

for file in "${required_files[@]}"; do
  [[ -f "$ROOT/$file" ]] || fail "missing $file"
done

grep -q '"extension-key": "vedismm"' "$ROOT/composer.json" || fail "TYPO3 extension key missing"
grep -q "'typo3' => '12.4.0-13.4.99'" "$ROOT/ext_emconf.php" || fail "TYPO3 version constraint missing"
grep -q 'VediSMM account' "$ROOT/marketplace/en/listing.md" || fail "listing misses external account disclosure"

mkdir -p "$BUILD_DIR/vedismm" "$DIST_DIR"
rm -f "$ZIPBALL"
cp "$ROOT/LICENSE" "$ROOT/README.md" "$ROOT/README.ru.md" "$ROOT/composer.json" "$ROOT/ext_emconf.php" "$BUILD_DIR/vedismm/"
cp -R "$ROOT/docs" "$ROOT/Classes" "$ROOT/Configuration" "$ROOT/Resources" "$BUILD_DIR/vedismm/"

(
  cd "$BUILD_DIR"
  zip -qrX "$ZIPBALL" vedismm -x "*/.DS_Store" "*/._*"
)

entries="$(zipinfo -1 "$ZIPBALL")"
printf '%s\n' "$entries" | grep -q '^vedismm/ext_emconf.php$' || fail "archive misses ext_emconf.php"
printf '%s\n' "$entries" | grep -q '^vedismm/Resources/Private/Language/ru.locallang.xlf$' || fail "archive misses Russian language file"
printf '%s\n' "$entries" | grep -q '^vedismm/Resources/Private/Templates/Submission/TrackingOptions.html$' || fail "archive misses tracking form"
printf '%s\n' "$entries" | grep -q '^vedismm/Resources/Public/JavaScript/TrackingOptions.js$' || fail "archive misses tracking dependency script"
printf '%s\n' "$entries" | grep -q '^vedismm/tests/' && fail "archive contains tests"

printf 'Built %s\n' "$ZIPBALL"
