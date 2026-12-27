<?php
/**
 * Return items follow their original product: trash, restore, delete.
 *
 * @package Reshelfy_For_WooCommerce
 */

/**
 * Reshelfy_Lifecycle.
 */
class Test_Lifecycle extends Reshelfy_Test_Case {

	public function test_trashing_the_original_unpublishes_its_items_and_restoring_brings_them_back(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );

		wp_trash_post( $book->get_id() );
		$this->assertSame( 'draft', get_post_status( $item_id ) );

		wp_untrash_post( $book->get_id() );
		$this->assertSame( 'publish', get_post_status( $item_id ) );
		$this->assertEmpty( get_post_meta( $item_id, '_reshelfy_parked_by_parent', true ), 'The parked marker should be removed on restore.' );
	}

	public function test_restoring_does_not_publish_an_item_that_was_already_a_draft(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );
		wp_update_post( array( 'ID' => $item_id, 'post_status' => 'draft' ) );

		wp_trash_post( $book->get_id() );
		wp_untrash_post( $book->get_id() );

		$this->assertSame( 'draft', get_post_status( $item_id ) );
	}

	public function test_deleting_the_original_deletes_its_items(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );

		wp_delete_post( $book->get_id(), true );

		$this->assertNull( get_post( $item_id ) );
	}

	public function test_deleting_the_original_from_the_trash_deletes_its_parked_items(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );

		wp_trash_post( $book->get_id() );
		wp_delete_post( $book->get_id(), true );

		$this->assertNull( get_post( $item_id ) );
	}

	public function test_trashing_a_variable_product_unpublishes_the_items_of_its_variations(): void {
		// WooCommerce trashes the variations together with the product; the lifecycle
		// lookup must still find them (regression test for 2026-12-27).
		list( $tee, $variations ) = $this->make_variable_product();
		$red                      = $this->add_return_item( $variations['Red']->get_id(), array( 'price' => '15.00' ) );
		$blue                     = $this->add_return_item( $variations['Blue']->get_id(), array( 'price' => '12.00' ) );

		wp_trash_post( $tee->get_id() );
		$this->assertSame( 'draft', get_post_status( $red ) );
		$this->assertSame( 'draft', get_post_status( $blue ) );

		wp_untrash_post( $tee->get_id() );
		$this->assertSame( 'publish', get_post_status( $red ) );
		$this->assertSame( 'publish', get_post_status( $blue ) );
	}

	public function test_deleting_one_variation_deletes_only_its_items(): void {
		list( $tee, $variations ) = $this->make_variable_product();
		$red                      = $this->add_return_item( $variations['Red']->get_id(), array( 'price' => '15.00' ) );
		$blue                     = $this->add_return_item( $variations['Blue']->get_id(), array( 'price' => '12.00' ) );

		$variations['Red']->delete( true );

		$this->assertNull( get_post( $red ) );
		$this->assertNotNull( get_post( $blue ) );
		$this->assertTrue( Reshelfy_Product::parent_has_returns( $tee->get_id() ), 'Blue still has an item.' );
	}

	public function test_deleting_the_last_variation_with_items_clears_the_flag(): void {
		list( $tee, $variations ) = $this->make_variable_product();
		$this->add_return_item( $variations['Red']->get_id(), array( 'price' => '15.00' ) );

		$variations['Red']->delete( true );

		$this->assertFalse( Reshelfy_Product::parent_has_returns( $tee->get_id() ) );
	}

	public function test_deleting_a_return_item_leaves_the_original_alone(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );

		wp_delete_post( $item_id, true );

		$this->assertNotNull( get_post( $book->get_id() ) );
		$this->assertSame( 'publish', get_post_status( $book->get_id() ) );
	}
}
