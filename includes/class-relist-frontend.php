<?php
/**
 * ReList Frontend class.
 *
 * Renders the "More options" panel on the product detail page (PDP)
 * and enqueues frontend assets.
 *
 * @package ReList_Lite_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class ReList_Frontend
 */
class ReList_Frontend {

	/**
	 * Register all frontend hooks.
	 */
	public static function init(): void {
		// Render at the bottom of the product summary, after WooCommerce's own
		// title (5), rating (10), price (20), excerpt (25), Add to Cart (30),
		// meta (40) and sharing (50).
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_panel' ), 60 );

		// Enqueue frontend assets.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		// Loads a variable product's return items for whichever variation the
		// customer has selected; guests can browse and buy, so this needs the
		// nopriv variant too.
		add_action( 'wp_ajax_relist_get_variation_panel', array( __CLASS__, 'ajax_get_variation_panel' ) );
		add_action( 'wp_ajax_nopriv_relist_get_variation_panel', array( __CLASS__, 'ajax_get_variation_panel' ) );
	}

	/**
	 * Render the ReList "More options" panel on the PDP.
	 *
	 * Only renders if:
	 *   - We're on a single product page.
	 *   - The product has the _relist_has_returns flag.
	 *   - At least one return item is in stock.
	 *
	 * For a variable product, which variation is selected isn't known until the
	 * customer picks attributes client-side, so this renders an empty, hidden
	 * shell instead; relist-frontend.js fills it in via AJAX once WooCommerce's
	 * variation form finds a matching variation.
	 */
	public static function render_panel(): void {
		if ( ! is_singular( 'product' ) ) {
			return;
		}

		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		// Quick check before running the full query.
		if ( ! ReList_Product::parent_has_returns( $product->get_id() ) ) {
			return;
		}

		if ( $product->is_type( 'variable' ) ) {
			echo '<div class="relist-panel relist-panel--variable" id="relist-panel" data-relist-variable="1" style="display:none;"></div>';
			return;
		}

		$return_items = ReList_Product::get_by_parent( $product->get_id(), true );

		if ( empty( $return_items ) ) {
			return;
		}

		include RELIST_PLUGIN_DIR . 'frontend/views/pdp-panel.php';
	}

	/**
	 * Enqueue frontend CSS and JS only on single product pages.
	 */
	public static function enqueue_assets(): void {
		if ( ! is_singular( 'product' ) ) {
			return;
		}

		// wp_enqueue_scripts fires during wp_head, before WooCommerce's single-product
		// template has run wc_setup_product_data() to populate the global $product --
		// relying on that global here worked only by coincidence, on themes/plugins that
		// happened to prime it earlier (e.g. via an SEO plugin calling wc_get_product()
		// in wp_head). Resolve the product directly instead, so this doesn't depend on
		// that timing.
		$product = wc_get_product( get_queried_object_id() );

		// Only load assets if this product actually has return items.
		if ( ! $product instanceof \WC_Product || ! ReList_Product::parent_has_returns( $product->get_id() ) ) {
			return;
		}

		/**
		 * Filters whether the plugin's own frontend stylesheet loads.
		 *
		 * Set to false (e.g. `add_filter( 'relist_load_frontend_styles', '__return_false' );`)
		 * on a site that fully re-skins the panel itself, to avoid shipping styles
		 * that are just going to be overridden anyway. The panel's JS (needed for
		 * the collapsible toggle) still loads either way.
		 *
		 * @since 1.0.0
		 * @param bool $load_styles Whether to enqueue relist-frontend.css. Default true.
		 */
		if ( apply_filters( 'relist_load_frontend_styles', true ) ) {
			wp_enqueue_style(
				'relist-frontend',
				RELIST_PLUGIN_URL . 'frontend/assets/relist-frontend.css',
				array(),
				RELIST_VERSION
			);
		}

		wp_enqueue_script(
			'relist-frontend',
			RELIST_PLUGIN_URL . 'frontend/assets/relist-frontend.js',
			array( 'jquery' ),
			RELIST_VERSION,
			true
		);

		wp_localize_script(
			'relist-frontend',
			'relistFrontend',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'relist_frontend_nonce' ),
				'i18n'    => array(
					'addedToCart' => __( 'Added to cart!', 'relist-lite-for-woocommerce' ),
					'error'       => __( 'Something went wrong. Please try again.', 'relist-lite-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * AJAX: render the return-items panel for one specific product variation.
	 *
	 * Public (guests can browse and buy), so this is registered both with and
	 * without the `_nopriv_` suffix.
	 */
	public static function ajax_get_variation_panel(): void {
		check_ajax_referer( 'relist_frontend_nonce', 'nonce' );

		$variation_id = absint( $_POST['variation_id'] ?? 0 );
		$variation    = $variation_id ? wc_get_product( $variation_id ) : false;

		if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
			wp_send_json_error();
		}

		$return_items = ReList_Product::get_by_parent( $variation_id, true );

		if ( empty( $return_items ) ) {
			wp_send_json_success( array( 'html' => '' ) );
		}

		// pdp-panel.php expects $product (used for the 'relist_panel_subtitle' filter context).
		$product = $variation;

		ob_start();
		include RELIST_PLUGIN_DIR . 'frontend/views/pdp-panel.php';
		$html = ob_get_clean();

		wp_send_json_success( array( 'html' => $html ) );
	}
}
