<?php
/**
 * Plugin Name:       Reshelfy - Sell Returned Items for WooCommerce
 * Description:       Turn returned products into new sales. List open-box and used items directly on the original product page.
 * Version:           1.0.0
 * Author:            Muniza Sultan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       reshelfy-for-woocommerce
 * Domain Path:       /languages
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package Reshelfy_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin constants.
 */
define( 'RESHELFY_VERSION', '1.0.0' );
define( 'RESHELFY_PLUGIN_FILE', __FILE__ );
define( 'RESHELFY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RESHELFY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'RESHELFY_PLUGIN_BASE', plugin_basename( __FILE__ ) );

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
function reshelfy_init(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	require_once RESHELFY_PLUGIN_DIR . 'includes/class-reshelfy-core.php';
	Reshelfy_Core::instance();
}
add_action( 'plugins_loaded', 'reshelfy_init' );

/**
 * Activation hook.
 */
function reshelfy_activate(): void {
	update_option( 'reshelfy_version', RESHELFY_VERSION );
}
register_activation_hook( __FILE__, 'reshelfy_activate' );
