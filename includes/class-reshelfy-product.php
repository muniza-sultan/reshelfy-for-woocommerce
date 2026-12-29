<?php
/**
 * Reshelfy Product class.
 *
 * Handles creation, reading, updating, and deletion of return products.
 * Each return item is a hidden WooCommerce simple product linked to a parent
 * product (or, for a variable product, to one specific variation).
 *
 * @package Reshelfy_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Reshelfy_Product
 */
class Reshelfy_Product {

	/**
	 * Valid condition grades.
	 *
	 * @var array<string, string>
	 */
	public static array $conditions = array();

	/**
	 * Initialise hooks and properties.
	 */
	public static function init(): void {
		self::$conditions = self::get_saved_conditions();
	}

	/**
	 * The built-in condition grades.
	 *
	 * @return array<string, string> Condition key => label.
	 */
	public static function default_conditions(): array {
		return array(
			'like_new'   => __( 'Like New', 'reshelfy-for-woocommerce' ),
			'very_good'  => __( 'Very Good', 'reshelfy-for-woocommerce' ),
			'good'       => __( 'Good', 'reshelfy-for-woocommerce' ),
			'acceptable' => __( 'Acceptable', 'reshelfy-for-woocommerce' ),
		);
	}

	/**
	 * The condition grades admins can currently pick for new return items.
	 *
	 * @return array<string, string> Condition key => label.
	 */
	public static function get_saved_conditions(): array {
		$defaults = self::default_conditions();

		/**
		 * Filters the condition grades admins can pick from.
		 *
		 * Removing a condition only stops it being offered for new return items:
		 * existing items keep it, and still show its label, until they are edited.
		 *
		 * @since 1.0.0
		 * @param array<string, string> $conditions Condition key => label.
		 */
		/**
		 * A filter callback can return anything, whatever the docblock above says,
		 * so the result is checked below.
		 *
		 * @var mixed $filtered
		 */
		$filtered = apply_filters( 'reshelfy_conditions', $defaults );

		if ( ! is_array( $filtered ) ) {
			return $defaults;
		}

		// Keep only usable entries: a non-empty key and a non-empty text label.
		$conditions = array();
		foreach ( $filtered as $key => $label ) {
			$key   = sanitize_key( (string) $key );
			$label = is_scalar( $label ) ? sanitize_text_field( (string) $label ) : '';
			if ( '' === $key || '' === $label ) {
				continue;
			}
			$conditions[ $key ] = $label;
		}

		return ! empty( $conditions ) ? $conditions : $defaults;
	}

