# Reshelfy – Sell Returned Items for WooCommerce

Turn returned products into new sales. List open-box and used items directly on the original WooCommerce product page, behind a collapsible "More buying options" panel.

The WordPress.org listing text lives in [`readme.txt`](readme.txt).

## Repo layout

| Path | What it is |
| --- | --- |
| `reshelfy-for-woocommerce.php`, `includes/`, `admin/`, `frontend/`, `languages/` | The plugin itself |
| `.wordpress-org/` | Banner, icon and screenshots for the WordPress.org SVN `assets/` folder (not shipped in the plugin) |
| `.distignore` | Everything that must never ship in the plugin |
| `bin/deploy.sh` | Builds a clean copy and installs it into local WordPress |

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

## Releasing a new version

1. Bump the version in the plugin header, `RESHELFY_VERSION` and `Stable tag` in `readme.txt`, and add a changelog entry.
2. `bin/deploy.sh` and test on the local site (run the Plugin Check plugin too).
3. Commit and tag: `git tag 1.0.1`.
4. Push to WordPress.org SVN. This step comes once SVN access is approved; it will reuse the same `.distignore` build.

## License

GPL-2.0-or-later
