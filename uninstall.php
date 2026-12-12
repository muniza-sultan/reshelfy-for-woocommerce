<?php
/**
 * Uninstall ReList Lite for WooCommerce.
 *
 * Runs when the plugin is deleted via the WordPress admin.
 * Removes all plugin data: return item products, plugin postmeta and options.
 *
 * Uses WordPress APIs only (no direct SQL): wp_delete_post() also removes each
 * return item's postmeta and term relationships and updates term counts.
 *
 * @package ReList_Lite_For_WooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Run the full uninstall cleanup.
 *
 * Wrapped in a prefixed function so its variables stay out of the global scope.
 */
function relist_run_uninstall(): void {
	// Delete return items in batches, so a large store doesn't run out of memory.
	do {
		$return_item_ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-time uninstall cleanup, not a runtime hot path.
				'meta_key'       => '_is_return_item',
				'meta_value'     => 'yes', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- see above.
			)
		);

		$deleted = 0;
		foreach ( $return_item_ids as $return_item_id ) {
			if ( wp_delete_post( (int) $return_item_id, true ) ) {
				++$deleted;
			}
		}
		// Stop if nothing in this batch could be deleted, rather than loop forever.
	} while ( ! empty( $return_item_ids ) && $deleted > 0 );

	// Remove the "has return items" flag from original products.
	delete_post_meta_by_key( '_relist_has_returns' );

	// Remove plugin options.
	delete_option( 'relist_version' );
}

relist_run_uninstall();