	/**
	 * Create a new return product linked to a parent product or variation.
	 *
	 * @param int   $parent_id Product ID (simple product) or variation ID (variable
	 *                         product) this return item is standing in for.
	 * @param array $data {
	 *     Return item data.
	 *
	 *     @type string $condition      Condition key; must exist in self::$conditions .
	 *     @type string $condition_note Admin note describing the condition.
	 *     @type float  $price          Sale price for this return item.
	 *     @type int    $quantity       Stock quantity (usually 1).
	 * }
	 * @return int|\WP_Error New product ID or WP_Error on failure.
	 */
	public static function create( int $parent_id, array $data ): int|\WP_Error {
		$parent = wc_get_product( $parent_id );

		if ( ! $parent ) {
			return new \WP_Error( 'invalid_parent', __( 'Parent product not found.', 'reshelfy-for-woocommerce' ) );
		}

		// Validate condition.
		$condition = sanitize_key( $data['condition'] ?? '' );
		if ( ! array_key_exists( $condition, self::$conditions ) ) {
			return new \WP_Error( 'invalid_condition', __( 'Invalid condition value.', 'reshelfy-for-woocommerce' ) );
		}

		// Validate price.
		$price = wc_format_decimal( $data['price'] ?? 0 );
		if ( $price <= 0 ) {
			return new \WP_Error( 'invalid_price', __( 'Price must be greater than zero.', 'reshelfy-for-woocommerce' ) );
		}

		$original_price = self::get_original_price( $parent );
		if ( null !== $original_price && $price > $original_price ) {
			return new \WP_Error( 'price_exceeds_original', __( 'Return item price cannot be greater than the original product price.', 'reshelfy-for-woocommerce' ) );
		}

		// Validate quantity.
		$quantity = absint( $data['quantity'] ?? 1 );
		if ( $quantity < 1 ) {
			$quantity = 1;
		}

		// Build the return product.
		$return_product = new \WC_Product_Simple();

		// A variation doesn't carry its own categories/tags/gallery (those only ever
		// live on the top-level product), and rarely carries its own description --
		// pull that data from the top-level product; everything else (weight/dimensions,
		// tax and shipping class) comes from $parent itself, since those genuinely can
		// differ per variation and WC_Product_Variation already falls back to the
		// parent's value internally when a variation hasn't overridden them.
		$top_level = $parent->get_parent_id() ? wc_get_product( $parent->get_parent_id() ) : $parent;
		$top_level = $top_level ? $top_level : $parent;

		// WC_Product_Variation::get_name() already includes the attribute summary by
		// default (WooCommerce appends it itself -- "Parent Title - Color: Red" -- when
		// the variation has no custom title of its own), so $parent->get_name() alone
		// is already distinguishable per variation; nothing needs appending here.
		$return_product->set_name( $parent->get_name() );
		$return_product->set_description( $top_level->get_description() );
		$return_product->set_short_description( $top_level->get_short_description() );
		$return_product->set_image_id( $parent->get_image_id() ? $parent->get_image_id() : $top_level->get_image_id() );
		$return_product->set_gallery_image_ids( $parent->get_gallery_image_ids() ? $parent->get_gallery_image_ids() : $top_level->get_gallery_image_ids() );
		$return_product->set_category_ids( $top_level->get_category_ids() );
		$return_product->set_tag_ids( $top_level->get_tag_ids() );
		$return_product->set_weight( $parent->get_weight() );
		$return_product->set_length( $parent->get_length() );
		$return_product->set_width( $parent->get_width() );
		$return_product->set_height( $parent->get_height() );
		$return_product->set_tax_class( $parent->get_tax_class() );
		$return_product->set_shipping_class_id( $parent->get_shipping_class_id() );

		// Carry the variation's own attribute values (Color: Red, Size: Large, etc.)
		// onto the return item as fixed (non-variation) product attributes, so they
		// show in its own "Additional information" tab -- otherwise that context is
		// lost entirely once it's a standalone simple product.
		if ( $parent instanceof \WC_Product_Variation ) {
			$return_product->set_attributes( self::build_variation_attributes( $parent, $top_level ) );
		}

		// Set return-specific data.
		$return_product->set_regular_price( $price );
		$return_product->set_price( $price );
		$return_product->set_manage_stock( true );
		$return_product->set_stock_quantity( $quantity );
		$return_product->set_stock_status( 'instock' );
		$return_product->set_catalog_visibility( 'hidden' );
		$return_product->set_status( 'publish' );
		try {
			$return_product->set_sku( self::generate_sku( $parent_id, $condition ) );
		} catch ( \WC_Data_Exception $e ) {
			// A filtered SKU WooCommerce rejects: save the item without a SKU rather than fail.
			$return_product->set_sku( '' );
		}

		// Save the product to get an ID.
		$return_product_id = $return_product->save();

		if ( ! $return_product_id ) {
			return new \WP_Error( 'save_failed', __( 'Failed to save return product.', 'reshelfy-for-woocommerce' ) );
		}

		// Store Reshelfy-specific meta.
		update_post_meta( $return_product_id, '_reshelfy_is_return_item', 'yes' );
		update_post_meta( $return_product_id, '_reshelfy_parent_id', $parent_id );
		update_post_meta( $return_product_id, '_reshelfy_condition', $condition );
		update_post_meta( $return_product_id, '_reshelfy_condition_note', sanitize_textarea_field( $data['condition_note'] ?? '' ) );

		// Flag the container product (the variable parent, for a variation) so we know
		// it has return items somewhere, avoiding an expensive query on every PDP/meta-box load.
		update_post_meta( self::resolve_container_id( $parent_id ), '_reshelfy_has_returns', 'yes' );

		return $return_product_id;
	}

