#!/usr/bin/env bash
#
# Build a clean copy of the plugin and install it into the local WordPress.
#
# Usage (from Git Bash, in the repo root):
#   bin/deploy.sh          build + install into the local plugins folder
#   bin/deploy.sh --zip    also write dist/<slug>-<version>.zip
#   bin/deploy.sh --build  build only, don't install
#
# Settings: defaults below, overridable in .deploy.env (see .deploy.env.example)
# or as environment variables, e.g. WP_PLUGINS_DIR=/c/other/plugins bin/deploy.sh
#
set -euo pipefail

SLUG="reshelfy-for-woocommerce"
MAIN_FILE="$SLUG.php"

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# shellcheck disable=SC1091
[ -f .deploy.env ] && source .deploy.env

WP_PLUGINS_DIR="${WP_PLUGINS_DIR:-/d/xampp/htdocs/wordpress/wp-content/plugins}"
PHP_BIN="${PHP_BIN:-}"
if [ -z "$PHP_BIN" ]; then
	if command -v php >/dev/null 2>&1; then PHP_BIN="php"
	elif [ -x /d/xampp/php/php.exe ]; then PHP_BIN="/d/xampp/php/php.exe"
	fi
fi

DO_ZIP=0
DO_INSTALL=1
for arg in "$@"; do
	case "$arg" in
		--zip)   DO_ZIP=1 ;;
		--build) DO_INSTALL=0 ;;
		-h|--help) sed -n '3,12p' "$0"; exit 0 ;;
		*) echo "Unknown option: $arg" >&2; exit 1 ;;
	esac
done

step() { printf '\n\033[1;34m==>\033[0m %s\n' "$*"; }
fail() { printf '\033[1;31mError:\033[0m %s\n' "$*" >&2; exit 1; }

# --- 1. Version check -------------------------------------------------------
step "Checking version numbers"
HEADER_VERSION="$(grep -m1 -E '^[[:space:]/*#@]*Version:' "$MAIN_FILE" | sed -E 's/.*Version:[[:space:]]*//' | tr -d '\r[:space:]')"
CONST_VERSION="$(grep -m1 "define( 'RESHELFY_VERSION'" "$MAIN_FILE" | sed -E "s/.*'RESHELFY_VERSION', '([^']+)'.*/\1/" | tr -d '\r')"
STABLE_TAG="$(grep -m1 -E '^Stable tag:' readme.txt | sed -E 's/Stable tag:[[:space:]]*//' | tr -d '\r[:space:]')"

echo "Plugin header: $HEADER_VERSION | RESHELFY_VERSION: $CONST_VERSION | readme Stable tag: $STABLE_TAG"
[ -n "$HEADER_VERSION" ] || fail "No Version: header found in $MAIN_FILE"
if [ "$HEADER_VERSION" != "$CONST_VERSION" ] || [ "$HEADER_VERSION" != "$STABLE_TAG" ]; then
	fail "Version numbers don't match. Update all three before deploying."
fi
VERSION="$HEADER_VERSION"

# --- 2. PHP syntax check ----------------------------------------------------
if [ -n "$PHP_BIN" ]; then
	step "Checking PHP syntax with $PHP_BIN"
	errors=0
	while IFS= read -r -d '' file; do
		if ! out="$("$PHP_BIN" -l "$file" 2>&1)"; then
			echo "$out"; errors=1
		fi
	done < <(find . -name '*.php' -not -path './vendor/*' -not -path './build/*' -not -path './.git/*' -print0)
	[ "$errors" -eq 0 ] || fail "PHP syntax errors found."
	echo "OK"
else
	step "Skipping PHP syntax check (no PHP found; set PHP_BIN in .deploy.env)"
fi

# --- 3. Build a clean copy --------------------------------------------------
BUILD_DIR="$ROOT/build/$SLUG"
step "Building clean copy in build/$SLUG"
rm -rf "$ROOT/build"
mkdir -p "$BUILD_DIR"

excludes=(--anchored)
while IFS= read -r line || [ -n "$line" ]; do
	line="${line%%#*}"; line="$(echo "$line" | tr -d '\r' | sed -E 's/^[[:space:]]+|[[:space:]]+$//g; s#^/##; s#/$##')"
	[ -n "$line" ] && excludes+=("--exclude=./$line")
done < .distignore
excludes+=(--no-anchored --exclude=.DS_Store --exclude=Thumbs.db)

tar -cf - "${excludes[@]}" . | tar -xf - -C "$BUILD_DIR"
echo "$(find "$BUILD_DIR" -type f | wc -l | tr -d ' ') files"

# --- 4. Install into local WordPress ---------------------------------------
if [ "$DO_INSTALL" -eq 1 ]; then
	TARGET="$WP_PLUGINS_DIR/$SLUG"
	step "Installing into $TARGET"
	[ -d "$WP_PLUGINS_DIR" ] || fail "Plugins folder not found: $WP_PLUGINS_DIR (set WP_PLUGINS_DIR in .deploy.env)"
	rm -rf "$TARGET"
	cp -R "$BUILD_DIR" "$TARGET"
	echo "Installed $SLUG $VERSION"
fi

# --- 5. Optional zip --------------------------------------------------------
if [ "$DO_ZIP" -eq 1 ]; then
	mkdir -p "$ROOT/dist"
	ZIP="$ROOT/dist/$SLUG-$VERSION.zip"
	rm -f "$ZIP"
	step "Writing dist/$(basename "$ZIP")"
	if command -v zip >/dev/null 2>&1; then
		(cd "$ROOT/build" && zip -rq "$ZIP" "$SLUG")
	elif command -v powershell.exe >/dev/null 2>&1; then
		powershell.exe -NoProfile -Command "Compress-Archive -Path '$(cygpath -w "$BUILD_DIR")' -DestinationPath '$(cygpath -w "$ZIP")'"
	else
		fail "No zip tool found (zip or PowerShell)."
	fi
fi

step "Done"
