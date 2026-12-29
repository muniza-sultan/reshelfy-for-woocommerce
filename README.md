# Reshelfy - Sell Returned Items for WooCommerce

![Reshelfy banner](.wordpress-org/banner-1544x500.png)

[![Tests](https://github.com/muniza-sultan/reshelfy-for-woocommerce/actions/workflows/tests.yml/badge.svg)](https://github.com/muniza-sultan/reshelfy-for-woocommerce/actions/workflows/tests.yml)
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
| `bin/test.sh`, `tests/` | Automated checks and PHPUnit tests (see below) |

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

## Automated tests

Everything runs in a throwaway WordPress + WooCommerce in Docker ([wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/)), never on the XAMPP site. Needs Docker Desktop running and Node.js; PHP and Composer run inside the containers.

```bash
bin/test.sh                  # static checks + PHPUnit integration tests
bin/test.sh --static         # PHP syntax, PHPCS (WordPress standards), PHPStan level 5
bin/test.sh --unit           # PHPUnit only; e.g. bin/test.sh --unit --filter Lifecycle
bin/test.sh --plugin-check   # Plugin Check on the clean build, as WordPress.org reviewers run it
bin/test.sh --stop           # stop the containers
```

The first run downloads WordPress, WooCommerce and the PHP tools (a few minutes); later runs take about a minute. The test WordPress is at http://localhost:8889 while it runs.

| Test file | Covers |
|---|---|
| `tests/test-return-items.php` | creating, updating, listing and deleting return items; price cap (incl. sale and variation prices); validation |
| `tests/test-sku.php` | `-R1`/`-R2` numbering, ID fallback, both SKU filters, taken or empty filtered SKUs |
| `tests/test-lifecycle.php` | trash → draft, restore, permanent delete, variable products, single variations |
| `tests/test-cart-and-visibility.php` | cart validation, hidden from shop queries and the REST API, condition in the cart |
| `tests/test-conditions.php` | built-in grades, the readme's filter example, removed conditions, junk filter output |
| `tests/test-uninstall.php` | uninstall removes all plugin data and keeps the store's products |

### On GitHub

[`.github/workflows/tests.yml`](.github/workflows/tests.yml) runs the same `bin/test.sh` on every push to `main` and every pull request:

- static checks, once
- PHPUnit on the **newest** WordPress and WooCommerce, PHP 8.3
- PHPUnit on the **oldest supported** versions: WordPress 6.5 and WooCommerce 8.0, on PHP 8.1. PHP 8.0 itself can no longer run in Docker (its images' Debian 11 package servers are retired), so the plugin's PHP 8.0 compatibility is checked statically by PHPCompatibility in the static job.

Each job's log is attached to the run (Actions → the run → Artifacts).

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
