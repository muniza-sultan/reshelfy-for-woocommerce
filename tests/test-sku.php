<?php
/**
 * Return item SKUs.
 *
 * @package Reshelfy_For_WooCommerce
 */

/**
 * SKU scheme and its filters.
 */
class Test_Sku extends Reshelfy_Test_Case {

	private function sku_of( int $item_id ): string {
		return wc_get_product( $item_id )->get_sku();
	}

	public function test_skus_number_up_from_the_original_and_keep_its_case(): void {
		$book = $this->make_simple_product( 'RED-BOOK' );

		$this->assertSame( 'RED-BOOK-R1', $this->sku_of( $this->add_return_item( $book->get_id() ) ) );
		$this->assertSame( 'RED-BOOK-R2', $this->sku_of( $this->add_return_item( $book->get_id() ) ) );
	}

	public function test_a_product_without_a_sku_uses_its_id(): void {
		$book = $this->make_simple_product( '' );
		$this->assertSame( $book->get_id() . '-R1', $this->sku_of( $this->add_return_item( $book->get_id() ) ) );
	}

	public function test_a_variation_uses_its_own_sku(): void {
		list( , $variations ) = $this->make_variable_product();
		$this->assertSame( 'VNECK-TEE-RED-R1', $this->sku_of( $this->add_return_item( $variations['Red']->get_id(), array( 'price' => '10' ) ) ) );
	}

	public function test_the_prefix_can_be_filtered(): void {
		add_filter( 'reshelfy_sku_prefix', fn() => 'OB' );
		$book = $this->make_simple_product( 'RED-BOOK' );
		$this->assertSame( 'RED-BOOK-OB1', $this->sku_of( $this->add_return_item( $book->get_id() ) ) );
	}

	public function test_the_whole_sku_can_be_filtered(): void {
		add_filter(
			'reshelfy_return_item_sku',
			fn( $sku, $parent, $condition, $number ) => $parent->get_sku() . '-' . strtoupper( $condition ) . '-' . $number,
			10,
			4
		);
		$book = $this->make_simple_product( 'RED-BOOK' );
		$this->assertSame( 'RED-BOOK-LIKE_NEW-1', $this->sku_of( $this->add_return_item( $book->get_id(), array( 'condition' => 'like_new' ) ) ) );
	}

	public function test_a_filtered_sku_that_is_already_taken_falls_back_to_the_default(): void {
		$this->make_simple_product( 'TAKEN', '3.00', 'Some other product' );
		add_filter( 'reshelfy_return_item_sku', fn() => 'TAKEN' );

		$book = $this->make_simple_product( 'RED-BOOK' );
		$this->assertSame( 'RED-BOOK-R1', $this->sku_of( $this->add_return_item( $book->get_id() ) ) );
	}

	public function test_an_empty_filtered_sku_falls_back_to_the_default(): void {
		add_filter( 'reshelfy_return_item_sku', '__return_empty_string' );
		$book = $this->make_simple_product( 'RED-BOOK' );
		$this->assertSame( 'RED-BOOK-R1', $this->sku_of( $this->add_return_item( $book->get_id() ) ) );
	}
}
