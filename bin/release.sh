#!/usr/bin/env bash
#
# Release the plugin to the WordPress.org plugin directory (SVN).
#
# Usage (from Git Bash, in the repo root):
#   bin/release.sh             build, stage trunk/ + tags/<version>/ + assets/, confirm, commit
#   bin/release.sh --dry-run   do everything except the commit, then undo the staged changes
#   bin/release.sh --assets    update only assets/ (banner, icon, screenshots); no new version
#   bin/release.sh --readme    update only readme.txt in trunk/ and the current tag; no new version
#                              (for documentation fixes; the Stable tag must stay the same)
#
# Settings: defaults below, overridable in .deploy.env (see .deploy.env.example)
# or as environment variables:
#   SVN_DIR   local checkout of the plugin's SVN repo
#   SVN_URL   the plugin's SVN repo (used to check it out if SVN_DIR doesn't exist)
#   SVN_USER  your WordPress.org username (case-sensitive)
#
# svn asks for your SVN password itself when it commits. That password is set at
# profiles.wordpress.org -> Account & Security, and is not your WordPress.org login.
#
set -euo pipefail

SLUG="reshelfy-for-woocommerce"

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# shellcheck disable=SC1091
[ -f .deploy.env ] && source .deploy.env

SVN_DIR="${SVN_DIR:-/d/wordpress-plugin/reshelfy-svn}"
SVN_URL="${SVN_URL:-https://plugins.svn.wordpress.org/$SLUG}"
SVN_USER="${SVN_USER:-munizasultan}"

DRY_RUN=0
ASSETS_ONLY=0
ALLOW_DIRTY=0
README_ONLY=0
for arg in "$@"; do
	case "$arg" in
		--dry-run)     DRY_RUN=1 ;;
		--assets)      ASSETS_ONLY=1 ;;
		--allow-dirty) ALLOW_DIRTY=1 ;;
		--readme)      README_ONLY=1 ;;
		-h|--help)     sed -n '3,21p' "$0"; exit 0 ;;
		*) echo "Unknown option: $arg" >&2; exit 1 ;;
	esac
done

step() { printf '\n\033[1;34m==>\033[0m %s\n' "$*"; }
warn() { printf '\033[1;33mNote:\033[0m %s\n' "$*"; }
fail() { printf '\033[1;31mError:\033[0m %s\n' "$*" >&2; exit 1; }

command -v svn >/dev/null 2>&1 || fail "svn not found. Install TortoiseSVN with 'command line client tools' ticked, then open a new Git Bash window."

# --- 1. Release only what is committed in git ------------------------------
if [ "$ASSETS_ONLY" -eq 0 ] && [ "$ALLOW_DIRTY" -eq 0 ] && [ -n "$(git status --porcelain)" ]; then
	git status --short
	fail "You have uncommitted changes. Commit them first, so the release matches a git commit (or pass --allow-dirty)."
fi

# --- 2. Build (version check, PHP syntax check, clean copy) ------------------
VERSION="$(grep -m1 -E '^Stable tag:' readme.txt | sed -E 's/Stable tag:[[:space:]]*//' | tr -d '\r[:space:]')"
if [ "$ASSETS_ONLY" -eq 0 ] && [ "$README_ONLY" -eq 0 ]; then
	step "Building $SLUG $VERSION"
	bin/deploy.sh --build
fi
BUILD_DIR="$ROOT/build/$SLUG"

# --- 3. Local SVN checkout ---------------------------------------------------
if [ ! -d "$SVN_DIR/.svn" ]; then
	step "Checking out $SVN_URL into $SVN_DIR"
	svn checkout "$SVN_URL" "$SVN_DIR"
fi
cd "$SVN_DIR"
step "Updating the SVN checkout"
svn update --quiet
mkdir -p trunk tags assets

# --- Readme-only update: readme.txt in trunk/ and in the current tag ---------
if [ "$README_ONLY" -eq 1 ]; then
	[ -d "tags/$VERSION" ] || fail "tags/$VERSION doesn't exist on WordPress.org yet. Release $VERSION first with bin/release.sh."
	LIVE_TAG="$(grep -m1 -E '^Stable tag:' trunk/readme.txt | sed -E 's/Stable tag:[[:space:]]*//' | tr -d '\r[:space:]')"
	[ "$LIVE_TAG" = "$VERSION" ] || fail "readme.txt says Stable tag $VERSION but the live one is $LIVE_TAG. A version change needs a full release: bin/release.sh"
	step "Staging readme.txt in trunk/ and tags/$VERSION/"
	cp "$ROOT/readme.txt" trunk/readme.txt
	cp "$ROOT/readme.txt" "tags/$VERSION/readme.txt"
	if [ -z "$(svn status trunk tags)" ]; then echo "readme.txt is already up to date on WordPress.org."; exit 0; fi
	svn diff trunk/readme.txt | sed -n '1,80p'
	echo
	if [ "$DRY_RUN" -eq 1 ]; then
		svn revert --quiet trunk/readme.txt "tags/$VERSION/readme.txt"
		step "Dry run: nothing was committed, and the checkout is back as it was."
		exit 0
	fi
	read -r -p "Update readme.txt for $VERSION on WordPress.org? [y/N] " answer
	case "$answer" in
		y|Y|yes|YES) ;;
		*) svn revert --quiet trunk/readme.txt "tags/$VERSION/readme.txt"; echo "Cancelled. Nothing was committed."; exit 0 ;;
	esac
	step "Committing as $SVN_USER (svn will ask for your SVN password)"
	svn commit --username "$SVN_USER" -m "Update readme for $VERSION" trunk/readme.txt "tags/$VERSION/readme.txt"
	step "Done. The plugin page updates within a few minutes: https://wordpress.org/plugins/$SLUG/"
	exit 0
