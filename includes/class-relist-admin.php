<?php
/**
 * ReList Admin class.
 *
 * Handles the admin UI: meta box on product edit page,
 * product list column, and AJAX save/delete handlers.
 *
 * @package ReList_Lite_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class ReList_Admin
 */
class ReList_Admin {

	/**
	 * Register all admin hooks.
	 */
	public static function init(): void {
		// Meta box on product edit screen.
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_box' ) );

		// Custom column in product list.
		add_filter( 'manage_product_posts_columns', array( __CLASS__, 'add_product_list_column' ) );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'render_product_list_column' ), 10, 2 );

		// In the product list, label return items under their name (after
		// WooCommerce's own name column output) and link back to the original.
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'render_return_item_label' ), 20, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'add_view_original_row_action' ), 10, 2 );

		// Admin product list filter dropdown.
		add_action( 'restrict_manage_posts', array( __CLASS__, 'add_filter_dropdown' ) );
		add_filter( 'parse_query', array( __CLASS__, 'filter_by_return_items' ) );

		// Enqueue admin assets.
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		// AJAX handlers.
		add_action( 'wp_ajax_relist_save_return_item', array( __CLASS__, 'ajax_save_return_item' ) );
		add_action( 'wp_ajax_relist_delete_return_item', array( __CLASS__, 'ajax_delete_return_item' ) );
	}

	/**
	 * Register the ReList meta box on the product edit page.
	 */
	public static function register_meta_box(): void {
		add_meta_box(
			'relist-return-items',
			__( 'ReList - Return Items', 'relist-lite-for-woocommerce' ),
			array( __CLASS__, 'render_meta_box' ),
			'product',
			'normal',
			'default'
		);
	}

	/**
	 * Render the meta box HTML.
	 *
	 * @param \WP_Post $post The current product post.
	 */
	public static function render_meta_box( \WP_Post $post ): void {
		// Don't show on return items themselves.
		if ( ReList_Product::is_return_item( $post->ID ) ) {
			echo '<p>' . esc_html__( 'This product is itself a ReList return item.', 'relist-lite-for-woocommerce' ) . '</p>';
			return;
		}

		wp_nonce_field( 'relist_meta_box_nonce', 'relist_nonce' );

		$product     = wc_get_product( $post->ID );
		$is_variable = $product && $product->is_type( 'variable' );
		$variations  = $is_variable ? self::get_variation_choices( $product ) : array();

		// A variable product's return items live on its variations, not on the
		// variable product's own ID, so the container-aware lookup is required here.
		$return_items = ReList_Product::get_by_container( $post->ID );

		include RELIST_PLUGIN_DIR . 'admin/views/meta-box.php';
	}

	/**
	 * Build a variation_id => display label map for the "Variation" picker.
	 *
	 * @param \WC_Product $product The variable product being edited.
	 * @return array<int, string>
	 */
	private static function get_variation_choices( \WC_Product $product ): array {
		$choices = array();

		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation ) {
				continue;
			}

			$summary = $variation->get_attribute_summary();
			$label   = ( '' !== $summary ) ? $summary : $variation->get_formatted_name();

			if ( $variation->get_sku() ) {
				/* translators: 1: variation attribute summary, 2: variation SKU */
				$label = sprintf( __( '%1$s (SKU: %2$s)', 'relist-lite-for-woocommerce' ), $label, $variation->get_sku() );
			}

			$choices[ $variation_id ] = $label;
		}

		return $choices;
	}

	/**
	 * Add a "Return Items" column to the product list table.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function add_product_list_column( array $columns ): array {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'name' === $key ) {
				$new['relist_returns'] = __( 'Returns', 'relist-lite-for-woocommerce' );
			}
		}
		return $new;
	}

	/**
	 * Render the return items column cell.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product post ID.
	 */
	public static function render_product_list_column( string $column, int $post_id ): void {
		if ( 'relist_returns' !== $column ) {
			return;
		}

		if ( ReList_Product::is_return_item( $post_id ) ) {
			$parent_id  = (int) get_post_meta( $post_id, '_return_parent_id', true );
			$parent_url = $parent_id ? get_edit_post_link( $parent_id ) : '#';
			$condition  = get_post_meta( $post_id, '_return_condition', true );
			echo '<span class="relist-badge relist-badge--return">' .
				esc_html( ReList_Product::get_condition_label( $condition ) ) .
				'</span> <a href="' . esc_url( $parent_url ) . '">' .
				esc_html__( 'View parent', 'relist-lite-for-woocommerce' ) .
				'</a>';
			return;
		}

		if ( ReList_Product::parent_has_returns( $post_id ) ) {
			// Container-aware: a variable product's items live on its variations.
			$items = ReList_Product::get_by_container( $post_id );
			echo '<span class="relist-badge relist-badge--count">' .
				sprintf(
					/* translators: %d: number of return items */
					esc_html( _n( '%d return item', '%d return items', count( $items ), 'relist-lite-for-woocommerce' ) ),
					count( $items )
				) .
				'</span>';
		} else {
			echo '<span class="relist-none">-</span>';
		}
	}

	/**
	 * Under a return item's name in the product list, show a one-line grey label:
	 * "Return item · <condition> · "<start of the note>"". It is cut to one line
	 * with CSS; hovering shows the full note.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product post ID.
	 */
	public static function render_return_item_label( string $column, int $post_id ): void {
		if ( 'name' !== $column || ! ReList_Product::is_return_item( $post_id ) ) {
			return;
		}

		$condition = (string) get_post_meta( $post_id, '_return_condition', true );
		$note      = trim( (string) get_post_meta( $post_id, '_return_condition_note', true ) );

		$parts = array(
			__( 'Return item', 'relist-lite-for-woocommerce' ),
			ReList_Product::get_condition_label( $condition ),
		);

		if ( '' !== $note ) {
			// The CSS cuts the line to fit; this only stops very long notes being sent at all.
			$note_one_line = preg_replace( '/\s+/', ' ', $note );
			$parts[]       = '“' . wp_html_excerpt( $note_one_line, 120, '…' ) . '”';
		}

		printf(
			'<span class="relist-list-label" title="%1$s">%2$s</span>',
			esc_attr( $note ),
			esc_html( implode( ' · ', $parts ) )
		);
	}

	/**
	 * Add a "View original" link to a return item's row actions in the product list.
	 *
	 * @param array<string, string> $actions Row action links.
	 * @param \WP_Post              $post    The post in this row.
	 * @return array<string, string>
	 */
	public static function add_view_original_row_action( array $actions, \WP_Post $post ): array {
		if ( 'product' !== $post->post_type || ! ReList_Product::is_return_item( $post->ID ) ) {
			return $actions;
		}

		$parent_id    = (int) get_post_meta( $post->ID, '_return_parent_id', true );
		$container_id = $parent_id ? ReList_Product::resolve_container_id( $parent_id ) : 0;
		$edit_link    = $container_id ? get_edit_post_link( $container_id ) : '';

		if ( $edit_link ) {
			$actions['relist_view_original'] = sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $edit_link ),
				esc_html__( 'View original', 'relist-lite-for-woocommerce' )
			);
		}

		return $actions;
	}

	/**
	 * Add a filter dropdown to the product list to show only return items.
	 *
	 * @param string $post_type Current post type.
	 */
	public static function add_filter_dropdown( string $post_type ): void {
		if ( 'product' !== $post_type ) {
			return;
		}

		$current = sanitize_key( wp_unslash( $_GET['relist_filter'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list-table filter dropdown, not a state-changing action.

		echo '<select name="relist_filter" id="relist_filter">';
		echo '<option value="">' . esc_html__( 'All products', 'relist-lite-for-woocommerce' ) . '</option>';
		echo '<option value="return_items" ' . selected( $current, 'return_items', false ) . '>' .
			esc_html__( 'ReList return items only', 'relist-lite-for-woocommerce' ) .
			'</option>';
		echo '<option value="has_returns" ' . selected( $current, 'has_returns', false ) . '>' .
			esc_html__( 'Products with return items', 'relist-lite-for-woocommerce' ) .
			'</option>';
		echo '</select>';
	}

	/**
	 * Filter the product list query based on the relist_filter dropdown.
	 *
	 * @param \WP_Query $query The current query.
	 */
	public static function filter_by_return_items( \WP_Query $query ): void {
		global $pagenow;

		if ( 'edit.php' !== $pagenow || ! is_admin() ) {
			return;
		}

		$filter = sanitize_key( wp_unslash( $_GET['relist_filter'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list-table filter dropdown, not a state-changing action.

		if ( 'return_items' === $filter ) {
			$query->query_vars['meta_query'][] = array(
				'key'   => '_is_return_item',
				'value' => 'yes',
			);
		} elseif ( 'has_returns' === $filter ) {
			$query->query_vars['meta_query'][] = array(
				'key'   => '_relist_has_returns',
				'value' => 'yes',
			);
		}
	}

	/**
	 * Enqueue admin CSS and JS only on the product edit screen.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style(
			'relist-admin',
			RELIST_PLUGIN_URL . 'admin/assets/relist-admin.css',
			array(),
			RELIST_VERSION
		);

		// The product list only needs the styles (Returns column, return item label).
		if ( 'edit.php' === $hook ) {
			return;
		}

		wp_enqueue_script(
			'relist-admin',
			RELIST_PLUGIN_URL . 'admin/assets/relist-admin.js',
			// selectWoo is WooCommerce's own bundled select2 fork; it's already
			// registered on this screen by Woo's own Product Data meta box
			// (categories, tags, attributes, linked products all use it).
			array( 'jquery', 'selectWoo' ),
			RELIST_VERSION,
			true
		);

		// For a variable product, localize each variation's price so the "Add a
		// return item" form can show it as a live hint once a variation is picked,
		// and so the price field can be validated against it client-side (the
		// authoritative check still happens server-side in ReList_Product).
		$product                = wc_get_product( get_the_ID() );
		$variation_prices       = array();
		$variation_price_values = array();
		$original_price_value   = null;

		if ( $product && $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $variation_id ) {
				$variation = wc_get_product( $variation_id );
				if ( $variation ) {
					$variation_prices[ $variation_id ]       = wp_kses_post( wc_price( $variation->get_price() ) );
					$variation_price_values[ $variation_id ] = (float) $variation->get_price();
				}
			}
		} elseif ( $product ) {
			$original_price_value = ( '' !== $product->get_price() ) ? (float) $product->get_price() : null;
		}

		wp_localize_script(
			'relist-admin',
			'relistAdmin',
			array(
				'ajaxUrl'              => admin_url( 'admin-ajax.php' ),
				'nonce'                => wp_create_nonce( 'relist_admin_nonce' ),
				'productId'            => get_the_ID(),
				'variationPrices'      => $variation_prices,
				'variationPriceValues' => $variation_price_values,
				'originalPriceValue'   => $original_price_value,
				'i18n'                 => array(
					'addTitle'             => __( 'Add a return item', 'relist-lite-for-woocommerce' ),
					'addButton'            => __( 'Add return item', 'relist-lite-for-woocommerce' ),
					'editTitle'            => __( 'Edit return item', 'relist-lite-for-woocommerce' ),
					'saveChanges'          => __( 'Save changes', 'relist-lite-for-woocommerce' ),
					'confirmDelete'        => __( 'Are you sure you want to delete this return item? This cannot be undone.', 'relist-lite-for-woocommerce' ),
					'saving'               => __( 'Saving…', 'relist-lite-for-woocommerce' ),
					'saved'                => __( 'Saved!', 'relist-lite-for-woocommerce' ),
					'error'                => __( 'Something went wrong. Please try again.', 'relist-lite-for-woocommerce' ),
					'selectCondition'      => __( 'Please select a condition.', 'relist-lite-for-woocommerce' ),
					/* translators: %s: condition label, e.g. "Acceptable" */
					'retiredCondition'     => __( '%s (no longer offered)', 'relist-lite-for-woocommerce' ),
					'invalidPrice'         => __( 'Please enter a valid price.', 'relist-lite-for-woocommerce' ),
					'selectVariation'      => __( 'Please select which variation this return item is for.', 'relist-lite-for-woocommerce' ),
					'originalPricePrefix'  => __( 'Original price:', 'relist-lite-for-woocommerce' ),
					'priceExceedsOriginal' => __( 'Price cannot be greater than the original product price.', 'relist-lite-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * AJAX: Save (create or update) a return item.
	 */
	public static function ajax_save_return_item(): void {
		check_ajax_referer( 'relist_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'relist-lite-for-woocommerce' ) ), 403 );
		}

		$parent_id      = absint( $_POST['parent_id'] ?? 0 );
		$return_item_id = absint( $_POST['return_item_id'] ?? 0 );

		$data = array(
			'condition'      => sanitize_key( wp_unslash( $_POST['condition'] ?? '' ) ),
			'condition_note' => sanitize_textarea_field( wp_unslash( $_POST['condition_note'] ?? '' ) ),
			'price'          => wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['price'] ?? '0' ) ) ),
			'quantity'       => absint( $_POST['quantity'] ?? 1 ),
		);

		if ( $return_item_id ) {
			// Update existing.
			$result = ReList_Product::update( $return_item_id, $data );
		} else {
			// Create new. $parent_id may be a simple product ID or a variation ID.
			if ( ! $parent_id ) {
				wp_send_json_error( array( 'message' => __( 'Invalid product.', 'relist-lite-for-woocommerce' ) ), 400 );
			}
			$result = ReList_Product::create( $parent_id, $data );
		}

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'message'        => __( 'Return item saved.', 'relist-lite-for-woocommerce' ),
				'return_item_id' => is_int( $result ) ? $result : $return_item_id,
			)
		);
	}

	/**
	 * AJAX: Delete a return item.
	 */
	public static function ajax_delete_return_item(): void {
		check_ajax_referer( 'relist_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'relist-lite-for-woocommerce' ) ), 403 );
		}

		$return_item_id = absint( $_POST['return_item_id'] ?? 0 );

		if ( ! $return_item_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid return item.', 'relist-lite-for-woocommerce' ) ), 400 );
		}

		$result = ReList_Product::delete( $return_item_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( array( 'message' => __( 'Return item deleted.', 'relist-lite-for-woocommerce' ) ) );
	}
}
