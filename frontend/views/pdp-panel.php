<?php
/**
 * Frontend PDP panel -- "More options" / return items panel.
 *
 * Variables available:
 *   $product       WC_Product    the parent product (or, when rendered via the
 *                                 variation AJAX handler, the selected variation)
 *   $return_items  WC_Product[]  return items sorted by price ascending
 *
 * @package Reshelfy_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this file is include()'d from a method, so these variables live in that method's local scope, not the true global scope PHPCS can't see through the include().
?>

<div class="reshelfy-panel" id="reshelfy-panel">

	<button type="button" class="reshelfy-panel__toggle" id="reshelfy-panel-toggle" aria-expanded="false" aria-controls="reshelfy-panel-content">
		<?php echo esc_html( Reshelfy_Product::get_panel_label( $product ) ); ?>
	</button>

	<div class="reshelfy-panel__content" id="reshelfy-panel-content" hidden>

		<p class="reshelfy-panel__subtitle">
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
				'reshelfy_panel_subtitle',
				__( 'Returned or open-box units available at a discount.', 'reshelfy-for-woocommerce' ),
				$product
			);

			echo esc_html( $panel_subtitle );
			?>
		</p>

		<div class="reshelfy-panel__items">

			<?php
			foreach ( $return_items as $item ) :
				$condition       = get_post_meta( $item->get_id(), '_reshelfy_condition', true );
				$condition_note  = get_post_meta( $item->get_id(), '_reshelfy_condition_note', true );
				$add_to_cart_url = add_query_arg(
					array(
						'add-to-cart' => $item->get_id(),
						'quantity'    => 1,
					),
					wc_get_cart_url()
				);
				?>

				<div class="reshelfy-item" data-product-id="<?php echo esc_attr( $item->get_id() ); ?>">

					<div class="reshelfy-item__condition">
						<span class="reshelfy-condition-badge reshelfy-condition--<?php echo esc_attr( $condition ); ?>">
							<?php echo esc_html( Reshelfy_Product::get_condition_label( $condition ) ); ?>
						</span>
					</div>

					<?php if ( $condition_note ) : ?>
						<p class="reshelfy-item__note">
							<?php echo esc_html( $condition_note ); ?>
						</p>
					<?php endif; ?>

					<div class="reshelfy-item__footer">
						<div class="reshelfy-item__price">
							<?php echo wp_kses_post( wc_price( $item->get_price() ) ); ?>
						</div>

						<div class="reshelfy-item__actions">
							<?php if ( $item->is_in_stock() ) : ?>
								<a href="<?php echo esc_url( $add_to_cart_url ); ?>"
									class="button reshelfy-add-to-cart"
									data-product-id="<?php echo esc_attr( $item->get_id() ); ?>"
									rel="nofollow">
									<?php esc_html_e( 'Add to cart', 'reshelfy-for-woocommerce' ); ?>
								</a>
							<?php else : ?>
								<span class="reshelfy-out-of-stock">
									<?php esc_html_e( 'Out of stock', 'reshelfy-for-woocommerce' ); ?>
								</span>
							<?php endif; ?>
						</div>
					</div>

				</div>

			<?php endforeach; ?>

		</div>

	</div>

</div>