	/**
	 * Update an existing return product.
	 *
	 * @param int   $return_product_id The return product ID.
	 * @param array $data              Fields to update (same keys as create()).
	 * @return bool|\WP_Error True on success, WP_Error on failure.
	 */
	public static function update( int $return_product_id, array $data ): bool|\WP_Error {
		if ( ! self::is_return_item( $return_product_id ) ) {
			return new \WP_Error( 'not_return_item', __( 'Product is not a Reshelfy return item.', 'reshelfy-for-woocommerce' ) );
		}

		$product = wc_get_product( $return_product_id );
		if ( ! $product ) {
			return new \WP_Error( 'not_found', __( 'Return product not found.', 'reshelfy-for-woocommerce' ) );
		}

		if ( isset( $data['price'] ) ) {
			$price = wc_format_decimal( $data['price'] );

			$parent_id      = (int) get_post_meta( $return_product_id, '_reshelfy_parent_id', true );
			$parent         = $parent_id ? wc_get_product( $parent_id ) : false;
			$original_price = $parent ? self::get_original_price( $parent ) : null;

			if ( null !== $original_price && $price > $original_price ) {
				return new \WP_Error( 'price_exceeds_original', __( 'Return item price cannot be greater than the original product price.', 'reshelfy-for-woocommerce' ) );
			}

			$product->set_regular_price( $price );
			$product->set_price( $price );
		}

		if ( isset( $data['quantity'] ) ) {
			$product->set_stock_quantity( absint( $data['quantity'] ) );
		}

		if ( isset( $data['condition'] ) ) {
			$condition = sanitize_key( $data['condition'] );
			if ( array_key_exists( $condition, self::$conditions ) ) {
				update_post_meta( $return_product_id, '_reshelfy_condition', $condition );
			}
		}

		if ( isset( $data['condition_note'] ) ) {
			update_post_meta( $return_product_id, '_reshelfy_condition_note', sanitize_textarea_field( $data['condition_note'] ) );
		}

		$product->save();

		return true;
	}

	/**
	 * Delete a return product and clean up the container's flag if no returns remain.
	 *
	 * @param int $return_product_id The return product ID to delete.
	 * @return bool|\WP_Error True on success, WP_Error on failure.
	 */
	public static function delete( int $return_product_id ): bool|\WP_Error {
		if ( ! self::is_return_item( $return_product_id ) ) {
			return new \WP_Error( 'not_return_item', __( 'Product is not a Reshelfy return item.', 'reshelfy-for-woocommerce' ) );
		}

		$parent_id    = (int) get_post_meta( $return_product_id, '_reshelfy_parent_id', true );
		$container_id = $parent_id ? self::resolve_container_id( $parent_id ) : 0;

		// Force delete (skip trash) since this is a hidden utility product.
		wp_delete_post( $return_product_id, true );

		// If the container product has no return items left anywhere (across all its
		// variations, for a variable product), remove the flag.
		if ( $container_id && empty( self::get_by_container( $container_id ) ) ) {
			delete_post_meta( $container_id, '_reshelfy_has_returns' );
		}

		return true;
	}

	/**
	 * Get all return products for a given parent product or variation ID.
	 *
	 * @param int  $parent_id     Product or variation ID -- the exact value stored in
	 *                            each matching return item's _reshelfy_parent_id meta.
	 * @param bool $in_stock_only Whether to exclude out-of-stock items. Default false
	 *                            (admin views need to see and manage every return item,
	 *                            including sold-out ones; only customer-facing views
	 *                            should pass true).
	 * @return \WC_Product[] Array of WC_Product objects, sorted by price ascending.
	 */
	public static function get_by_parent( int $parent_id, bool $in_stock_only = false ): array {
		return self::get_by_ids( array( $parent_id ), $in_stock_only );
	}

	/**
	 * Get all return products belonging anywhere under a container product -- i.e.
	 * every variation's return items for a variable product, or the product's own
	 * return items otherwise.
	 *
	 * Use this (rather than get_by_parent()) whenever $container_id is a product ID
	 * as shown on its own edit screen or PDP: the meta box and the admin "Returns"
	 * list-table column both need this, since a variable product's return items live
	 * on its variations, not on the variable product's own ID.
	 *
	 * @param int  $container_id  Product ID as shown on its own edit screen / PDP.
	 * @param bool $in_stock_only Whether to exclude out-of-stock items.
	 * @return \WC_Product[] Array of WC_Product objects, sorted by price ascending.
	 */
	public static function get_by_container( int $container_id, bool $in_stock_only = false ): array {
		$container = wc_get_product( $container_id );

		if ( $container && $container->is_type( 'variable' ) ) {
			$variation_ids = $container->get_children();
			if ( empty( $variation_ids ) ) {
				return array();
			}
			return self::get_by_ids( $variation_ids, $in_stock_only );
		}

		return self::get_by_ids( array( $container_id ), $in_stock_only );
	}

	/**
	 * Shared query behind get_by_parent() and get_by_container().
	 *
	 * @param int[] $target_ids    One or more product/variation IDs to match against
	 *                             each return item's _reshelfy_parent_id meta.
	 * @param bool  $in_stock_only Whether to exclude out-of-stock items.
	 * @return \WC_Product[] Array of WC_Product objects, sorted by price ascending.
	 */
	private static function get_by_ids( array $target_ids, bool $in_stock_only ): array {
		$target_ids = array_map( 'absint', $target_ids );

		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- guarded by the _reshelfy_has_returns flag on the container product; only runs when return items are known to exist.
			'meta_query'     => array(
				array(
					'key'   => '_reshelfy_is_return_item',
					'value' => 'yes',
				),
				array(
					'key'     => '_reshelfy_parent_id',
					'value'   => $target_ids,
					'compare' => 'IN',
					'type'    => 'NUMERIC',
				),
			),
		);

