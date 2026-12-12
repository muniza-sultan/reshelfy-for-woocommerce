<?php
/**
 * Uninstall ReList Lite for WooCommerce.
 *
 * Runs when the plugin is deleted via the WordPress admin.
 * Removes all plugin data: options, postmeta, and return products.
 *
 * @package ReList_Lite_For_WooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Run the full uninstall cleanup.
 *
 * Wrapped in a prefixed function (rather than running at the top level)
 * so its working variables stay in local scope instead of leaking into
 * the global namespace.
 */
function relist_run_uninstall(): void {
	global $wpdb;

	/**
	 * Delete all return item products and their meta.
	 * These are hidden WooCommerce products with _is_return_item = yes.
	 */
	// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time uninstall cleanup query, not a runtime hot path.
	$return_product_ids = $wpdb->get_col(
		"SELECT post_id FROM {$wpdb->postmeta}
		 WHERE meta_key = '_is_return_item'
		 AND meta_value = 'yes'"
	);

	if ( ! empty( $return_product_ids ) ) {
		$id_placeholders = implode( ', ', array_fill( 0, count( $return_product_ids ), '%d' ) );

		// Return items had categories/tags copied from their parent (see ReList_Product::create()).
		// Collect the affected term_taxonomy_ids first so their term counts can be recalculated
		// after the term relationships are removed below.
		$affected_term_taxonomy_ids = $wpdb->get_col(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $id_placeholders is a run of %d placeholders built above to match the array size, not raw user input.
				"SELECT DISTINCT term_taxonomy_id FROM {$wpdb->term_relationships} WHERE object_id IN ($id_placeholders)",
				$return_product_ids
			)
		);

		// Remove the now-orphaned term relationships themselves.
		$wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $id_placeholders is a run of %d placeholders built above to match the array size, not raw user input.
				"DELETE FROM {$wpdb->term_relationships} WHERE object_id IN ($id_placeholders)",
				$return_product_ids
			)
		);

		foreach ( $return_product_ids as $product_id ) {
			// Delete all postmeta for this return product.
			$wpdb->delete( $wpdb->postmeta, array( 'post_id' => (int) $product_id ) );
			// Delete the product post itself.
			$wpdb->delete( $wpdb->posts, array( 'ID' => (int) $product_id ) );
		}

		// Recalculate term counts left stale by the term relationships removed above.
		foreach ( $affected_term_taxonomy_ids as $term_taxonomy_id ) {
			$found_term = get_term_by( 'term_taxonomy_id', (int) $term_taxonomy_id );
			if ( $found_term ) {
				wp_update_term_count_now( array( $found_term->term_id ), $found_term->taxonomy );
			}
		}
	}

	/**
	 * Clean up all relist_ prefixed postmeta on parent products.
	 */
	// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time uninstall cleanup query, not a runtime hot path.
	$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_relist_has_returns' ) );

	/**
	 * Remove plugin options.
	 */
	delete_option( 'relist_version' );

}

relist_run_uninstall();
