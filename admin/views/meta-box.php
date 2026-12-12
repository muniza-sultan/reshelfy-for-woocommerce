<?php
/**
 * Admin meta box view -- ReList return items manager.
 *
 * Variables available:
 *   $post          WP_Post  -- current product post
 *   $return_items  array    -- WC_Product[] return items for this product
 *   $is_variable   bool     -- whether $post is a variable product
 *   $variations    array    -- variation_id => display label, when $is_variable is true
 *
 * @package ReList_Lite_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this file is include()'d from a method, so these variables live in that method's local scope, not the true global scope PHPCS can't see through the include().
?>

<div class="relist-meta-box" id="relist-meta-box">

	<?php if ( ! empty( $return_items ) ) : ?>

		<div class="relist-items-list" id="relist-items-list">
			<table class="relist-table">
				<thead>
					<tr>
						<?php if ( $is_variable ) : ?>
							<th><?php esc_html_e( 'Applies to', 'relist-lite-for-woocommerce' ); ?></th>
						<?php endif; ?>
						<th><?php esc_html_e( 'SKU', 'relist-lite-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Condition', 'relist-lite-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Note', 'relist-lite-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Price', 'relist-lite-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Stock', 'relist-lite-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'relist-lite-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $return_items as $item ) : ?>
						<?php
						$condition      = get_post_meta( $item->get_id(), '_return_condition', true );
						$condition_note = get_post_meta( $item->get_id(), '_return_condition_note', true );
						$item_parent_id = (int) get_post_meta( $item->get_id(), '_return_parent_id', true );
						$applies_to     = $variations[ $item_parent_id ] ?? __( '(variation no longer exists)', 'relist-lite-for-woocommerce' );
						?>
						<tr data-return-id="<?php echo esc_attr( $item->get_id() ); ?>">
							<?php if ( $is_variable ) : ?>
								<td><?php echo esc_html( $applies_to ); ?></td>
							<?php endif; ?>
							<td><code><?php echo esc_html( $item->get_sku() ? $item->get_sku() : '–' ); ?></code></td>
							<td>
								<span class="relist-condition-badge relist-condition--<?php echo esc_attr( $condition ); ?>">
									<?php echo esc_html( ReList_Product::get_condition_label( $condition ) ); ?>
								</span>
							</td>
							<td><?php echo $condition_note ? esc_html( $condition_note ) : '-'; ?></td>
							<td><?php echo wp_kses_post( wc_price( $item->get_price() ) ); ?></td>
							<td><?php echo esc_html( $item->get_stock_quantity() ); ?></td>
							<td class="relist-actions">
								<button type="button" class="button relist-edit-item"
									data-id="<?php echo esc_attr( $item->get_id() ); ?>"
									data-condition="<?php echo esc_attr( $condition ); ?>"
									data-condition-label="<?php echo esc_attr( ReList_Product::get_condition_label( $condition ) ); ?>"
									data-note="<?php echo esc_attr( $condition_note ); ?>"
									data-price="<?php echo esc_attr( $item->get_price() ); ?>"
									data-qty="<?php echo esc_attr( $item->get_stock_quantity() ); ?>">
									<?php esc_html_e( 'Edit', 'relist-lite-for-woocommerce' ); ?>
								</button>
								<button type="button" class="button button-link-delete relist-delete-item"
									data-id="<?php echo esc_attr( $item->get_id() ); ?>">
									<?php esc_html_e( 'Delete', 'relist-lite-for-woocommerce' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

	<?php else : ?>

		<p class="relist-empty-state" id="relist-empty-state">
			<?php esc_html_e( 'No return items yet. Add one below.', 'relist-lite-for-woocommerce' ); ?>
		</p>

	<?php endif; ?>

	<hr class="relist-divider">

	<div class="relist-form" id="relist-form">
		<h4 class="relist-form__title" id="relist-form-title">
			<?php esc_html_e( 'Add a return item', 'relist-lite-for-woocommerce' ); ?>
		</h4>

		<?php
		/*
		 * These fields sit inside the product edit form, but they are saved over AJAX
		 * by relist-admin.js, which also validates them. form="relist-return-item-form"
		 * points at a form that doesn't exist, so the browser leaves them out of the
		 * product's Publish / Update submit: no "Please select an item" blocking the
		 * save, and nothing extra posted with the product.
		 */
		?>
		<input type="hidden" id="relist-return-item-id" value="">

		<table class="form-table relist-form-table">
			<?php if ( $is_variable ) : ?>
				<tr>
					<th scope="row">
						<label for="relist-variation-id"><?php esc_html_e( 'Variation', 'relist-lite-for-woocommerce' ); ?> <span class="required">*</span></label>
					</th>
					<td>
						<select id="relist-variation-id" form="relist-return-item-form" class="relist-variation-select">
							<option value=""><?php esc_html_e( '-- Select a variation --', 'relist-lite-for-woocommerce' ); ?></option>
							<?php foreach ( $variations as $variation_id => $label ) : ?>
								<option value="<?php echo esc_attr( $variation_id ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'This is a variable product - pick which specific variation the returned unit is.', 'relist-lite-for-woocommerce' ); ?></p>
					</td>
				</tr>
			<?php endif; ?>
			<tr>
				<th scope="row">
					<label for="relist-condition"><?php esc_html_e( 'Condition', 'relist-lite-for-woocommerce' ); ?> <span class="required">*</span></label>
				</th>
				<td>
					<select id="relist-condition" form="relist-return-item-form">
						<option value=""><?php esc_html_e( '-- Select condition --', 'relist-lite-for-woocommerce' ); ?></option>
						<?php foreach ( ReList_Product::$conditions as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>">
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="relist-condition-note"><?php esc_html_e( 'Condition note', 'relist-lite-for-woocommerce' ); ?></label>
				</th>
				<td>
					<textarea id="relist-condition-note" form="relist-return-item-form" rows="3"
						placeholder="<?php esc_attr_e( 'e.g. Minor scratch on back panel, fully functional.', 'relist-lite-for-woocommerce' ); ?>"></textarea>
					<p class="description"><?php esc_html_e( 'Shown to the customer on the product page.', 'relist-lite-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="relist-price"><?php esc_html_e( 'Price', 'relist-lite-for-woocommerce' ); ?> <span class="required">*</span></label>
				</th>
				<?php
				$relist_price_max = ! $is_variable ? (float) wc_get_product( $post->ID )->get_price() : null;
				?>
				<td>
					<input type="number" id="relist-price" form="relist-return-item-form"
						min="0.01" <?php echo ( $relist_price_max > 0 ) ? 'max="' . esc_attr( $relist_price_max ) . '"' : ''; ?>
						step="0.01" placeholder="0.00">
					<?php if ( $is_variable ) : ?>
						<p class="description" id="relist-original-price">
							<?php esc_html_e( 'Select a variation above to see its original price.', 'relist-lite-for-woocommerce' ); ?>
						</p>
					<?php else : ?>
						<p class="description">
							<?php
							printf(
								/* translators: %s: original product price */
								esc_html__( 'Original price: %s', 'relist-lite-for-woocommerce' ),
								wp_kses_post( wc_price( wc_get_product( $post->ID )->get_price() ) )
							);
							?>
						</p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="relist-quantity"><?php esc_html_e( 'Quantity', 'relist-lite-for-woocommerce' ); ?></label>
				</th>
				<td>
					<input type="number" id="relist-quantity" form="relist-return-item-form"
						min="1" step="1" value="1">
					<p class="description"><?php esc_html_e( 'Usually 1 for a single returned unit.', 'relist-lite-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>

		<div class="relist-form-actions">
			<button type="button" class="button button-primary" id="relist-save-btn">
				<?php esc_html_e( 'Add return item', 'relist-lite-for-woocommerce' ); ?>
			</button>
			<button type="button" class="button" id="relist-cancel-btn" style="display:none;">
				<?php esc_html_e( 'Cancel', 'relist-lite-for-woocommerce' ); ?>
			</button>
			<span class="relist-feedback" id="relist-feedback"></span>
		</div>
	</div>

</div>
