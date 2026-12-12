<?php
/**
 * Core class for ReList Lite for WooCommerce.
 *
 * Singleton that bootstraps and loads all plugin modules.
 *
 * @package ReList_Lite_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class ReList_Core
 */
final class ReList_Core {

	/**
	 * Single instance of the class.
	 *
	 * @var ReList_Core|null
	 */
	private static ?ReList_Core $instance = null;

	/**
	 * Returns the single instance of the class.
	 */
	public static function instance(): ReList_Core {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor -- private to enforce singleton.
	 */
	private function __construct() {
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Load all required files.
	 */
	private function includes(): void {
		require_once RELIST_PLUGIN_DIR . 'includes/class-relist-product.php';
		require_once RELIST_PLUGIN_DIR . 'includes/class-relist-security.php';
		require_once RELIST_PLUGIN_DIR . 'includes/class-relist-lifecycle.php';
		require_once RELIST_PLUGIN_DIR . 'includes/class-relist-frontend.php';

		if ( is_admin() ) {
			require_once RELIST_PLUGIN_DIR . 'includes/class-relist-admin.php';
		}
	}

	/**
	 * Hook into WordPress and WooCommerce.
	 */
	private function init_hooks(): void {
		// Initialise each module.
		add_action( 'init', array( 'ReList_Product', 'init' ) );
		add_action( 'init', array( 'ReList_Security', 'init' ) );
		add_action( 'init', array( 'ReList_Lifecycle', 'init' ) );
		add_action( 'init', array( 'ReList_Frontend', 'init' ) );

		if ( is_admin() ) {
			add_action( 'init', array( 'ReList_Admin', 'init' ) );
		}
	}

	/**
	 * Prevent cloning.
	 */
	private function __clone() {}

	/**
	 * Prevent unserializing.
	 *
	 * @throws \Exception Always, to block unserializing this singleton.
	 */
	public function __wakeup() {
		throw new \Exception( 'ReList_Core cannot be unserialized.' );
	}
}
