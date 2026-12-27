<?php
/**
 * Shared helpers for Reshelfy tests.
 *
 * @package Reshelfy_For_WooCommerce
 */

/**
 * Base test case: makes products and return items, and resets plugin state.
 */
abstract class Reshelfy_Test_Case extends WP_UnitTestCase {

	/**
	 * Reset the cached condition list after each test, since some tests filter it.
	 */
	public function tear_down(): void {
		parent::tear_down();
		Reshelfy_Product::init();
	}

	/**
	 * A published simple product.
	 *
	 * @param string $sku   SKU ('' for none).
	 * @param string $price Regular price.
	 * @param string $name  Product name.
	 */
	protected function make_simple_product( string $sku = 'RED-BOOK', string $price = '8.00', string $name = 'Red Book' ): WC_Product_Simple {
		$product = new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( $price );
		if ( '' !== $sku ) {
			$product->set_sku( $sku );
		}
		$product->set_status( 'publish' );
		$product->save();

		return wc_get_product( $product->get_id() );
	}

	/**
	 * A published variable product with Red (20.00) and Blue (18.00) variations.
	 *
	 * @return array{0: WC_Product_Variable, 1: array<string, WC_Product_Variation>}
	 */
	protected function make_variable_product(): array {
		$attribute = new WC_Product_Attribute();
		$attribute->set_name( 'Color' );
		$attribute->set_options( array( 'Red', 'Blue' ) );
		$attribute->set_visible( true );
		$attribute->set_variation( true );

		$parent = new WC_Product_Variable();
		$parent->set_name( 'V-Neck T-Shirt' );
		$parent->set_sku( 'VNECK-TEE' );
		$parent->set_attributes( array( $attribute ) );
		$parent->set_status( 'publish' );
		$parent->save();

		$variations = array();
		foreach ( array( 'Red' => '20.00', 'Blue' => '18.00' ) as $color => $price ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $parent->get_id() );
			$variation->set_attributes( array( 'color' => $color ) );
			$variation->set_regular_price( $price );
			$variation->set_sku( 'VNECK-TEE-' . strtoupper( $color ) );
			$variation->set_status( 'publish' );
			$variation->save();
			$variations[ $color ] = wc_get_product( $variation->get_id() );
		}

		WC_Product_Variable::sync( $parent->get_id() );

		return array( wc_get_product( $parent->get_id() ), $variations );
	}

	/**
	 * Add a return item and fail the test straight away if that doesn't work.
	 *
	 * @param int   $parent_id Product or variation ID.
	 * @param array $data      Overrides for condition, condition_note, price, quantity.
	 * @return int Return item ID.
	 */
	protected function add_return_item( int $parent_id, array $data = array() ): int {
		$result = Reshelfy_Product::create(
			$parent_id,
			array_merge(
				array(
					'condition'      => 'good',
					'condition_note' => 'Small crease on the back cover.',
					'price'          => '5.00',
					'quantity'       => 1,
				),
				$data
			)
		);

		$this->assertIsInt( $result, is_wp_error( $result ) ? $result->get_error_message() : 'create() did not return an ID' );

		return $result;
	}

	/**
	 * Assert that create() refused with a given error code.
	 *
	 * @param string             $code   Expected WP_Error code.
	 * @param int|WP_Error|mixed $result What create()/update() returned.
	 */
	protected function assertRefusedWith( string $code, $result ): void {
		$this->assertWPError( $result );
		$this->assertSame( $code, $result->get_error_code() );
	}
}
