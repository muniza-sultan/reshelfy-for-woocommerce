# Reshelfy - Sell Returned Items for WooCommerce

![Reshelfy banner](.wordpress-org/banner-1544x500.png)

[![WordPress plugin version](https://img.shields.io/wordpress/plugin/v/reshelfy-for-woocommerce)](https://wordpress.org/plugins/reshelfy-for-woocommerce/)
[![Tested up to](https://img.shields.io/wordpress/plugin/tested/reshelfy-for-woocommerce)](https://wordpress.org/plugins/reshelfy-for-woocommerce/)
[![License: GPL v2 or later](https://img.shields.io/badge/license-GPLv2%2B-blue)](license.txt)

Turn returned products into new sales. List open-box and used items directly on the original WooCommerce product page, behind a collapsible "More buying options" panel.

**Install it from WordPress.org:** https://wordpress.org/plugins/reshelfy-for-woocommerce/

| | |
|---|---|
| ![The Reshelfy box on the product edit screen](.wordpress-org/screenshot-1.png) | ![The panel expanded on the product page](.wordpress-org/screenshot-4.png) |
| The Reshelfy box on the product edit screen | The panel on the product page |

The WordPress.org listing text lives in [`readme.txt`](readme.txt). Reshelfy is an independent plugin, not affiliated with WooCommerce or Automattic.

## Repo layout

| Path | What it is |
| --- | --- |
| `reshelfy-for-woocommerce.php`, `includes/`, `admin/`, `frontend/`, `languages/` | The plugin itself |
| `.wordpress-org/` | Banner, icon and screenshots for the WordPress.org SVN `assets/` folder (not shipped in the plugin) |
| `.distignore` | Everything that must never ship in the plugin |
| `bin/deploy.sh` | Builds a clean copy and installs it into local WordPress |
| `bin/release.sh` | Builds the same clean copy and releases it to WordPress.org SVN |

## Local deploy

Run from **Git Bash** in the repo root:

```bash
bin/deploy.sh          # check, build, install into local WordPress
bin/deploy.sh --zip    # same, plus dist/reshelfy-for-woocommerce-<version>.zip
bin/deploy.sh --build  # build only
```

The script will:

1. Check that the version matches in the plugin header, `RESHELFY_VERSION` and the readme's `Stable tag`.
2. Run `php -l` on every PHP file (it uses XAMPP's PHP if `php` isn't on your PATH).
3. Copy everything not listed in `.distignore` into `build/reshelfy-for-woocommerce/`.
4. Replace `D:\xampp\htdocs\wordpress\wp-content\plugins\reshelfy-for-woocommerce` with that build.

To use a different WordPress install, copy `.deploy.env.example` to `.deploy.env` and edit it. `.deploy.env` is git-ignored.

**Edit the code here, never in the plugins folder.** Every deploy overwrites that folder.

## Releasing to WordPress.org

Plugin page: https://wordpress.org/plugins/reshelfy-for-woocommerce/
SVN: `https://plugins.svn.wordpress.org/reshelfy-for-woocommerce`, checked out at `D:\wordpress-plugin\reshelfy-svn` (change it with `SVN_DIR` in `.deploy.env`).

Needs the `svn` command in Git Bash (TortoiseSVN with "command line client tools" ticked). svn asks for your **SVN password** when committing; set it at profiles.wordpress.org → Account & Security. It is not your WordPress.org login.

```bash
bin/release.sh --dry-run   # build and show exactly what would be sent; changes nothing
bin/release.sh             # same, then asks before committing trunk/, tags/<version>/ and assets/
bin/release.sh --assets    # only update the banner, icon and screenshots from .wordpress-org/
bin/release.sh --readme    # only update readme.txt (trunk/ + the current tag), for documentation fixes; no new version
```

The script stops if there are uncommitted git changes, or if `tags/<version>` already exists on WordPress.org (tags can't be replaced). After a release it tags the git commit with the version.

### Releasing a new version

1. Bump the version in the plugin header, `RESHELFY_VERSION` and `Stable tag` in `readme.txt`, and add a changelog entry.
2. `bin/deploy.sh` and test on the local site (run the Plugin Check plugin too).
3. Commit.
4. `bin/release.sh --dry-run`, check the list, then `bin/release.sh`.

## License

GPL-2.0-or-later
