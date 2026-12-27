<?php
/**
 * Reshelfy Lifecycle class.
 *
 * Keeps return items in step with the product they belong to:
 *
 *   - original product moved to trash   -> its return items become drafts
 *   - original product restored         -> those return items are published again
 *   - original product or variation
 *     permanently deleted               -> its return items are deleted too
 *
 * Past orders are unaffected: WooCommerce stores the item name, price and the
 * condition label on the order line item itself.
 *
 * @package Reshelfy_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Reshelfy_Lifecycle
 */
class Reshelfy_Lifecycle {

	/**
	 * Meta key marking a return item that was set to draft because its original
	 * product was trashed, so only those are published again on restore.
	 */
	private const PARKED_META = '_reshelfy_parked_by_parent';

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'trashed_post', array( __CLASS__, 'on_trashed' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'on_untrashed' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'on_before_delete' ), 10, 2 );
	}

	/**
	 * Original product moved to trash: set its return items to draft.
	 *
	 * @param int $post_id Trashed post ID.
	 */
	public static function on_trashed( int $post_id ): void {
		if ( ! self::is_original_product( $post_id ) ) {
			return;
		}

		foreach ( self::find_return_item_ids( self::target_ids_for( $post_id ), array( 'publish' ) ) as $item_id ) {
			update_post_meta( $item_id, self::PARKED_META, 'yes' );
			wp_update_post(
				array(
					'ID'          => $item_id,
					'post_status' => 'draft',
				)
			);
		}
	}

	/**
	 * Original product restored from trash: publish the return items that were
	 * set to draft when it was trashed.
	 *
	 * @param int $post_id Restored post ID.
	 */
	public static function on_untrashed( int $post_id ): void {
		if ( ! self::is_original_product( $post_id ) ) {
			return;
		}

		foreach ( self::find_return_item_ids( self::target_ids_for( $post_id ), array( 'draft' ) ) as $item_id ) {
			if ( 'yes' !== get_post_meta( $item_id, self::PARKED_META, true ) ) {
				continue;
			}
			delete_post_meta( $item_id, self::PARKED_META );
			wp_update_post(
				array(
					'ID'          => $item_id,
					'post_status' => 'publish',
				)
			);
		}
	}

	/**
	 * Original product or variation about to be permanently deleted: delete its
	 * return items too.
	 *
	 * @param int           $post_id Post ID about to be deleted.
	 * @param \WP_Post|null $post    Post object.
	 */
	public static function on_before_delete( int $post_id, $post = null ): void {
		$post_type = $post instanceof \WP_Post ? $post->post_type : get_post_type( $post_id );

		if ( ! in_array( $post_type, array( 'product', 'product_variation' ), true ) || Reshelfy_Product::is_return_item( $post_id ) ) {
			return;
		}

		$item_ids = self::find_return_item_ids( self::target_ids_for( $post_id ), 'any' );
		if ( empty( $item_ids ) ) {
			return;
		}

		// For a single variation, the variable product stays: work out its ID now,
		// while the variation still exists.
		$container_id = 'product_variation' === $post_type ? (int) wp_get_post_parent_id( $post_id ) : 0;

		foreach ( $item_ids as $item_id ) {
			wp_delete_post( $item_id, true );
		}

		// Clear the variable product's "has returns" flag if nothing is left under it.
		if ( $container_id ) {
			$remaining = self::find_return_item_ids( self::target_ids_for( $container_id, $post_id ), 'any' );
			if ( empty( $remaining ) ) {
				delete_post_meta( $container_id, '_reshelfy_has_returns' );
			}
		}
	}

	/**
	 * Whether a post is a regular (non-return-item) WooCommerce product.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	private static function is_original_product( int $post_id ): bool {
		return 'product' === get_post_type( $post_id ) && ! Reshelfy_Product::is_return_item( $post_id );
	}

	/**
	 * The IDs a product's return items can point at: the product itself plus,
	 * for a variable product, every one of its variations.
	 *
	 * @param int $post_id    Product or variation ID.
	 * @param int $exclude_id A variation ID to leave out (one being deleted).
	 * @return int[]
	 */
	private static function target_ids_for( int $post_id, int $exclude_id = 0 ): array {
		$ids = array( $post_id );

		if ( 'product' === get_post_type( $post_id ) ) {
			// Query variations directly: a trashed variable product can't always be
			// loaded through wc_get_product(). Include trashed variations too:
			// WooCommerce trashes a variable product's variations at the same moment
			// as the product itself, and 'any' would leave them (and their return
			// items) out.
			$children = get_posts(
				array(
					'post_type'      => 'product_variation',
					'post_parent'    => $post_id,
					'post_status'    => array( 'publish', 'private', 'draft', 'pending', 'future', 'trash' ),
					'posts_per_page' => -1,
					'fields'         => 'ids',
				)
			);
			$ids      = array_merge( $ids, array_map( 'intval', $children ) );
		}

		return array_values( array_diff( $ids, array( $exclude_id ) ) );
	}

	/**
	 * Find return item IDs pointing at any of the given product/variation IDs.
	 *
	 * @param int[]           $target_ids Product or variation IDs.
	 * @param string|string[] $statuses   Post statuses to include.
	 * @return int[]
	 */
	private static function find_return_item_ids( array $target_ids, $statuses ): array {
		if ( empty( $target_ids ) ) {
			return array();
		}

		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => $statuses,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- only runs when a product is trashed, restored or deleted.
				'meta_query'     => array(
					array(
						'key'   => '_reshelfy_is_return_item',
						'value' => 'yes',
					),
					array(
						'key'     => '_reshelfy_parent_id',
						'value'   => array_map( 'absint', $target_ids ),
						'compare' => 'IN',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		return array_map( 'intval', $ids );
	}
}
