<?php
/**
 * Reshelfy Security class.
 *
 * Blocks direct access to return products, excludes them from search,
 * REST API, and validates cart additions.
 *
 * @package Reshelfy_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Reshelfy_Security
 */
class Reshelfy_Security {

	/**
	 * Register all security hooks.
	 */
	public static function init(): void {
		// Block direct frontend access to return product pages.
		add_action( 'template_redirect', array( __CLASS__, 'block_direct_access' ) );

		// Exclude return items from WooCommerce product search.
		add_filter( 'woocommerce_product_query_meta_query', array( __CLASS__, 'exclude_from_product_query' ) );

		// Exclude from standard WP search.
		add_action( 'pre_get_posts', array( __CLASS__, 'exclude_from_wp_search' ) );

		// Exclude from WooCommerce REST API product lists. The current API (v2/v3,
		// GET /wc/v3/products) runs woocommerce_rest_product_object_query; only the
		// legacy v1 API runs woocommerce_rest_product_query, so hook both.
		add_filter( 'woocommerce_rest_product_object_query', array( __CLASS__, 'exclude_from_rest_api' ), 10, 2 );
		add_filter( 'woocommerce_rest_product_query', array( __CLASS__, 'exclude_from_rest_api' ), 10, 2 );

		// Block direct REST reads of a single return item by ID (list filter above doesn't cover this).
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'block_return_item_rest_read' ), 10, 3 );

		// Validate that return items can only be added via the legitimate PDP panel.
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_cart_addition' ), 10, 2 );

		// Show condition label in cart line item.
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'show_condition_in_cart' ), 10, 2 );

		// Show condition label in order line items (admin + emails).
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'save_condition_to_order_item' ), 10, 4 );
	}

	/**
	 * Redirect anyone trying to access a return product page directly.
	 * Return items have no standalone page, they live on their parent's PDP.
	 */
	public static function block_direct_access(): void {
		if ( ! is_singular( 'product' ) ) {
			return;
		}

		$product_id = get_the_ID();

		if ( ! $product_id || ! Reshelfy_Product::is_return_item( $product_id ) ) {
			return;
		}

		$parent_id    = (int) get_post_meta( $product_id, '_reshelfy_parent_id', true );
		$container_id = $parent_id ? Reshelfy_Product::resolve_container_id( $parent_id ) : 0;

		// Send visitors to the original product, or to the shop if it's gone or unpublished.
		$redirect = ( $container_id && 'publish' === get_post_status( $container_id ) )
			? get_permalink( $parent_id )
			: wc_get_page_permalink( 'shop' );

		wp_safe_redirect( $redirect, 301 );
		exit;
	}

	/**
	 * Exclude return items from WooCommerce product queries (shop, search results, widgets).
	 *
	 * @param array $meta_query Existing meta query args.
	 * @return array
	 */
	public static function exclude_from_product_query( array $meta_query ): array {
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_reshelfy_is_return_item',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_reshelfy_is_return_item',
				'value'   => 'yes',
				'compare' => '!=',
			),
		);
		return $meta_query;
	}

	/**
	 * Exclude return items from standard WordPress search results.
	 *
	 * @param \WP_Query $query The current query.
	 */
	public static function exclude_from_wp_search( \WP_Query $query ): void {
		if ( ! $query->is_search() || ! $query->is_main_query() || is_admin() ) {
			return;
		}

		$meta_query   = $query->get( 'meta_query' );
		$meta_query   = is_array( $meta_query ) ? $meta_query : array();
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_reshelfy_is_return_item',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_reshelfy_is_return_item',
				'value'   => 'yes',
				'compare' => '!=',
			),
		);
		$query->set( 'meta_query', $meta_query );
	}

	/**
	 * Exclude return items from the WooCommerce REST API products endpoint.
	 *
	 * @param array            $args    Query args.
	 * @param \WP_REST_Request $request The REST request.
	 * @return array
	 */
	public static function exclude_from_rest_api( array $args, \WP_REST_Request $request ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $request is required by the woocommerce_rest_product_(object_)query hook signature.
		$args['meta_query'][] = array(
			'relation' => 'OR',
			array(
				'key'     => '_reshelfy_is_return_item',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_reshelfy_is_return_item',
				'value'   => 'yes',
				'compare' => '!=',
			),
		);
		return $args;
	}

	/**
	 * Block a direct REST API read of a single return item product.
	 *
	 * `exclude_from_rest_api()` above only filters WooCommerce's product *list* query
	 * (e.g. GET /wc/v3/products). A direct GET /wc/v3/products/{id} for a return item's
	 * own ID does not go through that query and would otherwise still expose the hidden
	 * product. This intercepts that route specifically and returns a 404 instead.
	 *
	 * @param mixed            $response Result to send to the client, or WP_Error.
	 * @param array            $handler  Route handler used for the request.
	 * @param \WP_REST_Request $request  The REST request.
	 * @return mixed
	 */
	public static function block_return_item_rest_read( $response, $handler, \WP_REST_Request $request ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( 'GET' !== $request->get_method() ) {
			return $response;
		}

		if ( ! preg_match( '#^/wc/v\d+/products/(\d+)$#', $request->get_route(), $matches ) ) {
			return $response;
		}

		if ( Reshelfy_Product::is_return_item( (int) $matches[1] ) ) {
			return new \WP_Error(
				'reshelfy_return_item_hidden',
				__( 'Product not found.', 'reshelfy-for-woocommerce' ),
				array( 'status' => 404 )
			);
		}

		return $response;
	}

	/**
	 * Validate that a return item being added to cart:
	 *   1. Is actually a Reshelfy return product (not spoofed ID).
	 *   2. Belongs to a published parent product.
	 *   3. Is in stock.
	 *
	 * @param bool $passed     Whether validation has passed so far.
	 * @param int  $product_id Product being added to cart.
	 * @return bool
	 */
	public static function validate_cart_addition( bool $passed, int $product_id ): bool {
		if ( ! Reshelfy_Product::is_return_item( $product_id ) ) {
			return $passed;
		}

		$parent_id = (int) get_post_meta( $product_id, '_reshelfy_parent_id', true );

		// The original product (and, for a variation, its variable parent) must
		// exist and be published. A trashed variable product leaves its variations
		// published, so checking the variation alone isn't enough.
		$container_id = $parent_id ? Reshelfy_Product::resolve_container_id( $parent_id ) : 0;
		if (
			! $parent_id
			|| 'publish' !== get_post_status( $parent_id )
			|| 'publish' !== get_post_status( $container_id )
		) {
			wc_add_notice(
				__( 'This item is no longer available.', 'reshelfy-for-woocommerce' ),
				'error'
			);
			return false;
		}

		// Must be in stock.
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_in_stock() ) {
			wc_add_notice(
				__( 'Sorry, this return item is out of stock.', 'reshelfy-for-woocommerce' ),
				'error'
			);
			return false;
		}

		return $passed;
	}

	/**
	 * Show condition badge in the cart item data.
	 *
	 * @param array $item_data Existing item data shown in cart.
	 * @param array $cart_item The cart item array.
	 * @return array
	 */
	public static function show_condition_in_cart( array $item_data, array $cart_item ): array {
		$product_id = $cart_item['product_id'] ?? 0;

		if ( ! Reshelfy_Product::is_return_item( $product_id ) ) {
			return $item_data;
		}

		$condition      = get_post_meta( $product_id, '_reshelfy_condition', true );
		$condition_note = get_post_meta( $product_id, '_reshelfy_condition_note', true );

		if ( $condition ) {
			$item_data[] = array(
				'key'   => __( 'Condition', 'reshelfy-for-woocommerce' ),
				'value' => Reshelfy_Product::get_condition_label( $condition ),
			);
		}

		if ( $condition_note ) {
			$item_data[] = array(
				'key'   => __( 'Condition note', 'reshelfy-for-woocommerce' ),
				'value' => esc_html( $condition_note ),
			);
		}

		return $item_data;
	}

	/**
	 * Save condition data to the order line item so it appears in admin + emails.
	 *
	 * @param \WC_Order_Item_Product $item          Order line item.
	 * @param string                 $cart_item_key Cart item key.
	 * @param array                  $values        Cart item values.
	 * @param \WC_Order              $order         The order.
	 */
	public static function save_condition_to_order_item( // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $cart_item_key, $values, $order are required by the woocommerce_checkout_create_order_line_item hook signature, even though this method doesn't need them.
		\WC_Order_Item_Product $item,
		string $cart_item_key,
		array $values,
		\WC_Order $order
	): void {
		$product_id = $item->get_product_id();

		if ( ! Reshelfy_Product::is_return_item( $product_id ) ) {
			return;
		}

		$condition      = get_post_meta( $product_id, '_reshelfy_condition', true );
		$condition_note = get_post_meta( $product_id, '_reshelfy_condition_note', true );

		if ( $condition ) {
			$item->add_meta_data(
				__( 'Condition', 'reshelfy-for-woocommerce' ),
				Reshelfy_Product::get_condition_label( $condition ),
				true
			);
		}

		if ( $condition_note ) {
			$item->add_meta_data(
				__( 'Condition note', 'reshelfy-for-woocommerce' ),
				$condition_note,
				true
			);
		}
	}
}
