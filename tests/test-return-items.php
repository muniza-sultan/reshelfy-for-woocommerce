<?php
/**
 * Creating, updating, listing and deleting return items.
 *
 * @package Reshelfy_For_WooCommerce
 */

/**
 * Return item CRUD and validation.
 */
class Test_Return_Items extends Reshelfy_Test_Case {

	public function test_creates_a_hidden_return_item_linked_to_a_simple_product(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id(), array( 'condition' => 'like_new', 'price' => '7.50', 'quantity' => 2 ) );
		$item    = wc_get_product( $item_id );

		$this->assertTrue( Reshelfy_Product::is_return_item( $item_id ) );
		$this->assertSame( $book->get_id(), (int) get_post_meta( $item_id, '_reshelfy_parent_id', true ) );
		$this->assertSame( 'like_new', get_post_meta( $item_id, '_reshelfy_condition', true ) );
		$this->assertSame( 'Small crease on the back cover.', get_post_meta( $item_id, '_reshelfy_condition_note', true ) );
		$this->assertSame( 'Red Book', $item->get_name() );
		$this->assertEquals( 7.5, (float) $item->get_price() );
		$this->assertTrue( $item->get_manage_stock() );
		$this->assertSame( 2, $item->get_stock_quantity() );
		$this->assertSame( 'hidden', $item->get_catalog_visibility() );
		$this->assertSame( 'publish', $item->get_status() );
		$this->assertTrue( Reshelfy_Product::parent_has_returns( $book->get_id() ) );
	}

	public function test_an_ordinary_product_is_not_a_return_item(): void {
		$this->assertFalse( Reshelfy_Product::is_return_item( $this->make_simple_product()->get_id() ) );
	}

	public function test_refuses_a_price_above_the_original(): void {
		$book = $this->make_simple_product( 'RED-BOOK', '8.00' );
		$this->assertRefusedWith( 'price_exceeds_original', Reshelfy_Product::create( $book->get_id(), array( 'condition' => 'good', 'price' => '8.01' ) ) );
	}

	public function test_allows_a_price_equal_to_the_original(): void {
		$book = $this->make_simple_product( 'RED-BOOK', '8.00' );
		$this->assertIsInt( Reshelfy_Product::create( $book->get_id(), array( 'condition' => 'good', 'price' => '8.00' ) ) );
	}

	public function test_caps_against_the_sale_price_when_one_is_active(): void {
		$book = $this->make_simple_product( 'RED-BOOK', '8.00' );
		$book->set_sale_price( '6.00' );
		$book->save();

		$this->assertRefusedWith( 'price_exceeds_original', Reshelfy_Product::create( $book->get_id(), array( 'condition' => 'good', 'price' => '7.00' ) ) );
	}

	public function test_refuses_a_zero_price(): void {
		$book = $this->make_simple_product();
		$this->assertRefusedWith( 'invalid_price', Reshelfy_Product::create( $book->get_id(), array( 'condition' => 'good', 'price' => '0' ) ) );
	}

	public function test_refuses_an_unknown_condition(): void {
		$book = $this->make_simple_product();
		$this->assertRefusedWith( 'invalid_condition', Reshelfy_Product::create( $book->get_id(), array( 'condition' => 'broken', 'price' => '5' ) ) );
	}

	public function test_refuses_a_missing_original_product(): void {
		$this->assertRefusedWith( 'invalid_parent', Reshelfy_Product::create( 999999, array( 'condition' => 'good', 'price' => '5' ) ) );
	}

	public function test_quantity_is_at_least_one(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id(), array( 'quantity' => 0 ) );
		$this->assertSame( 1, wc_get_product( $item_id )->get_stock_quantity() );
	}

	public function test_variation_item_takes_the_variation_name_and_attributes_and_flags_the_variable_product(): void {
		list( $tee, $variations ) = $this->make_variable_product();
		$item_id                  = $this->add_return_item( $variations['Red']->get_id(), array( 'price' => '15.00' ) );
		$item                     = wc_get_product( $item_id );

		$this->assertSame( 'simple', $item->get_type() );
		$this->assertStringContainsString( 'Red', $item->get_name() );
		$this->assertNotEmpty( $item->get_attributes(), 'The variation\'s Color should be copied onto the return item.' );
		$this->assertTrue( Reshelfy_Product::parent_has_returns( $tee->get_id() ) );
		$this->assertSame( $tee->get_id(), Reshelfy_Product::resolve_container_id( $variations['Red']->get_id() ) );
	}

	public function test_variation_item_is_capped_at_its_own_variation_price(): void {
		list( , $variations ) = $this->make_variable_product();

		// Blue costs 18.00: 19.00 is above Blue's price, even though Red costs 20.00.
		$this->assertRefusedWith( 'price_exceeds_original', Reshelfy_Product::create( $variations['Blue']->get_id(), array( 'condition' => 'good', 'price' => '19.00' ) ) );
	}

	public function test_update_changes_price_stock_condition_and_note(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );

		$result = Reshelfy_Product::update(
			$item_id,
			array(
				'price'          => '4.00',
				'quantity'       => 3,
				'condition'      => 'acceptable',
				'condition_note' => 'Bent corner.',
			)
		);

		$this->assertTrue( $result );
		$item = wc_get_product( $item_id );
		$this->assertEquals( 4.0, (float) $item->get_price() );
		$this->assertSame( 3, $item->get_stock_quantity() );
		$this->assertSame( 'acceptable', get_post_meta( $item_id, '_reshelfy_condition', true ) );
		$this->assertSame( 'Bent corner.', get_post_meta( $item_id, '_reshelfy_condition_note', true ) );
	}

	public function test_update_refuses_a_price_above_the_original(): void {
		$book    = $this->make_simple_product( 'RED-BOOK', '8.00' );
		$item_id = $this->add_return_item( $book->get_id() );

		$this->assertRefusedWith( 'price_exceeds_original', Reshelfy_Product::update( $item_id, array( 'price' => '9.00' ) ) );
	}

	public function test_update_and_delete_refuse_an_ordinary_product(): void {
		$book = $this->make_simple_product();
		$this->assertRefusedWith( 'not_return_item', Reshelfy_Product::update( $book->get_id(), array( 'price' => '1' ) ) );
		$this->assertRefusedWith( 'not_return_item', Reshelfy_Product::delete( $book->get_id() ) );
		$this->assertNotNull( get_post( $book->get_id() ), 'delete() must never remove an ordinary product.' );
	}

	public function test_deleting_the_last_item_clears_the_flag(): void {
		$book  = $this->make_simple_product();
		$first = $this->add_return_item( $book->get_id() );
		$last  = $this->add_return_item( $book->get_id() );

		Reshelfy_Product::delete( $first );
		$this->assertTrue( Reshelfy_Product::parent_has_returns( $book->get_id() ), 'One item is still left.' );

		Reshelfy_Product::delete( $last );
		$this->assertNull( get_post( $last ) );
		$this->assertFalse( Reshelfy_Product::parent_has_returns( $book->get_id() ) );
	}

	public function test_items_are_listed_cheapest_first_and_sold_out_ones_can_be_left_out(): void {
		$book      = $this->make_simple_product();
		$expensive = $this->add_return_item( $book->get_id(), array( 'price' => '7.50' ) );
		$cheap     = $this->add_return_item( $book->get_id(), array( 'price' => '4.00' ) );

		$ids = array_map( fn( $p ) => $p->get_id(), Reshelfy_Product::get_by_parent( $book->get_id() ) );
		$this->assertSame( array( $cheap, $expensive ), $ids );

		Reshelfy_Product::update( $cheap, array( 'quantity' => 0 ) );
		$in_stock = array_map( fn( $p ) => $p->get_id(), Reshelfy_Product::get_by_parent( $book->get_id(), true ) );
		$this->assertSame( array( $expensive ), $in_stock );
	}

	public function test_container_lists_the_items_of_every_variation(): void {
		list( $tee, $variations ) = $this->make_variable_product();
		$red                      = $this->add_return_item( $variations['Red']->get_id(), array( 'price' => '15.00' ) );
		$blue                     = $this->add_return_item( $variations['Blue']->get_id(), array( 'price' => '12.00' ) );

		$ids = array_map( fn( $p ) => $p->get_id(), Reshelfy_Product::get_by_container( $tee->get_id() ) );
		$this->assertSame( array( $blue, $red ), $ids );
	}
}