		$posts    = get_posts( $args );
		$products = array();

		foreach ( $posts as $post ) {
			$product = wc_get_product( $post->ID );
			if ( ! $product ) {
				continue;
			}
			if ( $in_stock_only && ! $product->is_in_stock() ) {
				continue;
			}
			$products[] = $product;
		}

		// Sort by price ascending.
		usort(
			$products,
			function ( $a, $b ) {
				return $a->get_price() <=> $b->get_price();
			}
		);

		return $products;
	}

	/**
	 * The label shown on the collapsed toggle on the product page.
	 *
	 * @param \WC_Product|null $product The product (or, for a variable product,
	 *                                  the selected variation) the panel is for.
	 * @return string
	 */
	public static function get_panel_label( ?\WC_Product $product = null ): string {
		$default = __( 'More buying options', 'reshelfy-for-woocommerce' );

		/**
		 * Filters the label on the toggle that opens the return items panel.
		 *
		 * An empty value falls back to the default label.
		 *
		 * @since 1.0.0
		 * @param string           $label   The label. Default 'More buying options'.
		 * @param \WC_Product|null $product The product (or selected variation) the panel is for.
		 */
		$label = trim( wp_strip_all_tags( (string) apply_filters( 'reshelfy_panel_label', $default, $product ) ) );

		return ( '' !== $label ) ? $label : $default;
	}

	/**
	 * Check whether a product ID is a Reshelfy return item.
	 *
	 * @param int $product_id Product ID to check.
	 * @return bool
	 */
	public static function is_return_item( int $product_id ): bool {
		return 'yes' === get_post_meta( $product_id, '_reshelfy_is_return_item', true );
	}

	/**
	 * Check whether a container product has any return items.
	 *
	 * Uses the cached flag meta to avoid expensive queries on every PDP load.
	 * $parent_id here should be a container ID (see get_by_container()) -- a
	 * top-level product ID, not a variation ID.
	 *
	 * @param int $parent_id Container product ID.
	 * @return bool
	 */
	public static function parent_has_returns( int $parent_id ): bool {
		return 'yes' === get_post_meta( $parent_id, '_reshelfy_has_returns', true );
	}

	/**
	 * Resolve which product a return item's `_reshelfy_has_returns` flag belongs to.
	 *
	 * For a variation, that's its parent (variable) product -- the ID whose edit
	 * screen shows the Reshelfy meta box and whose PDP shows the frontend panel. For
	 * anything else (a simple product), it's the product itself.
	 *
	 * @param int $product_id A product or variation ID, e.g. from _reshelfy_parent_id.
	 * @return int
	 */
	public static function resolve_container_id( int $product_id ): int {
		$product = wc_get_product( $product_id );
		if ( $product && $product->get_parent_id() ) {
			return $product->get_parent_id();
		}
		return $product_id;
	}

	/**
	 * The "original" price a return item's price is capped against -- the
	 * current effective price (sale price if one is active, else regular
	 * price) of the parent product or variation being returned.
	 *
	 * @param \WC_Product $source_product The parent product or variation.
	 * @return float|null Null when the source product has no price set at
	 *                     all, in which case there's nothing sensible to cap against.
	 */
	private static function get_original_price( \WC_Product $source_product ): ?float {
		$price = $source_product->get_price();
		if ( '' === $price ) {
			$price = $source_product->get_regular_price();
		}
		return ( '' !== $price ) ? (float) $price : null;
	}

	/**
	 * Build the fixed (non-variation) WC_Product_Attribute list a return item
	 * should carry for the specific variation it stands in for -- e.g. a single
	 * "Color: Red" attribute rather than the full "Color: Red | Blue | Green"
	 * range the variable parent offers.
	 *
	 * @param \WC_Product_Variation $variation The variation being returned.
	 * @param \WC_Product           $top_level The variable (container) product,
	 *                                          needed to resolve a custom
	 *                                          (non-taxonomy) attribute's
	 *                                          original label.
	 * @return \WC_Product_Attribute[]
	 */
	private static function build_variation_attributes( \WC_Product_Variation $variation, \WC_Product $top_level ): array {
		$top_level_attributes = $top_level->get_attributes();
		$attributes           = array();

		foreach ( $variation->get_attributes() as $attribute_key => $value ) {
			// An empty value means "Any <attribute>" was selected for this variation --
			// there's no specific option to carry over.
			if ( '' === $value ) {
				continue;
			}

			$product_attribute = new \WC_Product_Attribute();
			$product_attribute->set_visible( true );
			$product_attribute->set_variation( false );
			$product_attribute->set_position( count( $attributes ) );

			if ( taxonomy_exists( $attribute_key ) ) {
				// Global (taxonomy) attribute, e.g. pa_color -- $value is the term slug.
				$term = get_term_by( 'slug', $value, $attribute_key );
				if ( ! $term ) {
					continue;
				}
				$product_attribute->set_id( wc_attribute_taxonomy_id_by_name( $attribute_key ) );
				$product_attribute->set_name( $attribute_key );
				$product_attribute->set_options( array( $term->term_id ) );
			} else {
				// Custom (per-product) attribute -- $value is the option text itself,
				// and $attribute_key is its sanitized slug; recover the original label
				// from the top-level product's own attribute list.
				$label = $attribute_key;
				foreach ( $top_level_attributes as $name => $top_attribute ) {
					if ( ! $top_attribute->is_taxonomy() && sanitize_title( $name ) === $attribute_key ) {
						$label = $name;
						break;
					}
				}
				$product_attribute->set_id( 0 );
				$product_attribute->set_name( $label );
				$product_attribute->set_options( array( $value ) );
			}

			$attributes[] = $product_attribute;
		}

		return $attributes;
	}

	/**
	 * Generate a unique, readable SKU for a return item.
	 *
	 * Default scheme: "{original SKU}-{prefix}{n}", e.g. TSHIRT-RED-R1, TSHIRT-RED-R2,
	 * where n is the lowest number not already used by another product. Products
	 * without a SKU of their own use their ID as the base, e.g. 123-R1.
	 *
	 * @param int    $parent_id Parent product or variation ID.
	 * @param string $condition Condition key of the return item.
	 * @return string
	 */
	private static function generate_sku( int $parent_id, string $condition ): string {
		$parent = wc_get_product( $parent_id );
		$base   = $parent ? (string) $parent->get_sku() : '';
		$base   = ( '' !== $base ) ? $base : (string) $parent_id;

		/**
		 * Filters the prefix placed before the running number in a return item's SKU.
		 *
		 * For example, return 'OB' to get TSHIRT-RED-OB1 instead of TSHIRT-RED-R1.
		 *
		 * @since 1.0.0
		 * @param string           $prefix The prefix. Default 'R'.
		 * @param \WC_Product|false $parent The original product or variation.
		 */
		$prefix = wc_clean( (string) apply_filters( 'reshelfy_sku_prefix', 'R', $parent ) );

		$number = 1;
		$sku    = $base . '-' . $prefix . $number;
		while ( ! wc_product_has_unique_sku( 0, $sku ) ) {
			++$number;
			$sku = $base . '-' . $prefix . $number;
			if ( $number > 9999 ) {
				$sku = $base . '-' . $prefix . uniqid();
				break;
			}
		}

		/**
		 * Filters the full SKU of a new return item.
		 *
		 * If the filtered SKU is empty or already used by another product, the
		 * default SKU is kept.
		 *
		 * @since 1.0.0
		 * @param string           $sku       The proposed SKU, e.g. TSHIRT-RED-R1.
		 * @param \WC_Product|false $parent    The original product or variation.
		 * @param string           $condition The return item's condition key, e.g. like_new.
		 * @param int              $number    The running number used in the proposed SKU.
		 */
		$filtered = wc_clean( (string) apply_filters( 'reshelfy_return_item_sku', $sku, $parent, $condition, $number ) );

		if ( '' !== $filtered && $filtered !== $sku && wc_product_has_unique_sku( 0, $filtered ) ) {
			return $filtered;
		}

		return $sku;
	}

	/**
	 * Get the human-readable condition label for a condition key.
	 *
	 * @param string $condition_key Condition key.
	 * @return string
	 */
	public static function get_condition_label( string $condition_key ): string {
		// 1. A condition currently offered.
		if ( isset( self::$conditions[ $condition_key ] ) ) {
			return self::$conditions[ $condition_key ];
		}

		// 2. A built-in condition that a filter has since removed: keep its
		// translated label, so existing items don't change wording.
		$defaults = self::default_conditions();
		if ( isset( $defaults[ $condition_key ] ) ) {
			return $defaults[ $condition_key ];
		}

		// 3. A custom condition nobody offers any more: best effort from its key.
		return ucfirst( str_replace( array( '_', '-' ), ' ', $condition_key ) );
	}
}