fi

# Copy $1/* into $2 so that $2 ends up exactly like $1, then tell svn what was
# added and what was removed. $2 must already be under version control.
sync_dir() {
	local src="$1" dest="$2"
	find "$dest" -mindepth 1 -maxdepth 1 -exec rm -rf {} +
	if [ -d "$src" ]; then
		( cd "$src" && tar -cf - --exclude=.gitkeep --exclude=.DS_Store --exclude=Thumbs.db . ) | tar -xf - -C "$dest"
	fi
	svn add --force --quiet "$dest"
	# Anything svn still knows about but that is no longer on disk: remove it.
	# (grep finds nothing on a first release; "|| true" keeps set -e from stopping here.)
	svn status "$dest" | { grep '^!' || true; } | cut -c9- | while IFS= read -r gone; do
		svn rm --quiet --force "$gone"
	done
}

# Images in assets/ need a mime type, or browsers download them instead of showing them.
set_mime_types() {
	local f
	while IFS= read -r -d '' f; do
		case "${f,,}" in
			*.png)          svn propset --quiet svn:mime-type image/png "$f" ;;
			*.jpg|*.jpeg)   svn propset --quiet svn:mime-type image/jpeg "$f" ;;
			*.gif)          svn propset --quiet svn:mime-type image/gif "$f" ;;
			*.svg)          svn propset --quiet svn:mime-type image/svg+xml "$f" ;;
		esac
	done < <(find assets -type f -print0)
}

# Put the checkout back the way svn update left it (used for --dry-run and "no").
undo_staged() {
	svn revert --recursive --quiet trunk tags assets
	svn cleanup --remove-unversioned trunk tags assets >/dev/null 2>&1 || true
	[ -d "tags/$VERSION" ] && [ ! -d "tags/$VERSION/.svn" ] && ! svn info "tags/$VERSION" >/dev/null 2>&1 && rm -rf "tags/$VERSION"
	return 0
}

# --- 4. Stage trunk/ and tags/<version>/ ------------------------------------
if [ "$ASSETS_ONLY" -eq 0 ]; then
	# plugins.svn.wordpress.org hosts every plugin, so look under this plugin's own URL.
	PLUGIN_URL="$(svn info --show-item url .)"
	if svn ls "$PLUGIN_URL/tags/$VERSION" >/dev/null 2>&1 || [ -d "tags/$VERSION" ]; then
		fail "tags/$VERSION already exists on WordPress.org. Tags can't be replaced: bump the version (plugin header, RESHELFY_VERSION, readme Stable tag) and add a changelog entry."
	fi
	step "Staging trunk/ from build/$SLUG"
	sync_dir "$BUILD_DIR" trunk
	step "Staging tags/$VERSION/ as a copy of trunk/"
	svn copy --quiet trunk "tags/$VERSION"
fi

# --- 5. Stage assets/ ---------------------------------------------------------
step "Staging assets/ from .wordpress-org/"
sync_dir "$ROOT/.wordpress-org" assets
set_mime_types
if [ -z "$(find assets -type f)" ]; then
	warn "No banner, icon or screenshots yet: the plugin page will show a placeholder. Add them to .wordpress-org/ and run bin/release.sh --assets."
fi

# --- 6. Review -----------------------------------------------------------------
step "Changes to send to WordPress.org"
svn status
if [ -z "$(svn status)" ]; then
	echo "Nothing to commit."
	exit 0
fi
added=$(svn status | grep -c '^A' || true); removed=$(svn status | grep -c '^D' || true); modified=$(svn status | grep -cE '^(M| M)' || true)
echo
echo "$added added, $modified changed, $removed removed."

if [ "$DRY_RUN" -eq 1 ]; then
	undo_staged
	step "Dry run: nothing was committed, and the checkout is back as it was."
	exit 0
fi

# --- 7. Commit -----------------------------------------------------------------
if [ "$ASSETS_ONLY" -eq 1 ]; then
	MESSAGE="Update plugin assets"
	QUESTION="Commit these asset changes to WordPress.org?"
else
	MESSAGE="Release $VERSION"
	QUESTION="Release $SLUG $VERSION to WordPress.org? This can't be undone."
fi
read -r -p "$QUESTION [y/N] " answer
case "$answer" in
	y|Y|yes|YES) ;;
	*) undo_staged; echo "Cancelled. Nothing was committed, and the checkout is back as it was."; exit 0 ;;
esac

step "Committing as $SVN_USER (svn will ask for your SVN password)"
svn commit --username "$SVN_USER" -m "$MESSAGE"

# --- 8. Mark the release in git ------------------------------------------------
if [ "$ASSETS_ONLY" -eq 0 ]; then
	cd "$ROOT"
	if git rev-parse -q --verify "refs/tags/$VERSION" >/dev/null; then
		warn "git tag $VERSION already exists; left as it is."
	else
		git tag -a "$VERSION" -m "Release $VERSION"
		echo "Tagged this commit as $VERSION in git."
	fi
fi

step "Done. The plugin page updates within a few minutes: https://wordpress.org/plugins/$SLUG/"
