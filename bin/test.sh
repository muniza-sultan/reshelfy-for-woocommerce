#!/usr/bin/env bash
#
# Run Reshelfy's automated checks in a throwaway WordPress + WooCommerce (wp-env, Docker).
# Nothing here touches your XAMPP site or its database.
#
# Usage (from Git Bash, in the repo root):
#   bin/test.sh                  static checks + PHPUnit integration tests
#   bin/test.sh --static         only: PHP syntax, PHPCS (WordPress standards), PHPStan
#   bin/test.sh --unit [args]    only PHPUnit; extra args go to phpunit, e.g. --filter Lifecycle
#   bin/test.sh --plugin-check   run Plugin Check (the WordPress.org review tool) on the clean build
#   bin/test.sh --stop           stop the test WordPress (Docker containers)
#
# Needs Docker Desktop running and Node.js. The first run downloads WordPress,
# WooCommerce and the PHP tools, so it takes a few minutes; later runs take about a minute.
#
set -euo pipefail

SLUG="reshelfy-for-woocommerce"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# Git Bash would otherwise rewrite container paths like /var/www/html into Windows paths.
export MSYS_NO_PATHCONV=1

# Keep a copy of everything this run prints, for sharing or reading later.
mkdir -p test-results
exec > >(tee test-results/last-run.log) 2>&1

step() { printf '\n\033[1;34m==>\033[0m %s\n' "$*"; }
ok()   { printf '\033[1;32m✓\033[0m %s\n' "$*"; }
fail() { printf '\033[1;31mError:\033[0m %s\n' "$*" >&2; exit 1; }

MODE="all"
case "${1:-}" in
	--static)       MODE="static"; shift ;;
	--unit)         MODE="unit"; shift ;;
	--plugin-check) MODE="plugin-check"; shift ;;
	--stop)         MODE="stop"; shift ;;
	-h|--help)      sed -n '3,16p' "$0"; exit 0 ;;
esac

command -v node >/dev/null 2>&1 || fail "Node.js not found. Install it from nodejs.org and open a new Git Bash window."
command -v docker >/dev/null 2>&1 || fail "Docker not found. Install Docker Desktop."
docker info >/dev/null 2>&1 || fail "Docker Desktop isn't running. Start it, wait until it says 'running', then try again."

if [ ! -d node_modules/@wordpress/env ]; then
	step "Installing wp-env (first run only)"
	npm install --no-audit --no-fund
fi
WP_ENV=(npx --no-install wp-env)

if [ "$MODE" = "stop" ]; then
	"${WP_ENV[@]}" stop
	exit 0
fi

# Start the test WordPress, or apply changes to .wp-env.json if it is already running.
# (Quick when nothing changed; the very first start takes a few minutes.)
step "Starting the test WordPress with WooCommerce"
"${WP_ENV[@]}" start

IN_PLUGIN=("${WP_ENV[@]}" run tests-cli --env-cwd="wp-content/plugins/$SLUG")

if [ ! -f vendor/bin/phpunit ] || [ composer.json -nt vendor/autoload.php ]; then
	step "Installing PHP test tools with Composer (first run only)"
	"${IN_PLUGIN[@]}" composer install --no-interaction --no-progress
fi

FAILED=()

run_static() {
	step "PHP syntax"
	if "${IN_PLUGIN[@]}" bash -c 'find . -name "*.php" -not -path "./vendor/*" -not -path "./node_modules/*" -not -path "./build/*" -not -path "./dist/*" -print0 | xargs -0 -n1 php -l | grep -v "^No syntax errors"; exit ${PIPESTATUS[1]}'; then
		ok "No syntax errors"
	else
		FAILED+=("PHP syntax")
	fi

	step "PHPCS (WordPress coding standards)"
	if "${IN_PLUGIN[@]}" vendor/bin/phpcs; then ok "PHPCS clean"; else FAILED+=("PHPCS"); fi

	step "PHPStan (static analysis, level 5)"
	if "${IN_PLUGIN[@]}" vendor/bin/phpstan analyse --memory-limit=1G --no-progress; then ok "PHPStan clean"; else FAILED+=("PHPStan"); fi
}

run_unit() {
	step "PHPUnit integration tests"
	if "${IN_PLUGIN[@]}" vendor/bin/phpunit "$@"; then ok "All tests passed"; else FAILED+=("PHPUnit"); fi
}

run_plugin_check() {
	step "Building the clean plugin copy"
	bin/deploy.sh --build >/dev/null
	step "Plugin Check on the build (as WordPress.org reviewers run it)"
	local copy="reshelfy-plugin-check-copy"
	"${WP_ENV[@]}" run cli bash -c "rm -rf wp-content/plugins/$copy && cp -r wp-content/plugins/$SLUG/build/$SLUG wp-content/plugins/$copy"
	if "${WP_ENV[@]}" run cli wp plugin check "$copy" --slug="$SLUG"; then ok "Plugin Check finished"; else FAILED+=("Plugin Check"); fi
	"${WP_ENV[@]}" run cli bash -c "rm -rf wp-content/plugins/$copy" || true
}

case "$MODE" in
	static)       run_static ;;
	unit)         run_unit "$@" ;;
	plugin-check) run_plugin_check ;;
	all)          run_static; run_unit "$@" ;;
esac

echo
if [ "${#FAILED[@]}" -gt 0 ]; then
	printf '\033[1;31mFailed:\033[0m %s\n' "${FAILED[*]}"
	exit 1
fi
ok "Everything passed."
