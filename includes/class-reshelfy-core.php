<?php
/**
 * Core class for Reshelfy.
 *
 * Singleton that bootstraps and loads all plugin modules.
 *
 * @package Reshelfy_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Reshelfy_Core
 */
final class Reshelfy_Core {

	/**
	 * Single instance of the class.
	 *
	 * @var Reshelfy_Core|null
	 */
	private static ?Reshelfy_Core $instance = null;

	/**
	 * Returns the single instance of the class.
	 */
	public static function instance(): Reshelfy_Core {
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
		require_once RESHELFY_PLUGIN_DIR . 'includes/class-reshelfy-product.php';
		require_once RESHELFY_PLUGIN_DIR . 'includes/class-reshelfy-security.php';
		require_once RESHELFY_PLUGIN_DIR . 'includes/class-reshelfy-lifecycle.php';
		require_once RESHELFY_PLUGIN_DIR . 'includes/class-reshelfy-frontend.php';

		if ( is_admin() ) {
			require_once RESHELFY_PLUGIN_DIR . 'includes/class-reshelfy-admin.php';
		}
	}

	/**
	 * Hook into WordPress and WooCommerce.
	 */
	private function init_hooks(): void {
		// Initialise each module.
		add_action( 'init', array( 'Reshelfy_Product', 'init' ) );
		add_action( 'init', array( 'Reshelfy_Security', 'init' ) );
		add_action( 'init', array( 'Reshelfy_Lifecycle', 'init' ) );
		add_action( 'init', array( 'Reshelfy_Frontend', 'init' ) );

		if ( is_admin() ) {
			add_action( 'init', array( 'Reshelfy_Admin', 'init' ) );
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
		throw new \Exception( 'Reshelfy_Core cannot be unserialized.' );
	}
}
