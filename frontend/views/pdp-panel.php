<?php
/**
 * Frontend PDP panel -- "More options" / return items panel.
 *
 * Variables available:
 *   $product       WC_Product    the parent product (or, when rendered via the
 *                                 variation AJAX handler, the selected variation)
 *   $return_items  WC_Product[]  return items sorted by price ascending
 *
 * @package ReList_Lite_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this file is include()'d from a method, so these variables live in that method's local scope, not the true global scope PHPCS can't see through the include().
?>

<div class="relist-panel" id="relist-panel">

	<button type="button" class="relist-panel__toggle" id="relist-panel-toggle" aria-expanded="false" aria-controls="relist-panel-content">
		<?php echo esc_html( ReList_Product::get_panel_label( $product ) ); ?>
	</button>

	<div class="relist-panel__content" id="relist-panel-content" hidden>

		<p class="relist-panel__subtitle">
			<?php
			/**
			 * Filters the descriptive text shown under the panel toggle, above the
			 * list of return items, once the panel is expanded.
			 *
			 * @since 1.0.0
			 * @param string     $subtitle The default subtitle text.
			 * @param WC_Product $product  The parent (or variation) product the panel is for.
			 */
			$panel_subtitle = apply_filters(
				'relist_panel_subtitle',
				__( 'Returned or open-box units available at a discount.', 'relist-lite-for-woocommerce' ),
				$product
			);

			echo esc_html( $panel_subtitle );
			?>
		</p>

		<div class="relist-panel__items">

			<?php
			foreach ( $return_items as $item ) :
				$condition       = get_post_meta( $item->get_id(), '_return_condition', true );
				$condition_note  = get_post_meta( $item->get_id(), '_return_condition_note', true );
				$add_to_cart_url = add_query_arg(
					array(
						'add-to-cart' => $item->get_id(),
						'quantity'    => 1,
					),
					wc_get_cart_url()
				);
				?>

				<div class="relist-item" data-product-id="<?php echo esc_attr( $item->get_id() ); ?>">

					<div class="relist-item__condition">
						<span class="relist-condition-badge relist-condition--<?php echo esc_attr( $condition ); ?>">
							<?php echo esc_html( ReList_Product::get_condition_label( $condition ) ); ?>
						</span>
					</div>

					<?php if ( $condition_note ) : ?>
						<p class="relist-item__note">
							<?php echo esc_html( $condition_note ); ?>
						</p>
					<?php endif; ?>

					<div class="relist-item__footer">
						<div class="relist-item__price">
							<?php echo wp_kses_post( wc_price( $item->get_price() ) ); ?>
						</div>

						<div class="relist-item__actions">
							<?php if ( $item->is_in_stock() ) : ?>
								<a href="<?php echo esc_url( $add_to_cart_url ); ?>"
									class="button relist-add-to-cart"
									data-product-id="<?php echo esc_attr( $item->get_id() ); ?>"
									rel="nofollow">
									<?php esc_html_e( 'Add to cart', 'relist-lite-for-woocommerce' ); ?>
								</a>
							<?php else : ?>
								<span class="relist-out-of-stock">
									<?php esc_html_e( 'Out of stock', 'relist-lite-for-woocommerce' ); ?>
								</span>
							<?php endif; ?>
						</div>
					</div>

				</div>

			<?php endforeach; ?>

		</div>

	</div>

</div>
