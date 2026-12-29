=== Reshelfy - Sell Returned Items for WooCommerce ===
Contributors:      munizasultan
Tags:              woocommerce, returns, open box, used products, refurbished
Requires at least: 6.5
Tested up to:      7.2
Requires PHP:      8.0
Stable tag:        1.0.1
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Turn returned products into new sales. List open-box and used items directly on the original product page.

== Description ==

**Reshelfy** lets store admins record returned or open-box units with a condition grade, price and note, then sell them from the original product page at a discount.

There are no separate pages and no duplicate products in your catalog. Customers see a small "More buying options" link under the product summary and click it to see the available return items.

Return items work for both simple and variable products. For a variable product, pick the exact variation a returned unit belongs to, and its attributes (color, size and so on) carry over automatically.

= How it works =

1. Open any product in your WooCommerce admin.
2. In the **Reshelfy - Return Items** box, add a returned unit with its condition, price and note. For a variable product, pick which variation the unit is.
3. The return item appears on the product page behind a "More buying options" toggle.
4. Customers add it to the cart and check out as usual.
5. When its stock reaches zero, the item drops out of the panel automatically.

= Features =

* Four condition grades: Like New, Very Good, Good, Acceptable
* A condition note per return item, shown to customers
* A separate price per return item, which can never be set above the original product's price
* Works with variable products: pick the exact variation, and its attributes are copied onto the return item
* A collapsible panel at the bottom of the product summary, so it never gets in the way
* Stock management: an item hides itself when sold out
* Readable SKUs based on the original product, e.g. TSHIRT-RED-R1
* Return items follow the original product: unpublished when it's trashed, deleted when it's deleted
* Return items are hidden from the catalog, search and REST API
* The condition is shown in the cart, on orders and in emails
* Theming-friendly: CSS custom properties and developer filters (see below)
* Translation-ready
* Clean uninstall: removes all plugin data when deleted

Reshelfy is an independent plugin. It is not affiliated with, or endorsed by, WooCommerce or Automattic.

== Installation ==

1. Install and activate WooCommerce 8.0 or higher.
2. In WordPress, go to **Plugins > Add New**, search for "Reshelfy", then install and activate it. Or upload the plugin folder to `/wp-content/plugins/` and activate it from the **Plugins** screen.
3. Open any product and use the **Reshelfy - Return Items** box to add your first return item.

== Frequently Asked Questions ==

= Do return items appear in my shop or search results? =
No. Return items are hidden from the catalog, search and REST API. They only appear on the original product's page.

= What happens when a return item sells out? =
It drops out of the "More buying options" panel automatically once stock reaches zero.

= Can I have several return items for one product? =
Yes. Add as many as you have returned units, each with its own condition, price, note and stock quantity.

= Can I add a return item for a specific variation? =
Yes. On a variable product, a variation picker lets you choose exactly which variation the returned unit is.

= What happens if I delete the original product? =
Return items follow the product they belong to. Move the product to the trash and its return items are unpublished, so they can't be bought. Restore it and they come back. Delete it permanently, or delete a single variation, and its return items are deleted too. Past orders are not affected.

= How are return item SKUs created? =
Each return item gets the original product's SKU plus a running number, for example `TSHIRT-RED-R1`, `TSHIRT-RED-R2`. Products without a SKU use their ID instead, for example `123-R1`. Developers can change the `R` with the `reshelfy_sku_prefix` filter, or build the whole SKU with `reshelfy_return_item_sku` (see Hooks & Filters below).

= Can I change the condition grades? =
Developers can use the `reshelfy_conditions` filter (see Hooks & Filters below).

= Can a return item's price be higher than the original product? =
No. This is checked in the admin form and again on the server.

= Will it work with my theme? =
Reshelfy hooks into the standard `woocommerce_single_product_summary` action, so it works with any theme that uses WooCommerce's default product page. Page builders that replace the product page template entirely, and the fully block-based product template, may skip that hook.

= Can I change the "More buying options" text? =
Yes, with the `reshelfy_panel_label` filter (see Hooks & Filters below). Translation plugins such as Loco Translate can also change it without code.

= Can I restyle the panel? =
Yes. All markup uses `reshelfy-` prefixed classes, and the panel exposes CSS custom properties for quick reskinning. See Hooks & Filters below.

== Hooks & Filters ==

`reshelfy_conditions` - filters the list of condition grades. Receives an array of `key => label`. The built-in keys are `like_new`, `very_good`, `good` and `acceptable`.

Example: rename a grade, add one and remove one:

    add_filter( 'reshelfy_conditions', function ( $conditions ) {
        $conditions['like_new']    = 'Open box';     // rename
        $conditions['refurbished'] = 'Refurbished';  // add
        unset( $conditions['acceptable'] );          // remove
        return $conditions;
    } );

Keys may use lowercase letters, numbers and underscores. The key is what is saved on each return item, so change labels freely, but keep a key once items use it. Removing a condition only stops it being offered for new return items: existing items keep it, and its label, until you edit them.

`reshelfy_sku_prefix` - filters the letters before the running number in a return item's SKU. Default `R`. Receives the prefix and the original product.

`reshelfy_return_item_sku` - filters the full SKU of a new return item. Receives the proposed SKU, the original product, the condition key and the running number. An empty or already-used SKU is ignored.

Example: SKUs like `TSHIRT-RED-OB1` for open-box stock:

`add_filter( 'reshelfy_sku_prefix', function () { return 'OB'; } );`

`reshelfy_panel_label` - filters the text on the toggle that opens the panel. Default "More buying options". Receives the label and the product (or, for a variable product, the selected variation).

Example: `add_filter( 'reshelfy_panel_label', function () { return 'Open-box deals'; } );`

`reshelfy_panel_subtitle` - filters the text shown above the list of return items. Receives the default text and the product (or, for a variable product, the selected variation).

Example: `add_filter( 'reshelfy_panel_subtitle', function () { return 'Checked, graded and ready to ship.'; } );`

`reshelfy_load_frontend_styles` - return `false` to stop the plugin's stylesheet from loading. The panel's JavaScript still loads, since the toggle needs it.

Example: `add_filter( 'reshelfy_load_frontend_styles', '__return_false' );`

CSS custom properties, declared on `.reshelfy-panel`: `--reshelfy-accent`, `--reshelfy-accent-hover`, `--reshelfy-radius`, `--reshelfy-item-radius`, `--reshelfy-border-color`, `--reshelfy-item-border-color`, `--reshelfy-bg`, `--reshelfy-item-bg`, `--reshelfy-text-muted`, `--reshelfy-price-color`, `--reshelfy-badge-bg`, `--reshelfy-badge-color`.

Example:

`.reshelfy-panel { --reshelfy-accent: #d4af37; --reshelfy-radius: 0; }`

== Screenshots ==

1. The Reshelfy box on the product edit screen, for adding and managing return items.
2. The variation picker shown for a variable product.
3. The "More buying options" panel, collapsed, as customers see it.
4. The panel expanded, showing available return items.
5. The condition label shown in the cart.

== Changelog ==

= 1.0.1 =
* Fix: return items no longer appear in the WooCommerce REST API product list (`/wc/v3/products`).
* Fix: trashing a variable product now also unpublishes the return items of its variations, and restoring it publishes them again.
* Fix: safer handling of products in the variation picker and when copying a variation's attributes.
* Tweak: tidied how the plugin hooks into product list filtering and search (no visible change).

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.1 =
Keeps return items out of the REST API product list and handles trashed variable products correctly. Recommended for all users.

= 1.0.0 =
Initial release.
