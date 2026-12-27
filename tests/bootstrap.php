<?php
/**
 * PHPUnit bootstrap: loads the WordPress test suite with WooCommerce and Reshelfy.
 *
 * Runs inside wp-env's tests-cli container (see bin/test.sh), where the WordPress
 * test library lives in WP_TESTS_DIR and WooCommerce is installed as a plugin.
 *
 * @package Reshelfy_For_WooCommerce
 */

$reshelfy_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $reshelfy_tests_dir ) {
	$reshelfy_tests_dir = '/wordpress-phpunit';
}

if ( ! file_exists( $reshelfy_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find the WordPress test library in {$reshelfy_tests_dir}. Run the tests with bin/test.sh.\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

require_once dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
require_once $reshelfy_tests_dir . '/includes/functions.php';

// Load WooCommerce, then Reshelfy, as if both were active plugins.
tests_add_filter(
	'muplugins_loaded',
	function () {
		require WP_PLUGIN_DIR . '/woocommerce/woocommerce.php';
		require dirname( __DIR__ ) . '/reshelfy-for-woocommerce.php';
	}
);

// Create WooCommerce's tables, options and roles in the test database.
tests_add_filter(
	'setup_theme',
	function () {
		WC_Install::install();
		$GLOBALS['wp_roles'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		wp_roles();
	}
);

require $reshelfy_tests_dir . '/includes/bootstrap.php';
require __DIR__ . '/class-reshelfy-test-case.php';
