<?php
/**
 * Admin meta box view -- Reshelfy return items manager.
 *
 * Variables available:
 *   $post          WP_Post  -- current product post
 *   $return_items  array    -- WC_Product[] return items for this product
 *   $is_variable   bool     -- whether $post is a variable product
 *   $variations    array    -- variation_id => display label, when $is_variable is true
 *
 * @package Reshelfy_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this file is include()'d from a method, so these variables live in that method's local scope, not the true global scope PHPCS can't see through the include().
?>

<div class="reshelfy-meta-box" id="reshelfy-meta-box">

	<?php if ( ! empty( $return_items ) ) : ?>

		<div class="reshelfy-items-list" id="reshelfy-items-list">
			<table class="reshelfy-table">
				<thead>
					<tr>
						<?php if ( $is_variable ) : ?>
							<th><?php esc_html_e( 'Applies to', 'reshelfy-for-woocommerce' ); ?></th>
						<?php endif; ?>
						<th><?php esc_html_e( 'SKU', 'reshelfy-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Condition', 'reshelfy-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Note', 'reshelfy-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Price', 'reshelfy-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Stock', 'reshelfy-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'reshelfy-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $return_items as $item ) : ?>
						<?php
						$condition      = get_post_meta( $item->get_id(), '_reshelfy_condition', true );
						$condition_note = get_post_meta( $item->get_id(), '_reshelfy_condition_note', true );
						$item_parent_id = (int) get_post_meta( $item->get_id(), '_reshelfy_parent_id', true );
						$applies_to     = $variations[ $item_parent_id ] ?? __( '(variation no longer exists)', 'reshelfy-for-woocommerce' );
						?>
						<tr data-return-id="<?php echo esc_attr( $item->get_id() ); ?>">
							<?php if ( $is_variable ) : ?>
								<td><?php echo esc_html( $applies_to ); ?></td>
							<?php endif; ?>
							<td><code><?php echo esc_html( $item->get_sku() ? $item->get_sku() : '-' ); ?></code></td>
							<td>
								<span class="reshelfy-condition-badge reshelfy-condition--<?php echo esc_attr( $condition ); ?>">
									<?php echo esc_html( Reshelfy_Product::get_condition_label( $condition ) ); ?>
								</span>
							</td>
							<td><?php echo $condition_note ? esc_html( $condition_note ) : '-'; ?></td>
							<td><?php echo wp_kses_post( wc_price( $item->get_price() ) ); ?></td>
							<td><?php echo esc_html( $item->get_stock_quantity() ); ?></td>
							<td class="reshelfy-actions">
								<button type="button" class="button reshelfy-edit-item"
									data-id="<?php echo esc_attr( $item->get_id() ); ?>"
									data-condition="<?php echo esc_attr( $condition ); ?>"
									data-condition-label="<?php echo esc_attr( Reshelfy_Product::get_condition_label( $condition ) ); ?>"
									data-note="<?php echo esc_attr( $condition_note ); ?>"
									data-price="<?php echo esc_attr( $item->get_price() ); ?>"
									data-qty="<?php echo esc_attr( $item->get_stock_quantity() ); ?>">
									<?php esc_html_e( 'Edit', 'reshelfy-for-woocommerce' ); ?>
								</button>
								<button type="button" class="button button-link-delete reshelfy-delete-item"
									data-id="<?php echo esc_attr( $item->get_id() ); ?>">
									<?php esc_html_e( 'Delete', 'reshelfy-for-woocommerce' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

	<?php else : ?>

		<p class="reshelfy-empty-state" id="reshelfy-empty-state">
			<?php esc_html_e( 'No return items yet. Add one below.', 'reshelfy-for-woocommerce' ); ?>
		</p>

	<?php endif; ?>

	<hr class="reshelfy-divider">

	<div class="reshelfy-form" id="reshelfy-form">
		<h4 class="reshelfy-form__title" id="reshelfy-form-title">
			<?php esc_html_e( 'Add a return item', 'reshelfy-for-woocommerce' ); ?>
		</h4>

		<?php
		/*
		 * These fields sit inside the product edit form, but they are saved over AJAX
		 * by reshelfy-admin.js, which also validates them. form="reshelfy-return-item-form"
		 * points at a form that doesn't exist, so the browser leaves them out of the
		 * product's Publish / Update submit: no "Please select an item" blocking the
		 * save, and nothing extra posted with the product.
		 */
		?>
		<input type="hidden" id="reshelfy-return-item-id" value="">

		<table class="form-table reshelfy-form-table">
			<?php if ( $is_variable ) : ?>
				<tr>
					<th scope="row">
						<label for="reshelfy-variation-id"><?php esc_html_e( 'Variation', 'reshelfy-for-woocommerce' ); ?> <span class="required">*</span></label>
					</th>
					<td>
						<select id="reshelfy-variation-id" form="reshelfy-return-item-form" class="reshelfy-variation-select">
							<option value=""><?php esc_html_e( '-- Select a variation --', 'reshelfy-for-woocommerce' ); ?></option>
							<?php foreach ( $variations as $variation_id => $label ) : ?>
								<option value="<?php echo esc_attr( $variation_id ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'This is a variable product - pick which specific variation the returned unit is.', 'reshelfy-for-woocommerce' ); ?></p>
					</td>
				</tr>
			<?php endif; ?>
			<tr>
				<th scope="row">
					<label for="reshelfy-condition"><?php esc_html_e( 'Condition', 'reshelfy-for-woocommerce' ); ?> <span class="required">*</span></label>
				</th>
				<td>
					<select id="reshelfy-condition" form="reshelfy-return-item-form">
						<option value=""><?php esc_html_e( '-- Select condition --', 'reshelfy-for-woocommerce' ); ?></option>
						<?php foreach ( Reshelfy_Product::$conditions as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>">
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="reshelfy-condition-note"><?php esc_html_e( 'Condition note', 'reshelfy-for-woocommerce' ); ?></label>
				</th>
				<td>
					<textarea id="reshelfy-condition-note" form="reshelfy-return-item-form" rows="3"
						placeholder="<?php esc_attr_e( 'e.g. Minor scratch on back panel, fully functional.', 'reshelfy-for-woocommerce' ); ?>"></textarea>
					<p class="description"><?php esc_html_e( 'Shown to the customer on the product page.', 'reshelfy-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="reshelfy-price"><?php esc_html_e( 'Price', 'reshelfy-for-woocommerce' ); ?> <span class="required">*</span></label>
				</th>
				<?php
				$reshelfy_price_max = ! $is_variable ? (float) wc_get_product( $post->ID )->get_price() : null;
				?>
				<td>
					<input type="number" id="reshelfy-price" form="reshelfy-return-item-form"
						min="0.01" <?php echo ( $reshelfy_price_max > 0 ) ? 'max="' . esc_attr( $reshelfy_price_max ) . '"' : ''; ?>
						step="0.01" placeholder="0.00">
					<?php if ( $is_variable ) : ?>
						<p class="description" id="reshelfy-original-price">
							<?php esc_html_e( 'Select a variation above to see its original price.', 'reshelfy-for-woocommerce' ); ?>
						</p>
					<?php else : ?>
						<p class="description">
							<?php
							printf(
								/* translators: %s: original product price */
								esc_html__( 'Original price: %s', 'reshelfy-for-woocommerce' ),
								wp_kses_post( wc_price( wc_get_product( $post->ID )->get_price() ) )
							);
							?>
						</p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="reshelfy-quantity"><?php esc_html_e( 'Quantity', 'reshelfy-for-woocommerce' ); ?></label>
				</th>
				<td>
					<input type="number" id="reshelfy-quantity" form="reshelfy-return-item-form"
						min="1" step="1" value="1">
					<p class="description"><?php esc_html_e( 'Usually 1 for a single returned unit.', 'reshelfy-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>

		<div class="reshelfy-form-actions">
			<button type="button" class="button button-primary" id="reshelfy-save-btn">
				<?php esc_html_e( 'Add return item', 'reshelfy-for-woocommerce' ); ?>
			</button>
			<button type="button" class="button" id="reshelfy-cancel-btn" style="display:none;">
				<?php esc_html_e( 'Cancel', 'reshelfy-for-woocommerce' ); ?>
			</button>
			<span class="reshelfy-feedback" id="reshelfy-feedback"></span>
		</div>
	</div>

</div>
