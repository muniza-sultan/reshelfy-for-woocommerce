<?php
/**
 * Plugin Name:       ReList Lite for WooCommerce
 * Description:       Turn returned products into new sales. List open-box and used items directly on the original product page.
 * Version:           1.0.0
 * Author:            Muniza Sultan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       relist-lite-for-woocommerce
 * Domain Path:       /languages
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package ReList_Lite_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/*
 * Bail out if another copy of ReList (for example the full ReList for
 * WooCommerce) is already loaded, since both share the same class names.
 */
if ( defined( 'RELIST_VERSION' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-warning"><p>' .
			esc_html__( 'ReList Lite for WooCommerce is not running because another version of ReList is active. Deactivate the other ReList plugin to use ReList Lite.', 'relist-lite-for-woocommerce' ) .
			'</p></div>';
		}
	);
	return;
}

/**
 * Plugin constants.
 */
define( 'RELIST_VERSION', '1.0.0' );
define( 'RELIST_PLUGIN_FILE', __FILE__ );
define( 'RELIST_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RELIST_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'RELIST_PLUGIN_BASE', plugin_basename( __FILE__ ) );

/**
 * Show an admin notice if WooCommerce is not active.
 */
function relist_check_dependencies(): void {
	if ( class_exists( 'WooCommerce' ) ) {
		return;
	}

	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' .
			esc_html__( 'ReList Lite for WooCommerce requires WooCommerce 8.0 or higher to be installed and active.', 'relist-lite-for-woocommerce' ) .
			'</p></div>';
		}
	);
}
add_action( 'admin_init', 'relist_check_dependencies' );

/**
 * Declare HPOS (High-Performance Order Storage) compatibility.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

/**
 * Bootstrap the plugin after all plugins are loaded.
 */
function relist_init(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	require_once RELIST_PLUGIN_DIR . 'includes/class-relist-core.php';
	ReList_Core::instance();
}
add_action( 'plugins_loaded', 'relist_init' );

/**
 * Activation hook.
 */
function relist_activate(): void {
	update_option( 'relist_version', RELIST_VERSION );
}
register_activation_hook( __FILE__, 'relist_activate' );
